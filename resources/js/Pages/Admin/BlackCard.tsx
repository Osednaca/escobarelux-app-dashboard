import { Head, Link, router, useForm } from "@inertiajs/react";
import { useState, type FormEvent } from "react";
import Shell from "../../dashboard/Shell";
import { Button, PageHeader, Pill } from "../../dashboard/primitives";
import type { Administrator } from "../../dashboard/live/identity";
import { serviceDate } from "../../dashboard/live/format";

const endpoint = "/admin/products";
type Plan = { id: number; name: string; trips_total: number };
type Customer = { id: number; name: string; email: string | null };
type Card = {
  assignment_id: number;
  member_number: string;
  member_since: string;
  plan_name: string;
  status: "active" | "exhausted" | "cancelled";
  trips_used: number;
  trips_total: number;
  trips_remaining: number;
  recent_usage: { trip_id: string; recorded_at: string }[];
};
type Catalog = {
  kind: "black_card";
  plans: Plan[];
  customers: Customer[];
  customer: Customer | null;
  customerMissing: boolean;
  q: string;
  card: Card | null;
};
const status = {
  active: "Activa",
  exhausted: "Agotada",
  cancelled: "Cancelada",
};

function Errors({ errors }: { errors: Record<string, string> }) {
  return (
    <>
      {Object.entries(errors).map(([field, message]) => (
        <p key={field} className="form-error" role="alert">
          {message}
        </p>
      ))}
    </>
  );
}

function PlanEditor({
  plan,
  onClose,
}: {
  plan: Plan | null;
  onClose: () => void;
}) {
  const form = useForm({
    name: plan?.name ?? "",
    trips_total: String(plan?.trips_total ?? ""),
  });
  const submit = (event: FormEvent) => {
    event.preventDefault();
    const options = { preserveScroll: true, onSuccess: onClose };
    if (plan) form.put(`${endpoint}/plans/${plan.id}`, options);
    else form.post(`${endpoint}/plans`, options);
  };
  return (
    <form className="pricing-form" onSubmit={submit}>
      <div className="form-grid">
        <label className="form-field">
          Nombre del plan
          <input
            required
            autoFocus
            maxLength={100}
            value={form.data.name}
            onChange={(e) => form.setData("name", e.target.value)}
          />
        </label>
        <label className="form-field">
          Cupo de viajes
          <input
            required
            type="number"
            min="1"
            max="65535"
            value={form.data.trips_total}
            onChange={(e) => form.setData("trips_total", e.target.value)}
          />
        </label>
      </div>
      {plan && <p>Los cambios se aplican a las próximas asignaciones.</p>}
      <Errors errors={form.errors} />
      <div className="form-actions">
        <Button
          type="button"
          variant="secondary"
          onClick={onClose}
          disabled={form.processing}
        >
          Cerrar
        </Button>
        <Button disabled={form.processing}>Guardar plan</Button>
      </div>
    </form>
  );
}

