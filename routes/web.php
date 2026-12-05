<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Diet\DietPlanController;
use App\Http\Controllers\Diet\DietRequestController;
use App\Http\Controllers\Diet\NutritionAssessmentController;
use App\Http\Controllers\GlobalSearchController;
use App\Http\Controllers\Lab\LabCriticalAlertController;
use App\Http\Controllers\Lab\LabRequestController;
use App\Http\Controllers\Lab\LabResourceController;
use App\Http\Controllers\Lab\LabResultController;
use App\Http\Controllers\Lab\LabSpecimenController;
use App\Http\Controllers\Lab\LabTestCatalogController;
use App\Http\Controllers\MedisenseController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\Pharmacy\DispensingController;
use App\Http\Controllers\Pharmacy\MedicineAvailabilityController;
use App\Http\Controllers\Pharmacy\PrescriptionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Radiology\RadiologyReportController;
use App\Http\Controllers\Radiology\RadiologyRequestController;
use App\Http\Controllers\Surgery\SurgeryRequestController;
use App\Http\Controllers\Surgery\SurgeryScheduleController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes — DTCS Hospital Management System

|--------------------------------------------------------------------------
*/

// ── Auth Routes (Breeze) ─────────────────────────────────────────────────
require __DIR__.'/auth.php';

// ── Root redirect ────────────────────────────────────────────────────────
Route::get('/', fn() => redirect()->route('login'));

// ── Public Branding Assets ───────────────────────────────────────────────
Route::get('/branding/logo', [\App\Http\Controllers\BrandingController::class, 'logo'])->name('branding.logo');

