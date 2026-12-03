<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\OperatingRoom;
use App\Models\Patient;
use App\Models\Role;
use App\Models\SurgeryRequest;
use App\Models\SurgerySchedule;
use App\Models\SurgicalTeam;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DoctorSubmitSurgeryRequestFormTest extends TestCase
{
    use DatabaseTransactions;

    private User $doctor;
    private User $otherDoctor;
    private User $orCoordinator;
    private User $admin;
    private Patient $patient;
    private Patient $unauthorizedPatient;
    private OperatingRoom $room;
    private SurgicalTeam $team;

    protected function setUp(): void
    {
        parent::setUp();

        $this->doctor        = $this->createUserWithRole('doctor', 'Dr. Clara Santos');
        $this->otherDoctor   = $this->createUserWithRole('doctor', 'Dr. Miguel Reyes');
        $this->orCoordinator = $this->createUserWithRole('or-coordinator', 'Carlos Torres');
        $this->admin         = $this->createUserWithRole('admin', 'Hospital Admin');

        $this->patient = Patient::create([
            'patient_no'    => 'PAT-SRF-' . strtoupper(uniqid()),
            'first_name'    => 'Marco',
            'last_name'     => 'Villanueva',
            'date_of_birth' => '1984-03-19',
            'gender'        => 'Male',
            'patient_type'  => 'inpatient',
            'is_active'     => true,
        ]);

        Appointment::create([
            'appointment_no'   => 'APT-SRF-' . strtoupper(uniqid()),
            'patient_id'       => $this->patient->id,
            'doctor_id'        => $this->doctor->id,
            'department'       => 'Surgery',
            'scheduled_at'     => now()->addDay(),
            'duration_minutes' => 30,
            'type'             => 'In-Person Consultation',
            'status'           => 'Confirmed',
            'reason'           => 'Pre-op surgical consult',
        ]);

        $this->unauthorizedPatient = Patient::create([
            'patient_no'    => 'PAT-SRU-' . strtoupper(uniqid()),
            'first_name'    => 'Liza',
            'last_name'     => 'Domingo',
            'date_of_birth' => '1991-09-02',
            'gender'        => 'Female',
            'patient_type'  => 'inpatient',
            'is_active'     => true,
        ]);

        Appointment::create([
            'appointment_no'   => 'APT-SRU-' . strtoupper(uniqid()),
            'patient_id'       => $this->unauthorizedPatient->id,
            'doctor_id'        => $this->otherDoctor->id,
            'department'       => 'Surgery',
            'scheduled_at'     => now()->addDay(),
            'duration_minutes' => 30,
            'type'             => 'In-Person Consultation',
            'status'           => 'Confirmed',
            'reason'           => 'Exclusive surgical consult',
        ]);

        $this->room = OperatingRoom::create([
            'name'      => 'OR-SRF-' . strtoupper(uniqid()),
            'location'  => '3rd Floor Surgical Wing',
            'status'    => 'Available',
            'is_active' => true,
        ]);

        $this->team = SurgicalTeam::create([
            'name'       => 'Surgical Team SRF ' . strtoupper(uniqid()),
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

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'patient_id'             => $this->patient->id,
            'procedure_name'         => 'Laparoscopic Cholecystectomy',
            'urgency'                => 'Elective',
            'anesthesia_type'        => 'General Anesthesia',
            'estimated_duration'     => 90,
            'diagnosis'              => 'Symptomatic Cholelithiasis',
            'clinical_indication'    => 'Recurrent biliary colic episodes with sonographic gallstones.',
            'notes'                  => 'Prepare standard laparoscopic tower and cholangiography tray.',
            'requested_surgery_date' => now()->addDays(7)->toDateString(),
        ], $overrides);
    }

    public function test_submit_surgery_request_form_renders_required_fields_in_exact_order_with_catalog_support(): void
    {
        // Insert an active SORS catalog service to confirm reuse of existing catalog_services table
        DB::table('catalog_services')->insert([
            'code'       => 'SORS-TEST-' . strtoupper(uniqid()),
            'name'       => 'Laparoscopic Herniorrhaphy (Catalog)',
            'module'     => 'SORS',
            'category'   => 'General Surgery',
            'status'     => 'active',
            'version'    => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($this->doctor)->get(route('surgery.requests.create'));
        $response->assertOk();

        $response->assertSeeInOrder([
            'Patient',
            'Procedure Name',
            'Urgency',
            'Anesthesia Type',
            'Estimated Duration (Minutes)',
            'Pre-operative Diagnosis',
            'Clinical Indication / Reason for Surgery',
            'Clinical Notes / Special Requirements',
            'Requested Surgery Date',
        ]);

        $response->assertSee($this->patient->patient_no);
        $response->assertSee('id="patient-search"', false);
        $response->assertSee('id="patient-dropdown"', false);
        $response->assertSee('id="patient-options-list"', false);
        $response->assertSee('id="patient-match-count"', false);
        $response->assertSee('id="patient-empty-state"', false);
        $response->assertSee('data-value="' . $this->patient->id . '"', false);
        $response->assertSee('data-search="' . strtolower(trim($this->patient->patient_no . ' ' . $this->patient->last_name . ' ' . $this->patient->first_name)) . '"', false);
        $response->assertSee('Not Yet Determined');
        $response->assertSee('Laparoscopic Herniorrhaphy (Catalog)');
        $response->assertDontSee($this->unauthorizedPatient->patient_no);
    }

    public function test_doctor_can_submit_request_with_all_required_and_optional_fields(): void
    {
        $preferredDate = now()->addDays(10)->toDateString();

        $response = $this->actingAs($this->doctor)
            ->post(route('surgery.requests.store'), $this->validPayload([
                'requested_surgery_date' => $preferredDate,
            ]));

        $response->assertRedirect(route('surgery.requests.index'));

        $created = SurgeryRequest::where('doctor_id', $this->doctor->id)->latest('id')->firstOrFail();

        $this->assertSame($this->patient->id, (int) $created->patient_id);
        $this->assertSame('Laparoscopic Cholecystectomy', $created->procedure_name);
        $this->assertSame('Elective', $created->urgency);
        $this->assertSame('General Anesthesia', $created->anesthesia_type);
        $this->assertSame(90, (int) $created->estimated_duration);
        $this->assertSame('Symptomatic Cholelithiasis', $created->diagnosis);
        $this->assertSame('Recurrent biliary colic episodes with sonographic gallstones.', $created->clinical_indication);
        $this->assertSame('Prepare standard laparoscopic tower and cholangiography tray.', $created->notes);
        $this->assertSame($preferredDate, $created->requested_surgery_date?->toDateString());
        $this->assertSame('Pending', $created->status);

        // Requested surgery date MUST NOT automatically create an OR schedule / booking
        $this->assertNull($created->schedule);
        $this->assertDatabaseMissing('surgery_schedules', ['surgery_request_id' => $created->id]);
    }

    public function test_doctor_can_submit_request_with_all_optional_fields_empty(): void
    {
        $response = $this->actingAs($this->doctor)
            ->post(route('surgery.requests.store'), [
                'patient_id'             => $this->patient->id,
                'procedure_name'         => 'Diagnostic Laparoscopy',
                'urgency'                => 'Urgent',
                'anesthesia_type'        => '',
                'estimated_duration'     => '',
                'diagnosis'              => 'Unexplained Acute Abdominal Pain',
                'clinical_indication'    => 'Equivocal CT findings with persistent peritoneal signs.',
                'notes'                  => '',
                'requested_surgery_date' => '',
            ]);

        $response->assertRedirect(route('surgery.requests.index'));

        $created = SurgeryRequest::where('doctor_id', $this->doctor->id)->latest('id')->firstOrFail();
        $this->assertNull($created->anesthesia_type);
        $this->assertNull($created->estimated_duration);
        $this->assertNull($created->notes);
        $this->assertNull($created->requested_surgery_date);
        $this->assertNull($created->schedule);

        // Request detail view renders cleanly with optional fields empty
        $this->actingAs($this->doctor)
            ->get(route('surgery.requests.show', $created))
            ->assertOk()
            ->assertSee('Not Yet Determined')
            ->assertSee('Not specified')
            ->assertSee('Equivocal CT findings with persistent peritoneal signs.');
    }

    public function test_validation_rejects_invalid_patient_missing_required_fields_and_invalid_duration(): void
    {
        // Invalid non-existent patient ID -> validation error
        $this->actingAs($this->doctor)
            ->post(route('surgery.requests.store'), $this->validPayload(['patient_id' => 999999999]))
            ->assertSessionHasErrors('patient_id');

        // Unauthorized patient owned by another doctor -> 403 Forbidden
        $this->actingAs($this->doctor)
            ->post(route('surgery.requests.store'), $this->validPayload(['patient_id' => $this->unauthorizedPatient->id]))
            ->assertStatus(403);

        // Missing procedure_name
        $this->actingAs($this->doctor)
            ->post(route('surgery.requests.store'), $this->validPayload(['procedure_name' => '']))
            ->assertSessionHasErrors('procedure_name');

        // Missing pre-operative diagnosis
        $this->actingAs($this->doctor)
            ->post(route('surgery.requests.store'), $this->validPayload(['diagnosis' => '']))
            ->assertSessionHasErrors('diagnosis');

        // Missing clinical indication
        $this->actingAs($this->doctor)
            ->post(route('surgery.requests.store'), $this->validPayload(['clinical_indication' => '']))
            ->assertSessionHasErrors('clinical_indication');

        // Invalid estimated durations (0, negative, non-numeric)
        foreach ([0, -30, 'ninety'] as $badDuration) {
            $this->actingAs($this->doctor)
                ->post(route('surgery.requests.store'), $this->validPayload(['estimated_duration' => $badDuration]))
                ->assertSessionHasErrors('estimated_duration');
        }
    }

    public function test_all_urgency_levels_and_anesthesia_options_including_not_yet_determined_are_accepted(): void
    {
        foreach (['Elective', 'Urgent', 'Emergency'] as $urgency) {
            $this->actingAs($this->doctor)
                ->post(route('surgery.requests.store'), $this->validPayload([
                    'urgency'        => $urgency,
                    'procedure_name' => "Procedure {$urgency}",
                ]))
                ->assertRedirect(route('surgery.requests.index'));

            $latest = SurgeryRequest::where('procedure_name', "Procedure {$urgency}")->latest('id')->firstOrFail();
            $this->assertSame($urgency, $latest->urgency);
        }

        foreach ([
            'General Anesthesia',
            'Spinal Anesthesia',
            'Epidural Anesthesia',
            'Local / Sedation',
            'Not Yet Determined',
        ] as $anesthesia) {
            $this->actingAs($this->doctor)
                ->post(route('surgery.requests.store'), $this->validPayload([
                    'anesthesia_type' => $anesthesia,
                    'procedure_name'  => "Anesthesia {$anesthesia}",
                ]))
                ->assertRedirect(route('surgery.requests.index'));

            $latest = SurgeryRequest::where('procedure_name', "Anesthesia {$anesthesia}")->latest('id')->firstOrFail();
            $this->assertSame($anesthesia, $latest->anesthesia_type);
        }
    }

    public function test_doctor_to_sors_to_admin_workflow_and_date_separation_remain_intact(): void
    {
        $preferredDate = now()->addDays(6)->toDateString();
        $actualOrDate  = now()->addDays(9)->setTime(10, 30);

        // 1. Doctor submits request with preferred date -> NO schedule created
        $this->actingAs($this->doctor)
            ->post(route('surgery.requests.store'), $this->validPayload([
                'urgency'                => 'Urgent',
                'anesthesia_type'        => 'Not Yet Determined',
                'requested_surgery_date' => $preferredDate,
            ]))
            ->assertRedirect(route('surgery.requests.index'));

        $req = SurgeryRequest::where('doctor_id', $this->doctor->id)->latest('id')->firstOrFail();
        $this->assertNull($req->schedule);

        // 2. Request appears in SORS Staff queue & detail page with clinical indication and preferred date
        $this->actingAs($this->orCoordinator)
            ->get(route('surgery.requests.index'))
            ->assertOk()
            ->assertSee($req->request_no);

        $this->actingAs($this->orCoordinator)
            ->get(route('surgery.requests.show', $req))
            ->assertOk()
            ->assertSee($req->clinical_indication)
            ->assertSee($req->requested_surgery_date->format('F d, Y'));

        // 2b. SORS Staff accepts the Pending clinical request for OR scheduling
        $this->actingAs($this->orCoordinator)
            ->patch(route('surgery.requests.review', $req), [
                'decision' => 'Accepted',
            ])
            ->assertRedirect();
        $this->assertSame('Accepted', $req->fresh()->status);

        // 3. SORS Staff creates the actual proposed OR schedule on a different date -> preferred date is NOT overwritten
        $this->actingAs($this->orCoordinator)
            ->post(route('surgery.schedules.store'), [
                'surgery_request_id' => $req->id,
                'operating_room_id'  => $this->room->id,
                'surgical_team_id'   => $this->team->id,
                'scheduled_at'       => $actualOrDate->format('Y-m-d H:i:s'),
                'duration_minutes'   => 90,
            ])
            ->assertRedirect(route('surgery.schedules.index'));

        $req->refresh();
        $schedule = $req->schedule()->firstOrFail();
        $this->assertSame($preferredDate, $req->requested_surgery_date->toDateString());
        $this->assertSame($actualOrDate->toDateString(), $schedule->scheduled_at->toDateString());
        $this->assertNotSame($req->requested_surgery_date->toDateString(), $schedule->scheduled_at->toDateString());

        // 4. Admin can review and approve the proposed OR schedule
        $this->actingAs($this->admin)
            ->patch(route('surgery.schedules.approve', $schedule), [
                'approval_status' => 'Approved',
                'approval_notes'  => 'Approved for OR allocation.',
            ])
            ->assertRedirect();
        $this->assertSame('Approved', $schedule->fresh()->approval_status);

        // 5. Doctor remains blocked (403) from SORS operational & approval actions
        $this->actingAs($this->doctor)->get(route('surgery.schedules.create'))->assertStatus(403);
        $this->actingAs($this->doctor)->patch(route('surgery.schedules.approve', $schedule), ['approval_status' => 'Approved'])->assertStatus(403);
        $this->actingAs($this->doctor)->patch(route('surgery.schedules.readiness', $schedule), ['readiness_status' => 'Ready'])->assertStatus(403);
        $this->actingAs($this->doctor)->patch(route('surgery.schedules.start', $schedule))->assertStatus(403);
    }

    public function test_legacy_surgery_requests_with_null_new_fields_remain_intact_and_viewable(): void
    {
        $legacy = SurgeryRequest::create([
            'request_no'     => 'SR-LEG-' . strtoupper(uniqid()),
            'patient_id'     => $this->patient->id,
            'doctor_id'      => $this->doctor->id,
            'procedure_name' => 'Legacy Open Appendectomy',
            'diagnosis'      => 'Acute Appendicitis',
            'urgency'        => 'Emergency',
            'status'         => 'Pending',
            'requested_at'   => now()->subDays(2),
        ]);

        $this->actingAs($this->doctor)
            ->get(route('surgery.requests.show', $legacy))
            ->assertOk()
            ->assertSee('Legacy Open Appendectomy');

        $this->actingAs($this->orCoordinator)
            ->get(route('surgery.requests.show', $legacy))
            ->assertOk()
            ->assertSee('Legacy Open Appendectomy');
    }
}
