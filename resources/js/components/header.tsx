import { Icon } from '@/lib/icons';
import { Link, usePage } from '@inertiajs/react';
import MotionTransition from './transition-component';

const Header = () => {
    const { social_links } = usePage().props.site;

    return (
        <MotionTransition position="bottom" className="absolute top-5 z-40 inline-block w-full px-20">
            <header className="container mx-auto max-w-6xl justify-between md:flex">
                <Link href="/">
                    <h1 className="my-3 text-center text-4xl font-bold md:text-left">
                        Rastler
                        <span className="text-secondary">&nbsp;Dev</span>
                    </h1>
                </Link>
                <div className="flex items-center justify-center gap-7">
                    {social_links.map(({ network, url, icon }) => (
                        <a
                            key={network}
                            href={url}
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label={network}
                            className="transition-all duration-300 hover:text-secondary"
                        >
                            <Icon name={icon} size={30} strokeWidth={1} />
                        </a>
                    ))}
                </div>
            </header>
        </MotionTransition>
    );
};

export default Header;
