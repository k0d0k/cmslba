@extends('layouts.admin')

@section('title', $title)

@php
    $fmtQty = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
@endphp

@section('content')
    @include('admin.commerce.reports.partials.filter', [
        'filterRoute' => route('admin.reports.low_stock'),
        'withMinStock' => true,
    ])

    <div class="appointment-report-wrapper">
        <article class="appointment-report-sheet appointment-report-page">
            @include('admin.commerce.reports.partials.header')

            <div class="appointment-report-heading">
                <h1>{{ $title }}</h1>
                <p>
                    Ambang batas stok:
                    {{ $threshold !== null ? $fmtQty($threshold) : 'mengikuti kolom Min. Stok produk' }}
                </p>
                <p>Periode: {{ $rangeStart->format('d/m/Y') }} &ndash; {{ $rangeEnd->format('d/m/Y') }}</p>
            </div>

            @if($products->isEmpty())
                <div class="appointment-report-empty">Tidak ada produk dengan stok mendekati/kurang dari batas.</div>
            @else
                <div class="appointment-report-table-wrap">
                    <table class="appointment-report-table">
                        <thead>
                            <tr>
                                <th width="60">No</th>
                                <th>SKU</th>
                                <th>Nama Produk</th>
                                <th class="text-right">Stok Saat Ini</th>
                                <th class="text-right">Min. Stok</th>
                                <th class="text-right">Selisih</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($products as $i => $product)
                                @php
                                    $min = (float) ($product->min_stock ?? 0);
                                    $diff = (float) $product->stock - $min;
                                    $diffClass = $diff < 0 ? 'text-red-600' : 'text-amber-600';
                                @endphp
                                <tr>
                                    <td class="appointment-report-number">{{ $i + 1 }}</td>
                                    <td>{{ $product->sku ?: '-' }}</td>
                                    <td>{{ $product->name }}</td>
                                    <td class="text-right font-semibold {{ $diffClass }}">{{ $fmtQty($product->stock) }}</td>
                                    <td class="text-right">{{ $fmtQty($min) }}</td>
                                    <td class="text-right {{ $diffClass }}">{{ $fmtQty($diff) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <p class="mt-3 text-xs text-slate-500">
                    Total produk yang perlu diperhatikan: <strong>{{ $products->count() }}</strong>
                </p>
            @endif

            <footer class="appointment-report-staff">
                <span>Pembuat Laporan</span>
                <strong>{{ $reportingUserName ? '(' . $reportingUserName . ')' : '—' }}</strong>
            </footer>
        </article>
    </div>
@endsection
