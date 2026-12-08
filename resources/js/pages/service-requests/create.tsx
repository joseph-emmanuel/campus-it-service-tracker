import { Form, Head, Link } from '@inertiajs/react';
import ServiceRequestController from '@/actions/App/Http/Controllers/ServiceRequestController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { create, index } from '@/routes/requests';
import type { Option } from '@/types';

type Props = {
    categories: Option[];
    priorities: Option[];
};

const fields = ['title', 'description', 'category', 'priority'] as const;

// Matches the starter kit's Input styling for native select and textarea.
const controlClass =
    'w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive md:text-sm';

/**
 * Move focus to the first field with an error so keyboard and
 * screen reader users land on the problem.
 */
function focusFirstError(errors: Record<string, string>): void {
    const firstInvalid = fields.find((field) => errors[field]);

    if (firstInvalid) {
        document.getElementById(firstInvalid)?.focus();
    }
}

export default function ServiceRequestCreate({
    categories,
    priorities,
}: Props) {
    return (
        <>
            <Head title="New request" />

            <div className="flex w-full max-w-2xl flex-col gap-6 p-4 md:p-6">
                <header className="space-y-0.5">
                    <h1 className="text-xl font-semibold tracking-tight">
                        New service request
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Tell IT what you need. All fields are required.
                    </p>
                </header>

                <Form
                    {...ServiceRequestController.store.form()}
                    noValidate
                    onError={focusFirstError}
                    className="flex flex-col gap-6"
                >
                    {({ processing, errors }) => {
                        const errorCount = fields.filter(
                            (field) => errors[field],
                        ).length;

                        return (
                            <>
                                {errorCount > 0 && (
                                    <div
                                        role="alert"
                                        className="rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-800"
                                    >
                                        Please fix {errorCount}{' '}
                                        {errorCount === 1 ? 'error' : 'errors'}{' '}
                                        below.
                                    </div>
                                )}

                                <div className="grid gap-2">
                                    <Label htmlFor="title">Title</Label>
                                    <Input
                                        id="title"
                                        name="title"
                                        required
                                        maxLength={255}
                                        autoComplete="off"
                                        placeholder="e.g. Laptop will not connect to the Wi-Fi"
                                        aria-invalid={!!errors.title}
                                        aria-describedby={
                                            errors.title
                                                ? 'title-error'
                                                : undefined
                                        }
                                        className="min-h-11 md:min-h-9"
                                    />
                                    <InputError
                                        id="title-error"
                                        message={errors.title}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="description">
                                        Description
                                    </Label>
                                    <textarea
                                        id="description"
                                        name="description"
                                        required
                                        rows={6}
                                        maxLength={5000}
                                        placeholder="What happened, where you are, and anything you have already tried."
                                        aria-invalid={!!errors.description}
                                        aria-describedby={
                                            errors.description
                                                ? 'description-error'
                                                : undefined
                                        }
                                        className={controlClass}
                                    />
                                    <InputError
                                        id="description-error"
                                        message={errors.description}
                                    />
                                </div>

                                <div className="grid gap-6 sm:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label htmlFor="category">
                                            Category
                                        </Label>
                                        <select
                                            id="category"
                                            name="category"
                                            required
                                            defaultValue=""
                                            aria-invalid={!!errors.category}
                                            aria-describedby={
                                                errors.category
                                                    ? 'category-error'
                                                    : undefined
                                            }
                                            className={`${controlClass} min-h-11 md:min-h-9`}
                                        >
                                            <option value="" disabled>
                                                Choose a category
                                            </option>
                                            {categories.map((category) => (
                                                <option
                                                    key={category.value}
                                                    value={category.value}
                                                >
                                                    {category.label}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError
                                            id="category-error"
                                            message={errors.category}
                                        />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="priority">
                                            Priority
                                        </Label>
                                        <select
                                            id="priority"
                                            name="priority"
                                            required
                                            defaultValue=""
                                            aria-invalid={!!errors.priority}
                                            aria-describedby={
                                                errors.priority
                                                    ? 'priority-error'
                                                    : undefined
                                            }
                                            className={`${controlClass} min-h-11 md:min-h-9`}
                                        >
                                            <option value="" disabled>
                                                Choose a priority
                                            </option>
                                            {priorities.map((priority) => (
                                                <option
                                                    key={priority.value}
                                                    value={priority.value}
                                                >
                                                    {priority.label}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError
                                            id="priority-error"
                                            message={errors.priority}
                                        />
                                    </div>
                                </div>

                                <div className="flex flex-col-reverse gap-3 sm:flex-row sm:items-center">
                                    <Button
                                        type="submit"
                                        disabled={processing}
                                        className="min-h-11 sm:min-h-9"
                                    >
                                        {processing
                                            ? 'Submitting…'
                                            : 'Submit request'}
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        asChild
                                        className="min-h-11 sm:min-h-9"
                                    >
                                        <Link href={index()}>Cancel</Link>
                                    </Button>
                                </div>
                            </>
                        );
                    }}
                </Form>
            </div>
        </>
    );
}

ServiceRequestCreate.layout = {
    breadcrumbs: [
        { title: 'Service requests', href: index() },
        { title: 'New request', href: create() },
    ],
};
