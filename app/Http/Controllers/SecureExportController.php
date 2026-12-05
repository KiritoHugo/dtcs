<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Export\EncryptedPdfGenerator;
use App\Services\Export\ExportDocumentResolver;
use App\Services\Export\PrintPasswordService;
use App\Services\Export\SecureCsvExporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Centralized Secure Print, Encrypted PDF Export, and Encrypted CSV Archive Controller.
 *
 * Security invariants:
 * - Enforces server-side record authorization BEFORE generating any output.
 * - Requires per-user Print Password verification on EVERY operation (no reusable bypass tokens).
 * - Enforces mandatory first-use Print Password change when account uses the initial default.
 * - Strictly excludes PMS (Pharmacy Management System).
 * - Audits every success, failure, and unauthorized attempt without ever logging passwords.
 */
class SecureExportController extends Controller
{
    public const PRINT_GRANT_TTL_SECONDS = 60;

    public function __construct(
        protected PrintPasswordService $passwordService,
        protected ExportDocumentResolver $resolver,
        protected EncryptedPdfGenerator $pdfGenerator,
        protected SecureCsvExporter $csvExporter
    ) {}

    /**
     * Execute an authenticated, Print-Password-verified Print, PDF Export, or CSV Export.
     */
    public function execute(Request $request): Response|JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'resource_type'             => ['required', 'string', 'max:64'],
            'resource_id'               => ['nullable', 'integer', 'min:1'],
            'format'                    => ['required', 'string', 'in:print,pdf,csv'],
            'print_password'            => ['required', 'string'],
            'new_print_password'        => ['nullable', 'string', 'min:' . PrintPasswordService::MIN_LENGTH, 'confirmed'],
            'filters'                   => ['nullable', 'array'],
        ]);

        $resourceType = (string) $validated['resource_type'];
        $resourceId   = isset($validated['resource_id']) ? (int) $validated['resource_id'] : null;
        $format       = (string) $validated['format'];
        $filters      = is_array($validated['filters'] ?? null) ? $validated['filters'] : [];
        $ip           = $request->ip();

        $actionLabel = match ($format) {
            'pdf'   => 'PDF Export',
            'csv'   => 'CSV Export',
            default => 'Print',
        };

        // 1. Server-side authorization & document resolution FIRST (prevents unauthorized probing & blocks PMS)
        try {
            $doc = $this->resolver->resolve($user, $resourceType, $resourceId, $filters);
        } catch (HttpExceptionInterface $e) {
            if ($e->getStatusCode() === 403) {
                AuditLogger::log(
                    action: $actionLabel,
                    module: ActivityLog::MODULE_SECURITY,
                    description: "Unauthorized {$actionLabel} attempt blocked for resource [{$resourceType}]" . ($resourceId ? " #{$resourceId}" : '') . '.',
                    severity: ActivityLog::SEVERITY_WARNING,
                    result: ActivityLog::RESULT_BLOCKED,
                    userId: $user->id,
                    ipAddress: $ip,
                    extra: [
                        'actor_role'        => $user->role_name,
                        'activity_category' => 'Security',
                    ]
                );
            }
            throw $e;
        }

        // 2. Verify user's Print Password server-side (rate-limited, never falls back to login password)
        $submittedPassword = (string) $request->input('print_password', '');
        $activePassword    = $submittedPassword;

        $verify = $this->passwordService->verify(
            user: $user,
            candidate: $submittedPassword,
            ip: $ip,
            module: $doc['module'],
            actionLabel: $actionLabel,
            recordRef: $doc['record_type'] . ' ' . $doc['record_ref']
        );

        if (! $verify['ok']) {
            // If account requires initial/default Print Password change AND user provided a new password, complete change now
            if ($verify['requires_change'] && $request->filled('new_print_password')) {
                $newPassword = (string) $request->input('new_print_password');
                $change      = $this->passwordService->changeOwnPassword($user, $submittedPassword, $newPassword, $ip);

                if (! $change['ok']) {
                    return response()->json([
                        'message'                  => $change['message'],
                        'requires_password_change' => true,
                    ], $change['status']);
                }

                $activePassword = $newPassword;
            } else {
                return response()->json([
                    'message'                  => $verify['message'],
                    'requires_password_change' => $verify['requires_change'],
                ], $verify['status']);
            }
        }

        // 3. Execute requested output format
        if ($format === 'pdf') {
            $pdfBytes = $this->pdfGenerator->generate($doc, $activePassword);

            AuditLogger::log(
                action: 'PDF Export',
                module: $doc['module'],
                description: sprintf(
                    'Encrypted PDF exported for %s [%s] (%s) by %s.',
                    $doc['record_type'],
                    $doc['record_ref'],
                    $doc['title'],
                    $user->name
                ),
                severity: ActivityLog::SEVERITY_INFO,
                result: ActivityLog::RESULT_SUCCESS,
                userId: $user->id,
                loggable: $doc['loggable'],
                ipAddress: $ip,
                extra: [
                    'actor_role'        => $user->role_name,
                    'activity_category' => 'Clinical Operations',
                ]
            );

            return response($pdfBytes, 200, [
                'Content-Type'              => 'application/pdf',
                'Content-Disposition'       => 'attachment; filename="' . $doc['file_base'] . '.pdf"',
                'Cache-Control'             => 'no-store, no-cache, must-revalidate, private',
                'Pragma'                    => 'no-cache',
                'X-Content-Type-Options'    => 'nosniff',
            ]);
        }

        if ($format === 'csv') {
            $csvName  = $doc['file_base'] . '.csv';
            $zipBytes = $this->csvExporter->buildEncryptedZipBytes(
                $csvName,
                $doc['csv_headers'],
                $doc['csv_rows'],
                $activePassword
            );

            AuditLogger::log(
                action: 'CSV Export',
                module: $doc['module'],
                description: sprintf(
                    'Password-protected CSV ZIP archive exported for %s [%s] (%s) by %s.',
                    $doc['record_type'],
                    $doc['record_ref'],
                    $doc['title'],
                    $user->name
                ),
                severity: ActivityLog::SEVERITY_INFO,
                result: ActivityLog::RESULT_SUCCESS,
                userId: $user->id,
                loggable: $doc['loggable'],
                ipAddress: $ip,
                extra: [
                    'actor_role'        => $user->role_name,
                    'activity_category' => 'Clinical Operations',
                ]
            );

            return response($zipBytes, 200, [
                'Content-Type'           => 'application/zip',
                'Content-Disposition'    => 'attachment; filename="' . $doc['file_base'] . '-csv.zip"',
                'Cache-Control'          => 'no-store, no-cache, must-revalidate, private',
                'Pragma'                 => 'no-cache',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        // Format === 'print': issue strictly single-use, user-bound, operation-bound token (60s TTL)
        $token = Str::random(64);
        Cache::put("secure_print_grant:{$token}", [
            'user_id'       => $user->id,
            'resource_type' => $resourceType,
            'resource_id'   => $resourceId,
            'filters'       => $filters,
        ], self::PRINT_GRANT_TTL_SECONDS);

        return response()->json([
            'ok'        => true,
            'print_url' => route('secure-export.print', ['token' => $token]),
        ]);
    }

    /**
     * Render a clean print-friendly DTCS document using a strictly single-use, user-bound grant token.
     * Direct URL access without valid Print Password verification is always rejected with 403.
     */
    public function printView(Request $request, string $token): Response|View
    {
        /** @var User $user */
        $user = Auth::user();

        // Atomically consume grant token so it can NEVER be reused or replayed
        $grant = Cache::pull("secure_print_grant:{$token}");

        if (! is_array($grant) || (int) ($grant['user_id'] ?? 0) !== (int) $user->id) {
            AuditLogger::log(
                action: 'Print',
                module: ActivityLog::MODULE_SECURITY,
                description: 'Blocked direct or expired/reused print URL access without valid Print Password authorization.',
                severity: ActivityLog::SEVERITY_WARNING,
                result: ActivityLog::RESULT_BLOCKED,
                userId: $user->id,
                ipAddress: $request->ip(),
                extra: [
                    'actor_role'        => $user->role_name,
                    'activity_category' => 'Security',
                ]
            );
            abort(403, 'Print authorization is missing, expired, or has already been used. Please verify your Print Password again.');
        }

        // Re-verify authorization server-side before rendering
        $doc = $this->resolver->resolve(
            $user,
            (string) $grant['resource_type'],
            $grant['resource_id'] !== null ? (int) $grant['resource_id'] : null,
            is_array($grant['filters'] ?? null) ? $grant['filters'] : []
        );

        AuditLogger::log(
            action: 'Print',
            module: $doc['module'],
            description: sprintf(
                'Printed %s [%s] (%s) by %s.',
                $doc['record_type'],
                $doc['record_ref'],
                $doc['title'],
                $user->name
            ),
            severity: ActivityLog::SEVERITY_INFO,
            result: ActivityLog::RESULT_SUCCESS,
            userId: $user->id,
            loggable: $doc['loggable'],
            ipAddress: $request->ip(),
            extra: [
                'actor_role'        => $user->role_name,
                'activity_category' => 'Clinical Operations',
            ]
        );

        return response()
            ->view('exports.print', compact('doc'))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private')
            ->header('Pragma', 'no-cache');
    }
}
