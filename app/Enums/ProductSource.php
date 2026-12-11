<?php

namespace App\Enums;

/**
 * Where a product record was first created. Warehouse sync only cleans up
 * quote-priced products that one of the warehouse pipelines created.
 */
enum ProductSource: string
{
    case Manual = 'manual';
    case WarehouseSync = 'warehouse_sync';
    case WarehouseImport = 'warehouse_import';
    case CatalogReconcile = 'catalog_reconcile';

    public function isWarehousePipeline(): bool
    {
        return $this !== self::Manual;
    }
}
