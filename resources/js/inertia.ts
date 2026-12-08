import PanelLayout from '@/layouts/panel-layout';
import PortalLayout from '@/layouts/portal-layout';
import PublicLayout from '@/layouts/public-layout';

/**
 * Opciones comunes al cliente (app.tsx) y al servidor SSR (ssr.tsx).
 */
export const inertiaOptions = {
    // Web pública: navbar y cabecera de la web. Panel: barra lateral.
    // El login del panel no lleva layout.
    layout: (name: string) => {
        if (name.startsWith('Public/')) return PublicLayout;
        if (name.startsWith('Panel/Auth/')) return null;
        if (name.startsWith('Panel/')) return PanelLayout;
        // Portal de clientes: cabecera propia; login y contraseña sin layout.
        if (name.startsWith('Portal/Auth/')) return null;
        if (name.startsWith('Portal/')) return PortalLayout;
        return null;
    },
    progress: {
        color: '#2196f3',
    },
};
