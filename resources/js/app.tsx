import '../css/app.css';
import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';
import type { ComponentType } from 'react';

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
