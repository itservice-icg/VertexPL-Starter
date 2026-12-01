<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Some databases created ncr_corrective_action_plan_snapshots without its constraints
 * because the generated names exceeded MySQL's 64-character limit. Add any that are missing.
 */
class RestoreNcrPlanSnapshotConstraints extends Migration
{
    private const TABLE = 'ncr_corrective_action_plan_snapshots';
    private const CYCLE_FK = 'ncr_ca_plan_snapshots_cycle_id_foreign';
    private const USER_FK = 'ncr_corrective_action_plan_snapshots_submitted_by_foreign';
    private const UNIQUE = 'ncr_ca_plan_snapshots_cycle_revision_unique';

    public function up(): void
    {
        if (! Schema::hasTable(self::TABLE)) {
            return;
        }

        $hasCycleFk = $this->hasConstraint('FOREIGN KEY', 'corrective_action_cycle_id');
        $hasUserFk = $this->hasConstraint('FOREIGN KEY', 'submitted_by');
        $hasUnique = $this->hasUniqueOnCycleRevision();

        Schema::table(self::TABLE, function (Blueprint $table) use ($hasCycleFk, $hasUserFk, $hasUnique) {
            if (! $hasUnique) {
                $table->unique(['corrective_action_cycle_id', 'revision_no'], self::UNIQUE);
            }
            if (! $hasCycleFk) {
                $table->foreign('corrective_action_cycle_id', self::CYCLE_FK)->references('id')->on('ncr_corrective_action_cycles')->cascadeOnDelete();
            }
            if (! $hasUserFk) {
                $table->foreign('submitted_by', self::USER_FK)->references('id')->on('users')->restrictOnDelete();
            }
        });
    }

    public function down(): void
    {
        // Intentionally empty: these constraints belong to the table's original definition.
    }

    private function hasConstraint(string $type, string $column): bool
    {
        return DB::table('information_schema.key_column_usage as k')
            ->join('information_schema.table_constraints as c', function ($join) {
                $join->on('c.constraint_name', '=', 'k.constraint_name')
                    ->on('c.table_schema', '=', 'k.table_schema')
                    ->on('c.table_name', '=', 'k.table_name');
            })
            ->where('k.table_schema', DB::getDatabaseName())
            ->where('k.table_name', self::TABLE)
            ->where('k.column_name', $column)
            ->where('c.constraint_type', $type)
            ->exists();
    }

    private function hasUniqueOnCycleRevision(): bool
    {
        $columns = DB::table('information_schema.statistics')
            ->where('table_schema', DB::getDatabaseName())
            ->where('table_name', self::TABLE)
            ->where('non_unique', 0)
            ->where('index_name', '!=', 'PRIMARY')
            ->orderBy('seq_in_index')
            ->get(['index_name as index_name', 'column_name as column_name'])
            ->groupBy('index_name')
            ->map(fn ($rows) => $rows->pluck('column_name')->all());

        return $columns->contains(['corrective_action_cycle_id', 'revision_no']);
    }
}
