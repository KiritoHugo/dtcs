<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\DispensingRecord;
use App\Models\Patient;
use App\Models\PharmacyProduct;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Verifies Doctor, Admin, and Super Admin Pharmacy (PMS) Navigation, Role-Aware Dashboards,
 * and Backend Access Control — plus Read-Only Regression Verification that Pharmacist remains untouched.
 */
class PmsRoleNavigationAndAccessControlTest extends TestCase
{
    use DatabaseTransactions;

    protected User $doctorA;
    protected User $doctorB;
    protected User $admin;
    protected User $superAdmin;
    protected User $pharmacist;

    protected Patient $patientA;
    protected Patient $patientB;

    protected Prescription $rxPendingA;
    protected Prescription $rxPartialA;
    protected Prescription $rxDispensedA;
    protected Prescription $rxRestrictedB;

    protected function setUp(): void
    {
        parent::setUp();

        $uniq = uniqid();

        $this->doctorA    = $this->createUserWithRole('doctor', "pms_doc_a_{$uniq}@dtcs.test", 'Dr. Andrea Cruz');
        $this->doctorB    = $this->createUserWithRole('doctor', "pms_doc_b_{$uniq}@dtcs.test", 'Dr. Bruno Reyes');
        $this->admin      = $this->createUserWithRole('admin', "pms_adm_{$uniq}@dtcs.test", 'Admin PMS Monitor');
        $this->superAdmin = $this->createUserWithRole('super_admin', "pms_sa_{$uniq}@dtcs.test", 'Super Admin PMS Monitor');
        $this->pharmacist = $this->createUserWithRole('pharmacist', "pms_ph_{$uniq}@dtcs.test", 'RPh. Clara Mendoza');

        $this->patientA = Patient::create([
            'patient_no'    => 'PAT-PMSA-' . rand(10000, 99999),
            'first_name'    => 'Mateo',
            'last_name'     => 'Alvarez',
            'date_of_birth' => '1984-05-11',
            'gender'        => 'Male',
            'patient_type'  => 'Outpatient',
        ]);

        $this->patientB = Patient::create([
            'patient_no'    => 'PAT-PMSB-' . rand(10000, 99999),
            'first_name'    => 'Bianca',
            'last_name'     => 'Soriano',
            'date_of_birth' => '1991-09-02',
            'gender'        => 'Female',
            'patient_type'  => 'Inpatient',
        ]);

        // Restrict patientB exclusively to doctorB
        Appointment::create([
            'appointment_no'   => 'APT-PMSB-' . strtoupper($uniq),
            'patient_id'       => $this->patientB->id,
            'doctor_id'        => $this->doctorB->id,
            'department'       => 'Internal Medicine',
            'scheduled_at'     => now()->addDay(),
            'duration_minutes' => 30,
            'type'             => 'In-Person Consultation',
            'status'           => 'Confirmed',
            'reason'           => 'Private care under Dr. Bruno',
        ]);

        // Doctor A: 1 Pending, 1 Partially Dispensed, 1 Fully Dispensed
        $this->rxPendingA = $this->createPrescription($this->doctorA, $this->patientA, 'Pending', 'Paracetamol 500mg', 20);
        $this->rxPartialA = $this->createPrescription($this->doctorA, $this->patientA, 'Pending', 'Amoxicillin 500mg', 21, 10);
        $this->rxDispensedA = $this->createPrescription($this->doctorA, $this->patientA, 'Dispensed', 'Losartan 50mg', 30, 30);

        // Doctor B: 1 Restricted Prescription
        $this->rxRestrictedB = $this->createPrescription($this->doctorB, $this->patientB, 'Pending', 'Metformin 500mg', 60);
    }

    private function createUserWithRole(string $slug, string $email, string $name): User
    {
        $role = Role::where('slug', $slug)->firstOrFail();

        $user = User::create([
            'name'        => $name,
            'email'       => $email,
            'password'    => bcrypt('Secr3t!P@ssword2026'),
            'employee_id' => 'EMP-' . rand(100000, 999999),
            'department'  => 'Pharmacy / Clinical',
            'is_active'   => true,
        ]);
        $user->roles()->attach($role->id);

        return $user;
    }

