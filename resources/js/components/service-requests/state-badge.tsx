import { cn } from '@/lib/utils';
import type { Option, RequestStateValue } from '@/types';

// Colour supports the text label; it is never the only signal.
const stateStyles: Record<RequestStateValue, string> = {
    new: 'border-blue-200 bg-blue-50 text-blue-800',
    in_progress: 'border-amber-200 bg-amber-50 text-amber-900',
    on_hold: 'border-purple-200 bg-purple-50 text-purple-800',
    resolved: 'border-green-200 bg-green-50 text-green-800',
    closed: 'border-gray-300 bg-gray-100 text-gray-700',
};

export function StateBadge({
    state,
}: {
    state: Option & { value: RequestStateValue };
}) {
    return (
        <span
            className={cn(
                'inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-medium whitespace-nowrap',
                stateStyles[state.value],
            )}
        >
            {state.label}
        </span>
    );
}
