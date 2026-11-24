import { useEffect, useRef, useState } from "react";
import { http, router, useForm, usePage } from "@inertiajs/react";
import { ArrowRight, Calculator, Inbox, Send, Users, X } from "lucide-react";
import { Button, Dialog, Empty, Field, PageHeader, Pill } from "../primitives";
import { losAngelesUtc } from "../pricing/requests";
import type { InboxAudienceSpec, InboxDelivery, InboxMessagesPage } from "./types";

type CustomerOption = {
  id: string;
  name: string;
  email: string | null;
  phone: string | null;
  preferredLanguage: string;
  hasAccount: boolean;
};
type Estimate = { customers: number; withoutAccount: number; limit: number };

const audienceOptions: { value: InboxAudienceSpec["type"]; label: string; hint: string }[] = [
  { value: "all", label: "Todos los clientes", hint: "Con o sin cuenta, aunque no tengan la app abierta." },
  { value: "upcoming_trip", label: "Con viaje próximo", hint: "Un viaje programado o en curso." },
  { value: "inactive", label: "Inactivos", hint: "Sin viajes recientes, o sin haber viajado." },
  { value: "specific", label: "Clientes específicos", hint: "Elige los destinatarios del mensaje." },
];

function intentId(): string {
  // getRandomValues also works on local HTTP origins without randomUUID support.
  const bytes = crypto.getRandomValues(new Uint8Array(16));
  bytes[6] = (bytes[6] & 15) | 64;
  bytes[8] = (bytes[8] & 63) | 128;
  const hex = Array.from(bytes, (byte) => byte.toString(16).padStart(2, "0")).join("");
  return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
}

function emptyForm() {
  return {
    idempotency_key: intentId(),
    title: "",
    body: "",
    image_url: "",
    cta_label: "",
    destination_screen: "",
    destination_resource_id: "",
    expires_at: "",
    confirmed: false,
    audience: { type: "all", days: 90, customer_ids: null, language: null } as InboxAudienceSpec,
  };
}

async function requestJson<T>(method: "get" | "post", url: string, data?: unknown, signal?: AbortSignal): Promise<T> {
  const response = await http
    .getClient()
    .request({ method, url, data, signal, headers: { Accept: "application/json" } });
  return JSON.parse(response.data) as T;
}

function requestError(error: unknown): string {
  const response = (error as { response?: { status?: number; data?: string } }).response;
  if (response?.status === 422 && response.data) {
    try {
      const errors = (JSON.parse(response.data) as { errors?: Record<string, string[]> }).errors;
      return Object.values(errors ?? {})[0]?.[0] ?? "Revisa los datos seleccionados.";
    } catch {
      /* Use the controlled message below. */
    }
  }
  return response?.status === 419
    ? "La sesión ha caducado. Recarga la página para continuar."
    : "No se pudo completar la consulta. Inténtalo de nuevo.";
}

function dateTime(value: string | null): string {
  return value
    ? new Date(value).toLocaleString("es-US", {
        timeZone: "America/Los_Angeles",
        dateStyle: "medium",
        timeStyle: "short",
      })
    : "—";
}

