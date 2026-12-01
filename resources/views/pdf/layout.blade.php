<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>@yield('title', config('app.name'))</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 18px; font-family: "Segoe UI", Tahoma, Arial, sans-serif; font-size: 12px; color: #111827; }
        h1 { font-size: 20px; margin: 0 0 2px; }
        h2 { font-size: 14px; margin: 18px 0 8px; border-bottom: 1px solid #d1d5db; padding-bottom: 4px; }
        .muted { color: #6b7280; }
        .header { display: flex; justify-content: space-between; gap: 24px; border-bottom: 2px solid #111827; padding-bottom: 12px; }
        .company { font-size: 11px; line-height: 1.6; }
        .meta { text-align: end; font-size: 11px; line-height: 1.6; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #d1d5db; padding: 6px 8px; text-align: start; vertical-align: top; }
        th { background: #f3f4f6; font-size: 11px; text-transform: uppercase; letter-spacing: .03em; }
        td.num, th.num { text-align: end; }
        .totals { margin-top: 12px; width: 45%; margin-inline-start: auto; }
        .totals td { border: 0; padding: 4px 8px; }
        .totals tr:last-child td { border-top: 1px solid #111827; font-weight: 700; }
        .signatures { display: flex; justify-content: space-between; gap: 24px; margin-top: 48px; }
        .signature { flex: 1; border-top: 1px solid #111827; padding-top: 6px; text-align: center; font-size: 11px; }
        .footer { margin-top: 28px; font-size: 10px; color: #6b7280; text-align: center; }
        .badge { display: inline-block; border: 1px solid #111827; border-radius: 10px; padding: 1px 8px; font-size: 10px; }
    </style>
</head>
<body>
@yield('content')
<div class="footer">{{ config('app.name') }} — {{ now()->format('Y-m-d H:i') }}</div>
</body>
</html>