    private function createPrescription(User $doctor, Patient $patient, string $status, string $medName, int $qty, int $dispensedQty = 0): Prescription
    {
        $rx = Prescription::create([
            'prescription_no' => 'RX-NAV-' . strtoupper(uniqid()),
            'patient_id'      => $patient->id,
            'doctor_id'       => $doctor->id,
            'diagnosis'       => 'Clinical indication for ' . $medName,
            'status'          => $status,
            'prescribed_at'   => now(),
        ]);

        $item = PrescriptionItem::create([
            'prescription_id' => $rx->id,
            'medication_name' => $medName,
            'dosage'          => '500mg',
            'frequency'       => 'TID',
            'duration'        => '7 days',
            'quantity'        => $qty,
            'status'          => $status === 'Dispensed' ? 'Dispensed' : 'Pending',
        ]);

        if ($dispensedQty > 0) {
            DispensingRecord::create([
                'prescription_item_id' => $item->id,
                'pharmacist_id'        => $this->pharmacist->id,
                'quantity_dispensed'   => $dispensedQty,
                'dispensed_at'         => now(),
            ]);
        }

        return $rx;
    }

    // ════════════════════════════════════════════════════════════════════════
    // 1. DOCTOR PMS SIDEBAR, OVERVIEW, MY PRESCRIPTIONS & 403 BOUNDARIES
    // ════════════════════════════════════════════════════════════════════════

