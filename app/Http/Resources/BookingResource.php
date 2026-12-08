<?php

namespace App\Http\Resources;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;

/**
 * @mixin Booking
 */
class BookingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $cancel = Gate::forUser($request->user())->inspect('cancel', $this->resource);

        return [
            'id' => $this->id,
            'reference_code' => $this->reference_code,
            'space' => [
                'name' => $this->space->name,
                'slug' => $this->space->slug,
            ],
            'date' => $this->starts_at->toDateString(),
            'start_label' => $this->starts_at->format('H:i'),
            'end_label' => $this->ends_at->format('H:i'),
            'hours' => (int) $this->starts_at->diffInHours($this->ends_at),
            'total_amount_cents' => $this->total_amount_cents,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'can_cancel' => $cancel->allowed(),
            // Why a still-upcoming booking can't be cancelled (e.g. past the cutoff), for the UI.
            'cancel_blocked_reason' => $cancel->allowed() || $this->status !== BookingStatus::Confirmed ? null : $cancel->message(),
        ];
    }
}
