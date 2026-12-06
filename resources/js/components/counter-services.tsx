import { usePage } from '@inertiajs/react';
import CountUpModule from 'react-countup';

// react-countup es CommonJS: en el bundle SSR el default llega envuelto en { default }.
const CountUp = ((CountUpModule as unknown as { default?: typeof CountUpModule }).default ?? CountUpModule) as typeof CountUpModule;

const CounterServices = () => {
    const { counters } = usePage().props.site;

    return (
        <div className="mx-auto my-8 grid max-w-3xl grid-cols-2 justify-between gap-3 md:grid-cols-4 md:gap-6">
            {counters.map(({ key, value, label }, index) => {
                // Separador vertical en todos menos el último.
                const lineRight = index < counters.length - 1;

                return (
                    <div key={key} className={`${lineRight && 'ltr'}`}>
                        <div className={`${lineRight && 'border-2 border-transparent px-4 md:border-e-gray-100'} ${lineRight && 'border-e-gray-100'}`}>
                            <p className="mb-2 flex text-2xl font-extrabold text-secondary md:text-4xl">
                                + <CountUp end={value} start={0} duration={5} />
                            </p>
                            <p className="max-w-[100px] text-xs uppercase">{label}</p>
                        </div>
                    </div>
                );
            })}
        </div>
    );
};

export default CounterServices;
