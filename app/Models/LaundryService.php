<?php

namespace App\Models;

use App\Enums\ServiceUnit;
use Database\Factories\LaundryServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'category_id',
    'name',
    'slug',
    'description',
    'unit',
    'price',
    'price_max',
    'duration_minutes',
    'is_active',
])]
class LaundryService extends Model
{
    /** @use HasFactory<LaundryServiceFactory> */
    use HasFactory;

    protected $table = 'services';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unit' => ServiceUnit::class,
            'price' => 'integer',
            'price_max' => 'integer',
            'duration_minutes' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public const MINUTES_PER_HOUR = 60;

    public const MINUTES_PER_DAY = 1440;

    public function hasPriceRange(): bool
    {
        return $this->price_max !== null && $this->price_max > $this->price;
    }

    public function maximumPrice(): int
    {
        return $this->hasPriceRange() ? (int) $this->price_max : (int) $this->price;
    }

    public function priceRangeLabel(): string
    {
        $label = 'Rp'.number_format((int) $this->price, 0, ',', '.');

        if ($this->hasPriceRange()) {
            $label .= ' - Rp'.number_format((int) $this->price_max, 0, ',', '.');
        }

        return $label;
    }

    public static function durationToMinutes(int $value, string $unit): int
    {
        return $value * ($unit === 'day' ? self::MINUTES_PER_DAY : self::MINUTES_PER_HOUR);
    }

    public function durationInputValue(): int
    {
        if ($this->duration_minutes > 0 && $this->duration_minutes % self::MINUTES_PER_DAY === 0) {
            return intdiv($this->duration_minutes, self::MINUTES_PER_DAY);
        }

        return max(1, intdiv($this->duration_minutes, self::MINUTES_PER_HOUR));
    }

    public function durationInputUnit(): string
    {
        return $this->duration_minutes > 0 && $this->duration_minutes % self::MINUTES_PER_DAY === 0 ? 'day' : 'hour';
    }

    public function durationLabel(): string
    {
        $minutes = $this->duration_minutes;
        $days = intdiv($minutes, self::MINUTES_PER_DAY);
        $hours = intdiv($minutes % self::MINUTES_PER_DAY, self::MINUTES_PER_HOUR);
        $remainingMinutes = $minutes % self::MINUTES_PER_HOUR;

        $parts = [];

        if ($days > 0) {
            $parts[] = $days.' hari';
        }

        if ($hours > 0) {
            $parts[] = $hours.' jam';
        }

        if ($remainingMinutes > 0) {
            $parts[] = $remainingMinutes.' menit';
        }

        return $parts === [] ? '0 jam' : implode(' ', $parts);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'category_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'service_id');
    }
}
