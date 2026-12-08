export type Amenity = {
    id: number;
    name: string;
    icon: string;
};

export type Space = {
    id: number;
    name: string;
    slug: string;
    description: string;
    capacity: number;
    hourly_rate_cents: number;
    opens_at: string; // HH:MM
    closes_at: string; // HH:MM
    amenities: Amenity[];
};

export type SpaceListing = Space & {
    /** Bookable slots left on the filtered date; null when no date filter is set. */
    open_slots: number | null;
};

export type SpaceFilters = {
    capacity: number | null;
    amenities: number[];
    date: string | null; // YYYY-MM-DD
};

export type TimeSlot = {
    starts_at: string; // ISO 8601
    ends_at: string;
    label: string; // HH:MM
    end_label: string;
    available: boolean;
    reason: 'booked' | 'past' | null;
};

export type BookingStatus = 'confirmed' | 'cancelled' | 'completed';

export type Booking = {
    id: number;
    reference_code: string;
    space: { name: string; slug: string };
    date: string; // YYYY-MM-DD
    start_label: string; // HH:MM
    end_label: string;
    hours: number;
    total_amount_cents: number;
    status: BookingStatus;
    status_label: string;
    can_cancel: boolean;
    /** Why an upcoming booking can't be cancelled (e.g. inside the cutoff window). */
    cancel_blocked_reason: string | null;
};

/** One-time message flashed by the server via Inertia::flash('toast', ...). */
export type Toast = {
    type: 'success' | 'error';
    message: string;
};
