import PublicLayout from '@/layouts/public-layout';

/**
 * Opciones comunes al cliente (app.tsx) y al servidor SSR (ssr.tsx).
 */
export const inertiaOptions = {
    // Las páginas públicas comparten navbar y cabecera. El panel tendrá el suyo.
    layout: (name: string) => (name.startsWith('Public/') ? PublicLayout : null),
    progress: {
        color: '#2196f3',
    },
};
