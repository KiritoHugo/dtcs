<?php

namespace App\Services\Surgery;

use App\Models\Notification;
use App\Models\SurgeryRequest;
use App\Models\SurgerySchedule;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Dispatches targeted DTCS notifications for SORS cancellation, postponement,
 * rescheduling, approval, and delay lifecycle events without exposing sensitive
 * clinical diagnoses unnecessarily.
 */
class SorsNotificationService
{
    /**
     * Resolve active users holding any of the given role slugs.
     *
     * @param  array<int, string>  $roleSlugs
     * @return Collection<int, int>
     */
    private function activeUserIdsByRoles(array $roleSlugs): Collection
    {
        return User::where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->whereIn('slug', $roleSlugs))
            ->pluck('id')
            ->unique()
            ->values();
    }

    /**
     * Resolve relevant SORS staff for a schedule (all OR Coordinators + assigned OR Staff).
     *
     * @return Collection<int, int>
     */
    private function relevantSorsStaffIds(?SurgerySchedule $schedule = null): Collection
    {
        $ids = $this->activeUserIdsByRoles(['or-coordinator']);

        if ($schedule && $schedule->surgicalTeam) {
            $memberIds = $schedule->surgicalTeam->members()->pluck('user_id');
            $ids = $ids->merge($memberIds);
        }

        return $ids->filter()->unique()->values();
    }

    /**
     * Create deduplicated notifications for a list of user IDs (excluding acting user when desired).
     *
     * @param  iterable<int, int|null>  $userIds
     */
    private function send(
        iterable $userIds,
        string $type,
        string $title,
        string $message,
        ?string $targetUrl = null,
        string $priority = 'normal',
        ?int $excludeUserId = null
    ): void {
        if (! Schema::hasTable('notifications')) {
            return;
        }

        $recipients = collect($userIds)
            ->filter(fn ($id) => $id !== null && (int) $id > 0)
            ->map(fn ($id) => (int) $id)
            ->when($excludeUserId !== null, fn ($c) => $c->reject(fn ($id) => $id === $excludeUserId))
            ->unique()
            ->values();

        foreach ($recipients as $userId) {
            Notification::create([
                'user_id'    => $userId,
                'type'       => $type,
                'title'      => $title,
                'message'    => $message,
                'module'     => 'Surgery',
                'target_url' => $targetUrl,
                'priority'   => $priority,
                'is_read'    => false,
            ]);
        }
    }

    /** SORS Staff reviews Doctor surgery request (Accepted / Returned for Clarification / Rejected) -> Doctor */
    public function notifyRequestReviewed(SurgeryRequest $request, User $actor, string $decision): void
    {
        $priority = $decision === 'Accepted' ? 'normal' : 'urgent';

        $this->send(
            [$request->doctor_id],
            'sors_request_' . strtolower(str_replace(' ', '_', $decision)),
            "Surgery Request {$decision} — {$request->request_no}",
            "SORS Coordinator {$actor->name} marked surgery request {$request->request_no} as {$decision}.",
            route('surgery.requests.show', $request),
            $priority,
            $actor->id
        );
    }

    /** Event 1: Doctor cancels a surgery request (or cancels a request with an active OR schedule) -> SORS Staff */
    public function notifyDoctorCancelledRequest(SurgeryRequest $request, User $actor, bool $requiresScheduleReview): void
    {
        $schedule = $request->schedule;
        $recipients = $this->relevantSorsStaffIds($schedule);
        $title = $requiresScheduleReview
            ? "OR Schedule Review Required — {$request->request_no}"
            : "Surgery Request Cancelled — {$request->request_no}";
        $message = $requiresScheduleReview
            ? "Dr. {$actor->name} cancelled clinical surgery request {$request->request_no}. Review and cancel the active OR reservation to release the operating room."
            : "Dr. {$actor->name} cancelled clinical surgery request {$request->request_no}.";

        $this->send(
            $recipients,
            $requiresScheduleReview ? 'sors_doctor_cancel_review' : 'sors_request_cancelled',
            $title,
            $message,
            $schedule ? route('surgery.schedules.show', $schedule) : route('surgery.requests.show', $request),
            $requiresScheduleReview ? 'urgent' : 'normal',
            $actor->id
        );
    }

    /** Event 9: Doctor raises a clinical concern or clarification request on an OR schedule -> SORS Staff & Admin */
    public function notifyDoctorRaisedScheduleConcern(SurgeryRequest $request, User $actor, string $concernSummary): void
    {
        $schedule = $request->schedule;
        $recipients = $this->relevantSorsStaffIds($schedule)
            ->merge($this->activeUserIdsByRoles(['admin']));

        $snippet = mb_strlen($concernSummary) > 160
            ? mb_substr($concernSummary, 0, 157) . '...'
            : $concernSummary;

        $this->send(
            $recipients,
            'sors_doctor_schedule_concern',
            "Doctor Schedule Concern — {$request->request_no}",
            "Dr. {$actor->name} raised a clinical concern regarding the OR schedule for {$request->request_no}: {$snippet}",
            $schedule ? route('surgery.schedules.show', $schedule) : route('surgery.requests.show', $request),
            'urgent',
            $actor->id
        );
    }

    /** Event 2: SORS Staff cancels an OR schedule -> Doctor and Admin */
    public function notifyScheduleCancelled(SurgerySchedule $schedule, User $actor): void
    {
        $reqNo = $schedule->surgeryRequest?->request_no ?? $schedule->schedule_no;
        $recipients = $this->activeUserIdsByRoles(['admin'])
            ->push($schedule->surgeryRequest?->doctor_id);

        $this->send(
            $recipients,
            'sors_schedule_cancelled',
            "OR Schedule Cancelled — {$reqNo}",
            "{$actor->name} cancelled OR schedule {$schedule->schedule_no} ({$reqNo}). The operating room reservation has been released.",
            route('surgery.schedules.show', $schedule),
            'urgent',
            $actor->id
        );
    }

    /** Event 3 & 4: SORS Staff postpones surgery & submits replacement schedule -> Doctor and Admin */
    public function notifySchedulePostponedAndReplaced(SurgerySchedule $original, SurgerySchedule $replacement, User $actor): void
    {
        $reqNo = $original->surgeryRequest?->request_no ?? $original->schedule_no;
        $adminIds = $this->activeUserIdsByRoles(['admin']);

        // Notify Doctor + Admin of postponement
        $this->send(
            $adminIds->merge([$original->surgeryRequest?->doctor_id]),
            'sors_schedule_postponed',
            "Surgery Postponed — {$reqNo}",
            "{$actor->name} postponed OR schedule {$original->schedule_no} ({$reqNo}). Replacement schedule {$replacement->schedule_no} proposed for {$replacement->scheduled_at->format('M d, Y h:i A')}.",
            route('surgery.schedules.show', $replacement),
            'urgent',
            $actor->id
        );

        // Notify Admin specifically that replacement schedule requires approval
        $this->send(
            $adminIds,
            'sors_replacement_pending_approval',
            "Replacement OR Schedule Pending Approval — {$reqNo}",
            "Replacement schedule {$replacement->schedule_no} (replacing {$original->schedule_no}) awaits Hospital Admin approval.",
            route('surgery.schedules.show', $replacement) . '#admin-approval-card',
            'urgent',
            $actor->id
        );
    }

    /** Event 5 & 6: Admin approves, requests revision, or rejects a schedule (including replacements) -> Doctor & SORS Staff */
    public function notifyScheduleApprovalDecision(SurgerySchedule $schedule, User $actor, string $decision): void
    {
        $reqNo = $schedule->surgeryRequest?->request_no ?? $schedule->schedule_no;
        $isReplacement = $schedule->replaces_schedule_id !== null;
        $label = $isReplacement ? 'Replacement OR Schedule' : 'OR Schedule';

        $recipients = $this->relevantSorsStaffIds($schedule)
            ->push($schedule->surgeryRequest?->doctor_id);

        $priority = $decision === 'Approved' ? 'normal' : 'urgent';

        $this->send(
            $recipients,
            'sors_schedule_approval_' . strtolower(str_replace(' ', '_', $decision)),
            "{$label} {$decision} — {$reqNo}",
            "Admin {$actor->name} marked {$schedule->schedule_no} ({$reqNo}) as {$decision}.",
            route('surgery.schedules.show', $schedule),
            $priority,
            $actor->id
        );
    }

    /** Event 7: SORS Staff reports a same-day delay -> Doctor and relevant SORS Staff */
    public function notifyDelayReported(SurgerySchedule $schedule, User $actor, string $revisedStartFormatted): void
    {
        $reqNo = $schedule->surgeryRequest?->request_no ?? $schedule->schedule_no;
        $recipients = $this->relevantSorsStaffIds($schedule)
            ->push($schedule->surgeryRequest?->doctor_id);

        $this->send(
            $recipients,
            'sors_schedule_delayed',
            "Surgery Delay Reported — {$reqNo}",
            "{$actor->name} reported a delay for {$schedule->schedule_no} ({$reqNo}). Revised expected start: {$revisedStartFormatted}.",
            route('surgery.schedules.show', $schedule),
            'urgent',
            $actor->id
        );
    }

    /** Event 8: Procedure starts after a previously reported delay -> Doctor and relevant operational users */
    public function notifyStartedAfterDelay(SurgerySchedule $schedule, User $actor): void
    {
        $reqNo = $schedule->surgeryRequest?->request_no ?? $schedule->schedule_no;
        $recipients = $this->relevantSorsStaffIds($schedule)
            ->merge($this->activeUserIdsByRoles(['admin']))
            ->push($schedule->surgeryRequest?->doctor_id);

        $this->send(
            $recipients,
            'sors_started_after_delay',
            "Delayed Surgery Now In Progress — {$reqNo}",
            "{$actor->name} started delayed procedure {$schedule->schedule_no} ({$reqNo}) at " . now()->format('h:i A') . '.',
            route('surgery.schedules.show', $schedule),
            'normal',
            $actor->id
        );
    }
}
