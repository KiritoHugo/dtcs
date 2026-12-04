<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Medication Stock Provider
    |--------------------------------------------------------------------------
    |
    | Defines the active inventory stock provider implementation.
    | Options: 'mock', 'api' (future integration)
    |
    */

    'stock_provider' => env('PHARMACY_STOCK_PROVIDER', 'mock'),

    /*
    |--------------------------------------------------------------------------
    | Supply Subsystem Outbound REST API Integration (Phase B)
    |--------------------------------------------------------------------------
    |
    | Confirmed receiving subsystem integration settings.
    | Primary .env keys:
    |   SUPPLY_SUBSYSTEM_API_BASE_URL=https://supply.djnrmhs.com/api/v1/integrations/pharmacy
    |   SUPPLY_SUBSYSTEM_API_KEY=
    |   SUPPLY_SUBSYSTEM_API_TIMEOUT=30
    |   SUPPLY_SUBSYSTEM_API_CONNECT_TIMEOUT=10
    |   SUPPLY_SUBSYSTEM_API_ENABLED=false
    |   SUPPLY_SUBSYSTEM_API_POLLING_ENABLED=false
    |
    | - Never hardcode API keys or commit credentials.
    | - Base URL MUST use HTTPS.
    | - `polling_enabled` remains disabled by default until the receiver's
    |   complete GET /requisitions/{requisition_number} response JSON schema
    |   is verified.
    |
    */

    'supply_request_api' => [
        'enabled'         => (bool) env('SUPPLY_SUBSYSTEM_API_ENABLED', env('SUPPLY_REQUEST_API_ENABLED', false)),
        'polling_enabled' => (bool) env('SUPPLY_SUBSYSTEM_API_POLLING_ENABLED', env('SUPPLY_REQUEST_API_POLLING_ENABLED', false)),
        'base_url'        => rtrim((string) env('SUPPLY_SUBSYSTEM_API_BASE_URL', env('SUPPLY_REQUEST_API_BASE_URL', 'https://supply.djnrmhs.com/api/v1/integrations/pharmacy')), '/'),
        'api_key'         => (string) env('SUPPLY_SUBSYSTEM_API_KEY', env('SUPPLY_REQUEST_API_KEY', '')),
        'timeout'         => max(1, (int) env('SUPPLY_SUBSYSTEM_API_TIMEOUT', env('SUPPLY_REQUEST_API_TIMEOUT', 30))),
        'connect_timeout' => max(1, (int) env('SUPPLY_SUBSYSTEM_API_CONNECT_TIMEOUT', env('SUPPLY_REQUEST_API_CONNECT_TIMEOUT', 10))),
        'response_keys'   => [
            'requisition_number' => (string) env('SUPPLY_SUBSYSTEM_API_REQ_NO_KEY', env('SUPPLY_REQUEST_API_REQ_NO_KEY', 'requisition_number')),
            'status'             => (string) env('SUPPLY_SUBSYSTEM_API_STATUS_KEY', env('SUPPLY_REQUEST_API_STATUS_KEY', 'status')),
        ],
    ],

];
