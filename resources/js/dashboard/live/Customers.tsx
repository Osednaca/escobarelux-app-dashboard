import { useState } from "react";
import { ArrowUpRight, Mail, Phone } from "lucide-react";
import { Button, Dialog, Empty, PageHeader, Pill } from "../primitives";
import { ReadControls, ServerPagination } from "./ReadControls";
import { initials, money, serviceDate, sourceLabel } from "./format";
import type { CustomerPage, CustomerRecord } from "./types";

export default function LiveCustomers({
  data,
  embedded = false,
  endpoint,
  extraQuery,
}: {
  data: CustomerPage;
  embedded?: boolean;
  endpoint?: string;
  extraQuery?: Record<string, string>;
}) {
  const [selected, setSelected] = useState<CustomerRecord | null>(null);
  return (
    <>
      {!embedded && (
        <PageHeader
          eyebrow="CLIENTES"
          title="Personas, no pasajeros."
          description="Identidades de cliente y su actividad registrada."
          actions={
            <Pill>
              {data.pagination.total.toLocaleString("es-US")} clientes
            </Pill>
          }
        />
      )}
      <section className="panel">
        <ReadControls
          section="customers"
          filters={data.filters}
          pagination={data.pagination}
          endpoint={endpoint}
          extraQuery={extraQuery}
        />
        <div className="table-scroll">
          <table>
            <caption className="sr-only">Clientes registrados</caption>
            <thead>
              <tr>
                <th>Cliente</th>
                <th>Cuenta de acceso</th>
                <th>Viajes vinculados</th>
                <th>Importe registrado</th>
                <th>Último viaje</th>
                <th>
                  <span className="sr-only">Detalle</span>
                </th>
              </tr>
            </thead>
            <tbody>
              {data.items.map((customer) => (
                <tr key={customer.id}>
                  <td>
                    <button
                      className="customer-cell"
                      onClick={() => setSelected(customer)}
                    >
                      <span className="avatar">{initials(customer.name)}</span>
                      <span className="table-stack">
                        <strong>{customer.name}</strong>
                        <small>
                          {customer.email ??
                            customer.phone ??
                            "Sin contacto registrado"}
                        </small>
                      </span>
                    </button>
                  </td>
                  <td>
                    <Pill tone={customer.hasAccount ? "gold" : "neutral"}>
                      {customer.hasAccount ? "Vinculada" : "Sin cuenta"}
                    </Pill>
                  </td>
                  <td className="numeric">{customer.tripCount}</td>
                  <td className="numeric">
                    {money(customer.recordedTotalMinor)}
                  </td>
                  <td>
                    {customer.lastServiceDate
                      ? serviceDate(customer.lastServiceDate)
                      : "Sin viajes vinculados"}
                  </td>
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
        {data.items.length === 0 && (
          <Empty
            title={
              data.filters.q
                ? "No hay clientes que coincidan"
                : "Aún no hay clientes registrados"
            }
            description={
              data.filters.q
                ? "Prueba con otro nombre, email o teléfono."
                : "Las reservas históricas siguen disponibles en Trips / Reservas. Aquí aparecerán los perfiles de cliente que se registren."
            }
          />
        )}
        <ServerPagination
          section="customers"
          filters={data.filters}
          pagination={data.pagination}
          endpoint={endpoint}
          extraQuery={extraQuery}
        />
      </section>
      <p className="live-data-note">
        Los totales incluyen únicamente viajes vinculados a cada perfil. El
        importe registrado no es una conciliación de pagos.
      </p>
      {selected && (
        <Dialog
          title={selected.name}
          eyebrow="PERFIL DE CLIENTE"
          onClose={() => setSelected(null)}
        >
          <div className="profile-banner">
            <span className="avatar avatar-large">
              {initials(selected.name)}
            </span>
            <div>
              <Pill>
                {selected.hasAccount
                  ? "Cuenta de acceso vinculada"
                  : "Cliente sin cuenta de acceso"}
              </Pill>
              <p>{sourceLabel(selected.source)}</p>
            </div>
          </div>
          <div className="detail-contact">
            <span>
              <Mail size={15} /> {selected.email ?? "Sin email registrado"}
            </span>
            <span>
              <Phone size={15} /> {selected.phone ?? "Sin teléfono registrado"}
            </span>
          </div>
          <div className="detail-stats">
            <div>
              <strong>{selected.tripCount}</strong>
              <span>Viajes vinculados</span>
            </div>
            <div>
              <strong>{money(selected.recordedTotalMinor)}</strong>
              <span>Importe registrado · USD</span>
            </div>
          </div>
          <dl className="payment-breakdown">
            <dt>Idioma preferido</dt>
            <dd>{selected.preferredLanguage || "Sin registrar"}</dd>
            <dt>Último día de servicio</dt>
            <dd>
              {selected.lastServiceDate
                ? serviceDate(selected.lastServiceDate)
                : "Sin viajes vinculados"}
            </dd>
          </dl>
        </Dialog>
      )}
    </>
  );
}