    public function test_doctor_pharmacy_sidebar_overview_my_prescriptions_and_strict_403_isolation(): void
    {
        // Sidebar shows ONLY Overview & My Prescriptions (NO Stock Monitoring)
        $this->actingAs($this->doctorA);
        $sidebar = view('partials._sidebar')->render();
        $this->assertStringContainsString(route('pharmacy.dashboard'), $sidebar);
        $this->assertStringContainsString(route('pharmacy.prescriptions.index'), $sidebar);
        $this->assertStringContainsString('My Prescriptions', $sidebar);
        $this->assertStringNotContainsString(route('pharmacy.medicines.index'), $sidebar);

        // Doctor Pharmacy Overview shows ONLY own prescription stats (no stock / sales / POs / Doctor B data)
        $dash = $this->actingAs($this->doctorA)
            ->get(route('pharmacy.dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard.pharmacy_doctor')
            ->assertSee('Total Prescriptions Submitted')
            ->assertSee('Pending Prescriptions')
            ->assertSee('Partially Dispensed')
            ->assertSee('Fully Dispensed')
            ->assertSee($this->rxPendingA->prescription_no)
            ->assertSee($this->rxPartialA->prescription_no)
            ->assertDontSee($this->rxRestrictedB->prescription_no)
            ->assertDontSee('Out-of-Stock Medications')
            ->assertDontSee('Pending Purchase Orders');

        $stats = $dash->viewData('stats');
        $this->assertSame(3, $stats['total_prescriptions']);
        $this->assertSame(1, $stats['pending_prescriptions']);
        $this->assertSame(1, $stats['partially_dispensed']);
        $this->assertSame(1, $stats['dispensed_total']);

        // My Prescriptions shows Doctor-facing label & own prescriptions only
        $this->actingAs($this->doctorA)
            ->get(route('pharmacy.prescriptions.index'))
            ->assertOk()
            ->assertSee('My Prescriptions')
            ->assertSee($this->rxPendingA->prescription_no)
            ->assertDontSee($this->rxRestrictedB->prescription_no);

        // Doctor can view own prescription & submit new prescription
        $this->actingAs($this->doctorA)->get(route('pharmacy.prescriptions.show', $this->rxPartialA))->assertOk();
        $this->actingAs($this->doctorA)->post(route('pharmacy.prescriptions.store'), [
            'patient_id' => $this->patientA->id,
            'diagnosis'  => 'Acute bronchitis',
            'items'      => [[
                'medication_name' => 'Carbocisteine 500mg',
                'dosage'          => '500mg',
                'frequency'       => 'TID',
                'duration'        => '5 days',
                'quantity'        => 15,
            ]],
        ])->assertRedirect(route('pharmacy.prescriptions.index'));

        // Doctor CANNOT view another Doctor's restricted patient's prescription
        $this->actingAs($this->doctorA)->get(route('pharmacy.prescriptions.show', $this->rxRestrictedB))->assertForbidden();

        // Doctor CANNOT access inventory management, POS, pricing, or dispensing actions
        $this->actingAs($this->doctorA)->get(route('pharmacy.inventory.items'))->assertForbidden();
        $this->actingAs($this->doctorA)->post(route('pharmacy.inventory.adjust'), ['medication_name' => 'Test', 'quantity_delta' => 5, 'adjustment_type' => 'Restock'])->assertForbidden();
        $this->actingAs($this->doctorA)->get(route('pharmacy.pos.index'))->assertForbidden();
        $this->actingAs($this->doctorA)->post(route('pharmacy.pos.checkout'), [])->assertForbidden();
        $this->actingAs($this->doctorA)->get(route('pharmacy.pricing.index'))->assertForbidden();
        $this->actingAs($this->doctorA)->get(route('pharmacy.dispensing.create'))->assertForbidden();
        $this->actingAs($this->doctorA)->post(route('pharmacy.dispensing.store'), [])->assertForbidden();
        $this->actingAs($this->doctorA)->patch(route('pharmacy.prescriptions.verify', $this->rxPendingA))->assertForbidden();
    }

    // ════════════════════════════════════════════════════════════════════════
    // 2. ADMIN PMS SIDEBAR, MONITORING OVERVIEW & 403 BOUNDARIES
    // ════════════════════════════════════════════════════════════════════════

    public function test_admin_pharmacy_sidebar_monitoring_and_unauthorized_mutation_blocks(): void
    {
        $this->actingAs($this->admin);
        $sidebar = view('partials._sidebar')->render();
        $this->assertStringContainsString(route('pharmacy.dashboard'), $sidebar);
        $this->assertStringContainsString(route('pharmacy.prescriptions.index'), $sidebar);
        $this->assertStringContainsString('Prescription Monitoring', $sidebar);
        $this->assertStringContainsString(route('pharmacy.medicines.index'), $sidebar);
        $this->assertStringContainsString('Inventory Monitoring', $sidebar);
        $this->assertStringContainsString(route('reports.pharmacy.activity'), $sidebar);
        $this->assertStringContainsString('Pharmacy Reports', $sidebar);

        // Admin Pharmacy Overview renders read-only monitoring dashboard with real DB stats
        $this->actingAs($this->admin)
            ->get(route('pharmacy.dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard.pharmacy_monitoring')
            ->assertSee('Admin Pharmacy Operational Monitoring')
            ->assertSee('Total Prescriptions')
            ->assertSee('Total Medication Products')
            ->assertSee('Low-Stock Medications')
            ->assertSee('Out-of-Stock Medications')
            ->assertSee('Pending Purchase Orders');

        $this->actingAs($this->admin)
            ->get(route('pharmacy.prescriptions.index'))
            ->assertOk()
            ->assertSee('Prescription Monitoring')
            ->assertSee('Read-Only');

        $this->actingAs($this->admin)
            ->get(route('pharmacy.medicines.index'))
            ->assertOk()
            ->assertSee('Admin Inventory Monitoring (Read-Only)');

        $this->actingAs($this->admin)->get(route('reports.pharmacy.activity'))->assertOk();

        // Admin CANNOT create/modify prescriptions, dispense, process POS, or perform unauthorized stock adjustments
        $this->actingAs($this->admin)->get(route('pharmacy.prescriptions.create'))->assertForbidden();
        $this->actingAs($this->admin)->post(route('pharmacy.prescriptions.store'), [])->assertForbidden();
        $this->actingAs($this->admin)->get(route('pharmacy.prescriptions.edit', $this->rxPendingA))->assertForbidden();
        $this->actingAs($this->admin)->delete(route('pharmacy.prescriptions.destroy', $this->rxPendingA))->assertForbidden();
        $this->actingAs($this->admin)->get(route('pharmacy.dispensing.create'))->assertForbidden();
        $this->actingAs($this->admin)->post(route('pharmacy.dispensing.store'), [])->assertForbidden();
        $this->actingAs($this->admin)->get(route('pharmacy.pos.index'))->assertForbidden();
        $this->actingAs($this->admin)->post(route('pharmacy.pos.checkout'), [])->assertForbidden();
        $this->actingAs($this->admin)->post(route('pharmacy.inventory.adjust'), [
            'medication_name' => 'Paracetamol',
            'quantity_delta'  => 10,
            'adjustment_type' => 'Restock',
        ])->assertForbidden();
    }

    // ════════════════════════════════════════════════════════════════════════
    // 3. SUPER ADMIN PMS SIDEBAR, STRICT READ-ONLY MONITORING & 403 ENFORCEMENT
    // ════════════════════════════════════════════════════════════════════════

    public function test_super_admin_pharmacy_sidebar_read_only_monitoring_and_strict_403(): void
    {
        $this->actingAs($this->superAdmin);
        $sidebar = view('partials._sidebar')->render();
        $this->assertStringContainsString(route('pharmacy.dashboard'), $sidebar);
        $this->assertStringContainsString(route('pharmacy.prescriptions.index'), $sidebar);
        $this->assertStringContainsString('Prescription Monitoring', $sidebar);
        $this->assertStringContainsString(route('pharmacy.medicines.index'), $sidebar);
        $this->assertStringContainsString('Inventory Monitoring', $sidebar);
        $this->assertStringContainsString(route('reports.pharmacy.activity'), $sidebar);
        $this->assertStringContainsString(route('super-admin.audit-vault.index', ['module' => 'Pharmacy']), $sidebar);
        $this->assertStringContainsString('Audit History', $sidebar);

        // Super Admin monitoring pages resolve cleanly in read-only mode
        $this->actingAs($this->superAdmin)
            ->get(route('pharmacy.dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard.pharmacy_monitoring')
            ->assertSee('Super Admin Pharmacy Monitoring')
            ->assertSee('Audit History');

        $this->actingAs($this->superAdmin)
            ->get(route('pharmacy.prescriptions.index'))
            ->assertOk()
            ->assertSee('Prescription Monitoring')
            ->assertSee('Read-Only');

        $this->actingAs($this->superAdmin)
            ->get(route('pharmacy.medicines.index'))
            ->assertOk()
            ->assertSee('Super Admin Inventory Monitoring (Read-Only)');

        $this->actingAs($this->superAdmin)->get(route('reports.pharmacy.activity'))->assertOk();
        $this->actingAs($this->superAdmin)->get(route('super-admin.audit-vault.index', ['module' => 'Pharmacy']))->assertOk();

        // Super Admin CANNOT mutate prescriptions, dispense, adjust stock, process POS, adjust pricing, or create POs
        $this->actingAs($this->superAdmin)->get(route('pharmacy.prescriptions.create'))->assertForbidden();
        $this->actingAs($this->superAdmin)->post(route('pharmacy.prescriptions.store'), [])->assertForbidden();
        $this->actingAs($this->superAdmin)->delete(route('pharmacy.prescriptions.destroy', $this->rxPendingA))->assertForbidden();
        $this->actingAs($this->superAdmin)->get(route('pharmacy.dispensing.create'))->assertForbidden();
        $this->actingAs($this->superAdmin)->post(route('pharmacy.dispensing.store'), [])->assertForbidden();
        $this->actingAs($this->superAdmin)->get(route('pharmacy.pos.index'))->assertForbidden();
        $this->actingAs($this->superAdmin)->post(route('pharmacy.pos.checkout'), [])->assertForbidden();
        $this->actingAs($this->superAdmin)->post(route('pharmacy.inventory.adjust'), [
            'medication_name' => 'Paracetamol',
            'quantity_delta'  => 5,
            'adjustment_type' => 'Restock',
        ])->assertForbidden();
        $this->actingAs($this->superAdmin)->post(route('pharmacy.inventory.adjustments.store'), [])->assertForbidden();
        $this->actingAs($this->superAdmin)->post(route('pharmacy.pricing.adjust'), [])->assertForbidden();
        $this->actingAs($this->superAdmin)->post(route('pharmacy.orders.store'), [])->assertForbidden();
    }

    // ════════════════════════════════════════════════════════════════════════
    // 4. PHARMACIST REGRESSION VERIFICATION (VERIFICATION ONLY — UNCHANGED)
    // ════════════════════════════════════════════════════════════════════════

    public function test_pharmacist_account_sidebar_dashboard_and_operational_modules_remain_completely_unchanged(): void
    {
        // Pharmacist sidebar remains 100% unchanged
        $this->actingAs($this->pharmacist);
        $phSidebar = view('partials._sidebar')->render();
        $this->assertStringContainsString('Pharmacy Dashboard', $phSidebar);
        $this->assertStringContainsString('Prescription Management', $phSidebar);
        $this->assertStringContainsString('Point of Sale', $phSidebar);
        $this->assertStringContainsString('Products &amp; Pricing', $phSidebar);
        $this->assertStringContainsString('Stock Monitoring', $phSidebar);
        $this->assertStringContainsString('Supply Requests', $phSidebar);
        $this->assertStringContainsString('Sales Records', $phSidebar);
        $this->assertStringContainsString('Pharmacy Reports', $phSidebar);

        // Pharmacist dashboard still renders the untouched operational dashboard view
        $this->actingAs($this->pharmacist)
            ->get(route('pharmacy.dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard.pharmacy');

        // Pharmacist prescription queue retains "Prescription Management" title (not "My Prescriptions")
        $this->actingAs($this->pharmacist)
            ->get(route('pharmacy.prescriptions.index'))
            ->assertOk()
            ->assertSee('Prescription Management')
            ->assertDontSee('Read-Only');

        // Pharmacist operational pages remain intact
        $this->actingAs($this->pharmacist)->get(route('pharmacy.medicines.index'))->assertOk();
        $this->actingAs($this->pharmacist)->get(route('pharmacy.inventory.items'))->assertOk();
        $this->actingAs($this->pharmacist)->get(route('pharmacy.pos.index'))->assertOk();
        $this->actingAs($this->pharmacist)->get(route('pharmacy.products.index'))->assertOk();
        $this->actingAs($this->pharmacist)->get(route('pharmacy.orders.index'))->assertOk();
        $this->actingAs($this->pharmacist)->get(route('reports.pharmacy.activity'))->assertOk();
    }
}
