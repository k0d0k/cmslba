@extends('layouts.admin')

@section('title', $title)

@section('content')
    @php
        $rp = function ($value) {
            $value = (float) $value;
            return number_format($value, fmod($value, 1.0) === 0.0 ? 0 : 2, ',', '.');
        };
        $qty = function ($value) {
            $value = (float) $value;
            $text = number_format($value, 2, ',', '.');
            return rtrim(rtrim($text, '0'), ',');
        };
        $fmtDate = fn ($date) => optional($date)->format('d/m/Y') ?: '-';
        $statusLabels = ['draft' => __('commerce.status_draft'), 'completed' => __('commerce.status_completed'), 'cancelled' => __('commerce.status_cancelled')];
        $paymentLabels = ['unpaid' => __('commerce.pay_unpaid'), 'partial' => __('commerce.pay_partial'), 'paid' => __('commerce.pay_paid')];
        $channelLabels = ['cash' => __('commerce.channel_cash'), 'transfer' => __('commerce.channel_transfer'), 'qr' => __('commerce.channel_qr')];
    @endphp

    <style>
        @media print {
            body * { visibility: hidden; }
            #print-area, #print-area * { visibility: visible; }
            #print-area { position: absolute; left: 0; top: 0; width: 100%; }
            .no-print { display: none !important; }
            /* Hilangkan scroll pada tabel rincian saat dicetak. */
            #print-area .overflow-x-auto { overflow: visible !important; }
            #print-area table { width: 100% !important; }
        }
    </style>

    <div class="card">
        <div class="card-header flex items-center justify-between gap-3 no-print">
            <span class="inline-flex items-center gap-2"><i data-lucide="eye"></i> {{ $title }}</span>
            <div class="flex items-center gap-2">
                <button type="button" onclick="window.print()" class="btn btn-primary btn-sm"><i data-lucide="printer"></i> {{ __('commerce.print') }}</button>
                <a href="{{ route($routeName . '.index') }}" class="btn btn-secondary btn-sm"><i data-lucide="x"></i> {{ __('common.cancel') }}</a>
            </div>
        </div>

        <div class="card-body" id="print-area">
            {{-- Header identitas mitra & cabang (mengikuti laporan appointment). --}}
            <header class="appointment-report-header">
                <div class="appointment-report-logo">
                    @if($mitra?->logo)
                        <img src="{{ \Illuminate\Support\Facades\Storage::url($mitra->logo) }}" alt="{{ $mitra->name }}">
                    @else
                        <span>{{ $mitra?->name ?? config('app.name') }}</span>
                    @endif
                </div>

                <div class="appointment-report-mitra">
                    <strong>{{ $mitra?->name ?? config('app.name') }}</strong>

                    @if($mitra?->address)
                        <span>{{ $mitra->address }}</span>
                    @endif

                    @if($cabang?->name)
                        <span>{{ $cabang->name }}</span>
                    @endif

                    <span>
                        {{ $cabang?->phone ?? $mitra?->phone ?? '' }}
                        @if(($cabang?->phone ?? $mitra?->phone) && $mitra?->email)
                            &middot;
                        @endif
                        {{ $mitra?->email ?? '' }}
                    </span>
                </div>
            </header>

            <h1 class="text-center text-lg font-bold text-slate-800 mb-4">{{ __('commerce.data_selling') }}</h1>

            {{-- Header penjualan --}}
            <div class="grid grid-cols-1 gap-x-8 gap-y-3 md:grid-cols-2">
                <div class="flex">
                    <span class="w-40 text-slate-500">{{ __('commerce.nomor_invoice') }}</span>
                    <span class="font-semibold">{{ $record->invoice_number }}</span>
                </div>
                <div class="flex">
                    <span class="w-40 text-slate-500">{{ __('commerce.customer') }}</span>
                    <span>{{ optional($record->customer)->name ?? __('commerce.general') }}</span>
                </div>
                <div class="flex">
                    <span class="w-40 text-slate-500">{{ __('commerce.tanggal_invoice') }}</span>
                    <span>{{ $fmtDate($record->transaction_date) }}</span>
                </div>
                <div class="flex">
                    <span class="w-40 text-slate-500">{{ __('commerce.tanggal_jatuh_tempo') }}</span>
                    <span>{{ $fmtDate($record->due_date) }}</span>
                </div>
                <div class="flex">
                    <span class="w-40 text-slate-500">{{ __('commerce.payment_method_full') }}</span>
                    <span>{{ $channelLabels[$record->payment_channel] ?? ($record->payment_channel ?: '-') }}</span>
                </div>
                <div class="flex">
                    <span class="w-40 text-slate-500">{{ __('commerce.status') }}</span>
                    <span>{{ $statusLabels[$record->status] ?? $record->status }}</span>
                </div>
            </div>

            {{-- Rincian barang --}}
            <div class="mt-4 overflow-x-auto">
                <table class="w-full border-collapse text-sm">
                    <thead>
                        <tr class="border-y border-slate-300 bg-slate-50 text-slate-600">
                            <th class="w-10 p-2">{{ __('commerce.col_no') }}</th>
                            <th class="min-w-52 p-2 text-left">{{ __('commerce.col_item_name') }}</th>
                            <th class="p-2">{{ __('commerce.col_note') }}</th>
                            <th class="p-2 text-right">{{ __('commerce.col_unit_price') }}</th>
                            <th class="p-2">{{ __('commerce.col_qty') }}</th>
                            <th class="p-2 text-right">{{ __('commerce.col_discount') }}</th>
                            <th class="p-2 text-right">{{ __('commerce.col_total_price') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($record->sellings as $index => $item)
                            <tr class="border-b border-slate-200">
                                <td class="p-2 text-center">{{ $index + 1 }}</td>
                                <td class="p-2">{{ optional($item->product)->name ?? '-' }}</td>
                                <td class="p-2">{{ $item->notes ?: '-' }}</td>
                                <td class="p-2 text-right">{{ $rp($item->price) }}</td>
                                <td class="p-2 text-center">{{ $qty($item->qty) }}</td>
                                <td class="p-2 text-right">{{ $rp($item->discount) }}</td>
                                <td class="p-2 text-right">{{ $rp($item->subtotal) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="p-3 text-center text-slate-400">-</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Ringkasan --}}
            <div class="mt-4 flex justify-end">
                <table class="text-sm">
                    <tbody>
                        <tr><td class="py-1 pr-6 text-slate-500">{{ __('commerce.sub_total') }}</td><td class="py-1 text-right">{{ $rp($record->subtotal) }}</td></tr>
                        <tr><td class="py-1 pr-6 text-slate-500">{{ __('commerce.discount') }}</td><td class="py-1 text-right">{{ $rp($record->discount) }}</td></tr>
                        <tr><td class="py-1 pr-6 text-slate-500">{{ __('commerce.ppn') }}</td><td class="py-1 text-right">{{ $rp($record->tax) }}</td></tr>
                        <tr><td class="py-1 pr-6 text-slate-500">{{ __('commerce.shipping_cost') }}</td><td class="py-1 text-right">{{ $rp($record->shipping_cost) }}</td></tr>
                        <tr class="border-t border-slate-300">
                            <td class="py-1 pr-6 font-semibold text-slate-700">{{ __('commerce.total') }}</td>
                            <td class="py-1 text-right font-semibold">{{ $rp($record->grand_total) }}</td>
                        </tr>
                        <tr><td class="py-1 pr-6 text-slate-500">{{ __('commerce.paid_amount') }}</td><td class="py-1 text-right">{{ $rp($record->paid_amount) }}</td></tr>
                        <tr><td class="py-1 pr-6 text-slate-500">{{ __('commerce.payment_status') }}</td><td class="py-1 text-right">{{ $paymentLabels[$record->payment_status] ?? $record->payment_status }}</td></tr>
                    </tbody>
                </table>
            </div>

            @if($record->notes)
                <div class="mt-4 border-t border-slate-100 pt-3 text-sm">
                    <div class="text-slate-500 mb-1">{{ __('commerce.notes') }}</div>
                    <div>{{ $record->notes }}</div>
                </div>
            @endif
        </div>
    </div>
@endsection
