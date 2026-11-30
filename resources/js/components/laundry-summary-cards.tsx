import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { ClipboardList, Clock3, CircleDollarSign, Truck } from 'lucide-react';

export interface LaundrySummary {
    totalActiveOrders: number;
    pendingOrders: number;
    revenueCollected: number;
    inTransitDeliveries: number;
}

interface LaundrySummaryCardsProps {
    summary: LaundrySummary;
}

function formatCurrency(amount: number) {
    return new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
        minimumFractionDigits: 2,
    }).format(amount);
}

export function LaundrySummaryCards({ summary }: LaundrySummaryCardsProps) {
    const cards = [
        { title: 'Total Active Orders', value: summary.totalActiveOrders, icon: ClipboardList },
        { title: 'Pending Orders', value: summary.pendingOrders, icon: Clock3 },
        { title: 'Revenue Collected', value: formatCurrency(summary.revenueCollected), icon: CircleDollarSign },
        { title: 'In Transit Deliveries', value: summary.inTransitDeliveries, icon: Truck },
    ];

    return (
        <section aria-label="Laundry summary" className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            {cards.map(({ title, value, icon: Icon }) => (
                <Card key={title}>
                    <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardDescription className="font-medium">{title}</CardDescription>
                        <div className="bg-primary/10 text-primary rounded-lg p-2">
                            <Icon aria-hidden="true" className="size-5" />
                        </div>
                    </CardHeader>
                    <CardContent>
                        <CardTitle className="text-3xl font-semibold">{value}</CardTitle>
                    </CardContent>
                </Card>
            ))}
        </section>
    );
}
