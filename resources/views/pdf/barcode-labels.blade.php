@extends('pdf.layout')

@section('title', __('tools.barcode.plural'))

@section('content')
    <style>
        @page { margin: 8mm; }
        body { padding: 0; }
        .label-grid { display: grid; grid-template-columns: repeat(2, 50mm); gap: 3mm; align-content: start; }
        .label { width: 50mm; height: 25mm; border: 1px dashed #9ca3af; padding: 1.5mm 2mm; display: flex; flex-direction: column; justify-content: space-between; overflow: hidden; page-break-inside: avoid; }
        .label .name { font-size: 6.5pt; font-weight: 700; line-height: 1.15; max-height: 2.6em; overflow: hidden; }
        .label .barcode { width: 100%; height: 9mm; display: flex; align-items: center; justify-content: center; }
        .label .barcode svg { width: 100%; height: 100%; }
        .label .meta { display: flex; justify-content: space-between; align-items: end; font-size: 6.5pt; line-height: 1.1; }
        .label .sku { font-family: monospace; }
        .label .price { font-weight: 700; font-size: 8pt; }
    </style>

    <div class="label-grid">
        @foreach ($lines as $line)
            @for ($copy = 0; $copy < (int) $line['quantity']; $copy++)
                @php($variant = $line['variant'])
                <div class="label">
                    @if ($showName)
                        <div class="name">{{ $variant->product?->name }}</div>
                    @endif
                    <div class="barcode">{!! \App\Support\Barcode\Code128::svg((string) ($variant->primaryBarcode?->code ?? $variant->sku)) !!}</div>
                    <div class="meta">
                        <span class="sku">{{ $variant->sku }}</span>
                        @if ($showPrice)
                            <span class="price">{{ number_format((float) $variant->price, 2) }}</span>
                        @endif
                    </div>
                </div>
            @endfor
        @endforeach
    </div>
@endsection
