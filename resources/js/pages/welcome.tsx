import { Button } from '@/components/ui/button';
import { type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { Shirt } from 'lucide-react';

export default function Welcome() {
    const { auth } = usePage<SharedData>().props;

    return (
        <>
            <Head title="Laundry operations">
                <meta name="description" content="A simple workspace for managing laundry orders, customers, payments, and deliveries." />
            </Head>
            <div className="bg-background flex min-h-svh flex-col">
                <header className="bg-card border-b">
                    <nav className="mx-auto flex w-full max-w-5xl items-center justify-between px-6 py-4">
                        <Link href={route('home')} className="inline-flex items-center gap-3">
                            <span className="bg-primary/10 text-primary flex size-9 items-center justify-center rounded-lg">
                                <Shirt aria-hidden="true" className="size-5" />
                            </span>
                            <span className="text-sm font-semibold">Laundry operations</span>
                        </Link>

                        {auth.user ? (
                            <Button asChild size="sm">
                                <Link href="/dashboard">Dashboard</Link>
                            </Button>
                        ) : (
                            <div className="flex items-center gap-2">
                                <Button asChild variant="ghost" size="sm">
                                    <Link href={route('login')}>Log in</Link>
                                </Button>
                                <Button asChild size="sm">
                                    <Link href={route('register')}>Register</Link>
                                </Button>
                            </div>
                        )}
                    </nav>
                </header>

                <main className="flex flex-1 items-center justify-center px-6 py-16">
                    <section className="w-full max-w-2xl text-center">
                        <p className="text-primary text-sm font-medium">LAUNDRY MANAGEMENT</p>
                        <h1 className="mt-4 text-4xl font-semibold tracking-tight sm:text-5xl">
                            Your laundry business, <span className="text-primary">made simpler.</span>
                        </h1>
                        <p className="text-muted-foreground mx-auto mt-5 max-w-xl leading-7">
                            Manage orders, customers, payments, and deliveries in one straightforward workspace.
                        </p>

                        <div className="mt-8 flex flex-wrap justify-center gap-3">
                            {auth.user ? (
                                <>
                                    <Button asChild>
                                        <Link href="/dashboard">Open dashboard</Link>
                                    </Button>
                                    <Button asChild variant="outline">
                                        <Link href="/orders-list">View orders</Link>
                                    </Button>
                                </>
                            ) : (
                                <>
                                    <Button asChild>
                                        <Link href={route('register')}>Create an account</Link>
                                    </Button>
                                    <Button asChild variant="outline">
                                        <Link href={route('login')}>Sign in</Link>
                                    </Button>
                                </>
                            )}
                        </div>

                        <p className="text-muted-foreground mt-12 border-t pt-5 text-sm">Orders · Payments · Deliveries</p>
                    </section>
                </main>
            </div>
        </>
    );
}