export default function InboxMessages({ data }: { data: InboxMessagesPage }) {
  const { flash } = usePage<{ flash?: { success?: string | null; warning?: string | null } }>().props;
  const [initial] = useState(emptyForm);
  const form = useForm(initial);
  const [selected, setSelected] = useState<CustomerOption[]>([]);
  const [estimate, setEstimate] = useState<Estimate | null>(null);
  const [estimating, setEstimating] = useState(false);
  const [estimateError, setEstimateError] = useState("");
  const [confirming, setConfirming] = useState(false);
  const previewRequest = useRef<AbortController | null>(null);
  const audience = form.data.audience;
  const spec: InboxAudienceSpec = {
    ...audience,
    days: audience.type === "inactive" ? audience.days : null,
    customer_ids: audience.type === "specific" ? selected.map((customer) => customer.id) : null,
  };
  const destination = data.destinations.find((item) => item.value === form.data.destination_screen);
  const canPublish =
    data.ready && estimate !== null && !estimating && estimate.customers > 0 && estimate.customers <= estimate.limit;

  useEffect(() => () => previewRequest.current?.abort(), []);

  const invalidateEstimate = () => {
    previewRequest.current?.abort();
    setEstimating(false);
    setEstimate(null);
    setEstimateError("");
    form.clearErrors();
  };
  const setAudience = (changes: Partial<InboxAudienceSpec>) => {
    invalidateEstimate();
    form.setData("audience", { ...audience, ...changes });
  };
  const calculate = async () => {
    previewRequest.current?.abort();
    const controller = new AbortController();
    previewRequest.current = controller;
    setEstimating(true);
    setEstimateError("");
    setEstimate(null);
    try {
      const result = await requestJson<Estimate>(
        "post",
        "/admin/campaigns/inbox/audience",
        { audience: spec },
        controller.signal
      );
      if (!controller.signal.aborted) setEstimate(result);
    } catch (error) {
      if (!controller.signal.aborted) setEstimateError(requestError(error));
    } finally {
      if (!controller.signal.aborted) setEstimating(false);
    }
  };
  const expiry = () => (form.data.expires_at ? losAngelesUtc(form.data.expires_at) : null);
  const publish = () => {
    let expiresAt: string | null;
    try {
      expiresAt = expiry();
    } catch (error) {
      form.setError("expires_at", error instanceof Error ? error.message : "Revisa la caducidad.");
      setConfirming(false);
      return;
    }
    form.transform((values) => ({
      ...values,
      audience: spec,
      confirmed: true,
      expires_at: expiresAt,
      image_url: values.image_url.trim() || null,
      cta_label: values.cta_label.trim() || null,
      destination_screen: values.destination_screen || null,
      destination_resource_id: destination?.requiresResource ? values.destination_resource_id.trim() : null,
    }));
    form.post("/admin/campaigns/inbox", {
      preserveScroll: true,
      onSuccess: () => {
        setConfirming(false);
        form.setData(emptyForm());
        form.clearErrors();
        setSelected([]);
        invalidateEstimate();
      },
      onError: () => setConfirming(false),
    });
  };

  return (
    <>
      <PageHeader
        eyebrow="CAMPAÑAS / APP INBOX"
        title="Una conversación que permanece."
        description="Publica contenido en la bandeja personal de tus clientes."
        actions={
          <Pill tone={data.ready ? "green" : "neutral"}>
            {data.ready ? "Inbox conectado" : "Configuración pendiente"}
          </Pill>
        }
      />
      {flash?.success && (
        <p className="draft-notice" role="status">
          {flash.success}
        </p>
      )}
      {flash?.warning && (
        <p className="draft-notice draft-notice-warning" role="alert">
          {flash.warning}
        </p>
      )}
      {!data.ready && (
        <p className="draft-notice draft-notice-warning" role="status">
          El esquema de App Inbox todavía no está disponible en Core.
        </p>
      )}
      <div className="campaign-layout">
        <section className="panel campaign-editor">
          <div className="panel-heading">
            <div>
              <p className="eyebrow">COMPOSITOR</p>
              <h2>Contenido & audiencia</h2>
            </div>
            <Pill tone="gold">App inbox</Pill>
          </div>
          <form
            onSubmit={(event) => {
              event.preventDefault();
              try {
                expiry();
              } catch (error) {
                form.setError("expires_at", error instanceof Error ? error.message : "Revisa la caducidad.");
                return;
              }
              if (canPublish) setConfirming(true);
            }}
            aria-busy={form.processing}
          >
            <fieldset
              disabled={!data.ready || form.processing}
              style={{ border: 0, padding: 0, margin: 0, minWidth: 0 }}
            >
              <legend className="sr-only">Mensaje y destinatarios</legend>
              <div className="form-grid">
                <div className="span-full">
                  <Field label="Título">
                    <input
                      required
                      maxLength={data.limits.title}
                      value={form.data.title}
                      onChange={(event) => form.setData("title", event.target.value)}
                      aria-invalid={Boolean(form.errors.title)}
                    />
                  </Field>
                </div>
                <div className="span-full">
                  <Field label="Mensaje">
                    <textarea
                      required
                      maxLength={data.limits.body}
                      rows={5}
                      value={form.data.body}
                      onChange={(event) => form.setData("body", event.target.value)}
                      aria-invalid={Boolean(form.errors.body)}
                    />
                  </Field>
                  <div className="character-count">
                    {form.data.body.length} / {data.limits.body} caracteres
                  </div>
                </div>
                <div className="span-full">
                  <Field label="Imagen · opcional" hint="URL HTTPS de una imagen ya publicada.">
                    <input
                      type="url"
                      pattern="https://.*"
                      value={form.data.image_url}
                      onChange={(event) => form.setData("image_url", event.target.value)}
                      aria-invalid={Boolean(form.errors.image_url)}
                    />
                  </Field>
                </div>
                <Field label="Texto del botón · opcional">
                  <input
                    maxLength={data.limits.ctaLabel}
                    required={Boolean(form.data.destination_screen)}
                    value={form.data.cta_label}
                    onChange={(event) => form.setData("cta_label", event.target.value)}
                    aria-invalid={Boolean(form.errors.cta_label)}
                  />
                </Field>
                <Field label="Destino dentro de la app">
                  <select
                    value={form.data.destination_screen}
                    required={Boolean(form.data.cta_label.trim())}
                    onChange={(event) => form.setData("destination_screen", event.target.value)}
                    aria-invalid={Boolean(form.errors.destination_screen)}
                  >
                    <option value="">Sin botón</option>
                    {data.destinations.map((item) => (
                      <option key={item.value} value={item.value}>
                        {item.label}
                      </option>
                    ))}
                  </select>
                </Field>
                {destination?.requiresResource && (
                  <Field label="Identificador del recurso">
                    <input
                      required
                      maxLength={128}
                      value={form.data.destination_resource_id}
                      onChange={(event) => form.setData("destination_resource_id", event.target.value)}
                      aria-invalid={Boolean(form.errors.destination_resource_id)}
                    />
                  </Field>
                )}
                <Field label="Caducidad · opcional" hint="Fecha y hora de Los Ángeles. Vacía: sin caducidad.">
                  <input
                    type="datetime-local"
                    value={form.data.expires_at}
                    onChange={(event) => form.setData("expires_at", event.target.value)}
                    aria-invalid={Boolean(form.errors.expires_at)}
                  />
                </Field>
              </div>
              <p className="push-section-label">AUDIENCIA</p>
              <div className="push-audience-grid" role="radiogroup" aria-label="Audiencia del mensaje">
                {audienceOptions.map((option) => (
                  <label
                    key={option.value}
                    className={`push-audience-option ${audience.type === option.value ? "selected" : ""}`}
                  >
                    <input
                      type="radio"
                      name="inbox-audience"
                      checked={audience.type === option.value}
                      onChange={() => setAudience({ type: option.value })}
                    />
                    <span>
                      <strong>{option.label}</strong>
                      <small>{option.hint}</small>
                    </span>
                  </label>
                ))}
              </div>
              {audience.type === "inactive" && (
                <div className="push-audience-detail">
                  <Field label="Días sin viaje">
                    <input
                      type="number"
                      required
                      min={1}
                      max={730}
                      value={audience.days ?? ""}
                      onChange={(event) =>
                        setAudience({ days: event.target.value === "" ? null : Number(event.target.value) })
                      }
                    />
                  </Field>
                </div>
              )}
              {audience.type === "specific" && (
                <CustomerPicker
                  selected={selected}
                  max={data.limits.customers}
                  onChange={(customers) => {
                    invalidateEstimate();
                    setSelected(customers);
                  }}
                />
              )}
              <div className="push-filter-row">
                <Field label="Idioma del cliente">
                  <select
                    value={audience.language ?? ""}
                    onChange={(event) =>
                      setAudience({ language: (event.target.value || null) as InboxAudienceSpec["language"] })
                    }
                  >
                    <option value="">Todos</option>
                    {data.languages.map((language) => (
                      <option key={language.value} value={language.value}>
                        {language.label}
                      </option>
                    ))}
                  </select>
                </Field>
              </div>
              <p className="live-data-note">
                Los clientes sin cuenta podrán leer sus mensajes después de vincularse con una cuenta.
              </p>
              <div className="audience-summary" aria-live="polite" aria-busy={estimating}>
                <span>
                  <Users size={13} /> Destinatarios
                </span>
                <strong>
                  {estimating
                    ? "Calculando…"
                    : estimate
                    ? `${estimate.customers.toLocaleString("es-US")} clientes`
                    : "Calcula la audiencia antes de publicar"}
                </strong>
              </div>
              {estimate && estimate.withoutAccount > 0 && (
                <p className="live-data-note">
                  {estimate.withoutAccount.toLocaleString("es-US")} destinatarios todavía no tienen cuenta vinculada.
                </p>
              )}
              {estimate && estimate.customers > estimate.limit && (
                <p className="form-error" role="alert">
                  El máximo es {estimate.limit.toLocaleString("es-US")} clientes por publicación. Reduce la audiencia.
                </p>
              )}
              {estimate?.customers === 0 && (
                <p className="live-data-note">No hay clientes que cumplan estos filtros.</p>
              )}
              {estimateError && (
                <p className="form-error" role="alert">
                  {estimateError}
                </p>
              )}
              {Object.entries(form.errors).map(([key, error]) => (
                <p className="form-error" role="alert" key={key}>
                  {error}
                </p>
              ))}
              <div className="form-actions">
                <Button type="button" variant="secondary" onClick={() => void calculate()} disabled={estimating}>
                  <Calculator size={14} /> Calcular audiencia
                </Button>
                <Button type="submit" disabled={!canPublish}>
                  <Send size={14} /> Publicar mensaje
                </Button>
              </div>
            </fieldset>
          </form>
        </section>
        <aside className="campaign-preview" aria-label="Vista previa del mensaje">
          <p className="eyebrow">VISTA PREVIA EN LA APP</p>
          <div className="phone-frame">
            <div className="phone-header">
              <span>9:41</span>
              <Inbox size={12} />
            </div>
            <div className="phone-brand">ESCOBARE LUX</div>
            <div className="phone-greeting">
              Tu bandeja.
              <br />
              <strong>Tu experiencia.</strong>
            </div>
            <div className="inbox-preview">
              <p className="eyebrow">APP INBOX · NUEVO</p>
              <h3>{form.data.title || "Un mensaje especial"}</h3>
              {form.data.image_url && <p>Imagen adjunta</p>}
              <p style={{ whiteSpace: "pre-wrap" }}>{form.data.body || "El contenido de tu mensaje aparecerá aquí."}</p>
              {form.data.cta_label && <span className="phone-cta">{form.data.cta_label}</span>}
            </div>
          </div>
          <p className="live-data-note">El mensaje estará disponible al abrir la bandeja en la app.</p>
        </aside>
      </div>
      <section className="panel campaign-history">
        <div className="panel-heading">
          <div>
            <p className="eyebrow">ENTREGAS</p>
            <h2>Mensajes publicados</h2>
          </div>
          <Pill>{data.ready ? `${data.pagination.total.toLocaleString("es-US")} mensajes` : "Lectura pendiente"}</Pill>
        </div>
        {!data.ready ? (
          <Empty
            title="El inbox todavía no está disponible"
            description="Las entregas podrán consultarse cuando el esquema de Core esté disponible."
          />
        ) : data.items.length === 0 ? (
          <Empty
            title="Aún no hay mensajes"
            description="Las entregas aparecerán aquí con el estado de lectura de cada cliente."
          />
        ) : (
          <div className="table-scroll">
            <table>
              <caption className="sr-only">Mensajes por cliente · fechas de Los Ángeles</caption>
              <thead>
                <tr>
                  <th>Mensaje</th>
                  <th>Cliente</th>
                  <th>Publicado</th>
                  <th>Lectura</th>
                  <th>Caducidad</th>
                </tr>
              </thead>
              <tbody>
                {data.items.map((item) => (
                  <DeliveryRow key={item.id} item={item} />
                ))}
              </tbody>
            </table>
          </div>
        )}
        {data.ready && (
          <nav className="pagination" aria-label="Paginación de mensajes">
            <span>{data.pagination.total.toLocaleString("es-US")} entregas · Los Ángeles</span>
            <div>
              <Button
                type="button"
                variant="ghost"
                disabled={data.pagination.page <= 1 || form.processing}
                onClick={() =>
                  router.get(
                    "/admin/campaigns-inbox",
                    { page: data.pagination.page - 1, per_page: data.pagination.perPage },
                    { preserveState: true, preserveScroll: true }
                  )
                }
              >
                Anterior
              </Button>
              <span aria-live="polite">
                {data.pagination.page} / {Math.max(1, data.pagination.lastPage)}
              </span>
              <Button
                type="button"
                variant="ghost"
                disabled={data.pagination.page >= data.pagination.lastPage || form.processing}
                onClick={() =>
                  router.get(
                    "/admin/campaigns-inbox",
                    { page: data.pagination.page + 1, per_page: data.pagination.perPage },
                    { preserveState: true, preserveScroll: true }
                  )
                }
              >
                Siguiente <ArrowRight size={14} />
              </Button>
            </div>
          </nav>
        )}
      </section>
      {confirming && (
        <Dialog
          title="¿Publicar este mensaje?"
          eyebrow="CONFIRMAR PUBLICACIÓN"
          onClose={() => {
            if (!form.processing) setConfirming(false);
          }}
        >
          <dl className="payment-breakdown">
            <dt>Título</dt>
            <dd>{form.data.title}</dd>
            <dt>Destinatarios</dt>
            <dd>{estimate?.customers.toLocaleString("es-US")} clientes</dd>
            <dt>Destino</dt>
            <dd>{destination?.label ?? "Sin botón"}</dd>
            <dt>Caducidad · Los Ángeles</dt>
            <dd>{form.data.expires_at ? dateTime(expiry()) : "Sin caducidad"}</dd>
          </dl>
          <p className="live-data-note">Se publicará ahora en la bandeja de cada cliente seleccionado.</p>
          <div className="form-actions">
            <Button type="button" variant="ghost" disabled={form.processing} onClick={() => setConfirming(false)}>
              Volver a editar
            </Button>
            <Button type="button" disabled={form.processing} onClick={publish}>
              <Send size={14} /> {form.processing ? "Publicando…" : "Confirmar publicación"}
            </Button>
          </div>
        </Dialog>
      )}
    </>
  );
}

