@extends('pdf.layout')

@section('title', __('transfer.print.title').' '.$transfer->number)

@section('content')
    <div class="header">
        <div>
            <h1>{{ __('transfer.print.title') }}</h1>
            <div class="company">
                <strong>{{ config('app.name') }}</strong><br>
                {{ $transfer->fromWarehouse?->branch?->name }}
            </div>
        </div>
        <div class="meta">
            <div><strong>{{ __('transfer.fields.number') }}:</strong> {{ $transfer->number }}</div>
            <div><strong>{{ __('transfer.fields.status') }}:</strong> <span class="badge">{{ $transfer->status->getLabel() }}</span></div>
            <div><strong>{{ __('transfer.print.date') }}:</strong> {{ $transfer->created_at?->format('Y-m-d') }}</div>
        </div>
    </div>

    <table>
        <tr>
            <th>{{ __('transfer.print.from') }}</th>
            <td>{{ $transfer->fromWarehouse?->name }} ({{ $transfer->fromWarehouse?->code }})</td>
            <th>{{ __('transfer.print.to') }}</th>
            <td>{{ $transfer->toWarehouse?->name }} ({{ $transfer->toWarehouse?->code }})</td>
        </tr>
    </table>

    <h2>{{ __('transfer.sections.items') }}</h2>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>{{ __('transfer.fields.sku') }}</th>
                <th>{{ __('transfer.fields.product') }}</th>
                <th class="num">{{ __('transfer.fields.quantity_requested') }}</th>
                <th class="num">{{ __('transfer.fields.quantity_sent') }}</th>
                <th class="num">{{ __('transfer.fields.quantity_received') }}</th>
                <th class="num">{{ __('transfer.fields.quantity_damaged') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($transfer->items as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $item->variant?->sku }}</td>
                    <td>{{ $item->variant?->product?->name }}</td>
                    <td class="num">{{ $item->quantity_requested }}</td>
                    <td class="num">{{ $item->quantity_sent }}</td>
                    <td class="num">{{ $item->quantity_received }}</td>
                    <td class="num">{{ $item->quantity_damaged }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if (filled($transfer->notes))
        <h2>{{ __('transfer.sections.notes') }}</h2>
        <p>{!! nl2br(e($transfer->notes)) !!}</p>
    @endif

    <div class="signatures">
        <div class="signature">{{ __('transfer.print.sent_by') }}<br>{{ $transfer->sentBy?->name }}</div>
        <div class="signature">{{ __('transfer.print.received_by') }}<br>{{ $transfer->receivedBy?->name }}</div>
    </div>
@endsection
