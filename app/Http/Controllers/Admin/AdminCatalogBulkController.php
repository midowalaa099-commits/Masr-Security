<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CatalogBulkRequest;
use App\Services\CatalogBulkActions;
use App\Services\WarehouseSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminCatalogBulkController extends Controller
{
    public function warehousePreview(Request $request, WarehouseSync $sync): JsonResponse
    {
        $input = $request->validate(['manifest' => ['required', 'array']]);

        return response()->json($sync->preview($input['manifest']));
    }

    public function warehouseApply(Request $request, WarehouseSync $sync): JsonResponse
    {
        $input = $request->validate(['manifest' => ['required', 'array'], 'token' => ['required', 'string', 'size:64'], 'confirm' => ['required', 'accepted']]);

        return response()->json($sync->apply($input['manifest'], $input['token']));
    }

    public function preview(CatalogBulkRequest $request, CatalogBulkActions $bulk): View|RedirectResponse|JsonResponse
    {
        $input = $request->validated();
        if ($input['action'] === 'pricing') {
            $query = $bulk->query('products', $input['filters'] ?? []);
            if ($input['selection'] === 'selected') {
                $query->whereKey($input['ids']);
            }
            $ids = $query->orderBy('id')->limit(1001)->pluck('id')->all();
            abort_if(count($ids) > 1000, 422, __('catalog.pricing_limit'));
            $request->session()->flash('bulk_pricing_ids', $ids);

            return redirect()->route('admin.pricing.index');
        }
        $preview = $bulk->preview($input['entity'], $input, $request->user()->id);

        return $request->expectsJson() ? response()->json($preview) : view('admin.catalog.preview', compact('preview'));
    }

    public function apply(Request $request, CatalogBulkActions $bulk): View|JsonResponse
    {
        $input = $request->validate(['token' => ['required', 'uuid'], 'confirm' => ['required', 'accepted']]);
        $result = $bulk->apply($input['token'], $request->user()->id);

        return $request->expectsJson() ? response()->json($result) : view('admin.catalog.result', compact('result'));
    }
}
