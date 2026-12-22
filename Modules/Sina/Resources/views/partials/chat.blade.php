@php
    /**
     * Widget Chat SINA (dipakai konsol /admin/sina dan halaman chat per pasien).
     *
     * Parameter @include:
     *  - $chatKey    (string)  id unik widget
     *  - $patient    (?object) Pelanggan (opsional)
     *  - $mitra      (?object) Mitra aktif (opsional)
     *  - $sinaConfig (array|null) konfigurasi penyedia SINA
     *  - $height     (string)  kelas tinggi area pesan (opsional)
     */
    $chatKey = $chatKey ?? 'sina-chat';
    $patient = $patient ?? null;
    $mitra = $mitra ?? null;
    $sinaConfig = $sinaConfig ?? [];
    $height = $height ?? 'h-[26rem]';
    // Bila diisi, setiap balasan SINA disimpan ke URL ini (mis. tab Analisis AI
    // pada Ruang Kerja LBA yang menulis ke lba_examinations_ai).
    $persistUrl = $persistUrl ?? null;

    // Sertakan mitra aktif pada setiap panggilan agar proxy memakai konfigurasi
    // penyedia milik mitra yang sedang dipilih (khusus principal).
    $mitraQuery = $mitra ? ['mitra' => $mitra->slug] : [];

    $systemPrompt = null;
    if ($patient) {
        $ctx = trim(($patient->name ?? '') . ($patient->patient_number ? ' · No. RM ' . $patient->patient_number : ''));
        $systemPrompt = __('sina.chat_patient_system', ['patient' => $ctx]);
    }

    // Label antarmuka yang dipakai oleh skrip klien (dikirim via data-attributes).
    $chatLabels = [
        'you'         => __('sina.chat_role_you'),
        'sina'        => __('sina.chat_role_sina'),
        'thinking'    => __('sina.chat_thinking'),
        'empty'       => __('sina.chat_empty'),
        'error'       => __('sina.chat_upstream_error'),
        'noBalance'   => __('sina.insufficient_credits'),
        'placeholder' => __('sina.chat_placeholder'),
        'balance'     => __('sina.balance_available'),
    ];
@endphp

<div class="sina-chat" id="{{ $chatKey }}"
     data-models-url="{{ route('admin.sina.chat.models', $mitraQuery) }}"
     data-send-url="{{ route('admin.sina.chat.send', $mitraQuery) }}"
     data-stream-url="{{ route('admin.sina.chat.stream', $mitraQuery) }}"
     data-model="{{ $sinaConfig['model'] ?? '' }}"
     data-system="{{ $systemPrompt }}"
     data-persist-url="{{ $persistUrl }}"
     data-csrf="{{ csrf_token() }}"
     data-labels='@json($chatLabels)'>

    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
        <div class="flex items-center gap-2 text-sm font-semibold text-slate-700">
            <i data-lucide="brain-circuit" class="w-4 h-4"></i> SINA AI
            @if($patient)
                <span class="text-xs font-normal text-slate-400">· {{ $patient->name }}</span>
            @endif
        </div>
        <div class="flex items-center gap-2">
            <label class="text-xs text-slate-500">{{ __('sina.model') }}</label>
            <select class="form-control form-control-sm js-sina-model" style="min-width:12rem">
                <option value="">{{ $sinaConfig['model'] ?? __('sina.model_default') }}</option>
            </select>
        </div>
    </div>

    <div class="rounded-lg border border-slate-200 bg-slate-50 overflow-hidden">
        <div class="{{ $height }} overflow-y-auto p-4 space-y-3 js-sina-messages">
            <div class="h-full flex flex-col items-center justify-center text-center text-slate-400">
                <i data-lucide="message-circle" class="mb-2"></i>
                <p class="text-sm">{{ __('sina.chat_empty') }}</p>
            </div>
        </div>

        <form class="border-t border-slate-200 bg-white p-3 js-sina-form">
            <div class="flex items-end gap-2">
                <textarea rows="2" class="form-control resize-none js-sina-input"
                          placeholder="{{ __('sina.chat_placeholder') }}"></textarea>
                <button type="submit" class="btn btn-primary js-sina-send">
                    <i data-lucide="send"></i>
                </button>
            </div>
            <div class="mt-1 flex items-center justify-between text-xs">
                <span class="text-slate-400 js-sina-status"></span>
                <span class="text-slate-400 js-sina-balance"></span>
            </div>
        </form>
    </div>
