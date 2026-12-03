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

class SorsSchedulingAssociationLockTest extends TestCase
{
    use DatabaseTransactions;

    private User $superAdmin;
    private User $admin;
    private User $doctor;
    private User $orCoordinator;
    private Patient $patient1;
    private Patient $patient2;
    private OperatingRoom $room1;
    private OperatingRoom $room2;
    private SurgicalTeam $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin    = $this->createUserWithRole('super_admin', 'Super Admin SAL');
        $this->admin         = $this->createUserWithRole('admin', 'Admin SAL');
        $this->doctor        = $this->createUserWithRole('doctor', 'Dr. Clara SAL');
        $this->orCoordinator = $this->createUserWithRole('or-coordinator', 'Coordinator Carlos SAL');

        $this->patient1 = Patient::create([
            'patient_no'    => 'PAT-SAL1-' . strtoupper(uniqid()),
            'first_name'    => 'Juan',
            'last_name'     => 'Dela Cruz',
            'date_of_birth' => '1985-04-10',
            'gender'        => 'Male',
            'patient_type'  => 'inpatient',
            'is_active'     => true,
        ]);

        $this->patient2 = Patient::create([
            'patient_no'    => 'PAT-SAL2-' . strtoupper(uniqid()),
            'first_name'    => 'Maria',
            'last_name'     => 'Santos',
            'date_of_birth' => '1990-07-18',
            'gender'        => 'Female',
            'patient_type'  => 'inpatient',
            'is_active'     => true,
        ]);

        $this->room1 = OperatingRoom::create([
            'name'      => 'OR-SAL-1-' . strtoupper(uniqid()),
            'location'  => '3rd Floor Surgical Suite',
            'status'    => 'Available',
            'is_active' => true,
        ]);

        $this->room2 = OperatingRoom::create([
            'name'      => 'OR-SAL-2-' . strtoupper(uniqid()),
            'location'  => '3rd Floor Surgical Suite',
            'status'    => 'Available',
            'is_active' => true,
        ]);

