<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\Order;
use App\Models\Quotation;
use App\Services\PermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GlobalSearchController extends Controller
{
    public function __invoke(Request $request, PermissionService $permissionService): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $user = Auth::user();
        $companyId = $user->company_id;
        $like = "%{$q}%";

        $leads = collect();
        if ($permissionService->hasPermission($user, 'leads', 'view')) {
            $leadsQuery = Lead::where('company_id', $companyId)
                ->where(function ($query) use ($like) {
                    $query->where('lead_code', 'like', $like)
                        ->orWhere('contact_name', 'like', $like)
                        ->orWhere('company_name', 'like', $like)
                        ->orWhere('phone', 'like', $like);
                });
            $permissionService->applyOwnerScope($leadsQuery, $user, 'leads', 'view', 'owner_id');
            $leads = $leadsQuery->limit(5)
                ->get(['id', 'lead_code', 'contact_name', 'company_name', 'phone'])
                ->map(fn ($l) => [
                    'type' => 'Lead',
                    'title' => $l->company_name ? "{$l->company_name} ({$l->contact_name})" : $l->contact_name,
                    'subtitle' => "{$l->lead_code} • {$l->phone}",
                    'url' => "/leads/{$l->id}",
                ]);
        }

        $customers = collect();
        if ($permissionService->hasPermission($user, 'customers', 'view')) {
            $customersQuery = Customer::where('company_id', $companyId)
                ->where(function ($query) use ($like) {
                    $query->where('customer_code', 'like', $like)
                        ->orWhere('company_name', 'like', $like)
                        ->orWhere('contact_person', 'like', $like)
                        ->orWhere('phone', 'like', $like)
                        ->orWhere('gstin', 'like', $like);
                });
            $permissionService->applyOwnerScope($customersQuery, $user, 'customers', 'view', 'account_owner_id');
            $customers = $customersQuery->limit(5)
                ->get(['id', 'customer_code', 'company_name', 'phone'])
                ->map(fn ($c) => [
                    'type' => 'Customer',
                    'title' => $c->company_name,
                    'subtitle' => "{$c->customer_code} • {$c->phone}",
                    'url' => "/customers/{$c->id}",
                ]);
        }

        $quotations = collect();
        if ($permissionService->hasPermission($user, 'quotations', 'view')) {
            $quotationsQuery = Quotation::where('company_id', $companyId)
                ->where('quotation_number', 'like', $like)
                ->with(['customer:id,company_name', 'lead:id,company_name,contact_name']);
            $permissionService->applyOwnerScope($quotationsQuery, $user, 'quotations', 'view', 'created_by_id');
            $quotations = $quotationsQuery->limit(5)
                ->get(['id', 'quotation_number', 'version_number', 'customer_id', 'lead_id', 'total_amount'])
                ->map(fn ($qt) => [
                    'type' => 'Quotation',
                    'title' => "{$qt->quotation_number} (v{$qt->version_number})",
                    'subtitle' => ($qt->customer?->company_name ?? $qt->lead?->company_name ?? $qt->lead?->contact_name ?? 'Client').' • ₹'.number_format((float) $qt->total_amount, 2),
                    'url' => "/quotations/{$qt->id}",
                ]);
        }

        $orders = collect();
        if ($permissionService->hasPermission($user, 'orders', 'view')) {
            $ordersQuery = Order::where('company_id', $companyId)
                ->where(function ($query) use ($like) {
                    $query->where('order_number', 'like', $like)
                        ->orWhere('po_number', 'like', $like);
                })
                ->with('customer:id,company_name');
            $permissionService->applyOwnerScope($ordersQuery, $user, 'orders', 'view', ['created_by_id', 'assigned_to_id']);
            $orders = $ordersQuery->limit(5)
                ->get(['id', 'order_number', 'po_number', 'customer_id', 'total_amount'])
                ->map(fn ($o) => [
                    'type' => 'Order',
                    'title' => $o->order_number.($o->po_number ? " (PO: {$o->po_number})" : ''),
                    'subtitle' => ($o->customer?->company_name ?? 'Customer').' • ₹'.number_format((float) $o->total_amount, 2),
                    'url' => "/orders/{$o->id}",
                ]);
        }

        return response()->json([
            'results' => $leads->concat($customers)->concat($quotations)->concat($orders)->values(),
        ]);
    }
}
