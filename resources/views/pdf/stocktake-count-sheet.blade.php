@extends('pdf.layout')

@section('title', __('stocktake.print.title').' '.$stocktake->number)

@section('content')
    <div class="header">
        <div>
            <h1>{{ __('stocktake.print.title') }}</h1>
            <div class="company">
                <strong>{{ config('app.name') }}</strong><br>
                {{ $stocktake->warehouse?->branch?->name }}
            </div>
        </div>
        <div class="meta">
            <div><strong>{{ __('stocktake.fields.number') }}:</strong> {{ $stocktake->number }}</div>
            <div><strong>{{ __('stocktake.print.warehouse') }}:</strong> {{ $stocktake->warehouse?->name }}</div>
            <div><strong>{{ __('stocktake.print.date') }}:</strong> {{ $stocktake->started_at?->format('Y-m-d') ?? now()->format('Y-m-d') }}</div>
            <div><strong>{{ __('stocktake.fields.type') }}:</strong> {{ __('stocktake.types.'.$stocktake->type->value) }}</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>{{ __('stocktake.fields.sku') }}</th>
                <th>{{ __('stocktake.fields.product') }}</th>
                <th>{{ __('stocktake.fields.variant') }}</th>
                <th class="num">{{ __('stocktake.fields.system_quantity') }}</th>
                <th class="num">{{ __('stocktake.fields.counted_quantity') }}</th>
                <th>{{ __('stocktake.print.signature') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($stocktake->items as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $item->variant?->sku }}</td>
                    <td>{{ $item->variant?->product?->name }}</td>
                    <td>{{ $item->variant?->color?->name }} / {{ $item->variant?->size?->name }}</td>
                    <td class="num">{{ $item->system_quantity }}</td>
                    <td class="num">{{ $item->counted_quantity }}</td>
                    <td style="height: 22px;"></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="signatures">
        <div class="signature">{{ __('stocktake.print.counted_by') }}<br>{{ $stocktake->createdBy?->name }}</div>
        <div class="signature">{{ __('stocktake.print.signature') }}</div>
    </div>
@endsection
