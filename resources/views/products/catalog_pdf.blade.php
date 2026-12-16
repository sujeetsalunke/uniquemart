<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $company->name ?? 'Unique World' }} - Product Catalog</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            color: #1e293b;
            margin: 0;
            padding: 20px;
            line-height: 1.4;
        }
        .header {
            border-bottom: 2px solid #0284c7;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .company-name {
            font-size: 18px;
            font-weight: bold;
            color: #0f172a;
        }
        .subtitle {
            font-size: 11px;
            color: #64748b;
            margin-top: 2px;
        }
        .category-title {
            background: #f1f5f9;
            padding: 6px 10px;
            font-size: 12px;
            font-weight: bold;
            color: #0f172a;
            margin-top: 16px;
            margin-bottom: 8px;
            border-left: 4px solid #0284c7;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        th {
            background: #f8fafc;
            border-bottom: 1px solid #cbd5e1;
            padding: 6px 8px;
            text-align: left;
            font-size: 10px;
            color: #475569;
            text-transform: uppercase;
        }
        td {
            border-bottom: 1px solid #e2e8f0;
            padding: 7px 8px;
            vertical-align: top;
        }
        .price {
            font-weight: bold;
            color: #0f172a;
            text-align: right;
            white-space: nowrap;
        }
        .sku {
            font-family: monospace;
            font-size: 10px;
            color: #0369a1;
        }
        .footer {
            margin-top: 24px;
            padding-top: 10px;
            border-top: 1px solid #cbd5e1;
            font-size: 9px;
            color: #64748b;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="company-name">{{ $company->name ?? 'Unique World Merchandise' }}</div>
        <div class="subtitle">
            B2B Corporate Gifting &amp; Uniforms Catalog • Generated on {{ now()->format('d M Y') }}
            @if(!empty($company?->phone)) • Phone: {{ $company->phone }} @endif
            @if(!empty($company?->email)) • Email: {{ $company->email }} @endif
        </div>
    </div>

    @forelse($groupedProducts as $categoryName => $items)
        <div class="category-title">{{ $categoryName }} ({{ count($items) }})</div>
        <table>
            <thead>
                <tr>
                    <th style="width: 18%;">SKU</th>
                    <th style="width: 38%;">Product &amp; Specs</th>
                    <th style="width: 14%;">MOQ / UOM</th>
                    <th style="width: 12%;">GST / HSN</th>
                    <th style="width: 18%; text-align: right;">Base Price (₹)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $prod)
                    <tr>
                        <td class="sku">{{ $prod->sku }}</td>
                        <td>
                            <strong>{{ $prod->name }}</strong>
                            @if($prod->short_description)
                                <div style="color: #64748b; font-size: 10px; margin-top: 2px;">{{ $prod->short_description }}</div>
                            @endif
                            @if($prod->variants->count() > 0)
                                <div style="color: #475569; font-size: 9px; margin-top: 2px;">
                                    Variants: {{ $prod->variants->map(fn($v) => trim(($v->color ?? '').' '.($v->size ?? '')))->filter()->implode(', ') }}
                                </div>
                            @endif
                        </td>
                        <td>{{ $prod->moq }} {{ $prod->uom ?? 'PCS' }}</td>
                        <td>{{ (float) $prod->gst_rate }}% <br><span style="color:#64748b;font-size:9px;">HSN {{ $prod->hsn_code ?: '—' }}</span></td>
                        <td class="price">₹{{ number_format((float) $prod->selling_price, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @empty
        <p style="color: #64748b; text-align: center; padding: 30px;">No active products available in catalog.</p>
    @endforelse

    <div class="footer">
        Prices are indicative B2B base rates (excluding GST &amp; custom branding setup unless specified). Bulk tier discounts apply on higher MOQs.
    </div>
</body>
</html>
