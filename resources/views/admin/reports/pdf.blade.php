<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Laundry Amalina</title>
    <style>
        @page { margin: 28px 30px; }
        body { font-family: DejaVu Sans, sans-serif; color: #1e293b; font-size: 10.5px; line-height: 1.45; }
        h1 { font-size: 20px; margin: 0 0 4px; }
        p { margin: 0 0 12px; color: #64748b; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { padding: 7px; border: 1px solid #cbd5e1; text-align: left; vertical-align: top; }
        th { background: #e2e8f0; font-weight: bold; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        table.summary { margin-top: 14px; }
        table.summary td { border: 0; padding: 4px 0; }
        table.summary td:last-child { text-align: right; font-weight: bold; white-space: nowrap; }
        .text-right { text-align: right; white-space: nowrap; }
        .empty { margin-top: 18px; padding: 12px; border: 1px dashed #cbd5e1; background: #f8fafc; }
        .footer { margin-top: 18px; font-size: 9px; color: #94a3b8; }
    </style>
</head>
<body>
    <h1>Laporan Laundry Amalina</h1>
    <p>Periode {{ $from->format('d M Y') }} &ndash; {{ $to->format('d M Y') }}</p>

    <table class="summary">
        <tr><td>Total pesanan</td><td>{{ $summary['total_orders'] }}</td></tr>
        <tr><td>Pesanan selesai</td><td>{{ $summary['completed_orders'] }}</td></tr>
        <tr><td>Pesanan dibatalkan</td><td>{{ $summary['cancelled_orders'] }}</td></tr>
        <tr><td>Pendapatan terverifikasi</td><td>Rp{{ number_format($summary['revenue'], 0, ',', '.') }}</td></tr>
        <tr><td>Pelanggan aktif</td><td>{{ $summary['active_customers'] }}</td></tr>
    </table>

    @if ($orders->isEmpty())
        <p class="empty">Belum ada pesanan pada rentang tanggal tersebut.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Pelanggan</th>
                    <th>Status</th>
                    <th>Total</th>
                    <th>Tanggal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($orders as $order)
                    <tr>
                        <td>{{ $order->code }}</td>
                        <td>{{ $order->customer_name }}</td>
                        <td>{{ $order->status->label() }}</td>
                        <td class="text-right">Rp{{ number_format($order->final_total, 0, ',', '.') }}</td>
                        <td>{{ $order->created_at->format('d M Y H:i') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <p class="footer">Dicetak {{ now()->format('d M Y H:i') }}</p>
</body>
</html>
