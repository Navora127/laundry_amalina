@extends('layouts.app')

@section('title', $order->code.' — Admin Laundry Amalina')

@section('content')
<section class="container-app py-10 sm:py-14">
    <a href="{{ route('admin.orders.index') }}" class="text-sm font-semibold text-brand-700 hover:text-brand-800">← Kembali ke pesanan</a>
    <div class="mt-5 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between"><div><p class="text-sm font-semibold uppercase tracking-[0.18em] text-brand-600">Detail operasional</p><h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ $order->code }}</h1><p class="mt-2 text-sm text-slate-500">{{ $order->customer_name }} · {{ $order->customer_phone_e164 }} · {{ $order->created_at->format('d M Y, H:i') }}</p></div><div class="flex flex-wrap items-center gap-3"><x-status-badge :status="$order->status" /><a href="{{ route('admin.cashier.receipt', $order) }}" target="_blank" rel="noopener" class="btn-primary"><x-toolbar-icon name="printer" class="h-4 w-4" />Cetak Struk</a><div x-data="{ sending: false, message: '', error: '' }"><button type="button" class="btn-secondary" :disabled="sending" @click="sending = true; message = ''; error = ''; fetch('{{ route('admin.orders.whatsapp', $order) }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' } }).then(response => response.json()).then(data => { window.open(data.url, '_blank', 'noopener'); message = data.message; }).catch(() => { error = 'Gagal menyiapkan WhatsApp.'; }).finally(() => sending = false)">Kirim WA</button><span x-show="message" x-text="message" class="mt-2 block max-w-xs text-xs text-emerald-700"></span><span x-show="error" x-text="error" class="mt-2 block max-w-xs text-xs text-rose-700"></span></div></div></div>
    <div class="mt-8 grid gap-6 lg:grid-cols-[1.15fr_.85fr]">
        <div class="space-y-6">
            <div class="card p-6"><div class="flex items-center justify-between gap-4"><h2 class="text-lg font-semibold text-slate-900">Verifikasi item dan berat</h2><span class="text-xs text-slate-400">Harga server</span></div><form method="POST" action="{{ route('admin.orders.recalculate', $order) }}" class="mt-5 space-y-4">@csrf<div class="space-y-3">@foreach ($order->items as $item)<div class="grid gap-3 rounded-xl bg-slate-50 p-4 sm:grid-cols-[1fr_120px_180px] sm:items-end"><div><p class="text-sm font-semibold text-slate-800">{{ $item->service_name }}</p><p class="mt-1 text-xs text-slate-500">Estimasi {{ $item->estimated_qty }} {{ $item->service_unit->value }} · Rp{{ number_format($item->minimumUnitPrice(), 0, ',', '.') }}@if ($item->hasPriceRangeSnapshot()) - Rp{{ number_format($item->maximumUnitPrice(), 0, ',', '.') }}@endif/{{ $item->service_unit->value }}</p><input type="hidden" name="items[{{ $item->id }}][order_item_id]" value="{{ $item->id }}"></div><div><label for="actual-{{ $item->id }}" class="form-label">Qty aktual ({{ $item->service_unit->value }})</label><input id="actual-{{ $item->id }}" name="items[{{ $item->id }}][actual_qty]" type="number" step="0.01" min="0.01" max="9999.99" value="{{ old('items.'.$item->id.'.actual_qty', $item->actual_qty ?: $item->estimated_qty) }}" required class="form-input"></div>@if ($item->hasPriceRangeSnapshot())<div><label for="unit-price-{{ $item->id }}" class="form-label">Harga satuan (Rp)</label><input id="unit-price-{{ $item->id }}" name="items[{{ $item->id }}][unit_price]" type="number" step="1" min="{{ $item->minimumUnitPrice() }}" max="{{ $item->maximumUnitPrice() }}" value="{{ old('items.'.$item->id.'.unit_price', $item->unit_price) }}" required class="form-input"><p class="mt-1 text-[11px] text-slate-500">Rentang Rp{{ number_format($item->minimumUnitPrice(), 0, ',', '.') }} - Rp{{ number_format($item->maximumUnitPrice(), 0, ',', '.') }}</p></div>@else<input type="hidden" name="items[{{ $item->id }}][unit_price]" value="{{ $item->unit_price }}">@endif</div>@endforeach</div><div><label for="recalc-note" class="form-label">Catatan (opsional)</label><textarea id="recalc-note" name="note" rows="2" class="form-input" placeholder="Contoh: berat aktual setelah pengeringan">{{ old('note') }}</textarea></div>@if ($errors->any())<div class="rounded-xl bg-rose-50 p-3 text-xs text-rose-700">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif<button class="btn-primary" @disabled($order->status->isTerminal())>Hitung harga final</button><p class="text-xs text-slate-500">Harga satuan dapat disesuaikan dalam rentang layanan. Jika perubahan melewati 10%, sistem meminta persetujuan pelanggan.</p></form></div>
            <div class="card p-6"><h2 class="text-lg font-semibold text-slate-900">Riwayat status</h2><div class="mt-5 space-y-5">@forelse ($order->statusLogs->sortBy('created_at') as $log)<div class="flex gap-3"><span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full bg-brand-500"></span><div><p class="text-sm font-semibold text-slate-800">{{ $log->to_status->label() }}@if ($log->from_status)<span class="font-normal text-slate-400"> dari {{ $log->from_status->label() }}</span>@endif</p><p class="mt-1 text-xs text-slate-500">{{ $log->created_at->format('d M Y, H:i') }}{{ $log->creator?->name ? ' · '.$log->creator->name : '' }}</p>@if ($log->note)<p class="mt-1 text-xs text-slate-600">{{ $log->note }}</p>@endif</div></div>@empty<p class="text-sm text-slate-500">Belum ada riwayat status.</p>@endforelse</div></div>
        </div>
        <div class="space-y-6">
            <div class="card p-6"><h2 class="text-lg font-semibold text-slate-900">Ringkasan harga</h2><dl class="mt-4 space-y-3 text-sm"><div class="flex justify-between"><dt class="text-slate-500">Estimasi subtotal</dt><dd class="font-medium">Rp{{ number_format($order->estimated_subtotal, 0, ',', '.') }}</dd></div><div class="flex justify-between"><dt class="text-slate-500">Final subtotal</dt><dd class="font-medium">Rp{{ number_format($order->final_subtotal, 0, ',', '.') }}</dd></div><div class="flex justify-between"><dt class="text-slate-500">Diskon</dt><dd class="font-medium">-Rp{{ number_format($order->discount_amount, 0, ',', '.') }}</dd></div><div class="flex justify-between"><dt class="text-slate-500">Biaya antar</dt><dd class="font-medium">Rp{{ number_format($order->delivery_fee, 0, ',', '.') }}</dd></div><div class="flex justify-between border-t border-slate-100 pt-3 text-base"><dt class="font-semibold">Total akhir</dt><dd class="font-bold text-brand-700">Rp{{ number_format($order->final_total, 0, ',', '.') }}</dd></div></dl></div>
            <div class="card p-6"><h2 class="text-lg font-semibold text-slate-900">Lampiran</h2><div class="mt-3 space-y-2">@forelse ($order->attachments as $attachment)<div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 p-3 text-sm"><span>{{ $attachment->type->label() }} · {{ $attachment->original_name }}</span><span class="text-xs text-slate-400">{{ number_format($attachment->size / 1024, 1) }} KB</span></div>@empty<p class="text-sm text-slate-500">Belum ada lampiran.</p>@endforelse</div><form method="POST" action="{{ route('admin.orders.attachments.store', $order) }}" enctype="multipart/form-data" class="mt-4 space-y-3 border-t border-slate-100 pt-4">@csrf<select name="type" class="form-input"><option value="weighing_proof">Bukti timbangan</option><option value="order_photo">Foto pesanan</option><option value="other">Lainnya</option></select><input name="file" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" class="form-input" required><button class="btn-secondary w-full">Unggah lampiran</button></form></div>
            <div class="card p-6">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold text-slate-900">Pembayaran</h2>
                    <span class="badge {{ $order->payment_status->value === 'paid' ? 'bg-emerald-100 text-emerald-800 ring-emerald-200' : 'bg-amber-100 text-amber-800 ring-amber-200' }}">{{ $order->payment_status->label() }}</span>
                </div>

                <dl class="mt-4 grid grid-cols-2 gap-2 text-xs">
                    <div class="rounded-xl bg-slate-50 p-3">
                        <dt class="text-slate-500">Total tagihan</dt>
                        <dd class="mt-1 text-sm font-bold text-slate-900">Rp{{ number_format($order->final_total, 0, ',', '.') }}</dd>
                    </div>
                    <div class="rounded-xl bg-emerald-50 p-3">
                        <dt class="text-emerald-700">Sudah dibayar</dt>
                        <dd class="mt-1 text-sm font-bold text-emerald-800">Rp{{ number_format($paidAmount, 0, ',', '.') }}</dd>
                    </div>
                    <div class="col-span-2 rounded-xl bg-brand-50 p-3">
                        <dt class="text-brand-700">Sisa tagihan</dt>
                        <dd class="mt-1 text-lg font-bold text-brand-800">Rp{{ number_format($remainingAmount, 0, ',', '.') }}</dd>
                    </div>
                </dl>

                <div class="mt-4 space-y-3">
                    @forelse ($order->payments as $payment)
                        <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 p-3">
                            <div>
                                <p class="text-sm font-semibold text-slate-800">{{ $payment->method->label() }} &middot; Rp{{ number_format($payment->amount, 0, ',', '.') }}</p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $payment->status->label() }}
                                    @if ($payment->reference_number)
                                        &middot; {{ $payment->reference_number }}
                                    @endif
                                    @if (is_array($payment->metadata) && isset($payment->metadata['received_amount']))
                                        &middot; Diterima Rp{{ number_format($payment->metadata['received_amount'], 0, ',', '.') }}
                                        &middot; Kembalian Rp{{ number_format($payment->metadata['change_amount'] ?? 0, 0, ',', '.') }}
                                    @endif
                                </p>
                            </div>
                            @if ($payment->status->value === 'pending')
                                <form method="POST" action="{{ route('admin.payments.verify', $payment) }}">
                                    @csrf
                                    <button class="text-xs font-semibold text-brand-700">Verifikasi</button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada pembayaran.</p>
                    @endforelse
                </div>

                @if ($remainingAmount > 0)
                    <form method="POST" action="{{ route('admin.orders.payments.store', $order) }}" enctype="multipart/form-data" class="mt-4 space-y-3 border-t border-slate-100 pt-4" x-data="{ method: 'cash' }">
                        @csrf
                        <div class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2.5 text-xs text-amber-800">
                            Sisa tagihan yang harus dibayar: <strong>Rp{{ number_format($remainingAmount, 0, ',', '.') }}</strong>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="admin-payment-method" class="form-label">Metode pembayaran</label>
                                <select id="admin-payment-method" name="method" x-model="method" class="form-input" required>
                                    <option value="cash">Tunai</option>
                                    <option value="transfer">Transfer</option>
                                    <option value="qris">QRIS</option>
                                </select>
                            </div>
                            <div>
                                <label for="admin-payment-amount" class="form-label">Nominal dibayar (Rp)</label>
                                <input id="admin-payment-amount" name="amount" type="number" min="1" max="{{ $remainingAmount }}" value="{{ old('amount', $remainingAmount) }}" class="form-input" required>
                                <p class="mt-1 text-[11px] text-slate-500">Maksimal Rp{{ number_format($remainingAmount, 0, ',', '.') }}. Bisa diubah untuk pembayaran sebagian.</p>
                            </div>
                        </div>
                        <div x-show="method === 'cash'" x-cloak>
                            <label for="admin-payment-received" class="form-label">Uang diterima (Rp, opsional)</label>
                            <input id="admin-payment-received" name="received_amount" type="number" min="1" value="{{ old('received_amount') }}" class="form-input" placeholder="Untuk menghitung kembalian" :disabled="method !== 'cash'">
                        </div>
                        <div>
                            <label for="admin-payment-reference" class="form-label">Nomor referensi (opsional)</label>
                            <input id="admin-payment-reference" name="reference_number" value="{{ old('reference_number') }}" class="form-input" placeholder="ID transaksi QRIS / bukti transfer">
                        </div>
                        <div>
                            <label for="admin-payment-proof" class="form-label">Bukti pembayaran (opsional)</label>
                            <input id="admin-payment-proof" name="proof" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" class="form-input">
                        </div>
                        <label class="flex items-center gap-2 text-xs text-slate-600">
                            <input type="checkbox" name="open_receipt" value="1" class="h-4 w-4 rounded border-slate-300 text-brand-600">
                            Langsung buka struk setelah simpan
                        </label>
                        <button class="btn-secondary w-full">Catat pembayaran</button>
                    </form>
                @elseif ((int) $order->final_total <= 0)
                    <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs leading-5 text-slate-600">
                        Harga final pesanan belum tersedia. Pembayaran belum bisa dicatat.
                    </div>
                @else
                    <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-xs leading-5 text-emerald-800">
                        <strong>Pesanan sudah lunas.</strong> Total dibayar Rp{{ number_format($paidAmount, 0, ',', '.') }} dari tagihan Rp{{ number_format($order->final_total, 0, ',', '.') }}. Tidak perlu mencatat pembayaran baru.
                    </div>
                @endif
            </div>
            <div class="card p-6"><h2 class="text-lg font-semibold text-slate-900">Ubah status</h2>@if ($order->status->allowedNext() !== [])<form method="POST" action="{{ route('admin.orders.status', $order) }}" class="mt-4 space-y-3">@csrf<select name="status" class="form-input" required>@foreach ($order->status->allowedNext() as $next)<option value="{{ $next->value }}">{{ $next->label() }}</option>@endforeach</select><textarea name="note" rows="2" class="form-input" placeholder="Catatan (wajib saat pembatalan)"></textarea><button class="btn-primary w-full">Simpan status</button></form>@else<p class="mt-3 text-sm text-slate-500">Pesanan sudah berada pada status terminal.</p>@endif</div>
            @if ($order->status->value === 'awaiting_price_approval')<div class="rounded-2xl border border-amber-200 bg-amber-50 p-5"><h2 class="font-semibold text-amber-900">Menunggu persetujuan pelanggan</h2><p class="mt-1 text-sm text-amber-800">Harga berubah dari estimasi. Setujui setelah pelanggan menyetujui.</p><form method="POST" action="{{ route('admin.orders.approve-price', $order) }}" class="mt-4"><button class="btn-primary w-full">Setujui harga final</button></form></div>@endif
        </div>
    </div>
</section>
@endsection
