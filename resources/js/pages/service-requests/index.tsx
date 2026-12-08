import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { PriorityBadge } from '@/components/service-requests/priority-badge';
import { StateBadge } from '@/components/service-requests/state-badge';
import { Button } from '@/components/ui/button';
import { formatDateTime } from '@/lib/format-date';
import { cn } from '@/lib/utils';
import { create, index, show } from '@/routes/requests';
import type { Option, Paginated, ServiceRequest } from '@/types';

type Props = {
    serviceRequests: Paginated<ServiceRequest>;
    filters: { state: string | null };
    states: Option[];
    canCreate: boolean;
};

export default function ServiceRequestIndex({
    serviceRequests,
    filters,
    states,
    canCreate,
}: Props) {
    const { data, links, meta } = serviceRequests;
    const filterOptions = [{ value: null, label: 'All' }, ...states];

    return (
        <>
            <Head title="Service requests" />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <header className="space-y-0.5">
                        <h1 className="text-xl font-semibold tracking-tight">
                            Service requests
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {canCreate
                                ? 'Requests you have submitted to IT.'
                                : 'All requests submitted by campus users.'}
                        </p>
                    </header>
                    {canCreate && (
                        <Button asChild className="min-h-11 sm:min-h-9">
                            <Link href={create()}>
                                <Plus aria-hidden="true" />
                                New request
                            </Link>
                        </Button>
                    )}
                </div>

                <nav aria-label="Filter by state">
                    <ul className="flex flex-wrap gap-2">
                        {filterOptions.map((option) => {
                            const isActive = filters.state === option.value;

                            return (
                                <li key={option.label}>
                                    <Link
                                        href={index({
                                            query: option.value
                                                ? { state: option.value }
                                                : {},
                                        })}
                                        aria-current={
                                            isActive ? 'page' : undefined
                                        }
                                        preserveScroll
                                        className={cn(
                                            'inline-flex min-h-11 items-center rounded-md border px-3 text-sm font-medium focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:min-h-9',
                                            isActive
                                                ? 'border-primary bg-primary text-primary-foreground'
                                                : 'bg-background hover:bg-accent',
                                        )}
                                    >
                                        {option.label}
                                    </Link>
                                </li>
                            );
                        })}
                    </ul>
                </nav>

                <p className="text-sm text-muted-foreground" aria-live="polite">
                    {meta.total === 0
                        ? 'No requests found.'
                        : `Showing ${meta.from}–${meta.to} of ${meta.total} requests.`}
                </p>

                {data.length > 0 && (
                    <>
                        {/* Desktop and tablet: table */}
                        <div className="hidden overflow-x-auto rounded-lg border md:block">
                            <table className="w-full text-left text-sm">
                                <caption className="sr-only">
                                    Service requests
                                </caption>
                                <thead className="bg-muted/50 text-muted-foreground">
                                    <tr>
                                        <th
                                            scope="col"
                                            className="px-4 py-3 font-medium"
                                        >
                                            Number
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-4 py-3 font-medium"
                                        >
                                            Title
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-4 py-3 font-medium"
                                        >
                                            State
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-4 py-3 font-medium"
                                        >
                                            Priority
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-4 py-3 font-medium"
                                        >
                                            Requester
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-4 py-3 font-medium"
                                        >
                                            Assigned agent
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-4 py-3 font-medium"
                                        >
                                            Submitted
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-4 py-3 font-medium"
                                        >
                                            Updated
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {data.map((serviceRequest) => (
                                        <tr key={serviceRequest.id}>
                                            <td className="px-4 py-3 whitespace-nowrap">
                                                <Link
                                                    href={show(
                                                        serviceRequest.id,
                                                    )}
                                                    className="font-medium text-primary underline-offset-4 hover:underline focus-visible:underline"
                                                >
                                                    {serviceRequest.number}
                                                </Link>
                                            </td>
                                            <td className="px-4 py-3">
                                                {serviceRequest.title}
                                            </td>
                                            <td className="px-4 py-3">
                                                <StateBadge
                                                    state={serviceRequest.state}
                                                />
                                            </td>
                                            <td className="px-4 py-3">
                                                <PriorityBadge
                                                    priority={
                                                        serviceRequest.priority
                                                    }
                                                />
                                            </td>
                                            <td className="px-4 py-3">
                                                {serviceRequest.requester.name}
                                            </td>
                                            <td className="px-4 py-3">
                                                {serviceRequest.assigned_agent
                                                    ?.name ?? 'Unassigned'}
                                            </td>
                                            <td className="px-4 py-3 whitespace-nowrap">
                                                {formatDateTime(
                                                    serviceRequest.created_at,
                                                )}
                                            </td>
                                            <td className="px-4 py-3 whitespace-nowrap">
                                                {formatDateTime(
                                                    serviceRequest.updated_at,
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        {/* Mobile: cards */}
                        <ul className="flex flex-col gap-3 md:hidden">
                            {data.map((serviceRequest) => (
                                <li
                                    key={serviceRequest.id}
                                    className="rounded-lg border p-4"
                                >
                                    <Link
                                        href={show(serviceRequest.id)}
                                        className="block font-medium text-primary underline-offset-4 hover:underline focus-visible:underline"
                                    >
                                        <span className="block text-xs text-muted-foreground">
                                            {serviceRequest.number}
                                        </span>
                                        {serviceRequest.title}
                                    </Link>
                                    <div className="mt-2 flex flex-wrap gap-2">
                                        <StateBadge
                                            state={serviceRequest.state}
                                        />
                                        <PriorityBadge
                                            priority={serviceRequest.priority}
                                        />
                                    </div>
                                    <dl className="mt-3 grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 text-sm">
                                        <dt className="text-muted-foreground">
                                            Requester
                                        </dt>
                                        <dd>{serviceRequest.requester.name}</dd>
                                        <dt className="text-muted-foreground">
                                            Agent
                                        </dt>
                                        <dd>
                                            {serviceRequest.assigned_agent
                                                ?.name ?? 'Unassigned'}
                                        </dd>
                                        <dt className="text-muted-foreground">
                                            Submitted
                                        </dt>
                                        <dd>
                                            {formatDateTime(
                                                serviceRequest.created_at,
                                            )}
                                        </dd>
                                        <dt className="text-muted-foreground">
                                            Updated
                                        </dt>
                                        <dd>
                                            {formatDateTime(
                                                serviceRequest.updated_at,
                                            )}
                                        </dd>
                                    </dl>
                                </li>
                            ))}
                        </ul>
                    </>
                )}

                {meta.last_page > 1 && (
                    <nav
                        aria-label="Pagination"
                        className="flex items-center justify-between gap-4"
                    >
                        {links.prev ? (
                            <Button
                                variant="outline"
                                asChild
                                className="min-h-11 sm:min-h-9"
                            >
                                <Link href={links.prev} preserveScroll>
                                    Previous
                                </Link>
                            </Button>
                        ) : (
                            <span />
                        )}
                        <span className="text-sm text-muted-foreground">
                            Page {meta.current_page} of {meta.last_page}
                        </span>
                        {links.next ? (
                            <Button
                                variant="outline"
                                asChild
                                className="min-h-11 sm:min-h-9"
                            >
                                <Link href={links.next} preserveScroll>
                                    Next
                                </Link>
                            </Button>
                        ) : (
                            <span />
                        )}
                    </nav>
                )}
            </div>
        </>
    );
}

ServiceRequestIndex.layout = {
    breadcrumbs: [{ title: 'Service requests', href: index() }],
};
