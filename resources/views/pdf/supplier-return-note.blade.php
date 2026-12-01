@extends('pdf.layout')

@section('title', __('supplier_return.print.title').' '.$supplierReturn->number)

@section('content')
    <div class="header">
        <div>
            <h1>{{ __('supplier_return.print.title') }}</h1>
            <div class="company">
                <strong>{{ config('app.name') }}</strong><br>
                {{ $supplierReturn->warehouse?->branch?->name }}
            </div>
        </div>
        <div class="meta">
            <div><strong>{{ __('supplier_return.fields.number') }}:</strong> {{ $supplierReturn->number }}</div>
            <div><strong>{{ __('supplier_return.print.supplier') }}:</strong> {{ $supplierReturn->supplier?->name }}</div>
            <div><strong>{{ __('supplier_return.print.warehouse') }}:</strong> {{ $supplierReturn->warehouse?->name }}</div>
            <div><strong>{{ __('supplier_return.print.date') }}:</strong> {{ $supplierReturn->created_at?->format('Y-m-d') }}</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>{{ __('supplier_return.fields.sku') }}</th>
                <th>{{ __('supplier_return.fields.product') }}</th>
                <th class="num">{{ __('supplier_return.fields.quantity') }}</th>
                <th class="num">{{ __('supplier_return.fields.unit_cost') }}</th>
                <th class="num">{{ __('supplier_return.fields.total_value') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($supplierReturn->items as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $item->variant?->sku }}</td>
                    <td>{{ $item->variant?->product?->name }}</td>
                    <td class="num">{{ $item->quantity }}</td>
                    <td class="num">{{ number_format((float) $item->unit_cost, 2) }}</td>
                    <td class="num">{{ number_format((float) $item->quantity * (float) $item->unit_cost, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td>{{ __('supplier_return.fields.total_value') }}</td>
            <td class="num">{{ number_format((float) $supplierReturn->total_value, 2) }}</td>
        </tr>
        @if ($supplierReturn->credit_amount !== null)
            <tr>
                <td>{{ __('supplier_return.fields.credit_amount') }}</td>
                <td class="num">{{ number_format((float) $supplierReturn->credit_amount, 2) }}</td>
            </tr>
        @endif
    </table>

    @if (filled($supplierReturn->reason))
        <h2>{{ __('supplier_return.fields.reason') }}</h2>
        <p>{{ $supplierReturn->reason }}</p>
    @endif

    <div class="signatures">
        <div class="signature">{{ __('supplier_return.fields.created_by') }}<br>{{ $supplierReturn->createdBy?->name }}</div>
        <div class="signature">{{ __('supplier_return.print.signature') }}</div>
    </div>
@endsection
