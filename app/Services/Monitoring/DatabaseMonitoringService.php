<?php

namespace App\Services\Monitoring;

use App\Models\SubsystemHealthCheck;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Strictly READ-ONLY database health & technical overview monitor.
 *
 * Security invariants:
 * - Never exposes passwords, usernames, DSNs, or connection secrets.
 * - Executes strictly read-only SELECT / SHOW STATUS / information_schema queries.
 * - Never runs DDL, DROP, TRUNCATE, DELETE, or schema mutations.
 */
class DatabaseMonitoringService
{
    public const CACHE_KEY = 'dtcs_super_admin_database_monitoring_v1';
    public const CACHE_TTL_SECONDS = 30;

    /**
     * @return array<string, mixed>
     */
    public function getOverview(bool $forceRefresh = false): array
    {
        if (! $forceRefresh) {
            $cached = Cache::get(self::CACHE_KEY);
            if (is_array($cached)) {
                $cached['from_cache'] = true;
                return $cached;
            }
        }

        $connectionName = (string) config('database.default', 'mysql');
        $connConfig     = config("database.connections.{$connectionName}", []);
        $databaseName   = (string) ($connConfig['database'] ?? 'Unknown');
        $driver         = (string) ($connConfig['driver'] ?? $connectionName);

        $startedAt        = microtime(true);
        $connected        = false;
        $latencyMs        = null;
        $serverVersion    = 'Unavailable';
        $engineSummary    = strtoupper($driver);
        $sizeMb           = null;
        $tableCount       = null;
        $topTables        = [];
        $activeConns      = null;
        $maxUsedConns     = null;
        $abortedConnects  = null;
        $connectionError  = null;

        try {
            DB::selectOne('SELECT 1 AS alive');
            $connected = true;
            $latencyMs = (int) max(1, round((microtime(true) - $startedAt) * 1000));

            $verRow        = DB::selectOne('SELECT VERSION() AS v');
            $serverVersion = (string) ($verRow->v ?? 'Unknown');

            // Read-only information_schema size & table count
            $schemaAgg = DB::selectOne(
                'SELECT COUNT(*) AS table_count,
                        ROUND(SUM(COALESCE(data_length, 0) + COALESCE(index_length, 0)) / 1024 / 1024, 2) AS size_mb
                 FROM information_schema.TABLES
                 WHERE table_schema = ?',
                [$databaseName]
            );
            $tableCount = $schemaAgg ? (int) $schemaAgg->table_count : 0;
            $sizeMb     = $schemaAgg && $schemaAgg->size_mb !== null ? (float) $schemaAgg->size_mb : 0.0;

            $topTablesRaw = DB::select(
                'SELECT table_name, engine, table_rows,
                        ROUND((COALESCE(data_length, 0) + COALESCE(index_length, 0)) / 1024 / 1024, 2) AS size_mb
                 FROM information_schema.TABLES
                 WHERE table_schema = ?
                 ORDER BY (COALESCE(data_length, 0) + COALESCE(index_length, 0)) DESC
                 LIMIT 10',
                [$databaseName]
            );
            foreach ($topTablesRaw as $row) {
                $topTables[] = [
                    'table_name' => (string) ($row->table_name ?? $row->TABLE_NAME ?? ''),
                    'engine'     => (string) ($row->engine ?? $row->ENGINE ?? 'InnoDB'),
                    'table_rows' => (int) ($row->table_rows ?? $row->TABLE_ROWS ?? 0),
                    'size_mb'    => (float) ($row->size_mb ?? 0),
                ];
            }

            if (! empty($topTables)) {
                $engineSummary = strtoupper($driver) . ' / ' . $topTables[0]['engine'];
            }

            // Read-only connection status counters
            $statusRows = DB::select("SHOW GLOBAL STATUS WHERE Variable_name IN ('Threads_connected', 'Max_used_connections', 'Aborted_connects')");
            foreach ($statusRows as $st) {
                $var = $st->Variable_name ?? '';
                $val = isset($st->Value) ? (int) $st->Value : null;
                if ($var === 'Threads_connected') {
                    $activeConns = $val;
                } elseif ($var === 'Max_used_connections') {
                    $maxUsedConns = $val;
                } elseif ($var === 'Aborted_connects') {
                    $abortedConnects = $val;
                }
            }
        } catch (\Throwable $e) {
            $connected       = false;
            $connectionError = $this->sanitizeError($e->getMessage());
        }

        // Recent database health checks from subsystem_health_checks (read-only)
        $recentChecks = [];
        try {
            if (Schema::hasTable('subsystem_health_checks')) {
                $recentChecks = SubsystemHealthCheck::orderByDesc('checked_at')
                    ->limit(10)
                    ->get()
                    ->map(fn (SubsystemHealthCheck $chk) => [
                        'subsystem_code'   => $chk->subsystem_code,
                        'status'           => $chk->status,
                        'db_connected'     => $chk->db_connected,
                        'response_time_ms' => $chk->response_time_ms,
                        'error_message'    => $chk->error_message,
                        'checked_at'       => $chk->checked_at?->toIso8601String(),
                    ])
                    ->all();
            }
        } catch (\Throwable $e) {}

        $payload = [
            'collected_at'       => now()->toIso8601String(),
            'from_cache'         => false,
            'connected'          => $connected,
            'status'             => $connected ? 'Connected' : 'Connection Error',
            'latency_ms'         => $latencyMs,
            'engine'             => $engineSummary,
            'database_name'      => $databaseName,
            'server_version'     => $serverVersion,
            'size_mb'            => $sizeMb,
            'table_count'        => $tableCount,
            'active_connections' => $activeConns,
            'max_used_conns'     => $maxUsedConns,
            'aborted_connects'   => $abortedConnects,
            'connection_error'   => $connectionError,
            'top_tables'         => $topTables,
            'recent_checks'      => $recentChecks,
        ];

        Cache::put(self::CACHE_KEY, $payload, self::CACHE_TTL_SECONDS);

        return $payload;
    }

    protected function sanitizeError(string $message): string
    {
        $sanitized = preg_replace('/(password|pwd|user)\s*[:=]\s*[^\s;,]+/i', '$1=[REDACTED]', $message) ?? $message;
        return mb_substr(trim($sanitized), 0, 350);
    }
}
