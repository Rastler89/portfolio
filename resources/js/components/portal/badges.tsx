/**
 * Etiquetas de estado del portal (pedidos, solicitudes y tareas).
 */
const orderStyles: Record<string, string> = {
    quote: 'bg-amber-500/15 text-amber-300',
    confirmed: 'bg-sky-500/15 text-sky-300',
    in_production: 'bg-violet-500/20 text-violet-300',
    ready: 'bg-emerald-500/15 text-emerald-300',
    delivered: 'bg-slate-500/20 text-slate-300',
    cancelled: 'bg-red-500/15 text-red-300',
};

const requestStyles: Record<string, string> = {
    new: 'bg-amber-500/15 text-amber-300',
    reviewing: 'bg-sky-500/15 text-sky-300',
    accepted: 'bg-violet-500/20 text-violet-300',
    done: 'bg-emerald-500/15 text-emerald-300',
    rejected: 'bg-red-500/15 text-red-300',
};

export const taskStyles: Record<string, string> = {
    backlog: 'bg-slate-500/20 text-slate-300',
    todo: 'bg-sky-500/15 text-sky-300',
    in_progress: 'bg-violet-500/20 text-violet-300',
    review: 'bg-amber-500/15 text-amber-300',
    done: 'bg-emerald-500/15 text-emerald-300',
};

function Badge({ label, style }: { label: string; style?: string }) {
    return <span className={`inline-block rounded-full px-2.5 py-0.5 text-xs whitespace-nowrap ${style ?? 'bg-white/10 text-slate-300'}`}>{label}</span>;
}

export const OrderBadge = ({ status, label, awaits }: { status: string; label: string; awaits?: boolean }) => (
    <Badge label={label} style={awaits ? 'bg-secondary text-white' : orderStyles[status]} />
);

export const RequestBadge = ({ status, label }: { status: string; label: string }) => <Badge label={label} style={requestStyles[status]} />;

export const TaskBadge = ({ status, label }: { status: string; label: string }) => <Badge label={label} style={taskStyles[status]} />;
