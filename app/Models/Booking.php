<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $reference_code
 * @property int $user_id
 * @property int $space_id
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property int $total_amount_cents
 * @property BookingStatus $status
 * @property CarbonImmutable|null $cancelled_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $user
 * @property-read Space $space
 */
#[Fillable(['user_id', 'space_id', 'starts_at', 'ends_at', 'total_amount_cents', 'status', 'cancelled_at'])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'confirmed',
    ];

    protected static function booted(): void
    {
        static::creating(function (Booking $booking): void {
            $booking->reference_code ??= static::generateReferenceCode();
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'total_amount_cents' => 'integer',
            'status' => BookingStatus::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Space, $this>
     */
    public function space(): BelongsTo
    {
        return $this->belongsTo(Space::class);
    }

    /**
     * Bookings that hold their time slot (i.e. are not cancelled or completed).
     *
     * @param  Builder<Booking>  $query
     * @return Builder<Booking>
     */
    #[Scope]
    protected function blocking(Builder $query): Builder
    {
        return $query->where('status', BookingStatus::Confirmed);
    }

    /**
     * Bookings whose interval intersects [$start, $end).
     *
     * Intervals are half-open, so back-to-back bookings (10:00–11:00 and 11:00–12:00) do not overlap.
     *
     * @param  Builder<Booking>  $query
     * @return Builder<Booking>
     */
    #[Scope]
    protected function overlapping(Builder $query, CarbonInterface $start, CarbonInterface $end): Builder
    {
        return $query->where('starts_at', '<', $end)->where('ends_at', '>', $start);
    }

    /**
     * @param  Builder<Booking>  $query
     * @return Builder<Booking>
     */
    #[Scope]
    protected function upcoming(Builder $query): Builder
    {
        return $query->where('starts_at', '>', now());
    }

    public static function generateReferenceCode(): string
    {
        do {
            $code = 'DF-'.Str::upper(Str::random(6));
        } while (static::where('reference_code', $code)->exists());

        return $code;
    }
}
