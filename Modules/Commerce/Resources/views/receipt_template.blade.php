@extends('layouts.admin')

@section('title', __('commerce.receipt_template'))

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-[1fr_380px] gap-4">

        {{-- ==================== Form Pengaturan ==================== --}}
        <form id="rt-form" method="POST" action="{{ route('admin.receipt_template.update') }}" class="card">
            @csrf
            @method('PUT')

            <div class="card-header flex items-center gap-2">
                <i data-lucide="receipt-text"></i>
                <span>{{ __('commerce.receipt_template') }}</span>
            </div>

            <div class="card-body space-y-5">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">{{ __('commerce.rt_header_title') }}</label>
                        <input type="text" id="rt-title" name="header_title" class="form-control"
                               value="{{ old('header_title', $config['header_title']) }}" maxlength="60" required>
                    </div>

                    <div>
                        <label class="form-label">{{ __('commerce.rt_paper_size') }}</label>
                        <select id="rt-paper-preset" name="paper_preset" class="form-control">
                            @foreach($presets as $value => $label)
                                <option value="{{ $value }}" @selected(old('paper_preset', $paperPreset) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div id="rt-paper-custom-wrap" class="{{ old('paper_preset', $paperPreset) === 'custom' ? '' : 'hidden' }}">
                        <label class="form-label">{{ __('commerce.rt_paper_custom_width') }}</label>
                        <input type="number" id="rt-paper-width" name="paper_width_custom" class="form-control"
                               value="{{ old('paper_width_custom', $config['paper_width']) }}" min="30" max="120" step="1">
                    </div>

                    <div>
                        <label class="form-label">{{ __('commerce.rt_font_size') }}</label>
                        <input type="number" id="rt-font-size" name="font_size" class="form-control"
                               value="{{ old('font_size', $config['font_size']) }}" min="6" max="16" step="0.5" required>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    {{-- Header --}}
                    <div class="border border-slate-200 rounded-lg p-3">
                        <div class="font-semibold text-slate-700 mb-2 flex items-center gap-2">
                            <i data-lucide="panel-top"></i> {{ __('commerce.rt_section_header') }}
                        </div>
                        <div class="space-y-2 text-sm">
                            @foreach([
                                'show_logo'         => __('commerce.rt_show_logo'),
                                'show_mitra'        => __('commerce.rt_show_mitra'),
                                'show_cabang'       => __('commerce.rt_show_cabang'),
                                'show_cabang_phone' => __('commerce.rt_show_cabang_phone'),
                                'show_date'         => __('commerce.rt_show_date'),
                                'show_invoice'      => __('commerce.rt_show_invoice'),
                                'show_customer'     => __('commerce.rt_show_customer'),
                            ] as $key => $label)
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" class="form-check" data-section="{{ $key }}"
                                           name="{{ $key }}" value="1" @checked($config[$key])>
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- Footer --}}
                    <div class="border border-slate-200 rounded-lg p-3">
                        <div class="font-semibold text-slate-700 mb-2 flex items-center gap-2">
                            <i data-lucide="panel-bottom"></i> {{ __('commerce.rt_section_footer') }}
                        </div>
                        <div class="space-y-2 text-sm">
                            @foreach([
                                'show_subtotal'    => __('commerce.rt_show_subtotal'),
                                'show_discount'    => __('commerce.rt_show_discount'),
                                'show_tax'         => __('commerce.rt_show_tax'),
                                'show_shipping'    => __('commerce.rt_show_shipping'),
                                'show_grand_total' => __('commerce.rt_show_grand_total'),
                                'show_paid'        => __('commerce.rt_show_paid'),
                            ] as $key => $label)
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" class="form-check" data-section="{{ $key }}"
                                           name="{{ $key }}" value="1" @checked($config[$key])>
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div>
                    <label class="form-label">{{ __('commerce.rt_footer_note') }}</label>
                    <input type="text" id="rt-footer-note" name="footer_note" class="form-control"
                           value="{{ old('footer_note', $config['footer_note']) }}" maxlength="200"
                           placeholder="{{ __('commerce.rt_footer_note_placeholder') }}">
                </div>
            </div>

            <div class="border-t border-slate-200 p-4 flex justify-end gap-2">
                <button type="submit" class="btn btn-primary" @disabled(!$canUpdate)>
                    <i data-lucide="save"></i> {{ __('common.save') }}
                </button>
            </div>
        </form>

        {{-- ==================== Pratinjau ==================== --}}
        <div class="card">
            <div class="card-header flex items-center justify-between gap-2">
                <span class="flex items-center gap-2"><i data-lucide="eye"></i> {{ __('commerce.preview') }}</span>
                <div class="flex items-center gap-2">
                    <button type="button" id="rt-print" class="btn btn-primary btn-sm">
                        <i data-lucide="printer"></i> {{ __('commerce.print') }}
                    </button>
                    <button type="button" id="rt-pdf" class="btn btn-secondary btn-sm">
                        <i data-lucide="file-down"></i> {{ __('commerce.save_pdf') }}
                    </button>
                </div>
            </div>
            <div class="card-body bg-slate-100 flex justify-center overflow-auto">
                <div id="rt-preview" class="py-3">
                    @include('commerce::partials.thermal_receipt', $receiptData)
                </div>
            </div>
        </div>
    </div>

    @include('commerce::partials.receipt_actions')

    <script>
        (function () {
            const form = document.getElementById('rt-form');
            const preview = document.getElementById('rt-preview');
            if (!form || !preview) return;

            const receipt = preview.querySelector('.thermal-receipt');
            const preset = document.getElementById('rt-paper-preset');
            const customWrap = document.getElementById('rt-paper-custom-wrap');
            const customWidth = document.getElementById('rt-paper-width');
            const fontSize = document.getElementById('rt-font-size');
            const title = document.getElementById('rt-title');
            const footerNote = document.getElementById('rt-footer-note');

            function apply() {
                if (!receipt) return;

                const isCustom = preset.value === 'custom';
                customWrap.classList.toggle('hidden', !isCustom);

                const width = isCustom ? (parseInt(customWidth.value, 10) || 58) : parseInt(preset.value, 10);
                receipt.style.setProperty('--rc-width', width + 'mm');
                receipt.style.setProperty('--rc-font', (parseFloat(fontSize.value) || 9) + 'pt');

                const titleEl = receipt.querySelector('.rc-title');
                if (titleEl) titleEl.textContent = title.value;

                const noteEl = receipt.querySelector('.rc-note');
                if (noteEl) noteEl.textContent = footerNote.value;

                form.querySelectorAll('[data-section]').forEach((cb) => {
                    const section = receipt.querySelector('[data-rc-section="' + cb.dataset.section + '"]');
                    if (section) section.classList.toggle('rc-off', !cb.checked);
                });
            }

            form.addEventListener('input', apply);
            form.addEventListener('change', apply);
            apply();

            // Cetak & simpan PDF pratinjau (mengikuti pengaturan yang sedang tampil).
            const printBtn = document.getElementById('rt-print');
            const pdfBtn = document.getElementById('rt-pdf');
            const currentReceipt = () => preview.querySelector('.thermal-receipt') || preview;

            if (printBtn) {
                printBtn.addEventListener('click', () => window.ReceiptActions.printReceipt(currentReceipt()));
            }

            if (pdfBtn) {
                pdfBtn.addEventListener('click', async () => {
                    pdfBtn.disabled = true;
                    try {
                        await window.ReceiptActions.savePdf(currentReceipt(), '{{ __('commerce.rt_pdf_filename') }}.pdf');
                    } catch (e) {
                        window.ReceiptActions.printReceipt(currentReceipt());
                    } finally {
                        pdfBtn.disabled = false;
                    }
                });
            }
        })();
    </script>
@endsection
