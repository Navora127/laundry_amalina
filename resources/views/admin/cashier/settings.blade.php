@extends('layouts.app')

@section('title', 'Pengaturan Struk & Printer — Admin Laundry Amalina')

@section('content')
<section
    class="container-app py-10 sm:py-14"
    x-data="{
        storeName: @js(old('store_name', $settings['store_name'])),
        storePhone: @js(old('store_phone', $settings['store_phone'])),
        storeAddress: @js(old('store_address', $settings['store_address'])),
        paperWidth: {{ (int) old('paper_width', $settings['paper_width']) }},
        headerNote: @js(old('header_note', $settings['header_note'])),
        footerNote: @js(old('footer_note', $settings['footer_note'])),
        showPhone: {{ old('show_customer_phone', $settings['show_customer_phone']) ? 'true' : 'false' }},
        showCashier: {{ old('show_cashier_name', $settings['show_cashier_name']) ? 'true' : 'false' }},
    }"
>
    <a href="{{ route('admin.cashier.index') }}" class="text-sm font-semibold text-brand-700 hover:text-brand-800">&larr; Kembali ke manajemen kasir</a>

    <div class="mt-5 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="eyebrow">Konfigurasi Printer</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Pengaturan Struk &amp; Printer</h1>
            <p class="mt-2 text-slate-600">Sesuaikan identitas toko, ukuran kertas thermal (58mm/80mm), dan isi struk sebelum dihubungkan ke alat cetak.</p>
        </div>
        @if ($sampleOrder)
            <a href="{{ route('admin.cashier.receipt', $sampleOrder) }}" target="_blank" rel="noopener" class="btn-secondary">
                <x-toolbar-icon name="printer" class="h-4 w-4" />
                Tes Cetak ({{ $sampleOrder->code }})
            </a>
        @endif
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-[1.15fr_.85fr]">
        <form method="POST" action="{{ route('admin.cashier.settings.update') }}" class="card space-y-5 p-6">
            @csrf
            @method('PUT')

            <h2 class="text-lg font-semibold text-slate-900">Identitas Toko di Struk</h2>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="store_name" class="form-label">Nama Toko</label>
                    <input id="store_name" name="store_name" x-model="storeName" class="form-input" required>
                    @error('store_name')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="store_phone" class="form-label">Nomor Telepon / WA Toko</label>
                    <input id="store_phone" name="store_phone" x-model="storePhone" class="form-input" placeholder="+6281234567890">
                    @error('store_phone')<p class="form-error">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label for="store_address" class="form-label">Alamat Toko</label>
                <input id="store_address" name="store_address" x-model="storeAddress" class="form-input" placeholder="Jl. Contoh No. 12, Jakarta">
                @error('store_address')<p class="form-error">{{ $message }}</p>@enderror
            </div>

            <div class="border-t border-slate-100 pt-5">
                <h2 class="text-lg font-semibold text-slate-900">Ukuran Kertas &amp; Alat Cetak</h2>

                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="paper_width" class="form-label">Lebar Kertas</label>
                        <select id="paper_width" name="paper_width" x-model.number="paperWidth" class="form-input">
                            <option value="58">58mm (Bluetooth / Mini)</option>
                            <option value="80">80mm (Kasir Desktop)</option>
                        </select>
                        @error('paper_width')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="print_copies" class="form-label">Jumlah Rangkap</label>
                        <input id="print_copies" name="print_copies" type="number" min="1" max="3" value="{{ old('print_copies', $settings['print_copies']) }}" class="form-input">
                        @error('print_copies')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="printer_name" class="form-label">Label Printer (opsional)</label>
                        <input id="printer_name" name="printer_name" value="{{ old('printer_name', $settings['printer_name']) }}" class="form-input" placeholder="Epson TM-T82 / VSC 58mm">
                        @error('printer_name')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            <div class="border-t border-slate-100 pt-5">
                <h2 class="text-lg font-semibold text-slate-900">Catatan Header &amp; Footer</h2>
                <div class="mt-4 space-y-4">
                    <div>
                        <label for="header_note" class="form-label">Tagline / Header (opsional)</label>
                        <input id="header_note" name="header_note" x-model="headerNote" class="form-input" placeholder="Laundry Bersih, Rapi & Wangi">
                        @error('header_note')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="footer_note" class="form-label">Catatan Kaki / Footer (opsional)</label>
                        <textarea id="footer_note" name="footer_note" rows="3" x-model="footerNote" class="form-input"></textarea>
                        @error('footer_note')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            <div class="space-y-2.5 border-t border-slate-100 pt-5">
                <label class="flex items-center gap-2.5 text-sm text-slate-700">
                    <input type="checkbox" name="show_customer_phone" value="1" x-model="showPhone" class="h-4 w-4 rounded border-slate-300 text-brand-600">
                    <span>Tampilkan nomor telepon/WA pelanggan di struk</span>
                </label>
                <label class="flex items-center gap-2.5 text-sm text-slate-700">
                    <input type="checkbox" name="show_cashier_name" value="1" x-model="showCashier" class="h-4 w-4 rounded border-slate-300 text-brand-600">
                    <span>Tampilkan nama kasir yang memproses transaksi</span>
                </label>
                <label class="flex items-center gap-2.5 text-sm text-slate-700">
                    <input type="checkbox" name="auto_print" value="1" @checked(old('auto_print', $settings['auto_print'])) class="h-4 w-4 rounded border-slate-300 text-brand-600">
                    <span>Otomatis buka dialog cetak saat halaman struk dibuka</span>
                </label>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="btn-primary">Simpan Pengaturan Struk</button>
            </div>
        </form>

        <div class="space-y-6">
            <div class="card p-6">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-slate-900">Preview Struk</h2>
                    <span class="badge bg-brand-50 text-brand-700 ring-brand-200" x-text="paperWidth + 'mm'"></span>
                </div>

                <div
                    class="mx-auto mt-5 border border-dashed border-slate-400 bg-white p-3 font-mono text-[11px] leading-snug text-black shadow-sm transition-all"
                    :style="paperWidth === 80 ? 'width: 302px' : 'width: 220px'"
                >
                    <div class="text-center">
                        <p class="text-sm font-bold" x-text="storeName || 'Laundry Amalina'"></p>
                        <p class="text-[10px]" x-show="storeAddress" x-text="storeAddress"></p>
                        <p class="text-[10px]" x-show="storePhone" x-text="storePhone"></p>
                        <p class="mt-0.5 text-[10px]" x-show="headerNote" x-text="headerNote"></p>
                    </div>
                    <hr class="my-2 border-t-2 border-black">
                    <div class="flex justify-between"><span>No. Order</span><span class="font-bold">LDR-CONTOH-01</span></div>
                    <div class="flex justify-between"><span>Tanggal</span><span>{{ now()->format('d/m/Y H:i') }}</span></div>
                    <div class="flex justify-between" x-show="showCashier"><span>Kasir</span><span>{{ auth()->user()->name }}</span></div>
                    <div class="flex justify-between"><span>Pelanggan</span><span>Budi Santoso</span></div>
                    <div class="flex justify-between" x-show="showPhone"><span>Telp/WA</span><span>+628123456789</span></div>
                    <hr class="my-2 border-dashed border-black">
                    <div>
                        <p class="font-bold">Cuci Komplit Reguler</p>
                        <div class="flex justify-between"><span>3 kg x Rp8.000</span><span>Rp24.000</span></div>
                    </div>
                    <hr class="my-2 border-t-2 border-black">
                    <div class="flex justify-between text-xs font-bold"><span>TOTAL</span><span>Rp24.000</span></div>
                    <hr class="my-2 border-dashed border-black">
                    <div class="flex justify-between"><span>Tunai Diterima</span><span>Rp50.000</span></div>
                    <div class="flex justify-between"><span>Kembalian</span><span>Rp26.000</span></div>
                    <div class="flex justify-between"><span>Status Bayar</span><span class="font-bold">LUNAS</span></div>
                    <hr class="my-2 border-dashed border-black">
                    <p class="text-center text-[10px]" x-show="footerNote" x-text="footerNote"></p>
                </div>
            </div>

            <div class="card p-6 text-sm text-slate-600">
                <h2 class="text-base font-semibold text-slate-900">Panduan Hubungkan Alat Cetak Struk</h2>
                <ul class="mt-3 list-disc space-y-2 pl-5">
                    <li><strong>Printer USB / LAN Windows (58mm/80mm):</strong> install driver printer, buka halaman struk, klik <em>Cetak Struk</em>, pilih printer thermal, matikan margin &amp; header/footer browser.</li>
                    <li><strong>Printer Thermal USB Langsung (Chrome/Edge):</strong> klik <em>Cetak USB/Serial (ESC/POS)</em> untuk mengirim perintah cetak &amp; potong kertas langsung tanpa dialog print.</li>
                    <li><strong>Printer Bluetooth (Android):</strong> install aplikasi RawBT, lalu klik <em>Bluetooth (RawBT)</em> pada halaman struk.</li>
                    <li><strong>Integrasi Eksternal:</strong> tersedia endpoint JSON <code>/admin/cashier/orders/{id}/receipt/payload</code> dan teks <code>/admin/cashier/orders/{id}/receipt/text</code>.</li>
                </ul>
            </div>
        </div>
    </div>
</section>
@endsection
