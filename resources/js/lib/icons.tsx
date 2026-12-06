import {
    Book,
    BookText,
    CircleHelp,
    CodeSquare,
    Computer,
    Crop,
    Github,
    HomeIcon,
    Linkedin,
    Pencil,
    Rocket,
    Rss,
    Speech,
    Twitch,
    Twitter,
    UserRound,
    Workflow,
    Youtube,
    type LucideIcon,
    type LucideProps,
} from 'lucide-react';

/**
 * Iconos que el panel puede elegir por nombre. En BD se guarda el nombre
 * ("Pencil") y aquí se resuelve el componente; uno desconocido cae en
 * CircleHelp para no romper la página.
 */
export const icons: Record<string, LucideIcon> = {
    Book,
    BookText,
    CodeSquare,
    Computer,
    Crop,
    Github,
    HomeIcon,
    Linkedin,
    Pencil,
    Rocket,
    Rss,
    Speech,
    Twitch,
    Twitter,
    UserRound,
    Workflow,
    Youtube,
};

export function Icon({ name, ...props }: { name: string | null } & Omit<LucideProps, 'name'>) {
    const Component = (name && icons[name]) || CircleHelp;

    return <Component {...props} />;
}
