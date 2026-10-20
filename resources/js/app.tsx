import '../css/app.css';
import { createInertiaApp, http } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';
import type { ComponentType } from 'react';

// Cookies are shared across ports: never read or overwrite Dispatch's XSRF cookie.
http.setClient({ xsrfCookieName: 'escobarelux_dashboard_xsrf', xsrfHeaderName: 'X-XSRF-TOKEN' });

void createInertiaApp({
  title: (title) => `${title} · Escobare Lux`,
  resolve: (name) => resolvePageComponent<{ default: ComponentType }>(
    `./Pages/${name}.tsx`,
    import.meta.glob<{ default: ComponentType }>('./Pages/**/*.tsx'),
  ).then((page) => page.default),
  setup({ el, App, props }) {
    createRoot(el).render(<App {...props} />);
  },
  progress: { color: '#b09a64' },
});
