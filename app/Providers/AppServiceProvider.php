<?php

namespace App\Providers;

use App\Models\DietPlan;
use App\Models\DietRequest;
use App\Models\MealSchedule;
use App\Models\Patient;
use App\Models\SurgeryRequest;
use App\Models\SurgerySchedule;
use App\Policies\DietPlanPolicy;
use App\Policies\DietRequestPolicy;
use App\Policies\MealSchedulePolicy;
use App\Policies\PatientPolicy;
use App\Policies\SurgeryRequestPolicy;
use App\Policies\SurgerySchedulePolicy;
use App\Services\Settings\SettingsService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(
            \App\Services\Backup\BackupRunnerInterface::class,
            \App\Services\Backup\MysqldumpBackupRunner::class
        );

        $this->app->singleton(
            \App\Services\Backup\BackupRestoreRunnerInterface::class,
            \App\Services\Backup\MysqlRestoreRunner::class
        );

        $this->app->singleton(SettingsService::class);

        $this->app->bind(
            \App\Services\Pharmacy\Contracts\MedicationStockProviderInterface::class,
            function ($app) {
                return $app->make(\App\Services\Pharmacy\DatabaseMedicationStockProvider::class);
            }
        );

        $this->app->bind(
            \App\Services\Pharmacy\MockMedicationStockProvider::class,
            \App\Services\Pharmacy\DatabaseMedicationStockProvider::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Patient::class, PatientPolicy::class);
        Gate::policy(SurgeryRequest::class, SurgeryRequestPolicy::class);
        Gate::policy(SurgerySchedule::class, SurgerySchedulePolicy::class);
        Gate::policy(DietRequest::class, DietRequestPolicy::class);
        Gate::policy(DietPlan::class, DietPlanPolicy::class);
        Gate::policy(MealSchedule::class, MealSchedulePolicy::class);
        Paginator::useBootstrapFive();

        // Apply database-backed System & Security settings safely at runtime
        try {
            /** @var SettingsService $settings */
            $settings = app(SettingsService::class);

            $tz = (string) $settings->get('system.timezone', 'Asia/Manila');
            if ($tz !== '' && in_array($tz, timezone_identifiers_list(), true)) {
                config(['app.timezone' => $tz]);
                @date_default_timezone_set($tz);
            }

            $pwResetExpire = (int) $settings->get('system.password_reset_expire_minutes', 5);
            if ($pwResetExpire >= 1 && $pwResetExpire <= 60) {
                config(['auth.passwords.users.expire' => $pwResetExpire]);
            }

            $pwResetThrottle = (int) $settings->get('security.password_reset_throttle_sec', 60);
            if ($pwResetThrottle >= 30 && $pwResetThrottle <= 300) {
                config(['auth.passwords.users.throttle' => $pwResetThrottle]);
            }
        } catch (\Throwable $e) {
            // Fail open during early artisan boot / migrations
        }

        // Share sanitized branding & session-lock settings with layouts/auth views
        View::composer(['layouts.app', 'layouts.guest', 'auth.login', 'partials._session_lock_modal'], function ($view) {
            try {
                /** @var SettingsService $settings */
                $settings = app(SettingsService::class);
                $view->with('dtcsSystemSettings', [
                    'title'                => (string) $settings->get('system.title', 'Diagnostics, Treatment & Clinical Services'),
                    'abbreviation'         => (string) $settings->get('system.abbreviation', 'DTCS'),
                    'description'          => (string) $settings->get('system.description', 'Hospital Information Management System'),
                    'logo_path'            => $settings->get('system.logo_path') ?: $settings->get('hospital.logo_path'),
                    'login_heading'        => (string) $settings->get('system.login_heading', 'Staff Sign In'),
                    'login_subtitle'       => (string) $settings->get('system.login_subtitle', 'Use your hospital email to continue.'),
                    'session_lock_enabled' => (bool) $settings->get('system.session_lock_enabled', true),
                    'session_lock_minutes' => (int) $settings->get('system.session_lock_minutes', 3),
                    'date_format'          => (string) $settings->get('system.date_format', 'M d, Y'),
                    'time_format'          => (string) $settings->get('system.time_format', '12h'),
                ]);
            } catch (\Throwable $e) {
                $view->with('dtcsSystemSettings', [
                    'title'                => 'Diagnostics, Treatment & Clinical Services',
                    'abbreviation'         => 'DTCS',
                    'description'          => 'Hospital Information Management System',
                    'logo_path'            => null,
                    'login_heading'        => 'Staff Sign In',
                    'login_subtitle'       => 'Use your hospital email to continue.',
                    'session_lock_enabled' => true,
                    'session_lock_minutes' => 3,
                    'date_format'          => 'M d, Y',
                    'time_format'          => '12h',
                ]);
            }
        });

        // Enforce password policy dynamically from settings
        \Illuminate\Validation\Rules\Password::defaults(function () {
            /** @var SettingsService $settings */
            $settings = app(SettingsService::class);
            $minLength = (int) $settings->get('security.password_min_length', 8);
            $rule = \Illuminate\Validation\Rules\Password::min(max(8, $minLength));

            if ($settings->get('security.password_require_mixed_case', false)) {
                $rule->mixedCase();
            }
            if ($settings->get('security.password_require_numbers', false)) {
                $rule->numbers();
            }
            if ($settings->get('security.password_require_symbols', false)) {
                $rule->symbols();
            }

            return $rule;
        });
    }
}
