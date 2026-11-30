<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\DispensingRecord;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Role;
use App\Models\User;
use App\Services\Pharmacy\Contracts\MedicationStockProviderInterface;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class PharmacyPrescriptionManagementRedesignTest extends TestCase
{
    use DatabaseTransactions;

    protected User $pharmacist;
    protected User $doctor;
    protected User $otherDoctor;
    protected User $admin;
    protected Patient $inpatient;
    protected Patient $outpatient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pharmacist  = $this->createUserWithRole('pharmacist');
        $this->doctor      = $this->createUserWithRole('doctor');
        $this->otherDoctor = $this->createUserWithRole('doctor');
        $this->admin       = $this->createUserWithRole('admin');

        $this->inpatient = Patient::create([
            'patient_no'         => 'PAT-RXTEST-INP-' . rand(10000, 99999),
            'first_name'         => 'Roberto',
            'last_name'          => 'Villanueva',
            'date_of_birth'      => '1970-04-10',
            'gender'             => 'Male',
            'patient_type'       => 'Inpatient',
            'admission_status'   => 'Admitted',
            'ward'               => 'Surgical Ward 4B',
            'bed_number'         => 'BED-402',
            'assigned_doctor_id' => $this->doctor->id,
        ]);

        $this->outpatient = Patient::create([
            'patient_no'         => 'PAT-RXTEST-OUT-' . rand(10000, 99999),
            'first_name'         => 'Clarissa',
            'last_name'          => 'Panganiban',
            'date_of_birth'      => '1992-07-18',
            'gender'             => 'Female',
            'patient_type'       => 'Outpatient',
            'admission_status'   => null,
            'ward'               => null,
            'bed_number'         => null,
            'assigned_doctor_id' => $this->doctor->id,
        ]);
    }

    protected function createUserWithRole(string $roleSlug): User
    {
        $user = User::create([
            'name'        => 'Test ' . ucfirst($roleSlug) . ' ' . Str::random(4),
            'email'       => "{$roleSlug}_rx_" . uniqid() . '@hospital.test',
            'password'    => bcrypt('password'),
            'employee_id' => 'EMP-' . strtoupper(Str::random(8)),
            'department'  => 'Pharmacy',
            'status'      => 'active',
        ]);

        $role = Role::where('slug', $roleSlug)->first();
        if ($role) {
            $user->roles()->attach($role->id);
        }

        return $user;
    }

    protected function createPrescription(Patient $patient, string $status, string $diagnosis, array $meds): Prescription
    {
        $rx = Prescription::create([
            'prescription_no' => 'RX-TST-' . strtoupper(Str::random(6)),
            'patient_id'      => $patient->id,
            'doctor_id'       => $this->doctor->id,
            'diagnosis'       => $diagnosis,
            'status'          => $status,
            'prescribed_at'   => now(),
        ]);

        foreach ($meds as $med) {
            $name = is_array($med) ? $med['name'] : $med;
            $qty  = is_array($med) ? ($med['qty'] ?? 10) : 10;

            PrescriptionItem::create([
                'prescription_id' => $rx->id,
                'medication_name' => $name,
                'dosage'          => '500mg',
                'route'           => 'Oral',
                'frequency'       => 'BID',
                'duration'        => '5 days',
                'quantity'        => $qty,
                'status'          => $status === Prescription::STATUS_DISPENSED ? 'Dispensed' : 'Pending',
            ]);
        }

        return $rx->fresh(['items', 'patient', 'doctor']);
    }

    public function test_01_doctor_submits_prescription_directly_to_pharmacy_pending_queue_with_simplified_tabs(): void
    {
        // 1. Doctor submits prescription directly
        $storeRes = $this->actingAs($this->doctor)->post(route('pharmacy.prescriptions.store'), [
            'patient_id' => $this->inpatient->id,
            'diagnosis'  => 'Post-Op Wound Infection',
            'notes'      => 'Monitor fever chart.',
            'items'      => [
                [
                    'medication_name' => 'Paracetamol 500mg Tablet',
                    'dosage'          => '500mg',
                    'route'           => 'Oral',
                    'frequency'       => 'Every 6 hours',
                    'duration'        => '5 days',
                    'quantity'        => 10,
                    'instructions'    => 'Take after meals',
                ],
            ],
        ]);

        $storeRes->assertRedirect(route('pharmacy.prescriptions.index'));
        $submittedRx = Prescription::where('patient_id', $this->inpatient->id)->latest('id')->firstOrFail();
        $this->assertEquals(Prescription::STATUS_PENDING, $submittedRx->status);

        // 2. Appears immediately in Pharmacy Prescription Management Pending queue with only 3 operational tabs
        $indexRes = $this->actingAs($this->pharmacist)->get(route('pharmacy.prescriptions.index'));
        $indexRes->assertStatus(200);
        $indexRes->assertSee('All Prescriptions');
        $indexRes->assertSee('Pending');
        $indexRes->assertSee('Dispensed');
        $indexRes->assertDontSee('Pending Verification');
        $indexRes->assertDontSee('Partially Dispensed');
        $indexRes->assertDontSee('Completed Dispensing');
        $indexRes->assertSee($submittedRx->prescription_no);
        $indexRes->assertSee('Surgical Ward 4B');

        // Pending tab displays the newly submitted prescription
        $pendingTabRes = $this->actingAs($this->pharmacist)->get(route('pharmacy.prescriptions.index', ['queue' => 'pending']));
        $pendingTabRes->assertStatus(200);
        $pendingTabRes->assertSee($submittedRx->prescription_no);

        // Dispensed tab does NOT display the Pending prescription
        $dispensedTabRes = $this->actingAs($this->pharmacist)->get(route('pharmacy.prescriptions.index', ['queue' => 'dispensed']));
        $dispensedTabRes->assertStatus(200);
        $dispensedTabRes->assertDontSee($submittedRx->prescription_no);
    }

    public function test_02_direct_dispensing_partial_stays_pending_full_becomes_dispensed_with_accurate_stock_and_duplicate_prevention(): void
    {
        /** @var MedicationStockProviderInterface $stockProvider */
        $stockProvider = app(MedicationStockProviderInterface::class);
        $getStock = fn () => collect($stockProvider->getAllMedicationStock())
            ->firstWhere('medicationName', 'Paracetamol 500mg Tablet')
            ->availableQuantity;

        $initialStock = $getStock();

        $rx = $this->createPrescription($this->inpatient, Prescription::STATUS_PENDING, 'Acute Febrile Illness', [
            ['name' => 'Paracetamol 500mg Tablet', 'qty' => 10],
        ]);
        $item = $rx->items->first();

        // Pharmacist opens Pending prescription and sees simplified Patient Info, Prescribed Medicines, Dispensing Status, and Dispense action
        $showRes = $this->actingAs($this->pharmacist)->get(route('pharmacy.prescriptions.show', $rx));
        $showRes->assertStatus(200);
        $showRes->assertSee($rx->prescription_no);
        $showRes->assertSee('Roberto Villanueva');
        $showRes->assertSee('Surgical Ward 4B');
        $showRes->assertSee('Paracetamol 500mg Tablet');
        $showRes->assertSee('Dispense in Pharmacy POS');
        $showRes->assertDontSee('Verify Prescription');
        $showRes->assertDontSee('Available Stock');
        $showRes->assertDontSee('Related POS Transactions');
        $showRes->assertDontSee('Dispensing History Ledger');

        // UI safety checks required when require_safety_check=1 is submitted without confirmation
        $unsafeRes = $this->actingAs($this->pharmacist)->post(route('pharmacy.dispensing.store'), [
            'prescription_id'         => $rx->id,
            'require_safety_check'    => 1,
            'safety_checks_confirmed' => 0,
            'items'                   => [
                ['id' => $item->id, 'quantity_dispensed' => 4],
            ],
        ]);
        $unsafeRes->assertSessionHasErrors('safety_checks_confirmed');
        $this->assertEquals($initialStock, $getStock());

        // Partial dispensing (4 of 10) -> stock deducts 4, prescription stays Pending, remaining is 6
        $partialRes = $this->actingAs($this->pharmacist)->post(route('pharmacy.dispensing.store'), [
            'prescription_id'         => $rx->id,
            'require_safety_check'    => 1,
            'safety_checks_confirmed' => 1,
            'items'                   => [
                ['id' => $item->id, 'quantity_dispensed' => 4, 'notes' => 'First partial release'],
            ],
        ]);
        $partialRes->assertRedirect();
        $rx->refresh();
        $item->refresh();

        $this->assertEquals(Prescription::STATUS_PENDING, $rx->status);
        $this->assertTrue($rx->has_partial_dispensing);
        $this->assertEquals(4, $item->dispensed_quantity);
        $this->assertEquals(6, $item->remaining_quantity);
        $this->assertEquals($initialStock - 4, $getStock());

        // Over-dispensing beyond remaining (request 7 when only 6 remain) is blocked
        $overRes = $this->actingAs($this->pharmacist)->post(route('pharmacy.dispensing.store'), [
            'prescription_id'         => $rx->id,
            'require_safety_check'    => 1,
            'safety_checks_confirmed' => 1,
            'items'                   => [
                ['id' => $item->id, 'quantity_dispensed' => 7],
            ],
        ]);
        $overRes->assertSessionHas('error');
        $this->assertEquals($initialStock - 4, $getStock());

        // Complete remaining dispensing (6 of 6) -> stock deducts 6 more, prescription automatically becomes Dispensed
        $fullRes = $this->actingAs($this->pharmacist)->post(route('pharmacy.dispensing.store'), [
            'prescription_id'         => $rx->id,
            'require_safety_check'    => 1,
            'safety_checks_confirmed' => 1,
            'items'                   => [
                ['id' => $item->id, 'quantity_dispensed' => 6, 'notes' => 'Final balance release'],
            ],
        ]);
        $fullRes->assertRedirect();
        $rx->refresh();
        $item->refresh();

        $this->assertEquals(Prescription::STATUS_DISPENSED, $rx->status);
        $this->assertEquals(10, $item->dispensed_quantity);
        $this->assertEquals(0, $item->remaining_quantity);
        $this->assertEquals($initialStock - 10, $getStock());
        $this->assertEquals(2, DispensingRecord::where('prescription_item_id', $item->id)->count());

        // Duplicate dispensing after completion is blocked and stock does not change
        $dupRes = $this->actingAs($this->pharmacist)->post(route('pharmacy.dispensing.store'), [
            'prescription_id'         => $rx->id,
            'require_safety_check'    => 1,
            'safety_checks_confirmed' => 1,
            'items'                   => [
                ['id' => $item->id, 'quantity_dispensed' => 1],
            ],
        ]);
        $dupRes->assertSessionHas('error');
        $this->assertEquals($initialStock - 10, $getStock());

        // Simplified Dispensing Status on prescription detail page shows Dispensed status, qty, and pharmacist (no POS/inventory clutter)
        $historyRes = $this->actingAs($this->pharmacist)->get(route('pharmacy.prescriptions.show', $rx));
        $historyRes->assertStatus(200);
        $historyRes->assertSee('Dispensing Status');
        $historyRes->assertSee('10 of 10 unit(s)');
        $historyRes->assertSee($this->pharmacist->name);
        $historyRes->assertDontSee('Dispense in Pharmacy POS');
        $historyRes->assertDontSee('Dispensing History Ledger');
    }

    public function test_03_pharmacist_cannot_cancel_or_reject_doctor_prescription_and_uses_hold_or_clarification_instead(): void
    {
        $rx = $this->createPrescription($this->outpatient, Prescription::STATUS_PENDING, 'Allergy Risk Check', [
            ['name' => 'Amoxicillin 500mg Capsule', 'qty' => 15],
        ]);

        // Pharmacist attempting to reject/return or cancel a doctor's prescription is forbidden (403)
        $this->actingAs($this->pharmacist)
            ->patch(route('pharmacy.prescriptions.reject', $rx), [
                'action_type'      => 'Rejected',
                'rejection_reason' => 'Patient has documented penicillin allergy.',
            ])
            ->assertStatus(403);
        $this->assertEquals(Prescription::STATUS_PENDING, $rx->fresh()->status);

        // Pharmacist requesting clarification without reason is rejected by validation
        $this->actingAs($this->pharmacist)
            ->patch(route('pharmacy.prescriptions.clarification', $rx), [
                'clarification_reason' => '',
            ])
            ->assertSessionHasErrors('clarification_reason');

        // Pharmacist requesting clarification with reason preserves the Pending doctor prescription and logs audit trail
        $this->actingAs($this->pharmacist)
            ->patch(route('pharmacy.prescriptions.clarification', $rx), [
                'clarification_reason' => 'Patient has documented penicillin allergy.',
                'place_on_hold'        => 1,
            ])
            ->assertRedirect();

        $rx->refresh();
        $this->assertEquals(Prescription::STATUS_PENDING, $rx->status);
        $this->assertTrue($rx->isOnDispensingHold());
        $this->assertTrue($rx->hasOpenClarificationRequest());
        $this->assertEquals('Patient has documented penicillin allergy.', $rx->clarification_reason);
        $this->assertDatabaseHas('activity_logs', [
            'loggable_type' => Prescription::class,
            'loggable_id'   => $rx->id,
            'action'        => 'Prescription Clarification Requested',
        ]);

        // Only the prescribing doctor can cancel an undispensed prescription -> moves to Exceptions audit view
        $this->actingAs($this->doctor)
            ->delete(route('pharmacy.prescriptions.destroy', $rx))
            ->assertRedirect(route('pharmacy.prescriptions.index'));
        $this->assertEquals(Prescription::STATUS_CANCELLED, $rx->fresh()->status);

        $this->actingAs($this->pharmacist)
            ->get(route('pharmacy.prescriptions.index'))
            ->assertStatus(200)
            ->assertDontSee($rx->prescription_no);

        $this->actingAs($this->pharmacist)
            ->get(route('pharmacy.prescriptions.index', ['queue' => 'exceptions']))
            ->assertStatus(200)
            ->assertSee($rx->prescription_no);
    }

    public function test_04_search_admission_filter_and_authorization_remain_enforced(): void
    {
        $rxIn  = $this->createPrescription($this->inpatient, Prescription::STATUS_PENDING, 'Pneumonia', ['Azithromycin 500mg Tablet']);
        $rxOut = $this->createPrescription($this->outpatient, Prescription::STATUS_DISPENSED, 'Allergic Rhinitis', ['Cetirizine 10mg Tablet']);

        // Search by Rx No, full patient name, patient ID, ward, and medicine
        foreach ([$rxIn->prescription_no, 'Roberto Villanueva', $this->inpatient->patient_no, 'Surgical Ward 4B', 'Azithromycin'] as $term) {
            $this->actingAs($this->pharmacist)
                ->get(route('pharmacy.prescriptions.index', ['search' => $term]))
                ->assertStatus(200)
                ->assertSee($rxIn->prescription_no)
                ->assertDontSee($rxOut->prescription_no);
        }

        // Admission type filter
        $this->actingAs($this->pharmacist)
            ->get(route('pharmacy.prescriptions.index', ['patient_type' => 'Inpatient']))
            ->assertStatus(200)
            ->assertSee($rxIn->prescription_no)
            ->assertDontSee($rxOut->prescription_no);

        $this->actingAs($this->pharmacist)
            ->get(route('pharmacy.prescriptions.index', ['patient_type' => 'Outpatient']))
            ->assertStatus(200)
            ->assertSee($rxOut->prescription_no)
            ->assertDontSee($rxIn->prescription_no);

        // Authorization: doctor cannot dispense; unrelated doctor cannot view another doctor's patient prescription
        $this->actingAs($this->doctor)
            ->post(route('pharmacy.dispensing.store'), [
                'prescription_id' => $rxIn->id,
                'items'           => [['id' => $rxIn->items->first()->id, 'quantity_dispensed' => 2]],
            ])
            ->assertStatus(403);

        $this->actingAs($this->otherDoctor)
            ->get(route('pharmacy.prescriptions.show', $rxIn))
            ->assertStatus(403);

        // Pharmacist cannot create doctor prescriptions
        $this->actingAs($this->pharmacist)
            ->get(route('pharmacy.prescriptions.create'))
            ->assertStatus(403);
    }
}
