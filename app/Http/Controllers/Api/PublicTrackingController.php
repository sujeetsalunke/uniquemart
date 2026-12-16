<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Quotation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicTrackingController extends Controller
{
    private function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        return strlen($digits) > 10 ? substr($digits, -10) : $digits;
    }

    /**
     * WEB-019: POST /api/public/track-status
     */
    public function lookup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'reference_number' => ['required', 'string', 'max:64'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s]{10,20}$/'],
        ]);

        $companyId = (int) config('services.website.default_company_id', 1);
        $ref = trim($validated['reference_number']);
        $inputPhone = $this->normalizePhone($validated['phone']);

        if (strlen($inputPhone) < 10) {
            return response()->json(['message' => 'No matching order or quotation found.'], 404);
        }

        // 1. Check Orders
        $order = Order::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('order_number', $ref)
            ->with(['customer:id,company_name,phone', 'lead:id,company_name,phone', 'artworkProofs', 'dispatches'])
            ->first();

        if ($order) {
            $ownerPhones = array_filter([
                $this->normalizePhone($order->customer?->phone),
                $this->normalizePhone($order->lead?->phone),
            ]);

            if (! in_array($inputPhone, $ownerPhones, true)) {
                return response()->json(['message' => 'No matching order or quotation found.'], 404);
            }

            $latestDispatch = $order->dispatches->sortByDesc('id')->first();
            $hasApprovedArtwork = $order->artworkProofs->contains('status', 'approved');
            $isDispatched = in_array($order->status, ['partially_dispatched', 'dispatched', 'delivered'], true);

            return response()->json([
                'type' => 'order',
                'reference_number' => $order->order_number,
                'status' => $order->status,
                'client_name' => $order->customer?->company_name ?? $order->lead?->company_name ?? 'Valued Client',
                'milestones' => [
                    [
                        'key' => 'confirmed',
                        'label' => 'Order Confirmed',
                        'completed' => true,
                        'date' => $order->order_date?->toDateString() ?? $order->created_at?->toDateString(),
                    ],
                    [
                        'key' => 'artwork',
                        'label' => 'Artwork Approved',
                        'completed' => $hasApprovedArtwork || ! $order->require_artwork_approval,
                        'date' => $order->artworkProofs->firstWhere('status', 'approved')?->approved_at?->toDateString(),
                    ],
                    [
                        'key' => 'production',
                        'label' => 'In Production',
                        'completed' => in_array($order->status, ['in_production', 'ready_for_dispatch', 'partially_dispatched', 'dispatched', 'delivered'], true),
                        'date' => null,
                    ],
                    [
                        'key' => 'dispatched',
                        'label' => $order->status === 'delivered' ? 'Delivered' : 'Dispatched',
                        'completed' => $isDispatched,
                        'date' => $latestDispatch?->dispatch_date?->toDateString(),
                        'tracking_number' => $latestDispatch?->tracking_number,
                        'courier_name' => $latestDispatch?->courier_name,
                    ],
                ],
            ]);
        }

        // 2. Check Quotations
        $quotation = Quotation::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('quotation_number', $ref)
            ->with(['customer:id,company_name,phone', 'lead:id,company_name,phone'])
            ->orderByDesc('version_number')
            ->first();

        if ($quotation) {
            $ownerPhones = array_filter([
                $this->normalizePhone($quotation->customer?->phone),
                $this->normalizePhone($quotation->lead?->phone),
            ]);

            if (! in_array($inputPhone, $ownerPhones, true)) {
                return response()->json(['message' => 'No matching order or quotation found.'], 404);
            }

            return response()->json([
                'type' => 'quotation',
                'reference_number' => $quotation->quotation_number,
                'status' => $quotation->customer_acceptance,
                'client_name' => $quotation->customer?->company_name ?? $quotation->lead?->company_name ?? 'Valued Client',
                'milestones' => [
                    [
                        'key' => 'created',
                        'label' => "Quotation v{$quotation->version_number} Prepared",
                        'completed' => true,
                        'date' => $quotation->created_at?->toDateString(),
                    ],
                    [
                        'key' => 'sent',
                        'label' => 'Sent to Client',
                        'completed' => in_array($quotation->customer_acceptance, ['sent', 'viewed', 'accepted', 'rejected'], true),
                        'date' => $quotation->sent_at?->toDateString(),
                    ],
                    [
                        'key' => 'accepted',
                        'label' => $quotation->customer_acceptance === 'rejected' ? 'Declined' : 'Client Decision',
                        'completed' => in_array($quotation->customer_acceptance, ['accepted', 'rejected'], true),
                        'date' => $quotation->accepted_at?->toDateString() ?? $quotation->rejected_at?->toDateString(),
                    ],
                ],
            ]);
        }

        return response()->json(['message' => 'No matching order or quotation found.'], 404);
    }
}
