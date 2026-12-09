{{-- Helper bersama: mencetak bukti transaksi ke printer termal & menyimpan ke PDF.
     Dipakai oleh halaman POS (modal setelah bayar) dan halaman pengaturan template.
     Element yang dicetak/disimpan adalah node `.thermal-receipt` (self-contained). --}}
<script>
    window.ReceiptActions = (function () {
        const CDN = 'https://cdn.jsdelivr.net/npm/html2pdf.js@0.10.1/dist/html2pdf.bundle.min.js';
        const PX_TO_MM = 0.264583;

        // Lebar & tinggi struk (mm) diambil dari ukuran render template.
        function widthMm(el) {
            const raw = getComputedStyle(el).getPropertyValue('--rc-width') || '58mm';
            return parseFloat(raw) || 58;
        }

        function heightMm(el) {
            return Math.max(80, Math.ceil(el.getBoundingClientRect().height * PX_TO_MM) + 4);
        }

        function ensureHtml2Pdf() {
            if (window.html2pdf) return Promise.resolve(window.html2pdf);
            return new Promise((resolve, reject) => {
                const script = document.createElement('script');
                script.src = CDN;
                script.onload = () => resolve(window.html2pdf);
                script.onerror = () => reject(new Error('Gagal memuat pustaka PDF.'));
                document.head.appendChild(script);
            });
        }

        // Dokumen mandiri (ukuran kertas sesuai lebar struk) untuk dicetak.
        function buildDoc(el) {
            return '<!doctype html><html><head><meta charset="utf-8">' +
                '<style>@page { size: ' + widthMm(el) + 'mm ' + heightMm(el) + 'mm; margin: 0; }' +
                'html, body { margin: 0; padding: 0; background: #fff; }' +
                'img { max-width: 100%; }</style></head><body>' + el.outerHTML + '</body></html>';
        }

        // Cetak via iframe tersembunyi agar tata letak halaman tidak terganggu.
        function printReceipt(el) {
            if (!el) return;

            const frame = document.createElement('iframe');
            frame.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;';
            document.body.appendChild(frame);

            const doc = frame.contentWindow.document;
            doc.open();
            doc.write(buildDoc(el));
            doc.close();

            const run = function () {
                try {
                    frame.contentWindow.focus();
                    frame.contentWindow.print();
                } finally {
                    setTimeout(() => frame.remove(), 2000);
                }
            };

            if (doc.readyState === 'complete') {
                setTimeout(run, 250);
            } else {
                frame.onload = () => setTimeout(run, 250);
            }
        }

        async function savePdf(el, filename) {
            if (!el) return;

            const html2pdf = await ensureHtml2Pdf();

            await html2pdf().set({
                margin: 0,
                filename: filename || 'bukti-transaksi.pdf',
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 3, backgroundColor: '#ffffff', useCORS: true },
                jsPDF: { unit: 'mm', format: [widthMm(el), heightMm(el)], orientation: 'portrait' },
            }).from(el).save();
        }

        return { printReceipt, savePdf, widthMm, heightMm };
    })();
</script>
