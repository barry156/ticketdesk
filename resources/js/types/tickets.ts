export type Option = { value: string; label: string };
export type PriorityOption = Option & { sla_hours: number };
export type IdName = { id: number; name: string };

export type UserSummary = { id: number; name: string; is_staff: boolean };

export type Attachment = {
    id: number;
    name: string;
    mime_type: string;
    size: number;
    url: string;
};

export type Ticket = {
    id: number;
    number: string;
    subject: string;
    description: string;
    status: Option;
    priority: Option;
    category?: IdName;
    requester?: UserSummary;
    assignee?: UserSummary | null;
    is_overdue: boolean;
    due_at: string;
    first_responded_at: string | null;
    resolved_at: string | null;
    messages_count?: number;
    attachments?: Attachment[];
    created_at: string;
    updated_at: string;
};

export type TicketMessage = {
    id: number;
    body: string;
    internal: boolean;
    author: UserSummary;
    attachments: Attachment[];
    created_at: string;
};

export type TicketEvent = {
    id: number;
    type: string;
    description: string;
    user: string | null;
    created_at: string;
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type Paginated<T> = {
    data: T[];
    links: {
        first: string | null;
        last: string | null;
        prev: string | null;
        next: string | null;
    };
    meta: {
        current_page: number;
        last_page: number;
        from: number | null;
        to: number | null;
        total: number;
        links: PaginationLink[];
    };
};
