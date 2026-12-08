import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import {
    ArrowLeft,
    ChevronLeft,
    ChevronRight,
    Clock,
    Users,
} from 'lucide-react';
import { useState } from 'react';
import { create as login } from '@/actions/App/Http/Controllers/Auth/AuthenticatedSessionController';
import { store as storeBooking } from '@/actions/App/Http/Controllers/BookingController';
import {
    index as spacesIndex,
    show as spacesShow,
} from '@/actions/App/Http/Controllers/SpaceController';
import AmenityIcon from '@/components/amenity-icon';
import AppLayout from '@/components/app-layout';
import { addDays, formatDay, formatMoney, pluralize } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Space, TimeSlot } from '@/types';

type Props = {
    space: Space;
    date: string;
    today: string;
    slots: TimeSlot[];
};

export default function SpacesShow({ space, date, today, slots }: Props) {
    return (
        <AppLayout>
            <Head title={space.name} />

            <Link
                href={spacesIndex.url()}
                className="mb-6 inline-flex items-center gap-1.5 text-sm text-stone-600 hover:text-stone-900 dark:text-stone-400 dark:hover:text-white"
            >
                <ArrowLeft aria-hidden className="size-4" />
                All spaces
            </Link>

            <div className="grid gap-8 lg:grid-cols-[1fr_24rem]">
                <article>
                    <h1 className="text-3xl font-semibold tracking-tight">
                        {space.name}
                    </h1>

                    <div className="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-sm text-stone-600 dark:text-stone-400">
                        <span className="flex items-center gap-1.5">
                            <Users aria-hidden className="size-4" />
                            Up to {space.capacity}{' '}
                            {space.capacity === 1 ? 'person' : 'people'}
                        </span>
                        <span className="flex items-center gap-1.5">
                            <Clock aria-hidden className="size-4" />
                            Open {space.opens_at}–{space.closes_at}
                        </span>
                        <span>
                            <span className="font-semibold text-stone-900 dark:text-white">
                                {formatMoney(space.hourly_rate_cents)}
                            </span>{' '}
                            per hour
                        </span>
                    </div>

                    <p className="mt-6 leading-relaxed text-stone-700 dark:text-stone-300">
                        {space.description}
                    </p>

                    <h2 className="mt-8 mb-3 text-sm font-semibold tracking-wide text-stone-500 uppercase">
                        Amenities
                    </h2>
                    <ul className="grid gap-2 sm:grid-cols-2">
                        {space.amenities.map((amenity) => (
                            <li
                                key={amenity.id}
                                className="flex items-center gap-3 rounded-lg border border-stone-200 bg-white px-3 py-2 text-sm dark:border-stone-800 dark:bg-stone-900"
                            >
                                <AmenityIcon
                                    icon={amenity.icon}
                                    className="text-indigo-600 dark:text-indigo-400"
                                />
                                {amenity.name}
                            </li>
                        ))}
                    </ul>
                </article>

                <aside className="lg:sticky lg:top-8 lg:self-start">
                    {/* key resets the selection whenever the day changes */}
                    <SlotPicker
                        key={date}
                        space={space}
                        date={date}
                        today={today}
                        slots={slots}
                    />
                </aside>
            </div>
        </AppLayout>
    );
}

type Selection = { start: number; end: number } | null;

