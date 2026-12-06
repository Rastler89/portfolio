import { Head, Link, router, usePage } from '@inertiajs/react';
import { Briefcase, ExternalLink, FileText, FolderKanban, LayoutDashboard, LogOut, Menu, MessageSquareQuote, Settings, Wrench } from 'lucide-react';
import type { ReactNode } from 'react';

const navigation = [
    { label: 'Escritorio', href: '/panel', icon: LayoutDashboard },
    { label: 'Páginas', href: '/panel/pages', icon: FileText },
    { label: 'Proyectos', href: '/panel/projects', icon: FolderKanban },
    { label: 'Servicios', href: '/panel/services', icon: Wrench },
    { label: 'Experiencia', href: '/panel/experiences', icon: Briefcase },
    { label: 'Testimonios', href: '/panel/testimonials', icon: MessageSquareQuote },
    { label: 'Menú', href: '/panel/menu', icon: Menu },
    { label: 'Ajustes', href: '/panel/settings', icon: Settings },
];

const PanelLayout = ({ children }: { children: ReactNode }) => {
    const { auth, flash } = usePage().props;
    const url = usePage().url.split('?')[0];

    return (
        <div className="flex min-h-screen bg-[#1a1530] text-white">
            <Head>
                <meta head-key="robots" name="robots" content="noindex,nofollow" />
            </Head>
            <aside className="flex w-60 shrink-0 flex-col border-r border-white/10 bg-darkBg">
                <Link href="/panel" className="px-6 py-5 text-2xl font-bold">
                    Rastler <span className="text-secondary">Panel</span>
                </Link>
                <nav className="flex-1 space-y-1 px-3">
                    {navigation.map(({ label, href, icon: Icon }) => (
                        <Link
                            key={href}
                            href={href}
                            className={`flex items-center gap-3 rounded-lg px-3 py-2 text-sm transition ${(href === '/panel' ? url === href : url.startsWith(href)) ? 'bg-secondary text-white' : 'text-slate-300 hover:bg-white/10'}`}
                        >
                            <Icon size={18} strokeWidth={1.5} />
                            {label}
                        </Link>
                    ))}
                </nav>
                <div className="space-y-1 border-t border-white/10 p-3">
                    <a href="/" target="_blank" className="flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-slate-300 hover:bg-white/10">
                        <ExternalLink size={18} strokeWidth={1.5} />
                        Ver la web
                    </a>
                    <button
                        type="button"
                        onClick={() => router.post('/panel/logout')}
                        className="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm text-slate-300 hover:bg-white/10"
                    >
                        <LogOut size={18} strokeWidth={1.5} />
                        Salir
                    </button>
                    {auth.user && <p className="truncate px-3 pt-2 text-xs text-slate-500">{auth.user.email}</p>}
                </div>
            </aside>
            <div className="flex-1 overflow-y-auto p-8">
                {flash.success && <div className="mb-6 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">{flash.success}</div>}
                {flash.error && <div className="mb-6 rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">{flash.error}</div>}
                {children}
            </div>
        </div>
    );
};

export default PanelLayout;
