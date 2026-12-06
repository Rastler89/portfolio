import { Icon } from '@/lib/icons';
import { Link, usePage } from '@inertiajs/react';
import MotionTransition from './transition-component';

const Navbar = () => {
    const { site } = usePage().props;
    const pathname = usePage().url.split('?')[0];

    return (
        <MotionTransition position="right" className="fixed bottom-10 z-40 mt-auto flex h-max w-full flex-col items-center justify-center">
            <nav>
                <div className="flex items-center justify-center gap-2 rounded-full bg-white/15 px-4 py-1">
                    {site.menu.map((item) => {
                        const icon = <Icon name={item.icon} size={25} color="#fff" strokeWidth={1} />;
                        const external = /^(https?:|mailto:)/.test(item.url);

                        return (
                            <div
                                key={item.url + item.label}
                                className={`cursor-pointer rounded-full px-3 py-2 transition duration-150 hover:bg-secondary ${pathname == item.url && 'bg-secondary'}`}
                            >
                                {external || item.opens_new_tab ? (
                                    <a href={item.url} aria-label={item.label} target={item.opens_new_tab ? '_blank' : undefined} rel="noopener noreferrer">
                                        {icon}
                                    </a>
                                ) : (
                                    <Link href={item.url} aria-label={item.label}>
                                        {icon}
                                    </Link>
                                )}
                            </div>
                        );
                    })}
                </div>
            </nav>
        </MotionTransition>
    );
};

export default Navbar;
