@extends('pdf.layout')

@section('title', __('shift.fields.counted_cash'))

@section('content')
    <div class="header">
        <div>
            <h1>Z-Report</h1>
            <div class="company">
                <strong>{{ config('app.name') }}</strong><br>
                {{ $shift->register?->branch?->name }} — {{ $shift->register?->name }}
            </div>
        </div>
        <div class="meta">
            <div><strong>{{ __('shift.fields.opened_at') }}:</strong> {{ $shift->opened_at?->format('Y-m-d H:i') }}</div>
            <div><strong>{{ __('shift.fields.closed_at') }}:</strong> {{ $shift->closed_at?->format('Y-m-d H:i') }}</div>
            <div><strong>{{ __('dashboard.columns.cashier') }}:</strong> {{ $shift->user?->name }}</div>
        </div>
    </div>

    <table class="totals" style="width: 60%; margin-inline: 0;">
        <tr><td>{{ __('shift.fields.opening_cash') }}</td><td class="num">{{ number_format((float) $shift->opening_cash, 2) }}</td></tr>
        <tr><td>{{ __('shift.fields.expected_cash') }}</td><td class="num">{{ number_format((float) $shift->expected_cash, 2) }}</td></tr>
        <tr><td>{{ __('shift.fields.counted_cash') }}</td><td class="num">{{ number_format((float) $shift->counted_cash, 2) }}</td></tr>
        <tr><td>{{ __('shift.fields.difference') }}</td><td class="num">{{ number_format((float) $shift->difference, 2) }}</td></tr>
    </table>

    <div class="signatures">
        <div class="signature">{{ __('dashboard.columns.cashier') }}<br>{{ $shift->user?->name }}</div>
        <div class="signature">{{ __('stocktake.print.signature') }}</div>
    </div>
@endsection
