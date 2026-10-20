import { useState } from "react";
import { ArrowRight, ArrowUpRight } from "lucide-react";
import { Button, Dialog, Empty, PageHeader, Pill } from "../primitives";
import { ReadControls, ServerPagination } from "./ReadControls";
import { money, serviceDate, sourceLabel } from "./format";
import type { TripPage, TripRecord } from "./types";

export default function LiveTrips({
  data,
  embedded = false,
  endpoint,
  extraQuery,
}: {
  data: TripPage;
  embedded?: boolean;
  endpoint?: string;
  extraQuery?: Record<string, string>;
}) {
  const [selected, setSelected] = useState<TripRecord | null>(null);
  return (
    <>
      {!embedded && (
        <PageHeader
          eyebrow="TRIPS / RESERVAS"
          title="El viaje completo."
          description="Reservas y datos históricos compartidos con Dispatch."
          actions={
            <Pill>
              {data.pagination.total.toLocaleString("es-US")} resultados
            </Pill>
          }
        />
      )}
      <section className="panel">
        <ReadControls
          section="trips"
          filters={data.filters}
          pagination={data.pagination}
          endpoint={endpoint}
          extraQuery={extraQuery}
        />
        <div className="table-scroll">
          <table>
            <caption className="sr-only">Viajes registrados</caption>
            <thead>
              <tr>
                <th>Reserva / Cliente</th>
                <th>Ruta</th>
                <th>Servicio · Los Angeles</th>
                <th>Estado operativo</th>
                <th>Importe registrado</th>
                <th>
                  <span className="sr-only">Detalle</span>
                </th>
              </tr>
            </thead>
            <tbody>
              {data.items.map((trip) => (
                <tr key={trip.id}>
                  <td>
                    <button
                      className="table-name"
                      onClick={() => setSelected(trip)}
                    >
                      <strong>{trip.tripNumber ?? "Sin referencia"}</strong>
                      <small>
                        {trip.clientName || "Sin nombre registrado"}
                      </small>
                    </button>
                  </td>
                  <td>
                    <span className="table-stack">
                      <strong>
                        {trip.pickupAddress ?? "Sin origen registrado"}
                      </strong>
                      <small>
                        <ArrowRight size={11} />{" "}
                        {trip.dropoffAddress ?? "Sin destino registrado"}
                      </small>
                    </span>
                  </td>
                  <td>
                    <span className="table-stack">
                      <strong>{serviceDate(trip.serviceDate)}</strong>
                      <small>
                        {trip.pickupTime?.slice(0, 5) ?? "Sin hora registrada"}
                      </small>
                    </span>
                  </td>
                  <td>
                    <Pill
                      tone={
                        trip.currentStatus === "scheduled" ? "gold" : "neutral"
                      }
                    >
                      {trip.statusLabel}
                    </Pill>
                  </td>
                  <td className="numeric">{money(trip.totalMinor)}</td>
                  <td>
                    <Button
                      variant="ghost"
                      aria-label={`Ver reserva ${trip.tripNumber ?? `ID ${trip.id}`}`}
                      onClick={() => setSelected(trip)}
                    >
                      <ArrowUpRight size={16} />
                    </Button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        {data.items.length === 0 && (
          <Empty
            title="No hay viajes en esta consulta"
            description="Cambia la búsqueda, el período o los filtros para consultar otras reservas."
          />
        )}
        <ServerPagination
          section="trips"
          filters={data.filters}
          pagination={data.pagination}
          endpoint={endpoint}
          extraQuery={extraQuery}
        />
      </section>
      <p className="live-data-note">
        El estado operativo describe el avance del viaje. Los importes y estados
        de pago corresponden al registro de la reserva.
      </p>
      {selected && (
        <TripDetails trip={selected} onClose={() => setSelected(null)} />
      )}
    </>
  );
}

function TripDetails({
  trip,
  onClose,
}: {
  trip: TripRecord;
  onClose: () => void;
}) {
  return (
    <Dialog
      title={
        trip.tripNumber
          ? `Reserva ${trip.tripNumber}`
          : "Reserva sin referencia"
      }
      eyebrow="DETALLE DE RESERVA"
      onClose={onClose}
      wide
    >
      <div className="dialog-status">
        <Pill>{trip.statusLabel}</Pill>
        <span>{sourceLabel(trip.source)}</span>
      </div>
      <h3 className="customer-title">
        {trip.clientName || "Sin nombre registrado"}
      </h3>
      <div className="live-trip-route">
        <span>{trip.pickupAddress ?? "Sin origen registrado"}</span>
        <ArrowRight size={18} />
        <strong>{trip.dropoffAddress ?? "Sin destino registrado"}</strong>
      </div>
      <div className="trip-meta">
        <span>
          {serviceDate(trip.serviceDate)} ·{" "}
          {trip.pickupTime?.slice(0, 5) ?? "Sin hora registrada"} · Los Angeles
        </span>
        <span>{trip.service ?? "Sin tipo de servicio"}</span>
      </div>
      <div className="live-detail-grid">
        <section>
          <h3 className="detail-subtitle">Cliente de esta reserva</h3>
          <dl className="payment-breakdown">
            <dt>Email</dt>
            <dd>{trip.clientEmail ?? "Sin registrar"}</dd>
            <dt>Teléfono</dt>
            <dd>{trip.clientPhone ?? "Sin registrar"}</dd>
            <dt>Perfil de cliente</dt>
            <dd>{trip.customerId ? "Vinculado" : "Sin perfil vinculado"}</dd>
            <dt>Estado operativo original</dt>
            <dd>{trip.currentStatus}</dd>
            <dt>Asignación</dt>
            <dd>{trip.assignmentStatus || "Sin registrar"}</dd>
          </dl>
        </section>
        <section>
          <h3 className="detail-subtitle">Importes & pago</h3>
          <dl className="payment-breakdown">
            <dt>Tarifa base</dt>
            <dd>{money(trip.baseFareMinor)}</dd>
            <dt>Propina registrada</dt>
            <dd>{money(trip.tipMinor)}</dd>
            <dt>Total registrado · {trip.currency}</dt>
            <dd>
              <strong>{money(trip.totalMinor)}</strong>
            </dd>
            <dt>Estado de pago</dt>
            <dd>{trip.paymentStatus || "Sin registrar"}</dd>
            <dt>Método</dt>
            <dd>{trip.paymentMethod || "Sin registrar"}</dd>
            <dt>Destinatario de pago</dt>
            <dd>{trip.paymentRecipient ?? "Sin registrar"}</dd>
            <dt>Referencia Moovs</dt>
            <dd>{trip.moovsReservationId ?? "Sin referencia vinculada"}</dd>
          </dl>
        </section>
      </div>
      <p className="live-data-note">
        Los datos de contacto corresponden a esta reserva. El pago registrado no
        implica conciliación bancaria.
      </p>
    </Dialog>
  );
}
