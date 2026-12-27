<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderArtworkRequest;
use App\Models\Order;
use App\Models\OrderArtworkProof;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrderArtworkController extends Controller
{
    public function __construct(protected OrderService $orderService) {}

    public function store(StoreOrderArtworkRequest $request, Order $order): RedirectResponse
    {
        $this->ensurePermission('production', 'create');
        if ($order->company_id !== Auth::user()->company_id) {
            abort(403, 'Unauthorized company access.');
        }

        $validated = $request->validated();

        if ($request->hasFile('proof_file')) {
            $file = $request->file('proof_file');
            $validated['file_path'] = $file->store("orders/{$order->id}/artworks", 'public');
            $validated['file_name'] = mb_substr($file->getClientOriginalName(), 0, 255);
            $validated['file_type'] = mb_substr((string) $file->getClientOriginalExtension(), 0, 32);
            $validated['file_size'] = $file->getSize();
        }

        $proof = $this->orderService->addArtworkProof($order, $validated);

        return back()->with('success', "Artwork proof v{$proof->version_number} saved.");
    }

    public function approve(Request $request, Order $order, OrderArtworkProof $artwork): RedirectResponse
    {
        $this->ensurePermission('production', 'update');
        if ($order->company_id !== Auth::user()->company_id || $artwork->order_id !== $order->id) {
            abort(403, 'Unauthorized access.');
        }

        $validated = $request->validate([
            'approval_channel' => ['nullable', 'in:whatsapp,email,phone,in_person'],
            'client_approved_by' => ['required', 'string', 'max:191'],
            'evidence_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if ($request->hasFile('evidence_file')) {
            $validated['client_approval_evidence_path'] = $request->file('evidence_file')->store("orders/{$order->id}/artwork_evidence", 'public');
        }

        $this->orderService->approveArtworkProof($artwork, $validated);

        return back()->with('success', "Artwork v{$artwork->version_number} marked as approved.");
    }

    public function reject(Request $request, Order $order, OrderArtworkProof $artwork): RedirectResponse
    {
        $this->ensurePermission('production', 'update');
        if ($order->company_id !== Auth::user()->company_id || $artwork->order_id !== $order->id
            || $artwork->company_id !== $order->company_id) {
            abort(403, 'Unauthorized access.');
        }
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $this->orderService->rejectArtworkProof($artwork, $data['reason']);

        return back()->with('success', "Artwork v{$artwork->version_number} marked for revision.");
    }
}
