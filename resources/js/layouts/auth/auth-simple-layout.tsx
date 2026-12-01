import { Link } from '@inertiajs/react';
import { Shirt } from 'lucide-react';

interface AuthLayoutProps {
    children: React.ReactNode;
    name?: string;
    title?: string;
    description?: string;
}

export default function AuthSimpleLayout({ children, title, description }: AuthLayoutProps) {
    return (
        <main className="bg-background flex min-h-svh items-center justify-center px-6 py-10">
            <div className="w-full max-w-sm">
                <Link href={route('home')} className="mb-8 inline-flex items-center gap-3">
                    <span className="bg-primary/10 text-primary flex size-10 items-center justify-center rounded-lg">
                        <Shirt aria-hidden="true" className="size-5" />
                    </span>
                    <span className="font-semibold tracking-tight">Laundry operations</span>
                </Link>

                <section className="bg-card rounded-xl border p-6 shadow-sm sm:p-8">
                    <div className="mb-6 space-y-2">
                        <h1 className="text-2xl font-semibold tracking-tight">{title}</h1>
                        <p className="text-muted-foreground text-sm leading-6">{description}</p>
                    </div>
                    {children}
                </section>

                <p className="text-muted-foreground mt-6 text-center text-xs">Laundry operations</p>
            </div>
        </main>
    );
}
