import { useState } from "react";
import { ArrowRight, ArrowUpRight, CalendarDays, MapPin } from "lucide-react";
import { trips, money, dateLabel } from "./sample-data";
import type { Trip } from "./types";
import {
  Button,
  Dialog,
  Empty,
  ExportButton,
  MetricStrip,
  PageHeader,
  Pill,
  SampleNote,
  SearchField,
  Select,
} from "./primitives";

export default function Trips() {
  const [query, setQuery] = useState("");
  const [status, setStatus] = useState("Todos los estados");
  const [selected, setSelected] = useState<Trip | null>(null);
  const filtered = trips.filter(
    (trip) =>
      `${trip.id} ${trip.customer} ${trip.pickup} ${trip.dropoff}`
        .toLowerCase()
        .includes(query.toLowerCase()) &&
      (status === "Todos los estados" || trip.status === status),
  );
  return (
    <>
      <PageHeader
        eyebrow="TRIPS / RESERVAS"
        title="El viaje completo."
        description="Contexto del cliente, su reserva y sus pagos en un mismo lugar."
        actions={
          <ExportButton
            name="reservas"
            headers={[
              "Trip de ejemplo",
              "Cliente",
              "Fecha",
              "Estado",
              "Total USD centavos",
            ]}
            rows={filtered.map((trip) => [
              trip.id,
              trip.customer,
              trip.date,
              trip.status,
              trip.amount,
            ])}
          />
        }
      />
      <MetricStrip
        items={[
          {
            label: "Reservas de ejemplo",
            value: "6",
            detail: "Un único Trip canónico",
          },
          { label: "Próximas", value: "2", detail: "Confirmada y pendiente" },
          { label: "En curso", value: "1", detail: "Estado ilustrativo" },
          {
            label: "Completadas",
            value: "3",
            detail: "Sin ejecutar premios reales",
          },
        ]}
      />
      <section className="panel">
        <div className="table-toolbar">
          <SearchField
            value={query}
            onChange={setQuery}
            placeholder="Buscar reserva, cliente o ruta"
          />
          <Select
            label="Estado de reserva"
            value={status}
            onChange={setStatus}
            options={[
              "Todos los estados",
              "Confirmado",
              "En curso",
              "Completado",
              "Pendiente",
            ]}
          />
        </div>
        <div className="table-scroll">
          <table>
            <caption className="sr-only">Reservas sintéticas</caption>
            <thead>
              <tr>
                <th>Reserva / cliente</th>
                <th>Ruta</th>
                <th>Fecha · Los Angeles</th>
                <th>Estado</th>
                <th>Total</th>
                <th>
                  <span className="sr-only">Detalle</span>
                </th>
              </tr>
            </thead>
            <tbody>
              {filtered.map((trip) => (
                <tr key={trip.id}>
                  <td>
                    <button
                      className="table-name"
                      onClick={() => setSelected(trip)}
                    >
                      <strong>{trip.id}</strong>
                      <small>{trip.customer}</small>
                    </button>
                  </td>
                  <td>
                    <div className="route-cell">
                      <strong>{trip.pickup}</strong>
                      <span>
                        <ArrowRight size={12} /> {trip.dropoff}
                      </span>
                    </div>
                  </td>
                  <td>
                    <div className="table-stack">
                      <strong>{dateLabel(trip.date)}</strong>
                      <small>{trip.time} · PT</small>
                    </div>
                  </td>
                  <td>
                    <Pill
                      tone={
                        trip.status === "Pendiente"
                          ? "amber"
                          : trip.status === "Completado"
                            ? "neutral"
                            : "green"
                      }
                    >
                      {trip.status}
                    </Pill>
                  </td>
                  <td className="numeric">{money(trip.amount)}</td>
                  <td>
                    <Button
                      variant="ghost"
                      onClick={() => setSelected(trip)}
                      aria-label={`Ver reserva ${trip.id}`}
                    >
                      <ArrowUpRight size={16} />
                    </Button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        {!filtered.length && <Empty />}
      </section>
      <div className="editorial-note">
        <span className="eyebrow">ATENCIÓN A CADA DETALLE</span>
        <p>
          Consulta el contexto de cada reserva para ofrecer una atención
          personal en todo momento.
        </p>
      </div>
      {selected && (
        <Dialog
          title={`Reserva ${selected.id}`}
          onClose={() => setSelected(null)}
        >
          <div className="dialog-status">
            <Pill tone="gold">{selected.status} · ejemplo</Pill>
            <span>{selected.source}</span>
          </div>
          <h3 className="customer-title">{selected.customer}</h3>
          <div className="trip-route-detail">
            <span>
              <MapPin size={17} />
              <strong>{selected.pickup}</strong>
            </span>
            <div className="route-rule" />
            <span>
              <MapPin size={17} />
              <strong>{selected.dropoff}</strong>
            </span>
          </div>
          <div className="detail-list-row">
            <span>
              <CalendarDays size={15} /> {dateLabel(selected.date)} ·{" "}
              {selected.time} PT
            </span>
            <span>{selected.service}</span>
          </div>
          <h3 className="detail-subtitle">Reserva & pago</h3>
          <dl className="definition-list">
            <div>
              <dt>Subtotal ilustrativo</dt>
              <dd>{money(selected.amount)}</dd>
            </div>
            <div>
              <dt>Descuentos / tasas del ejemplo</dt>
              <dd>$0</dd>
            </div>
            <div className="definition-total">
              <dt>Total · USD</dt>
              <dd>{money(selected.amount)}</dd>
            </div>
            <div>
              <dt>Pago</dt>
              <dd>{selected.payment}</dd>
            </div>
            <div>
              <dt>Referencia Moovs</dt>
              <dd>No vinculada · ejemplo</dd>
            </div>
            <div>
              <dt>Fidelidad</dt>
              <dd>
                {selected.status === "Completado"
                  ? "Elegibilidad a validar en Core"
                  : "Puntos al completar el Trip"}
              </dd>
            </div>
          </dl>
          <SampleNote>
            Los estados y pagos son muestras. Moovs está deshabilitado; esta
            vista no confirma, cobra ni cancela reservas reales.
          </SampleNote>
        </Dialog>
      )}
    </>
  );
}
