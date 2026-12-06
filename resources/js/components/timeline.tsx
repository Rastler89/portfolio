import { formatYearMonth } from '@/lib/format';
import type { Experience } from '@/types/public';

const Timeline = ({ experience }: { experience: Experience[] }) => {
    return (
        <div className="flex flex-col justify-center divide-y divide-slate-200">
            <div className="mx-auto w-full max-w-3xl md:pt-20 md:pb-40">
                <div className="-my-6">
                    {experience.map((data) => (
                        <div key={data.id} className="group relative py-6 pl-8 sm:pl-32">
                            <h3 className="mb-1 text-2xl font-bold sm:mb-0">{data.role}</h3>
                            <div className="mb-1 flex flex-col items-start group-last:before:hidden before:absolute before:left-2 before:h-full before:-translate-x-1/2 before:translate-y-3 before:self-start before:bg-slate-300 before:px-px after:absolute after:left-2 after:box-content after:h-2 after:w-2 after:-translate-x-1/2 after:translate-y-1.5 after:rounded-full after:border-4 after:border-slate-50 after:bg-indigo-600 sm:flex-row sm:before:left-0 sm:before:ml-[6.5rem] sm:after:left-0 sm:after:ml-[6.5rem]">
                                <time
                                    dateTime={data.started_at}
                                    className="left-0 mb-3 inline-flex h-6 w-20 translate-y-0.5 items-center justify-center rounded-full bg-emerald-100 text-xs font-semibold text-emerald-600 uppercase sm:absolute sm:mb-0"
                                >
                                    {formatYearMonth(data.started_at)}
                                </time>
                                <p className="text-xl font-bold text-gray-400">{data.company}</p>
                            </div>
                            <p className="max-w-md text-slate-400">{data.description}</p>
                        </div>
                    ))}
                </div>
            </div>
        </div>
    );
};

export default Timeline;
