import { Head, Link } from '@inertiajs/react';
import { CalendarDays, CalendarPlus } from 'lucide-react';
import BookingCalendarController from '@/actions/App/Http/Controllers/BookingCalendarController';
import CancelBookingController from '@/actions/App/Http/Controllers/CancelBookingController';
import {
    index as spacesIndex,
    show as spacesShow,
} from '@/actions/App/Http/Controllers/SpaceController';
import AppLayout from '@/components/app-layout';
import { formatDay, formatMoney, pluralize } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Booking, BookingStatus } from '@/types';

type Props = {
    upcoming: Booking[];
    history: Booking[];
};

export default function BookingsIndex({ upcoming, history }: Props) {
    return (
        <AppLayout>
            <Head title="My bookings" />

            <h1 className="text-3xl font-semibold tracking-tight">
                My bookings
            </h1>

            <section className="mt-8">
                <h2 className="mb-3 text-sm font-semibold tracking-wide text-stone-500 uppercase">
                    Upcoming
                </h2>
                {upcoming.length === 0 ? (
                    <div className="rounded-xl border border-dashed border-stone-300 p-10 text-center dark:border-stone-700">
                        <CalendarDays
                            aria-hidden
                            className="mx-auto size-6 text-stone-400"
                        />
                        <p className="mt-2 font-medium">No upcoming bookings</p>
                        <Link
                            href={spacesIndex.url()}
                            className="mt-1 inline-block text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400"
                        >
                            Find a space
                        </Link>
                    </div>
                ) : (
                    <BookingList bookings={upcoming} showActions />
                )}
            </section>

            {history.length > 0 && (
                <section className="mt-10">
                    <h2 className="mb-3 text-sm font-semibold tracking-wide text-stone-500 uppercase">
                        Past & cancelled
                    </h2>
                    <BookingList bookings={history} />
                </section>
            )}
        </AppLayout>
    );
}

function BookingList({
    bookings,
    showActions = false,
}: {
    bookings: Booking[];
    showActions?: boolean;
}) {
    return (
        <ul className="divide-y divide-stone-200 rounded-xl border border-stone-200 bg-white dark:divide-stone-800 dark:border-stone-800 dark:bg-stone-900">
            {bookings.map((booking) => (
                <li
                    key={booking.id}
                    className="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div className="min-w-0">
                        <div className="flex flex-wrap items-center gap-2">
                            <Link
                                href={spacesShow.url(booking.space.slug, {
                                    query: { date: booking.date },
                                })}
                                className="font-medium hover:text-indigo-600 dark:hover:text-indigo-400"
                            >
                                {booking.space.name}
                            </Link>
                            <StatusBadge
                                status={booking.status}
                                label={booking.status_label}
                            />
                        </div>
                        <p className="mt-1 text-sm text-stone-600 dark:text-stone-400">
                            {formatDay(booking.date)} · {booking.start_label}–
                            {booking.end_label} (
                            {pluralize(booking.hours, 'hour')})
                        </p>
                        <p className="mt-0.5 text-xs text-stone-500">
                            <span className="font-mono">
                                {booking.reference_code}
                            </span>{' '}
                            · {formatMoney(booking.total_amount_cents)}
                        </p>
                    </div>

                    {showActions && (
                        <div className="flex shrink-0 flex-wrap items-center gap-2 sm:justify-end">
                            {/* A file download, not an Inertia visit, so a plain <a>. */}
                            <a
                                href={BookingCalendarController.url(booking.id)}
                                download
                                className="inline-flex items-center gap-1.5 rounded-lg border border-stone-300 px-3 py-1.5 text-sm font-medium hover:border-indigo-500 hover:text-indigo-700 dark:border-stone-700 dark:hover:text-indigo-300"
                            >
                                <CalendarPlus aria-hidden className="size-4" />
                                Add to calendar
                            </a>
                            {booking.can_cancel ? (
                                <Link
                                    href={CancelBookingController.url(
                                        booking.id,
                                    )}
                                    method="patch"
                                    as="button"
                                    preserveScroll
                                    onBefore={() =>
                                        confirm(
                                            `Cancel your booking of ${booking.space.name} on ${formatDay(booking.date, 'short')}?`,
                                        )
                                    }
                                    className="rounded-lg border border-stone-300 px-3 py-1.5 text-sm font-medium hover:border-red-400 hover:text-red-600 dark:border-stone-700 dark:hover:text-red-400"
                                >
                                    Cancel
                                </Link>
                            ) : (
                                booking.cancel_blocked_reason && (
                                    <p className="max-w-56 text-xs text-stone-500">
                                        {booking.cancel_blocked_reason}
                                    </p>
                                )
                            )}
                        </div>
                    )}
                </li>
            ))}
        </ul>
    );
}

function StatusBadge({
    status,
    label,
}: {
    status: BookingStatus;
    label: string;
}) {
    return (
        <span
            className={cn(
                'rounded-full px-2 py-0.5 text-xs font-medium',
                status === 'confirmed' &&
                    'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300',
                status === 'cancelled' &&
                    'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
                status === 'completed' &&
                    'bg-stone-100 text-stone-700 dark:bg-stone-800 dark:text-stone-300',
            )}
        >
            {label}
        </span>
    );
}
