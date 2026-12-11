<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardSummary
{
    /** @return array<string, mixed> */
    public function get(): array
    {
        $data = Cache::remember('admin.dashboard.v1', 30, function (): array {
            $counts = Order::query()
                ->selectRaw('COUNT(*) as total')
                ->selectRaw('SUM(CASE WHEN status != ? THEN total ELSE 0 END) as revenue', [OrderStatus::Cancelled->value])
                ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as pending', [OrderStatus::Pending->value])
                ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as paid', [OrderStatus::Paid->value])
                ->first();

            $lowStockProducts = Product::query()
                ->active()
                ->whereNotNull('stock_quantity')
                ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
                ->limit(8)
                ->get();

            $recentOrders = Order::query()
                ->withCount('items')
                ->latest()
                ->limit(8)
                ->get();

            $topSelling = OrderItem::query()
                ->select('name_snapshot', DB::raw('SUM(quantity) as sold_qty'))
                ->whereHas('order', fn ($q) => $q->where('status', '!=', OrderStatus::Cancelled->value))
                ->groupBy('name_snapshot')
                ->orderByDesc('sold_qty')
                ->limit(5)
                ->get();

            return [
                'totalOrders' => (int) $counts->total,
                'revenue' => (float) ($counts->revenue ?? 0),
                'pendingOrders' => (int) $counts->getAttribute('pending'),
                'paidOrders' => (int) $counts->getAttribute('paid'),
                'lowStockProducts' => $lowStockProducts->map->getAttributes()->all(),
                'recentOrders' => $recentOrders->map->getAttributes()->all(),
                'topSelling' => $topSelling->map->getAttributes()->all(),
            ];
        });
        $data['lowStockProducts'] = Product::hydrate($data['lowStockProducts']);
        $data['recentOrders'] = Order::hydrate($data['recentOrders']);
        $data['topSelling'] = OrderItem::hydrate($data['topSelling']);

        return $data;
    }

    public static function forget(): void
    {
        Cache::forget('admin.dashboard.v1');
    }
}
