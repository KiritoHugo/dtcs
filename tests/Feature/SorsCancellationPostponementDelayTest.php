<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Notification;
use App\Models\OperatingRoom;
use App\Models\Patient;
use App\Models\Role;
use App\Models\SurgeryRequest;
use App\Models\SurgerySchedule;
use App\Models\SurgeryScheduleDelay;
use App\Models\SurgicalTeam;
use App\Models\SurgicalTeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SorsCancellationPostponementDelayTest extends TestCase
{
    use DatabaseTransactions;

    private User $superAdmin;
    private User $admin;
    private User $doctor;
    private User $otherDoctor;
    private User $orCoordinator;
    private User $orStaffAssigned;
    private User $orStaffUnassigned;
    private Patient $patient;
    private OperatingRoom $room1;
    private OperatingRoom $room2;
    private SurgicalTeam $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin        = $this->createUserWithRole('super_admin', 'Super Admin CPD');
        $this->admin             = $this->createUserWithRole('admin', 'Admin CPD');
        $this->doctor            = $this->createUserWithRole('doctor', 'Dr. Clara CPD');
        $this->otherDoctor       = $this->createUserWithRole('doctor', 'Dr. Victor CPD');
        $this->orCoordinator     = $this->createUserWithRole('or-coordinator', 'Coordinator Carlos CPD');
        $this->orStaffAssigned   = $this->createUserWithRole('or-staff', 'Nurse Maya CPD');
        $this->orStaffUnassigned = $this->createUserWithRole('or-staff', 'Nurse Noel CPD');

        $this->patient = Patient::create([
            'patient_no'    => 'PAT-CPD-' . strtoupper(uniqid()),
            'first_name'    => 'Rafael',
            'last_name'     => 'Soriano',
            'date_of_birth' => '1979-08-22',
            'gender'        => 'Male',
            'patient_type'  => 'inpatient',
            'is_active'     => true,
        ]);

        $this->room1 = OperatingRoom::create([
            'name'      => 'OR-CPD-1-' . strtoupper(uniqid()),
            'location'  => '3rd Floor Surgical Suite',
            'status'    => 'Available',
            'is_active' => true,
        ]);

        $this->room2 = OperatingRoom::create([
            'name'      => 'OR-CPD-2-' . strtoupper(uniqid()),
            'location'  => '3rd Floor Surgical Suite',
            'status'    => 'Available',
            'is_active' => true,
        ]);

        $this->team = SurgicalTeam::create([
            'name'       => 'Surgical Team CPD ' . strtoupper(uniqid()),
            'surgeon_id' => $this->doctor->id,
            'is_active'  => true,
        ]);

        SurgicalTeamMember::create([
            'surgical_team_id' => $this->team->id,
            'user_id'          => $this->orStaffAssigned->id,
            'role_in_team'     => 'Scrub Nurse',
        ]);
    }

    private function createUserWithRole(string $slug, string $name): User
    {
        $role = Role::where('slug', $slug)->firstOrFail();

        $user = User::create([
            'name'        => $name,
            'email'       => $slug . '_' . uniqid() . '@dtcs.test',
            'password'    => bcrypt('Secr3t!Pass2026'),
            'employee_id' => 'EMP-' . random_int(100000, 999999),
            'is_active'   => true,
        ]);
        $user->roles()->attach($role->id);

        return $user;
    }

    private function createRequestAndSchedule(
        string $urgency = 'Elective',
        string $scheduleStatus = 'Scheduled',
        string $approvalStatus = 'Approved',
        ?int $daysAhead = 2
    ): array {
        $req = SurgeryRequest::create([
            'request_no'          => 'SR-CPD-' . strtoupper(uniqid()),
            'patient_id'          => $this->patient->id,
            'doctor_id'           => $this->doctor->id,
            'procedure_name'      => 'Laparoscopic Cholecystectomy',
            'diagnosis'           => 'Symptomatic Cholelithiasis',
            'clinical_indication' => 'Recurrent biliary colic requiring cholecystectomy.',
            'urgency'             => $urgency,
            'status'              => $scheduleStatus === 'Completed' ? 'Completed' : ($scheduleStatus === 'In Progress' ? 'In Progress' : 'Scheduled'),
            'requested_at'        => now(),
        ]);

        $schedule = SurgerySchedule::create([
            'surgery_request_id' => $req->id,
            'operating_room_id'  => $this->room1->id,
            'surgical_team_id'   => $this->team->id,
            'scheduled_by'       => $this->orCoordinator->id,
            'scheduled_at'       => now()->addDays($daysAhead)->setTime(9, 0),
            'duration_minutes'   => 90,
            'status'             => $scheduleStatus,
            'readiness_status'   => 'Ready',
            'approval_status'    => $approvalStatus,
            'approved_by'        => $approvalStatus === 'Approved' ? $this->admin->id : null,
            'approved_at'        => $approvalStatus === 'Approved' ? now() : null,
            'approval_notes'     => $approvalStatus === 'Approved' ? 'Initial Admin approval.' : null,
        ]);

        return [$req, $schedule];
    }

    // ════════════════════════════════════════════════════════════════════════
    // FEATURE A: DOCTOR CANCELS A SURGERY REQUEST
    // ════════════════════════════════════════════════════════════════════════

    public function test_doctor_can_cancel_own_unscheduled_request_with_mandatory_reason_and_notifies_sors(): void
    {
        $req = SurgeryRequest::create([
            'request_no'          => 'SR-DCAN-' . strtoupper(uniqid()),
            'patient_id'          => $this->patient->id,
            'doctor_id'           => $this->doctor->id,
            'procedure_name'      => 'Inguinal Hernia Repair',
            'diagnosis'           => 'Right Inguinal Hernia',
            'clinical_indication' => 'Reducible groin hernia.',
            'urgency'             => 'Elective',
            'status'              => 'Pending',
            'requested_at'        => now(),
        ]);

        // Missing reason rejected
        $this->actingAs($this->doctor)
            ->patch(route('surgery.requests.cancel', $req), ['cancellation_reason' => ''])
            ->assertSessionHasErrors('cancellation_reason');

        // Too short (< 5 chars) rejected
        $this->actingAs($this->doctor)
            ->patch(route('surgery.requests.cancel', $req), ['cancellation_reason' => 'No'])
            ->assertSessionHasErrors('cancellation_reason');

        // Another doctor, SORS Staff (OR Coordinator & OR Staff), Admin, and Super Admin CANNOT cancel a clinical surgery request (403)
        foreach ([$this->otherDoctor, $this->orCoordinator, $this->orStaffAssigned, $this->admin, $this->superAdmin] as $unauth) {
            $this->actingAs($unauth)
                ->patch(route('surgery.requests.cancel', $req), ['cancellation_reason' => 'Unauthorized cancel attempt'])
                ->assertStatus(403);
        }

        // OR Coordinator does not see Cancel Request button on request detail page
        $this->actingAs($this->orCoordinator)
            ->get(route('surgery.requests.show', $req))
            ->assertOk()
            ->assertDontSee('id="cancel-request-trigger"', false);

        // Valid cancellation by owning Doctor succeeds
        $reason = 'Patient declined surgery after informed consent discussion.';
        $this->actingAs($this->doctor)
            ->patch(route('surgery.requests.cancel', $req), ['cancellation_reason' => $reason])
            ->assertRedirect();

        $fresh = $req->fresh();
        $this->assertSame('Cancelled', $fresh->status);
        $this->assertSame($reason, $fresh->cancellation_reason);
        $this->assertSame($this->doctor->id, (int) $fresh->cancelled_by);
        $this->assertNotNull($fresh->cancelled_at);

        // Cancelled clinical request CANNOT be scheduled by SORS Staff
        $this->actingAs($this->orCoordinator)
            ->post(route('surgery.schedules.store'), [
                'surgery_request_id' => $req->id,
                'operating_room_id'  => $this->room1->id,
                'surgical_team_id'   => $this->team->id,
                'scheduled_at'       => now()->addDays(3)->setTime(9, 0)->format('Y-m-d H:i:s'),
                'duration_minutes'   => 60,
            ])
            ->assertSessionHasErrors('surgery_request_id');

        $this->assertTrue(ActivityLog::where('action', 'Surgery Request Cancelled')->where('loggable_id', $req->id)->exists());
        $this->assertTrue(Notification::where('user_id', $this->orCoordinator->id)->where('type', 'sors_request_cancelled')->exists());
    }

    public function test_doctor_cancelling_scheduled_request_marks_request_cancelled_flags_schedule_for_sors_review_and_blocks_reschedule_or_start(): void
    {
        [$req, $schedule] = $this->createRequestAndSchedule('Elective', 'Scheduled', 'Approved');

        $reason = 'Treatment plan changed to conservative non-surgical management.';
        $this->actingAs($this->doctor)
            ->patch(route('surgery.requests.cancel', $req), ['cancellation_reason' => $reason])
            ->assertRedirect();

        // Clinical request is immediately Cancelled with Doctor attribution
        $freshReq = $req->fresh();
        $this->assertSame('Cancelled', $freshReq->status);
        $this->assertSame($reason, $freshReq->cancellation_reason);
        $this->assertSame($this->doctor->id, (int) $freshReq->cancelled_by);
        $this->assertNotNull($freshReq->cancelled_at);
        $this->assertSame($this->doctor->id, (int) $freshReq->cancellation_requested_by);
        $this->assertNotNull($freshReq->cancellation_requested_at);

        // Active OR schedule is NOT silently deleted or cancelled; flagged for SORS Staff operational release
        $freshSchedule = $schedule->fresh();
        $this->assertNotNull($freshSchedule);
        $this->assertSame('Scheduled', $freshSchedule->status);
        $this->assertTrue((bool) $freshSchedule->doctor_cancellation_review_required);

        // Cancelled clinical request CANNOT be started (422) OR postponed/rescheduled (422)!
        $this->actingAs($this->orCoordinator)
            ->patch(route('surgery.schedules.start', $freshSchedule))
            ->assertStatus(422);

        $this->actingAs($this->orCoordinator)
            ->post(route('surgery.schedules.postpone', $freshSchedule), [
                'postponement_reason' => 'Attempting to reschedule a cancelled clinical request.',
                'scheduled_at'        => now()->addDays(7)->setTime(10, 0)->format('Y-m-d H:i:s'),
                'operating_room_id'   => $this->room2->id,
                'duration_minutes'    => 90,
            ])
            ->assertStatus(422);

        // SORS Staff operationally cancels the flagged OR schedule to release the room; clinical request stays Cancelled
        $this->actingAs($this->orCoordinator)
            ->patch(route('surgery.schedules.cancel', $freshSchedule), [
                'cancellation_reason' => 'OR reservation released following Doctor clinical cancellation.',
            ])
            ->assertRedirect();

        $releasedSchedule = $schedule->fresh();
        $this->assertSame('Cancelled', $releasedSchedule->status);
        $this->assertFalse((bool) $releasedSchedule->doctor_cancellation_review_required);
        $this->assertSame($this->orCoordinator->id, (int) $releasedSchedule->doctor_cancellation_reviewed_by);
        $this->assertSame('Cancelled', $req->fresh()->status);

        $this->assertTrue(Notification::where('user_id', $this->orCoordinator->id)->where('type', 'sors_doctor_cancel_review')->exists());
        $this->assertTrue(ActivityLog::where('action', 'Surgery Request Cancelled')->where('loggable_id', $req->id)->exists());

        // Doctor CANNOT cancel an In Progress or Completed operation (422)
        [$reqStarted] = $this->createRequestAndSchedule('Elective', 'In Progress', 'Approved');
        $this->actingAs($this->doctor)
            ->patch(route('surgery.requests.cancel', $reqStarted), ['cancellation_reason' => 'Trying to cancel active surgery'])
            ->assertStatus(422);

        [$reqCompleted, $schedCompleted] = $this->createRequestAndSchedule('Elective', 'Completed', 'Approved');
        $this->actingAs($this->doctor)
            ->patch(route('surgery.requests.cancel', $reqCompleted), ['cancellation_reason' => 'Trying to cancel completed surgery'])
            ->assertStatus(422);

        // Completed clinical request CANNOT be postponed/rescheduled (422)
        $this->actingAs($this->orCoordinator)
            ->post(route('surgery.schedules.postpone', $schedCompleted), [
                'postponement_reason' => 'Attempting to reschedule a completed operation.',
                'scheduled_at'        => now()->addDays(8)->setTime(10, 0)->format('Y-m-d H:i:s'),
                'operating_room_id'   => $this->room2->id,
                'duration_minutes'    => 90,
            ])
            ->assertStatus(422);
    }

    // ════════════════════════════════════════════════════════════════════════
    // FEATURE B: SORS STAFF CANCELS AN OR SCHEDULE
    // ════════════════════════════════════════════════════════════════════════

    public function test_sors_staff_can_cancel_schedule_with_reason_preserving_clinical_request_and_blocking_unauthorized(): void
    {
        [$req, $schedule] = $this->createRequestAndSchedule('Elective', 'Scheduled', 'Approved');

        // Unauthorized users cannot cancel schedules (403)
        foreach ([$this->doctor, $this->admin, $this->superAdmin, $this->orStaffAssigned] as $unauth) {
            $this->actingAs($unauth)
                ->patch(route('surgery.schedules.cancel', $schedule), ['cancellation_reason' => 'Unauthorized cancel attempt'])
                ->assertStatus(403);
        }

        // Missing or short reason rejected
        $this->actingAs($this->orCoordinator)
            ->patch(route('surgery.schedules.cancel', $schedule), ['cancellation_reason' => ''])
            ->assertSessionHasErrors('cancellation_reason');

        // Valid cancellation by OR Coordinator
        $reason = 'OR HVAC maintenance required; reserving slot cancelled for rescheduling.';
        $this->actingAs($this->orCoordinator)
            ->patch(route('surgery.schedules.cancel', $schedule), ['cancellation_reason' => $reason])
            ->assertRedirect();

        $freshSched = $schedule->fresh();
        $this->assertSame('Cancelled', $freshSched->status);
        $this->assertSame($reason, $freshSched->cancellation_reason);
        $this->assertSame($this->orCoordinator->id, (int) $freshSched->cancelled_by);
        $this->assertNotNull($freshSched->cancelled_at);
        $this->assertIsArray($freshSched->cancellation_snapshot);
        $this->assertSame('Approved', $freshSched->cancellation_snapshot['approval_status']);

        // Clinical SurgeryRequest is NOT deleted and remains Accepted (still needed)
        $freshReq = $req->fresh();
        $this->assertNotNull($freshReq);
        $this->assertSame('Accepted', $freshReq->status);

        // Cancelled schedule cannot be started (403/422) or cancelled twice (422)
        $this->actingAs($this->orCoordinator)
            ->patch(route('surgery.schedules.start', $schedule))
            ->assertStatus(403);
        $this->actingAs($this->orCoordinator)
            ->patch(route('surgery.schedules.cancel', $schedule), ['cancellation_reason' => 'Duplicate cancel attempt'])
            ->assertStatus(422);

        // Doctor & Admin notified; audit log recorded
        $this->assertTrue(Notification::where('user_id', $this->doctor->id)->where('type', 'sors_schedule_cancelled')->exists());
        $this->assertTrue(Notification::where('user_id', $this->admin->id)->where('type', 'sors_schedule_cancelled')->exists());
        $this->assertTrue(ActivityLog::where('action', 'OR Schedule Cancelled')->where('loggable_id', $schedule->id)->exists());
    }

    // ════════════════════════════════════════════════════════════════════════
    // FEATURE C: POSTPONE & RESCHEDULE SURGERY
    // ════════════════════════════════════════════════════════════════════════

    public function test_postpone_preserves_original_schedule_creates_replacement_requiring_admin_approval_and_handles_conflicts(): void
    {
        [$req, $original] = $this->createRequestAndSchedule('Elective', 'Scheduled', 'Approved', 2);
        $originalTime = $original->scheduled_at->toDateTimeString();

        // Unauthorized users cannot postpone (403)
        foreach ([$this->doctor, $this->admin, $this->superAdmin, $this->orStaffAssigned] as $unauth) {
            $this->actingAs($unauth)
                ->post(route('surgery.schedules.postpone', $original), [
                    'postponement_reason' => 'Unauthorized postponement.',
                    'scheduled_at'        => now()->addDays(5)->setTime(10, 0)->format('Y-m-d H:i:s'),
                    'operating_room_id'   => $this->room2->id,
                    'duration_minutes'    => 90,
                ])
                ->assertStatus(403);
        }

        // Missing postponement reason rejected
        $this->actingAs($this->orCoordinator)
            ->post(route('surgery.schedules.postpone', $original), [
                'postponement_reason' => '',
                'scheduled_at'        => now()->addDays(5)->setTime(10, 0)->format('Y-m-d H:i:s'),
                'operating_room_id'   => $this->room2->id,
                'duration_minutes'    => 90,
            ])
            ->assertSessionHasErrors('postponement_reason');

        // Conflict check: create another schedule occupying room2 at day+5 10:00
        $conflictSlot = now()->addDays(5)->setTime(10, 0);
        [, $blockingSchedule] = $this->createRequestAndSchedule('Elective', 'Scheduled', 'Approved', 5);
        $blockingSchedule->update([
            'operating_room_id' => $this->room2->id,
            'scheduled_at'      => $conflictSlot,
        ]);

        $this->actingAs($this->orCoordinator)
            ->post(route('surgery.schedules.postpone', $original), [
                'postponement_reason' => 'Patient requires additional cardiology clearance.',
                'scheduled_at'        => $conflictSlot->format('Y-m-d H:i:s'),
                'operating_room_id'   => $this->room2->id,
                'duration_minutes'    => 90,
            ])
            ->assertSessionHasErrors('operating_room_id');

        // Valid postponement to open slot (day+6 10:00 in room2)
        $replacementSlot = now()->addDays(6)->setTime(10, 0);
        $this->actingAs($this->orCoordinator)
            ->post(route('surgery.schedules.postpone', $original), [
                'postponement_reason' => 'Abnormal pre-operative coagulation labs; awaiting clearance.',
                'scheduled_at'        => $replacementSlot->format('Y-m-d H:i:s'),
                'operating_room_id'   => $this->room2->id,
                'surgical_team_id'    => $this->team->id,
                'duration_minutes'    => 90,
            ])
            ->assertRedirect();

        // 1. Original schedule preserved intact as Postponed (original scheduled_at & Admin approval untouched!)
        $freshOriginal = $original->fresh();
        $this->assertSame('Postponed', $freshOriginal->status);
        $this->assertSame($originalTime, $freshOriginal->scheduled_at->toDateTimeString());
        $this->assertSame('Approved', $freshOriginal->approval_status);
        $this->assertSame('Abnormal pre-operative coagulation labs; awaiting clearance.', $freshOriginal->postponement_reason);

        // 2. Postponed schedule CANNOT be started (422)
        $this->actingAs($this->orCoordinator)
            ->patch(route('surgery.schedules.start', $freshOriginal))
            ->assertStatus(422);

        // 3. Replacement schedule created with Pending Approval; clinical request remains Accepted
        $replacement = SurgerySchedule::where('replaces_schedule_id', $original->id)->firstOrFail();
        $this->assertSame('Scheduled', $replacement->status);
        $this->assertSame('Pending Approval', $replacement->approval_status);
        $this->assertSame('Accepted', $req->fresh()->status);

        // 4. Replacement Elective schedule CANNOT start before Admin approves (422)
        $this->actingAs($this->orCoordinator)
            ->patch(route('surgery.schedules.start', $replacement))
            ->assertStatus(422);

        // 5. Super Admin CANNOT approve replacement schedule (403)
        $this->actingAs($this->superAdmin)
            ->patch(route('surgery.schedules.approve', $replacement), ['approval_status' => 'Approved'])
            ->assertStatus(403);

        // 6. Admin approves replacement schedule -> Doctor & SORS Staff notified -> now startable!
        $this->actingAs($this->admin)
            ->patch(route('surgery.schedules.approve', $replacement), [
                'approval_status' => 'Approved',
                'approval_notes'  => 'Replacement OR schedule approved.',
            ])
            ->assertRedirect();

        $this->assertSame('Approved', $replacement->fresh()->approval_status);
        $this->assertTrue(Notification::where('user_id', $this->admin->id)->where('type', 'sors_replacement_pending_approval')->exists());
        $this->assertTrue(Notification::where('user_id', $this->doctor->id)->where('type', 'sors_schedule_approval_approved')->exists());

        // 7. Second postponement preserves full chronological 3-revision history
        $thirdSlot = now()->addDays(9)->setTime(14, 0);
        $this->actingAs($this->orCoordinator)
            ->post(route('surgery.schedules.postpone', $replacement), [
                'postponement_reason' => 'Emergency trauma case required OR-2.',
                'scheduled_at'        => $thirdSlot->format('Y-m-d H:i:s'),
                'operating_room_id'   => $this->room1->id,
                'surgical_team_id'    => $this->team->id,
                'duration_minutes'    => 90,
            ])
            ->assertRedirect();

        $chain = $req->schedules()->get();
        $this->assertCount(3, $chain);
        $this->assertSame('Postponed', $chain[0]->status);
        $this->assertSame('Postponed', $chain[1]->status);
        $this->assertSame('Scheduled', $chain[2]->status);
        $this->assertSame('Pending Approval', $chain[2]->approval_status);
        $this->assertSame($chain[1]->id, (int) $chain[2]->replaces_schedule_id);
    }

    // ════════════════════════════════════════════════════════════════════════
    // FEATURE D: REPORT SURGERY DELAY
    // ════════════════════════════════════════════════════════════════════════

    public function test_delay_reporting_preserves_original_schedule_approval_and_multiple_delays_until_actual_start(): void
    {
        [$req, $schedule] = $this->createRequestAndSchedule('Elective', 'Scheduled', 'Approved', 1);
        $originalScheduledAt = $schedule->scheduled_at->copy();

        // Unauthorized users (Doctor, Admin, Super Admin, unassigned OR Staff) cannot report delays (403)
        foreach ([$this->doctor, $this->admin, $this->superAdmin, $this->orStaffUnassigned] as $unauth) {
            $this->actingAs($unauth)
                ->post(route('surgery.schedules.delay', $schedule), [
                    'delay_reason'           => 'Unauthorized delay report.',
                    'revised_expected_start' => $originalScheduledAt->copy()->addMinutes(45)->format('Y-m-d H:i:s'),
                ])
                ->assertStatus(403);
        }

        // Missing reason or earlier revised_expected_start rejected
        $this->actingAs($this->orCoordinator)
            ->post(route('surgery.schedules.delay', $schedule), [
                'delay_reason'           => '',
                'revised_expected_start' => $originalScheduledAt->copy()->addMinutes(45)->format('Y-m-d H:i:s'),
            ])
            ->assertSessionHasErrors('delay_reason');

        $this->actingAs($this->orCoordinator)
            ->post(route('surgery.schedules.delay', $schedule), [
                'delay_reason'           => 'Earlier time is invalid.',
                'revised_expected_start' => $originalScheduledAt->copy()->subMinutes(15)->format('Y-m-d H:i:s'),
            ])
            ->assertSessionHasErrors('revised_expected_start');

        // First delay reported by OR Coordinator (+45 mins)
        $delay1Time = $originalScheduledAt->copy()->addMinutes(45);
        $this->actingAs($this->orCoordinator)
            ->post(route('surgery.schedules.delay', $schedule), [
                'delay_reason'           => 'Previous surgical operation exceeded allocated OR time.',
                'revised_expected_start' => $delay1Time->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect();

        // Second delay reported by assigned OR Staff (+90 mins) -> BOTH records preserved!
        $delay2Time = $originalScheduledAt->copy()->addMinutes(90);
        $this->actingAs($this->orStaffAssigned)
            ->post(route('surgery.schedules.delay', $schedule), [
                'delay_reason'           => 'Anesthesia induction equipment recalibration required.',
                'revised_expected_start' => $delay2Time->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect();

        $fresh = $schedule->fresh('delays');
        $this->assertSame('Delayed', $fresh->status);
        $this->assertSame($originalScheduledAt->toDateTimeString(), $fresh->scheduled_at->toDateTimeString(), 'Original scheduled_at must NOT be overwritten.');
        $this->assertSame('Approved', $fresh->approval_status, 'Admin approval_status must NOT be altered.');
        $this->assertNull($fresh->actual_start, 'actual_start must NOT be set when reporting a delay.');
        $this->assertSame($delay2Time->toDateTimeString(), $fresh->latest_expected_start->toDateTimeString());
        $this->assertCount(2, $fresh->delays);

        // Notifications sent to Doctor
        $this->assertTrue(Notification::where('user_id', $this->doctor->id)->where('type', 'sors_schedule_delayed')->exists());

        // Starting the approved delayed surgery sets actual_start and notifies Doctor & operational users
        $this->actingAs($this->orCoordinator)
            ->patch(route('surgery.schedules.start', $fresh))
            ->assertRedirect();

        $started = $schedule->fresh();
        $this->assertSame('In Progress', $started->status);
        $this->assertNotNull($started->actual_start);
        $this->assertTrue(Notification::where('user_id', $this->doctor->id)->where('type', 'sors_started_after_delay')->exists());
        $this->assertTrue(ActivityLog::where('action', 'Surgery Delay Reported')->where('loggable_id', $schedule->id)->exists());

        // Super Admin can view delay history read-only without operational buttons
        $this->actingAs($this->superAdmin)
            ->get(route('surgery.schedules.show', $started))
            ->assertOk()
            ->assertSee('Reported Same-Day Delays')
            ->assertDontSee('Report Delay')
            ->assertDontSee('Postpone / Reschedule')
            ->assertDontSee('Cancel Schedule');
    }

    // ════════════════════════════════════════════════════════════════════════
    // FEATURE E: REUSE ACCEPTED REQUEST AFTER OPERATIONAL CANCEL & DOCTOR SCHEDULE CONCERN
    // ════════════════════════════════════════════════════════════════════════

    public function test_sors_staff_cancelling_schedule_allows_rescheduling_same_accepted_request_without_new_doctor_request(): void
    {
        [$req, $originalSchedule] = $this->createRequestAndSchedule('Elective', 'Scheduled', 'Approved', 2);

        // SORS Staff operationally cancels OR schedule due to facility issue
        $this->actingAs($this->orCoordinator)
            ->patch(route('surgery.schedules.cancel', $originalSchedule), [
                'cancellation_reason' => 'OR sterilization autoclave offline; slot cancelled for rebooking.',
            ])
            ->assertRedirect();

        $this->assertSame('Cancelled', $originalSchedule->fresh()->status);
        $this->assertSame('Accepted', $req->fresh()->status);

        // SORS Staff schedules a brand-new OR slot for the EXACT same accepted clinical request without requiring a new Doctor request
        $newSlot = now()->addDays(5)->setTime(11, 0);
        $this->actingAs($this->orCoordinator)
            ->post(route('surgery.schedules.store'), [
                'surgery_request_id' => $req->id,
                'operating_room_id'  => $this->room2->id,
                'surgical_team_id'   => $this->team->id,
                'scheduled_at'       => $newSlot->format('Y-m-d H:i:s'),
                'duration_minutes'   => 90,
                'notes'              => 'Rebooked following autoclave maintenance.',
            ])
            ->assertRedirect();

        $schedules = $req->schedules()->get();
        $this->assertCount(2, $schedules);
        $this->assertSame('Cancelled', $schedules[0]->status);
        $this->assertSame('Scheduled', $schedules[1]->status);
        $this->assertSame('Pending Approval', $schedules[1]->approval_status);
        $this->assertSame($req->id, (int) $schedules[1]->surgery_request_id);
        $this->assertSame('Accepted', $req->fresh()->status);
    }

    public function test_owning_doctor_can_raise_schedule_concern_notifying_sors_and_admin_while_blocking_unauthorized(): void
    {
        [$req, $schedule] = $this->createRequestAndSchedule('Elective', 'Scheduled', 'Approved', 3);

        // Unauthorized users (other Doctor, OR Coordinator, OR Staff, Admin, Super Admin) receive 403
        foreach ([$this->otherDoctor, $this->orCoordinator, $this->orStaffAssigned, $this->admin, $this->superAdmin] as $unauth) {
            $this->actingAs($unauth)
                ->post(route('surgery.requests.schedule-concern', $req), [
                    'concern_notes' => 'Unauthorized concern submission.',
                ])
                ->assertStatus(403);
        }

        // Validation rejects empty or too-short concern notes
        $this->actingAs($this->doctor)
            ->post(route('surgery.requests.schedule-concern', $req), ['concern_notes' => 'No'])
            ->assertSessionHasErrors('concern_notes');

        // Owning Doctor submits a valid clinical concern
        $concernText = 'Proposed replacement date conflicts with required 7-day anticoagulation washout period.';
        $this->actingAs($this->doctor)
            ->post(route('surgery.requests.schedule-concern', $req), [
                'concern_notes' => $concernText,
            ])
            ->assertRedirect();

        $this->assertTrue(
            ActivityLog::where('action', 'Doctor Raised Schedule Concern')
                ->where('loggable_type', SurgeryRequest::class)
                ->where('loggable_id', $req->id)
                ->exists()
        );
        $this->assertTrue(
            Notification::where('user_id', $this->orCoordinator->id)
                ->where('type', 'sors_doctor_schedule_concern')
                ->exists()
        );
        $this->assertTrue(
            Notification::where('user_id', $this->admin->id)
                ->where('type', 'sors_doctor_schedule_concern')
                ->exists()
        );

        // Concern is visible on the request detail view
        $this->actingAs($this->doctor)
            ->get(route('surgery.requests.show', $req))
            ->assertOk()
            ->assertSee('Doctor Schedule Concerns')
            ->assertSee($concernText);
    }
}
