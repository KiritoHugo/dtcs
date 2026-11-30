<?php

namespace App\Services\Lab;

use App\Models\ActivityLog;
use App\Models\LabCriticalAlert;
use App\Models\LabCriticalAlertNotification;
use App\Models\LabResult;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CriticalAlertService
{
    /**
     * Evaluate a laboratory result against the test's APPROVED critical value thresholds.
     * Never invents universal critical thresholds and prevents duplicate alerts per result + level.
     */
    public function evaluateResult(LabResult $result, ?User $actor = null): ?LabCriticalAlert
    {
        $result->loadMissing('requestItem.labTest', 'requestItem.labRequest');

        $item       = $result->requestItem;
        $test       = $item?->labTest;
        $labRequest = $item?->labRequest;

        if (! $item || ! $test || ! $labRequest || ! $test->hasApprovedCriticalThresholds()) {
            return null;
        }

        $numericValue = $this->extractNumericValue((string) $result->result_value);
        if ($numericValue === null) {
            return null;
        }

        $alertLevel = null;
        $thresholdLabel = null;
        $unitSuffix = $test->unit ? " {$test->unit}" : '';

        if ($test->critical_high !== null && $numericValue >= (float) $test->critical_high) {
            $alertLevel     = LabCriticalAlert::LEVEL_CRITICAL_HIGH;
            $thresholdLabel = '>= ' . $this->formatNumber((float) $test->critical_high) . $unitSuffix;
        } elseif ($test->critical_low !== null && $numericValue <= (float) $test->critical_low) {
            $alertLevel     = LabCriticalAlert::LEVEL_CRITICAL_LOW;
            $thresholdLabel = '<= ' . $this->formatNumber((float) $test->critical_low) . $unitSuffix;
        }

        if ($alertLevel === null) {
            return null;
        }

        return DB::transaction(function () use ($result, $labRequest, $test, $alertLevel, $thresholdLabel, $actor) {
            $existing = LabCriticalAlert::where('lab_result_id', $result->id)
                ->where('alert_level', $alertLevel)
                ->first();

            if ($existing) {
                $existing->update([
                    'result_value'       => $result->result_value,
                    'critical_threshold' => $thresholdLabel,
                ]);

                return $existing;
            }

            $isAlreadyVerified = in_array($result->status, ['Validated', 'Released'], true);

            $alert = LabCriticalAlert::create([
                'alert_no'            => LabCriticalAlert::generateAlertNo(),
                'lab_result_id'       => $result->id,
                'lab_request_id'      => $labRequest->id,
                'lab_test_id'         => $test->id,
                'patient_id'          => $labRequest->patient_id,
                'result_value'        => $result->result_value,
                'unit'                => $test->unit,
                'critical_threshold'  => $thresholdLabel,
                'alert_level'         => $alertLevel,
                'verification_status' => $isAlreadyVerified ? LabCriticalAlert::VERIF_VERIFIED : LabCriticalAlert::VERIF_PENDING,
                'verified_by'         => $isAlreadyVerified ? $result->validated_by : null,
                'verified_at'         => $isAlreadyVerified ? $result->validated_at : null,
                'notification_status' => LabCriticalAlert::NOTIF_PENDING,
                'detected_at'         => now(),
            ]);

            NotificationService::notifyRole(
                'med-tech',
                'lab_critical_alert',
                "Critical Lab Value Detected ({$alertLevel})",
                "{$alert->alert_no}: {$test->name} = {$result->result_value} {$test->unit} (Threshold {$thresholdLabel}) for {$labRequest->request_no}.",
                'lis',
                route('lab.alerts.show', $alert),
                'critical'
            );

            ActivityLog::create([
                'user_id'       => $actor?->id ?? $result->technologist_id,
                'action'        => 'Critical Lab Alert Generated',
                'module'        => 'Laboratory',
                'severity'      => ActivityLog::SEVERITY_CRITICAL,
                'result'        => ActivityLog::RESULT_SUCCESS,
                'description'   => "Critical alert [{$alert->alert_no}] ({$alertLevel}) generated for {$test->name} = {$result->result_value} on {$labRequest->request_no}.",
                'loggable_type' => LabCriticalAlert::class,
                'loggable_id'   => $alert->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);

            return $alert;
        });
    }

    /**
     * Synchronize critical alert verification status when an authorized verifier validates the result.
     */
    public function syncVerificationFromResult(LabResult $result, User $verifier): void
    {
        $alerts = LabCriticalAlert::where('lab_result_id', $result->id)
            ->where('verification_status', '!=', LabCriticalAlert::VERIF_VERIFIED)
            ->get();

        foreach ($alerts as $alert) {
            $alert->update([
                'verification_status' => LabCriticalAlert::VERIF_VERIFIED,
                'verified_by'         => $verifier->id,
                'verified_at'         => now(),
            ]);

            LabCriticalAlertNotification::create([
                'lab_critical_alert_id' => $alert->id,
                'action_type'           => 'Verified',
                'channel'               => 'LIS Verification',
                'notes'                 => 'Underlying laboratory result verified by authorized medical technologist.',
                'recorded_by'           => $verifier->id,
                'recorded_at'           => now(),
            ]);
        }
    }

    /**
     * Record physician notification for a critical alert.
     * IMPORTANT: Does NOT automatically mark the alert as Acknowledged.
     */
    public function recordNotification(LabCriticalAlert $alert, array $data, User $actor): LabCriticalAlert
    {
        return DB::transaction(function () use ($alert, $data, $actor) {
            $recipientId   = ! empty($data['notified_recipient_id']) ? (int) $data['notified_recipient_id'] : $alert->labRequest?->doctor_id;
            $recipientUser = $recipientId ? User::find($recipientId) : null;
            $recipientName = $data['notified_recipient_name'] ?? $recipientUser?->name ?? 'Attending Physician';

            LabCriticalAlertNotification::create([
                'lab_critical_alert_id'   => $alert->id,
                'action_type'             => 'Notified',
                'notified_recipient_id'   => $recipientUser?->id,
                'notified_recipient_name' => $recipientName,
                'channel'                 => $data['channel'],
                'read_back_confirmed'     => false,
                'notes'                   => $data['notes'] ?? null,
                'recorded_by'             => $actor->id,
                'recorded_at'             => now(),
            ]);

            // Only advance Pending -> Notified; never auto-acknowledge
            if ($alert->notification_status === LabCriticalAlert::NOTIF_PENDING) {
                $alert->update([
                    'notification_status' => LabCriticalAlert::NOTIF_NOTIFIED,
                    'notified_by'         => $actor->id,
                    'notified_at'         => now(),
                ]);
            }

            if ($recipientUser) {
                NotificationService::notifyUser(
                    $recipientUser->id,
                    'lab_critical_alert',
                    "CRITICAL LAB ALERT — {$alert->alert_level}",
                    "{$alert->alert_no}: {$alert->labTest?->name} = {$alert->result_value} {$alert->unit} (Threshold: {$alert->critical_threshold}) for {$alert->patient?->full_name}. Acknowledgement required.",
                    'lis',
                    route('lab.alerts.show', $alert),
                    'critical'
                );
            }

            ActivityLog::create([
                'user_id'       => $actor->id,
                'action'        => 'Critical Lab Alert Physician Notified',
                'module'        => 'Laboratory',
                'severity'      => ActivityLog::SEVERITY_WARNING,
                'result'        => ActivityLog::RESULT_SUCCESS,
                'description'   => "Physician [{$recipientName}] notified of critical alert [{$alert->alert_no}] via {$data['channel']}.",
                'loggable_type' => LabCriticalAlert::class,
                'loggable_id'   => $alert->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);

            return $alert->fresh();
        });
    }

    /**
     * Separately record physician acknowledgement (read-back confirmed or direct physician acknowledgement).
     */
    public function recordAcknowledgement(LabCriticalAlert $alert, array $data, User $actor): LabCriticalAlert
    {
        if ($alert->notification_status === LabCriticalAlert::NOTIF_ACKNOWLEDGED) {
            throw ValidationException::withMessages([
                'alert' => "Critical alert {$alert->alert_no} has already been acknowledged.",
            ]);
        }

        return DB::transaction(function () use ($alert, $data, $actor) {
            $acknowledgedByName = $data['acknowledged_by_name'] ?? $actor->name;

            LabCriticalAlertNotification::create([
                'lab_critical_alert_id'   => $alert->id,
                'action_type'             => 'Acknowledged',
                'notified_recipient_id'   => $actor->hasRole('doctor') ? $actor->id : ($alert->labRequest?->doctor_id),
                'notified_recipient_name' => $acknowledgedByName,
                'channel'                 => $data['channel'] ?? ($actor->hasRole('doctor') ? 'Direct Physician Portal' : 'Read-Back Confirmation'),
                'read_back_confirmed'     => (bool) ($data['read_back_confirmed'] ?? true),
                'notes'                   => $data['notes'] ?? null,
                'recorded_by'             => $actor->id,
                'recorded_at'             => now(),
            ]);

            $alert->update([
                'notification_status' => LabCriticalAlert::NOTIF_ACKNOWLEDGED,
                'acknowledged_by'     => $actor->id,
                'acknowledged_at'     => now(),
            ]);

            ActivityLog::create([
                'user_id'       => $actor->id,
                'action'        => 'Critical Lab Alert Acknowledged',
                'module'        => 'Laboratory',
                'severity'      => ActivityLog::SEVERITY_INFO,
                'result'        => ActivityLog::RESULT_SUCCESS,
                'description'   => "Critical alert [{$alert->alert_no}] acknowledged ({$acknowledgedByName}).",
                'loggable_type' => LabCriticalAlert::class,
                'loggable_id'   => $alert->id,
                'ip_address'    => request()->ip(),
                'logged_at'     => now(),
            ]);

            return $alert->fresh();
        });
    }

    public function extractNumericValue(string $raw): ?float
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('/^([+-]?\d+(?:\.\d+)?)/', $trimmed, $m)) {
            return (float) $m[1];
        }

        return null;
    }

    protected function formatNumber(float $value): string
    {
        return rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.');
    }
}
