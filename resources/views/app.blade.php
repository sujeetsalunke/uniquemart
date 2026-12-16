<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title inertia>{{ config('app.name', 'Unique World — B2B Merchandise CRM') }}</title>
    <link rel="icon" type="image/png" href="/images/unique-world-icon.png">

    <!-- Fonts: Inter, Plus Jakarta Sans, JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

    @php
        $companyId = auth()->user()?->company_id;
        $themeSettings = $companyId ? \App\Models\Setting::where('company_id', $companyId)->where('key', 'like', 'theme_%')->pluck('value', 'key') : [];
        $primaryColor = $themeSettings['theme_primary_color'] ?? '#0284C7';
        $accentColor = $themeSettings['theme_accent_color'] ?? '#DC2626';
        $successColor = $themeSettings['theme_success_color'] ?? '#16A34A';
        $warningColor = $themeSettings['theme_warning_color'] ?? '#F59E0B';
    @endphp
    <style id="unique-theme-vars">
        :root {
            --color-brand-primary: {{ $primaryColor }};
            --color-primary: {{ $primaryColor }};
            --color-accent: {{ $accentColor }};
            --color-success: {{ $successColor }};
            --color-warning: {{ $warningColor }};

            --theme-500: {{ $primaryColor }};
            --theme-600: {{ $primaryColor }};
            --theme-700: {{ $primaryColor }};
            --color-emerald-500: {{ $primaryColor }};
            --color-emerald-600: {{ $primaryColor }};
            --color-emerald-700: {{ $primaryColor }};
            --color-teal-500: {{ $primaryColor }};
            --color-teal-600: {{ $primaryColor }};
        }
    </style>

    <!-- Scripts and Styles -->
    @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
    @inertiaHead
</head>
<body class="font-sans antialiased h-full text-slate-900 bg-slate-50 selection:bg-emerald-500 selection:text-white">
    @inertia
</body>
</html>
