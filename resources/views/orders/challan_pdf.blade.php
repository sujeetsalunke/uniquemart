<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Delivery Challan {{ $dispatch->challan_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #1e293b; font-size: 11px; line-height: 1.45; margin: 0; padding: 24px; }
        .stripe { height: 5px; width: 100%; margin-bottom: 16px; background: #0284c7; }
        .header-table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .title { font-size: 20px; font-weight: bold; color: #0f172a; margin: 0; }
        .subtitle { font-size: 10px; color: #64748b; text-transform: uppercase; letter-spacing: 1px; }
        .box { border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px 12px; background: #f8fafc; }
        .items-table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        .items-table th { background: #0f172a; color: #ffffff; padding: 8px 10px; text-align: left; font-size: 10px; text-transform: uppercase; }
        .items-table td { border-bottom: 1px solid #e2e8f0; padding: 8px 10px; vertical-align: top; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .footer { margin-top: 32px; width: 100%; border-collapse: collapse; }
    </style>
</head>
<body>
    <div class="stripe"></div>

    <table class="header-table">
        <tr>
            <td style="width: 58%; vertical-align: top;">
                <p class="subtitle">Official Delivery Challan ({{ strtoupper($dispatch->dispatch_type) }})</p>
                <h1 class="title">{{ $order->company?->trade_name ?: $order->company?->name }}</h1>
                <p style="margin: 4px 0 0; color: #475569;">
                    {{ $order->company?->address }} {{ $order->company?->city }} {{ $order->company?->pincode }}<br>
                    GSTIN: <strong>{{ $order->company?->gstin ?: 'N/A' }}</strong> | Phone: {{ $order->company?->phone }}
                </p>
            </td>
            <td style="width: 42%; vertical-align: top; text-align: right;">
                <div class="box" style="text-align: left;">
                    <div><strong>Challan No:</strong> {{ $dispatch->challan_number }}</div>
                    <div><strong>Dispatch Date:</strong> {{ \Carbon\Carbon::parse($dispatch->dispatch_date)->format('d M Y') }}</div>
                    <div><strong>Order Ref:</strong> {{ $order->order_number }}</div>
                    <div><strong>Client PO:</strong> {{ $order->po_number ?: 'Direct Order' }}</div>
                </div>
            </td>
        </tr>
    </table>

    <table class="header-table">
        <tr>
            <td style="width: 52%; vertical-align: top; padding-right: 10px;">
                <div class="box">
                    <div class="subtitle" style="margin-bottom: 4px;">Consignee / Deliver To</div>
                    <strong>{{ $order->customer?->company_name }}</strong><br>
                    Attn: {{ $order->customer?->contact_person }} ({{ $order->customer?->phone }})<br>
                    {{ $order->delivery_address ?: $order->customer?->shipping_address ?: $order->customer?->billing_address }}<br>
                    {{ $order->delivery_city ?: $order->customer?->city }} {{ $order->delivery_pincode ?: $order->customer?->pincode }}<br>
                    GSTIN: {{ $order->customer?->gstin ?: 'Unregistered' }}
                </div>
            </td>
            <td style="width: 48%; vertical-align: top;">
                <div class="box">
                    <div class="subtitle" style="margin-bottom: 4px;">Logistics & Packing Info</div>
                    <div><strong>Courier / Mode:</strong> {{ $dispatch->courier_name }} {{ $dispatch->dispatchMethod ? '(' . $dispatch->dispatchMethod->name . ')' : '' }}</div>
                    <div><strong>Tracking / LR No:</strong> {{ $dispatch->tracking_number ?: 'N/A' }}</div>
                    <div><strong>Boxes & Weight:</strong> {{ $dispatch->boxes_count }} Box(es) {{ $dispatch->total_weight_kg ? '• ' . $dispatch->total_weight_kg . ' kg' : '' }}</div>
                    <div><strong>Packaging:</strong> {{ $dispatch->packagingType?->name ?: 'Standard Carton' }}</div>
                    @if($dispatch->warehouse)
                        <div><strong>Dispatched From:</strong> {{ $dispatch->warehouse->name }}</div>
                    @endif
                </div>
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 6%;">#</th>
                <th style="width: 52%;">Item Description & Branding</th>
                <th style="width: 14%;" class="text-center">HSN</th>
                <th style="width: 14%;" class="text-center">Quantity</th>
                <th style="width: 14%;" class="text-center">UOM</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $idx => $item)
            <tr>
                <td>{{ $idx + 1 }}</td>
                <td>
                    <strong>{{ $item->product_name_snapshot }}</strong><br>
                    <span style="color: #64748b; font-size: 10px;">SKU: {{ $item->sku_snapshot }}</span>
                    @if($item->print_position_name)
                        <br><span style="color: #0284c7; font-size: 10px;">Branding Placement: {{ $item->print_position_name }}</span>
                    @endif
                </td>
                <td class="text-center">{{ $item->hsn_code ?: '-' }}</td>
                <td class="text-center"><strong>{{ $item->quantity }}</strong></td>
                <td class="text-center">{{ $item->uom ?: 'PCS' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    @if($dispatch->notes)
        <div class="box" style="margin-top: 14px;">
            <strong>Dispatch Notes:</strong> {{ $dispatch->notes }}
        </div>
    @endif

    <table class="footer">
        <tr>
            <td style="width: 55%; vertical-align: bottom;">
                <p style="margin: 0; color: #64748b;">Receiver's Signature & Stamp</p>
                <div style="height: 36px; border-bottom: 1px dashed #94a3b8; width: 200px;"></div>
            </td>
            <td style="width: 45%; text-align: right; vertical-align: bottom;">
                <p style="margin: 0;">For <strong>{{ $order->company?->name }}</strong></p>
                <div style="height: 36px;"></div>
                <p style="margin: 0; color: #64748b;">Authorized Signatory</p>
            </td>
        </tr>
    </table>
</body>
</html>
