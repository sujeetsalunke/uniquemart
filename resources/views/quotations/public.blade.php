<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quotation {{ $quotation->quotation_number }} — {{ $quotation->company->name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen pb-16">

    <!-- Top Navigation Bar -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30 shadow-xs">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 bg-emerald-600 text-white rounded-xl flex items-center justify-center font-bold text-base shadow-sm">
                    U
                </div>
                <div>
                    <h1 class="text-sm font-bold text-slate-900 leading-tight">{{ $quotation->company->trade_name ?: $quotation->company->name }}</h1>
                    <p class="text-[10px] text-slate-400 font-medium">B2B Corporate Merchandise Proposal Portal</p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('public.quotation.pdf', $quotation->acceptance_token) }}" 
                   class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition-all border border-slate-200 flex items-center gap-1.5">
                    <span>📄</span> Download PDF
                </a>
            </div>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-4 sm:px-6 mt-8 space-y-6">

        @if(session('success'))
        <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-2xl text-emerald-800 text-xs font-semibold flex items-center gap-3 shadow-xs">
            <span class="text-lg">✅</span>
            <span>{{ session('success') }}</span>
        </div>
        @endif

        @if(session('error') || $errors->any())
        <div class="p-4 bg-rose-50 border border-rose-200 rounded-2xl text-rose-800 text-xs font-semibold space-y-1 shadow-xs">
            @if(session('error'))
                <p>⚠️ {{ session('error') }}</p>
            @endif
            @foreach($errors->all() as $err)
                <p>• {{ $err }}</p>
            @endforeach
        </div>
        @endif

        <!-- Proposal Status Banner -->
        <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-100 pb-5">
                <div>
                    <div class="flex items-center gap-3">
                        <span class="font-mono text-emerald-700 font-bold text-sm bg-emerald-50 px-3 py-1 rounded-lg border border-emerald-100">
                            {{ $quotation->quotation_number }}
                        </span>
                        <span class="text-xs text-slate-400 font-semibold">Version {{ $quotation->version_number }}</span>
                    </div>
                    <h2 class="text-xl font-bold text-slate-900 mt-2">
                        Proposal for {{ $quotation->customer?->company_name ?: ($quotation->lead?->company_name ?: $quotation->lead?->contact_name) }}
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Attn: {{ $quotation->customer?->contact_person ?: $quotation->lead?->contact_name }}
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    @if($quotation->customer_acceptance === 'accepted')
                        <div class="px-4 py-2 bg-emerald-100 border border-emerald-300 text-emerald-800 text-xs font-bold rounded-2xl flex items-center gap-2">
                            <span>✓</span> Accepted on {{ $quotation->accepted_at ? $quotation->accepted_at->format('d M Y') : 'Online' }}
                        </div>
                    @elseif($quotation->customer_acceptance === 'rejected')
                        <div class="px-4 py-2 bg-rose-100 border border-rose-300 text-rose-800 text-xs font-bold rounded-2xl flex items-center gap-2">
                            <span>✕</span> Revision Requested / Declined
                        </div>
                    @elseif(! $quotation->canBeAcceptedByCustomer())
                        <div class="px-4 py-2 bg-amber-100 border border-amber-300 text-amber-800 text-xs font-bold rounded-2xl">
                            This proposal is currently unavailable for acceptance.
                        </div>
                    @else
                        <div class="flex items-center gap-2">
                            <button onclick="document.getElementById('rejectModal').classList.remove('hidden')" 
                                    class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl border border-slate-200 transition-all">
                                Request Edit
                            </button>
                            <button onclick="document.getElementById('acceptModal').classList.remove('hidden')" 
                                    class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold rounded-xl shadow-md shadow-emerald-600/20 transition-all flex items-center gap-1.5">
                                <span>✍️</span> Accept Proposal
                            </button>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Key Metadata Grid -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs pt-4">
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Date Issued</p>
                    <p class="font-semibold text-slate-800 mt-0.5">{{ $quotation->created_at ? $quotation->created_at->format('d M Y') : date('d M Y') }}</p>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Valid Until</p>
                    <p class="font-semibold text-slate-800 mt-0.5">{{ \Carbon\Carbon::parse($quotation->valid_until)->format('d M Y') }}</p>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Tax Type</p>
                    <p class="font-semibold text-slate-800 mt-0.5">
                        {{ $quotation->is_igst ? 'Inter-State (IGST 18%)' : 'Intra-State (CGST 9% + SGST 9%)' }}
                    </p>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Grand Total</p>
                    <p class="text-base font-bold text-emerald-700 mt-0.5">₹{{ number_format($quotation->total_amount, 2) }}</p>
                </div>
            </div>
        </div>

        <!-- Line Items Table -->
        <div class="bg-white border border-slate-200 rounded-3xl overflow-hidden shadow-sm">
            <div class="p-5 border-b border-slate-100">
                <h3 class="font-bold text-sm text-slate-900">Custom Merchandise Line Items</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase font-semibold text-[10px] border-b border-slate-200 tracking-wider">
                        <tr>
                            <th class="px-6 py-3.5">#</th>
                            <th class="px-6 py-3.5">Item Description & Branding</th>
                            <th class="px-6 py-3.5 text-center">HSN</th>
                            <th class="px-6 py-3.5 text-center">Qty</th>
                            <th class="px-6 py-3.5 text-right">Unit Rate</th>
                            <th class="px-6 py-3.5 text-right">Taxable</th>
                            <th class="px-6 py-3.5 text-right">Total (Incl GST)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium">
                        @foreach($quotation->items as $idx => $item)
                        <tr class="hover:bg-slate-50/80 transition-all">
                            <td class="px-6 py-4 text-slate-400">{{ $idx + 1 }}</td>
                            <td class="px-6 py-4">
                                <p class="font-bold text-slate-900 text-sm">{{ $item->product_name_snapshot }}</p>
                                <p class="text-[11px] text-slate-400 font-mono mt-0.5">SKU: {{ $item->sku_snapshot }}</p>
                                @if($item->print_position_name)
                                    <div class="mt-1 inline-flex items-center gap-1 px-2 py-0.5 bg-sky-50 text-sky-700 text-[10px] rounded-md border border-sky-100 font-semibold mr-1">
                                        <span>Placement:</span> {{ $item->print_position_name }}
                                    </div>
                                @endif
                                @if($item->customization_setup_cost > 0 || $item->customization_unit_cost > 0)
                                    <div class="mt-1 inline-flex items-center gap-1 px-2 py-0.5 bg-emerald-50 text-emerald-700 text-[10px] rounded-md border border-emerald-100 font-semibold">
                                        <span>Branding:</span> Setup ₹{{ number_format($item->customization_setup_cost, 2) }} + ₹{{ number_format($item->customization_unit_cost, 2) }}/unit
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center font-mono text-slate-600">{{ $item->hsn_code }}</td>
                            <td class="px-6 py-4 text-center font-bold text-slate-800">{{ $item->quantity }}</td>
                            <td class="px-6 py-4 text-right text-slate-700">₹{{ number_format($item->unit_price, 2) }}</td>
                            <td class="px-6 py-4 text-right font-semibold text-slate-800">₹{{ number_format($item->taxable_amount, 2) }}</td>
                            <td class="px-6 py-4 text-right font-bold text-slate-900">₹{{ number_format($item->total_amount, 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Price Breakdown Summary -->
            <div class="p-6 bg-slate-50/60 border-t border-slate-100 flex flex-col sm:flex-row justify-between gap-6">
                <div class="text-xs text-slate-500 max-w-sm space-y-1.5">
                    @if($quotation->paymentMode || $quotation->dispatchMethod)
                        <div class="flex flex-wrap gap-3 pb-1 text-[11px] text-slate-700">
                            @if($quotation->paymentMode)
                                <span><strong>Payment Mode:</strong> {{ $quotation->paymentMode->name }}</span>
                            @endif
                            @if($quotation->dispatchMethod)
                                <span><strong>Dispatch:</strong> {{ $quotation->dispatchMethod->name }}</span>
                            @endif
                        </div>
                    @endif
                    <p class="font-bold text-slate-800">Commercial Terms:</p>
                    <p>{!! nl2br(e($quotation->terms_and_conditions_snapshot)) !!}</p>
                </div>

                <div class="w-full sm:w-72 space-y-2 text-xs">
                    <div class="flex justify-between text-slate-600">
                        <span>Taxable Amount</span>
                        <span class="font-semibold text-slate-800">₹{{ number_format($quotation->subtotal_amount, 2) }}</span>
                    </div>
                    @if($quotation->is_igst)
                    <div class="flex justify-between text-slate-600">
                        <span>IGST (18%)</span>
                        <span class="font-semibold text-slate-800">₹{{ number_format($quotation->tax_amount, 2) }}</span>
                    </div>
                    @else
                    <div class="flex justify-between text-slate-600">
                        <span>CGST (9%)</span>
                        <span class="font-semibold text-slate-800">₹{{ number_format($quotation->tax_amount / 2, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>SGST (9%)</span>
                        <span class="font-semibold text-slate-800">₹{{ number_format($quotation->tax_amount / 2, 2) }}</span>
                    </div>
                    @endif
                    <div class="pt-2 border-t border-slate-200 flex justify-between text-sm font-bold text-emerald-800">
                        <span>Grand Total</span>
                        <span>₹{{ number_format($quotation->total_amount, 2) }}</span>
                    </div>
                </div>
            </div>
        </div>

    </main>

    <!-- Accept Modal -->
    <div id="acceptModal" class="hidden fixed inset-0 bg-slate-900/50 flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-3xl p-6 max-w-md w-full space-y-4 shadow-xl">
            <div class="flex justify-between items-center border-b pb-3">
                <h3 class="font-bold text-slate-900 text-sm">Accept Commercial Quotation</h3>
                <button onclick="document.getElementById('acceptModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 font-bold">✕</button>
            </div>
            <form action="{{ route('public.quotation.accept', $quotation->acceptance_token) }}" method="POST" class="space-y-4">
                @csrf
                <p class="text-xs text-slate-500">
                    By confirming, you authorize {{ $quotation->company->name }} to proceed with proof mockup generation and order confirmation.
                </p>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Your Full Name (Signatory)</label>
                    <input type="text" name="signatory_name" required placeholder="e.g. Rahul Sharma"
                           class="w-full text-xs rounded-xl border-slate-300 focus:ring-emerald-500 focus:border-emerald-500 p-2.5 border">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="document.getElementById('acceptModal').classList.add('hidden')" 
                            class="px-4 py-2 bg-slate-100 text-slate-600 text-xs font-medium rounded-xl">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold rounded-xl shadow-sm">
                        Confirm & Accept
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reject / Edit Modal -->
    <div id="rejectModal" class="hidden fixed inset-0 bg-slate-900/50 flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-3xl p-6 max-w-md w-full space-y-4 shadow-xl">
            <div class="flex justify-between items-center border-b pb-3">
                <h3 class="font-bold text-slate-900 text-sm">Request Revision / Remarks</h3>
                <button onclick="document.getElementById('rejectModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 font-bold">✕</button>
            </div>
            <form action="{{ route('public.quotation.reject', $quotation->acceptance_token) }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Reason / Requested Changes</label>
                    <textarea name="reason" rows="3" required placeholder="e.g. Please revise quantities to 250 units or reduce setup cost..."
                              class="w-full text-xs rounded-xl border-slate-300 focus:ring-emerald-500 focus:border-emerald-500 p-2.5 border"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="document.getElementById('rejectModal').classList.add('hidden')" 
                            class="px-4 py-2 bg-slate-100 text-slate-600 text-xs font-medium rounded-xl">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2 bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold rounded-xl shadow-sm">
                        Submit Revision Request
                    </button>
                </div>
            </form>
        </div>
    </div>

</body>
</html>
