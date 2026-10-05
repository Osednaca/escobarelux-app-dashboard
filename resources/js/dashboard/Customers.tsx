import { useState } from "react";
import { ArrowUpRight, Mail, MapPin, Gem } from "lucide-react";
import { customers, money, dateLabel, number, trips } from "./sample-data";
import type { Customer } from "./types";
import {
  Button,
  Dialog,
  Empty,
  ExportButton,
  MetricStrip,
  PageHeader,
  Pagination,
  Pill,
  SearchField,
  Select,
  SampleNote,
} from "./primitives";

export default function Customers() {
  const [query, setQuery] = useState("");
  const [tier, setTier] = useState("Todos los niveles");
  const [segment, setSegment] = useState("Todos los clientes");
  const [page, setPage] = useState(1);
  const [selected, setSelected] = useState<Customer | null>(null);
  const filtered = customers.filter(
    (customer) =>
      `${customer.name} ${customer.email} ${customer.city}`
        .toLowerCase()
        .includes(query.toLowerCase()) &&
      (tier === "Todos los niveles" || customer.tier === tier) &&
      (segment === "Todos los clientes" ||
        (segment === "Miembros" ? customer.member : !customer.member)),
  );
  const updateQuery = (value: string) => {
    setQuery(value);
    setPage(1);
  };
  return (
    <>
      <PageHeader
        eyebrow="CLIENTES"
        title="Personas, no pasajeros."
        description="Identidad, preferencias y el valor de cada relación."
        actions={
          <ExportButton
            name="clientes"
            headers={[
              "ID de ejemplo",
              "Cliente",
              "Nivel",
              "Viajes",
              "Gasto USD centavos",
            ]}
            rows={filtered.map((customer) => [
              customer.id,
              customer.name,
              customer.tier,
              customer.trips,
              customer.spent,
            ])}
          />
        }
      />
      <MetricStrip
        items={[
          {
            label: "Clientes de ejemplo",
            value: "8",
            detail: "Identidades sintéticas",
          },
          { label: "Miembros", value: "4", detail: "50% de la muestra" },
          {
            label: "Nivel Black",
            value: "2",
            detail: "Experiencia preferente",
          },
          {
            label: "Gasto medio",
            value: money(
              Math.round(
                customers.reduce(
                  (total, customer) => total + customer.spent,
                  0,
                ) / customers.length,
              ),
            ),
            detail: "Acumulado ilustrativo",
          },
        ]}
      />
      <section className="panel">
        <div className="table-toolbar">
          <SearchField
            value={query}
            onChange={updateQuery}
            placeholder="Buscar nombre, email o ciudad"
          />
          <div className="toolbar-filters">
            <Select
              label="Nivel de fidelidad"
              value={tier}
              onChange={(value) => {
                setTier(value);
                setPage(1);
              }}
              options={["Todos los niveles", "Silver", "Gold", "Black"]}
            />
            <Select
              label="Segmento de clientes"
              value={segment}
              onChange={(value) => {
                setSegment(value);
                setPage(1);
              }}
              options={["Todos los clientes", "Miembros", "Sin membresía"]}
            />
          </div>
        </div>
        <div className="table-scroll">
          <table>
            <caption className="sr-only">
              Clientes sintéticos de la vista previa
            </caption>
            <thead>
              <tr>
                <th>Cliente</th>
                <th>Nivel</th>
                <th>Viajes</th>
                <th>Gasto acumulado</th>
                <th>Último viaje</th>
                <th>
                  <span className="sr-only">Detalle</span>
                </th>
              </tr>
            </thead>
            <tbody>
              {filtered.slice((page - 1) * 5, page * 5).map((customer) => (
                <tr key={customer.id}>
                  <td>
                    <button
                      className="customer-cell"
                      onClick={() => setSelected(customer)}
                    >
                      <span className="avatar">{customer.initials}</span>
                      <span>
                        <strong>{customer.name}</strong>
                        <small>{customer.email}</small>
                      </span>
                    </button>
                  </td>
                  <td>
                    <Pill
                      tone={
                        customer.tier === "Black"
                          ? "dark"
                          : customer.tier === "Gold"
                            ? "gold"
                            : "neutral"
                      }
                    >
                      {customer.tier}
                    </Pill>
                  </td>
                  <td>{customer.trips}</td>
                  <td className="numeric">{money(customer.spent)}</td>
                  <td>{dateLabel(customer.lastTrip)}</td>
                  <td>
                    <Button
                      variant="ghost"
                      aria-label={`Ver ${customer.name}`}
                      onClick={() => setSelected(customer)}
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
        <Pagination
          page={page}
          pages={Math.ceil(filtered.length / 5)}
          onChange={setPage}
          count={filtered.length}
        />
      </section>
      {selected && (
        <Dialog title={selected.name} onClose={() => setSelected(null)}>
          <div className="profile-banner">
            <span className="avatar avatar-large">{selected.initials}</span>
            <div>
              <Pill tone="gold">{selected.tier}</Pill>
              <p>
                {selected.member
                  ? "Membresía de ejemplo activa"
                  : "Sin membresía de ejemplo"}
              </p>
            </div>
          </div>
          <div className="detail-contact">
            <span>
              <Mail size={15} /> {selected.email}
            </span>
            <span>
              <MapPin size={15} /> {selected.city}
            </span>
          </div>
          <div className="detail-stats">
            <div>
              <strong>{selected.trips}</strong>
              <span>Viajes</span>
            </div>
            <div>
              <strong>{money(selected.spent)}</strong>
              <span>Gasto acumulado</span>
            </div>
            <div>
              <strong>{number(selected.points)}</strong>
              <span>Puntos · ledger de ejemplo</span>
            </div>
          </div>
          <h3 className="detail-subtitle">Reservas en esta muestra</h3>
          {trips
            .filter((trip) => trip.customer === selected.name)
            .map((trip) => (
              <div className="detail-list-row" key={trip.id}>
                <div>
                  <strong>{trip.id}</strong>
                  <span>
                    {trip.pickup} → {trip.dropoff}
                  </span>
                </div>
                <Pill>{trip.status}</Pill>
              </div>
            ))}
          {!trips.some((trip) => trip.customer === selected.name) && (
            <p className="muted">Sin reservas en este conjunto de ejemplo.</p>
          )}
          <div className="detail-benefit">
            <Gem size={18} />
            <span>
              Preferencias y beneficios para acompañar cada experiencia.
            </span>
          </div>
          <SampleNote>
            Este perfil es sintético. No contiene datos de clientes reales ni
            otorga acceso a una cuenta.
          </SampleNote>
        </Dialog>
      )}
    </>
  );
}
