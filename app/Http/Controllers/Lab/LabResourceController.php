<?php

namespace App\Http\Controllers\Lab;

use App\Http\Controllers\Controller;
use App\Models\LabResource;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Lab Resource Monitoring (Reagents & Consumables).
 * Read-only visibility for laboratory staff — does NOT duplicate Supply Chain
 * procurement, purchase orders, supplier management, or stock transfers.
 */
class LabResourceController extends Controller
{
    public function index(Request $request): View
    {
        $query = LabResource::where('is_active', true);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('resource_code', 'like', "%{$search}%")
                  ->orWhere('lot_number', 'like', "%{$search}%")
                  ->orWhere('storage_location', 'like', "%{$search}%");
            });
        }

        if ($category = $request->input('category')) {
            $query->where('category', $category);
        }

        $allFiltered = $query->orderBy('name')->get();

        // Filter by computed stock_status when requested
        $statusFilter = $request->input('stock_status');
        if ($statusFilter) {
            $allFiltered = $allFiltered->filter(fn (LabResource $r) => $r->stock_status === $statusFilter)->values();
        }

        $allActive = LabResource::where('is_active', true)->get();
        $summary = [
            'total'        => $allActive->count(),
            'available'    => $allActive->filter(fn ($r) => $r->stock_status === LabResource::STATUS_AVAILABLE)->count(),
            'low_stock'    => $allActive->filter(fn ($r) => $r->stock_status === LabResource::STATUS_LOW_STOCK)->count(),
            'out_of_stock' => $allActive->filter(fn ($r) => $r->stock_status === LabResource::STATUS_OUT_OF_STOCK)->count(),
            'near_expiry'  => $allActive->filter(fn ($r) => $r->stock_status === LabResource::STATUS_NEAR_EXPIRY)->count(),
            'expired'      => $allActive->filter(fn ($r) => $r->stock_status === LabResource::STATUS_EXPIRED)->count(),
        ];

        $categories    = LabResource::where('is_active', true)->distinct()->orderBy('category')->pluck('category');
        $stockStatuses = LabResource::STOCK_STATUSES;

        return view('lab.resources.index', [
            'resources'     => $allFiltered,
            'summary'       => $summary,
            'categories'    => $categories,
            'stockStatuses' => $stockStatuses,
        ]);
    }

    public function show(LabResource $resource): View
    {
        return view('lab.resources.show', compact('resource'));
    }
}