// ═══════════════════════════════════════════════════════════════════════
// AUTHENTICATED ROUTES (all roles must be logged in)
// ═══════════════════════════════════════════════════════════════════════
Route::middleware(['prevent.back.history', 'auth', 'otp.verified'])->group(function () {

    // ── Skeleton System Demo (admin-only developer reference) ─────────
    Route::get('/skeleton-demo', fn() => view('skeleton-demo'))
         ->middleware('role:admin')
         ->name('skeleton.demo');

    // ── Fallback/Generic Dashboard (For role-less users & Breeze tests) ──
    Route::get('/dashboard', function () {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        $role = $user?->primaryRoleModel();
        $dashboardRoute = $role?->dashboard_route;

        if ($dashboardRoute && Route::has($dashboardRoute)) {
            return redirect()->route($dashboardRoute);
        }

        return view('dashboard.default');
    })->name('dashboard');


    // ── Profile ───────────────────────────────────────────────────────
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // ── Global Search ──────────────────────────────────────────────────
    Route::get('/global-search', [GlobalSearchController::class, 'search'])->name('global-search');

    // ── Notifications ─────────────────────────────────────────────────
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unread-count');
    Route::get('/notifications/recent', [NotificationController::class, 'recent'])->name('notifications.recent');
    Route::get('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');

    // ── Internal Staff Messages ───────────────────────────────────────
    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/create', [MessageController::class, 'create'])->name('messages.create');
    Route::get('/messages/recent', [MessageController::class, 'recent'])->name('messages.recent');
    Route::get('/messages/{conversation}', [MessageController::class, 'show'])->name('messages.show');
    Route::post('/messages', [MessageController::class, 'store'])->name('messages.store');

    // ── Settings ──────────────────────────────────────────────────────
    Route::get('/settings', fn () => view('settings.index'))->name('settings.index');
    Route::get('/settings/appearance', fn () => view('settings.appearance'))->name('settings.appearance');
    Route::get('/settings/account', fn (\Illuminate\Http\Request $request) => view('settings.account', [
        'user' => $request->user(),
    ]))->name('settings.account');

    // ── Patients ──────────────────────────────────────────────────────
    // Patient Information module — read-only. Search, view, and archive only.
    // Patient records are owned by the upstream patient data / registration system.
    Route::prefix('patients')
         ->name('patients.')
         ->middleware('role:super_admin,admin,doctor')
         ->group(function () {
             Route::get('/',         [PatientController::class, 'index'])->name('index');
             Route::get('/{patient}',[PatientController::class, 'show'])->name('show');
             Route::delete('/{patient}', [PatientController::class, 'destroy'])->name('destroy');
         });

    // ═══════════════════════════════════════════════════════════════════
    // SUPER ADMIN ROUTES (Master System Authority)
    // ═══════════════════════════════════════════════════════════════════
    Route::prefix('super-admin')
         ->middleware('role:super_admin')
         ->name('super-admin.')
         ->group(function () {
             Route::get('/dashboard', [\App\Http\Controllers\SuperAdmin\DashboardController::class, 'index'])->name('dashboard');
             Route::get('/dashboard/analytics', [\App\Http\Controllers\SuperAdmin\DashboardController::class, 'analyticsData'])->name('dashboard.analytics');

             // Master Catalog
             Route::get('/catalog', [\App\Http\Controllers\SuperAdmin\CatalogController::class, 'index'])->name('catalog.index');
             Route::post('/catalog/services', [\App\Http\Controllers\SuperAdmin\CatalogController::class, 'storeService'])->name('catalog.services.store');
             Route::put('/catalog/services/{service}', [\App\Http\Controllers\SuperAdmin\CatalogController::class, 'updateService'])->name('catalog.services.update');
             Route::patch('/catalog/services/{service}/status', [\App\Http\Controllers\SuperAdmin\CatalogController::class, 'updateServiceStatus'])->name('catalog.services.status');
             Route::patch('/catalog/lab-tests/{labTest}/lifecycle', [\App\Http\Controllers\SuperAdmin\CatalogController::class, 'updateLabTestLifecycle'])->name('catalog.lab-tests.lifecycle');

             // Diagnostic Services Configuration & Redirects
             Route::get('/services/diagnostic', [\App\Http\Controllers\SuperAdmin\CatalogController::class, 'diagnosticServices'])->name('services.diagnostic');
             Route::get('/services/clinical', fn() => redirect()->route('super-admin.services.diagnostic'))->name('services.clinical');
             Route::get('/services/treatment', fn() => redirect()->route('super-admin.catalog.index'))->name('services.treatment');

             // Clinical Codes (ICD / CPT / LOINC)
             Route::get('/clinical-codes', [\App\Http\Controllers\SuperAdmin\ClinicalCodeController::class, 'index'])->name('clinical-codes.index');
             Route::patch('/clinical-codes/systems/{system}/verify-license', [\App\Http\Controllers\SuperAdmin\ClinicalCodeController::class, 'verifyLicense'])->name('clinical-codes.verify-license');
             Route::post('/clinical-codes/systems/{system}/stage', [\App\Http\Controllers\SuperAdmin\ClinicalCodeController::class, 'stageVersion'])->name('clinical-codes.stage');
             Route::post('/clinical-codes/versions/{version}/publish', [\App\Http\Controllers\SuperAdmin\ClinicalCodeController::class, 'publish'])->name('clinical-codes.publish');
             Route::post('/clinical-codes/versions/{version}/rollback', [\App\Http\Controllers\SuperAdmin\ClinicalCodeController::class, 'rollback'])->name('clinical-codes.rollback');

             // Protected Audit Vault
             Route::get('/audit-vault', [\App\Http\Controllers\SuperAdmin\AuditVaultController::class, 'index'])->name('audit-vault.index');
             Route::get('/audit-vault/export', [\App\Http\Controllers\SuperAdmin\AuditVaultController::class, 'export'])->name('audit-vault.export');
             Route::get('/audit-vault/{auditLog}', [\App\Http\Controllers\SuperAdmin\AuditVaultController::class, 'show'])->name('audit-vault.show');

             // Full User Account Governance (View, Monitor, Status, Role & Security Controls — User Creation Disabled for Super Admin)
             Route::get('/users', [\App\Http\Controllers\SuperAdmin\UserManagementController::class, 'index'])->name('users.index');
             Route::match(['get', 'post'], '/users/create', function () {
                 abort(403, 'User account creation is restricted to Hospital Administration onboarding workflows.');
             });
             Route::post('/users', function () {
                 abort(403, 'User account creation is restricted to Hospital Administration onboarding workflows.');
             });
             Route::get('/users/{user}', [\App\Http\Controllers\SuperAdmin\UserManagementController::class, 'show'])->name('users.show');
             Route::get('/users/{user}/edit', [\App\Http\Controllers\SuperAdmin\UserManagementController::class, 'edit'])->name('users.edit');
             Route::put('/users/{user}', [\App\Http\Controllers\SuperAdmin\UserManagementController::class, 'update'])->name('users.update');
             Route::delete('/users/{user}', [\App\Http\Controllers\SuperAdmin\UserManagementController::class, 'archive'])->name('users.destroy');
             Route::post('/users/{id}/restore', [\App\Http\Controllers\SuperAdmin\UserManagementController::class, 'restore'])->name('users.restore');
             Route::delete('/users/{id}/force-delete', [\App\Http\Controllers\SuperAdmin\UserManagementController::class, 'forceDelete'])->name('users.force-delete');
             Route::patch('/users/{user}/toggle-status', [\App\Http\Controllers\SuperAdmin\UserManagementController::class, 'toggleStatus'])->name('users.toggle-status');
             Route::post('/users/{user}/unlock', [\App\Http\Controllers\SuperAdmin\UserManagementController::class, 'unlock'])->name('users.unlock');
             Route::post('/users/{user}/reset-password', [\App\Http\Controllers\SuperAdmin\UserManagementController::class, 'resetPassword'])->name('users.reset-password');
             Route::post('/users/{user}/terminate-session', [\App\Http\Controllers\SuperAdmin\UserManagementController::class, 'terminateSession'])->name('users.terminate-session');
             Route::post('/users/{user}/print-password', [\App\Http\Controllers\SuperAdmin\UserManagementController::class, 'updatePrintPassword'])->name('users.print-password.update');
             Route::post('/users/{user}/print-password/reset', [\App\Http\Controllers\SuperAdmin\UserManagementController::class, 'resetPrintPassword'])->name('users.print-password.reset');

             // Privileged Admin Accounts
             Route::get('/admins', [\App\Http\Controllers\SuperAdmin\AdminAccountController::class, 'index'])->name('admins.index');
             Route::post('/admins', [\App\Http\Controllers\SuperAdmin\AdminAccountController::class, 'store'])->name('admins.store');
             Route::patch('/admins/{user}/toggle-active', [\App\Http\Controllers\SuperAdmin\AdminAccountController::class, 'toggleActive'])->name('admins.toggle-active');
             Route::post('/admins/{user}/unlock', [\App\Http\Controllers\SuperAdmin\AdminAccountController::class, 'unlock'])->name('admins.unlock');
             Route::post('/admins/{user}/reset-password', [\App\Http\Controllers\SuperAdmin\AdminAccountController::class, 'sendPasswordReset'])->name('admins.reset-password');
             Route::delete('/admins/{user}', [\App\Http\Controllers\SuperAdmin\AdminAccountController::class, 'archive'])->name('admins.archive');
             Route::post('/admins/{id}/restore', [\App\Http\Controllers\SuperAdmin\AdminAccountController::class, 'restore'])->name('admins.restore');

             // Doctor Provisioning Authorizations
             Route::get('/doctor-provisioning', [\App\Http\Controllers\SuperAdmin\DoctorProvisioningController::class, 'index'])->name('doctor-provisioning.index');
             Route::post('/doctor-provisioning/{accessRequest}/approve', [\App\Http\Controllers\SuperAdmin\DoctorProvisioningController::class, 'approve'])->name('doctor-provisioning.approve');
             Route::post('/doctor-provisioning/{accessRequest}/reject', [\App\Http\Controllers\SuperAdmin\DoctorProvisioningController::class, 'reject'])->name('doctor-provisioning.reject');

             // System Monitoring (Technical Health, Performance, Read-Only Database, Integrations)
             Route::prefix('monitoring')->name('monitoring.')->group(function () {
                 Route::get('/subsystems', [\App\Http\Controllers\SuperAdmin\SystemMonitoringController::class, 'subsystems'])
                     ->middleware('permission:monitoring.subsystems.view')
                     ->name('subsystems');
                 Route::post('/subsystems/refresh', [\App\Http\Controllers\SuperAdmin\SystemMonitoringController::class, 'refreshSubsystems'])
                     ->middleware('permission:monitoring.subsystems.view')
                     ->name('subsystems.refresh');
                 Route::get('/performance', [\App\Http\Controllers\SuperAdmin\SystemMonitoringController::class, 'performance'])
                     ->middleware('permission:monitoring.performance.view')
                     ->name('performance');
                 Route::get('/database', [\App\Http\Controllers\SuperAdmin\SystemMonitoringController::class, 'database'])
                     ->middleware('permission:monitoring.database.view')
                     ->name('database');
                 Route::get('/integrations', [\App\Http\Controllers\SuperAdmin\SystemMonitoringController::class, 'integrations'])
                     ->middleware('permission:monitoring.integrations.view')
                     ->name('integrations');
                 Route::post('/integrations/pms-supply/probe', [\App\Http\Controllers\SuperAdmin\SystemMonitoringController::class, 'probePmsSupplyApi'])
                     ->middleware('permission:monitoring.integrations.view')
                     ->name('integrations.pms-probe');
             });

             // System Analytics (Platform Performance & Usage)
             Route::get('/analytics', [\App\Http\Controllers\SuperAdmin\SystemAnalyticsController::class, 'index'])
                 ->middleware('permission:analytics.system.view')
                 ->name('analytics.index');

             // Security Settings (Authentication, Password Policy, Lockout, Rate Limits)
             Route::get('/settings', [\App\Http\Controllers\SuperAdmin\SystemSettingsController::class, 'index'])->name('settings.index');
             Route::post('/settings', [\App\Http\Controllers\SuperAdmin\SystemSettingsController::class, 'update'])->name('settings.update');

             // Centralized System Settings (Branding, Session Lock, OTP Policy, Preferences, Maintenance)
             Route::get('/system-settings', [\App\Http\Controllers\SuperAdmin\GeneralSystemSettingsController::class, 'index'])
                 ->middleware('permission:settings.system.manage')
                 ->name('system-settings.index');
             Route::post('/system-settings', [\App\Http\Controllers\SuperAdmin\GeneralSystemSettingsController::class, 'update'])
                 ->middleware('permission:settings.system.manage')
                 ->name('system-settings.update');
             Route::post('/system-settings/reset', [\App\Http\Controllers\SuperAdmin\GeneralSystemSettingsController::class, 'resetDefaults'])
                 ->middleware('permission:settings.system.manage')
                 ->name('system-settings.reset');

              // Department Configuration
              Route::get('/departments', [\App\Http\Controllers\SuperAdmin\DepartmentController::class, 'index'])->name('departments.index');

              // Database Backup & Recovery
             Route::get('/backup', [\App\Http\Controllers\SuperAdmin\BackupController::class, 'index'])->name('backup.index');
             Route::post('/backup/trigger', [\App\Http\Controllers\SuperAdmin\BackupController::class, 'trigger'])->name('backup.trigger');
             Route::post('/backup/schedule', [\App\Http\Controllers\SuperAdmin\BackupController::class, 'updateSchedule'])->name('backup.schedule');
             Route::post('/backup/prune', [\App\Http\Controllers\SuperAdmin\BackupController::class, 'prune'])->name('backup.prune');
             Route::post('/backup/{backupRun}/verify', [\App\Http\Controllers\SuperAdmin\BackupController::class, 'verify'])->name('backup.verify');
             Route::get('/backup/{backupRun}/download', [\App\Http\Controllers\SuperAdmin\BackupController::class, 'download'])
                 ->middleware('permission:backup.download')
                 ->name('backup.download');
             Route::post('/backup/{backupRun}/restore', [\App\Http\Controllers\SuperAdmin\BackupController::class, 'restore'])
                 ->middleware('permission:backup.restore')
                 ->name('backup.restore');
         });

    // ═══════════════════════════════════════════════════════════════════
    // ADMIN ROUTES (Daily Hospital Operations)
    // ═══════════════════════════════════════════════════════════════════
    Route::prefix('admin')
         ->name('admin.')
         ->group(function () {
             // System Governance Shared Routes (Super Admin & Admin)
             Route::middleware('role:super_admin,admin')->group(function () {
                 Route::resource('users', UserController::class)->except(['create', 'store']);
                 Route::resource('roles', RoleController::class);
                 Route::post('users/{user}/assign-role', [UserController::class, 'assignRole'])->name('users.assign-role');
                 Route::post('users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
                 Route::post('users/{id}/restore', [UserController::class, 'restore'])->name('users.restore');
                 Route::get('users/{id}/archived', [UserController::class, 'showArchived'])->name('users.archived');
                 Route::post('users/{user}/unlock', [UserController::class, 'unlockAccount'])->name('users.unlock');
                  Route::post('users/{user}/terminate-session', [UserController::class, 'terminateSession'])->name('users.terminate-session');

                 // ── Hospital Settings & Financial Rules ────────────────────
                 Route::get('hospital-settings', [\App\Http\Controllers\Admin\HospitalSettingsController::class, 'index'])->name('hospital-settings.index');
                 Route::post('hospital-settings/branding', [\App\Http\Controllers\Admin\HospitalSettingsController::class, 'updateBranding'])->name('hospital-settings.branding');
                 Route::post('hospital-settings/hours', [\App\Http\Controllers\Admin\HospitalSettingsController::class, 'updateOperatingHours'])->name('hospital-settings.hours');
                 Route::post('hospital-settings/queue', [\App\Http\Controllers\Admin\HospitalSettingsController::class, 'updateQueueSettings'])->name('hospital-settings.queue');
                 Route::post('hospital-settings/financial-rules', [\App\Http\Controllers\Admin\HospitalSettingsController::class, 'storeFinancialRule'])->name('hospital-settings.financial-rules');
             });

             // Daily Operational Administration (Admin only)
             Route::middleware('role:admin')->group(function () {
                 Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');

                 // ── Doctor Account Management ──────────────────────────────
                 Route::get('doctors', [\App\Http\Controllers\Admin\DoctorAccountController::class, 'index'])->name('doctors.index');
                 Route::post('doctors/request-provisioning', [\App\Http\Controllers\Admin\DoctorAccountController::class, 'requestProvisioning'])->name('doctors.request-provisioning');
                 Route::patch('doctors/{user}/toggle-active', [\App\Http\Controllers\Admin\DoctorAccountController::class, 'toggleActive'])->name('doctors.toggle-active');
                 Route::post('doctors/{user}/unlock', [\App\Http\Controllers\Admin\DoctorAccountController::class, 'unlock'])->name('doctors.unlock');
                 Route::post('doctors/{user}/reset-password', [\App\Http\Controllers\Admin\DoctorAccountController::class, 'sendPasswordReset'])->name('doctors.reset-password');

                 // ── Staff Account Management ───────────────────────────────
                 Route::get('staff', [\App\Http\Controllers\Admin\StaffAccountController::class, 'index'])->name('staff.index');
                 Route::post('staff', [\App\Http\Controllers\Admin\StaffAccountController::class, 'store'])->name('staff.store');
                 Route::patch('staff/{user}/toggle-active', [\App\Http\Controllers\Admin\StaffAccountController::class, 'toggleActive'])->name('staff.toggle-active');
                 Route::post('staff/{user}/unlock', [\App\Http\Controllers\Admin\StaffAccountController::class, 'unlock'])->name('staff.unlock');
                 Route::post('staff/{user}/reset-password', [\App\Http\Controllers\Admin\StaffAccountController::class, 'sendPasswordReset'])->name('staff.reset-password');

                 // ── Operations Monitor ─────────────────────────────────────
                 Route::get('operations', [\App\Http\Controllers\Admin\OperationsMonitorController::class, 'index'])->name('operations.index');

                 // ── SORS Schedule Approvals (Admin Approval Queue) ─────────
                 Route::get('sors-approvals', [\App\Http\Controllers\Admin\SorsScheduleApprovalController::class, 'index'])
                     ->middleware('permission:sors.schedules.approve')
                     ->name('sors-approvals.index');

                 // ── Patient Intake & Portal Account Linking ────────────────
                 Route::get('patients/intake', [\App\Http\Controllers\Admin\PatientIntakeController::class, 'create'])->name('patients.intake');
                 Route::post('patients/{patient}/link-portal', [\App\Http\Controllers\Admin\PatientIntakeController::class, 'linkAccount'])->name('patients.link-portal');

                 // ── Audit Logs (read-only) ──────────────────────────────────────────────────────────────
                 Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
                 Route::get('audit-logs/{auditLog}', [AuditLogController::class, 'show'])->name('audit-logs.show');
             });

             // ── LIS & RIS Operational Catalog & Service Pricing (Permission-Enforced; Admin Operational Ownership) ──
             Route::prefix('pricing/diagnostics')->name('pricing.')->group(function () {
                 Route::get('/', [\App\Http\Controllers\Admin\DiagnosticCatalogPricingController::class, 'index'])
                      ->name('diagnostics.index');
                 Route::post('/lab-tests', [\App\Http\Controllers\Admin\DiagnosticCatalogPricingController::class, 'storeLabTest'])
                      ->middleware(['permission:lis.catalog.manage', 'permission:lis.pricing.manage'])
                      ->name('lab-tests.store');
                 Route::put('/lab-tests/{labTest}', [\App\Http\Controllers\Admin\DiagnosticCatalogPricingController::class, 'updateLabTest'])
                      ->middleware('permission:lis.pricing.manage')
                      ->name('lab-tests.update');
                 Route::post('/ris-procedures', [\App\Http\Controllers\Admin\DiagnosticCatalogPricingController::class, 'storeRisProcedure'])
                      ->middleware(['permission:ris.catalog.manage', 'permission:ris.pricing.manage'])
                      ->name('ris-procedures.store');
                 Route::put('/ris-procedures/{service}', [\App\Http\Controllers\Admin\DiagnosticCatalogPricingController::class, 'updateRisProcedure'])
                      ->middleware('permission:ris.pricing.manage')
                      ->name('ris-procedures.update');
                 Route::post('/change-requests', [\App\Http\Controllers\Admin\DiagnosticCatalogPricingController::class, 'submitChangeRequest'])
                      ->name('change-requests.store');
                 Route::patch('/change-requests/{changeRequest}/approve', [\App\Http\Controllers\Admin\DiagnosticCatalogPricingController::class, 'approveChangeRequest'])
                      ->name('change-requests.approve');
                 Route::patch('/change-requests/{changeRequest}/reject', [\App\Http\Controllers\Admin\DiagnosticCatalogPricingController::class, 'rejectChangeRequest'])
                      ->name('change-requests.reject');
             });
         });

    // ═══════════════════════════════════════════════════════════════════
    // ── Outpatient Appointments & Clinic Scheduling (Admin & Doctor) ──
    Route::prefix('admin')
         ->name('admin.')
         ->middleware('role:super_admin,admin,doctor')
         ->group(function () {
             Route::get('appointments', [\App\Http\Controllers\Admin\AppointmentController::class, 'index'])->name('appointments.index');
             Route::post('appointments', [\App\Http\Controllers\Admin\AppointmentController::class, 'store'])->name('appointments.store');
             Route::patch('appointments/{appointment}/status', [\App\Http\Controllers\Admin\AppointmentController::class, 'updateStatus'])->name('appointments.status');
         });

    // DOCTOR DASHBOARD
    // ═══════════════════════════════════════════════════════════════════
    Route::get('/doctor/dashboard', [DashboardController::class, 'doctor'])
         ->middleware('role:super_admin,admin,doctor')
         ->name('doctor.dashboard');

    // ═══════════════════════════════════════════════════════════════════
    // VIRTUAL MEDISENSE AI — Clinical Decision Support (Doctor-Only)
    // ═══════════════════════════════════════════════════════════════════
    Route::prefix('medisense')
         ->name('medisense.')
         ->middleware('role:doctor')
         ->group(function () {
             Route::get('/', [MedisenseController::class, 'index'])->name('index');
             Route::get('/{patient}', [MedisenseController::class, 'show'])->name('show');
             Route::post('/{patient}/analyze', [MedisenseController::class, 'analyze'])->name('analyze');
             Route::patch('/{patient}/findings', [MedisenseController::class, 'updateFindings'])->name('update-findings');
         });

    // ═══════════════════════════════════════════════════════════════════
    // LIS — Laboratory Information System
    // ═══════════════════════════════════════════════════════════════════
    Route::prefix('lab')
         ->name('lab.')
         ->group(function () {

             // Dashboard for lab staff
             Route::get('/dashboard', [DashboardController::class, 'lab'])
                  ->middleware('role:admin,med-tech,doctor')
                  ->name('dashboard');

             // Lab Requests (Doctor creates, Med-Tech manages)
             Route::resource('requests', LabRequestController::class)
                  ->parameters(['requests' => 'labRequest'])
                  ->middleware('role:super_admin,admin,doctor,med-tech');

             Route::patch('requests/{labRequest}/receive', [LabRequestController::class, 'receive'])
                  ->middleware('role:med-tech')
                  ->name('requests.receive');

             Route::patch('requests/{labRequest}/reject', [LabRequestController::class, 'reject'])
                  ->middleware('role:med-tech')
                  ->name('requests.reject');

             Route::get('requests/{labRequest}/print', [LabRequestController::class, 'print'])
                  ->middleware('role:super_admin,admin,doctor,med-tech')
                  ->name('requests.print');

             // Lab Results (Med-Tech encodes)
             Route::get('results/{labResult}/print', [LabResultController::class, 'print'])
                  ->middleware('role:admin,med-tech,doctor')
                  ->name('results.print');

             Route::resource('results', LabResultController::class)
                   ->parameters(['results' => 'labResult'])
                   ->middleware('role:admin,med-tech,doctor')
                   ->middlewareFor(['store', 'update', 'destroy'], 'permission:lis.results.enter');

             Route::patch('results/{labResult}/validate', [LabResultController::class, 'validate'])
                  ->middleware(['role:med-tech', 'permission:lis.results.verify'])
                  ->name('results.validate');

             Route::patch('results/{labResult}/release', [LabResultController::class, 'release'])
                  ->middleware(['role:med-tech', 'permission:lis.results.release'])
                  ->name('results.release');

             // Authorized correction of a RELEASED result (original value + attribution preserved; reason mandatory)
             Route::patch('results/{labResult}/correct', [LabResultController::class, 'correct'])
                  ->middleware(['role:med-tech', 'permission:lis.results.correct'])
                  ->name('results.correct');

             // Specimen Identification, Direct Testing & History (Specimen ID canonical identifier)
             Route::get('specimens', [LabSpecimenController::class, 'index'])
                  ->middleware('role:super_admin,admin,med-tech')
                  ->name('specimens.index');
             Route::get('specimens/identify', [LabSpecimenController::class, 'identify'])
                  ->middleware('role:super_admin,admin,med-tech')
                  ->name('specimens.identify');
             Route::post('specimens', [LabSpecimenController::class, 'store'])
                  ->middleware('role:med-tech')
                  ->name('specimens.store');
             Route::get('specimens/{specimen}', [LabSpecimenController::class, 'show'])
                  ->middleware('role:super_admin,admin,med-tech')
                  ->name('specimens.show');
             Route::post('specimens/{specimen}/proceed-to-testing', [LabSpecimenController::class, 'proceedToTesting'])
                  ->middleware('role:med-tech')
                  ->name('specimens.proceed');
             Route::patch('specimens/{specimen}/receive', [LabSpecimenController::class, 'receive'])
                  ->middleware('role:med-tech')
                  ->name('specimens.receive');
             Route::post('specimens/{specimen}/inspect', [LabSpecimenController::class, 'inspect'])
                  ->middleware('role:med-tech')
                  ->name('specimens.inspect');
             Route::patch('specimens/{specimen}/accept', [LabSpecimenController::class, 'accept'])
                  ->middleware('role:med-tech')
                  ->name('specimens.accept');
             Route::patch('specimens/{specimen}/reject', [LabSpecimenController::class, 'reject'])
                  ->middleware('role:med-tech')
                  ->name('specimens.reject');
             Route::post('specimens/{specimen}/recollect', [LabSpecimenController::class, 'recollect'])
                  ->middleware('role:med-tech')
                  ->name('specimens.recollect');
             Route::patch('specimens/{specimen}/process', [LabSpecimenController::class, 'startProcessing'])
                  ->middleware('role:med-tech')
                  ->name('specimens.process');

             // Critical Alerts Queue
             Route::get('alerts', [LabCriticalAlertController::class, 'index'])
                  ->middleware('role:super_admin,admin,med-tech,doctor')
                  ->name('alerts.index');
             Route::get('alerts/{alert}', [LabCriticalAlertController::class, 'show'])
                  ->middleware('role:super_admin,admin,med-tech,doctor')
                  ->name('alerts.show');
             Route::patch('alerts/{alert}/verify', [LabCriticalAlertController::class, 'verify'])
                  ->middleware(['role:med-tech', 'permission:lis.results.verify'])
                  ->name('alerts.verify');
             Route::post('alerts/{alert}/notify', [LabCriticalAlertController::class, 'notify'])
                  ->middleware('role:med-tech')
                  ->name('alerts.notify');
             Route::post('alerts/{alert}/acknowledge', [LabCriticalAlertController::class, 'acknowledge'])
                  ->middleware('role:med-tech,doctor')
                  ->name('alerts.acknowledge');

             // Test Catalog & Reference Ranges (read-only pricing for lab staff)
             Route::get('catalog', [LabTestCatalogController::class, 'index'])
                  ->middleware('role:super_admin,admin,med-tech,doctor')
                  ->name('catalog.index');
             Route::get('catalog/{labTest}', [LabTestCatalogController::class, 'show'])
                  ->middleware('role:super_admin,admin,med-tech,doctor')
                  ->name('catalog.show');
             Route::patch('catalog/{labTest}/technical', [LabTestCatalogController::class, 'updateTechnical'])
                  ->middleware('role:super_admin,med-tech')
                  ->name('catalog.update-technical');
             Route::post('catalog/{labTest}/reference-ranges', [LabTestCatalogController::class, 'storeReferenceRange'])
                  ->middleware('role:super_admin,med-tech')
                  ->name('catalog.reference-ranges.store');
             Route::patch('catalog/{labTest}/critical-thresholds', [LabTestCatalogController::class, 'updateCriticalThresholds'])
                  ->middleware('role:super_admin,med-tech')
                  ->name('catalog.critical-thresholds.update');

             // Lab Resource Monitoring (Reagents & Consumables — monitoring only)
             Route::get('resources', [LabResourceController::class, 'index'])
                  ->middleware('role:super_admin,admin,med-tech')
                  ->name('resources.index');
             Route::get('resources/{resource}', [LabResourceController::class, 'show'])
                  ->middleware('role:super_admin,admin,med-tech')
                  ->name('resources.show');
         });

    // ═══════════════════════════════════════════════════════════════════
    // RIS — Radiology Information System (Consolidated Single Radiology Role)
    // ═══════════════════════════════════════════════════════════════════
    Route::prefix('radiology')
         ->name('radiology.')
         ->group(function () {

             Route::get('/dashboard', [DashboardController::class, 'radiology'])
                  ->middleware('role:super_admin,admin,doctor,radiology')
                  ->name('dashboard');

             Route::resource('requests', RadiologyRequestController::class)
                  ->parameters(['requests' => 'radiologyRequest'])
                  ->middleware('role:super_admin,admin,doctor,radiology');

             Route::patch('requests/{radiologyRequest}/schedule', [RadiologyRequestController::class, 'schedule'])
                  ->middleware('role:radiology')
                  ->name('requests.schedule');

             Route::patch('requests/{radiologyRequest}/start', [RadiologyRequestController::class, 'start'])
                  ->middleware('role:radiology')
                  ->name('requests.start');

             Route::post('requests/{radiologyRequest}/upload', [RadiologyRequestController::class, 'uploadImage'])
                  ->middleware('role:radiology')
                  ->name('requests.upload');

             Route::get('images', [RadiologyRequestController::class, 'imagesIndex'])
                  ->middleware('role:super_admin,admin,doctor,radiology')
                  ->name('images.index');

             Route::get('images/{image}/view', [RadiologyRequestController::class, 'viewImage'])
                  ->middleware('role:super_admin,admin,doctor,radiology')
                  ->name('images.view');

             Route::get('images/{image}/download', [RadiologyRequestController::class, 'downloadImage'])
                  ->middleware('role:super_admin,admin,doctor,radiology')
                  ->name('images.download');

             Route::patch('requests/{radiologyRequest}/complete', [RadiologyRequestController::class, 'complete'])
                  ->middleware('role:radiology')
                  ->name('requests.complete');

             Route::get('results', [RadiologyReportController::class, 'resultsIndex'])
                  ->middleware('role:super_admin,admin,doctor,radiology')
                  ->name('results.index');

             Route::resource('reports', RadiologyReportController::class)
                  ->parameters(['reports' => 'radiologyReport'])
                  ->middleware('role:super_admin,admin,doctor,radiology');

             Route::get('reports/{radiologyReport}/print', [RadiologyReportController::class, 'print'])
                  ->middleware('role:super_admin,admin,doctor,radiology')
                  ->name('reports.print');

             Route::patch('reports/{radiologyReport}/approve', [RadiologyReportController::class, 'approve'])
                  ->middleware('role:radiology')
                  ->name('reports.approve');

             Route::patch('reports/{radiologyReport}/return-for-correction', [RadiologyReportController::class, 'returnForCorrection'])
                  ->middleware('role:radiology')
                  ->name('reports.return');

             Route::patch('reports/{radiologyReport}/release', [RadiologyReportController::class, 'release'])
                  ->middleware('role:radiology')
                  ->name('reports.release');

             Route::get('catalog', [RadiologyRequestController::class, 'catalogIndex'])
                  ->middleware('role:super_admin,admin,doctor,radiology')
                  ->name('catalog.index');

             Route::get('resources', [RadiologyRequestController::class, 'resourcesIndex'])
                  ->middleware('role:super_admin,admin,radiology')
                  ->name('resources.index');
         });

    // ═══════════════════════════════════════════════════════════════════
    // PMS — Pharmacy Management System
    // ═══════════════════════════════════════════════════════════════════
    Route::prefix('pharmacy')
         ->name('pharmacy.')
         ->group(function () {

             Route::get('/dashboard', [DashboardController::class, 'pharmacy'])
                  ->middleware('role:super_admin,admin,doctor,pharmacist')
                  ->name('dashboard');

             Route::get('prescriptions/{prescription}/print', [PrescriptionController::class, 'print'])
                  ->middleware('role:super_admin,admin,doctor,pharmacist')
                  ->name('prescriptions.print');

             Route::resource('prescriptions', PrescriptionController::class)
                  ->middleware('role:super_admin,admin,doctor,pharmacist');

             Route::patch('prescriptions/{prescription}/verify', [PrescriptionController::class, 'verify'])
                  ->middleware(['role:pharmacist', 'permission:pms.prescriptions.verify'])
                  ->name('prescriptions.verify');

             Route::patch('prescriptions/{prescription}/hold', [PrescriptionController::class, 'holdDispensing'])
                  ->middleware('role:pharmacist')
                  ->name('prescriptions.hold');

             Route::patch('prescriptions/{prescription}/release-hold', [PrescriptionController::class, 'releaseHold'])
                  ->middleware('role:pharmacist')
                  ->name('prescriptions.release-hold');

             Route::patch('prescriptions/{prescription}/clarification', [PrescriptionController::class, 'requestClarification'])
                  ->middleware('role:pharmacist')
                  ->name('prescriptions.clarification');

             Route::patch('prescriptions/{prescription}/reject', [PrescriptionController::class, 'reject'])
                  ->middleware(['role:pharmacist', 'permission:pms.prescriptions.verify'])
                  ->name('prescriptions.reject');

             Route::get('dispensing/{dispensing}/print', [DispensingController::class, 'print'])
                  ->middleware('role:super_admin,admin,pharmacist,doctor')
                  ->name('dispensing.print');

             Route::resource('dispensing', DispensingController::class)
                   ->middleware('role:super_admin,admin,pharmacist,doctor')
                   ->middlewareFor(['create', 'store', 'edit', 'update', 'destroy'], 'permission:pms.dispense');

             Route::get('medicines', [MedicineAvailabilityController::class, 'index'])
                  ->middleware('role:super_admin,admin,doctor,pharmacist')
                  ->name('medicines.index');

             // ── Point of Sale (POS) — Integrated into Pharmacist Account ──
             Route::get('pos', [\App\Http\Controllers\Pharmacy\PosController::class, 'index'])
                  ->middleware('role:pharmacist')
                  ->name('pos.index');

             Route::post('pos/checkout', [\App\Http\Controllers\Pharmacy\PosController::class, 'checkout'])
                  ->middleware('role:pharmacist')
                  ->name('pos.checkout');

             Route::get('pos/receipt/{transaction}', [\App\Http\Controllers\Pharmacy\PosController::class, 'receipt'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('pos.receipt');

             Route::patch('pos/transactions/{transaction}/void-refund', [\App\Http\Controllers\Pharmacy\PosController::class, 'voidOrRefund'])
                  ->middleware(['role:pharmacist', 'permission:pms.pos.refund_void'])
                  ->name('pos.void-refund');

             // ── Sales & Transactions (Sales Records, Outpatient, Inpatient, Discounts) ──
             Route::get('sales', [\App\Http\Controllers\Pharmacy\SalesRecordController::class, 'index'])
                  ->middleware(['role:pharmacist', 'permission:pms.sales.view'])
                  ->name('sales.index');

             Route::get('sales/{transaction}/print', [\App\Http\Controllers\Pharmacy\SalesRecordController::class, 'print'])
                  ->middleware(['role:pharmacist', 'permission:pms.sales.view'])
                  ->name('sales.print');

             Route::get('sales/{transaction}', [\App\Http\Controllers\Pharmacy\SalesRecordController::class, 'show'])
                  ->middleware(['role:pharmacist', 'permission:pms.sales.view'])
                  ->name('sales.show');

             Route::get('transactions/outpatient', [\App\Http\Controllers\Pharmacy\OutpatientTransactionController::class, 'index'])
                  ->middleware(['role:pharmacist', 'permission:pms.sales.view'])
                  ->name('transactions.outpatient');

             Route::get('transactions/outpatient/{transaction}', [\App\Http\Controllers\Pharmacy\OutpatientTransactionController::class, 'show'])
                  ->middleware(['role:pharmacist', 'permission:pms.sales.view'])
                  ->name('transactions.outpatient.show');

             Route::patch('transactions/outpatient/{transaction}/payment-status', [\App\Http\Controllers\Pharmacy\OutpatientTransactionController::class, 'updatePaymentStatus'])
                  ->middleware(['role:pharmacist', 'permission:pms.sales.view'])
                  ->name('transactions.outpatient.payment-status');

             Route::get('transactions/inpatient', [\App\Http\Controllers\Pharmacy\InpatientTransactionController::class, 'index'])
                  ->middleware(['role:pharmacist', 'permission:pms.sales.view'])
                  ->name('transactions.inpatient');

             Route::post('transactions/inpatient', [\App\Http\Controllers\Pharmacy\InpatientTransactionController::class, 'store'])
                  ->middleware(['role:pharmacist', 'permission:pms.charges.manage'])
                  ->name('transactions.inpatient.store');

             Route::get('transactions/inpatient/{transaction}', [\App\Http\Controllers\Pharmacy\InpatientTransactionController::class, 'show'])
                  ->middleware(['role:pharmacist', 'permission:pms.sales.view'])
                  ->name('transactions.inpatient.show');

             Route::patch('transactions/inpatient/{transaction}/charge-status', [\App\Http\Controllers\Pharmacy\InpatientTransactionController::class, 'updateChargeStatus'])
                  ->middleware(['role:pharmacist', 'permission:pms.charges.manage'])
                  ->name('transactions.inpatient.charge-status');

             Route::get('discounts', [\App\Http\Controllers\Pharmacy\DiscountManagementController::class, 'index'])
                  ->middleware(['role:pharmacist', 'permission:pms.sales.view'])
                  ->name('discounts.index');

             Route::get('discounts/{transaction}', [\App\Http\Controllers\Pharmacy\DiscountManagementController::class, 'show'])
                  ->middleware(['role:pharmacist', 'permission:pms.sales.view'])
                  ->name('discounts.show');

             Route::post('discounts/{transaction}/adjust', [\App\Http\Controllers\Pharmacy\DiscountManagementController::class, 'adjust'])
                  ->middleware(['role:pharmacist'])
                  ->name('discounts.adjust');

             Route::patch('discounts/{transaction}/approval', [\App\Http\Controllers\Pharmacy\DiscountManagementController::class, 'updateApproval'])
                  ->middleware(['role:pharmacist'])
                  ->name('discounts.approval');

             // ── Product Catalog & Integrated Pricing Governance (Under Inventory) ──
             Route::get('products', [\App\Http\Controllers\Pharmacy\ProductCatalogController::class, 'index'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('products.index');

             Route::get('products/create', [\App\Http\Controllers\Pharmacy\ProductCatalogController::class, 'create'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('products.create');

             Route::post('products', [\App\Http\Controllers\Pharmacy\ProductCatalogController::class, 'store'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('products.store');

             Route::post('products/categories', [\App\Http\Controllers\Pharmacy\ProductCatalogController::class, 'storeCategory'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('products.categories.store');

             Route::patch('products/categories/{category}/deactivate', [\App\Http\Controllers\Pharmacy\ProductCatalogController::class, 'deactivateCategory'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('products.categories.deactivate');

             Route::delete('products/categories/{category}', [\App\Http\Controllers\Pharmacy\ProductCatalogController::class, 'destroyCategory'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('products.categories.destroy');

             Route::get('products/{product}', [\App\Http\Controllers\Pharmacy\ProductCatalogController::class, 'show'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('products.show');

             Route::patch('products/{product}', [\App\Http\Controllers\Pharmacy\ProductCatalogController::class, 'update'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('products.update');

             Route::patch('products/{product}/status', [\App\Http\Controllers\Pharmacy\ProductCatalogController::class, 'updateStatus'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('products.status');

             Route::post('products/{product}/pricing/request', [\App\Http\Controllers\Pharmacy\ProductCatalogController::class, 'requestPrice'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('products.pricing.request');

             Route::patch('products/pricing/{adjustment}/approve', [\App\Http\Controllers\Pharmacy\ProductCatalogController::class, 'approvePrice'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('products.pricing.approve');

             Route::patch('products/pricing/{adjustment}/reject', [\App\Http\Controllers\Pharmacy\ProductCatalogController::class, 'rejectPrice'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('products.pricing.reject');

             Route::patch('products/pricing/{adjustment}/implement', [\App\Http\Controllers\Pharmacy\ProductCatalogController::class, 'implementPrice'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('products.pricing.implement');

             // ── Inventory & Static Demo Low-Stock Replenishment ──
             Route::get('inventory/items', [\App\Http\Controllers\Pharmacy\InventoryController::class, 'items'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('inventory.items');

             Route::post('inventory/items/store', [\App\Http\Controllers\Pharmacy\InventoryController::class, 'storeMedicine'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('inventory.items.store');

             Route::post('inventory/adjust', [\App\Http\Controllers\Pharmacy\InventoryController::class, 'adjustStock'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('inventory.adjust');

             Route::get('inventory/purchase-orders', [\App\Http\Controllers\Pharmacy\InventoryController::class, 'purchaseOrders'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('inventory.purchase-orders');

             Route::get('inventory/movements', [\App\Http\Controllers\Pharmacy\InventoryController::class, 'movements'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('inventory.movements');

             Route::get('inventory/counts', [\App\Http\Controllers\Pharmacy\InventoryCountController::class, 'index'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('inventory.counts');

             Route::post('inventory/counts', [\App\Http\Controllers\Pharmacy\InventoryCountController::class, 'store'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('inventory.counts.store');

             Route::get('inventory/counts/{count}', [\App\Http\Controllers\Pharmacy\InventoryCountController::class, 'show'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('inventory.counts.show');

             Route::post('inventory/counts/{count}/entries', [\App\Http\Controllers\Pharmacy\InventoryCountController::class, 'saveEntries'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('inventory.counts.entries');

             Route::post('inventory/counts/{count}/submit', [\App\Http\Controllers\Pharmacy\InventoryCountController::class, 'submit'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('inventory.counts.submit');

             Route::post('inventory/counts/{count}/review', [\App\Http\Controllers\Pharmacy\InventoryCountController::class, 'startReview'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('inventory.counts.review');

             Route::post('inventory/counts/{count}/approve', [\App\Http\Controllers\Pharmacy\InventoryCountController::class, 'approve'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('inventory.counts.approve');

             Route::get('inventory/adjustments', [\App\Http\Controllers\Pharmacy\StockAdjustmentController::class, 'index'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('inventory.adjustments');

             Route::post('inventory/adjustments', [\App\Http\Controllers\Pharmacy\StockAdjustmentController::class, 'store'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('inventory.adjustments.store');

             Route::post('inventory/adjustments/{adjustment}/approve', [\App\Http\Controllers\Pharmacy\StockAdjustmentController::class, 'approve'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('inventory.adjustments.approve');

             Route::post('inventory/adjustments/{adjustment}/reject', [\App\Http\Controllers\Pharmacy\StockAdjustmentController::class, 'reject'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('inventory.adjustments.reject');

             Route::get('inventory/replenishment', [\App\Http\Controllers\Pharmacy\ReplenishmentRequestController::class, 'index'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('inventory.replenishment.index');

             Route::post('inventory/replenishment', [\App\Http\Controllers\Pharmacy\ReplenishmentRequestController::class, 'store'])
                  ->middleware(['role:pharmacist', 'permission:pms.replenishment.demo'])
                  ->name('inventory.replenishment.store');

             Route::patch('inventory/replenishment/{replenishmentRequest}/status', [\App\Http\Controllers\Pharmacy\ReplenishmentRequestController::class, 'updateDemoStatus'])
                  ->middleware(['role:pharmacist', 'permission:pms.replenishment.demo'])
                  ->name('inventory.replenishment.status');

             // ── Separate Product Pricing & Price Adjustment History (Phase 4) ──
             Route::get('pricing', [\App\Http\Controllers\Pharmacy\ProductPricingController::class, 'index'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('pricing.index');

             Route::post('pricing/adjust/{product?}', [\App\Http\Controllers\Pharmacy\ProductPricingController::class, 'adjust'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('pricing.adjust');

             Route::post('pricing/{product}/adjust', [\App\Http\Controllers\Pharmacy\ProductPricingController::class, 'adjust'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('pricing.product.adjust');

             Route::get('pricing/history', [\App\Http\Controllers\Pharmacy\ProductPricingController::class, 'history'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('pricing.history');

             // ── Inpatient Billing Forwarding Records (Phase 5) ──
             Route::get('billing-forwarding', [\App\Http\Controllers\Pharmacy\BillingForwardingController::class, 'index'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('billing.index');

             Route::get('billing-forwarding/{forwarding}', [\App\Http\Controllers\Pharmacy\BillingForwardingController::class, 'show'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('billing.show');

             Route::post('billing-forwarding/{forwarding}/retry', [\App\Http\Controllers\Pharmacy\BillingForwardingController::class, 'retry'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('billing.retry');

             // ── Subsystem Order Requests & PDF Generation (Phase 6) ──
             Route::get('orders', [\App\Http\Controllers\Pharmacy\OrderRequestController::class, 'index'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('orders.index');

             Route::get('orders/create', [\App\Http\Controllers\Pharmacy\OrderRequestController::class, 'create'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('orders.create');

             Route::get('orders/receiver-catalog', [\App\Http\Controllers\Pharmacy\OrderRequestController::class, 'receiverCatalog'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('orders.receiver-catalog');

             Route::post('orders', [\App\Http\Controllers\Pharmacy\OrderRequestController::class, 'store'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('orders.store');

             Route::get('orders/{order}', [\App\Http\Controllers\Pharmacy\OrderRequestController::class, 'show'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('orders.show');

             Route::post('orders/{order}/submit', [\App\Http\Controllers\Pharmacy\OrderRequestController::class, 'submit'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('orders.submit');

             Route::post('orders/{order}/retry-transmission', [\App\Http\Controllers\Pharmacy\OrderRequestController::class, 'retryTransmission'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('orders.retry-transmission');

             Route::post('orders/{order}/recover-stale-transmission', [\App\Http\Controllers\Pharmacy\OrderRequestController::class, 'recoverStaleTransmission'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('orders.recover-stale');

             Route::post('orders/{order}/sync-status', [\App\Http\Controllers\Pharmacy\OrderRequestController::class, 'syncStatus'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('orders.sync-status');

             Route::match(['post', 'patch'], 'orders/{order}/status', [\App\Http\Controllers\Pharmacy\OrderRequestController::class, 'updateStatus'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('orders.status');

             Route::post('orders/{order}/cancel', [\App\Http\Controllers\Pharmacy\OrderRequestController::class, 'cancel'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('orders.cancel');

             Route::delete('orders/{order}', [\App\Http\Controllers\Pharmacy\OrderRequestController::class, 'destroy'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('orders.destroy');

             Route::post('orders/{order}/external-approval', [\App\Http\Controllers\Pharmacy\OrderRequestController::class, 'recordExternalApproval'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('orders.external-approval');

             Route::get('orders/{order}/pdf', [\App\Http\Controllers\Pharmacy\OrderRequestController::class, 'pdf'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('orders.pdf');

             // ── Supply Requests & Delivery Receiving (Restructured Supply Requests Section) ──
             Route::get('supply-requests/receiving', [\App\Http\Controllers\Pharmacy\SupplyReceivingController::class, 'index'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('supply-requests.receiving.index');

             Route::get('supply-requests/receiving/create', [\App\Http\Controllers\Pharmacy\SupplyReceivingController::class, 'create'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('supply-requests.receiving.create');

             Route::post('supply-requests/receiving', [\App\Http\Controllers\Pharmacy\SupplyReceivingController::class, 'store'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('supply-requests.receiving.store');

             Route::get('supply-requests/receiving/{receiving}', [\App\Http\Controllers\Pharmacy\SupplyReceivingController::class, 'show'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('supply-requests.receiving.show');

             Route::post('supply-requests/receiving/{receiving}/confirm', [\App\Http\Controllers\Pharmacy\SupplyReceivingController::class, 'confirm'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('supply-requests.receiving.confirm');

             Route::get('orders/{order}/print', [\App\Http\Controllers\Pharmacy\OrderRequestController::class, 'print'])
                  ->middleware('role:super_admin,admin,pharmacist')
                  ->name('orders.print');
         });


    // ═══════════════════════════════════════════════════════════════════
    // SORS — Surgery & Operating Room Scheduler
    // ═══════════════════════════════════════════════════════════════════
    Route::prefix('surgery')
         ->name('surgery.')
         ->group(function () {

             Route::get('/dashboard', [DashboardController::class, 'surgery'])
                  ->middleware('role:super_admin,admin,or-coordinator,or-staff')
                  ->name('dashboard');

             // Strictly READ-ONLY SORS Lifecycle & Audit Monitoring (Super Admin & Admin oversight)
             Route::get('/monitoring', [\App\Http\Controllers\Surgery\SorsMonitoringController::class, 'index'])
                  ->middleware('role:super_admin,admin')
                  ->name('monitoring');

             Route::get('/calendar', [SurgeryScheduleController::class, 'calendar'])
                  ->middleware('role:super_admin,admin,or-coordinator,or-staff')
                  ->name('calendar');

             Route::get('/calendar/events', [SurgeryScheduleController::class, 'calendarEvents'])
                  ->middleware('role:super_admin,admin,or-coordinator,or-staff')
                  ->name('calendar.events');

             // Clinical surgery request ordering & management (Doctor only)
             Route::resource('requests', SurgeryRequestController::class)
                  ->only(['create', 'store', 'edit', 'update', 'destroy'])
                  ->parameters(['requests' => 'surgeryRequest'])
                  ->middleware('role:doctor');

             // Surgery requests queue (Doctor sees own clinical requests via scopeVisibleTo; Staff – SORS/Admin monitor department queue)
             Route::get('requests', [SurgeryRequestController::class, 'index'])
                  ->middleware('role:super_admin,admin,doctor,or-coordinator,or-staff')
                  ->name('requests.index');

             // Individual clinical surgery request detail (originating Doctor read-only via policy + SORS/Admin)
             Route::get('requests/{surgeryRequest}', [SurgeryRequestController::class, 'show'])
                  ->middleware('role:super_admin,admin,doctor,or-coordinator,or-staff')
                  ->name('requests.show');

             // Clinical surgery request cancellation (owning Doctor only — SORS Staff never cancels clinical requests)
             Route::patch('requests/{surgeryRequest}/cancel', [SurgeryRequestController::class, 'cancel'])
                  ->middleware('role:doctor')
                  ->name('requests.cancel');

             // Doctor clinical concern / clarification regarding a postponed or replacement OR schedule
             Route::post('requests/{surgeryRequest}/schedule-concern', [SurgeryRequestController::class, 'raiseScheduleConcern'])
                  ->middleware('role:doctor')
                  ->name('requests.schedule-concern');

             // SORS Staff clinical request review & acceptance (Pending -> Accepted / Returned for Clarification / Rejected)
             Route::patch('requests/{surgeryRequest}/review', [SurgeryRequestController::class, 'review'])
                  ->middleware('role:or-coordinator')
                  ->name('requests.review');

             Route::get('schedules/{surgerySchedule}/print', [SurgeryScheduleController::class, 'print'])
                  ->middleware('role:super_admin,admin,or-coordinator,or-staff')
                  ->name('schedules.print');

             Route::resource('schedules', SurgeryScheduleController::class)
                  ->only(['create', 'store', 'edit', 'update', 'destroy'])
                  ->parameters(['schedules' => 'surgerySchedule'])
                  ->middleware('role:or-coordinator');

             Route::resource('schedules', SurgeryScheduleController::class)
                  ->only(['index', 'show'])
                  ->parameters(['schedules' => 'surgerySchedule'])
                  ->middleware('role:super_admin,admin,or-coordinator,or-staff');

             Route::patch('schedules/{surgerySchedule}/cancel', [SurgeryScheduleController::class, 'cancel'])
                  ->middleware('role:or-coordinator')
                  ->name('schedules.cancel');

             Route::post('schedules/{surgerySchedule}/postpone', [SurgeryScheduleController::class, 'postpone'])
                  ->middleware('role:or-coordinator')
                  ->name('schedules.postpone');

             Route::post('schedules/{surgerySchedule}/delay', [SurgeryScheduleController::class, 'reportDelay'])
                  ->middleware('role:or-coordinator,or-staff')
                  ->name('schedules.delay');

             // Administrative OR schedule approval (Admin only, separate from SORS operational readiness)
             Route::patch('schedules/{surgerySchedule}/approve', [SurgeryScheduleController::class, 'approve'])
                  ->middleware(['role:admin', 'permission:sors.schedules.approve'])
                  ->name('schedules.approve');

             // SORS operational readiness & pre-operative checklist updates (Staff – SORS)
             Route::patch('schedules/{surgerySchedule}/readiness', [SurgeryScheduleController::class, 'updateReadiness'])
                  ->middleware('role:or-coordinator,or-staff')
                  ->name('schedules.readiness');

             Route::patch('schedules/{surgerySchedule}/start', [SurgeryScheduleController::class, 'start'])
                  ->middleware('role:or-coordinator,or-staff')
                  ->name('schedules.start');

             Route::patch('schedules/{surgerySchedule}/complete', [SurgeryScheduleController::class, 'complete'])
                  ->middleware('role:or-coordinator,or-staff')
                  ->name('schedules.complete');
         });

    // ═══════════════════════════════════════════════════════════════════
    // DNMS — Diet & Nutrition Management System
    // ═══════════════════════════════════════════════════════════════════
    Route::prefix('diet')
         ->name('diet.')
         ->group(function () {

             Route::get('/dashboard', [DashboardController::class, 'diet'])
                  ->middleware('role:super_admin,admin,dietitian')
                  ->name('dashboard');

             // Strictly READ-ONLY DNMS Operational & Lifecycle Monitoring (Admin & Super Admin)
             Route::get('/monitoring', [\App\Http\Controllers\Diet\DnmsMonitoringController::class, 'index'])
                  ->middleware('role:super_admin,admin')
                  ->name('monitoring');

             // Clinical diet prescription / order creation & management (Doctor only)
             Route::get('requests/patient-context/{patient}', [DietRequestController::class, 'patientContext'])
                  ->middleware('role:doctor')
                  ->name('requests.patient-context');

             Route::resource('requests', DietRequestController::class)
                  ->parameters(['requests' => 'dietRequest'])
                  ->only(['create', 'store', 'edit', 'update', 'destroy'])
                  ->middleware('role:doctor');

             // Doctor clinical order cancellation with mandatory reason & operational review protection
             Route::patch('requests/{dietRequest}/cancel', [DietRequestController::class, 'cancel'])
                  ->middleware('role:doctor')
                  ->name('requests.cancel');

             // Doctor clinical order update / amendment (creates new linked order preserving history)
             Route::get('requests/{dietRequest}/amend', [DietRequestController::class, 'createAmendment'])
                  ->middleware('role:doctor')
                  ->name('requests.amend.create');

             Route::post('requests/{dietRequest}/amend', [DietRequestController::class, 'storeAmendment'])
                  ->middleware('role:doctor')
                  ->name('requests.amend.store');

             // Doctor clinical order discontinuation (including NPO discontinuation with mandatory reason)
             Route::patch('requests/{dietRequest}/discontinue', [DietRequestController::class, 'discontinue'])
                  ->middleware('role:doctor')
                  ->name('requests.discontinue');

             // Dietitian clinical diet order review (Accept / Return for Clarification / Reject)
             Route::patch('requests/{dietRequest}/review', [DietRequestController::class, 'review'])
                  ->middleware('role:dietitian')
                  ->name('requests.review');

             // Dietitian NPO restriction acknowledgement & automatic meal hold coordination
             Route::patch('requests/{dietRequest}/acknowledge-npo', [DietRequestController::class, 'acknowledgeNpo'])
                  ->middleware('role:dietitian')
                  ->name('requests.acknowledge-npo');

             // Dietitian versioned Nutrition Assessments (Initial / Follow-Up) linked to Diet Order
             Route::post('requests/{dietRequest}/assessments', [NutritionAssessmentController::class, 'storeForRequest'])
                  ->middleware('role:dietitian')
                  ->name('requests.assessments.store');

             // Diet orders queue (Doctor sees own clinical prescriptions via scopeVisibleTo; Dietitian/Admin monitor queue)
             Route::get('requests', [DietRequestController::class, 'index'])
                  ->middleware('role:super_admin,admin,doctor,dietitian')
                  ->name('requests.index');

             // Individual diet order detail (originating Doctor read-only via policy + Dietitian/Admin)
             Route::get('requests/{dietRequest}', [DietRequestController::class, 'show'])
                  ->middleware('role:super_admin,admin,doctor,dietitian')
                  ->name('requests.show');

             Route::get('plans/{dietPlan}/print', [DietPlanController::class, 'print'])
                  ->middleware('role:super_admin,admin,doctor,dietitian')
                  ->name('plans.print');

             // Dietitian operational diet plan authoring, activation, revision, completion & discontinuation
             Route::resource('plans', DietPlanController::class)
                  ->parameters(['plans' => 'dietPlan'])
                  ->only(['create', 'store', 'edit', 'update', 'destroy'])
                  ->middleware('role:dietitian');

             Route::patch('plans/{dietPlan}/activate', [DietPlanController::class, 'activate'])
                  ->middleware('role:dietitian')
                  ->name('plans.activate');

             Route::patch('plans/{dietPlan}/extend', [DietPlanController::class, 'extend'])
                  ->middleware('role:dietitian')
                  ->name('plans.extend');

             Route::patch('plans/{dietPlan}/discontinue', [DietPlanController::class, 'discontinue'])
                  ->middleware('role:dietitian')
                  ->name('plans.discontinue');

             Route::get('plans', [DietPlanController::class, 'index'])
                  ->middleware('role:super_admin,admin,dietitian')
                  ->name('plans.index');

             Route::get('plans/{dietPlan}', [DietPlanController::class, 'show'])
                  ->middleware('role:super_admin,admin,doctor,dietitian')
                  ->name('plans.show');

             Route::patch('plans/{dietPlan}/complete', [DietPlanController::class, 'complete'])
                  ->middleware('role:dietitian')
                  ->name('plans.complete');

             // Dietitian versioned Follow-Up Nutrition Assessments linked to Diet Plan
             Route::post('plans/{dietPlan}/assessments', [NutritionAssessmentController::class, 'storeForPlan'])
                  ->middleware('role:dietitian')
                  ->name('plans.assessments.store');

             // Dietitian integrated Dietary Coordination log under Diet Plans & Meals
             Route::post('plans/{dietPlan}/coordination', [NutritionAssessmentController::class, 'storeCoordination'])
                  ->middleware('role:dietitian')
                  ->name('plans.coordination.store');

             // Dietitian meal schedule definition under a plan
             Route::post('plans/{dietPlan}/meals', [DietPlanController::class, 'storeMeal'])
                  ->middleware('role:dietitian')
                  ->name('plans.meals.store');

             // Meal schedule status update under a diet plan (Dietitian only)
             Route::patch('plans/{dietPlan}/meals/{mealSchedule}/delivery', [DietPlanController::class, 'updateMealDelivery'])
                  ->middleware('role:dietitian')
                  ->name('plans.meals.delivery');

         });

    // ═══════════════════════════════════════════════════════════════════
    // REPORTS MODULE
    // ═══════════════════════════════════════════════════════════════════
    Route::prefix('reports')
         ->name('reports.')
         ->group(function () {

             Route::get('/', [\App\Http\Controllers\ReportController::class, 'index'])->name('index');

             // ── Laboratory Reports ──
             Route::prefix('laboratory')->name('laboratory.')->middleware('role:super_admin,admin,doctor,med-tech')->group(function () {
                 Route::get('/activity',  [\App\Http\Controllers\ReportController::class, 'labActivity'])->name('activity');
                 Route::get('/volume',    [\App\Http\Controllers\ReportController::class, 'labVolume'])->name('volume');
                 Route::get('/completed', [\App\Http\Controllers\ReportController::class, 'labCompleted'])->name('completed');
                 Route::get('/pending',   [\App\Http\Controllers\ReportController::class, 'labPending'])->name('pending');
             });

             // ── Radiology Reports ──
             Route::prefix('radiology')->name('radiology.')->middleware('role:super_admin,admin,doctor,radiology')->group(function () {
                 Route::get('/activity',  [\App\Http\Controllers\ReportController::class, 'radiologyActivity'])->name('activity');
                 Route::get('/volume',    [\App\Http\Controllers\ReportController::class, 'radiologyVolume'])->name('volume');
                 Route::get('/completed', [\App\Http\Controllers\ReportController::class, 'radiologyCompleted'])->name('completed');
                 Route::get('/pending',   [\App\Http\Controllers\ReportController::class, 'radiologyPending'])->name('pending');
             });

             // ── Pharmacy Reports ──
             Route::prefix('pharmacy')->name('pharmacy.')->middleware('role:super_admin,admin,doctor,pharmacist')->group(function () {
                 Route::get('/activity',   [\App\Http\Controllers\ReportController::class, 'pharmacyActivity'])->name('activity');
                 Route::get('/dispensing', [\App\Http\Controllers\ReportController::class, 'pharmacyDispensing'])->name('dispensing');
                 Route::get('/pending',    [\App\Http\Controllers\ReportController::class, 'pharmacyPending'])->name('pending');
             });

             // ── Surgery Reports ──
             Route::prefix('surgery')->name('surgery.')->middleware('role:super_admin,admin,or-coordinator')->group(function () {
                 Route::get('/activity',       [\App\Http\Controllers\ReportController::class, 'surgeryActivity'])->name('activity');
                 Route::get('/completed',      [\App\Http\Controllers\ReportController::class, 'surgeryCompleted'])->name('completed');
                 Route::get('/cancelled',      [\App\Http\Controllers\ReportController::class, 'surgeryCancelled'])->name('cancelled');
                 Route::get('/or-utilization', [\App\Http\Controllers\ReportController::class, 'surgeryOrUtilization'])->name('or-utilization');
             });

             // ── Diet & Nutrition Reports ──
             Route::prefix('diet')->name('diet.')->middleware('role:super_admin,admin,dietitian')->group(function () {
                 Route::get('/activity',  [\App\Http\Controllers\ReportController::class, 'dietActivity'])->name('activity');
                 Route::get('/active',    [\App\Http\Controllers\ReportController::class, 'dietActive'])->name('active');
                 Route::get('/completed', [\App\Http\Controllers\ReportController::class, 'dietCompleted'])->name('completed');
             });

             // ── Clinical Summary Reports ──
             Route::prefix('clinical')->name('clinical.')->middleware('role:super_admin,admin,doctor')->group(function () {
                 Route::get('/patient-activity',  [\App\Http\Controllers\ReportController::class, 'clinicalPatientActivity'])->name('patient-activity');
                 Route::get('/doctor-activity',   [\App\Http\Controllers\ReportController::class, 'clinicalDoctorActivity'])->name('doctor-activity');
                 Route::get('/services-summary',  [\App\Http\Controllers\ReportController::class, 'clinicalServicesSummary'])->name('services-summary');
             });
         });


    // ═══════════════════════════════════════════════════════════════════
    // SECURE PRINT, ENCRYPTED PDF & ENCRYPTED CSV EXPORTS (NON-PMS ONLY)
    // ═══════════════════════════════════════════════════════════════════
    Route::prefix('secure-export')
         ->name('secure-export.')
         ->group(function () {
             Route::post('/execute', [\App\Http\Controllers\SecureExportController::class, 'execute'])
                  ->name('execute');
             Route::get('/print/{token}', [\App\Http\Controllers\SecureExportController::class, 'printView'])
                  ->where('token', '[A-Za-z0-9]{40,80}')
                  ->name('print');
         });

    // ═══════════════════════════════════════════════════════════════════
    // PATIENT HEALTHCARE PORTAL (Personal Self-Service)
    // ═══════════════════════════════════════════════════════════════════
    Route::prefix('patient')
         ->name('patient.')
         ->middleware('role:patient')
         ->group(function () {
             Route::get('/dashboard', [\App\Http\Controllers\PatientPortal\PatientPortalController::class, 'dashboard'])->name('dashboard');
             Route::get('/profile', [\App\Http\Controllers\PatientPortal\PatientPortalController::class, 'profile'])->name('profile');
             Route::post('/profile', [\App\Http\Controllers\PatientPortal\PatientPortalController::class, 'updateProfile'])->name('profile.update');
             Route::get('/appointments', [\App\Http\Controllers\PatientPortal\PatientPortalController::class, 'appointments'])->name('appointments');
             Route::post('/appointments/book', [\App\Http\Controllers\PatientPortal\PatientPortalController::class, 'bookAppointment'])->name('appointments.book');
              Route::post('/appointments/{appointment}/cancel', [\App\Http\Controllers\PatientPortal\PatientPortalController::class, 'cancelAppointment'])->name('appointments.cancel');
              Route::get('/help', fn() => view('patient.help'))->name('help');
             Route::get('/results', [\App\Http\Controllers\PatientPortal\PatientPortalController::class, 'results'])->name('results');
             Route::get('/prescriptions', [\App\Http\Controllers\PatientPortal\PatientPortalController::class, 'prescriptions'])->name('prescriptions');
             Route::get('/treatments', [\App\Http\Controllers\PatientPortal\PatientPortalController::class, 'treatments'])->name('treatments');
             Route::get('/billing', [\App\Http\Controllers\PatientPortal\PatientPortalController::class, 'billing'])->name('billing');
         });

});

