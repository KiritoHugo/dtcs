<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Notification;
use App\Models\Patient;
use App\Models\PharmacyPosTransaction;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class PharmacyPrescriptionAuthorityTest extends TestCase
{
    use DatabaseTransactions;

    protected User $pharmacist;
    protected User $prescribingDoctor;
    protected User $otherDoctor;
    protected Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pharmacist        = $this->createUserWithRole('pharmacist');
        $this->prescribingDoctor = $this->createUserWithRole('doctor');
        $this->otherDoctor       = $this->createUserWithRole('doctor');

        $this->patient = Patient::create([
            'patient_no'         => 'PAT-AUTH-' . rand(10000, 99999),
            'first_name'         => 'Elena',
            'last_name'          => 'Castro',
            'date_of_birth'      => '1984-06-18',
            'gender'             => 'Female',
            'patient_type'       => 'Outpatient',
            'admission_status'   => null,
            'assigned_doctor_id' => $this->prescribingDoctor->id,
        ]);
    }

    protected function createUserWithRole(string $roleSlug): User
    {
        $user = User::create([
            'name'        => 'Auth ' . ucfirst($roleSlug) . ' ' . Str::random(4),
            'email'       => "{$roleSlug}_auth_" . uniqid() . '@hospital.test',
            'password'    => bcrypt('password'),
            'employee_id' => 'EMP-' . strtoupper(Str::random(8)),
            'department'  => $roleSlug === 'pharmacist' ? 'Pharmacy' : 'Medicine',
            'status'      => 'active',
        ]);

        $role = Role::where('slug', $roleSlug)->first();
        if ($role) {
            $user->roles()->attach($role->id);
        }

        return $user;
    }

    protected function createPendingPrescription(): Prescription
    {
        $rx = Prescription::create([
            'prescription_no' => 'RX-AUTH-' . strtoupper(Str::random(6)),
            'patient_id'      => $this->patient->id,
            'doctor_id'       => $this->prescribingDoctor->id,
            'diagnosis'       => 'Acute Sinusitis',
            'notes'           => 'Take after meals.',
            'status'          => Prescription::STATUS_PENDING,
            'prescribed_at'   => now(),
        ]);

        PrescriptionItem::create([
            'prescription_id' => $rx->id,
            'medication_name' => 'Paracetamol 500mg Tablet',
            'dosage'          => '500mg',
            'route'           => 'Oral',
            'frequency'       => 'Q6H',
            'duration'        => '3 days',
            'quantity'        => 8,
            'status'          => 'Pending',
        ]);

        return $rx->load('items');
    }

    public function test_01_pharmacist_cannot_cancel_delete_modify_or_reject_doctors_prescription(): void
    {
        $rx = $this->createPendingPrescription();

        // Pharmacist cannot open edit page
        $this->actingAs($this->pharmacist)
            ->get(route('pharmacy.prescriptions.edit', $rx))
            ->assertStatus(403);

        // Pharmacist cannot update/modify prescription
        $this->actingAs($this->pharmacist)
            ->put(route('pharmacy.prescriptions.update', $rx), [
                'patient_id' => $this->patient->id,
                'diagnosis'  => 'Altered Diagnosis',
                'items'      => [
                    [
                        'medication_name' => 'Paracetamol 500mg Tablet',
                        'dosage'          => '250mg',
                        'route'           => 'Oral',
                        'frequency'       => 'BID',
                        'duration'        => '2 days',
                        'quantity'        => 4,
                    ],
                ],
            ])
            ->assertStatus(403);

        // Pharmacist cannot delete/cancel prescription
        $this->actingAs($this->pharmacist)
            ->delete(route('pharmacy.prescriptions.destroy', $rx))
            ->assertStatus(403);

        // Pharmacist cannot reject/return prescription to cancel/remove doctor's order
        $this->actingAs($this->pharmacist)
            ->patch(route('pharmacy.prescriptions.reject', $rx), [
                'action_type'      => 'Rejected',
                'rejection_reason' => 'Attempted pharmacy rejection',
            ])
            ->assertStatus(403);

        // Original prescription remains completely untouched
        $rx->refresh();
        $this->assertEquals(Prescription::STATUS_PENDING, $rx->status);
        $this->assertEquals('Acute Sinusitis', $rx->diagnosis);
        $this->assertEquals(8, $rx->items()->first()->quantity);

        // Prescription Details UI for pharmacist has NO Reject / Return / Cancel buttons,
        // while preserving Dispense in Pharmacy POS and Print Official Prescription (Rx)
        $showRes = $this->actingAs($this->pharmacist)->get(route('pharmacy.prescriptions.show', $rx));
        $showRes->assertStatus(200);
        $showRes->assertSee('Dispense in Pharmacy POS');
        $showRes->assertSee('Print Official Prescription (Rx)');
        $showRes->assertSee('Place Dispensing Hold');
        $showRes->assertSee('Request Doctor Clarification');
        $showRes->assertDontSee('Reject / Return Prescription');
        $showRes->assertDontSee('Cancel Prescription');
    }

    public function test_02_only_prescribing_doctor_can_amend_or_cancel_prescription(): void
    {
        $rx = $this->createPendingPrescription();

        // Another doctor cannot edit or cancel someone else's prescription
        $this->actingAs($this->otherDoctor)
            ->get(route('pharmacy.prescriptions.edit', $rx))
            ->assertStatus(403);
        $this->actingAs($this->otherDoctor)
            ->delete(route('pharmacy.prescriptions.destroy', $rx))
            ->assertStatus(403);

        // Prescribing doctor sees Edit & Cancel actions and CAN amend the prescription
        $docShow = $this->actingAs($this->prescribingDoctor)->get(route('pharmacy.prescriptions.show', $rx));
        $docShow->assertStatus(200);
        $docShow->assertSee('Edit Prescription');
        $docShow->assertSee('Cancel Prescription');

        $this->actingAs($this->prescribingDoctor)
            ->put(route('pharmacy.prescriptions.update', $rx), [
                'patient_id' => $this->patient->id,
                'diagnosis'  => 'Updated Sinusitis Plan',
                'items'      => [
                    [
                        'medication_name' => 'Paracetamol 500mg Tablet',
                        'dosage'          => '500mg',
                        'route'           => 'Oral',
                        'frequency'       => 'Q8H',
                        'duration'        => '3 days',
                        'quantity'        => 6,
                    ],
                ],
            ])
            ->assertRedirect(route('pharmacy.prescriptions.show', $rx));

        $this->assertEquals('Updated Sinusitis Plan', $rx->fresh()->diagnosis);

        // Prescribing doctor CAN cancel their own undispensed prescription
        $this->actingAs($this->prescribingDoctor)
            ->delete(route('pharmacy.prescriptions.destroy', $rx))
            ->assertRedirect(route('pharmacy.prescriptions.index'));

        $this->assertEquals(Prescription::STATUS_CANCELLED, $rx->fresh()->status);
    }

    public function test_03_pharmacist_dispensing_hold_pauses_dispensing_without_altering_prescription_and_releases_cleanly(): void
    {
        $rx   = $this->createPendingPrescription();
        $item = $rx->items->first();

        // Mandatory reason validation
        $this->actingAs($this->pharmacist)
            ->patch(route('pharmacy.prescriptions.hold', $rx), ['hold_reason' => ''])
            ->assertSessionHasErrors('hold_reason');

        // Place dispensing hold
        $this->actingAs($this->pharmacist)
            ->patch(route('pharmacy.prescriptions.hold', $rx), [
                'hold_reason' => 'Pending renal function lab confirmation.',
            ])
            ->assertRedirect();

        $rx->refresh();
        $this->assertEquals(Prescription::STATUS_PENDING, $rx->status); // Original status unchanged
        $this->assertEquals(8, $item->fresh()->quantity);               // Original item unchanged
        $this->assertTrue($rx->isOnDispensingHold());
        $this->assertEquals('Pending renal function lab confirmation.', $rx->dispensing_hold_reason);
        $this->assertDatabaseHas('activity_logs', [
            'user_id'       => $this->pharmacist->id,
            'action'        => 'Prescription Dispensing Placed on Hold',
            'loggable_type' => Prescription::class,
            'loggable_id'   => $rx->id,
        ]);

        // While on hold, POS dispensing AND clinical dispensing are both blocked
        $posHeld = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'         => 'prescription',
            'patient_type'      => 'Outpatient',
            'patient_id'        => $this->patient->id,
            'prescription_id'   => $rx->id,
            'record_dispensing' => 1,
            'payment_method'    => 'Cash',
            'amount_tendered'   => 100.00,
            'idempotency_key'   => (string) Str::uuid(),
            'items'             => [
                [
                    'medicine_code'        => 'MED-001',
                    'medication_name'      => 'Paracetamol 500mg Tablet',
                    'quantity'             => 4,
                    'prescription_item_id' => $item->id,
                ],
            ],
        ]);
        $posHeld->assertSessionHasErrors('prescription_id');
        $this->assertEquals(0, PharmacyPosTransaction::where('prescription_id', $rx->id)->count());

        $clinicalHeld = $this->actingAs($this->pharmacist)->post(route('pharmacy.dispensing.store'), [
            'prescription_id' => $rx->id,
            'items'           => [
                ['id' => $item->id, 'quantity_dispensed' => 4],
            ],
        ]);
        $clinicalHeld->assertSessionHas('error');

        // Release dispensing hold -> audit logged and POS dispensing succeeds
        $this->actingAs($this->pharmacist)
            ->patch(route('pharmacy.prescriptions.release-hold', $rx), [
                'release_notes' => 'Renal labs confirmed normal.',
            ])
            ->assertRedirect();

        $this->assertFalse($rx->fresh()->isOnDispensingHold());
        $this->assertDatabaseHas('activity_logs', [
            'user_id'       => $this->pharmacist->id,
            'action'        => 'Prescription Dispensing Hold Released',
            'loggable_type' => Prescription::class,
            'loggable_id'   => $rx->id,
        ]);

        $key = (string) Str::uuid();
        $posOk = $this->actingAs($this->pharmacist)->post(route('pharmacy.pos.checkout'), [
            'sale_type'         => 'prescription',
            'patient_type'      => 'Outpatient',
            'patient_id'        => $this->patient->id,
            'prescription_id'   => $rx->id,
            'record_dispensing' => 1,
            'payment_method'    => 'Cash',
            'amount_tendered'   => 200.00,
            'idempotency_key'   => $key,
            'items'             => [
                [
                    'medicine_code'        => 'MED-001',
                    'medication_name'      => 'Paracetamol 500mg Tablet',
                    'quantity'             => 8,
                    'prescription_item_id' => $item->id,
                ],
            ],
        ]);
        $txn = PharmacyPosTransaction::where('idempotency_key', $key)->firstOrFail();
        $posOk->assertRedirect(route('pharmacy.pos.receipt', $txn));
        $this->assertEquals(Prescription::STATUS_DISPENSED, $rx->fresh()->status);
    }

    public function test_04_pharmacist_clarification_request_preserves_order_notifies_doctor_and_resolves_on_amendment(): void
    {
        $rx = $this->createPendingPrescription();

        // Mandatory reason required
        $this->actingAs($this->pharmacist)
            ->patch(route('pharmacy.prescriptions.clarification', $rx), ['clarification_reason' => ''])
            ->assertSessionHasErrors('clarification_reason');

        // Request clarification from prescribing doctor
        $this->actingAs($this->pharmacist)
            ->patch(route('pharmacy.prescriptions.clarification', $rx), [
                'clarification_reason' => 'Confirm maximum daily dose for patient weight.',
                'place_on_hold'        => 1,
            ])
            ->assertRedirect();

        $rx->refresh();
        $this->assertEquals(Prescription::STATUS_PENDING, $rx->status);
        $this->assertTrue($rx->hasOpenClarificationRequest());
        $this->assertTrue($rx->isOnDispensingHold());
        $this->assertEquals('Confirm maximum daily dose for patient weight.', $rx->clarification_reason);

        // Audit log + Doctor notification created
        $this->assertDatabaseHas('activity_logs', [
            'user_id'       => $this->pharmacist->id,
            'action'        => 'Prescription Clarification Requested',
            'loggable_type' => Prescription::class,
            'loggable_id'   => $rx->id,
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->prescribingDoctor->id,
            'type'    => 'prescription_clarification',
        ]);

        // Print Official Prescription remains accessible
        $this->actingAs($this->pharmacist)
            ->get(route('pharmacy.prescriptions.print', $rx))
            ->assertStatus(200);

        // Prescribing doctor amends prescription -> automatically clears clarification & hold
        $this->actingAs($this->prescribingDoctor)
            ->put(route('pharmacy.prescriptions.update', $rx), [
                'patient_id' => $this->patient->id,
                'diagnosis'  => 'Acute Sinusitis (Dose Confirmed)',
                'items'      => [
                    [
                        'medication_name' => 'Paracetamol 500mg Tablet',
                        'dosage'          => '500mg',
                        'route'           => 'Oral',
                        'frequency'       => 'Q8H',
                        'duration'        => '3 days',
                        'quantity'        => 6,
                    ],
                ],
            ])
            ->assertRedirect(route('pharmacy.prescriptions.show', $rx));

        $rx->refresh();
        $this->assertEquals(Prescription::STATUS_PENDING, $rx->status);
        $this->assertFalse($rx->hasOpenClarificationRequest());
        $this->assertFalse($rx->isOnDispensingHold());
        $this->assertNotNull($rx->clarification_resolved_at);
    }
}

