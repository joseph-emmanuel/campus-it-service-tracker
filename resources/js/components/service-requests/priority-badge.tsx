import { cn } from '@/lib/utils';
import type { Option, RequestPriorityValue } from '@/types';

const priorityStyles: Record<RequestPriorityValue, string> = {
    low: 'border-gray-300 bg-white text-gray-700',
    medium: 'border-orange-200 bg-orange-50 text-orange-900',
    high: 'border-red-200 bg-red-50 text-red-800',
};

export function PriorityBadge({
    priority,
}: {
    priority: Option & { value: RequestPriorityValue };
}) {
    return (
        <span
            className={cn(
                'inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-medium whitespace-nowrap',
                priorityStyles[priority.value],
            )}
        >
            {priority.label}
        </span>
    );
}
