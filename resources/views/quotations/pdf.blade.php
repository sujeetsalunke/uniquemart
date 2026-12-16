<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Quotation {{ $quotation->quotation_number }}</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            color: #1e293b;
            margin: 0;
            padding: 20px;
            line-height: 1.4;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            vertical-align: top;
        }
        .company-name {
            font-size: 18px;
            font-weight: bold;
            color: #047857; /* emerald-700 */
            margin-bottom: 4px;
        }
        .quote-title {
            font-size: 22px;
            font-weight: bold;
            color: #0f172a;
            text-align: right;
            margin-bottom: 6px;
        }
        .meta-box {
            text-align: right;
            font-size: 10px;
            color: #475569;
        }
        .divider {
            border-top: 2px solid #047857;
            margin: 15px 0;
        }
        .section-title {
            font-size: 11px;
            font-weight: bold;
            color: #047857;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 2px;
        }
        .client-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 10px;
        }
        .items-table {
            margin-top: 15px;
            border: 1px solid #cbd5e1;
        }
        .items-table th {
            background-color: #047857;
            color: #ffffff;
            font-size: 9px;
            text-transform: uppercase;
            padding: 6px 4px;
            border: 1px solid #047857;
            text-align: left;
        }
        .items-table td {
            padding: 6px 4px;
            border: 1px solid #e2e8f0;
            font-size: 9.5px;
            vertical-align: top;
        }
        .items-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .totals-table {
            margin-top: 10px;
            width: 45%;
            margin-left: auto;
            border: 1px solid #cbd5e1;
        }
        .totals-table td {
            padding: 5px 8px;
            font-size: 10px;
            border: 1px solid #e2e8f0;
        }
        .grand-total {
            background-color: #ecfdf5; /* emerald-50 */
            color: #047857;
            font-size: 12px;
            font-weight: bold;
            border-top: 2px solid #047857 !important;
        }
        .bank-box {
            background-color: #f0fdf4;
            border: 1px dashed #059669;
            border-radius: 6px;
            padding: 10px;
            font-size: 9.5px;
            margin-top: 15px;
        }
        .terms-box {
            margin-top: 15px;
            font-size: 9.5px;
            color: #334155;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 10px;
        }
        .footer-note {
            margin-top: 30px;
            text-align: center;
            font-size: 9px;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
            padding-top: 8px;
        }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            font-size: 8px;
            font-weight: bold;
            border-radius: 4px;
            background-color: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
        }
    </style>
