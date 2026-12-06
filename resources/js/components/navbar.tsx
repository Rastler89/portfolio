import { Link, usePage } from '@inertiajs/react';
import { BookText, CodeSquare, HomeIcon, UserRound } from 'lucide-react';
import MotionTransition from './transition-component';

// Estructura de la web, no contenido: se queda en el código.
const itemsNavbar = [
    { id: 1, title: 'Inicio', icon: <HomeIcon size={25} color="#fff" strokeWidth={1} />, link: '/' },
    { id: 2, title: 'Sobre mí', icon: <UserRound size={25} color="#fff" strokeWidth={1} />, link: '/about-me' },
    { id: 3, title: 'Servicios', icon: <BookText size={25} color="#fff" strokeWidth={1} />, link: '/services' },
    { id: 4, title: 'Portfolio', icon: <CodeSquare size={25} color="#fff" strokeWidth={1} />, link: '/portfolio' },
];

const Navbar = () => {
    const pathname = usePage().url.split('?')[0];

    return (
        <MotionTransition position="right" className="fixed bottom-10 z-40 mt-auto flex h-max w-full flex-col items-center justify-center">
            <nav>
                <div className="flex items-center justify-center gap-2 rounded-full bg-white/15 px-4 py-1">
                    {itemsNavbar.map((item) => (
                        <div
                            key={item.id}
                            className={`cursor-pointer rounded-full px-3 py-2 transition duration-150 hover:bg-secondary ${pathname == item.link && 'bg-secondary'}`}
                        >
                            <Link href={item.link} aria-label={item.title}>
                                {item.icon}
                            </Link>
                        </div>
                    ))}
                </div>
            </nav>
        </MotionTransition>
    );
};

export default Navbar;
