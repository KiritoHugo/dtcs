<?php

return [

    /*
    |--------------------------------------------------------------------------
    | RIS Private File Storage Disk
    |--------------------------------------------------------------------------
    |
    | Patient imaging files and supporting PDF documents MUST be stored on a
    | private non-web-accessible disk (default: 'local' -> storage/app/private).
    | Never use the Laravel 'public' disk for patient PHI imaging files.
    |
    */
    'storage_disk' => env('RIS_STORAGE_DISK', 'local'),

    /*
    | Read-only fallback disk used strictly inside authorized controller routes
    | to serve pre-migration historical files until relocated via
    | `php artisan ris:migrate-private-storage`.
    */
    'legacy_fallback_disk' => 'public',

    /*
    |--------------------------------------------------------------------------
    | RIS File Upload Configuration
    |--------------------------------------------------------------------------
    |
    | Maximum upload size per file in kilobytes (KB).
    | Default: 20480 KB (20 MB).
    |
    */
    'max_upload_size_kb' => env('RIS_MAX_UPLOAD_SIZE_KB', 20480),

    /*
    | Maximum number of files per upload batch (images + documents combined).
    */
    'max_files_per_upload' => env('RIS_MAX_FILES_PER_UPLOAD', 10),

    /*
    | Supported imaging extensions.
    */
    'imaging_extensions' => ['dcm', 'dicom', 'jpeg', 'jpg', 'png', 'webp', 'gif'],

    /*
    | Supported supporting document extensions.
    */
    'document_extensions' => ['pdf'],

];