function Plans({ plans }: { plans: Plan[] }) {
  const [editing, edit] = useState<Plan | null | undefined>(undefined);
  return (
    <section className="panel p-6">
      <div className="pricing-toolbar">
        <h2>Planes</h2>
        {editing === undefined && (
          <Button onClick={() => edit(null)}>Crear plan</Button>
        )}
      </div>
      {plans.length > 0 ? (
        <div className="table-scroll">
          <table>
            <thead>
              <tr>
                <th>Plan</th>
                <th>Cupo</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              {plans.map((plan) => (
                <tr key={plan.id}>
                  <td>{plan.name}</td>
                  <td>{plan.trips_total}</td>
                  <td>
                    <Button
                      variant="secondary"
                      aria-label={`Editar ${plan.name}`}
                      onClick={() => edit(plan)}
                    >
                      Editar
                    </Button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      ) : (
        <p>Aún no hay planes configurados.</p>
      )}
      {editing !== undefined && (
        <PlanEditor
          key={editing?.id ?? "new"}
          plan={editing}
          onClose={() => edit(undefined)}
        />
      )}
    </section>
  );
}

function Member({
  customer,
  card,
  plans,
}: {
  customer: Customer;
  card: Card | null;
  plans: Plan[];
}) {
  const grant = useForm({
    customer_id: customer.id,
    plan_id: "",
    previous_member_number: card?.member_number ?? null,
  });
  const usage = useForm({ trip_id: "" });
  const cancellation = useForm({});
  const [confirming, setConfirming] = useState(false);
  const active = card?.status === "active";
  const busy = cancellation.processing || usage.processing;
  return (
    <section className="panel p-6">
      <h2>{customer.name}</h2>
      <p>
        Cliente #{customer.id}
        {customer.email && ` · ${customer.email}`}
      </p>
      {card ? (
        <>
          <div className="pricing-toolbar">
            <h3>{card.plan_name}</h3>
            <Pill tone={active ? "green" : "neutral"}>
              {status[card.status]}
            </Pill>
          </div>
          <dl className="payment-breakdown">
            <dt>Número de membresía</dt>
            <dd>{card.member_number}</dd>
            <dt>Miembro desde</dt>
            <dd>{serviceDate(card.member_since)}</dd>
            <dt>Viajes utilizados</dt>
            <dd>
              {card.trips_used} de {card.trips_total}
            </dd>
            <dt>Viajes disponibles</dt>
            <dd>{card.trips_remaining}</dd>
          </dl>
          <details className="mt-4">
            <summary>
              Últimos usos de esta tarjeta ({card.recent_usage.length})
            </summary>
            {card.recent_usage.length ? (
              <div className="table-scroll">
                <table>
                  <thead>
                    <tr>
                      <th>ID del viaje</th>
                      <th>Fecha de registro · Los Ángeles</th>
                    </tr>
                  </thead>
                  <tbody>
                    {card.recent_usage.map((entry) => (
                      <tr key={entry.trip_id}>
                        <td>#{entry.trip_id}</td>
                        <td>
                          {new Date(entry.recorded_at).toLocaleString("es-US", {
                            timeZone: "America/Los_Angeles",
                            dateStyle: "medium",
                            timeStyle: "short",
                          })}
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            ) : (
              <p>Aún no se han contabilizado viajes.</p>
            )}
          </details>
        </>
      ) : (
        <p>Este cliente aún no tiene una Black Card.</p>
      )}
      {active && card ? (
        <>
          <form
            className="pricing-form"
            onSubmit={(e) => {
              e.preventDefault();
              usage.post(
                `${endpoint}/assignments/${card.assignment_id}/usage`,
                {
                  preserveScroll: true,
                  onSuccess: () => usage.reset(),
                }
              );
            }}
          >
            <label className="form-field">
              ID del viaje completado
              <input
                type="text"
                inputMode="numeric"
                pattern="[1-9][0-9]*"
                required
                value={usage.data.trip_id}
                onChange={(e) => usage.setData("trip_id", e.target.value)}
              />
            </label>
            <Link
              className="button button-ghost"
              href="/admin/trips"
              data={{ q: customer.name }}
            >
              Consultar ID en Reservas
            </Link>
            <Errors errors={usage.errors} />
            <div className="form-actions">
              <Button disabled={busy}>Registrar uso de un viaje</Button>
            </div>
          </form>
          {confirming ? (
            <div>
              <p>
                ¿Cancelar la asignación de {customer.name} y cerrar el uso de
                los viajes restantes?
              </p>
              <div className="form-actions">
                <Button
                  variant="secondary"
                  disabled={busy}
                  onClick={() => setConfirming(false)}
                >
                  Conservar asignación
                </Button>
                <Button
                  disabled={busy}
                  onClick={() =>
                    cancellation.post(
                      `${endpoint}/assignments/${card.assignment_id}/cancel`,
                      { preserveScroll: true }
                    )
                  }
                >
                  Confirmar cancelación
                </Button>
              </div>
            </div>
          ) : (
            <Button
              variant="ghost"
              disabled={busy}
              onClick={() => setConfirming(true)}
            >
              Cancelar asignación
            </Button>
          )}
          <Errors errors={cancellation.errors} />
        </>
      ) : plans.length > 0 ? (
        <form
          className="pricing-form"
          onSubmit={(e) => {
            e.preventDefault();
            grant.post(`${endpoint}/assignments`, { preserveScroll: true });
          }}
        >
          <label className="form-field">
            Asignar plan
            <select
              required
              value={grant.data.plan_id}
              onChange={(e) => grant.setData("plan_id", e.target.value)}
            >
              <option value="">Selecciona un plan</option>
              {plans.map((p) => (
                <option key={p.id} value={p.id}>
                  {p.name} · {p.trips_total} viajes
                </option>
              ))}
            </select>
          </label>
          <Errors errors={grant.errors} />
          <div className="form-actions">
            <Button disabled={grant.processing}>
              Asignar a {customer.name}
            </Button>
          </div>
        </form>
      ) : (
        <p>Crea un plan para asignarle viajes a este cliente.</p>
      )}
    </section>
  );
}

function Customers({ data }: { data: Catalog }) {
  const [query, setQuery] = useState(data.q);
  return (
    <section className="panel p-6">
      <h2>Clientes</h2>
      <form
        className="live-filters"
        onSubmit={(e) => {
          e.preventDefault();
          router.get(endpoint, query.trim() ? { q: query.trim() } : {}, {
            preserveScroll: true,
          });
        }}
      >
        <label className="form-field">
          Buscar por nombre, correo o ID
          <input
            type="search"
            maxLength={100}
            value={query}
            onChange={(e) => setQuery(e.target.value)}
          />
        </label>
        <Button variant="secondary">Buscar</Button>
      </form>
      {data.customers.length > 0 ? (
        <div className="table-scroll">
          <table>
            <thead>
              <tr>
                <th>Cliente</th>
                <th>Correo</th>
              </tr>
            </thead>
            <tbody>
              {data.customers.map((customer) => (
                <tr key={customer.id}>
                  <td>
                    <Link
                      href={endpoint}
                      data={{ q: data.q, customer: customer.id }}
                      preserveScroll
                    >
                      {customer.name} · #{customer.id}
                    </Link>
                  </td>
                  <td>{customer.email ?? "—"}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      ) : (
        <p>Sin clientes que coincidan.</p>
      )}
      {data.customers.length === 25 && (
        <p>
          Mostrando hasta 25 coincidencias. Puedes precisar la búsqueda por
          correo o ID.
        </p>
      )}
    </section>
  );
}

export default function BlackCard({
  auth,
  data,
  flash,
}: {
  auth: { user: Administrator };
  data: Catalog | { kind: "unavailable" };
  flash: { success?: string | null };
}) {
  return (
    <Shell
      section="products"
      mode="live"
      authUser={auth.user}
      basePath="/admin"
    >
      <Head title="Black Card" />
      <div className="live-workspace">
        <PageHeader
          eyebrow="MEMBRESÍAS"
          title="Black Card"
          description="Configura los planes y administra los viajes de cada cliente."
        />
        {flash.success && (
          <p className="live-data-note" role="status">
            {flash.success}
          </p>
        )}
        {data.kind === "unavailable" ? (
          <section className="panel p-6" role="status">
            <h2>Membresías no disponibles</h2>
            <p>Comprueba la conexión y la migración de Black Card en Core.</p>
          </section>
        ) : (
          <>
            <Plans plans={data.plans} />
            {data.customerMissing && (
              <p role="status">
                El cliente seleccionado ya no está disponible.
              </p>
            )}
            {data.customer && (
              <Member
                key={`${data.customer.id}-${data.card?.member_number}-${data.card?.status}`}
                customer={data.customer}
                card={data.card}
                plans={data.plans}
              />
            )}
            <Customers data={data} />
          </>
        )}
      </div>
    </Shell>
  );
}
