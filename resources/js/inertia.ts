import PanelLayout from '@/layouts/panel-layout';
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
        return null;
    },
    progress: {
        color: '#2196f3',
    },
};