function DeliveryRow({ item }: { item: InboxDelivery }) {
  return (
    <tr>
      <td>
        <span
          className="table-stack"
          style={{ whiteSpace: "normal", minWidth: 170, maxWidth: 300, overflowWrap: "anywhere" }}
        >
          <strong>{item.title}</strong>
          <small title={item.body}>{item.body.length > 180 ? `${item.body.slice(0, 180)}…` : item.body}</small>
        </span>
      </td>
      <td>
        <span className="table-stack">
          <strong>{item.customer.name}</strong>
          <small>{item.customer.hasAccount ? "Cuenta vinculada" : "Sin cuenta vinculada"}</small>
        </span>
      </td>
      <td>{dateTime(item.createdAt)}</td>
      <td>
        <span className="table-stack">
          <Pill tone={item.status === "expired" ? "neutral" : item.status === "read" ? "green" : "gold"}>
            {item.status === "expired" ? "Caducado" : item.status === "read" ? "Leído" : "Sin leer"}
          </Pill>
          <small>{item.readAt ? dateTime(item.readAt) : "Sin lectura registrada"}</small>
        </span>
      </td>
      <td>{item.expiresAt ? dateTime(item.expiresAt) : "Sin caducidad"}</td>
    </tr>
  );
}

function CustomerPicker({
  selected,
  max,
  onChange,
}: {
  selected: CustomerOption[];
  max: number;
  onChange: (customers: CustomerOption[]) => void;
}) {
  const [query, setQuery] = useState("");
  const [results, setResults] = useState<CustomerOption[]>([]);
  const [busy, setBusy] = useState(true);
  const [error, setError] = useState("");
  useEffect(() => {
    const controller = new AbortController();
    setBusy(true);
    const timer = window.setTimeout(() => {
      requestJson<{ data: CustomerOption[] }>(
        "get",
        `/admin/campaigns/inbox/customers?q=${encodeURIComponent(query.trim())}`,
        undefined,
        controller.signal
      )
        .then((response) => {
          if (!controller.signal.aborted) {
            setResults(response.data);
            setError("");
          }
        })
        .catch((failure: unknown) => {
          if (!controller.signal.aborted) {
            setResults([]);
            setError(requestError(failure));
          }
        })
        .finally(() => {
          if (!controller.signal.aborted) setBusy(false);
        });
    }, 300);
    return () => {
      window.clearTimeout(timer);
      controller.abort();
    };
  }, [query]);
  const chosen = new Set(selected.map((customer) => customer.id));
  const available = results.filter((customer) => !chosen.has(customer.id));
  return (
    <div className="push-audience-detail">
      <Field label="Buscar clientes" hint={`Nombre, email o teléfono · máximo ${max} clientes`}>
        <input type="search" value={query} maxLength={120} onChange={(event) => setQuery(event.target.value)} />
      </Field>
      <p className="live-data-note" aria-live="polite">
        {busy
          ? "Buscando clientes…"
          : available.length === 0
          ? "No hay más clientes en esta búsqueda."
          : `${available.length} resultados`}
      </p>
      {error && (
        <p className="form-error" role="alert">
          {error}
        </p>
      )}
      <ul className="push-customer-results" aria-busy={busy}>
        {available.map((customer) => (
          <li key={customer.id}>
            <button
              type="button"
              disabled={busy || selected.length >= max}
              onClick={() => onChange([...selected, customer])}
            >
              <span>
                {customer.name}
                <small> · {customer.email ?? customer.phone ?? "Sin contacto"}</small>
              </span>
              <small>{customer.hasAccount ? "Con cuenta" : "Sin cuenta"}</small>
            </button>
          </li>
        ))}
      </ul>
      {selected.length > 0 && (
        <div className="push-chips">
          {selected.map((customer) => (
            <span className="push-chip" key={customer.id}>
              {customer.name}
              <button
                type="button"
                aria-label={`Quitar a ${customer.name}`}
                onClick={() => onChange(selected.filter((item) => item.id !== customer.id))}
              >
                <X size={12} />
              </button>
            </span>
          ))}
        </div>
      )}
    </div>
  );
}
