import { Head, Link, router } from '@inertiajs/react';
import { Clock, Users } from 'lucide-react';
import {
    index as spacesIndex,
    show as spacesShow,
} from '@/actions/App/Http/Controllers/SpaceController';
import AmenityIcon from '@/components/amenity-icon';
import AppLayout from '@/components/app-layout';
import { formatDay, formatMoney, pluralize } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Amenity, SpaceFilters, SpaceListing } from '@/types';

type Props = {
    spaces: SpaceListing[];
    amenities: Amenity[];
    filters: SpaceFilters;
    today: string;
};

const capacityOptions = [2, 4, 8, 12];

export default function SpacesIndex({
    spaces,
    amenities,
    filters,
    today,
}: Props) {
    const hasFilters =
        filters.capacity !== null ||
        filters.amenities.length > 0 ||
        filters.date !== null;

    function applyFilters(next: Partial<SpaceFilters>) {
        const merged = { ...filters, ...next };

        router.get(
            spacesIndex.url({
                query: {
                    capacity: merged.capacity,
                    amenities: merged.amenities,
                    date: merged.date,
                },
            }),
            {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                only: ['spaces', 'filters'],
            },
        );
    }

    function toggleAmenity(id: number) {
        applyFilters({
            amenities: filters.amenities.includes(id)
                ? filters.amenities.filter((amenityId) => amenityId !== id)
                : [...filters.amenities, id],
        });
    }

    return (
        <AppLayout>
            <Head title="Find a space" />

            <div className="mb-8 max-w-2xl">
                <h1 className="text-3xl font-semibold tracking-tight">
                    Find a space
                </h1>
                <p className="mt-2 text-stone-600 dark:text-stone-400">
                    Meeting rooms, studios and focus pods, bookable by the hour.
                </p>
            </div>

            <div className="grid gap-8 lg:grid-cols-[16rem_1fr]">
                <aside className="space-y-6 lg:sticky lg:top-8 lg:self-start">
                    <div className="space-y-2">
                        <label htmlFor="date" className="text-sm font-medium">
                            Date
                        </label>
                        <input
                            id="date"
                            type="date"
                            min={today}
                            value={filters.date ?? ''}
                            onChange={(event) =>
                                applyFilters({
                                    date: event.target.value || null,
                                })
                            }
                            className="block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm dark:border-stone-700 dark:bg-stone-900"
                        />
                        <p className="text-xs text-stone-500">
                            Only shows spaces with an open slot that day.
                        </p>
                    </div>

                    <div className="space-y-2">
                        <label
                            htmlFor="capacity"
                            className="text-sm font-medium"
                        >
                            Group size
                        </label>
                        <select
                            id="capacity"
                            value={filters.capacity ?? ''}
                            onChange={(event) =>
                                applyFilters({
                                    capacity: event.target.value
                                        ? Number(event.target.value)
                                        : null,
                                })
                            }
                            className="block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm dark:border-stone-700 dark:bg-stone-900"
                        >
                            <option value="">Any size</option>
                            {capacityOptions.map((size) => (
                                <option key={size} value={size}>
                                    {size}+ people
                                </option>
                            ))}
                        </select>
                    </div>

                    <fieldset className="space-y-2">
                        <legend className="mb-2 text-sm font-medium">
                            Amenities
                        </legend>
                        {amenities.map((amenity) => (
                            <label
                                key={amenity.id}
                                className="flex cursor-pointer items-center gap-2 text-sm"
                            >
                                <input
                                    type="checkbox"
                                    checked={filters.amenities.includes(
                                        amenity.id,
                                    )}
                                    onChange={() => toggleAmenity(amenity.id)}
                                    className="size-4 rounded border-stone-300 accent-indigo-600"
                                />
                                <AmenityIcon
                                    icon={amenity.icon}
                                    className="text-stone-500"
                                />
                                {amenity.name}
                            </label>
                        ))}
                    </fieldset>

                    {hasFilters && (
                        <button
                            type="button"
                            onClick={() =>
                                applyFilters({
                                    capacity: null,
                                    amenities: [],
                                    date: null,
                                })
                            }
                            className="text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400"
                        >
                            Clear filters
                        </button>
                    )}
                </aside>

                <section aria-live="polite">
                    <p className="mb-4 text-sm text-stone-600 dark:text-stone-400">
                        {pluralize(spaces.length, 'space')}
                        {filters.date &&
                            ` with open slots on ${formatDay(filters.date)}`}
                    </p>

                    {spaces.length === 0 ? (
                        <div className="rounded-xl border border-dashed border-stone-300 p-12 text-center dark:border-stone-700">
                            <p className="font-medium">
                                No spaces match these filters.
                            </p>
                            <p className="mt-1 text-sm text-stone-500">
                                Try a different day or fewer amenities.
                            </p>
                        </div>
                    ) : (
                        <ul className="grid gap-4 sm:grid-cols-2">
                            {spaces.map((space) => (
                                <li key={space.id}>
                                    <SpaceCard
                                        space={space}
                                        date={filters.date}
                                    />
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>
        </AppLayout>
    );
}

function SpaceCard({
    space,
    date,
}: {
    space: SpaceListing;
    date: string | null;
}) {
    const visibleAmenities = space.amenities.slice(0, 4);
    const hiddenCount = space.amenities.length - visibleAmenities.length;

    return (
        <Link
            href={spacesShow.url(space.slug, date ? { query: { date } } : {})}
            prefetch
            className="group flex h-full flex-col rounded-xl border border-stone-200 bg-white p-5 transition hover:border-indigo-300 hover:shadow-md dark:border-stone-800 dark:bg-stone-900 dark:hover:border-indigo-700"
        >
            <div className="flex items-start justify-between gap-4">
                <h2 className="font-semibold group-hover:text-indigo-600 dark:group-hover:text-indigo-400">
                    {space.name}
                </h2>
                <p className="shrink-0 text-sm">
                    <span className="font-semibold">
                        {formatMoney(space.hourly_rate_cents)}
                    </span>
                    <span className="text-stone-500"> / hr</span>
                </p>
            </div>

            <p className="mt-2 line-clamp-2 text-sm text-stone-600 dark:text-stone-400">
                {space.description}
            </p>

            <div className="mt-4 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-stone-600 dark:text-stone-400">
                <span className="flex items-center gap-1.5">
                    <Users aria-hidden className="size-4" />
                    Up to {space.capacity}
                </span>
                <span className="flex items-center gap-1.5">
                    <Clock aria-hidden className="size-4" />
                    {space.opens_at}–{space.closes_at}
                </span>
            </div>

            <div className="mt-auto flex items-center justify-between gap-2 pt-4">
                <ul className="flex flex-wrap gap-1.5">
                    {visibleAmenities.map((amenity) => (
                        <li
                            key={amenity.id}
                            title={amenity.name}
                            className="flex size-7 items-center justify-center rounded-md bg-stone-100 text-stone-600 dark:bg-stone-800 dark:text-stone-300"
                        >
                            <AmenityIcon icon={amenity.icon} />
                            <span className="sr-only">{amenity.name}</span>
                        </li>
                    ))}
                    {hiddenCount > 0 && (
                        <li className="flex h-7 items-center rounded-md bg-stone-100 px-2 text-xs text-stone-600 dark:bg-stone-800 dark:text-stone-300">
                            +{hiddenCount}
                        </li>
                    )}
                </ul>

                {space.open_slots !== null && (
                    <span
                        className={cn(
                            'rounded-full px-2.5 py-0.5 text-xs font-medium',
                            space.open_slots <= 3
                                ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300'
                                : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300',
                        )}
                    >
                        {pluralize(space.open_slots, 'slot')} open
                    </span>
                )}
            </div>
        </Link>
    );
}
