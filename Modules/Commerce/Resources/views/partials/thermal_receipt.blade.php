@php
    /** @var \Modules\Commerce\Models\SellingHeader|null $header */
    $cfg  = $config;
    $on   = fn ($key) => (bool) ($cfg[$key] ?? false);
    $width  = (int) ($cfg['paper_width'] ?? 58);
    $fontS  = (float) ($cfg['font_size'] ?? 9);

    $rp = fn ($value) => number_format((float) $value, 0, ',', '.');
    $qty = function ($value) {
        $value = (float) $value;
        $text = number_format($value, 2, ',', '.');
        return rtrim(rtrim($text, '0'), ',');
    };
    $fmtDate = fn ($date) => $date ? \Illuminate\Support\Carbon::parse($date)->format('d/m/Y') : '-';
@endphp

<div class="thermal-receipt" style="--rc-width: {{ $width }}mm; --rc-font: {{ $fontS }}pt;">
    <style>
        .thermal-receipt {
            width: var(--rc-width);
            max-width: var(--rc-width);
            margin: 0 auto;
            padding: 4px 6px 8px;
            background: #fff;
            color: #000;
            font-family: 'Courier New', Courier, monospace;
            font-size: var(--rc-font);
            line-height: 1.35;
        }
        .thermal-receipt * { box-sizing: border-box; }
        .thermal-receipt .rc-center { text-align: center; }
        .thermal-receipt .rc-right { text-align: right; }
        .thermal-receipt .rc-title { font-weight: 700; text-align: center; text-transform: uppercase; font-size: calc(var(--rc-font) + 1.5pt); margin-bottom: 3px; }
        .thermal-receipt .rc-logo { display: block; max-height: 46px; max-width: 80%; margin: 0 auto 3px; object-fit: contain; }
        .thermal-receipt .rc-strong { font-weight: 700; }
        .thermal-receipt .rc-line { border-top: 1px dashed #000; margin: 4px 0; }
        .thermal-receipt .rc-row { display: flex; justify-content: space-between; gap: 6px; }
        .thermal-receipt .rc-row > span:last-child { text-align: right; white-space: nowrap; }
        .thermal-receipt table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .thermal-receipt td { vertical-align: top; padding: 0; word-break: break-word; }
        .thermal-receipt .rc-off { display: none !important; }
        .thermal-receipt .rc-total { font-weight: 700; font-size: calc(var(--rc-font) + 1pt); }
    </style>

    {{-- ==================== HEADER ==================== --}}
    <div class="rc-title">{{ $cfg['header_title'] ?? '' }}</div>

    <div data-rc-section="show_logo" class="rc-center {{ $on('show_logo') ? '' : 'rc-off' }}">
        @if($logoUrl)
            <img src="{{ $logoUrl }}" class="rc-logo" alt="Logo">
        @endif
    </div>

    <div data-rc-section="show_mitra" class="rc-center rc-strong {{ $on('show_mitra') ? '' : 'rc-off' }}">
        {{ $mitra->name ?? config('app.name') }}
    </div>

    <div data-rc-section="show_cabang" class="rc-center {{ $on('show_cabang') ? '' : 'rc-off' }}">
        {{ $cabang->name ?? '-' }}
    </div>

    <div data-rc-section="show_cabang_phone" class="rc-center {{ $on('show_cabang_phone') ? '' : 'rc-off' }}">
        @if($cabang && $cabang->phone) {{ __('commerce.tr_phone') }}: {{ $cabang->phone }} @endif
    </div>

    <div class="rc-line"></div>

    <div data-rc-section="show_date" class="rc-row {{ $on('show_date') ? '' : 'rc-off' }}">
        <span>{{ __('commerce.tr_date') }}</span><span>{{ $fmtDate($header->transaction_date ?? now()) }}</span>
    </div>

    <div data-rc-section="show_invoice" class="rc-row {{ $on('show_invoice') ? '' : 'rc-off' }}">
        <span>{{ __('commerce.tr_invoice') }}</span><span>{{ $header->invoice_number ?? '-' }}</span>
    </div>

    <div data-rc-section="show_customer" class="rc-row {{ $on('show_customer') ? '' : 'rc-off' }}">
        <span>{{ __('commerce.tr_customer') }}</span><span>{{ $customer->name ?? __('commerce.tr_general') }}</span>
    </div>

    <div class="rc-line"></div>

    {{-- ==================== BODY (baris transaksi) ==================== --}}
    <table class="rc-items">
        <tbody>
            @forelse(($header->sellings ?? collect()) as $item)
                <tr>
                    <td colspan="2">{{ $item->product->name ?? '-' }}</td>
                </tr>
                <tr>
                    <td>{{ $qty($item->qty) }} x {{ $rp($item->price) }}</td>
                    <td class="rc-right">{{ $rp($item->subtotal) }}</td>
                </tr>
            @empty
                <tr><td colspan="2" class="rc-center">-</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="rc-line"></div>

    {{-- ==================== FOOTER ==================== --}}
    <div data-rc-section="show_subtotal" class="rc-row {{ $on('show_subtotal') ? '' : 'rc-off' }}">
        <span>{{ __('commerce.tr_subtotal') }}</span><span>{{ $rp($header->subtotal ?? 0) }}</span>
    </div>

    <div data-rc-section="show_discount" class="rc-row {{ $on('show_discount') ? '' : 'rc-off' }}">
        <span>{{ __('commerce.tr_discount') }}</span><span>{{ $rp($header->discount ?? 0) }}</span>
    </div>

    <div data-rc-section="show_tax" class="rc-row {{ $on('show_tax') ? '' : 'rc-off' }}">
        <span>{{ __('commerce.tr_tax') }}</span><span>{{ $rp($header->tax ?? 0) }}</span>
    </div>

    <div data-rc-section="show_shipping" class="rc-row {{ $on('show_shipping') ? '' : 'rc-off' }}">
        <span>{{ __('commerce.tr_shipping') }}</span><span>{{ $rp($header->shipping_cost ?? 0) }}</span>
    </div>

    <div class="rc-line"></div>

    <div data-rc-section="show_grand_total" class="rc-row rc-total {{ $on('show_grand_total') ? '' : 'rc-off' }}">
        <span>{{ __('commerce.tr_grand_total') }}</span><span>{{ $rp($header->grand_total ?? 0) }}</span>
    </div>

    <div data-rc-section="show_paid" class="{{ $on('show_paid') ? '' : 'rc-off' }}">
        <div class="rc-row">
            <span>{{ __('commerce.tr_paid') }}</span><span>{{ $rp($header->paid_amount ?? 0) }}</span>
        </div>
        <div class="rc-row">
            <span>{{ __('commerce.tr_change') }}</span><span>{{ $rp(max(0, (float) ($header->paid_amount ?? 0) - (float) ($header->grand_total ?? 0))) }}</span>
        </div>
    </div>

    @if(! empty($cfg['footer_note']))
        <div class="rc-line"></div>
        <div class="rc-center rc-note">{{ $cfg['footer_note'] }}</div>
    @endif
</div>
