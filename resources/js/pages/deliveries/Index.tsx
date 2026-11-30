import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { Head, router } from '@inertiajs/react';
import { Truck } from 'lucide-react';
import { useState } from 'react';

interface Delivery {
    id: number;
    laundry_order_id: number;
    delivery_date: string | null;
    delivery_status: string;
    delivered_at: string | null;
    order?: {
        id: number;
        status?: string | null;
        customer?: { name?: string | null } | null;
    } | null;
}

interface DeliveriesProps {
    deliveries: {
        data: Delivery[];
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
        total: number;
    };
}

const statusStyles: Record<string, string> = {
    unassigned: 'border-amber-200 bg-amber-50 text-amber-700',
    rescheduled: 'border-violet-200 bg-violet-50 text-violet-700',
    in_transit: 'border-blue-200 bg-blue-50 text-blue-700',
    delivered: 'border-emerald-200 bg-emerald-50 text-emerald-700',
    cancelled: 'border-destructive/20 bg-destructive/10 text-destructive',
};

function formatStatus(status: string) {
    return status
        .split('_')
        .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
        .join(' ');
}

function formatDate(value: string | null) {
    if (!value) return '—';

    const date = new Date(value);
    return Number.isNaN(date.getTime())
        ? '—'
        : new Intl.DateTimeFormat('en-PH', { dateStyle: 'medium' }).format(date);
}

function DeliveryRow({ delivery }: { delivery: Delivery }) {
    const status = delivery.delivery_status?.trim() || 'unassigned';
    const [deliveryStatus, setDeliveryStatus] = useState(status);
    const [processing, setProcessing] = useState(false);

    const saveStatus = (value: string) => {
        const previousStatus = deliveryStatus;
        setDeliveryStatus(value);
        setProcessing(true);
        router.patch(`/deliveries/${delivery.id}`, { delivery_status: value }, {
            preserveScroll: true,
            onError: () => setDeliveryStatus(previousStatus),
            onFinish: () => setProcessing(false),
        });
    };

    return (
        <TableRow>
            <TableCell className="pl-6 font-medium">#{delivery.laundry_order_id}</TableCell>
            <TableCell>{delivery.order?.customer?.name || 'Unknown customer'}</TableCell>
            <TableCell>{formatDate(delivery.delivery_date)}</TableCell>
            <TableCell>
                <Select value={deliveryStatus} onValueChange={saveStatus} disabled={processing}>
                    <SelectTrigger className="w-40">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="unassigned">Unassigned</SelectItem>
                        <SelectItem value="rescheduled">Rescheduled</SelectItem>
                        <SelectItem value="in_transit">In Transit</SelectItem>
                        <SelectItem value="delivered">Delivered</SelectItem>
                        <SelectItem value="cancelled">Cancelled</SelectItem>
                    </SelectContent>
                </Select>
            </TableCell>
            <TableCell className="pr-6">
                <Badge variant="outline" className={statusStyles[deliveryStatus] ?? 'border-muted bg-muted'}>
                    {formatStatus(deliveryStatus)}
                </Badge>
            </TableCell>
        </TableRow>
    );
}

export default function Index({ deliveries }: DeliveriesProps) {
    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Dashboard', href: '/dashboard' },
                { title: 'Deliveries', href: '/deliveries' },
            ]}
        >
            <Head title="Deliveries" />
            <main className="flex flex-1 flex-col gap-6 p-4 md:p-8">
                <div className="space-y-1">
                    <p className="text-primary text-sm font-medium">DELIVERY MANAGEMENT</p>
                    <h1 className="text-3xl font-semibold tracking-tight">Deliveries</h1>
                    <p className="text-muted-foreground text-sm">Track and update scheduled laundry deliveries.</p>
                </div>

                <Card>
                    <CardHeader className="border-b px-5 py-4 sm:px-6">
                        <div className="flex items-center gap-3">
                            <div className="bg-primary/10 text-primary rounded-lg p-2">
                                <Truck aria-hidden="true" className="size-5" />
                            </div>
                            <div>
                                <CardTitle className="text-base">All deliveries</CardTitle>
                                <CardDescription>
                                    {deliveries.total} {deliveries.total === 1 ? 'delivery' : 'deliveries'} scheduled
                                </CardDescription>
                            </div>
                        </div>
                    </CardHeader>
                    <CardContent className="p-0">
                        {deliveries.data.length === 0 ? (
                            <div className="flex flex-col items-center px-6 py-16 text-center">
                                <div className="bg-muted text-muted-foreground mb-4 rounded-full p-4">
                                    <Truck aria-hidden="true" className="size-7" />
                                </div>
                                <h2 className="text-base font-semibold">No deliveries yet</h2>
                                <p className="text-muted-foreground mt-1 max-w-sm text-sm">
                                    Deliveries are created automatically with new laundry orders.
                                </p>
                            </div>
                        ) : (
                            <>
                                <div className="overflow-x-auto">
                                    <Table>
                                        <TableHeader>
                                            <TableRow>
                                                <TableHead className="pl-6">Order</TableHead>
                                                <TableHead>Customer</TableHead>
                                                <TableHead>Delivery date</TableHead>
                                                <TableHead>Status</TableHead>
                                                <TableHead className="pr-6">Preview</TableHead>
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {deliveries.data.map((delivery) => (
                                                <DeliveryRow key={delivery.id} delivery={delivery} />
                                            ))}
                                        </TableBody>
                                    </Table>
                                </div>
                                {deliveries.last_page > 1 && (
                                    <div className="flex items-center justify-between border-t px-5 py-4 sm:px-6">
                                        <Button asChild variant="outline" size="sm" disabled={!deliveries.prev_page_url}>
                                            {deliveries.prev_page_url ? (
                                                <a href={deliveries.prev_page_url}>Previous</a>
                                            ) : (
                                                <span>Previous</span>
                                            )}
                                        </Button>
                                        <span className="text-muted-foreground text-sm">
                                            Page {deliveries.current_page} of {deliveries.last_page}
                                        </span>
                                        <Button asChild variant="outline" size="sm" disabled={!deliveries.next_page_url}>
                                            {deliveries.next_page_url ? (
                                                <a href={deliveries.next_page_url}>Next</a>
                                            ) : (
                                                <span>Next</span>
                                            )}
                                        </Button>
                                    </div>
                                )}
                            </>
                        )}
                    </CardContent>
                </Card>
            </main>
        </AppLayout>
    );
}
