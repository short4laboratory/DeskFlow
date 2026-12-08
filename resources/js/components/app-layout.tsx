import { Link, usePage } from '@inertiajs/react';
import { CalendarDays } from 'lucide-react';
import type { ReactNode } from 'react';
import { index as spacesIndex } from '@/actions/App/Http/Controllers/SpaceController';

export default function AppLayout({ children }: { children: ReactNode }) {
    const { name, auth } = usePage().props;

    return (
        <div className="min-h-screen bg-stone-50 text-stone-900 dark:bg-stone-950 dark:text-stone-100">
            <header className="border-b border-stone-200 bg-white/80 backdrop-blur dark:border-stone-800 dark:bg-stone-900/80">
                <div className="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
                    <Link
                        href={spacesIndex.url()}
                        className="flex items-center gap-2 font-semibold tracking-tight"
                    >
                        <span className="flex size-8 items-center justify-center rounded-lg bg-indigo-600 text-white">
                            <CalendarDays className="size-4" />
                        </span>
                        {name}
                    </Link>

                    <nav className="flex items-center gap-6 text-sm">
                        <Link
                            href={spacesIndex.url()}
                            className="text-stone-600 hover:text-stone-900 dark:text-stone-400 dark:hover:text-white"
                        >
                            Spaces
                        </Link>
                        {auth.user && (
                            <span className="text-stone-500 dark:text-stone-400">
                                {auth.user.name}
                            </span>
                        )}
                    </nav>
                </div>
            </header>

            <main className="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-12">
                {children}
            </main>
        </div>
    );
}
