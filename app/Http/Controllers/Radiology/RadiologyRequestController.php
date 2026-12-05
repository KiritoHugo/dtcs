<?php

namespace App\Http\Controllers\Radiology;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRadiologyRequestRequest;
use App\Models\ActivityLog;
use App\Models\CatalogService;
use App\Models\RadiologyImage;
use App\Models\RadiologyRequest;
use App\Models\Patient;
use App\Models\User;
use App\Services\Billing\DiagnosticBillingBoundaryService;
use App\Services\Pricing\DiagnosticPricingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * RadiologyRequestController — manages radiology imaging requests & technologist procedure workflow.
 */
class RadiologyRequestController extends Controller
{
    public function __construct(
        protected DiagnosticPricingService $pricingService,
        protected DiagnosticBillingBoundaryService $billingBoundary
    ) {}
    public function index(Request $request): View
    {
        $this->authorize('viewAny', RadiologyRequest::class);

        $query = RadiologyRequest::with('patient', 'doctor', 'report', 'images');

        /** @var User|null $user */
        $user = Auth::user();
        if ($user && $user->hasRole('doctor')) {
            $query->where('doctor_id', $user->id);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('request_no', 'like', "%{$search}%")
                  ->orWhere('modality', 'like', "%{$search}%")
                  ->orWhereHas('patient', fn($p) => $p->where('first_name', 'like', "%{$search}%")
                                                       ->orWhere('last_name', 'like', "%{$search}%"));
            });
        }

        $isTrackingView = $request->input('view') === 'tracking';

        if ($s = $request->input('status')) {
            $query->where('status', $s);
        } elseif ($isTrackingView) {
            // Examination Worklist: active accepted/scheduled/in-progress studies AND completed studies awaiting findings/finalization
            $query->where(function ($q) {
                $q->whereIn('status', ['Scheduled', 'In Progress'])
                  ->orWhere(function ($completed) {
                      $completed->where('status', 'Completed')
                          ->where(function ($rep) {
                              $rep->whereDoesntHave('report')
                                  ->orWhereHas('report', fn ($r) => $r->where('status', 'Draft'));
                          });
                  });
            });
        }
        if ($m = $request->input('modality')) { $query->where('modality', $m); }

        $radiologyRequests = $query->latest()->paginate(15)->withQueryString();
        $modalities = ['X-Ray', 'CT Scan', 'MRI', 'Ultrasound', 'Mammography', 'Fluoroscopy'];
        $statuses   = ['Pending', 'Scheduled', 'In Progress', 'Completed', 'Cancelled'];

        $worklistStats = null;
        if ($isTrackingView) {
            $baseWorklist = RadiologyRequest::query();
            if ($user && $user->hasRole('doctor')) {
                $baseWorklist->where('doctor_id', $user->id);
            }

            $worklistStats = [
                'scheduled'        => (clone $baseWorklist)->where('status', 'Scheduled')->count(),
                'in_progress'      => (clone $baseWorklist)->where('status', 'In Progress')->count(),
                'awaiting_findings'=> (clone $baseWorklist)->where('status', 'Completed')->whereDoesntHave('report')->count(),
                'draft_review'     => (clone $baseWorklist)->where('status', 'Completed')->whereHas('report', fn ($r) => $r->where('status', 'Draft'))->count(),
            ];
        }

        return view('radiology.requests.index', compact('radiologyRequests', 'modalities', 'statuses', 'isTrackingView', 'worklistStats'));
    }

    public function create(): View
    {
        $this->authorize('create', RadiologyRequest::class);

        $patients   = Patient::orderBy('last_name')->get(['id', 'patient_no', 'first_name', 'last_name', 'patient_type']);
        $modalities = ['X-Ray', 'CT Scan', 'MRI', 'Ultrasound', 'Mammography', 'Fluoroscopy'];
        $procedures = CatalogService::activeRis()->orderBy('modality')->orderBy('name')->get();

        return view('radiology.requests.create', compact('patients', 'modalities', 'procedures'));
    }

    public function store(StoreRadiologyRequestRequest $request): RedirectResponse
    {
        $this->authorize('create', RadiologyRequest::class);

        $validated = $request->validated();

        DB::transaction(function () use ($validated, $request): void {
            $selectedProcedure = ! empty($validated['catalog_service_id'])
                ? CatalogService::activeRis()->find($validated['catalog_service_id'])
                : null;

            $created = RadiologyRequest::create(array_merge($validated, [
                'request_no'   => RadiologyRequest::generateNextRequestNo(),
                'doctor_id'    => Auth::id(),
                'status'       => 'Pending',
                'requested_at' => now(),
            ]));

            $this->pricingService->snapshotRadiologyRequestItem($created, $selectedProcedure);
            $this->billingBoundary->registerRadiologyRequestCharge($created, Auth::id());

            ActivityLog::create([
                'user_id'       => Auth::id(),
                'action'        => 'Radiology Request Created',
                'module'        => 'Radiology',
                'description'   => "Radiology request [{$created->request_no}] was created.",
                'loggable_type' => RadiologyRequest::class,
                'loggable_id'   => $created->id,
                'ip_address'    => $request->ip(),
                'logged_at'     => now(),
            ]);
        }, 3);

        return redirect()->route('radiology.requests.index')
                         ->with('success', 'Radiology request created successfully.');
    }

    public function show(RadiologyRequest $radiologyRequest): View
    {
        $this->authorize('view', $radiologyRequest);

        $radiologyRequest->load(
            'patient',
            'doctor',
            'catalogService',
            'items',
            'billingForwarding',
            'scheduledBy',
            'startedBy',
            'completedBy',
            'images.uploadedBy',
            'report.radiologist'
        );

        $requestHistory = ActivityLog::with('user')
            ->where('loggable_type', RadiologyRequest::class)
            ->where('loggable_id', $radiologyRequest->id)
            ->orderByDesc('logged_at')
            ->take(20)
            ->get();

        return view('radiology.requests.show', compact('radiologyRequest', 'requestHistory'));
    }

    public function edit(RadiologyRequest $radiologyRequest): View
    {
        $this->authorize('update', $radiologyRequest);

        $patients   = Patient::orderBy('last_name')->get(['id', 'patient_no', 'first_name', 'last_name', 'patient_type']);
        $modalities = ['X-Ray', 'CT Scan', 'MRI', 'Ultrasound', 'Mammography', 'Fluoroscopy'];
        $procedures = CatalogService::activeRis()->orderBy('modality')->orderBy('name')->get();

        return view('radiology.requests.edit', compact('radiologyRequest', 'patients', 'modalities', 'procedures'));
    }

    public function update(StoreRadiologyRequestRequest $request, RadiologyRequest $radiologyRequest): RedirectResponse
    {
        $this->authorize('update', $radiologyRequest);

        $validated = $request->validated();

        DB::transaction(function () use ($validated, $radiologyRequest): void {
            $selectedProcedure = ! empty($validated['catalog_service_id'])
                ? CatalogService::activeRis()->find($validated['catalog_service_id'])
                : null;

            $radiologyRequest->update($validated);
            $radiologyRequest->items()->delete();
            $this->pricingService->snapshotRadiologyRequestItem($radiologyRequest->fresh(), $selectedProcedure);
            $this->billingBoundary->registerRadiologyRequestCharge($radiologyRequest->fresh(), Auth::id());
        });

        ActivityLog::create([
            'user_id'       => Auth::id(),
            'action'        => 'Radiology Request Updated',
            'module'        => 'Radiology',
            'description'   => "Radiology request [{$radiologyRequest->request_no}] was updated.",
            'loggable_type' => RadiologyRequest::class,
            'loggable_id'   => $radiologyRequest->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);

        return redirect()->route('radiology.requests.show', $radiologyRequest)
                         ->with('success', 'Radiology request updated.');
    }

    public function destroy(RadiologyRequest $radiologyRequest): RedirectResponse
    {
        $this->authorize('delete', $radiologyRequest);

        $radiologyRequest->update(['status' => 'Cancelled']);

        ActivityLog::create([
            'user_id'       => Auth::id(),
            'action'        => 'Radiology Request Cancelled',
            'module'        => 'Radiology',
            'description'   => "Radiology request [{$radiologyRequest->request_no}] was cancelled.",
            'loggable_type' => RadiologyRequest::class,
            'loggable_id'   => $radiologyRequest->id,
            'ip_address'    => request()->ip(),
            'logged_at'     => now(),
        ]);

        return redirect()->route('radiology.requests.index')
                         ->with('success', 'Radiology request cancelled.');
    }

    public function schedule(Request $request, RadiologyRequest $radiologyRequest): RedirectResponse
    {
        $this->authorize('schedule', $radiologyRequest);

        $validated = $request->validate([
            'scheduled_at' => ['nullable', 'date'],
        ]);

        $scheduledAt = ! empty($validated['scheduled_at']) ? $validated['scheduled_at'] : now();

        $radiologyRequest->update([
            'status'       => 'Scheduled',
            'scheduled_at' => $scheduledAt,
            'scheduled_by' => Auth::id(),
        ]);

        ActivityLog::create([
            'user_id'       => Auth::id(),
            'action'        => 'Radiology Examination Scheduled',
            'module'        => 'Radiology',
            'description'   => "Radiology examination [{$radiologyRequest->request_no}] scheduled for " . $radiologyRequest->fresh()->scheduled_at?->format('Y-m-d H:i') . '.',
            'loggable_type' => RadiologyRequest::class,
            'loggable_id'   => $radiologyRequest->id,
            'ip_address'    => $request->ip(),
            'logged_at'     => now(),
        ]);

        return back()->with('success', 'Examination scheduled successfully.');
    }

    public function start(Request $request, RadiologyRequest $radiologyRequest): RedirectResponse
    {
        $this->authorize('start', $radiologyRequest);

        $radiologyRequest->update([
            'status'     => 'In Progress',
            'started_at' => now(),
            'started_by' => Auth::id(),
        ]);

        ActivityLog::create([
            'user_id'       => Auth::id(),
            'action'        => 'Radiology Examination Started',
            'module'        => 'Radiology',
            'description'   => "Imaging examination [{$radiologyRequest->request_no}] ({$radiologyRequest->modality}: {$radiologyRequest->body_part}) started.",
            'loggable_type' => RadiologyRequest::class,
            'loggable_id'   => $radiologyRequest->id,
            'ip_address'    => $request->ip(),
            'logged_at'     => now(),
        ]);

        return back()->with('success', 'Imaging procedure started.');
    }

    public function uploadImage(Request $request, RadiologyRequest $radiologyRequest): RedirectResponse
    {
        $this->authorize('uploadImage', $radiologyRequest);

        $maxKb    = (int) config('radiology.max_upload_size_kb', 20480);
        $maxFiles = (int) config('radiology.max_files_per_upload', 10);

        // Retrieve raw uploaded file arrays directly from request (before isValidFile checks)
        $rawImages    = $request->file('images') ? (array) $request->file('images') : [];
        $rawImage     = $request->file('image') ? [$request->file('image')] : [];
        $rawDocuments = $request->file('documents') ? (array) $request->file('documents') : [];

        // Filter out empty file slots (UPLOAD_ERR_NO_FILE) to check if the user selected ANY file
        $userSelectedImages = array_values(array_filter(array_merge($rawImages, $rawImage), function ($f) {
            return $f instanceof \Illuminate\Http\UploadedFile && $f->getError() !== UPLOAD_ERR_NO_FILE;
        }));

        $userSelectedDocuments = array_values(array_filter($rawDocuments, function ($f) {
            return $f instanceof \Illuminate\Http\UploadedFile && $f->getError() !== UPLOAD_ERR_NO_FILE;
        }));

        $userSelectedAnyFiles = !empty($userSelectedImages) || !empty($userSelectedDocuments);
        $hasExistingImages    = $radiologyRequest->images()->count() > 0;
        $shouldComplete       = $request->input('action') === 'upload_complete' || $request->boolean('complete_procedure');

        // Only show fallback error if the user TRULY selected no files AND there are no pre-existing scans
        if (!$userSelectedAnyFiles && !$hasExistingImages) {
            return back()->withErrors(['images' => 'Please select at least one valid imaging scan or document file to upload.']);
        }

        if ($userSelectedAnyFiles) {
            $request->validate([
                'notes'  => 'nullable|string|max:1000',
                'action' => 'nullable|string|in:upload_only,upload_complete',
            ]);

            $totalSelectedCount = count($userSelectedImages) + count($userSelectedDocuments);
            if ($totalSelectedCount > $maxFiles) {
                return back()->withErrors([
                    'images' => "You may upload at most {$maxFiles} file(s) per batch ({$totalSelectedCount} selected).",
                ]);
            }

            // Validate imaging files (DICOM, JPEG, PNG, WEBP, GIF) — extension + MIME + server-side content signature
            $allowedImagingExts = array_map('strtolower', (array) config('radiology.imaging_extensions', ['dcm', 'dicom', 'jpg', 'jpeg', 'png', 'webp', 'gif']));
            foreach ($userSelectedImages as $index => $file) {
                if (!$file instanceof UploadedFile) {
                    return back()->withErrors(["images.{$index}" => 'The selected file is invalid.']);
                }

                $err = $file->getError();
                if ($err !== UPLOAD_ERR_OK) {
                    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
                        return back()->withErrors(["images.{$index}" => "The selected file could not be uploaded because it exceeds the server's configured upload limit (PHP upload error code {$err})."]);
                    }
                    if ($err === UPLOAD_ERR_PARTIAL) {
                        return back()->withErrors(["images.{$index}" => "The file upload was interrupted during transfer (PHP upload error code {$err}). Please try uploading again."]);
                    }
                    if ($err === UPLOAD_ERR_NO_TMP_DIR || $err === UPLOAD_ERR_CANT_WRITE) {
                        return back()->withErrors(["images.{$index}" => "Server storage error: unable to write temporary upload file (PHP upload error code {$err}). Please contact system administrator."]);
                    }
                    return back()->withErrors(["images.{$index}" => "The selected file failed to upload (PHP upload error code {$err})."]);
                }

                if ($file->getSize() > ($maxKb * 1024)) {
                    return back()->withErrors(["images.{$index}" => "The selected file could not be uploaded because it exceeds the server's configured upload limit."]);
                }

                $ext = strtolower($file->getClientOriginalExtension());
                if (!in_array($ext, $allowedImagingExts, true)) {
                    return back()->withErrors(["images.{$index}" => 'The selected file type is not supported.']);
                }

                if ($contentError = $this->validateUploadedFileContent($file, $ext, false)) {
                    return back()->withErrors(["images.{$index}" => $contentError]);
                }
            }

            // Validate supporting documents (PDF) — extension + MIME + server-side %PDF- header
            $allowedDocExts = array_map('strtolower', (array) config('radiology.document_extensions', ['pdf']));
            foreach ($userSelectedDocuments as $index => $file) {
                if (!$file instanceof UploadedFile) {
                    return back()->withErrors(["documents.{$index}" => 'The selected document is invalid.']);
                }

                $err = $file->getError();
                if ($err !== UPLOAD_ERR_OK) {
                    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
                        return back()->withErrors(["documents.{$index}" => "The selected document could not be uploaded because it exceeds the server's configured upload limit (PHP upload error code {$err})."]);
                    }
                    if ($err === UPLOAD_ERR_PARTIAL) {
                        return back()->withErrors(["documents.{$index}" => "The file upload was interrupted during transfer (PHP upload error code {$err}). Please try uploading again."]);
                    }
                    if ($err === UPLOAD_ERR_NO_TMP_DIR || $err === UPLOAD_ERR_CANT_WRITE) {
                        return back()->withErrors(["documents.{$index}" => "Server storage error: unable to write temporary upload file (PHP upload error code {$err}). Please contact system administrator."]);
                    }
                    return back()->withErrors(["documents.{$index}" => "The selected document failed to upload (PHP upload error code {$err})."]);
                }

                if ($file->getSize() > ($maxKb * 1024)) {
                    return back()->withErrors(["documents.{$index}" => "The selected document could not be uploaded because it exceeds the server's configured upload limit."]);
                }

                $ext = strtolower($file->getClientOriginalExtension());
                if (!in_array($ext, $allowedDocExts, true)) {
                    return back()->withErrors(["documents.{$index}" => 'Supporting documents must be in PDF format.']);
                }

                if ($contentError = $this->validateUploadedFileContent($file, $ext, true)) {
                    return back()->withErrors(["documents.{$index}" => $contentError]);
                }
            }
        }

        $allUploadedFiles = array_merge($userSelectedImages, $userSelectedDocuments);
        $privateDiskName  = $this->privateStorageDiskName();
        $storedDiskPaths  = [];
        $count            = 0;
        $uploadedNames    = [];

        try {
            DB::transaction(function () use (
                $allUploadedFiles,
                $privateDiskName,
                $radiologyRequest,
                $request,
                $shouldComplete,
                &$storedDiskPaths,
                &$count,
                &$uploadedNames
            ) {
                foreach ($allUploadedFiles as $file) {
                    if (!$file->isValid()) {
                        continue;
                    }

                    $ext = strtolower($file->getClientOriginalExtension());
                    if ($ext === 'dicom') {
                        $ext = 'dcm';
                    }

                    $safeStorageName = Str::uuid()->toString() . '.' . $ext;
                    $safeDisplayName = preg_replace('/[^\w.\-\s()]/u', '_', basename($file->getClientOriginalName()));
                    $safeDisplayName = trim((string) $safeDisplayName) !== '' ? $safeDisplayName : $safeStorageName;

                    $path = $file->storeAs("radiology/{$radiologyRequest->id}", $safeStorageName, $privateDiskName);
                    if ($path === false) {
                        throw new \RuntimeException("Failed to persist uploaded radiology file [{$safeDisplayName}] to private storage.");
                    }
                    $storedDiskPaths[] = $path;

                    RadiologyImage::create([
                        'radiology_request_id' => $radiologyRequest->id,
                        'file_path'            => $path,
                        'file_name'            => $safeDisplayName,
                        'file_type'            => $ext,
                        'file_size'            => $file->getSize(),
                        'uploaded_by'          => Auth::id(),
                        'uploaded_at'          => now(),
                        'notes'                => $request->input('notes'),
                    ]);
                    $uploadedNames[] = $safeDisplayName;
                    $count++;
                }

                if ($count > 0) {
                    ActivityLog::create([
                        'user_id'       => Auth::id(),
                        'action'        => 'Radiology Imaging Files Uploaded',
                        'module'        => 'Radiology',
                        'description'   => "Uploaded {$count} imaging/supporting file(s) to [{$radiologyRequest->request_no}]: " . implode(', ', array_slice($uploadedNames, 0, 5)) . '.',
                        'loggable_type' => RadiologyRequest::class,
                        'loggable_id'   => $radiologyRequest->id,
                        'ip_address'    => $request->ip(),
                        'logged_at'     => now(),
                    ]);
                }

                if ($shouldComplete) {
                    $radiologyRequest->update([
                        'status'       => 'Completed',
                        'completed_at' => now(),
                        'completed_by' => Auth::id(),
                    ]);

                    ActivityLog::create([
                        'user_id'       => Auth::id(),
                        'action'        => 'Radiology Examination Completed',
                        'module'        => 'Radiology',
                        'description'   => "Imaging examination [{$radiologyRequest->request_no}] marked completed after study file upload.",
                        'loggable_type' => RadiologyRequest::class,
                        'loggable_id'   => $radiologyRequest->id,
                        'ip_address'    => $request->ip(),
                        'logged_at'     => now(),
                    ]);
                } elseif (in_array($radiologyRequest->status, ['Scheduled', 'Pending'], true)) {
                    $radiologyRequest->update([
                        'status'     => 'In Progress',
                        'started_at' => $radiologyRequest->started_at ?: now(),
                        'started_by' => $radiologyRequest->started_by ?: Auth::id(),
                    ]);
                }
            });
        } catch (\Throwable $e) {
            foreach ($storedDiskPaths as $orphanPath) {
                try {
                    Storage::disk($privateDiskName)->delete($orphanPath);
                } catch (\Throwable $cleanupErr) {
                    // Best-effort orphan file cleanup
                }
            }

            throw $e;
        }

        if ($shouldComplete) {
            $message = $count > 0
                ? "{$count} study file(s) uploaded and examination completed! Ready for diagnostic report encoding."
                : "Examination marked as COMPLETED! Ready for diagnostic report encoding.";
        } else {
            $message = "{$count} study file(s) uploaded successfully. Examination remains in progress until explicitly completed.";
        }

        return back()->with('success', $message);
    }

    public function imagesIndex(Request $request): View
    {
        $this->authorize('viewAny', RadiologyRequest::class);

        /** @var User|null $user */
        $user = Auth::user();
        $query = RadiologyImage::with(['radiologyRequest.patient', 'radiologyRequest.doctor', 'uploadedBy']);

        if ($user && $user->hasRole('doctor') && ! $user->hasAnyRole(['admin', 'super_admin', 'radiology'])) {
            $query->whereHas('radiologyRequest', fn ($q) => $q->where('doctor_id', $user->id));
        }

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('file_name', 'like', "%{$search}%")
                  ->orWhereHas('radiologyRequest', function ($rq) use ($search) {
                      $rq->where('request_no', 'like', "%{$search}%")
                         ->orWhere('modality', 'like', "%{$search}%")
                         ->orWhereHas('patient', fn ($p) => $p->where('first_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%"));
                  });
            });
        }

        if ($modality = $request->input('modality')) {
            $query->whereHas('radiologyRequest', fn ($rq) => $rq->where('modality', $modality));
        }

        if ($type = $request->input('file_type')) {
            $query->where('file_type', strtolower($type));
        }

        $images     = $query->latest('uploaded_at')->paginate(18)->withQueryString();
        $modalities = ['X-Ray', 'CT Scan', 'MRI', 'Ultrasound', 'Mammography', 'Fluoroscopy'];
        $fileTypes  = ['dcm', 'jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf'];

        return view('radiology.images.index', compact('images', 'modalities', 'fileTypes'));
    }

    public function viewImage(RadiologyImage $image)
    {
        $this->authorize('view', $image->radiologyRequest);

        [$filePath, $disk, $relativePath] = $this->resolveAuthorizedImageLocation($image);

        $mimeType = match (strtolower($image->file_type)) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png'        => 'image/png',
            'webp'       => 'image/webp',
            'gif'        => 'image/gif',
            'pdf'        => 'application/pdf',
            'dcm', 'dicom' => 'application/dicom',
            default      => $disk->mimeType($relativePath) ?: 'application/octet-stream',
        };

        $safeName = str_replace(['"', "\r", "\n"], '', basename($image->file_name));

        return response()->file($filePath, [
            'Content-Type'           => $mimeType,
            'Content-Disposition'    => 'inline; filename="' . $safeName . '"',
            'Cache-Control'          => 'private, no-store, no-cache, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function downloadImage(RadiologyImage $image)
    {
        $this->authorize('view', $image->radiologyRequest);

        [$filePath] = $this->resolveAuthorizedImageLocation($image);
        $safeName   = str_replace(['"', "\r", "\n"], '', basename($image->file_name));

        return response()->download($filePath, $safeName, [
            'Cache-Control'          => 'private, no-store, no-cache, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Resolve the configured private storage disk (never 'public').
     */
    protected function privateStorageDiskName(): string
    {
        $disk = (string) config('radiology.storage_disk', 'local');

        return $disk === 'public' ? 'local' : $disk;
    }

    /**
     * Resolve an authorized RadiologyImage file on the private disk first,
     * falling back strictly to the legacy 'public' disk for pre-migration records.
     *
     * @return array{0: string, 1: \Illuminate\Filesystem\FilesystemAdapter, 2: string}
     */
    protected function resolveAuthorizedImageLocation(RadiologyImage $image): array
    {
        $relativePath = ltrim((string) $image->file_path, '/');
        if (str_starts_with($relativePath, 'storage/')) {
            $relativePath = substr($relativePath, strlen('storage/'));
        }

        if ($relativePath === '' || str_contains($relativePath, '..')) {
            abort(404, 'Imaging file path is invalid.');
        }

        /** @var \Illuminate\Filesystem\FilesystemAdapter $privateDisk */
        $privateDisk = Storage::disk($this->privateStorageDiskName());
        if ($privateDisk->exists($relativePath)) {
            return [$privateDisk->path($relativePath), $privateDisk, $relativePath];
        }

        $legacyDiskName = (string) config('radiology.legacy_fallback_disk', 'public');
        if ($legacyDiskName !== '' && $legacyDiskName !== $this->privateStorageDiskName()) {
            /** @var \Illuminate\Filesystem\FilesystemAdapter $legacyDisk */
            $legacyDisk = Storage::disk($legacyDiskName);
            if ($legacyDisk->exists($relativePath)) {
                return [$legacyDisk->path($relativePath), $legacyDisk, $relativePath];
            }
        }

        abort(404, 'Imaging file not found on disk.');
    }

    /**
     * Perform server-side MIME and magic-byte content validation so spoofed or
     * disguised files (e.g., PHP/HTML/EXE renamed to .jpg/.png/.pdf/.dcm) are rejected.
     */
    protected function validateUploadedFileContent(UploadedFile $file, string $ext, bool $isDocument): ?string
    {
        $realPath = $file->getRealPath();
        if (!$realPath || !is_readable($realPath)) {
            return 'Unable to read the uploaded file for server-side verification.';
        }

        $size = filesize($realPath);
        if ($size === false || $size <= 0) {
            return 'The uploaded file is empty and cannot be accepted.';
        }

        $head = @file_get_contents($realPath, false, null, 0, 512);
        if ($head === false || $head === '') {
            return 'Unable to verify uploaded file content.';
        }

        $detectedMime = strtolower((string) $file->getMimeType());
        $headLower    = strtolower(ltrim($head));

        // Always reject executable / script / web payloads regardless of extension
        $blockedMimes = [
            'text/x-php',
            'application/x-httpd-php',
            'text/html',
            'application/xhtml+xml',
            'text/javascript',
            'application/javascript',
            'application/x-javascript',
            'application/x-sh',
            'application/x-shellscript',
            'application/x-dosexec',
            'application/x-msdownload',
            'application/x-executable',
            'application/x-elf',
        ];
        if (in_array($detectedMime, $blockedMimes, true)) {
            return 'The selected file content is not permitted for radiology uploads.';
        }

        if (
            str_starts_with($headLower, '<?php')
            || str_starts_with($headLower, '<?=')
            || str_contains($headLower, '<script')
            || str_starts_with($headLower, '<!doctype html')
            || str_starts_with($headLower, '<html')
            || str_starts_with($head, '#!')
            || str_starts_with($head, "\x7FELF")
            || str_starts_with($head, "MZ\x90\x00")
        ) {
            return 'Suspicious or executable file content was detected and rejected.';
        }

        if ($isDocument || $ext === 'pdf') {
            if (!str_starts_with($head, '%PDF-') || !in_array($detectedMime, ['application/pdf', 'application/x-pdf'], true)) {
                return 'The selected document content does not match a valid PDF file.';
            }
            return null;
        }

        if (in_array($ext, ['jpg', 'jpeg'], true)) {
            $imgInfo = @getimagesize($realPath);
            if (!str_starts_with($head, "\xFF\xD8\xFF") || $detectedMime !== 'image/jpeg' || !$imgInfo || $imgInfo[2] !== IMAGETYPE_JPEG) {
                return 'The selected file content does not match a valid JPEG image.';
            }
            return null;
        }

        if ($ext === 'png') {
            $imgInfo = @getimagesize($realPath);
            if (!str_starts_with($head, "\x89PNG\r\n\x1A\n") || $detectedMime !== 'image/png' || !$imgInfo || $imgInfo[2] !== IMAGETYPE_PNG) {
                return 'The selected file content does not match a valid PNG image.';
            }
            return null;
        }

        if ($ext === 'gif') {
            $imgInfo = @getimagesize($realPath);
            $validGifHeader = str_starts_with($head, 'GIF87a') || str_starts_with($head, 'GIF89a');
            if (!$validGifHeader || $detectedMime !== 'image/gif' || !$imgInfo || $imgInfo[2] !== IMAGETYPE_GIF) {
                return 'The selected file content does not match a valid GIF image.';
            }
            return null;
        }

        if ($ext === 'webp') {
            $validWebpHeader = strlen($head) >= 12 && str_starts_with($head, 'RIFF') && substr($head, 8, 4) === 'WEBP';
            if (!$validWebpHeader || $detectedMime !== 'image/webp') {
                return 'The selected file content does not match a valid WebP image.';
            }
            return null;
        }

        if (in_array($ext, ['dcm', 'dicom'], true)) {
            // Standard DICOM Part-10 files have "DICM" at byte offset 128
            $hasDicmMagic = strlen($head) >= 132 && substr($head, 128, 4) === 'DICM';
            if ($hasDicmMagic) {
                return null;
            }

            // Legacy/raw DICOM without preamble: must be binary DICOM/octet-stream (not plain text or mismatched image/PDF)
            $allowedDicomMimes = ['application/dicom', 'application/octet-stream'];
            if (!in_array($detectedMime, $allowedDicomMimes, true) || str_starts_with($head, '%PDF-')) {
                return 'The selected file content does not match a valid DICOM imaging file.';
            }
            return null;
        }

        return 'The selected file type is not supported.';
    }

    public function complete(Request $request, RadiologyRequest $radiologyRequest): RedirectResponse
    {
        $this->authorize('complete', $radiologyRequest);

        $radiologyRequest->update([
            'status'       => 'Completed',
            'completed_at' => now(),
            'completed_by' => Auth::id(),
        ]);

        ActivityLog::create([
            'user_id'       => Auth::id(),
            'action'        => 'Radiology Examination Completed',
            'module'        => 'Radiology',
            'description'   => "Imaging examination [{$radiologyRequest->request_no}] ({$radiologyRequest->modality}: {$radiologyRequest->body_part}) completed and queued for diagnostic reporting.",
            'loggable_type' => RadiologyRequest::class,
            'loggable_id'   => $radiologyRequest->id,
            'ip_address'    => $request->ip(),
            'logged_at'     => now(),
        ]);

        return back()->with('success', 'Imaging examination completed and ready for diagnostic report encoding.');
    }

    public function catalogIndex(Request $request): View
    {
        $this->authorize('viewAny', RadiologyRequest::class);

        $countsByModality = RadiologyRequest::selectRaw('modality, COUNT(*) as total, SUM(CASE WHEN status = "Completed" THEN 1 ELSE 0 END) as completed')
            ->groupBy('modality')
            ->get()
            ->keyBy('modality');

        $dbProcedures = CatalogService::where('module', 'RIS')->orderBy('code')->get();

        $services = $dbProcedures->map(function (CatalogService $proc) use ($countsByModality) {
            $row = $countsByModality->get($proc->modality);

            return [
                'id'                  => $proc->id,
                'code'                => $proc->code,
                'modality'            => $proc->modality ?: 'General',
                'category'            => $proc->category ?: 'Diagnostic Imaging',
                'name'                => $proc->name,
                'regions'             => $proc->covered_regions ?: ($proc->default_body_part ?: 'Standard protocol'),
                'prep'                => $proc->preparation_notes ?: ($proc->description ?: 'Standard departmental preparation.'),
                'base_price'          => round((float) ($proc->base_price ?? 0), 2),
                'stat_surcharge'      => round((float) ($proc->stat_surcharge ?? 0), 2),
                'emergency_surcharge' => round((float) ($proc->emergency_surcharge ?? 0), 2),
                'effective_from'      => $proc->effective_from?->format('M d, Y'),
                'status'              => $proc->status,
                'total_requests'      => (int) ($row?->total ?? 0),
                'completed_count'     => (int) ($row?->completed ?? 0),
            ];
        });

        if ($search = trim((string) $request->input('search', ''))) {
            $services = $services->filter(fn ($s) =>
                stripos($s['name'], $search) !== false
                || stripos($s['modality'], $search) !== false
                || stripos($s['category'], $search) !== false
                || stripos($s['code'], $search) !== false
                || stripos($s['regions'], $search) !== false
            )->values();
        }

        return view('radiology.catalog.index', compact('services'));
    }

    public function resourcesIndex(): View
    {
        $this->authorize('viewAny', RadiologyRequest::class);

        $today = now()->toDateString();
        $modalities = ['X-Ray', 'CT Scan', 'MRI', 'Ultrasound', 'Mammography', 'Fluoroscopy'];

        $modalityStats = collect($modalities)->map(function (string $mod) use ($today) {
            return [
                'modality'        => $mod,
                'pending'         => RadiologyRequest::where('modality', $mod)->where('status', 'Pending')->count(),
                'scheduled'       => RadiologyRequest::where('modality', $mod)->where('status', 'Scheduled')->count(),
                'in_progress'     => RadiologyRequest::where('modality', $mod)->where('status', 'In Progress')->count(),
                'completed_today' => RadiologyRequest::where('modality', $mod)->where('status', 'Completed')->whereDate('completed_at', $today)->count(),
                'total_images'    => RadiologyImage::whereHas('radiologyRequest', fn ($q) => $q->where('modality', $mod))->count(),
            ];
        });

        $summary = [
            'active_modalities' => count($modalities),
            'ongoing_exams'     => $modalityStats->sum('in_progress'),
            'scheduled_queue'   => $modalityStats->sum('scheduled'),
            'completed_today'   => $modalityStats->sum('completed_today'),
            'total_files'       => RadiologyImage::count(),
        ];

        return view('radiology.resources.index', compact('modalityStats', 'summary'));
    }
}
