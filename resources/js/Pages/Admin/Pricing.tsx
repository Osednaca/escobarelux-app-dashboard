import { Head, Link } from "@inertiajs/react";
import { LockKeyhole } from "lucide-react";
import Shell from "../../dashboard/Shell";
import { PageHeader, Pill } from "../../dashboard/primitives";
import type { Administrator } from "../../dashboard/live/identity";
import PricingCatalogScreen from "../../dashboard/pricing/CatalogScreen";
import {
  pricingSections,
  type PricingCatalog,
  type PricingResource,
  type PricingVehicle,
} from "../../dashboard/pricing/types";

export default function Pricing({
  section,
  available,
  catalog,
  auth,
  vehicles = [],
}: {
  section: PricingResource;
  available: boolean;
  catalog: PricingCatalog | null;
  auth: { user: Administrator };
  vehicles?: PricingVehicle[];
}) {
  const current =
    pricingSections.find((item) => item.section === section) ??
    pricingSections[0];
  return (
    <Shell
      section={`pricing/${current.section}`}
      mode="live"
      authUser={auth.user}
      basePath="/admin"
    >
      <Head title={`Pricing · ${current.label}`} />
      <div className="live-workspace pricing-workspace">
        <PageHeader
          eyebrow="PRICING / ESCOBARE LUX"
          title={current.label}
          description={current.description}
          actions={<Pill tone="gold">USD</Pill>}
        />
        <nav className="pricing-tabs" aria-label="Secciones de precios">
          {pricingSections.map((item) => (
            <Link
              key={item.section}
              href={`/admin/pricing/${item.section}`}
              aria-current={
                item.section === current.section ? "page" : undefined
              }
            >
              {item.label}
            </Link>
          ))}
        </nav>
        {!available || !catalog ? (
          <section className="panel pricing-unavailable" role="status">
            <LockKeyhole size={28} strokeWidth={1.3} />
            <h2>Configuración pendiente</h2>
            <p>
              El módulo de precios necesita su migración aditiva en Core. Una
              vez instalada, podrás configurar las tarifas reales aquí. No hay
              precios de ejemplo activos.
            </p>
          </section>
        ) : current.section === "simulator" ? (
          <section className="panel pricing-unavailable" role="status">
            <h2>Simulador pendiente</h2>
            <p>La configuración de tarifas ya está disponible. El simulador se incorpora en el siguiente bloque de esta actualización.</p>
          </section>
        ) : (
          <PricingCatalogScreen
            key={current.section}
            resource={current.section}
            catalog={catalog}
          />
        )}
      </div>
    </Shell>
  );
}
