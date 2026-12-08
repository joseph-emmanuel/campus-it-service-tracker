import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import ServiceRequestController from '@/actions/App/Http/Controllers/ServiceRequestController';
import InputError from '@/components/input-error';
import { PriorityBadge } from '@/components/service-requests/priority-badge';
import { StateBadge } from '@/components/service-requests/state-badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { formatDateTime } from '@/lib/format-date';
import { index } from '@/routes/requests';
import type { ServiceRequest } from '@/types';

type AvailableTransition = {
    value: string;
    label: string;
    requires_note: boolean;
};

type Props = {
    serviceRequest: { data: ServiceRequest };
    availableTransitions: AvailableTransition[];
    canAssignToSelf: boolean;
};

export default function ServiceRequestShow({
    serviceRequest: { data: serviceRequest },
    availableTransitions,
    canAssignToSelf,
}: Props) {
    const history = serviceRequest.history ?? [];

    return (
        <>
            <Head title={`${serviceRequest.number} ${serviceRequest.title}`} />

            <div className="flex w-full max-w-4xl flex-col gap-8 p-4 md:p-6">
                <header className="flex flex-col gap-3">
                    <p className="text-sm font-medium text-muted-foreground">
                        {serviceRequest.number}
                    </p>
                    <h1 className="text-xl font-semibold tracking-tight break-words">
                        {serviceRequest.title}
                    </h1>
                    <div className="flex flex-wrap gap-2">
                        <StateBadge state={serviceRequest.state} />
                        <PriorityBadge priority={serviceRequest.priority} />
                    </div>
                </header>

                <section
                    aria-labelledby="details-heading"
                    className="flex flex-col gap-4"
                >
                    <h2 id="details-heading" className="sr-only">
                        Request details
                    </h2>
                    <p className="break-words whitespace-pre-line">
                        {serviceRequest.description}
                    </p>
                    <dl className="grid gap-x-6 gap-y-3 rounded-lg border p-4 text-sm sm:grid-cols-2">
                        <Detail
                            term="Category"
                            value={serviceRequest.category.label}
                        />
                        <Detail
                            term="Priority"
                            value={serviceRequest.priority.label}
                        />
                        <Detail
                            term="State"
                            value={serviceRequest.state.label}
                        />
                        <Detail
                            term="Requester"
                            value={serviceRequest.requester.name}
                        />
                        <Detail
                            term="Assigned agent"
                            value={
                                serviceRequest.assigned_agent?.name ??
                                'Unassigned'
                            }
                        />
                        <Detail
                            term="Submitted"
                            value={formatDateTime(serviceRequest.created_at)}
                        />
                        <Detail
                            term="Last updated"
                            value={formatDateTime(serviceRequest.updated_at)}
                        />
                    </dl>
                </section>

                <section
                    aria-labelledby="actions-heading"
                    className="flex flex-col gap-4"
                >
                    <h2 id="actions-heading" className="text-base font-medium">
                        Actions
                    </h2>

                    {canAssignToSelf && (
                        <Form
                            {...ServiceRequestController.assign.form(
                                serviceRequest.id,
                            )}
                        >
                            {({ processing }) => (
                                <Button
                                    type="submit"
                                    variant="outline"
                                    disabled={processing}
                                    className="min-h-11 sm:min-h-9"
                                >
                                    Assign to me
                                </Button>
                            )}
                        </Form>
                    )}

                    {availableTransitions.length > 0 ? (
                        <TransitionForm
                            serviceRequestId={serviceRequest.id}
                            transitions={availableTransitions}
                        />
                    ) : (
                        <p className="text-sm text-muted-foreground">
                            {serviceRequest.state.value === 'closed'
                                ? 'This request is closed. Closed requests are final and cannot be changed.'
                                : 'There are no state changes you can make right now.'}
                        </p>
                    )}
                </section>

                <section
                    aria-labelledby="history-heading"
                    className="flex flex-col gap-4"
                >
                    <h2 id="history-heading" className="text-base font-medium">
                        History
                    </h2>
                    <ol className="flex flex-col gap-4 border-l pl-4">
                        {history.map((entry) => (
                            <li key={entry.id} className="flex flex-col gap-1">
                                <p className="text-sm">
                                    <span className="font-medium">
                                        {entry.changed_by.name}
                                    </span>{' '}
                                    {entry.previous_state
                                        ? `changed the state from ${entry.previous_state.label} to ${entry.new_state.label}`
                                        : 'submitted the request'}
                                </p>
                                <time
                                    dateTime={entry.created_at}
                                    className="text-xs text-muted-foreground"
                                >
                                    {formatDateTime(entry.created_at)}
                                </time>
                                {entry.note && (
                                    <p className="rounded-md bg-muted/50 p-3 text-sm break-words whitespace-pre-line">
                                        {entry.note}
                                    </p>
                                )}
                            </li>
                        ))}
                    </ol>
                </section>
            </div>
        </>
    );
}