</head>
<body>

    <!-- Header Section -->
    <table class="header-table">
        <tr>
            <td style="width: 55%;">
                @if(file_exists(public_path('images/unique-world-logo.jpg')))
                    <img src="{{ public_path('images/unique-world-logo.jpg') }}" style="max-height: 48px; max-width: 190px; margin-bottom: 6px;" alt="Unique World">
                @else
                    <div class="company-name">{{ $quotation->company->trade_name ?: 'UNIQUE WORLD' }}</div>
                @endif
                <div>{{ $quotation->company->address ?: 'Corporate Gifting & Merchandise Studio' }}</div>
                <div>{{ $quotation->company->city ?: 'Mumbai' }} - {{ $quotation->company->pincode ?: '400093' }}, Maharashtra (State Code: {{ $quotation->company->state_code ?: '27' }})</div>
                <div><strong>GSTIN:</strong> {{ $quotation->company->gstin ?: '27AAAAU1234A1Z5' }} | <strong>PAN:</strong> {{ $quotation->company->pan_number ?: 'AAAAU1234A' }}</div>
                <div><strong>Email:</strong> {{ $quotation->company->email }} | <strong>Phone:</strong> {{ $quotation->company->phone }}</div>
            </td>
            <td style="width: 45%;">
                <div class="quote-title">PROFORMA QUOTATION</div>
                <div class="meta-box">
                    <div><strong>Quote No:</strong> <span style="font-family: monospace; font-size: 12px; color: #0284C7; font-weight: bold;">{{ $quotation->quotation_number }}</span></div>
                    <div><strong>Revision:</strong> Version {{ $quotation->version_number }}</div>
                    <div><strong>Date:</strong> {{ $quotation->created_at ? $quotation->created_at->format('d M Y') : date('d M Y') }}</div>
                    <div><strong>Valid Until:</strong> {{ \Carbon\Carbon::parse($quotation->valid_until)->format('d M Y') }}</div>
                    <div><strong>Prepared By:</strong> {{ $quotation->createdBy?->name ?? 'Sales Executive' }}</div>
                </div>
            </td>
        </tr>
    </table>

    <!-- Unique World Signature 4-Color Stripe -->
    <table style="width: 100%; border-collapse: collapse; margin: 12px 0 15px 0;">
        <tr>
            <td style="background-color: #0284C7; height: 3px; width: 25%; padding: 0;"></td>
            <td style="background-color: #DC2626; height: 3px; width: 25%; padding: 0;"></td>
            <td style="background-color: #16A34A; height: 3px; width: 25%; padding: 0;"></td>
            <td style="background-color: #F59E0B; height: 3px; width: 25%; padding: 0;"></td>
        </tr>
    </table>

    <!-- Client Details & Place of Supply -->
    <table style="margin-bottom: 10px;">
        <tr>
            <td style="width: 60%; padding-right: 15px;">
                <div class="section-title">Quotation Prepared For</div>
                <div class="client-box">
                    <div style="font-size: 13px; font-weight: bold; color: #0f172a;">
                        {{ $quotation->customer?->company_name ?: ($quotation->lead?->company_name ?: $quotation->lead?->contact_name) }}
                    </div>
                    <div><strong>Attn:</strong> {{ $quotation->customer?->contact_person ?: $quotation->lead?->contact_name }}</div>
                    <div><strong>Phone:</strong> {{ $quotation->customer?->phone ?: $quotation->lead?->phone }}</div>
                    @if($quotation->customer?->email || $quotation->lead?->email)
                        <div><strong>Email:</strong> {{ $quotation->customer?->email ?: $quotation->lead?->email }}</div>
                    @endif
                    @if($quotation->customer?->billing_address)
                        <div><strong>Address:</strong> {{ $quotation->customer->billing_address }}</div>
                    @endif
                    @if($quotation->customer?->gstin)
                        <div><strong>Client GSTIN:</strong> {{ $quotation->customer->gstin }}</div>
                    @endif
                </div>
            </td>
            <td style="width: 40%;">
                <div class="section-title">Tax & Supply Classification</div>
                <div class="client-box">
                    <div><strong>Place of Supply:</strong> State Code {{ $quotation->customer?->state_code ?: ($quotation->lead?->state_code ?: '27') }}</div>
                    <div>
                        <strong>GST Type:</strong> 
                        @if($quotation->is_igst)
                            <span class="badge" style="background-color: #eff6ff; color: #1d4ed8; border-color: #bfdbfe;">Inter-State (IGST 18%)</span>
                        @else
                            <span class="badge">Intra-State (CGST 9% + SGST 9%)</span>
                        @endif
                    </div>
                    <div><strong>Payment Terms:</strong> {{ $quotation->paymentMode?->name ?: '50% Advance with PO, 50% Before Dispatch' }}</div>
                    <div><strong>Dispatch Method:</strong> {{ $quotation->dispatchMethod?->name ?: 'Standard Commercial Transport / Courier' }}</div>
                </div>
            </td>
        </tr>
    </table>

    <!-- Line Items Table -->
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 4%;" class="text-center">#</th>
                <th style="width: 32%;">Item Description & Customization</th>
                <th style="width: 9%;" class="text-center">HSN</th>
                <th style="width: 7%;" class="text-center">Qty</th>
                <th style="width: 10%;" class="text-right">Rate (₹)</th>
                <th style="width: 11%;" class="text-right">Branding (₹)</th>
                <th style="width: 7%;" class="text-center">Disc%</th>
                <th style="width: 10%;" class="text-right">Taxable (₹)</th>
                <th style="width: 10%;" class="text-right">Total (₹)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($quotation->items as $index => $item)
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td>
                    <div class="font-bold">{{ $item->product_name_snapshot }}</div>
                    <div style="font-size: 8px; color: #64748b;">SKU: {{ $item->sku_snapshot }}</div>
                    @if($item->print_position_name)
                        <div style="font-size: 8px; color: #0284c7; font-weight: bold;">
                            Placement: {{ $item->print_position_name }}
                        </div>
                    @endif
                    @if($item->customization_setup_cost > 0 || $item->customization_unit_cost > 0)
                        <div style="font-size: 8px; color: #047857;">
                            + Branding: Setup ₹{{ number_format($item->customization_setup_cost, 2) }} + ₹{{ number_format($item->customization_unit_cost, 2) }}/unit
                        </div>
                    @endif
                </td>
                <td class="text-center font-bold">{{ $item->hsn_code }}</td>
                <td class="text-center font-bold">{{ $item->quantity }}</td>
                <td class="text-right">{{ number_format($item->unit_price, 2) }}</td>
                <td class="text-right">{{ number_format(($item->customization_setup_cost + ($item->customization_unit_cost * $item->quantity)), 2) }}</td>
                <td class="text-center">{{ $item->discount_percent > 0 ? $item->discount_percent . '%' : '-' }}</td>
                <td class="text-right font-bold">{{ number_format($item->taxable_amount ?: ($item->quantity * $item->unit_price), 2) }}</td>
                <td class="text-right font-bold">{{ number_format($item->total_amount, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <!-- Totals Table -->
    <table class="totals-table">
        <tr>
            <td>Taxable Subtotal</td>
            <td class="text-right font-bold">₹{{ number_format($quotation->subtotal_amount, 2) }}</td>
        </tr>
        @if($quotation->is_igst)
        <tr>
            <td>Integrated GST (IGST)</td>
            <td class="text-right">₹{{ number_format($quotation->tax_amount, 2) }}</td>
        </tr>
        @else
        <tr>
            <td>Central GST (CGST @ 9%)</td>
            <td class="text-right">₹{{ number_format($quotation->tax_amount / 2, 2) }}</td>
        </tr>
        <tr>
            <td>State GST (SGST @ 9%)</td>
            <td class="text-right">₹{{ number_format($quotation->tax_amount / 2, 2) }}</td>
        </tr>
        @endif
        @if($quotation->round_off_amount != 0)
        <tr>
            <td>Round Off</td>
            <td class="text-right">₹{{ number_format($quotation->round_off_amount, 2) }}</td>
        </tr>
        @endif
        <tr class="grand-total">
            <td>Grand Total</td>
            <td class="text-right">₹{{ number_format($quotation->total_amount, 2) }}</td>
        </tr>
    </table>

    <table style="width: 100%; margin-top: 10px;">
        <tr>
            <!-- Bank Details -->
            <td style="width: 55%; vertical-align: top; padding-right: 15px;">
                <div class="bank-box">
                    <div style="font-weight: bold; color: #047857; text-transform: uppercase; margin-bottom: 4px;">
                        🏦 Bank Payment Details for NEFT / RTGS
                    </div>
                    <div><strong>Bank Name:</strong> {{ $bankAccount?->bank_name ?: ($quotation->company->bank_name ?: 'HDFC Bank Ltd') }}</div>
                    <div><strong>Account No:</strong> {{ $bankAccount?->account_number ?: ($quotation->company->bank_account_no ?: '50200012345678') }}</div>
                    <div><strong>IFSC Code:</strong> {{ $bankAccount?->ifsc_code ?: ($quotation->company->bank_ifsc ?: 'HDFC0000123') }}</div>
                    <div><strong>Branch:</strong> {{ $bankAccount?->branch_name ?: ($quotation->company->bank_branch ?: 'Andheri East, Mumbai') }}</div>
                    @if($bankAccount?->upi_id || $quotation->company->upi_id)
                        <div><strong>UPI ID:</strong> {{ $bankAccount?->upi_id ?: $quotation->company->upi_id }}</div>
                    @endif
                </div>
            </td>
            <!-- Signatory Seal Block -->
            <td style="width: 45%; vertical-align: bottom; text-align: right;">
                <div style="font-size: 10px; color: #475569; margin-bottom: 45px;">
                    For <strong>{{ $quotation->company->name }}</strong>
                </div>
                <div style="font-size: 10px; font-weight: bold; color: #0f172a; border-top: 1px dashed #94a3b8; display: inline-block; padding-top: 4px; min-width: 160px; text-align: center;">
                    {{ $quotation->company->authorized_signatory_name ?: 'Authorized Signatory' }}
                </div>
            </td>
        </tr>
    </table>

    <!-- Terms and Conditions -->
    <div class="terms-box">
        <div style="font-weight: bold; margin-bottom: 3px; color: #0f172a;">Commercial Terms & Conditions:</div>
        <div>{!! nl2br(e($quotation->terms_and_conditions_snapshot)) !!}</div>
    </div>

    <div class="footer-note">
        This is a computer-generated Proforma Quotation and does not require physical signature unless requested.
        Generated on {{ now()->format('d M Y, h:i A') }} • Unique Merchandise ERP
    </div>

</body>
</html>