        $this->team = SurgicalTeam::create([
            'name'       => 'Surgical Team SAL ' . strtoupper(uniqid()),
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

    private function makeRequest(Patient $patient, string $status, string $urgency = 'Elective', string $procedure = 'Appendectomy'): SurgeryRequest
    {
        return SurgeryRequest::create([
            'request_no'             => 'SR-SAL-' . strtoupper(uniqid()),
            'patient_id'             => $patient->id,
            'doctor_id'              => $this->doctor->id,
            'procedure_name'         => $procedure,
            'diagnosis'              => 'Confirmed Diagnosis',
            'clinical_indication'    => 'Clinically indicated operative procedure.',
            'urgency'                => $urgency,
            'anesthesia_type'        => 'General Anesthesia',
            'estimated_duration'     => 75,
            'status'                 => $status,
            'requested_at'           => now(),
            'requested_surgery_date' => now()->addDays(4)->toDateString(),
        ]);
    }

    // ════════════════════════════════════════════════════════════════════════
    // 1. CREATE OR SCHEDULE — ACCEPTED REQUESTS ONLY & DUPLICATE PREVENTION
    // ════════════════════════════════════════════════════════════════════════

    public function test_create_schedule_displays_and_accepts_only_eligible_accepted_requests_and_blocks_all_others(): void
    {
        $acceptedElective  = $this->makeRequest($this->patient1, 'Accepted', 'Elective', 'Accepted Elective Cholecystectomy');
        $acceptedEmergency = $this->makeRequest($this->patient2, 'Accepted', 'Emergency', 'Accepted Emergency Craniotomy');
        $pendingReq        = $this->makeRequest($this->patient1, 'Pending', 'Urgent', 'Pending Hernia Repair');
        $rejectedReq       = $this->makeRequest($this->patient1, 'Rejected', 'Elective', 'Rejected Lipoma Excision');
        $cancelledReq      = $this->makeRequest($this->patient1, 'Cancelled', 'Elective', 'Cancelled Thyroidectomy');
        $completedReq      = $this->makeRequest($this->patient1, 'Completed', 'Elective', 'Completed Colectomy');

        // Create schedule page shows ONLY eligible Accepted requests (including Emergency)
        $response = $this->actingAs($this->orCoordinator)->get(route('surgery.schedules.create'));
        $response->assertOk();
        $response->assertSee('Accepted Surgery Request');
        $response->assertSee('-- Select Accepted Surgery Request --');
        $response->assertSee('Select an accepted Doctor surgery request to create its Operating Room schedule. Clinical request information cannot be modified here.');

        $response->assertSee($acceptedElective->request_no);
        $response->assertSee($acceptedEmergency->request_no);
        $response->assertDontSee($pendingReq->request_no);
        $response->assertDontSee($rejectedReq->request_no);
        $response->assertDontSee($cancelledReq->request_no);
        $response->assertDontSee($completedReq->request_no);

        // Direct HTTP POST blocked for Pending, Rejected, Cancelled, and Completed requests
        foreach ([$pendingReq, $rejectedReq, $cancelledReq, $completedReq] as $ineligible) {
            $this->actingAs($this->orCoordinator)
                ->post(route('surgery.schedules.store'), [
                    'surgery_request_id' => $ineligible->id,
                    'operating_room_id'  => $this->room1->id,
                    'surgical_team_id'   => $this->team->id,
                    'scheduled_at'       => now()->addDays(3)->setTime(9, 0)->format('Y-m-d H:i:s'),
                    'duration_minutes'   => 60,
                ])
                ->assertSessionHasErrors('surgery_request_id');
        }

        // Accepted Emergency request CAN be scheduled
        $this->actingAs($this->orCoordinator)
            ->post(route('surgery.schedules.store'), [
                'surgery_request_id' => $acceptedEmergency->id,
                'operating_room_id'  => $this->room1->id,
                'surgical_team_id'   => $this->team->id,
                'scheduled_at'       => now()->addDays(2)->setTime(8, 0)->format('Y-m-d H:i:s'),
                'duration_minutes'   => 90,
            ])
            ->assertRedirect(route('surgery.schedules.index'));

        // Clinical request stays Accepted while schedule is created as Scheduled / Pending Approval
        $this->assertSame('Accepted', $acceptedEmergency->fresh()->status);
        $this->assertDatabaseHas('surgery_schedules', [
            'surgery_request_id' => $acceptedEmergency->id,
            'status'             => 'Scheduled',
            'approval_status'    => 'Pending Approval',
        ]);

        // Duplicate active schedule for the SAME accepted request is blocked!
        $this->actingAs($this->orCoordinator)
            ->post(route('surgery.schedules.store'), [
                'surgery_request_id' => $acceptedEmergency->id,
                'operating_room_id'  => $this->room2->id,
                'surgical_team_id'   => $this->team->id,
                'scheduled_at'       => now()->addDays(4)->setTime(11, 0)->format('Y-m-d H:i:s'),
                'duration_minutes'   => 90,
            ])
            ->assertSessionHasErrors('surgery_request_id');

        // And the already-scheduled request no longer appears on Create OR Schedule
        $this->actingAs($this->orCoordinator)
            ->get(route('surgery.schedules.create'))
            ->assertOk()
            ->assertDontSee($acceptedEmergency->request_no)
            ->assertSee($acceptedElective->request_no);
    }

    public function test_sors_staff_can_accept_pending_request_and_then_schedule_it(): void
    {
        $pending = $this->makeRequest($this->patient1, 'Pending', 'Urgent', 'Urgent Appendectomy');

        // Unauthorized roles cannot accept/review
        foreach ([$this->doctor, $this->admin, $this->superAdmin] as $unauth) {
            $this->actingAs($unauth)
                ->patch(route('surgery.requests.review', $pending), ['decision' => 'Accepted'])
                ->assertStatus(403);
        }

        // OR Coordinator accepts the Pending request
        $this->actingAs($this->orCoordinator)
            ->patch(route('surgery.requests.review', $pending), ['decision' => 'Accepted'])
            ->assertRedirect();

        $this->assertSame('Accepted', $pending->fresh()->status);
        $this->assertTrue(ActivityLog::where('action', 'Surgery Request Accepted')->where('loggable_id', $pending->id)->exists());

        // Now it appears on Create OR Schedule and can be scheduled
        $this->actingAs($this->orCoordinator)
            ->get(route('surgery.schedules.create'))
            ->assertOk()
            ->assertSee($pending->request_no);
    }

    // ════════════════════════════════════════════════════════════════════════
    // 2. EDIT OR SCHEDULE — PERMANENTLY LOCKED SURGERY REQUEST ASSOCIATION
    // ════════════════════════════════════════════════════════════════════════

    public function test_edit_schedule_locks_surgery_request_in_ui_and_rejects_direct_http_tampering(): void
    {
        $req1 = $this->makeRequest($this->patient1, 'Accepted', 'Elective', 'Original Laparoscopic Cholecystectomy');
        $req2 = $this->makeRequest($this->patient2, 'Accepted', 'Urgent', 'Different Patient Thyroidectomy');

        $schedule = SurgerySchedule::create([
            'surgery_request_id' => $req1->id,
            'operating_room_id'  => $this->room1->id,
            'surgical_team_id'   => $this->team->id,
            'scheduled_by'       => $this->orCoordinator->id,
            'scheduled_at'       => now()->addDays(3)->setTime(9, 0),
            'duration_minutes'   => 75,
            'status'             => 'Scheduled',
            'approval_status'    => 'Pending Approval',
        ]);

        // UI renders linked request read-only with NO surgery_request_id input or dropdown
        $editResponse = $this->actingAs($this->orCoordinator)->get(route('surgery.schedules.edit', $schedule));
        $editResponse->assertOk();
        $editResponse->assertSee($req1->request_no);
        $editResponse->assertSee('Original Laparoscopic Cholecystectomy');
        $editResponse->assertSee('Dela Cruz, Juan');
        $editResponse->assertSee($this->doctor->name);
        $editResponse->assertSee('This clinical surgery request is permanently linked to this OR schedule. The request association cannot be changed.');
        $editResponse->assertDontSee('name="surgery_request_id"', false);
        $editResponse->assertDontSee($req2->request_no);

        // Direct HTTP PUT attempting to swap surgery_request_id to req2 is REJECTED
        $this->actingAs($this->orCoordinator)
            ->put(route('surgery.schedules.update', $schedule), [
                'surgery_request_id' => $req2->id,
                'operating_room_id'  => $this->room2->id,
                'surgical_team_id'   => $this->team->id,
                'scheduled_at'       => now()->addDays(4)->setTime(10, 0)->format('Y-m-d H:i:s'),
                'duration_minutes'   => 90,
                'notes'              => 'Attempting to swap linked clinical request.',
            ])
            ->assertSessionHasErrors('surgery_request_id');

        // Database association remains completely intact
        $this->assertSame($req1->id, (int) $schedule->fresh()->surgery_request_id);

        // Legitimate operational update (without surgery_request_id) succeeds and keeps req1 linked
        $this->actingAs($this->orCoordinator)
            ->put(route('surgery.schedules.update', $schedule), [
                'operating_room_id' => $this->room2->id,
                'surgical_team_id'  => $this->team->id,
                'scheduled_at'      => now()->addDays(4)->setTime(10, 0)->format('Y-m-d H:i:s'),
                'duration_minutes'  => 90,
                'notes'             => 'Moved to OR-2 with laparoscopic tower.',
            ])
            ->assertRedirect(route('surgery.schedules.show', $schedule));

        $updated = $schedule->fresh();
        $this->assertSame($req1->id, (int) $updated->surgery_request_id);
        $this->assertSame($this->room2->id, (int) $updated->operating_room_id);
    }

    // ════════════════════════════════════════════════════════════════════════
    // 3. POSTPONE & CANCEL — PRESERVE ORIGINAL CLINICAL REQUEST ASSOCIATION
    // ════════════════════════════════════════════════════════════════════════

    public function test_postpone_and_cancel_preserve_original_clinical_request_and_allow_rebooking_after_cancel(): void
    {
        $req = $this->makeRequest($this->patient1, 'Accepted', 'Elective', 'Elective Hernia Repair');

        $original = SurgerySchedule::create([
            'surgery_request_id' => $req->id,
            'operating_room_id'  => $this->room1->id,
            'surgical_team_id'   => $this->team->id,
            'scheduled_by'       => $this->orCoordinator->id,
            'scheduled_at'       => now()->addDays(2)->setTime(9, 0),
            'duration_minutes'   => 60,
            'status'             => 'Scheduled',
            'approval_status'    => 'Approved',
            'approved_by'        => $this->admin->id,
            'approved_at'        => now(),
        ]);

        // 1. Postpone preserves original request association & creates replacement requiring Admin approval
        $this->actingAs($this->orCoordinator)
            ->post(route('surgery.schedules.postpone', $original), [
                'postponement_reason' => 'Patient requested rescheduling due to family emergency.',
                'scheduled_at'        => now()->addDays(5)->setTime(11, 0)->format('Y-m-d H:i:s'),
                'operating_room_id'   => $this->room2->id,
                'surgical_team_id'    => $this->team->id,
                'duration_minutes'    => 60,
            ])
            ->assertRedirect();

        $replacement = SurgerySchedule::where('replaces_schedule_id', $original->id)->firstOrFail();
        $this->assertSame($req->id, (int) $original->fresh()->surgery_request_id);
        $this->assertSame($req->id, (int) $replacement->surgery_request_id);
        $this->assertSame('Accepted', $req->fresh()->status);
        $this->assertSame('Pending Approval', $replacement->approval_status);

        // 2. Cancel the replacement OR schedule -> preserves clinical request as Accepted & allows rebooking later
        $this->actingAs($this->orCoordinator)
            ->patch(route('surgery.schedules.cancel', $replacement), [
                'cancellation_reason' => 'OR-2 sterilization cycle extended; slot released for rebooking.',
            ])
            ->assertRedirect();

        $this->assertSame('Cancelled', $replacement->fresh()->status);
        $this->assertSame($req->id, (int) $replacement->fresh()->surgery_request_id);
        $this->assertSame('Accepted', $req->fresh()->status);

        // Because the request is still Accepted with no active schedule, SORS Staff can rebook it!
        $this->actingAs($this->orCoordinator)
            ->get(route('surgery.schedules.create'))
            ->assertOk()
            ->assertSee($req->request_no);

        $this->actingAs($this->orCoordinator)
            ->post(route('surgery.schedules.store'), [
                'surgery_request_id' => $req->id,
                'operating_room_id'  => $this->room1->id,
                'surgical_team_id'   => $this->team->id,
                'scheduled_at'       => now()->addDays(7)->setTime(13, 0)->format('Y-m-d H:i:s'),
                'duration_minutes'   => 60,
            ])
            ->assertRedirect(route('surgery.schedules.index'));

        $this->assertCount(3, $req->schedules()->get());
    }
}
