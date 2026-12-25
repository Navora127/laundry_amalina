@extends('layouts.app')

@section('title', 'Manajemen Kasir - Admin Laundry Amalina')

@section('content')
<section
    class="container-app py-10 sm:py-14"
    x-data="{
        payModal: false,
        selectedOrder: { id: null, code: '', customer: '', total: 0, paid: 0, remaining: 0, action: '' },
        method: 'cash',
        amount: 0,
        received: 0,
        openReceipt: true,
        openPay(order) {
            this.selectedOrder = order;
            this.method = 'cash';
            this.amount = order.remaining;
            this.received = order.remaining;
            this.openReceipt = true;
            this.payModal = true;
        },
        setQuickCash(val) {
            this.received = Number(val);
        },
        get change() {
            return Math.max(0, Number(this.received || 0) - Number(this.amount || 0));
        },
        get cashShort() {
            return this.method === 'cash' && Number(this.received || 0) < Number(this.amount || 0);
        },
        get paymentInvalid() {
            return ! Number.isFinite(Number(this.amount))
                || Number(this.amount) < 1
                || Number(this.amount) > Number(this.selectedOrder.remaining);
        },
        format(value) {
            return new Intl.NumberFormat('id-ID').format(Number(value || 0));
        },
    }"
>
    <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="eyebrow">Point of Sale &amp; Struk</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Manajemen Kasir</h1>
            <p class="mt-2 text-slate-600">
                Kelola sesi laci kas, terima pembayaran, hitung kembalian, dan cetak struk thermal ({{ $receiptSettings['paper_width'] }}mm).
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if (auth()->user()->isAdmin())
                <a href="{{ route('admin.cashier.settings') }}" class="btn-secondary">
                    <x-toolbar-icon name="printer" class="h-4 w-4" />
                    Pengaturan Struk
                </a>
            @endif
            <a href="{{ route('admin.orders.walk-in.create') }}" class="btn-primary">
                + Transaksi Walk-In
            </a>
        </div>
    </div>

    <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="card p-5">
            <p class="text-sm text-slate-500">Kas masuk hari ini</p>
            <p class="mt-2 text-2xl font-bold text-brand-700">Rp{{ number_format($summary['total_paid'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-400">{{ $summary['transaction_count'] }} pembayaran lunas</p>
        </div>
        <div class="card p-5">
            <p class="text-sm text-slate-500">Tunai (Cash)</p>
            <p class="mt-2 text-2xl font-bold text-emerald-700">Rp{{ number_format($summary['cash_sales'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-400">Masuk laci kasir</p>
        </div>
        <div class="card p-5">
            <p class="text-sm text-slate-500">Non-Tunai</p>
            <p class="mt-2 text-2xl font-bold text-sky-700">Rp{{ number_format($summary['transfer_sales'] + $summary['qris_sales'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-400">Transfer Rp{{ number_format($summary['transfer_sales'], 0, ',', '.') }} &middot; QRIS Rp{{ number_format($summary['qris_sales'], 0, ',', '.') }}</p>
        </div>
        <div class="card p-5">
            <p class="text-sm text-slate-500">Belum lunas</p>
            <p class="mt-2 text-2xl font-bold text-amber-600">{{ $summary['unpaid_orders_count'] }}</p>
            <p class="mt-1 text-xs text-slate-400">Pesanan aktif menunggu bayar</p>
        </div>
        <div class="card p-5">
            <p class="text-sm text-slate-500">Struk dicetak</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $summary['printed_receipts_count'] }}</p>
            <p class="mt-1 text-xs text-slate-400">{{ $receiptSettings['printer_name'] !== '' ? $receiptSettings['printer_name'] : 'Printer '.$receiptSettings['paper_width'].'mm' }}</p>
        </div>
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-[1.25fr_.75fr]">
        <div class="card p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">Sesi Kasir (Laci Kas)</h2>
                    <p class="mt-1 text-sm text-slate-500">Buka kasir dengan modal awal dan tutup dengan hitung uang fisik untuk cek selisih.</p>
                </div>
                <span class="badge {{ $activeShift ? 'bg-emerald-100 text-emerald-800 ring-emerald-200' : 'bg-slate-100 text-slate-600 ring-slate-200' }}">
                    {{ $activeShift ? 'Sesi Aktif' : 'Belum Dibuka' }}
                </span>
            </div>

            @if ($activeShift && $activeShiftTotals)
                <div class="mt-5 flex items-start gap-3 rounded-xl border border-brand-100 bg-brand-50/70 p-4 text-sm text-brand-900">
                    <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-600 text-xs font-bold text-white">i</span>
                    <p class="leading-relaxed">
                        <strong>Hanya uang tunai yang dihitung di laci.</strong>
                        Pembayaran transfer dan QRIS tidak masuk ke laci, jadi tidak ditambahkan ke kas seharusnya.
                    </p>
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-xs font-semibold text-slate-600">Modal awal</p>
                        <p class="mt-1 text-lg font-bold text-slate-900">Rp{{ number_format($activeShift->opening_cash, 0, ',', '.') }}</p>
                        <p class="mt-1 text-xs leading-5 text-slate-500">Uang tunai yang disiapkan di laci saat sesi dibuka.</p>
                    </div>
                    <div class="rounded-xl bg-emerald-50 p-4">
                        <p class="text-xs font-semibold text-emerald-700">Total tunai sesi ini</p>
                        <p class="mt-1 text-lg font-bold text-emerald-800">Rp{{ number_format($activeShiftTotals['cash_sales'], 0, ',', '.') }}</p>
                        <p class="mt-1 text-xs leading-5 text-emerald-700">{{ $activeShiftTotals['cash_transaction_count'] }} transaksi tunai masuk ke laci.</p>
                    </div>
                    <div class="rounded-xl bg-sky-50 p-4">
                        <p class="text-xs font-semibold text-sky-700">Total non-tunai sesi ini</p>
                        <p class="mt-1 text-lg font-bold text-sky-800">Rp{{ number_format($activeShiftTotals['non_cash_sales'], 0, ',', '.') }}</p>
                        <p class="mt-1 text-xs leading-5 text-sky-700">{{ $activeShiftTotals['non_cash_transaction_count'] }} transaksi transfer/QRIS, tidak masuk laci.</p>
                    </div>
                    <div class="rounded-xl bg-brand-50 p-4">
                        <p class="text-xs font-semibold text-brand-700">Total kas seharusnya</p>
                        <p class="mt-1 text-lg font-bold text-brand-800">Rp{{ number_format($activeShiftTotals['expected_cash'], 0, ',', '.') }}</p>
                        <p class="mt-1 text-xs leading-5 text-brand-700">Modal awal + tunai sesi ini. Ini patokan jumlah uang fisik di laci.</p>
                    </div>
                </div>

                <div class="mt-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs leading-5 text-slate-600">
                    <span class="font-semibold text-slate-800">Rumus kas seharusnya:</span>
                    modal awal <strong>Rp{{ number_format($activeShift->opening_cash, 0, ',', '.') }}</strong>
                    + tunai sesi ini <strong>Rp{{ number_format($activeShiftTotals['cash_sales'], 0, ',', '.') }}</strong>
                    = <strong class="text-brand-800">Rp{{ number_format($activeShiftTotals['expected_cash'], 0, ',', '.') }}</strong>.
                    Non-tunai <strong>Rp{{ number_format($activeShiftTotals['non_cash_sales'], 0, ',', '.') }}</strong> tidak dihitung karena tidak berada di laci.
                </div>

                <p class="mt-3 text-xs text-slate-500">
                    Dibuka oleh <strong>{{ $activeShift->user?->name ?? '-' }}</strong> pada {{ $activeShift->opened_at->format('d M Y, H:i') }}
                    &middot; {{ $activeShiftTotals['transaction_count'] }} transaksi lunas
                    ({{ $activeShiftTotals['cash_transaction_count'] }} tunai, {{ $activeShiftTotals['non_cash_transaction_count'] }} non-tunai).
                </p>
                @if ($activeShift->opening_notes)
                    <p class="mt-1 text-xs text-slate-500">Catatan buka: &ldquo;{{ $activeShift->opening_notes }}&rdquo;</p>
                @endif

                <div class="mt-4 overflow-hidden rounded-xl border border-slate-200">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-slate-50 px-4 py-3">
                        <div>
                            <h3 class="text-sm font-semibold text-slate-800">Rincian transaksi sesi ini</h3>
                            <p class="mt-0.5 text-xs text-slate-500">Pembayaran lunas yang menjadi sumber angka tunai dan non-tunai di atas.</p>
                        </div>
                        <span class="badge bg-white text-slate-700 ring-slate-200">{{ $activeShiftTotals['transaction_count'] }} transaksi</span>
                    </div>
                    @if ($activeShiftPayments->isEmpty())
                        <p class="px-4 py-4 text-xs text-slate-500">Belum ada pembayaran lunas pada sesi ini.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-100 text-left text-xs">
                                <thead class="bg-white text-[11px] uppercase tracking-wide text-slate-400">
                                    <tr>
                                        <th class="px-4 py-2.5 font-semibold">Waktu</th>
                                        <th class="px-4 py-2.5 font-semibold">Pesanan</th>
                                        <th class="px-4 py-2.5 font-semibold">Metode</th>
                                        <th class="px-4 py-2.5 text-right font-semibold">Nominal</th>
                                        <th class="px-4 py-2.5 font-semibold">Masuk laci?</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($activeShiftPayments as $payment)
                                        <tr>
                                            <td class="whitespace-nowrap px-4 py-2.5 text-slate-600">{{ $payment->paid_at?->format('d M, H:i') ?? '-' }}</td>
                                            <td class="px-4 py-2.5">
                                                @if ($payment->order)
                                                    <a href="{{ route('admin.orders.show', $payment->order) }}" class="font-semibold text-slate-800 hover:text-brand-700">{{ $payment->order->code }}</a>
                                                    <p class="mt-0.5 text-slate-500">{{ $payment->order->customer_name }}</p>
                                                @else
                                                    <span class="text-slate-400">-</span>
                                                @endif
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-2.5">
                                                <span class="badge {{ $payment->method->value === 'cash' ? 'bg-emerald-100 text-emerald-800 ring-emerald-200' : 'bg-sky-100 text-sky-800 ring-sky-200' }}">{{ $payment->method->label() }}</span>
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-2.5 text-right font-semibold text-slate-800">Rp{{ number_format($payment->amount, 0, ',', '.') }}</td>
                                            <td class="whitespace-nowrap px-4 py-2.5 {{ $payment->method->value === 'cash' ? 'font-semibold text-emerald-700' : 'text-slate-500' }}">
                                                {{ $payment->method->value === 'cash' ? 'Ya, masuk laci' : 'Tidak, non-tunai' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="border-t border-slate-200 bg-slate-50 font-semibold text-slate-800">
                                    <tr>
                                        <td colspan="3" class="px-4 py-2.5 text-right">Total seluruh pembayaran lunas sesi ini</td>
                                        <td class="whitespace-nowrap px-4 py-2.5 text-right">Rp{{ number_format($activeShiftTotals['cash_sales'] + $activeShiftTotals['non_cash_sales'], 0, ',', '.') }}</td>
                                        <td class="whitespace-nowrap px-4 py-2.5 text-xs font-normal text-slate-500">Tunai masuk laci: Rp{{ number_format($activeShiftTotals['cash_sales'], 0, ',', '.') }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        @if ($activeShiftPayments->count() < $activeShiftTotals['transaction_count'])
                            <p class="border-t border-slate-100 px-4 py-2.5 text-xs text-slate-500">
                                Menampilkan {{ $activeShiftPayments->count() }} transaksi terbaru dari total {{ $activeShiftTotals['transaction_count'] }} transaksi.
                            </p>
                        @endif
                    @endif
                </div>

                <div class="mt-5 border-t border-slate-100 pt-5">
                    <h3 class="text-sm font-semibold text-slate-900">Cara menutup sesi &amp; menghitung laci</h3>
                    <ol class="mt-3 grid gap-2 text-xs leading-5 text-slate-600 sm:grid-cols-3">
                        <li class="rounded-xl bg-slate-50 p-3">
                            <span class="font-bold text-brand-700">1.</span>
                            <strong class="text-slate-800">Hitung uang fisik.</strong>
                            Jumlahkan semua uang kertas dan koin yang benar-benar ada di laci.
                        </li>
                        <li class="rounded-xl bg-slate-50 p-3">
                            <span class="font-bold text-brand-700">2.</span>
                            <strong class="text-slate-800">Masukkan totalnya.</strong>
                            Tulis total uang fisik yang sudah dihitung, bukan angka kas seharusnya.
                        </li>
                        <li class="rounded-xl bg-slate-50 p-3">
                            <span class="font-bold text-brand-700">3.</span>
                            <strong class="text-slate-800">Periksa selisih.</strong>
                            Hijau = sesuai, biru = lebih, merah = kurang. Tuliskan penyebabnya di catatan.
                        </li>
                    </ol>

                    <form
                        method="POST"
                        action="{{ route('admin.cashier.shifts.close', $activeShift) }}"
                        class="mt-4 space-y-3"
                        x-data="{
                            expected: {{ (int) $activeShiftTotals['expected_cash'] }},
                            closing: {{ old('closing_cash') !== null && old('closing_cash') !== '' ? (int) old('closing_cash') : 'null' }},
                            get hasClosing() {
                                return this.closing !== null && this.closing !== '' && ! Number.isNaN(Number(this.closing));
                            },
                            get diff() {
                                return this.hasClosing ? Number(this.closing) - this.expected : 0;
                            },
                            format(v) {
                                return new Intl.NumberFormat('id-ID').format(Math.abs(Number(v || 0)));
                            },
                            get statusText() {
                                if (! this.hasClosing) return 'Isi total uang fisik dulu';
                                if (this.diff === 0) return 'Sesuai (Rp0)';
                                return this.diff > 0 ? 'Lebih Rp' + this.format(this.diff) : 'Kurang Rp' + this.format(this.diff);
                            },
                            get statusClass() {
                                if (! this.hasClosing) return 'border-slate-200 bg-slate-50 text-slate-500';
                                if (this.diff === 0) return 'border-emerald-200 bg-emerald-50 text-emerald-800';
                                return this.diff > 0 ? 'border-sky-200 bg-sky-50 text-sky-800' : 'border-rose-200 bg-rose-50 text-rose-800';
                            },
                            get statusHelp() {
                                if (! this.hasClosing) return 'Masukkan jumlah uang yang benar-benar ada di laci.';
                                if (this.diff === 0) return 'Uang fisik sama dengan kas seharusnya.';
                                return this.diff > 0
                                    ? 'Uang fisik lebih banyak Rp' + this.format(this.diff) + ' dari kas seharusnya.'
                                    : 'Uang fisik kurang Rp' + this.format(this.diff) + ' dari kas seharusnya.';
                            },
                            get statusHelpClass() {
                                if (! this.hasClosing) return 'text-slate-500';
                                if (this.diff === 0) return 'text-emerald-700';
                                return this.diff > 0 ? 'text-sky-700' : 'text-rose-700';
                            }
                        }"
                        onsubmit="return confirm('Tutup sesi kasir sekarang? Pastikan total uang fisik di laci sudah dihitung.')"
                    >
                        @csrf
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="closing_cash" class="form-label">Total uang fisik di laci (Rp)</label>
                                <input id="closing_cash" name="closing_cash" type="number" min="0" inputmode="numeric" autocomplete="off" placeholder="Contoh: 150000" x-model.number="closing" class="form-input" required>
                                <p class="mt-1 text-xs leading-5 text-slate-500">Jumlah uang kertas + koin yang benar-benar ada di laci saat ini. Jangan masukkan transfer/QRIS.</p>
                                @error('closing_cash')<p class="form-error">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="form-label">Selisih uang fisik <span class="font-normal text-slate-400">(otomatis)</span></label>
                                <div class="flex min-h-[42px] items-center rounded-lg border px-3.5 py-2 text-sm font-semibold" :class="statusClass">
                                    <span x-text="statusText">Isi total uang fisik dulu</span>
                                </div>
                                <p class="mt-1 text-xs leading-5" :class="statusHelpClass" x-text="statusHelp">Masukkan jumlah uang yang benar-benar ada di laci.</p>
                            </div>
                        </div>
                        <div>
                            <label for="closing_notes" class="form-label">Catatan tutup kasir (opsional)</label>
                            <input id="closing_notes" name="closing_notes" value="{{ old('closing_notes') }}" class="form-input" placeholder="Contoh: uang receh untuk kembalian / disetor ke pemilik">
                            <p class="mt-1 text-xs text-slate-500">Sebaiknya tulis penyebab jika ada selisih.</p>
                            @error('closing_notes')<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="flex flex-wrap items-center gap-3">
                            <button type="submit" class="btn-danger" :disabled="!hasClosing">Hitung &amp; Tutup Sesi Kasir</button>
                            <p class="text-xs text-slate-500" x-show="!hasClosing">Tombol aktif setelah total uang fisik diisi.</p>
                        </div>
                    </form>
                </div>
            @else
                <div class="mt-5 rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <h3 class="text-sm font-semibold text-slate-900">Belum ada sesi kasir yang aktif</h3>
                    <p class="mt-1 text-xs leading-5 text-slate-600">
                        Buka sesi sebelum mulai menerima pembayaran. <strong>Modal awal</strong> adalah uang tunai yang disiapkan di laci untuk kembalian, bukan saldo pemilik.
                    </p>
                </div>
                <form method="POST" action="{{ route('admin.cashier.shifts.open') }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                    @csrf
                    <div>
                        <label for="opening_cash" class="form-label">Modal awal laci (Rp)</label>
                        <input id="opening_cash" name="opening_cash" type="number" min="0" inputmode="numeric" value="{{ old('opening_cash', 100000) }}" class="form-input" required>
                        <p class="mt-1 text-xs leading-5 text-slate-500">Isi Rp0 jika laci memang kosong saat sesi dibuka.</p>
                        @error('opening_cash')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="opening_notes" class="form-label">Catatan buka (opsional)</label>
                        <input id="opening_notes" name="opening_notes" value="{{ old('opening_notes') }}" class="form-input" placeholder="Contoh: shift pagi / modal kembalian">
                        <p class="mt-1 text-xs leading-5 text-slate-500">Catatan membantu saat menutup sesi nanti.</p>
                        @error('opening_notes')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="btn-primary">Buka Sesi Kasir</button>
                    </div>
                </form>
            @endif
        </div>

        <div class="card p-6">
            <h2 class="text-lg font-semibold text-slate-900">Riwayat Sesi Kasir</h2>
            <p class="mt-1 text-sm text-slate-500">6 sesi terakhir. Rincian kas membantu mencocokkan uang fisik saat tutup sesi.</p>

            <div class="mt-4 space-y-3">
                @forelse ($recentShifts as $shift)
                    @php
                        $isActiveHistoryShift = $shift->isOpen() && $activeShift && $shift->id === $activeShift->id;
                        $historyCashSales = $isActiveHistoryShift ? $activeShiftTotals['cash_sales'] : (int) $shift->total_cash_sales;
                        $historyNonCashSales = $isActiveHistoryShift ? $activeShiftTotals['non_cash_sales'] : (int) $shift->total_non_cash_sales;
                        $historyExpectedCash = $isActiveHistoryShift ? $activeShiftTotals['expected_cash'] : (int) $shift->expected_cash;
                    @endphp
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-3.5 text-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-semibold text-slate-800">{{ $shift->opened_at->format('d M Y, H:i') }}</span>
                            <span class="badge {{ $shift->isOpen() ? 'bg-emerald-100 text-emerald-800 ring-emerald-200' : 'bg-slate-200 text-slate-700 ring-slate-300' }}">
                                {{ $shift->status->label() }}
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">
                            Kasir: {{ $shift->user?->name ?? '-' }}
                            @if (! $shift->isOpen() && $shift->closed_at)
                                &middot; Tutup {{ $shift->closed_at->format('H:i') }}
                            @endif
                        </p>

                        <div class="mt-2 grid gap-x-4 gap-y-1 text-xs sm:grid-cols-2">
                            <span class="text-slate-600">Modal awal: <strong>Rp{{ number_format($shift->opening_cash, 0, ',', '.') }}</strong></span>
                            <span class="text-slate-600">Tunai: <strong>Rp{{ number_format($historyCashSales, 0, ',', '.') }}</strong></span>
                            <span class="text-slate-600">Non-tunai: <strong>Rp{{ number_format($historyNonCashSales, 0, ',', '.') }}</strong></span>
                            <span class="text-slate-600">Kas seharusnya: <strong>Rp{{ number_format($historyExpectedCash, 0, ',', '.') }}</strong></span>
                            @if (! $shift->isOpen())
                                @php
                                    $historyDifference = (int) $shift->difference_amount;
                                @endphp
                                <span class="text-slate-600">Uang fisik: <strong>Rp{{ number_format((int) $shift->closing_cash, 0, ',', '.') }}</strong></span>
                                <span class="{{ $historyDifference === 0 ? 'text-emerald-700' : ($historyDifference > 0 ? 'text-sky-700' : 'text-rose-700') }} font-semibold">
                                    Selisih:
                                    {{ $historyDifference === 0 ? 'Sesuai' : ($historyDifference > 0 ? 'Lebih Rp'.number_format($historyDifference, 0, ',', '.') : 'Kurang Rp'.number_format(abs($historyDifference), 0, ',', '.')) }}
                                </span>
                            @else
                                <span class="font-medium text-emerald-700 sm:col-span-2">Sesi masih berjalan. Uang fisik dihitung saat sesi ditutup.</span>
                            @endif
                            @if (! $shift->isOpen() && $shift->closing_notes)
                                <span class="text-slate-500 sm:col-span-2">Catatan: {{ $shift->closing_notes }}</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Belum ada riwayat sesi kasir.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="mt-10">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-xl font-bold text-slate-900">Antrian Pembayaran &amp; Cetak Struk</h2>
                <p class="mt-1 text-sm text-slate-500">Pilih pesanan untuk memproses pembayaran tunai/transfer/QRIS atau langsung cetak struk thermal.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.cashier.index', array_filter(['search' => $search])) }}" class="{{ $filter === '' ? 'bg-brand-600 text-white' : 'bg-white text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50' }} rounded-lg px-3 py-1.5 text-xs font-semibold transition">Semua</a>
                <a href="{{ route('admin.cashier.index', array_filter(['payment' => 'unpaid', 'search' => $search])) }}" class="{{ $filter === 'unpaid' ? 'bg-amber-600 text-white' : 'bg-white text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50' }} rounded-lg px-3 py-1.5 text-xs font-semibold transition">Belum Lunas</a>
                <a href="{{ route('admin.cashier.index', array_filter(['payment' => 'paid', 'search' => $search])) }}" class="{{ $filter === 'paid' ? 'bg-emerald-600 text-white' : 'bg-white text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50' }} rounded-lg px-3 py-1.5 text-xs font-semibold transition">Lunas</a>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.cashier.index') }}" class="card mt-4 grid gap-3 p-4 sm:grid-cols-[1fr_auto]">
            @if ($filter !== '')
                <input type="hidden" name="payment" value="{{ $filter }}">
            @endif
            <input name="search" value="{{ $search }}" class="form-input" placeholder="Cari kode pesanan, nama pelanggan, atau nomor WA">
            <button type="submit" class="btn-primary">Cari</button>
        </form>

        <div class="card mt-5 overflow-hidden">
            @if ($orders->isEmpty())
                <div class="p-8">
                    <x-empty-state title="Tidak ada transaksi" description="Buat transaksi walk-in baru atau ubah kata kunci pencarian." />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-3 font-semibold">Kode</th>
                                <th class="px-5 py-3 font-semibold">Pelanggan</th>
                                <th class="px-5 py-3 font-semibold">Total</th>
                                <th class="px-5 py-3 font-semibold">Dibayar / Sisa</th>
                                <th class="px-5 py-3 font-semibold">Status Bayar</th>
                                <th class="px-5 py-3 text-right font-semibold">Aksi Kasir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($orders as $order)
                                @php
                                    $paidAmount = (int) $order->payments->where('status', \App\Enums\PaymentStatus::Paid)->sum('amount');
                                    $remaining = max(0, (int) $order->final_total - $paidAmount);
                                @endphp
                                <tr class="hover:bg-slate-50">
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <a href="{{ route('admin.orders.show', $order) }}" class="font-semibold text-slate-900 hover:text-brand-700">{{ $order->code }}</a>
                                        <p class="mt-0.5 text-xs text-slate-400">{{ $order->created_at->format('d M Y H:i') }} &middot; {{ $order->source->label() }}</p>
                                    </td>
                                    <td class="px-5 py-4">
                                        <p class="font-medium text-slate-800">{{ $order->customer_name }}</p>
                                        <p class="text-xs text-slate-500">{{ $order->customer_phone_e164 }}</p>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 font-bold text-slate-900">
                                        Rp{{ number_format($order->final_total, 0, ',', '.') }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-xs">
                                        <p class="text-emerald-700">Masuk: Rp{{ number_format($paidAmount, 0, ',', '.') }}</p>
                                        @if ($remaining > 0)
                                            <p class="mt-0.5 font-semibold text-amber-700">Sisa: Rp{{ number_format($remaining, 0, ',', '.') }}</p>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="badge {{ $order->payment_status->value === 'paid' ? 'bg-emerald-100 text-emerald-800 ring-emerald-200' : ($order->payment_status->value === 'pending' ? 'bg-sky-100 text-sky-800 ring-sky-200' : 'bg-amber-100 text-amber-800 ring-amber-200') }}">
                                            {{ $order->payment_status->label() }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-right">
                                        <div class="inline-flex flex-wrap justify-end gap-2">
                                            @if ($remaining > 0)
                                                <button
                                                    type="button"
                                                    class="btn-primary !px-3 !py-1.5 !text-xs"
                                                    @click="openPay({
                                                        id: {{ $order->id }},
                                                        code: @js($order->code),
                                                        customer: @js($order->customer_name),
                                                        total: {{ (int) $order->final_total }},
                                                        paid: {{ $paidAmount }},
                                                        remaining: {{ $remaining }},
                                                        action: @js(route('admin.orders.payments.store', $order)),
                                                    })"
                                                >
                                                    Bayar
                                                </button>
                                            @endif
                                            <a
                                                href="{{ route('admin.cashier.receipt', $order) }}"
                                                target="_blank"
                                                rel="noopener"
                                                class="btn-secondary !px-3 !py-1.5 !text-xs"
                                            >
                                                <x-toolbar-icon name="printer" class="h-3.5 w-3.5" />
                                                Struk
                                            </a>
                                            <a href="{{ route('admin.orders.show', $order) }}" class="rounded-lg px-2 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100 hover:text-slate-900">
                                                Detail
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-100 px-5 py-4">
                    {{ $orders->links() }}
                </div>
            @endif
        </div>
    </div>

    <div
        x-show="payModal"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs"
        @keydown.escape.window="payModal = false"
    >
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl" @click.away="payModal = false">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-brand-600">Pembayaran Kasir</p>
                    <h3 class="mt-1 text-xl font-bold text-slate-900" x-text="selectedOrder.code"></h3>
                    <p class="text-sm text-slate-500" x-text="selectedOrder.customer"></p>
                </div>
                <button type="button" @click="payModal = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700" aria-label="Tutup">&times;</button>
            </div>

            <div class="mt-4 flex items-center justify-between rounded-xl bg-brand-50 px-4 py-3">
                <span class="text-sm font-medium text-brand-900">Sisa Tagihan</span>
                <span class="text-lg font-bold text-brand-800">Rp<span x-text="format(selectedOrder.remaining)"></span></span>
            </div>

            <form method="POST" :action="selectedOrder.action" class="mt-5 space-y-4">
                @csrf
                <div>
                    <label for="pay-method" class="form-label">Metode Pembayaran</label>
                    <select id="pay-method" name="method" x-model="method" class="form-input" required>
                        <option value="cash">Tunai (Laci Kasir)</option>
                        <option value="qris">QRIS</option>
                        <option value="transfer">Transfer Bank</option>
                    </select>
                </div>

                <div>
                    <label for="pay-amount" class="form-label">Nominal Dibayar (Rp)</label>
                    <input id="pay-amount" name="amount" type="number" min="1" :max="selectedOrder.remaining" x-model.number="amount" class="form-input" required>
                    <p class="mt-1 text-xs text-rose-600" x-show="paymentInvalid" x-cloak>Nominal harus antara Rp1 dan sisa tagihan (Rp<span x-text="format(selectedOrder.remaining)"></span>).</p>
                </div>

                <div x-show="method === 'cash'" x-cloak class="space-y-3 rounded-xl bg-slate-50 p-4">
                    <div>
                        <label for="pay-received" class="form-label">Uang Diterima (Rp)</label>
                        <input id="pay-received" name="received_amount" type="number" min="1" x-model.number="received" class="form-input" :disabled="method !== 'cash'">
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" @click="setQuickCash(amount)" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:border-brand-400 hover:bg-brand-50">Uang pas</button>
                        <button type="button" @click="setQuickCash(20000)" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:border-brand-400 hover:bg-brand-50">20rb</button>
                        <button type="button" @click="setQuickCash(50000)" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:border-brand-400 hover:bg-brand-50">50rb</button>
                        <button type="button" @click="setQuickCash(100000)" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:border-brand-400 hover:bg-brand-50">100rb</button>
                        <button type="button" @click="setQuickCash(200000)" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:border-brand-400 hover:bg-brand-50">200rb</button>
                    </div>
                    <div class="flex items-center justify-between border-t border-slate-200 pt-2.5 text-sm">
                        <span class="font-medium text-slate-600">Kembalian</span>
                        <span class="text-base font-bold" :class="cashShort ? 'text-rose-600' : 'text-emerald-700'" x-text="cashShort ? 'Kurang Rp' + format(amount - received) : 'Rp' + format(change)"></span>
                    </div>
                </div>

                <div x-show="method !== 'cash'" x-cloak>
                    <label for="pay-ref" class="form-label">Nomor Referensi (opsional)</label>
                    <input id="pay-ref" name="reference_number" class="form-input" placeholder="ID transaksi QRIS / bukti transfer">
                </div>

                <label class="flex items-center gap-2.5 text-sm text-slate-700">
                    <input type="checkbox" name="open_receipt" value="1" x-model="openReceipt" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                    <span>Langsung buka &amp; cetak struk setelah disimpan</span>
                </label>

                <div class="flex gap-2 pt-2">
                    <button type="button" @click="payModal = false" class="btn-secondary flex-1">Batal</button>
                    <button type="submit" class="btn-primary flex-1" :disabled="cashShort || paymentInvalid">Simpan Pembayaran</button>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection
