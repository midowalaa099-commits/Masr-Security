<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Audit actions that prove a warehouse pipeline created a product, mapped to the source they imply.
     *
     * @var array<string, string>
     */
    private const CREATION_AUDITS = [
        'warehouse_price_reconciled' => 'warehouse_sync',
        'warehouse_item_imported' => 'warehouse_import',
        'catalog_row_reconciled' => 'catalog_reconcile',
    ];

    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->string('source', 32)->default('manual')->after('type');
        });

        $sources = [];
        $audits = DB::table('audit_logs')->select(['id', 'action', 'entity_id', 'old_values'])
            ->whereIn('action', array_keys(self::CREATION_AUDITS))
            ->where('entity_type', 'App\\Models\\Product')->whereNotNull('entity_id')->orderBy('id');
        foreach ($audits->cursor() as $audit) {
            $productId = (int) $audit->entity_id;
            if (isset($sources[$productId]) || ! $this->recordsCreation($audit->action, $audit->old_values)) {
                continue;
            }
            $sources[$productId] = self::CREATION_AUDITS[$audit->action];
        }

        foreach (collect($sources)->groupBy(fn (string $source): string => $source, preserveKeys: true) as $source => $ids) {
            foreach (array_chunk($ids->keys()->all(), 500) as $chunk) {
                DB::table('products')->whereIn('id', $chunk)->update(['source' => $source]);
            }
        }

        DB::table('products')->where('source', 'manual')->where('sku', 'like', 'WH-%')
            ->update(['source' => 'warehouse_sync']);
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn('source');
        });
    }

    /**
     * A creation audit has no "before" product row: warehouse sync logs the unsaved model's
     * attributes (no id), while the importer and reconciler log null.
     */
    private function recordsCreation(string $action, ?string $oldValues): bool
    {
        $before = $oldValues === null ? null : json_decode($oldValues, true);

        return $action === 'warehouse_price_reconciled'
            ? ! isset($before['id'])
            : $before === null;
    }
};
