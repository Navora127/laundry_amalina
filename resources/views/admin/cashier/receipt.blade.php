<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Struk {{ $payload['order']['code'] }} — {{ $payload['store']['name'] }}</title>
    <style>
        :root {
            --paper-width: {{ $payload['receipt']['paper_width'] }}mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 20px 12px 48px;
            background: #eef4fb;
            color: #0f172a;
            font-family: ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif;
        }
        .toolbar {
            max-width: 720px;
            margin: 0 auto 20px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 14px;
            padding: 16px;
            box-shadow: 0 12px 30px -24px rgba(15, 23, 42, 0.35);
        }
        .toolbar-top {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .toolbar-title {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
        }
        .toolbar-sub {
            margin: 2px 0 0;
            font-size: 12px;
            color: #64748b;
        }
        .btn-row {
            margin-top: 12px;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }
        .btn:hover {
            background: #f1f5f9;
        }
        .btn-primary {
            background: #0284c7;
            border-color: #0284c7;
            color: #ffffff;
        }
        .btn-primary:hover {
            background: #0369a1;
        }
        .btn-active {
            background: #e0f2fe;
            border-color: #0284c7;
            color: #0369a1;
        }
        .status-msg {
            margin-top: 10px;
            font-size: 12px;
            color: #0369a1;
            min-height: 16px;
        }
        .receipt-sheet {
            width: var(--paper-width);
            max-width: 100%;
            margin: 0 auto;
            background: #ffffff;
            color: #000000;
            padding: {{ $payload['receipt']['paper_width'] === 80 ? '14px 12px' : '12px 9px' }};
            font-family: 'Courier New', Courier, ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: {{ $payload['receipt']['paper_width'] === 80 ? '12px' : '11px' }};
            line-height: 1.38;
            border: 1px dashed #94a3b8;
            box-shadow: 0 18px 36px -24px rgba(15, 23, 42, 0.35);
        }
        .center { text-align: center; }
        .bold { font-weight: 700; }
        .store-name {
            font-size: {{ $payload['receipt']['paper_width'] === 80 ? '16px' : '14px' }};
            font-weight: 700;
            letter-spacing: 0.4px;
            margin: 0 0 2px;
        }
        .muted { font-size: 10px; }
        .divider {
            border: 0;
            border-top: 1px dashed #000000;
            margin: 7px 0;
        }
        .divider-double {
            border: 0;
            border-top: 2px solid #000000;
            margin: 7px 0;
        }
        .row {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            align-items: flex-start;
        }
        .row span:last-child {
            text-align: right;
            white-space: nowrap;
        }
        .item {
            margin: 5px 0;
        }
        .item-name {
            font-weight: 700;
            word-break: break-word;
        }
        .total-row {
            font-size: {{ $payload['receipt']['paper_width'] === 80 ? '14px' : '13px' }};
            font-weight: 700;
        }
        .reprint-tag {
            margin: 6px 0;
            padding: 2px 4px;
            border: 1px solid #000;
            font-size: 10px;
            font-weight: 700;
            text-align: center;
        }
        .escpos-box {
            max-width: 720px;
            margin: 20px auto 0;
            background: #0f172a;
            color: #e2e8f0;
            border-radius: 12px;
            padding: 14px;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 11px;
            white-space: pre-wrap;
            overflow-x: auto;
        }
        @page {
            size: {{ $payload['receipt']['paper_width'] }}mm auto;
            margin: 0;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
                margin: 0;
            }
            .no-print {
                display: none !important;
            }
            .receipt-sheet {
                width: var(--paper-width);
                border: none;
                box-shadow: none;
                margin: 0;
                padding: 3mm 2.5mm;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <div class="toolbar-top">
            <div>
                <h1 class="toolbar-title">Struk Thermal — {{ $payload['order']['code'] }}</h1>
                <p class="toolbar-sub">
                    Ukuran kertas aktif: <strong>{{ $payload['receipt']['paper_width'] }}mm</strong>
                    @if ($payload['receipt']['printer_name'] !== '')
                        · Printer: {{ $payload['receipt']['printer_name'] }}
                    @endif
                    · Sudah dicetak: {{ $payload['receipt']['print_count'] }}x
                </p>
            </div>
            <div style="display:flex; gap:6px;">
                <a href="{{ route('admin.cashier.receipt', ['order' => $order, 'width' => 58]) }}" class="btn {{ $payload['receipt']['paper_width'] === 58 ? 'btn-active' : '' }}">58mm</a>
                <a href="{{ route('admin.cashier.receipt', ['order' => $order, 'width' => 80]) }}" class="btn {{ $payload['receipt']['paper_width'] === 80 ? 'btn-active' : '' }}">80mm</a>
                <a href="{{ route('admin.cashier.index') }}" class="btn">← Kasir</a>
            </div>
        </div>

        <div class="btn-row">
            <button type="button" class="btn btn-primary" onclick="printBrowser()">Cetak Struk</button>
            <button type="button" class="btn" onclick="printWebSerial()">Cetak USB/Serial (ESC/POS)</button>
            <button type="button" class="btn" onclick="copyEscPos()">Salin Teks Struk</button>
            <a href="{{ route('admin.cashier.receipt.text', ['order' => $order, 'width' => $payload['receipt']['paper_width'], 'download' => 1]) }}" class="btn" onclick="logPrint('download_txt')">Unduh .TXT</a>
            <button type="button" class="btn" onclick="printRawBt()">Bluetooth (RawBT)</button>
            <button type="button" class="btn" onclick="togglePreview()">Preview ESC/POS</button>
        </div>

        <div id="print-status" class="status-msg"></div>
    </div>

    <article class="receipt-sheet" id="receipt-paper">
        <div class="center">
            <p class="store-name">{{ $payload['store']['name'] }}</p>
            @if ($payload['store']['address'] !== '')
                <div class="muted">{{ $payload['store']['address'] }}</div>
            @endif
            @if ($payload['store']['phone'] !== '')
                <div class="muted">{{ $payload['store']['phone'] }}</div>
            @endif
            @if ($payload['receipt']['header_note'] !== '')
                <div class="muted" style="margin-top:2px;">{{ $payload['receipt']['header_note'] }}</div>
            @endif
        </div>

        <hr class="divider-double">

        <div class="row"><span>No. Order</span><span class="bold">{{ $payload['order']['code'] }}</span></div>
        <div class="row"><span>Tanggal</span><span>{{ $payload['order']['created_at'] }}</span></div>
        @if ($payload['receipt']['show_cashier_name'])
            <div class="row"><span>Kasir</span><span>{{ $payload['order']['cashier_name'] }}</span></div>
        @endif
        <div class="row"><span>Pelanggan</span><span>{{ $payload['order']['customer_name'] }}</span></div>
        @if ($payload['receipt']['show_customer_phone'])
            <div class="row"><span>Telp/WA</span><span>{{ $payload['order']['customer_phone'] }}</span></div>
        @endif
        <div class="row"><span>Layanan</span><span>{{ $payload['order']['fulfillment_method'] }}</span></div>

        @if ($payload['receipt']['is_reprint'])
            <div class="reprint-tag">SALINAN STRUK (CETAK ULANG #{{ $payload['receipt']['print_count'] + 1 }})</div>
        @endif

        <hr class="divider">

        @foreach ($payload['order']['items'] as $item)
            <div class="item">
                <div class="item-name">{{ $item['name'] }}</div>
                <div class="row">
                    <span>{{ rtrim(rtrim(number_format($item['qty'], 2, ',', '.'), '0'), ',') }} {{ $item['unit'] }} &times; Rp{{ number_format($item['unit_price'], 0, ',', '.') }}</span>
                    <span>Rp{{ number_format($item['subtotal'], 0, ',', '.') }}</span>
                </div>
            </div>
        @endforeach

        <hr class="divider">

        <div class="row"><span>Subtotal</span><span>Rp{{ number_format($payload['order']['subtotal'], 0, ',', '.') }}</span></div>
        @if ($payload['order']['discount_amount'] > 0)
            <div class="row"><span>Diskon</span><span>-Rp{{ number_format($payload['order']['discount_amount'], 0, ',', '.') }}</span></div>
        @endif
        @if ($payload['order']['delivery_fee'] > 0)
            <div class="row"><span>Biaya Antar</span><span>Rp{{ number_format($payload['order']['delivery_fee'], 0, ',', '.') }}</span></div>
        @endif

        <hr class="divider-double">
        <div class="row total-row"><span>TOTAL</span><span>Rp{{ number_format($payload['order']['final_total'], 0, ',', '.') }}</span></div>
        <hr class="divider">

        <div class="row"><span>Dibayar</span><span>Rp{{ number_format($payload['order']['paid_amount'], 0, ',', '.') }}</span></div>
        @if ($payload['order']['cash_received'] > 0)
            <div class="row"><span>Tunai Diterima</span><span>Rp{{ number_format($payload['order']['cash_received'], 0, ',', '.') }}</span></div>
            <div class="row"><span>Kembalian</span><span>Rp{{ number_format($payload['order']['cash_change'], 0, ',', '.') }}</span></div>
        @endif
        @if ($payload['order']['remaining_amount'] > 0)
            <div class="row bold"><span>Sisa Tagihan</span><span>Rp{{ number_format($payload['order']['remaining_amount'], 0, ',', '.') }}</span></div>
        @endif
        <div class="row"><span>Status Bayar</span><span class="bold">{{ strtoupper($payload['order']['payment_status_label']) }}</span></div>
        <div class="row"><span>Status Order</span><span>{{ $payload['order']['status'] }}</span></div>

        @if (! empty($payload['order']['notes']))
            <hr class="divider">
            <div class="muted"><span class="bold">Catatan:</span> {{ $payload['order']['notes'] }}</div>
        @endif

        <hr class="divider">

        @if ($payload['receipt']['footer_note'] !== '')
            <div class="center muted">{{ $payload['receipt']['footer_note'] }}</div>
        @endif
        <div class="center muted" style="margin-top:8px;">Dicetak: {{ now()->format('d/m/Y H:i') }}</div>
        <div style="height:10mm;"></div>
    </article>

    <pre id="escpos-preview" class="escpos-box no-print" hidden>{{ $escPosText }}</pre>

    <script>
        const escPosText = @js($escPosText);
        const printLogUrl = @js(route('admin.cashier.receipt.printed', $order));
        const paperWidth = {{ (int) $payload['receipt']['paper_width'] }};
        const csrfToken = document.querySelector('meta[name=csrf-token]').content;
        const statusEl = document.getElementById('print-status');

        function setStatus(message) {
            statusEl.textContent = message;
        }

        function logPrint(channel) {
            return fetch(printLogUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ channel, paper_width: paperWidth }),
            }).catch(() => {});
        }

        function printBrowser() {
            setStatus('Membuka dialog cetak browser...');
            logPrint('browser');
            window.print();
        }

        async function copyEscPos() {
            try {
                await navigator.clipboard.writeText(escPosText);
                await logPrint('escpos_text');
                setStatus('Teks struk ESC/POS berhasil disalin ke clipboard.');
            } catch (e) {
                setStatus('Gagal menyalin otomatis. Gunakan tombol Preview ESC/POS untuk salin manual.');
            }
        }

        function printRawBt() {
            const bytes = new TextEncoder().encode(escPosText + '\n\n\n');
            let binary = '';
            bytes.forEach((b) => { binary += String.fromCharCode(b); });
            const base64 = btoa(binary);
            logPrint('rawbt');
            setStatus('Membuka RawBT untuk cetak Bluetooth Android...');
            window.location.href = 'rawbt:base64,' + base64;
        }

        async function printWebSerial() {
            if (!('serial' in navigator)) {
                setStatus('Browser ini belum mendukung Web Serial API. Gunakan Chrome/Edge desktop atau tombol Cetak Struk.');
                return;
            }
            try {
                const port = await navigator.serial.requestPort();
                await port.open({ baudRate: 9600 });
                const writer = port.writable.getWriter();
                const encoder = new TextEncoder();
                // ESC @ (init), text, feed 4 lines, GS V 0 (full cut)
                const init = new Uint8Array([0x1B, 0x40]);
                const body = encoder.encode(escPosText + '\n\n\n\n');
                const cut = new Uint8Array([0x1D, 0x56, 0x41, 0x03]);
                await writer.write(init);
                await writer.write(body);
                await writer.write(cut);
                writer.releaseLock();
                await port.close();
                await logPrint('web_serial');
                setStatus('Struk berhasil dikirim ke printer USB/Serial.');
            } catch (error) {
                setStatus('Pencetakan USB/Serial dibatalkan atau printer belum terhubung.');
            }
        }

        function togglePreview() {
            const el = document.getElementById('escpos-preview');
            el.hidden = !el.hidden;
        }

        @if ($autoPrint)
        window.addEventListener('load', () => {
            setTimeout(() => printBrowser(), 350);
        });
        @endif
    </script>
</body>
</html>
