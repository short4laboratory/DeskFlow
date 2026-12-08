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
