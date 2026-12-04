<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('prescriptions')) {
            return;
        }

        Schema::table('prescriptions', function (Blueprint $table) {
            // Note: AFTER clauses intentionally omitted so this migration never depends on
            // column position or optional prior columns such as `verification_notes`.
            if (! Schema::hasColumn('prescriptions', 'dispensing_hold')) {
                $table->boolean('dispensing_hold')->default(false);
            }
            if (! Schema::hasColumn('prescriptions', 'dispensing_hold_reason')) {
                $table->text('dispensing_hold_reason')->nullable();
            }
            if (! Schema::hasColumn('prescriptions', 'dispensing_hold_by')) {
                $table->unsignedBigInteger('dispensing_hold_by')->nullable();
                $table->foreign('dispensing_hold_by', 'fk_rx_dispensing_hold_by')
                    ->references('id')->on('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('prescriptions', 'dispensing_hold_at')) {
                $table->timestamp('dispensing_hold_at')->nullable();
            }
            if (! Schema::hasColumn('prescriptions', 'clarification_requested')) {
                $table->boolean('clarification_requested')->default(false);
            }
            if (! Schema::hasColumn('prescriptions', 'clarification_reason')) {
                $table->text('clarification_reason')->nullable();
            }
            if (! Schema::hasColumn('prescriptions', 'clarification_requested_by')) {
                $table->unsignedBigInteger('clarification_requested_by')->nullable();
                $table->foreign('clarification_requested_by', 'fk_rx_clarification_req_by')
                    ->references('id')->on('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('prescriptions', 'clarification_requested_at')) {
                $table->timestamp('clarification_requested_at')->nullable();
            }
            if (! Schema::hasColumn('prescriptions', 'clarification_resolved_at')) {
                $table->timestamp('clarification_resolved_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('prescriptions')) {
            return;
        }

        Schema::table('prescriptions', function (Blueprint $table) {
            if (Schema::hasColumn('prescriptions', 'dispensing_hold_by')) {
                try {
                    $table->dropForeign('fk_rx_dispensing_hold_by');
                } catch (\Throwable $e) {
                }
            }
            if (Schema::hasColumn('prescriptions', 'clarification_requested_by')) {
                try {
                    $table->dropForeign('fk_rx_clarification_req_by');
                } catch (\Throwable $e) {
                }
            }

            $cols = array_filter([
                'dispensing_hold',
                'dispensing_hold_reason',
                'dispensing_hold_by',
                'dispensing_hold_at',
                'clarification_requested',
                'clarification_reason',
                'clarification_requested_by',
                'clarification_requested_at',
                'clarification_resolved_at',
            ], fn (string $c) => Schema::hasColumn('prescriptions', $c));

            if (! empty($cols)) {
                $table->dropColumn(array_values($cols));
            }
        });
    }
};

