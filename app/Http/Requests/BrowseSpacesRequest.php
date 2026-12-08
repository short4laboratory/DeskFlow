<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Throwable;

/**
 * Query-string filters for browsing spaces.
 *
 * Filters are parsed leniently instead of validated: a hand-edited or stale URL falls back to sensible
 * defaults rather than redirecting back (which, for a GET page, can redirect to the same bad URL).
 */
class BrowseSpacesRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * Minimum capacity, or null when not filtering by capacity.
     */
    public function minCapacity(): ?int
    {
        $capacity = filter_var($this->query('capacity'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $capacity === false ? null : $capacity;
    }

    /**
     * Amenity ids the space must have all of.
     *
     * @return list<int>
     */
    public function amenityIds(): array
    {
        $ids = (array) $this->query('amenities', []);

        return array_values(array_unique(array_filter(
            array_map(fn (mixed $id) => filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]), $ids),
            fn (int|false $id) => $id !== false,
        )));
    }

    /**
     * The requested day (Y-m-d), or null if none or invalid. Past days are moved up to today.
     */
    public function selectedDate(): ?CarbonImmutable
    {
        $value = $this->query('date');

        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);
        } catch (Throwable) {
            return null;
        }

        if ($date === null || $date->format('Y-m-d') !== $value) {
            return null; // e.g. 2026-02-31 silently rolling over
        }

        return $date->max(CarbonImmutable::today());
    }
}
