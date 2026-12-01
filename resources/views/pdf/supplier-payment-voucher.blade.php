@extends('pdf.layout')

@section('title', __('supplier_payment.print.title').' '.$payment->number)

@section('content')
    <div class="header">
        <div>
            <h1>{{ __('supplier_payment.print.title') }}</h1>
            <div class="company"><strong>{{ config('app.name') }}</strong></div>
        </div>
        <div class="meta">
            <div><strong>{{ __('supplier_payment.fields.number') }}:</strong> {{ $payment->number }}</div>
            <div><strong>{{ __('supplier_payment.print.date') }}:</strong> {{ $payment->paid_at?->format('Y-m-d') }}</div>
        </div>
    </div>

    <table>
        <tr>
            <th>{{ __('supplier_payment.print.supplier') }}</th>
            <td>{{ $payment->supplier?->name }}</td>
            <th>{{ __('supplier_payment.print.method') }}</th>
            <td>{{ $payment->paymentMethod?->name }}</td>
        </tr>
        <tr>
            <th>{{ __('supplier_payment.print.amount') }}</th>
            <td>{{ number_format((float) $payment->amount, 2) }}</td>
            <th>{{ __('supplier_payment.print.reference') }}</th>
            <td>{{ $payment->reference ?? '—' }}</td>
        </tr>
    </table>

    <h2>{{ __('supplier_payment.sections.allocations') }}</h2>
    <table>
        <thead>
            <tr>
                <th>{{ __('supplier_payment.fields.invoice') }}</th>
                <th class="num">{{ __('supplier_payment.fields.allocation_amount') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($payment->allocations as $allocation)
                <tr>
                    <td>{{ $allocation->invoice?->number }} — {{ $allocation->invoice?->supplier_invoice_number }}</td>
                    <td class="num">{{ number_format((float) $allocation->amount, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="2" class="muted">{{ __('common.none') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="signatures">
        <div class="signature">{{ __('supplier_payment.fields.created_by') }}<br>{{ $payment->createdBy?->name }}</div>
        <div class="signature">{{ __('supplier_payment.print.signature') }}</div>
    </div>
@endsection
