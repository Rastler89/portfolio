import { Head, Link, router, usePage } from '@inertiajs/react';
import { ClipboardList, FolderKanban, Home, LogOut, MessageSquarePlus } from 'lucide-react';
import type { ReactNode } from 'react';

const links = [
    { label: 'Inicio', href: '/clientes', icon: Home },
    { label: 'Pedidos 3D', href: '/clientes/pedidos', icon: ClipboardList },
    { label: 'Proyectos web', href: '/clientes/proyectos', icon: FolderKanban },
    { label: 'Solicitudes', href: '/clientes/solicitudes', icon: MessageSquarePlus },
];

const isActive = (url: string, href: string) => (href === '/clientes' ? url === href : url === href || url.startsWith(href + '/'));

/**
 * Área de clientes: barra superior con las cuatro secciones.
 */
const PortalLayout = ({ children }: { children: ReactNode }) => {
    const { portal, flash } = usePage().props;
    const url = usePage().url.split('?')[0];

    return (
        <div className="min-h-screen bg-[#1a1530] text-white">
            <Head>
                <meta head-key="robots" name="robots" content="noindex,nofollow" />
            </Head>
            <header className="border-b border-white/10 bg-darkBg">
                <div className="mx-auto flex max-w-6xl flex-wrap items-center gap-x-6 gap-y-3 px-4 py-4">
                    <Link href="/clientes" className="text-xl font-bold">
                        Rastler <span className="text-secondary">Clientes</span>
                    </Link>
                    <nav className="order-3 flex w-full gap-1 overflow-x-auto md:order-none md:w-auto md:flex-1">
                        {links.map(({ label, href, icon: Icon }) => (
                            <Link
                                key={href}
                                href={href}
                                className={`flex shrink-0 items-center gap-2 rounded-lg px-3 py-2 text-sm transition ${isActive(url, href) ? 'bg-secondary text-white' : 'text-slate-300 hover:bg-white/10'}`}
                            >
                                <Icon size={16} strokeWidth={1.5} />
                                {label}
                            </Link>
                        ))}
                    </nav>
                    <div className="ml-auto flex items-center gap-3 text-sm">
                        {portal && (
                            <span className="hidden text-right leading-tight sm:block">
                                <span className="block">{portal.name}</span>
                                {portal.client && <span className="block text-xs text-slate-400">{portal.client}</span>}
                            </span>
                        )}
                        <button type="button" onClick={() => router.post('/clientes/logout')} className="flex items-center gap-2 rounded-lg px-3 py-2 text-slate-300 hover:bg-white/10" aria-label="Salir">
                            <LogOut size={16} strokeWidth={1.5} />
                            <span className="hidden sm:inline">Salir</span>
                        </button>
                    </div>
                </div>
            </header>
            <div className="mx-auto max-w-6xl px-4 py-8">
                {flash.success && <div className="mb-6 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">{flash.success}</div>}
                {flash.error && <div className="mb-6 rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">{flash.error}</div>}
                {children}
            </div>
        </div>
    );
};

export default PortalLayout;
