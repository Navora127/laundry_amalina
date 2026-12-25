@extends('layouts.app')

@section('title', $order->code.' — Laundry Amalina')

@section('content')
<section class="container-app py-10 sm:py-14">
    <a href="{{ route('customer.orders.index') }}" class="text-sm font-semibold text-brand-700 hover:text-brand-800">← Kembali ke pesanan</a>

    <div class="mt-5 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm font-semibold uppercase tracking-[0.18em] text-brand-600">Detail pesanan</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ $order->code }}</h1>
            <p class="mt-2 text-sm text-slate-500">Dibuat {{ $order->created_at->format('d M Y, H:i') }}</p>
        </div>
        <x-status-badge :status="$order->status" />
    </div>

    <div class="mt-5 flex items-center gap-3 text-xs text-slate-500" x-data="{ label: @js($order->status->label()), syncedAt: @js($order->updated_at?->format('H:i')), async refresh() { const response = await fetch('{{ route('customer.orders.status', $order) }}', { headers: { 'Accept': 'application/json' } }); if (!response.ok) return; const data = await response.json(); this.label = data.label; this.syncedAt = new Date(data.updated_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }); } }" x-init="const timer = setInterval(refresh, 30000)" @beforeunload.window="clearInterval(timer)">
        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
        <span>Status live: <strong x-text="label" class="text-slate-700"></strong></span>
        <span>·</span>
        <span>Disinkronkan <span x-text="syncedAt"></span></span>
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-[1.2fr_.8fr]">
        <div class="space-y-6">
            <div class="card p-6">
                <h2 class="text-lg font-semibold text-slate-900">Layanan</h2>
                <div class="mt-4 divide-y divide-slate-100">
                    @foreach ($order->items as $item)
                        <div class="flex items-center justify-between gap-4 py-4 first:pt-0 last:pb-0">
                            <div>
                                <p class="font-medium text-slate-800">{{ $item->service_name }}</p>
                                @if ($order->hasVerifiedPrice())
                                    <p class="mt-1 text-xs text-slate-500">{{ rtrim(rtrim((string) ($item->actual_qty ?: $item->estimated_qty), '0'), '.') }} {{ $item->service_unit->value }} × Rp{{ number_format($item->unit_price, 0, ',', '.') }}</p>
                                @else
                                    <p class="mt-1 text-xs text-slate-500">Menunggu verifikasi staff</p>
                                @endif
                            </div>
                            @if ($order->hasVerifiedPrice())
                                <p class="font-semibold text-slate-900">Rp{{ number_format($item->final_subtotal, 0, ',', '.') }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card p-6">
                <h2 class="text-lg font-semibold text-slate-900">Riwayat status</h2>
                <div class="mt-5 space-y-5">
                    @forelse ($order->statusLogs->sortBy('created_at') as $log)
                        <div class="flex gap-3">
                            <span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full bg-brand-500"></span>
                            <div>
                                <p class="text-sm font-semibold text-slate-800">{{ $log->to_status->label() }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $log->created_at->format('d M Y, H:i') }}{{ $log->note ? ' — '.$log->note : '' }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada riwayat status.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="card p-6">
                <h2 class="text-lg font-semibold text-slate-900">Ringkasan</h2>
                @if ($order->hasVerifiedPrice())
                    <dl class="mt-4 space-y-3 text-sm">
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Subtotal</dt>
                            <dd class="font-medium text-slate-900">Rp{{ number_format($order->final_subtotal, 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Diskon</dt>
                            <dd class="font-medium text-slate-900">-Rp{{ number_format($order->discount_amount, 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Biaya antar</dt>
                            <dd class="font-medium text-slate-900">Rp{{ number_format($order->delivery_fee, 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 border-t border-slate-100 pt-3 text-base">
                            <dt class="font-semibold text-slate-900">Total</dt>
                            <dd class="font-bold text-brand-700">Rp{{ number_format($order->final_total, 0, ',', '.') }}</dd>
                        </div>
                    </dl>
                @else
                    <div class="mt-4 rounded-xl border border-dashed border-slate-200 bg-slate-50 p-4">
                        <p class="text-sm font-semibold text-slate-800">Harga final belum tersedia</p>
                        <p class="mt-1 text-xs leading-5 text-slate-500">Pesanan sedang menunggu penimbangan dan verifikasi staff. Rincian harga final akan tampil setelah dikonfirmasi.</p>
                    </div>
                @endif
            </div>

            <div class="card p-6">
                <h2 class="text-lg font-semibold text-slate-900">Pengambilan</h2>
                <p class="mt-3 text-sm text-slate-600">{{ $order->fulfillment_method->label() }}</p>
                @if ($order->deliveryAddress)
                    <p class="mt-2 text-sm text-slate-500">{{ $order->deliveryAddress->recipient }}<br>{{ $order->deliveryAddress->address_line }}, {{ $order->deliveryAddress->city }}</p>
                @elseif ($order->pickupAddress)
                    <p class="mt-2 text-sm text-slate-500">{{ $order->pickupAddress->recipient }}<br>{{ $order->pickupAddress->address_line }}, {{ $order->pickupAddress->city }}</p>
                @endif
            </div>

            @if ($order->status->value === 'awaiting_price_approval')
                <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5">
                    <h2 class="font-semibold text-amber-900">Persetujuan harga diperlukan</h2>
                    <p class="mt-1 text-sm text-amber-800">Harga akhir yang terverifikasi adalah <strong>Rp{{ number_format($order->final_total, 0, ',', '.') }}</strong>. Apakah Anda menyetujui?</p>
                    <form method="POST" action="{{ route('customer.orders.approve-price', $order) }}" class="mt-4">
                        @csrf
                        <button class="btn-primary w-full">Setujui harga final</button>
                    </form>
                </div>
            @endif

            @if ($order->status->value === 'awaiting_confirmation')
                <div class="rounded-2xl border border-rose-200 bg-rose-50 p-5">
                    <h2 class="font-semibold text-rose-900">Batalkan pesanan?</h2>
                    <p class="mt-1 text-sm text-rose-800">Pesanan yang belum dikonfirmasi masih dapat dibatalkan.</p>
                    <form method="POST" action="{{ route('customer.orders.cancel', $order) }}" class="mt-4 space-y-3" onsubmit="return confirm('Yakin membatalkan pesanan ini?')">
                        @csrf
                        <label for="cancel-reason" class="form-label">Alasan</label>
                        <input id="cancel-reason" name="reason" required class="form-input" placeholder="Contoh: berubah pikiran">
                        <button type="submit" class="btn-danger w-full">Batalkan pesanan</button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</section>
@endsection
