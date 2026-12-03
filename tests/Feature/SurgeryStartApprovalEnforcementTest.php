<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\OperatingRoom;
use App\Models\Patient;
use App\Models\Role;
use App\Models\SurgeryRequest;
use App\Models\SurgerySchedule;
use App\Models\SurgicalTeam;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SurgeryStartApprovalEnforcementTest extends TestCase
{
    use DatabaseTransactions;

    private User $superAdmin;
    private User $admin;
    private User $doctor;
    private User $orCoordinator;
    private Patient $patient;
    private OperatingRoom $room;
    private SurgicalTeam $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin    = $this->createUserWithRole('super_admin', 'Super Admin SBE');
        $this->admin         = $this->createUserWithRole('admin', 'Admin SBE');
        $this->doctor        = $this->createUserWithRole('doctor', 'Dr. Elena SBE');
        $this->orCoordinator = $this->createUserWithRole('or-coordinator', 'OR Coordinator SBE');

        $this->patient = Patient::create([
            'patient_no'    => 'PAT-SBE-' . strtoupper(uniqid()),
            'first_name'    => 'Gabriel',
            'last_name'     => 'Mendoza',
            'date_of_birth' => '1982-05-11',
            'gender'        => 'Male',
            'patient_type'  => 'inpatient',
            'is_active'     => true,
        ]);

        $this->room = OperatingRoom::create([
            'name'      => 'OR-SBE-' . strtoupper(uniqid()),
            'location'  => '3rd Floor Surgical Suite',
            'status'    => 'Available',
            'is_active' => true,
        ]);

        $this->team = SurgicalTeam::create([
            'name'       => 'Team SBE ' . strtoupper(uniqid()),
            'surgeon_id' => $this->doctor->id,
            'is_active'  => true,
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

    private function makeSchedule(string $urgency, string $approvalStatus, string $status = 'Scheduled'): SurgerySchedule
    {
        $req = SurgeryRequest::create([
            'request_no'          => 'SR-SBE-' . strtoupper(uniqid()),
            'patient_id'          => $this->patient->id,
            'doctor_id'           => $this->doctor->id,
            'procedure_name'      => "{$urgency} Procedure",
            'diagnosis'           => 'Confirmed Surgical Diagnosis',
            'clinical_indication' => 'Clinically indicated surgical intervention.',
            'urgency'             => $urgency,
            'status'              => $status,
            'requested_at'        => now(),
        ]);

        return SurgerySchedule::create([
            'surgery_request_id' => $req->id,
            'operating_room_id'  => $this->room->id,
            'surgical_team_id'   => $this->team->id,
            'scheduled_by'       => $this->orCoordinator->id,
            'scheduled_at'       => now()->addDay()->setTime(10, 0),
            'duration_minutes'   => 90,
            'status'             => $status,
            'readiness_status'   => 'Ready',
            'approval_status'    => $approvalStatus,
        ]);
    }

    public function test_elective_pending_approval_is_blocked_on_server_and_ui(): void
    {
        $schedule = $this->makeSchedule('Elective', 'Pending Approval');

        // UI shows Awaiting Admin Approval and disables Start Procedure
        $this->actingAs($this->orCoordinator)
            ->get(route('surgery.schedules.show', $schedule))
            ->assertOk()
            ->assertSee('Awaiting Admin Approval')
            ->assertDontSee('Start Procedure (In Progress)');

        // Direct HTTP PATCH request is blocked (422) — cannot bypass approval rules
        $this->actingAs($this->orCoordinator)
            ->patch(route('surgery.schedules.start', $schedule))
            ->assertStatus(422);

        $this->assertSame('Scheduled', $schedule->fresh()->status);
    }

    public function test_elective_approved_is_allowed_to_start(): void
    {
        $schedule = $this->makeSchedule('Elective', 'Approved');

        $this->actingAs($this->orCoordinator)
            ->get(route('surgery.schedules.show', $schedule))
            ->assertOk()
            ->assertSee('Start Procedure (In Progress)');

        $this->actingAs($this->orCoordinator)
            ->patch(route('surgery.schedules.start', $schedule))
            ->assertRedirect();

        $fresh = $schedule->fresh();
        $this->assertSame('In Progress', $fresh->status);
        $this->assertFalse((bool) $fresh->emergency_override_used);
    }

    public function test_urgent_pending_approval_is_blocked_and_approved_urgent_is_allowed(): void
    {
        $schedule = $this->makeSchedule('Urgent', 'Pending Approval');

        // Blocked while Pending Approval
        $this->actingAs($this->orCoordinator)
            ->patch(route('surgery.schedules.start', $schedule))
            ->assertStatus(422);
        $this->assertSame('Scheduled', $schedule->fresh()->status);

        // Admin expedites approval via existing workflow
        $this->actingAs($this->admin)
            ->patch(route('surgery.schedules.approve', $schedule), [
                'approval_status' => 'Approved',
                'approval_notes'  => 'Expedited approval for Urgent procedure.',
            ])
            ->assertRedirect();

        // Now OR Coordinator can start
        $this->actingAs($this->orCoordinator)
            ->patch(route('surgery.schedules.start', $schedule))
            ->assertRedirect();
        $this->assertSame('In Progress', $schedule->fresh()->status);
    }

    public function test_emergency_pending_approval_requires_justification_and_records_audit_without_faking_approval(): void
    {
        $schedule = $this->makeSchedule('Emergency', 'Pending Approval');

        // Missing justification is rejected by validation
        $this->actingAs($this->orCoordinator)
            ->patch(route('surgery.schedules.start', $schedule), [
                'emergency_justification' => '',
            ])
            ->assertSessionHasErrors('emergency_justification');
        $this->assertSame('Scheduled', $schedule->fresh()->status);

        // With clinical justification -> allowed, preserves actual approval_status, and creates audit trail
        $justification = 'Acute ruptured abdominal aortic aneurysm; immediate surgical hemostasis required.';

        $this->actingAs($this->orCoordinator)
            ->patch(route('surgery.schedules.start', $schedule), [
                'emergency_justification' => $justification,
            ])
            ->assertRedirect();

        $fresh = $schedule->fresh();
        $this->assertSame('In Progress', $fresh->status);
        $this->assertSame('Pending Approval', $fresh->approval_status, 'Must NOT silently mark schedule as Admin Approved.');
        $this->assertNull($fresh->approved_by);
        $this->assertTrue((bool) $fresh->emergency_override_used);
        $this->assertSame($this->orCoordinator->id, (int) $fresh->emergency_started_by);
        $this->assertNotNull($fresh->emergency_started_at);
        $this->assertSame($justification, $fresh->emergency_justification);
        $this->assertSame('Pending Approval', $fresh->emergency_approval_status_at_start);

        // Audit record exists with Schedule ID, user, justification, and approval status at start
        $log = ActivityLog::where('action', 'Emergency Surgery Started Without Admin Approval')
            ->where('loggable_type', SurgerySchedule::class)
            ->where('loggable_id', $schedule->id)
            ->where('user_id', $this->orCoordinator->id)
            ->first();

        $this->assertNotNull($log);
        $this->assertStringContainsString($justification, $log->description);
        $this->assertStringContainsString('Pending Approval', $log->description);

        // Emergency start exception is visible to Admin for monitoring
        $this->actingAs($this->admin)
            ->get(route('surgery.schedules.show', $schedule))
            ->assertOk()
            ->assertSee('Emergency Start Exception Recorded')
            ->assertSee($justification)
            ->assertSee($this->orCoordinator->name);
    }

    public function test_revision_requested_and_rejected_schedules_are_blocked_on_server_and_ui(): void
    {
        $revisionSchedule = $this->makeSchedule('Elective', 'Revision Requested');
        $this->actingAs($this->orCoordinator)
            ->get(route('surgery.schedules.show', $revisionSchedule))
            ->assertOk()
            ->assertSee('Schedule Revision Required');
        $this->actingAs($this->orCoordinator)
            ->patch(route('surgery.schedules.start', $revisionSchedule))
            ->assertStatus(422);

        $urgentRevision = $this->makeSchedule('Urgent', 'Revision Requested');
        $this->actingAs($this->orCoordinator)
            ->patch(route('surgery.schedules.start', $urgentRevision))
            ->assertStatus(422);

        foreach (['Elective', 'Urgent', 'Emergency'] as $urgency) {
            $rejectedSchedule = $this->makeSchedule($urgency, 'Rejected');
            $this->actingAs($this->orCoordinator)
                ->get(route('surgery.schedules.show', $rejectedSchedule))
                ->assertOk()
                ->assertSee('Schedule Rejected');

            $this->actingAs($this->orCoordinator)
                ->patch(route('surgery.schedules.start', $rejectedSchedule), [
                    'emergency_justification' => 'Attempting to bypass rejection.',
                ])
                ->assertStatus(422);
            $this->assertSame('Scheduled', $rejectedSchedule->fresh()->status);
        }
    }

    public function test_doctor_admin_super_admin_cannot_start_and_duplicate_start_is_blocked(): void
    {
        $approvedSchedule = $this->makeSchedule('Elective', 'Approved');

        // Doctor, Admin, and Super Admin are all blocked with 403 Forbidden
        $this->actingAs($this->doctor)->patch(route('surgery.schedules.start', $approvedSchedule))->assertStatus(403);
        $this->actingAs($this->admin)->patch(route('surgery.schedules.start', $approvedSchedule))->assertStatus(403);
        $this->actingAs($this->superAdmin)->patch(route('surgery.schedules.start', $approvedSchedule))->assertStatus(403);

        // Authorized OR Coordinator starts once -> succeeds
        $this->actingAs($this->orCoordinator)
            ->patch(route('surgery.schedules.start', $approvedSchedule))
            ->assertRedirect();
        $this->assertSame('In Progress', $approvedSchedule->fresh()->status);

        // Duplicate start is blocked (422)
        $this->actingAs($this->orCoordinator)
            ->patch(route('surgery.schedules.start', $approvedSchedule))
            ->assertStatus(422);
    }
}
