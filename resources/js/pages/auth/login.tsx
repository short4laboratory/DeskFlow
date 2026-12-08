import { Form, Head, usePage } from '@inertiajs/react';
import { ShieldCheck, User } from 'lucide-react';
import { store } from '@/actions/App/Http/Controllers/Auth/AuthenticatedSessionController';
import DemoLoginController from '@/actions/App/Http/Controllers/Auth/DemoLoginController';
import AppLayout from '@/components/app-layout';

const inputClass =
    'mt-1 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 focus:outline-none dark:border-stone-700 dark:bg-stone-900';

export default function Login({ demoLogin }: { demoLogin: boolean }) {
    const demoError = usePage().props.errors.demo;

    return (
        <AppLayout>
            <Head title="Log in" />

            <div className="mx-auto max-w-sm">
                <h1 className="text-2xl font-semibold tracking-tight">
                    Log in to DeskFlow
                </h1>
                <p className="mt-1 text-sm text-stone-600 dark:text-stone-400">
                    Book rooms and manage your reservations.
                </p>

                {demoLogin && (
                    <div className="mt-8 space-y-3">
                        <p className="text-sm font-medium">
                            Try the demo with one click
                        </p>
                        <div className="grid grid-cols-2 gap-3">
                            <DemoButton role="member" icon={User}>
                                Log in as Member
                            </DemoButton>
                            <DemoButton role="admin" icon={ShieldCheck}>
                                Log in as Admin
                            </DemoButton>
                        </div>
                        {demoError && (
                            <p className="text-sm text-red-600 dark:text-red-400">
                                {demoError}
                            </p>
                        )}
                        <p className="text-xs text-stone-500">
                            Or use member@deskflow.test / admin@deskflow.test
                            with the password <code>password</code>.
                        </p>
                    </div>
                )}

                {demoLogin && (
                    <div className="my-8 flex items-center gap-3 text-xs text-stone-500 uppercase">
                        <span className="h-px flex-1 bg-stone-200 dark:bg-stone-800" />
                        or with email
                        <span className="h-px flex-1 bg-stone-200 dark:bg-stone-800" />
                    </div>
                )}

                <Form
                    {...store.form()}
                    resetOnError={['password']}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div>
                                <label
                                    htmlFor="email"
                                    className="text-sm font-medium"
                                >
                                    Email
                                </label>
                                <input
                                    id="email"
                                    name="email"
                                    type="email"
                                    autoComplete="email"
                                    required
                                    autoFocus
                                    className={inputClass}
                                />
                                {errors.email && (
                                    <p className="mt-1 text-sm text-red-600 dark:text-red-400">
                                        {errors.email}
                                    </p>
                                )}
                            </div>

                            <div>
                                <label
                                    htmlFor="password"
                                    className="text-sm font-medium"
                                >
                                    Password
                                </label>
                                <input
                                    id="password"
                                    name="password"
                                    type="password"
                                    autoComplete="current-password"
                                    required
                                    className={inputClass}
                                />
                                {errors.password && (
                                    <p className="mt-1 text-sm text-red-600 dark:text-red-400">
                                        {errors.password}
                                    </p>
                                )}
                            </div>

                            <label className="flex items-center gap-2 text-sm">
                                <input
                                    type="checkbox"
                                    name="remember"
                                    value="1"
                                    className="size-4 accent-indigo-600"
                                />
                                Remember me
                            </label>

                            <button
                                type="submit"
                                disabled={processing}
                                className="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500 disabled:opacity-50"
                            >
                                {processing ? 'Logging in…' : 'Log in'}
                            </button>
                        </>
                    )}
                </Form>
            </div>
        </AppLayout>
    );
}

function DemoButton({
    role,
    icon: Icon,
    children,
}: {
    role: 'member' | 'admin';
    icon: typeof User;
    children: string;
}) {
    return (
        <Form {...DemoLoginController.form(role)}>
            {({ processing }) => (
                <button
                    type="submit"
                    disabled={processing}
                    className="flex w-full items-center justify-center gap-2 rounded-lg border border-stone-300 bg-white px-3 py-2.5 text-sm font-medium hover:border-indigo-500 hover:text-indigo-700 disabled:opacity-50 dark:border-stone-700 dark:bg-stone-900 dark:hover:text-indigo-300"
                >
                    <Icon aria-hidden className="size-4" />
                    {children}
                </button>
            )}
        </Form>
    );
}
