import type { Technology } from '@/types/public';

const Technologies = ({ data }: { data: Technology }) => {
    return (
        <span className="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium ring-1 ring-blue-500/50 ring-inset">{data.name}</span>
    );
};

export default Technologies;
