<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SettingsProfileTest extends TestCase
{
    use DatabaseTransactions;

    public function test_settings_displays_menu_first_and_links_to_dedicated_profile_and_settings_pages_for_all_roles(): void
    {
        $roles = [
            ['slug' => 'super_admin',    'name' => 'Super Administrator', 'dashboard' => 'super-admin.dashboard'],
            ['slug' => 'admin',          'name' => 'System Administrator', 'dashboard' => 'admin.dashboard'],
            ['slug' => 'doctor',         'name' => 'Doctor',               'dashboard' => 'doctor.dashboard'],
            ['slug' => 'pharmacist',     'name' => 'Pharmacist',           'dashboard' => 'pharmacy.dashboard'],
            ['slug' => 'med-tech',       'name' => 'Medical Technologist', 'dashboard' => 'lab.dashboard'],
            ['slug' => 'rad-tech',       'name' => 'Radiologic Technologist', 'dashboard' => 'radiology.dashboard'],
            ['slug' => 'radiologist',    'name' => 'Radiologist',          'dashboard' => 'radiology.dashboard'],
            ['slug' => 'or-coordinator', 'name' => 'OR Coordinator',       'dashboard' => 'surgery.dashboard'],
            ['slug' => 'or-staff',       'name' => 'OR Staff',             'dashboard' => 'surgery.dashboard'],
            ['slug' => 'dietitian',      'name' => 'Dietitian',            'dashboard' => 'diet.dashboard'],
            ['slug' => 'patient',        'name' => 'Patient',              'dashboard' => 'patient.dashboard'],
        ];

        foreach ($roles as $idx => $roleDef) {
            $role = Role::firstOrCreate(
                ['slug' => $roleDef['slug']],
                [
                    'name'            => $roleDef['name'],
                    'slug'            => $roleDef['slug'],
                    'dashboard_route' => $roleDef['dashboard'],
                ]
            );

            $patientId = null;
            $patientNo = null;
            if ($roleDef['slug'] === 'patient') {
                $patient = Patient::create([
                    'patient_no'    => 'PAT-SET-' . uniqid(),
                    'first_name'    => 'Settings',
                    'last_name'     => 'Patient',
                    'date_of_birth' => '1995-05-15',
                    'gender'        => 'Male',
                    'patient_type'  => 'Outpatient',
                    'phone'         => '09171234567',
                ]);
                $patientId = $patient->id;
                $patientNo = $patient->patient_no;
            }

            $user = User::create([
                'name'        => 'User ' . $roleDef['name'],
                'email'       => 'settings_' . $roleDef['slug'] . '_' . uniqid() . '@dtcs.test',
                'password'    => 'Password123!',
                'employee_id' => $roleDef['slug'] === 'patient' ? null : 'EMP-SET-' . $idx . rand(100, 999),
                'department'  => $roleDef['slug'] === 'patient' ? null : 'Clinical Dept ' . $idx,
                'phone'       => '09170000' . str_pad((string) $idx, 3, '0', STR_PAD_LEFT),
                'patient_id'  => $patientId,
                'is_active'   => true,
            ]);
            $user->roles()->attach($role);

            // 1. /settings displays ONLY the Settings Options menu (no chevrons, no inline profile)
            $settingsRes = $this->actingAs($user)
                ->withSession(['otp_verified' => true])
                ->get(route('settings.index'));

            $settingsRes->assertStatus(200);
            $settingsRes->assertSee('Settings Options');
            $settingsRes->assertSee(route('profile.edit'));
            $settingsRes->assertSee(route('settings.appearance'));
            $settingsRes->assertSee(route('settings.account'));
            $settingsRes->assertDontSee('settings-menu-chevron');
            $settingsRes->assertDontSee('Personal Details');
            $settingsRes->assertDontSee('Update Password');

            // 2. Clicking Profile opens the dedicated /profile page
            $profileRes = $this->actingAs($user)
                ->withSession(['otp_verified' => true])
                ->get(route('profile.edit'));

            $profileRes->assertStatus(200);
            $profileRes->assertSee($user->name);
            $profileRes->assertSee($user->email);
            $profileRes->assertSee('Personal Details');
            $profileRes->assertSee('Update Password');
            $profileRes->assertSee('Back to Settings');

            if ($patientNo !== null) {
                $profileRes->assertSee('Patient No');
                $profileRes->assertSee($patientNo);
            } else {
                $profileRes->assertSee('Employee ID');
                $profileRes->assertSee($user->employee_id);
                $profileRes->assertSee($user->department);
            }

            // 3. Dedicated Appearance & Account sub-pages render properly
            $this->actingAs($user)
                ->withSession(['otp_verified' => true])
                ->get(route('settings.appearance'))
                ->assertStatus(200)
                ->assertSee('Appearance &amp; Theme', false);

            $this->actingAs($user)
                ->withSession(['otp_verified' => true])
                ->get(route('settings.account'))
                ->assertStatus(200)
                ->assertSee('Signed-In Account');
        }
    }

    public function test_user_can_update_password_from_profile_page(): void
    {
        $role = Role::firstOrCreate(
            ['slug' => 'pharmacist'],
            ['name' => 'Pharmacist', 'slug' => 'pharmacist', 'dashboard_route' => 'pharmacy.dashboard']
        );

        $user = User::create([
            'name'        => 'Settings Password User',
            'email'       => 'settings_pw_' . uniqid() . '@dtcs.test',
            'password'    => 'OldPass12345!',
            'employee_id' => 'EMP-PW-' . rand(1000, 9999),
            'is_active'   => true,
        ]);
        $user->roles()->attach($role);

        $res = $this->actingAs($user)
            ->withSession(['otp_verified' => true])
            ->from(route('profile.edit'))
            ->put(route('password.update'), [
                'current_password'      => 'OldPass12345!',
                'password'              => 'NewSecurePass123!',
                'password_confirmation' => 'NewSecurePass123!',
            ]);

        $res->assertRedirect(route('profile.edit'));
        $res->assertSessionHas('status', 'password-updated');
        $this->assertTrue(Hash::check('NewSecurePass123!', $user->fresh()->password));
    }
}
