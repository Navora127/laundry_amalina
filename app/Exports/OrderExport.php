<?php

namespace App\Exports;

use App\Models\Order;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * @implements WithMapping<Order>
 */
class OrderExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(
        private readonly CarbonInterface $from,
        private readonly CarbonInterface $to,
    ) {}

    /**
     * @return EloquentBuilder<Order>
     */
    public function query(): Builder|EloquentBuilder|Relation
    {
        return Order::query()
            ->with('customer.user')
            ->whereBetween('created_at', [$this->from, $this->to])
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return ['Kode', 'Pelanggan', 'Telepon', 'Status', 'Metode', 'Total', 'Dibuat'];
    }

    /**
     * @param  Order  $row
     * @return list<string>
     */
    public function map(mixed $row): array
    {
        return [
            $row->code,
            $row->customer_name,
            $row->customer_phone_e164,
            $row->status->label(),
            $row->fulfillment_method->label(),
            (string) $row->final_total,
            $row->created_at->format('Y-m-d H:i'),
        ];
    }
}
