<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MediSenseAnalysisWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    private User $doctor;
    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $doctorRole = Role::firstOrCreate(
            ['slug' => 'doctor'],
            ['name' => 'Doctor', 'slug' => 'doctor', 'dashboard_route' => 'doctor.dashboard']
        );

        $this->doctor = User::create([
            'name'        => 'Dr. MediSense Physician',
            'email'       => 'medisense_doc_' . uniqid() . '@dtcs.test',
            'password'    => bcrypt('password'),
            'employee_id' => 'EMP-' . rand(1000, 9999),
            'department'  => 'Clinical',
            'is_active'   => true,
        ]);
        $this->doctor->roles()->attach($doctorRole);

        $this->patient = Patient::create([
            'patient_no'        => 'PAT-' . rand(10000, 99999),
            'first_name'        => 'Elena',
            'last_name'         => 'Rostova',
            'date_of_birth'     => '1984-06-15',
            'gender'            => 'Female',
            'blood_type'        => 'O+',
            'patient_type'      => 'Inpatient',
            'ward'              => 'East Wing Ward 4',
            'bed_number'        => '14',
            'clinical_findings' => 'Patient presents with sharp left flank pain radiating to groin, mild nausea, and low-grade pyrexia.',
        ]);
    }

    /**
     * Test workspace view renders without any mock or development labels.
     */
    public function test_medisense_workspace_renders_cleanly_without_mock_labels(): void
    {
        $response = $this->actingAs($this->doctor)->get(route('medisense.show', $this->patient));

        $response->assertOk();
        $response->assertSee('MediSense AI Clinical Engine');
        $response->assertSee('Decision Support Active');
        $response->assertSee('Clinical Decision Support Functions');
        $response->assertSee('Select a task to execute MediSense analysis');

        // Verify the word "mock" does not appear anywhere in user-facing text
        $content = $response->getContent();
        $this->assertStringNotContainsString('Mock AI Provider', $content);
        $this->assertStringNotContainsString('Clinical Engine (Development)', $content);
    }

    /**
     * Test all 4 clinical decision support tasks return rich, active AI results.
     */
    public function test_all_four_clinical_decision_support_tasks_return_active_results(): void
    {
        $tasks = [
            'SYMPTOM_ASSESSMENT'          => 'Symptom Assessment',
            'DIAGNOSTIC_ASSISTANCE'       => 'Diagnostic Assistance',
            'TREATMENT_RECOMMENDATION'    => 'Treatment Recommendation',
            'CLINICAL_SERVICE_ASSISTANCE' => 'Clinical Service Assistance',
        ];

        foreach ($tasks as $taskKey => $taskLabel) {
            $response = $this->actingAs($this->doctor)->postJson(route('medisense.analyze', $this->patient), [
                'task' => $taskKey,
            ]);

            $response->assertOk();
            $response->assertJson(['success' => true]);

            $data = $response->json('data');
            $this->assertNotNull($data);
            $this->assertEquals($taskKey, $data['task']);

            // Verify summary is rich and clinically sound
            $this->assertNotEmpty($data['summary']);
            $this->assertStringNotContainsString('Mock', $data['summary']);
            $this->assertStringNotContainsString('Stage 1', $data['summary']);
            $this->assertStringNotContainsString('No AI clinical reasoning was performed', $data['summary']);

            // Verify Key Findings (clinical_considerations) exist
            $this->assertIsArray($data['clinical_considerations']);
            $this->assertNotEmpty($data['clinical_considerations'], "Task {$taskKey} must provide clinical considerations");

            // Verify Next Steps exist
            $nextSteps = array_merge(
                $data['diagnostic_considerations'] ?? [],
                $data['treatment_considerations'] ?? [],
                $data['clinical_service_considerations'] ?? []
            );
            $this->assertNotEmpty($nextSteps, "Task {$taskKey} must provide suggested next steps");

            // Verify interaction is logged as active
            $this->assertDatabaseHas('medisense_interactions', [
                'patient_id' => $this->patient->id,
                'user_id'    => $this->doctor->id,
                'task'       => $taskKey,
                'provider'   => 'MediSense AI Engine',
            ]);
        }
    }

    /**
     * Test tailored results for the user-specified cardiopulmonary case presentation:
     * "Patient reports chest pain, shortness of breath, occasional dizziness, and fatigue for two days.
     *  Physical examination shows elevated blood pressure and mild chest tenderness."
     */
    public function test_cardiopulmonary_patient_findings_generate_tailored_clinical_results(): void
    {
        $findings = 'Patient reports chest pain, shortness of breath, occasional dizziness, and fatigue for two days. Physical examination shows elevated blood pressure and mild chest tenderness.';

        $cardioPatient = Patient::create([
            'patient_no'        => 'PAT-' . rand(10000, 99999),
            'first_name'        => 'Arthur',
            'last_name'         => 'Pendelton',
            'date_of_birth'     => '1968-03-22',
            'gender'            => 'Male',
            'blood_type'        => 'A+',
            'patient_type'      => 'Inpatient',
            'ward'              => 'Cardiology Step-down',
            'bed_number'        => '08',
            'clinical_findings' => $findings,
        ]);

        // 1. Symptom Assessment
        $symptomRes = $this->actingAs($this->doctor)->postJson(route('medisense.analyze', $cardioPatient), [
            'task'              => 'SYMPTOM_ASSESSMENT',
            'clinical_findings' => $findings,
        ]);
        $symptomRes->assertOk();
        $symptomData = $symptomRes->json('data');
        $this->assertStringContainsString('cardiopulmonary presentation', strtolower($symptomData['summary']));
        $this->assertStringContainsString('acute coronary syndrome', strtolower($symptomData['summary']));
        $this->assertStringNotContainsString('mock', strtolower(json_encode($symptomData)));

        // Verify key clinical considerations address the 2-day duration, chest tenderness, and elevated BP
        $symptomConsiderations = implode(' ', $symptomData['clinical_considerations']);
        $this->assertStringContainsString('chest tenderness', strtolower($symptomConsiderations));
        $this->assertStringContainsString('dizziness', strtolower($symptomConsiderations));
        $this->assertStringContainsString('heart score', strtolower($symptomConsiderations));

        // 2. Diagnostic Assistance
        $diagRes = $this->actingAs($this->doctor)->postJson(route('medisense.analyze', $cardioPatient), [
            'task'              => 'DIAGNOSTIC_ASSISTANCE',
            'clinical_findings' => $findings,
        ]);
        $diagRes->assertOk();
        $diagData = $diagRes->json('data');
        $diagNextSteps = implode(' ', $diagData['diagnostic_considerations']);
        $this->assertStringContainsString('troponin', strtolower($diagNextSteps));
        $this->assertStringContainsString('ecg', strtolower($diagNextSteps));
        $this->assertStringContainsString('radiography', strtolower($diagNextSteps));

        // 3. Treatment Recommendation
        $txRes = $this->actingAs($this->doctor)->postJson(route('medisense.analyze', $cardioPatient), [
            'task'              => 'TREATMENT_RECOMMENDATION',
            'clinical_findings' => $findings,
        ]);
        $txRes->assertOk();
        $txData = $txRes->json('data');
        $txSteps = implode(' ', $txData['treatment_considerations']);
        $this->assertStringContainsString('aspirin', strtolower($txSteps));
        $this->assertStringContainsString('nitroglycerin', strtolower($txSteps));
        $this->assertStringContainsString('acetaminophen', strtolower($txSteps));

        // 4. Clinical Service Assistance
        $svcRes = $this->actingAs($this->doctor)->postJson(route('medisense.analyze', $cardioPatient), [
            'task'              => 'CLINICAL_SERVICE_ASSISTANCE',
            'clinical_findings' => $findings,
        ]);
        $svcRes->assertOk();
        $svcData = $svcRes->json('data');
        $svcSteps = implode(' ', $svcData['clinical_service_considerations']);
        $this->assertStringContainsString('cardiology', strtolower($svcSteps));
        $this->assertStringContainsString('fall', strtolower($svcSteps));
        $this->assertStringContainsString('telemetry', strtolower($svcSteps));
    }

    /**
     * Test workspace includes 6 to 10 second thinking timer and visual multi-phase deliberation.
     */
    public function test_medisense_workspace_has_six_to_ten_second_loading_experience(): void
    {
        $response = $this->actingAs($this->doctor)->get(route('medisense.show', $this->patient));

        $response->assertOk();
        $content = $response->getContent();

        // Verify thinking duration is configured between 6000ms and 10000ms (7500ms)
        $this->assertStringContainsString('THINKING_DURATION_MS = 7500', $content);
        $this->assertStringContainsString('loadingProgressBar', $content);
        $this->assertStringContainsString('loadingStepText', $content);
        $this->assertStringContainsString('Step 1 of 5', $content);
        $this->assertStringContainsString('Step 5 of 5', $content);
    }
}
