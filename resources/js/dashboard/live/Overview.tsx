import { Link } from "@inertiajs/react";
import { ArrowRight, CalendarDays, UsersRound } from "lucide-react";
import { Empty, MetricStrip, PageHeader, Pill } from "../primitives";
import DateRange from "./DateRange";
import { money, serviceDate } from "./format";
import type { OverviewPage, TripRecord } from "./types";

export default function LiveOverview({ data }: { data: OverviewPage }) {
  const { summary } = data;
  return (
    <>
      <PageHeader
        eyebrow="CUSTOMER EXPERIENCE / LOS ANGELES"
        title="Cada viaje, una relación."
        description="Una mirada a las reservas y a la actividad registrada."
      />
      <DateRange filters={data.filters} endpoint="/admin/overview" />
      <MetricStrip
        label="Resumen de actividad registrada"
        items={[
          {
            label: "Viajes del período",
            value: summary.tripCount.toLocaleString("es-US"),
            detail: "Por día de servicio",
          },
          {
            label: "Importe registrado",
            value: money(summary.recordedTotalMinor),
            detail: "USD · sin conciliación de pagos",
          },
          {
            label: "Viajes finalizados",
            value: summary.completedTripCount.toLocaleString("es-US"),
            detail: "Finalizado o documento cargado",
          },
          {
            label: "Clientes persistentes",
            value: summary.customerCount.toLocaleString("es-US"),
            detail: "Todos los perfiles registrados",
          },
        ]}
      />
      <div className="overview-grid">
        <section className="panel live-status-panel">
          <div className="panel-heading">
            <div>
              <p className="eyebrow">ACTIVIDAD DEL PERÍODO</p>
              <h2>El avance de cada viaje</h2>
            </div>
            <Pill>Estado operativo</Pill>
          </div>
          {data.statuses.length === 0 ? (
            <Empty
              title="Sin actividad en este período"
              description="Consulta otras fechas para ver sus viajes registrados."
            />
          ) : (
            <ul className="live-status-list">
              {data.statuses.map((status) => (
                <li key={status.value}>
                  <div>
                    <span>{status.label}</span>
                    <strong>{status.count.toLocaleString("es-US")}</strong>
                  </div>
                  <progress
                    value={status.count}
                    max={Math.max(1, summary.tripCount)}
                    aria-label={`${status.label}: ${status.count} viajes`}
                  />
                </li>
              ))}
            </ul>
          )}
        </section>
        <section className="experience-panel">
          <div className="experience-crest">
            <UsersRound size={27} strokeWidth={1.2} />
          </div>
          <p className="eyebrow">RELACIONES QUE IMPORTAN</p>
          <h2>La atención comienza con cada persona.</h2>
          <p>
            Cada reserva conserva la información de su cliente. Los perfiles
            permiten reunir su relación con Escobare Lux.
          </p>
          <div className="experience-stats">
            <div>
              <strong>
                {summary.unlinkedTripCount.toLocaleString("es-US")}
              </strong>
              <span>Viajes del período sin perfil vinculado</span>
            </div>
          </div>
          <Link href="/admin/customers">
            Ver clientes <ArrowRight size={16} />
          </Link>
        </section>
      </div>
      <div className="overview-lower">
        <TripList
          title="Próximos viajes"
          eyebrow="EN EL HORIZONTE"
          items={data.upcomingTrips}
          empty="No hay próximos viajes registrados."
        />
        <TripList
          title="Reservas recientes"
          eyebrow="ÚLTIMOS REGISTROS"
          items={data.recentTrips}
          empty="No hay viajes registrados en este período."
        />
      </div>
      <p className="live-data-note">
        El período corresponde al día de servicio en Los Angeles. El importe
        registrado incluye los estados de pago guardados y no equivale a
        ingresos cobrados.
      </p>
    </>
  );
}

function TripList({
  title,
  eyebrow,
  items,
  empty,
}: {
  title: string;
  eyebrow: string;
  items: TripRecord[];
  empty: string;
}) {
  return (
    <section className="panel">
      <div className="panel-heading">
        <div>
          <p className="eyebrow">{eyebrow}</p>
          <h2>{title}</h2>
        </div>
        <Link href="/admin/trips" className="text-link">
          Ver todos <ArrowRight size={14} />
        </Link>
      </div>
      {items.length === 0 ? (
        <Empty title="Sin viajes" description={empty} />
      ) : (
        <div className="reservation-list">
          {items.map((trip) => (
            <Link
              key={trip.id}
              className="reservation-row"
              href={
                trip.tripNumber
                  ? `/admin/trips?q=${encodeURIComponent(trip.tripNumber)}`
                  : "/admin/trips"
              }
            >
              <div className="reservation-date">
                <CalendarDays size={15} />
                <strong>{serviceDate(trip.serviceDate)}</strong>
                <span>{trip.pickupTime?.slice(0, 5) ?? "Sin hora"}</span>
              </div>
              <div className="reservation-route">
                <strong>{trip.clientName || "Sin nombre registrado"}</strong>
                <span>{trip.tripNumber ?? "Sin referencia"}</span>
              </div>
              <Pill>{trip.statusLabel}</Pill>
            </Link>
          ))}
        </div>
      )}
    </section>
  );
}
