<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Quotation {{ $quotationNumber }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;background-color:#f1f5f9;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background-color:#ffffff;border:1px solid #dbe3ee;">
                    <tr>
                        <td style="padding:24px 28px;background-color:#12335a;color:#ffffff;">
                            <div style="font-size:21px;font-weight:bold;line-height:1.3;">{{ $companyName }}</div>
                            <div style="padding-top:8px;font-size:12px;letter-spacing:1px;color:#cbdcf0;">QUOTATION</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px 28px 8px;border-bottom:1px solid #e2e8f0;">
                            <div style="font-size:12px;color:#64748b;">Quotation number</div>
                            <div style="padding-top:4px;font-size:19px;font-weight:bold;color:#12335a;">{{ $quotationNumber }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:18px 28px;font-size:15px;line-height:1.6;color:#1e293b;">
                            @if($isHtml)
                                {!! $bodyHtml !!}
                            @else
                                {!! nl2br(e($bodyHtml)) !!}
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:14px 28px;background-color:#eaf2fb;border-top:1px solid #dbe3ee;font-size:13px;color:#334155;">
                            The quotation PDF is attached to this email.
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 28px;font-size:12px;color:#64748b;">{{ $companyName }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
