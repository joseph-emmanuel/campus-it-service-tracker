export type Option = {
    value: string;
    label: string;
};

export type RequestStateValue =
    | 'new'
    | 'in_progress'
    | 'on_hold'
    | 'resolved'
    | 'closed';

export type RequestPriorityValue = 'low' | 'medium' | 'high';

export type PersonSummary = {
    id: number;
    name: string;
};

export type ServiceRequestHistoryEntry = {
    id: number;
    previous_state: Option | null;
    new_state: Option & { value: RequestStateValue };
    note: string | null;
    changed_by: PersonSummary;
    created_at: string;
};

export type ServiceRequest = {
    id: number;
    number: string;
    title: string;
    description: string;
    category: Option;
    priority: Option & { value: RequestPriorityValue };
    state: Option & { value: RequestStateValue };
    requester: PersonSummary;
    assigned_agent: PersonSummary | null;
    history?: ServiceRequestHistoryEntry[];
    created_at: string;
    updated_at: string;
};

export type Paginated<T> = {
    data: T[];
    links: {
        prev: string | null;
        next: string | null;
    };
    meta: {
        current_page: number;
        last_page: number;
        from: number | null;
        to: number | null;
        total: number;
    };
};
