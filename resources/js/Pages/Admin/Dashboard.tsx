import { Head } from '@inertiajs/react';

type DashboardProps = {
  section: string;
  preview: { enabled: true; synthetic: true };
};

export default function Dashboard({ section }: DashboardProps) {
  return (
    <main className="min-h-screen bg-stone-100 p-12 text-stone-900">
      <Head title="Administración" />
      <p className="text-sm uppercase tracking-widest">Escobare Lux</p>
      <h1 className="mt-4 text-4xl">Administración de clientes</h1>
      <p className="mt-6">Vista previa con datos de muestra · {section}</p>
    </main>
  );
}