function Detail({ term, value }: { term: string; value: string }) {
    return (
        <div className="flex flex-col gap-0.5">
            <dt className="text-muted-foreground">{term}</dt>
            <dd className="font-medium">{value}</dd>
        </div>
    );
}

function TransitionForm({
    serviceRequestId,
    transitions,
}: {
    serviceRequestId: number;
    transitions: AvailableTransition[];
}) {
    const [selected, setSelected] = useState<string>('');
    const requiresNote =
        transitions.find((transition) => transition.value === selected)
            ?.requires_note ?? false;

    return (
        <Form
            {...ServiceRequestController.transition.form(serviceRequestId)}
            noValidate
            resetOnSuccess
            onSuccess={() => setSelected('')}
            className="flex flex-col gap-4 rounded-lg border p-4"
        >
            {({ processing, errors }) => (
                <>
                    <fieldset
                        className="flex flex-col gap-2"
                        aria-describedby={
                            errors.state ? 'state-error' : undefined
                        }
                    >
                        <legend className="mb-2 text-sm font-medium">
                            Change state to
                        </legend>
                        {transitions.map((transition) => (
                            <label
                                key={transition.value}
                                className="flex min-h-11 cursor-pointer items-center gap-3 rounded-md border px-3 text-sm has-[:checked]:border-primary has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-ring sm:min-h-9"
                            >
                                <input
                                    type="radio"
                                    name="state"
                                    value={transition.value}
                                    checked={selected === transition.value}
                                    onChange={() =>
                                        setSelected(transition.value)
                                    }
                                    className="size-4 accent-primary"
                                />
                                {transition.label}
                                {transition.requires_note && (
                                    <span className="text-muted-foreground">
                                        (note required)
                                    </span>
                                )}
                            </label>
                        ))}
                    </fieldset>
                    <InputError
                        id="state-error"
                        role="alert"
                        message={errors.state}
                    />

                    <div className="grid gap-2">
                        <Label htmlFor="note">
                            Note {requiresNote ? '(required)' : '(optional)'}
                        </Label>
                        <textarea
                            id="note"
                            name="note"
                            rows={3}
                            maxLength={2000}
                            required={requiresNote}
                            aria-invalid={!!errors.note}
                            aria-describedby={
                                errors.note ? 'note-error' : undefined
                            }
                            placeholder="Hold reason, resolution notes or reason for reopening"
                            className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive md:text-sm"
                        />
                        <InputError
                            id="note-error"
                            role="alert"
                            message={errors.note}
                        />
                    </div>

                    <div>
                        <Button
                            type="submit"
                            disabled={processing || selected === ''}
                            className="min-h-11 sm:min-h-9"
                        >
                            {processing ? 'Updating…' : 'Update state'}
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}

ServiceRequestShow.layout = {
    breadcrumbs: [{ title: 'Service requests', href: index() }],
};
