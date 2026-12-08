export type OrderSummary = {
    uuid: string;
    number: string;
    title: string;
    status: string;
    status_label: string;
    awaits_answer: boolean;
    is_paid: boolean;
    total: number | null;
    ordered_at: string | null;
    due_on: string | null;
};

export type RequestSummary = {
    uuid: string;
    number: string;
    title: string;
    status: string;
    status_label: string;
    priority: string;
    project: string | null;
    desired_due_on: string | null;
    created_at: string;
    tasks_count: number | null;
};

export type ThreadComment = { id: number; from_staff: boolean; author: string; body: string; created_at: string };
