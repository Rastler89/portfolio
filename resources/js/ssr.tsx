import { createInertiaApp } from '@inertiajs/react';
import { inertiaOptions } from './inertia';

// El plugin @inertiajs/vite envuelve esta llamada con el servidor SSR de Node
// (puerto 13714) al construir con `vite build --ssr`.
createInertiaApp({ ...inertiaOptions });