</div>

@once
    <script>
        (function () {
            function initSinaChat(root) {
                if (!root || root.dataset.sinaReady) return;
                root.dataset.sinaReady = '1';

                var labels = {};
                try { labels = JSON.parse(root.dataset.labels || '{}'); } catch (e) { labels = {}; }

                var messagesEl = root.querySelector('.js-sina-messages');
                var formEl = root.querySelector('.js-sina-form');
                var inputEl = root.querySelector('.js-sina-input');
                var sendBtn = root.querySelector('.js-sina-send');
                var modelEl = root.querySelector('.js-sina-model');
                var statusEl = root.querySelector('.js-sina-status');
                var balanceEl = root.querySelector('.js-sina-balance');

                var history = [];
                var systemPrompt = root.dataset.system || '';
                var busy = false;

                function escapeHtml(s) {
                    return (s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                }

                function clearEmptyState() {
                    var empty = messagesEl.querySelector('.text-slate-400');
                    if (empty) messagesEl.innerHTML = '';
                }

                function bubble(role, text) {
                    clearEmptyState();
                    var isUser = role === 'user';
                    var wrap = document.createElement('div');
                    wrap.className = 'flex ' + (isUser ? 'justify-end' : 'justify-start');
                    var inner = document.createElement('div');
                    inner.className = 'max-w-[85%] rounded-lg px-3 py-2 text-sm whitespace-pre-wrap ' +
                        (isUser ? 'bg-[var(--color-primary)] text-white' : 'bg-white border border-slate-200 text-slate-700');
                    inner.textContent = text;
                    wrap.appendChild(inner);
                    messagesEl.appendChild(wrap);
                    messagesEl.scrollTop = messagesEl.scrollHeight;
                    return inner;
                }

                function setStatus(t) { if (statusEl) statusEl.textContent = t || ''; }
                function setBalance(b) { if (balanceEl && b != null) balanceEl.textContent = (labels.balance || '') + ': ' + b; }

                // Muat daftar model.
                fetch(root.dataset.modelsUrl, { headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        var def = data.default || root.dataset.model || '';
                        var models = data.models || [];
                        if (def && models.indexOf(def) === -1) models.unshift(def);
                        if (models.length) {
                            modelEl.innerHTML = '';
                            models.forEach(function (m) {
                                var o = document.createElement('option');
                                o.value = m; o.textContent = m;
                                if (m === def) o.selected = true;
                                modelEl.appendChild(o);
                            });
                        }
                    })
                    .catch(function () {});

                async function stream(payload, onDelta) {
                    var res = await fetch(root.dataset.streamUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'text/event-stream',
                            'X-CSRF-TOKEN': root.dataset.csrf,
                        },
                        body: JSON.stringify(payload),
                    });
                    if (!res.ok || !res.body) throw new Error('stream');

                    var reader = res.body.getReader();
                    var decoder = new TextDecoder();
                    var buffer = '';
                    var done = null;

                    while (true) {
                        var chunk = await reader.read();
                        if (chunk.done) break;
                        buffer += decoder.decode(chunk.value, { stream: true });
                        var parts = buffer.split('\n\n');
                        buffer = parts.pop();
                        parts.forEach(function (part) {
                            part.split('\n').forEach(function (line) {
                                line = line.trim();
                                if (line.indexOf('data:') !== 0) return;
                                var json;
                                try { json = JSON.parse(line.slice(5).trim()); } catch (e) { return; }
                                if (json.delta) onDelta(json.delta);
                                if (json.done) done = json;
                            });
                        });
                    }
                    return done;
                }

                // Simpan pasangan pesan (prompt pengguna + balasan SINA) ke URL
                // persist bila tersedia; berpengaruh pada riwayat Analisis AI LBA.
                var persistUrl = root.dataset.persistUrl || '';
                function persist(prompt, content, model, usage, billing) {
                    if (!persistUrl || !content) return;
                    fetch(persistUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': root.dataset.csrf,
                        },
                        body: JSON.stringify({
                            model: model || '',
                            prompt: prompt || '',
                            content: content,
                            usage: usage || null,
                            credits: (billing && billing.credits != null) ? billing.credits : null,
                            balance: (billing && billing.balance != null) ? billing.balance : null,
                        }),
                    })
                        .then(function (r) { return r.json(); })
                        .then(function (json) {
                            if (json && json.ok && json.record) {
                                document.dispatchEvent(new CustomEvent('sina:persisted', {
                                    detail: { root: root, record: json.record },
                                }));
                            }
                        })
                        .catch(function () {});
                }

                formEl.addEventListener('submit', async function (ev) {
                    ev.preventDefault();
                    var text = (inputEl.value || '').trim();
                    if (!text || busy) return;

                    busy = true;
                    sendBtn.disabled = true;
                    inputEl.value = '';
                    bubble('user', text);

                    history.push({ role: 'user', content: text });
                    var outgoing = systemPrompt
                        ? [{ role: 'system', content: systemPrompt }].concat(history)
                        : history.slice();
                    var payload = { messages: outgoing, model: modelEl.value || root.dataset.model };

                    var target = bubble('assistant', '');
                    setStatus(labels.thinking || '');

                    var acc = '';
                    try {
                        var done = await stream(payload, function (delta) {
                            acc += delta;
                            target.textContent = acc;
                            messagesEl.scrollTop = messagesEl.scrollHeight;
                        });

                        if (done && done.error) {
                            setStatus(done.error);
                            if (!acc) target.textContent = '⚠ ' + done.error;
                        } else {
                            setStatus('');
                        }
                        if (done && done.billing && done.billing.enabled) setBalance(done.billing.balance);
                        history.push({ role: 'assistant', content: acc });
                        if (!(done && done.error)) {
                            persist(text, acc, (done && done.model) || payload.model, done && done.usage, done && done.billing);
                        }
                    } catch (e) {
                        // Fallback ke endpoint non-stream.
                        try {
                            var res = await fetch(root.dataset.sendUrl, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': root.dataset.csrf,
                                },
                                body: JSON.stringify(payload),
                            });
                            var data = await res.json();
                            if (data.ok) {
                                target.textContent = data.content;
                                history.push({ role: 'assistant', content: data.content });
                                if (data.billing && data.billing.enabled) setBalance(data.billing.balance);
                                persist(text, data.content, data.model || payload.model, data.usage, data.billing);
                                setStatus('');
                            } else {
                                var msg = data.error || labels.error;
                                target.textContent = '⚠ ' + msg;
                                setStatus(msg);
                            }
                        } catch (e2) {
                            target.textContent = '⚠ ' + (labels.error || '');
                            setStatus(labels.error || '');
                        }
                    } finally {
                        busy = false;
                        sendBtn.disabled = false;
                        inputEl.focus();
                    }
                });

                inputEl.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' && !e.shiftKey) {
                        e.preventDefault();
                        formEl.requestSubmit();
                    }
                });
            }

            function boot() {
                document.querySelectorAll('.sina-chat').forEach(initSinaChat);
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', boot);
            } else {
                boot();
            }
            window.initSinaChat = initSinaChat;
        })();
    </script>
@endonce
