<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\OperatingRoom;
use App\Models\Patient;
use App\Models\Role;
use App\Models\SurgeryRequest;
use App\Models\SurgerySchedule;
use App\Models\SurgicalTeam;
use App\Models\SurgicalTeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SuperAdminSorsMonitoringTest extends TestCase
{
    use DatabaseTransactions;

    private User $superAdmin;
    private User $admin;
    private User $doctor;
    private User $orCoordinator;
    private User $orStaff;
    private Patient $patient;
    private OperatingRoom $room1;
    private OperatingRoom $room2;
    private SurgicalTeam $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin    = $this->createUserWithRole('super_admin', 'Super Admin Monitor');
        $this->admin         = $this->createUserWithRole('admin', 'Admin Reviewer');
        $this->doctor        = $this->createUserWithRole('doctor', 'Dr. Elena Santos');
        $this->orCoordinator = $this->createUserWithRole('or-coordinator', 'Coordinator Marco');
        $this->orStaff       = $this->createUserWithRole('or-staff', 'Nurse Paula');

        $this->patient = Patient::create([
            'patient_no'          => 'PAT-SAM-' . strtoupper(uniqid()),
            'first_name'          => 'Mateo',
            'last_name'           => 'Reyes',
            'date_of_birth'       => '1984-04-12',
            'gender'              => 'Male',
            'patient_type'        => 'inpatient',
            'attending_doctor_id' => $this->doctor->id,
            'is_active'           => true,
        ]);

        $this->room1 = OperatingRoom::create([
            'name'      => 'OR-SAM-1-' . strtoupper(uniqid()),
            'location'  => '4th Floor Surgical Suite',
            'status'    => 'Available',
            'is_active' => true,
        ]);

        $this->room2 = OperatingRoom::create([
            'name'      => 'OR-SAM-2-' . strtoupper(uniqid()),
            'location'  => '4th Floor Surgical Suite',
            'status'    => 'Available',
            'is_active' => true,
        ]);

        $this->team = SurgicalTeam::create([
            'name'       => 'Team SAM ' . strtoupper(uniqid()),
            'surgeon_id' => $this->doctor->id,
            'is_active'  => true,
        ]);

        SurgicalTeamMember::create([
            'surgical_team_id' => $this->team->id,
            'user_id'          => $this->orStaff->id,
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

    private function createAcceptedRequest(string $procedure, string $urgency = 'Elective'): SurgeryRequest
    {
        return SurgeryRequest::create([
            'request_no'             => 'SR-SAM-' . strtoupper(uniqid()),
            'patient_id'             => $this->patient->id,
            'doctor_id'              => $this->doctor->id,
            'procedure_name'         => $procedure,
            'diagnosis'              => 'Clinical Indication for ' . $procedure,
            'clinical_indication'    => 'Surgical management indicated.',
            'urgency'                => $urgency,
            'status'                 => 'Accepted',
            'requested_at'           => now(),
            'requested_surgery_date' => now()->addDays(4)->toDateString(),
        ]);
    }

    public function test_super_admin_can_monitor_full_sors_lifecycle_cancellations_postponements_delays_approvals_and_emergency_overrides(): void
    {
        // 1. Doctor-cancelled clinical request with an active OR schedule flagged for SORS release
        $doctorCancelReq = $this->createAcceptedRequest('Thyroid Lobectomy');
        $this->actingAs($this->orCoordinator)->post(route('surgery.schedules.store'), [
            'surgery_request_id' => $doctorCancelReq->id,
            'operating_room_id'  => $this->room1->id,
            'surgical_team_id'   => $this->team->id,
            'scheduled_at'       => now()->addDays(2)->setTime(8, 0)->format('Y-m-d H:i:s'),
            'duration_minutes'   => 60,
        ])->assertRedirect();

        $doctorCancelReason = 'Patient opted for radioiodine therapy after endocrinology consult.';
        $this->actingAs($this->doctor)->patch(route('surgery.requests.cancel', $doctorCancelReq), [
            'cancellation_reason' => $doctorCancelReason,
        ])->assertRedirect();

        // 2. Operationally cancelled OR schedule (clinical request stays Accepted)
        $opCancelReq = $this->createAcceptedRequest('Laparoscopic Herniorrhaphy');
        $this->actingAs($this->orCoordinator)->post(route('surgery.schedules.store'), [
            'surgery_request_id' => $opCancelReq->id,
            'operating_room_id'  => $this->room1->id,
            'surgical_team_id'   => $this->team->id,
            'scheduled_at'       => now()->addDays(3)->setTime(10, 0)->format('Y-m-d H:i:s'),
            'duration_minutes'   => 60,
        ])->assertRedirect();
        $opCancelSched = $opCancelReq->schedule()->firstOrFail();

        $opCancelReason = 'OR air-handling HEPA filter preventive maintenance required.';
        $this->actingAs($this->orCoordinator)->patch(route('surgery.schedules.cancel', $opCancelSched), [
            'cancellation_reason' => $opCancelReason,
        ])->assertRedirect();
        $this->assertSame('Accepted', $opCancelReq->fresh()->status);

        // 3. Postponed & Rescheduled surgery + Admin approval on replacement + 2 same-day delays
        $postponeReq = $this->createAcceptedRequest('Open Cholecystectomy', 'Urgent');
        $this->actingAs($this->orCoordinator)->post(route('surgery.schedules.store'), [
            'surgery_request_id' => $postponeReq->id,
            'operating_room_id'  => $this->room1->id,
            'surgical_team_id'   => $this->team->id,
            'scheduled_at'       => now()->addDays(4)->setTime(9, 0)->format('Y-m-d H:i:s'),
            'duration_minutes'   => 90,
        ])->assertRedirect();
        $origSched = $postponeReq->schedule()->firstOrFail();

        $postponeReason = 'Awaiting pre-op cardiology echocardiography clearance.';
        $this->actingAs($this->orCoordinator)->post(route('surgery.schedules.postpone', $origSched), [
            'postponement_reason' => $postponeReason,
            'scheduled_at'        => now()->addDays(6)->setTime(11, 0)->format('Y-m-d H:i:s'),
            'operating_room_id'   => $this->room2->id,
            'surgical_team_id'    => $this->team->id,
            'duration_minutes'    => 90,
        ])->assertRedirect();
        $replacementSched = SurgerySchedule::where('replaces_schedule_id', $origSched->id)->firstOrFail();

        $adminApprovalNotes = 'Replacement OR slot approved after cardiology clearance review.';
        $this->actingAs($this->admin)->patch(route('surgery.schedules.approve', $replacementSched), [
            'approval_status' => 'Approved',
            'approval_notes'  => $adminApprovalNotes,
        ])->assertRedirect();

        // Two chronological delays on the replacement schedule (actual_start remains null)
        $delay1Reason = 'Previous orthopedic operation overran by 35 minutes.';
        $delay2Reason = 'Blood bank cross-matching verification in progress.';
        $this->actingAs($this->orCoordinator)->post(route('surgery.schedules.delay', $replacementSched), [
            'delay_reason'           => $delay1Reason,
            'revised_expected_start' => $replacementSched->scheduled_at->copy()->addMinutes(40)->format('Y-m-d H:i:s'),
        ])->assertRedirect();
        $this->actingAs($this->orStaff)->post(route('surgery.schedules.delay', $replacementSched), [
            'delay_reason'           => $delay2Reason,
            'revised_expected_start' => $replacementSched->scheduled_at->copy()->addMinutes(85)->format('Y-m-d H:i:s'),
        ])->assertRedirect();
        $this->assertNull($replacementSched->fresh()->actual_start);

        // 4. Emergency surgery start WITHOUT prior Admin approval (audited override)
        $emergReq = $this->createAcceptedRequest('Exploratory Laparotomy', 'Emergency');
        $this->actingAs($this->orCoordinator)->post(route('surgery.schedules.store'), [
            'surgery_request_id' => $emergReq->id,
            'operating_room_id'  => $this->room2->id,
            'surgical_team_id'   => $this->team->id,
            'scheduled_at'       => now()->addDays(1)->setTime(15, 0)->format('Y-m-d H:i:s'),
            'duration_minutes'   => 90,
        ])->assertRedirect();
        $emergSched = $emergReq->schedule()->firstOrFail();

        $emergJustification = 'Ruptured viscus with hemodynamic instability requiring immediate laparotomy.';
        $this->actingAs($this->orCoordinator)->patch(route('surgery.schedules.start', $emergSched), [
            'emergency_justification' => $emergJustification,
        ])->assertRedirect();

        // ── VERIFY SUPER ADMIN OVERVIEW (SECTION 2A) ──
        $this->actingAs($this->superAdmin)
            ->get(route('surgery.dashboard'))
            ->assertOk()
            ->assertSee('SORS Subsystem Monitoring (Read-Only)')
            ->assertSee('SORS Lifecycle')
            ->assertSee('Emergency Starts Without Prior Admin Approval')
            ->assertSee('Monitoring &amp; Audit Only', false);

        // ── VERIFY SUPER ADMIN READ-ONLY REQUESTS & TIMELINE (SECTION 2B & 3) ──
        $this->actingAs($this->superAdmin)
            ->get(route('surgery.requests.index'))
            ->assertOk()
            ->assertSee('Super Admin Monitoring (Read-Only)')
            ->assertSee($doctorCancelReq->request_no)
            ->assertSee($this->patient->patient_no)
            ->assertDontSee('New Request');

        $this->actingAs($this->superAdmin)
            ->get(route('surgery.requests.show', $postponeReq))
            ->assertOk()
            ->assertSee('Super Admin Monitoring (Read-Only)')
            ->assertSee('Complete Surgery Lifecycle Timeline')
            ->assertSee('OR Schedule Postponed')
            ->assertSee('OR Schedule Approved')
            ->assertSee('Surgery Delay Reported')
            ->assertDontSee('id="cancel-request-trigger"', false)
            ->assertDontSee('id="raise-concern-trigger"', false)
            ->assertDontSee('Submit SORS Review');

        // ── VERIFY SUPER ADMIN READ-ONLY SCHEDULES & TIMELINE (SECTION 2C & 3) ──
        $this->actingAs($this->superAdmin)
            ->get(route('surgery.schedules.index'))
            ->assertOk()
            ->assertSee('Super Admin Monitoring (Read-Only)')
            ->assertSee($replacementSched->schedule_no)
            ->assertSee('Replacement')
            ->assertSee('Clinical: Accepted')
            ->assertDontSee('Schedule Surgery');

        $this->actingAs($this->superAdmin)
            ->get(route('surgery.schedules.show', $replacementSched))
            ->assertOk()
            ->assertSee('Complete Surgery Lifecycle Timeline')
            ->assertSee($delay1Reason)
            ->assertSee($delay2Reason)
            ->assertSee($adminApprovalNotes)
            ->assertDontSee('Save Approval Decision')
            ->assertDontSee('Save OR Readiness')
            ->assertDontSee('Postpone / Reschedule')
            ->assertDontSee('Cancel Schedule')
            ->assertDontSee('Report Delay');

        // ── VERIFY MONITORING HUB TABS D, E, F, G, H, I ──
        // Tab D: Cancelled Surgery Requests
        $this->actingAs($this->superAdmin)
            ->get(route('surgery.monitoring', ['tab' => 'cancelled-requests']))
            ->assertOk()
            ->assertSee($doctorCancelReq->request_no)
            ->assertSee($doctorCancelReason)
            ->assertSee('Pending SORS OR Release');

        // Tab E: Cancelled OR Schedules
        $this->actingAs($this->superAdmin)
            ->get(route('surgery.monitoring', ['tab' => 'cancelled-schedules']))
            ->assertOk()
            ->assertSee($opCancelSched->schedule_no)
            ->assertSee($opCancelReq->request_no)
            ->assertSee($opCancelReason)
            ->assertSee('Clinical: Accepted');

        // Tab F: Postponed & Rescheduled Surgeries
        $this->actingAs($this->superAdmin)
            ->get(route('surgery.monitoring', ['tab' => 'postponements']))
            ->assertOk()
            ->assertSee($origSched->schedule_no)
            ->assertSee($replacementSched->schedule_no)
            ->assertSee($postponeReason)
            ->assertSee($this->admin->name);

        // Tab G: Delayed Operations
        $this->actingAs($this->superAdmin)
            ->get(route('surgery.monitoring', ['tab' => 'delays']))
            ->assertOk()
            ->assertSee($replacementSched->schedule_no)
            ->assertSee($delay1Reason)
            ->assertSee($delay2Reason)
            ->assertSee('Not yet started');

        // Tab H: Admin Schedule Approval History
        $this->actingAs($this->superAdmin)
            ->get(route('surgery.monitoring', ['tab' => 'approval-history']))
            ->assertOk()
            ->assertSee($replacementSched->schedule_no)
            ->assertSee('OR Schedule Approved')
            ->assertSee($adminApprovalNotes)
            ->assertSee($this->admin->name);

        // Tab I: Emergency Surgery Start Exceptions
        $this->actingAs($this->superAdmin)
            ->get(route('surgery.monitoring', ['tab' => 'emergency-overrides']))
            ->assertOk()
            ->assertSee($emergSched->schedule_no)
            ->assertSee('Emergency Override Used')
            ->assertSee('Pending Approval')
            ->assertSee($emergJustification)
            ->assertSee($this->orCoordinator->name);
    }

    public function test_super_admin_cannot_perform_any_sors_clinical_operational_or_approval_mutation_and_other_roles_remain_enforced(): void
    {
        $req = $this->createAcceptedRequest('Diagnostic Laparoscopy');
        $schedule = SurgerySchedule::create([
            'surgery_request_id' => $req->id,
            'operating_room_id'  => $this->room1->id,
            'surgical_team_id'   => $this->team->id,
            'scheduled_by'       => $this->orCoordinator->id,
            'scheduled_at'       => now()->addDays(3)->setTime(9, 0),
            'duration_minutes'   => 60,
            'status'             => 'Scheduled',
            'readiness_status'   => 'Pending Prep',
            'approval_status'    => 'Pending Approval',
        ]);

        // ── ALL SUPER ADMIN MUTATION ATTEMPTS RETURN 403 ──
        $this->actingAs($this->superAdmin)->get(route('surgery.requests.create'))->assertStatus(403);
        $this->actingAs($this->superAdmin)->post(route('surgery.requests.store'), [
            'patient_id'     => $this->patient->id,
            'procedure_name' => 'Unauthorized',
            'urgency'        => 'Elective',
        ])->assertStatus(403);
        $this->actingAs($this->superAdmin)->get(route('surgery.requests.edit', $req))->assertStatus(403);
        $this->actingAs($this->superAdmin)->put(route('surgery.requests.update', $req), [])->assertStatus(403);
        $this->actingAs($this->superAdmin)->delete(route('surgery.requests.destroy', $req))->assertStatus(403);
        $this->actingAs($this->superAdmin)->patch(route('surgery.requests.cancel', $req), [
            'cancellation_reason' => 'Unauthorized Super Admin cancel.',
        ])->assertStatus(403);
        $this->actingAs($this->superAdmin)->patch(route('surgery.requests.review', $req), [
            'decision' => 'Rejected',
        ])->assertStatus(403);
        $this->actingAs($this->superAdmin)->post(route('surgery.requests.schedule-concern', $req), [
            'concern_notes' => 'Unauthorized Super Admin concern.',
        ])->assertStatus(403);

        $this->actingAs($this->superAdmin)->get(route('surgery.schedules.create'))->assertStatus(403);
        $this->actingAs($this->superAdmin)->post(route('surgery.schedules.store'), [
            'surgery_request_id' => $req->id,
            'operating_room_id'  => $this->room1->id,
            'scheduled_at'       => now()->addDays(5)->format('Y-m-d H:i:s'),
            'duration_minutes'   => 60,
        ])->assertStatus(403);
        $this->actingAs($this->superAdmin)->get(route('surgery.schedules.edit', $schedule))->assertStatus(403);
        $this->actingAs($this->superAdmin)->put(route('surgery.schedules.update', $schedule), [])->assertStatus(403);
        $this->actingAs($this->superAdmin)->delete(route('surgery.schedules.destroy', $schedule))->assertStatus(403);
        $this->actingAs($this->superAdmin)->patch(route('surgery.schedules.cancel', $schedule), [
            'cancellation_reason' => 'Unauthorized schedule cancel.',
        ])->assertStatus(403);
        $this->actingAs($this->superAdmin)->post(route('surgery.schedules.postpone', $schedule), [
            'postponement_reason' => 'Unauthorized postpone.',
            'scheduled_at'        => now()->addDays(7)->format('Y-m-d H:i:s'),
            'operating_room_id'   => $this->room2->id,
            'duration_minutes'    => 60,
        ])->assertStatus(403);
        $this->actingAs($this->superAdmin)->post(route('surgery.schedules.delay', $schedule), [
            'delay_reason'           => 'Unauthorized delay.',
            'revised_expected_start' => now()->addDays(3)->setTime(10, 0)->format('Y-m-d H:i:s'),
        ])->assertStatus(403);
        $this->actingAs($this->superAdmin)->patch(route('surgery.schedules.approve', $schedule), [
            'approval_status' => 'Approved',
        ])->assertStatus(403);
        $this->actingAs($this->superAdmin)->patch(route('surgery.schedules.readiness', $schedule), [
            'readiness_status' => 'Ready',
        ])->assertStatus(403);
        $this->actingAs($this->superAdmin)->patch(route('surgery.schedules.start', $schedule))->assertStatus(403);
        $this->actingAs($this->superAdmin)->patch(route('surgery.schedules.complete', $schedule))->assertStatus(403);

        // Confirm Super Admin has NO approval or operational SORS permissions
        $this->assertFalse($this->superAdmin->hasPermission('sors.schedules.approve'));
        $this->assertFalse($this->superAdmin->hasPermission('sors.schedules.manage'));
        $this->assertFalse($this->superAdmin->hasPermission('sors.readiness.update'));
        $this->assertFalse($this->superAdmin->hasPermission('sors.procedures.execute'));

        // ── ROLE SEPARATION CHECK ON MONITORING HUB & CROSS-ROLE BOUNDARIES ──
        $this->actingAs($this->doctor)->get(route('surgery.monitoring'))->assertStatus(403);
        $this->actingAs($this->orCoordinator)->get(route('surgery.monitoring'))->assertStatus(403);
        $this->actingAs($this->orStaff)->get(route('surgery.monitoring'))->assertStatus(403);
        $this->actingAs($this->admin)->get(route('surgery.monitoring'))->assertOk();

        // SORS Staff cannot cancel clinical request or self-approve
        $this->actingAs($this->orCoordinator)->patch(route('surgery.requests.cancel', $req), [
            'cancellation_reason' => 'SORS trying to cancel clinical request.',
        ])->assertStatus(403);
        $this->actingAs($this->orCoordinator)->patch(route('surgery.schedules.approve', $schedule), [
            'approval_status' => 'Approved',
        ])->assertStatus(403);

        // Admin cannot perform SORS operational mutations
        $this->actingAs($this->admin)->patch(route('surgery.schedules.cancel', $schedule), [
            'cancellation_reason' => 'Admin trying operational cancel.',
        ])->assertStatus(403);
        $this->actingAs($this->admin)->patch(route('surgery.schedules.start', $schedule))->assertStatus(403);
    }
}
