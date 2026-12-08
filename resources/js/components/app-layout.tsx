import { Link, usePage } from '@inertiajs/react';
import { CalendarDays } from 'lucide-react';
import type { ReactNode } from 'react';
import {
    create as login,
    destroy as logout,
} from '@/actions/App/Http/Controllers/Auth/AuthenticatedSessionController';
import { index as bookingsIndex } from '@/actions/App/Http/Controllers/BookingController';
import { index as spacesIndex } from '@/actions/App/Http/Controllers/SpaceController';
import FlashToast from '@/components/flash-toast';
import { cn } from '@/lib/utils';

export default function AppLayout({ children }: { children: ReactNode }) {
    const { name, auth } = usePage().props;
    const currentUrl = usePage().url;

    const navLink = (href: string, label: string) => (
        <Link
            href={href}
            className={cn(
                'hover:text-stone-900 dark:hover:text-white',
                currentUrl.split('?')[0] === href
                    ? 'font-medium text-stone-900 dark:text-white'
                    : 'text-stone-600 dark:text-stone-400',
            )}
        >
            {label}
        </Link>
    );

    return (
        <div className="min-h-screen bg-stone-50 text-stone-900 dark:bg-stone-950 dark:text-stone-100">
            <header className="border-b border-stone-200 bg-white/80 backdrop-blur dark:border-stone-800 dark:bg-stone-900/80">
                <div className="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
                    <Link
                        href={spacesIndex.url()}
                        className="flex items-center gap-2 font-semibold tracking-tight"
                    >
                        <span className="flex size-8 items-center justify-center rounded-lg bg-indigo-600 text-white">
                            <CalendarDays className="size-4" />
                        </span>
                        {name}
                    </Link>

                    <nav className="flex items-center gap-5 text-sm">
                        {navLink(spacesIndex.url(), 'Spaces')}

                        {auth.user ? (
                            <>
                                {navLink(bookingsIndex.url(), 'My bookings')}
                                {auth.adminUrl && (
                                    // The admin panel is Filament (Livewire), not an Inertia page: use a full page load.
                                    <a
                                        href={auth.adminUrl}
                                        className="text-stone-600 hover:text-stone-900 dark:text-stone-400 dark:hover:text-white"
                                    >
                                        Admin panel
                                    </a>
                                )}
                                <span className="hidden items-center gap-2 text-stone-500 sm:flex dark:text-stone-400">
                                    {auth.user.name}
                                    {auth.user.role === 'admin' && (
                                        <span className="rounded bg-indigo-100 px-1.5 py-0.5 text-xs font-medium text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300">
                                            Admin
                                        </span>
                                    )}
                                </span>
                                <Link
                                    href={logout.url()}
                                    method="post"
                                    as="button"
                                    className="text-stone-600 hover:text-stone-900 dark:text-stone-400 dark:hover:text-white"
                                >
                                    Log out
                                </Link>
                            </>
                        ) : (
                            <Link
                                href={login.url()}
                                className="rounded-lg bg-indigo-600 px-3 py-1.5 font-medium text-white hover:bg-indigo-500"
                            >
                                Log in
                            </Link>
                        )}
                    </nav>
                </div>
            </header>

            <main className="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-12">
                <FlashToast />
                {children}
            </main>
        </div>
    );
}