function SlotPicker({ space, date, today, slots }: Props) {
    const page = usePage();
    const { auth } = page.props;
    const [picked, setSelection] = useState<Selection>(null);
    const form = useForm({ starts_at: '', ends_at: '' });

    const allFree = (from: number, to: number) =>
        slots.slice(from, to + 1).every((slot) => slot.available);

    // After a failed booking the slots reload; drop the selection if any of its hours got taken.
    const selection =
        picked && allFree(picked.start, picked.end) ? picked : null;

    function book() {
        if (selection === null) {
            return;
        }

        form.transform(() => ({
            starts_at: slots[selection.start].starts_at,
            ends_at: slots[selection.end].ends_at,
        }));
        form.post(storeBooking.url(space.id), {
            preserveScroll: true,
            preserveState: true,
        });
    }

    function choose(index: number) {
        if (!slots[index].available) {
            return;
        }

        form.clearErrors();
        setSelection(nextSelection(selection, index));
    }

    function nextSelection(current: Selection, index: number): Selection {
        if (current === null) {
            return { start: index, end: index };
        }

        if (current.start === index && current.end === index) {
            return null; // clicking a lone selected slot clears it
        }

        // Extend the range only across free hours; otherwise start over.
        if (index > current.end && allFree(current.end + 1, index)) {
            return { start: current.start, end: index };
        }

        if (index < current.start && allFree(index, current.start - 1)) {
            return { start: index, end: current.end };
        }

        return { start: index, end: index };
    }

    function goToDate(day: string) {
        if (day < today) {
            return;
        }

        router.get(
            spacesShow.url(space.slug, { query: { date: day } }),
            {},
            { preserveScroll: true, replace: true, only: ['date', 'slots'] },
        );
    }

    const hours = selection ? selection.end - selection.start + 1 : 0;
    const openCount = slots.filter((slot) => slot.available).length;

    return (
        <div className="rounded-xl border border-stone-200 bg-white p-5 dark:border-stone-800 dark:bg-stone-900">
            <h2 className="font-semibold">Book this space</h2>

            <div className="mt-4 flex items-center gap-2">
                <button
                    type="button"
                    onClick={() => goToDate(addDays(date, -1))}
                    disabled={date <= today}
                    aria-label="Previous day"
                    className="rounded-lg border border-stone-300 p-2 hover:bg-stone-100 disabled:cursor-not-allowed disabled:opacity-40 dark:border-stone-700 dark:hover:bg-stone-800"
                >
                    <ChevronLeft aria-hidden className="size-4" />
                </button>
                <input
                    type="date"
                    aria-label="Booking date"
                    min={today}
                    value={date}
                    onChange={(event) =>
                        event.target.value && goToDate(event.target.value)
                    }
                    className="min-w-0 flex-1 rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm dark:border-stone-700 dark:bg-stone-900"
                />
                <button
                    type="button"
                    onClick={() => goToDate(addDays(date, 1))}
                    aria-label="Next day"
                    className="rounded-lg border border-stone-300 p-2 hover:bg-stone-100 dark:border-stone-700 dark:hover:bg-stone-800"
                >
                    <ChevronRight aria-hidden className="size-4" />
                </button>
            </div>

            <p className="mt-3 text-sm text-stone-600 dark:text-stone-400">
                {formatDay(date)} · {pluralize(openCount, 'slot')} open
            </p>

            {slots.length === 0 ? (
                <p className="mt-4 rounded-lg bg-stone-100 p-4 text-sm text-stone-600 dark:bg-stone-800 dark:text-stone-400">
                    No bookable hours on this day.
                </p>
            ) : (
                <div
                    role="group"
                    aria-label="Time slots"
                    className="mt-4 grid grid-cols-3 gap-2 sm:grid-cols-4 lg:grid-cols-3"
                >
                    {slots.map((slot, index) => {
                        const selected =
                            selection !== null &&
                            index >= selection.start &&
                            index <= selection.end;

                        return (
                            <button
                                key={slot.starts_at}
                                type="button"
                                onClick={() => choose(index)}
                                disabled={!slot.available}
                                aria-pressed={selected}
                                aria-label={`${slot.label} to ${slot.end_label}${slot.reason ? `, ${slot.reason}` : ''}`}
                                className={cn(
                                    'rounded-lg border px-2 py-2 text-sm font-medium tabular-nums transition',
                                    selected
                                        ? 'border-indigo-600 bg-indigo-600 text-white'
                                        : slot.available
                                          ? 'border-stone-300 hover:border-indigo-500 hover:text-indigo-700 dark:border-stone-700 dark:hover:border-indigo-400 dark:hover:text-indigo-300'
                                          : 'cursor-not-allowed border-transparent bg-stone-100 text-stone-400 dark:bg-stone-800 dark:text-stone-500',
                                    slot.reason === 'booked' && 'line-through',
                                )}
                            >
                                {slot.label}
                            </button>
                        );
                    })}
                </div>
            )}

            <div className="mt-5 border-t border-stone-200 pt-4 dark:border-stone-800">
                {selection === null ? (
                    <p className="text-sm text-stone-500">
                        Pick a start time, then an end slot to book several
                        hours.
                    </p>
                ) : (
                    <dl className="space-y-1 text-sm">
                        <div className="flex justify-between">
                            <dt className="text-stone-600 dark:text-stone-400">
                                {slots[selection.start].label}–
                                {slots[selection.end].end_label} ·{' '}
                                {pluralize(hours, 'hour')}
                            </dt>
                            <dd className="font-semibold">
                                {formatMoney(space.hourly_rate_cents * hours)}
                            </dd>
                        </div>
                    </dl>
                )}

                {(form.errors.starts_at ?? form.errors.ends_at) && (
                    <p
                        role="alert"
                        className="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-800 dark:bg-red-950 dark:text-red-300"
                    >
                        {form.errors.starts_at ?? form.errors.ends_at}
                    </p>
                )}

                {auth.user ? (
                    <button
                        type="button"
                        onClick={book}
                        disabled={selection === null || form.processing}
                        className="mt-4 w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {form.processing ? 'Booking…' : 'Confirm booking'}
                    </button>
                ) : (
                    <Link
                        href={login.url({ query: { redirect: page.url } })}
                        className="mt-4 block w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-center text-sm font-semibold text-white hover:bg-indigo-500"
                    >
                        Log in to book
                    </Link>
                )}
            </div>
        </div>
    );
}
