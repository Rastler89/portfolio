import {
    BarChart3,
    Briefcase,
    Calculator,
    ClipboardList,
    Code2,
    FileText,
    FolderKanban,
    Globe,
    Inbox,
    KanbanSquare,
    LayoutDashboard,
    Menu,
    MessageSquareQuote,
    Package,
    Printer,
    Receipt,
    Settings,
    Users,
    Wrench,
    type LucideIcon,
} from 'lucide-react';

export type NavItem = { label: string; href: string; icon: LucideIcon };
export type NavGroup = { label: string; icon: LucideIcon; items: NavItem[] };

/**
 * Menú lateral del panel. Cada módulo es un grupo plegable.
 */
export const navigation: (NavItem | NavGroup)[] = [
    { label: 'Escritorio', href: '/panel', icon: LayoutDashboard },
    { label: 'Clientes', href: '/panel/clients', icon: Users },
    {
        label: 'Impresora 3D',
        icon: Printer,
        items: [
            { label: 'Resumen', href: '/panel/print', icon: BarChart3 },
            { label: 'Pedidos', href: '/panel/print/orders', icon: ClipboardList },
            { label: 'Calculadora', href: '/panel/print/calculator', icon: Calculator },
            { label: 'Diseños', href: '/panel/print/designs', icon: FolderKanban },
            { label: 'Filamentos', href: '/panel/print/materials', icon: Package },
            { label: 'Impresoras', href: '/panel/print/printers', icon: Printer },
        ],
    },
    {
        label: 'Desarrollo web',
        icon: Code2,
        items: [
            { label: 'Proyectos', href: '/panel/dev/projects', icon: FolderKanban },
            { label: 'Tareas', href: '/panel/dev/tasks', icon: KanbanSquare },
            { label: 'Solicitudes', href: '/panel/requests', icon: Inbox },
        ],
    },
    { label: 'Gastos', href: '/panel/expenses', icon: Receipt },
    {
        label: 'CMS',
        icon: Globe,
        items: [
            { label: 'Páginas', href: '/panel/pages', icon: FileText },
            { label: 'Portfolio', href: '/panel/portfolio', icon: Briefcase },
            { label: 'Servicios', href: '/panel/services', icon: Wrench },
            { label: 'Experiencia', href: '/panel/experiences', icon: Briefcase },
            { label: 'Testimonios', href: '/panel/testimonials', icon: MessageSquareQuote },
            { label: 'Menú de la web', href: '/panel/menu', icon: Menu },
            { label: 'Ajustes de la web', href: '/panel/settings', icon: Settings },
        ],
    },
];

export const isActive = (url: string, href: string) => (href === '/panel' || href === '/panel/print' ? url === href : url === href || url.startsWith(href + '/'));
