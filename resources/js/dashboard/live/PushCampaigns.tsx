import { useEffect, useMemo, useState } from "react";
import { http, useForm, usePage } from "@inertiajs/react";
import { Bell, CalendarDays, Calculator, Send, Smartphone, Users, X } from "lucide-react";
import { Button, Dialog, Empty, Field, PageHeader, Pill } from "../primitives";
import type { PushAudienceSpec, PushCampaignRecord, PushCampaignsPage } from "./types";

type CustomerOption = { id: string; name: string; email: string | null; phone: string | null; devices: number };
type Estimate = { devices: number; customers: number; limit: number };

const audienceOptions: { value: PushAudienceSpec["type"]; label: string; hint: string }[] = [
  { value: "all", label: "Todos", hint: "Clientes con la app y una sesión activa." },
  { value: "upcoming_trip", label: "Con viaje próximo", hint: "Tienen un viaje programado o en curso." },
  { value: "inactive", label: "Inactivos", hint: "Sin viajes en los últimos días indicados, o nunca." },
  { value: "specific", label: "Clientes específicos", hint: "Elige clientes concretos de la lista." },
];

const statusLabels = {
  sending: ["Enviando", "amber"],
  sent: ["Enviada", "green"],
  partial: ["Parcial", "amber"],
  failed: ["Fallida", "neutral"],
} as const;

async function requestJson<T>(method: "get" | "post", url: string, data?: unknown, signal?: AbortSignal): Promise<T> {
  // Inertia's client already sends the dashboard XSRF cookie as X-XSRF-TOKEN.
  const response = await http.getClient().request({ method, url, data, signal, headers: { Accept: "application/json" } });
  return JSON.parse(response.data) as T;
}

function firstError(error: unknown): string {
  const response = (error as { response?: { status?: number; data?: string } }).response;
  if (response?.status === 422 && response.data) {
    try {
      const errors = (JSON.parse(response.data) as { errors?: Record<string, string[]> }).errors ?? {};
      return Object.values(errors)[0]?.[0] ?? "Revisa la audiencia seleccionada.";
    } catch {
      // Fall through to the generic message.
    }
  }
  return "No se pudo calcular la audiencia. Inténtalo de nuevo.";
}

function audienceLabel(audience: PushAudienceSpec, data: PushCampaignsPage): string {
  const base =
    audience.type === "upcoming_trip"
      ? "Con viaje próximo"
      : audience.type === "inactive"
        ? `Inactivos · ${audience.days ?? "?"} días`
        : audience.type === "specific"
          ? `${audience.customer_ids?.length ?? 0} clientes específicos`
          : "Todos";
  const language = data.languages.find((item) => item.value === audience.language)?.label;
  const platform = data.platforms.find((item) => item.value === audience.platform)?.label;
  return [base, language, platform].filter(Boolean).join(" · ");
}

function dateTime(value: string | null): string {
  return value
    ? new Date(value).toLocaleString("es-US", { timeZone: "America/Los_Angeles", dateStyle: "medium", timeStyle: "short" })
    : "—";
}

export default function PushCampaigns({ data }: { data: PushCampaignsPage }) {
  const { flash } = usePage<{ flash?: { success?: string | null; warning?: string | null } }>().props;
  const form = useForm({
    title: "",
    body: "",
    destination_screen: "home",
    destination_resource_id: "",
    audience: { type: "all", days: 90, customer_ids: [], language: null, platform: null } as PushAudienceSpec,
    confirmed: false,
  });
  const [selected, setSelected] = useState<CustomerOption[]>([]);
  const [estimate, setEstimate] = useState<Estimate | null>(null);
  const [estimating, setEstimating] = useState(false);
  const [estimateError, setEstimateError] = useState("");
  const [confirming, setConfirming] = useState(false);
  const sendable = data.configured && data.ready;
  const destination = data.destinations.find((item) => item.value === form.data.destination_screen);
  const audience = form.data.audience;
  const spec = useMemo<PushAudienceSpec>(
    () => ({
      ...audience,
      days: audience.type === "inactive" ? audience.days : null,
      customer_ids: audience.type === "specific" ? selected.map((customer) => customer.id) : null,
    }),
    [audience, selected],
  );
  const specKey = JSON.stringify(spec);

  const setAudience = (changes: Partial<PushAudienceSpec>) => {
    form.setData("audience", { ...audience, ...changes });
    form.clearErrors();
  };

  const calculate = (signal?: AbortSignal) => {
    if (!data.ready || (spec.type === "specific" && !spec.customer_ids?.length)) {
      setEstimate(null);
      return;
    }
    setEstimating(true);
    setEstimateError("");
    requestJson<Estimate>("post", "/admin/campaigns/push/audience", { audience: spec }, signal)
      .then(setEstimate)
      .catch((error: unknown) => {
        if (signal?.aborted) return;
        setEstimate(null);
        setEstimateError(firstError(error));
      })
      .finally(() => {
        if (!signal?.aborted) setEstimating(false);
      });
  };

  useEffect(() => {
    const controller = new AbortController();
    const timer = window.setTimeout(() => calculate(controller.signal), 500);
    return () => {
      window.clearTimeout(timer);
      controller.abort();
    };
  }, [specKey, data.ready]);

  const submit = () => {
    form.transform((values) => ({
      ...values,
      audience: spec,
      destination_resource_id: destination?.requiresResource ? values.destination_resource_id : null,
      confirmed: true,
    }));
    form.post("/admin/campaigns/push", {
      preserveScroll: true,
      onSuccess: () => {
        setConfirming(false);
        form.reset("title", "body", "destination_resource_id");
      },
      onError: () => setConfirming(false),
    });
  };

  const errors = Object.values(form.errors as Record<string, string>);
  const tooLarge = estimate !== null && estimate.devices > estimate.limit;

  return (
    <>
      <PageHeader
        eyebrow="CAMPAÑAS / PUSH"
        title="Una invitación, a tiempo."
        description="Envía notificaciones a la app móvil con la audiencia exacta que necesitas."
        actions={<Pill tone={sendable ? "green" : "neutral"}>{sendable ? "FCM conectado" : "Envío no disponible"}</Pill>}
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
      {!data.configured && (
        <p className="draft-notice draft-notice-warning" role="status">
          Firebase Cloud Messaging no está configurado. Define FIREBASE_PROJECT_ID y el archivo de credenciales de la cuenta de
          servicio para poder enviar campañas.
        </p>
      )}
      {!data.ready && (
        <p className="draft-notice draft-notice-warning" role="status">
          Las tablas de dispositivos y campañas push aún no existen en Core. Aplica la migración aditiva antes de enviar.
        </p>
      )}
      {data.configured && !data.pushEnabledForApp && (
        <p className="draft-notice" role="status">
          La app móvil todavía no solicita permisos de notificación (MOBILE_PUSH_ENABLED desactivado). Solo recibirán la campaña
          los dispositivos ya registrados.
        </p>
      )}
      <div className="campaign-layout">
        <section className="panel campaign-editor">
          <div className="panel-heading">
            <div>
              <p className="eyebrow">COMPOSITOR</p>
              <h2>Contenido & audiencia</h2>
            </div>
            <Pill tone="gold">Push</Pill>
          </div>
          <form
            onSubmit={(event) => {
              event.preventDefault();
              setConfirming(true);
            }}
          >
            <div className="form-grid">
              <div className="span-full">
                <Field label="Título">
                  <input
                    value={form.data.title}
                    onChange={(event) => form.setData("title", event.target.value)}
                    required
                    maxLength={data.limits.title}
                    aria-invalid={Boolean(form.errors.title)}
                  />
                </Field>
                <div className="character-count">
                  {form.data.title.length} / {data.limits.title} caracteres
                </div>
              </div>
              <div className="span-full">
                <Field label="Mensaje">
                  <textarea
                    value={form.data.body}
                    onChange={(event) => form.setData("body", event.target.value)}
                    required
                    maxLength={data.limits.body}
                    aria-invalid={Boolean(form.errors.body)}
                  />
                </Field>
                <div className="character-count">
                  {form.data.body.length} / {data.limits.body} caracteres
                </div>
              </div>
              <Field label="Destino dentro de la app">
                <select
                  value={form.data.destination_screen}
                  onChange={(event) => form.setData("destination_screen", event.target.value)}
                >
                  {data.destinations.map((item) => (
                    <option key={item.value} value={item.value}>
                      {item.label}
                    </option>
                  ))}
                </select>
              </Field>
              {destination?.requiresResource && (
                <Field label="Identificador del recurso" hint="Por ejemplo, el ID del viaje o del mensaje.">
                  <input
                    value={form.data.destination_resource_id}
                    onChange={(event) => form.setData("destination_resource_id", event.target.value)}
                    required
                    maxLength={128}
                    aria-invalid={Boolean(form.errors.destination_resource_id)}
                  />
                </Field>
              )}
            </div>

            <p className="push-section-label">AUDIENCIA</p>
            <div className="push-audience-grid" role="radiogroup" aria-label="Audiencia">
              {audienceOptions.map((option) => (
                <label key={option.value} className={`push-audience-option ${audience.type === option.value ? "selected" : ""}`}>
                  <input
                    type="radio"
                    name="audience-type"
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
              <div className="form-grid push-audience-detail">
                <Field label="Días sin viaje">
                  <input
                    type="number"
                    min={1}
                    max={730}
                    required
                    value={audience.days ?? ""}
                    onChange={(event) => setAudience({ days: event.target.value === "" ? null : Number(event.target.value) })}
                  />
                </Field>
              </div>
            )}
            {audience.type === "specific" && (
              <CustomerPicker
                selected={selected}
                max={data.limits.customers}
                onChange={(customers) => {
                  setSelected(customers);
                  form.clearErrors();
                }}
              />
            )}

            <div className="push-filter-row">
              <div>
                <span>Idioma</span>
                <div className="segmented" role="group" aria-label="Idioma">
                  {[{ value: null, label: "Todos" }, ...data.languages].map((item) => (
                    <button
                      type="button"
                      key={item.label}
                      className={audience.language === item.value ? "selected" : ""}
                      aria-pressed={audience.language === item.value}
                      onClick={() => setAudience({ language: item.value })}
                    >
                      {item.label}
                    </button>
                  ))}
                </div>
              </div>
              <div>
                <span>Plataforma</span>
                <div className="segmented" role="group" aria-label="Plataforma">
                  {[{ value: null, label: "Todas" }, ...data.platforms].map((item) => (
                    <button
                      type="button"
                      key={item.label}
                      className={audience.platform === item.value ? "selected" : ""}
                      aria-pressed={audience.platform === item.value}
                      onClick={() => setAudience({ platform: item.value })}
                    >
                      {item.label}
                    </button>
                  ))}
                </div>
              </div>
            </div>

            <div className="audience-summary" aria-live="polite">
              <span>
                <Users size={13} /> Audiencia estimada
              </span>
              <strong>
                {estimating
                  ? "Calculando…"
                  : estimate
                    ? `${estimate.devices.toLocaleString("es-US")} dispositivos · ${estimate.customers.toLocaleString("es-US")} clientes`
                    : spec.type === "specific" && !spec.customer_ids?.length
                      ? "Elige al menos un cliente"
                      : "Sin calcular"}
              </strong>
            </div>
            {tooLarge && (
              <p className="form-error" role="alert">
                La audiencia supera el máximo de {estimate.limit.toLocaleString("es-US")} dispositivos por envío. Añade filtros para
                reducirla.
              </p>
            )}
            {estimateError && (
              <p className="form-error" role="alert">
                {estimateError}
              </p>
            )}
            {errors.map((error) => (
              <p className="form-error" role="alert" key={error}>
                {error}
              </p>
            ))}
            <div className="form-actions">
              <Button type="button" variant="secondary" onClick={() => calculate()} disabled={!data.ready || estimating}>
                <Calculator size={14} /> Calcular audiencia
              </Button>
              <Button type="submit" disabled={!sendable || form.processing || tooLarge || estimate?.devices === 0}>
                <Send size={14} /> Enviar notificación
              </Button>
            </div>
          </form>
        </section>
        <aside className="campaign-preview">
          <p className="eyebrow">VISTA PREVIA EN EL TELÉFONO</p>
          <div className="phone-frame">
            <div className="phone-header">
              <span>9:41</span>
              <span>•••</span>
            </div>
            <div className="phone-brand">ESCOBARE LUX</div>
            <div className="phone-greeting">
              Pantalla
              <br />
              <strong>bloqueada.</strong>
            </div>
            <div className="push-preview">
              <div>
                <Bell size={14} />
                <span>ESCOBARE LUX</span>
                <small>ahora</small>
              </div>
              <h3>{form.data.title || "Título de la notificación"}</h3>
              <p>{form.data.body || "Mensaje de la notificación"}</p>
            </div>
            <div className="phone-footer">
              <Smartphone size={14} />
              <span>Así se verá en iOS y Android</span>
            </div>
          </div>
          <div className="preview-destination">
            <span>Al tocarla abre</span>
            <strong>
              {destination?.label}
              {destination?.requiresResource && form.data.destination_resource_id ? ` · ${form.data.destination_resource_id}` : ""}
            </strong>
          </div>
        </aside>
      </div>

      <section className="panel campaign-history">
        <div className="panel-heading">
          <div>
            <p className="eyebrow">HISTORIAL</p>
            <h2>Campañas recientes</h2>
          </div>
          <CalendarDays size={18} className="muted" />
        </div>
        {data.campaigns.length === 0 ? (
          <Empty title="Aún no hay campañas" description="Las campañas enviadas aparecerán aquí con sus resultados." />
        ) : (
          <div className="table-scroll">
            <table>
              <caption className="sr-only">Campañas push enviadas</caption>
              <thead>
                <tr>
                  <th>Contenido</th>
                  <th>Audiencia</th>
                  <th>Fecha · Los Angeles</th>
                  <th>Estado</th>
                  <th>Resultado</th>
                </tr>
              </thead>
              <tbody>
                {data.campaigns.map((campaign) => (
                  <HistoryRow key={campaign.id} campaign={campaign} data={data} />
                ))}
              </tbody>
            </table>
          </div>
        )}
      </section>

      {confirming && (
        <Dialog title="¿Enviar esta notificación?" eyebrow="CONFIRMAR ENVÍO" onClose={() => setConfirming(false)}>
          <dl className="payment-breakdown">
            <dt>Título</dt>
            <dd>{form.data.title}</dd>
            <dt>Mensaje</dt>
            <dd>{form.data.body}</dd>
            <dt>Destino</dt>
            <dd>{destination?.label}</dd>
            <dt>Audiencia</dt>
            <dd>{audienceLabel(spec, data)}</dd>
            <dt>Dispositivos</dt>
            <dd>{estimate ? estimate.devices.toLocaleString("es-US") : "Se calculará al enviar"}</dd>
          </dl>
          <p className="live-data-note">El envío es inmediato y no se puede deshacer.</p>
          <div className="form-actions">
            <Button type="button" variant="ghost" onClick={() => setConfirming(false)}>
              Cancelar
            </Button>
            <Button type="button" onClick={submit} disabled={form.processing}>
              <Send size={14} /> {form.processing ? "Enviando…" : "Confirmar envío"}
            </Button>
          </div>
        </Dialog>
      )}
    </>
  );
}

function HistoryRow({ campaign, data }: { campaign: PushCampaignRecord; data: PushCampaignsPage }) {
  const [label, tone] = statusLabels[campaign.status] ?? (["Desconocido", "neutral"] as const);
  return (
    <tr>
      <td>
        <span className="table-stack">
          <strong>{campaign.title}</strong>
          <small>{campaign.body}</small>
        </span>
      </td>
      <td>
        <span className="table-stack">
          <strong>{audienceLabel(campaign.audience, data)}</strong>
          <small>{data.destinations.find((item) => item.value === campaign.destination.screen)?.label ?? campaign.destination.screen}</small>
        </span>
      </td>
      <td>{dateTime(campaign.sentAt ?? campaign.createdAt)}</td>
      <td>
        <Pill tone={tone}>{label}</Pill>
      </td>
      <td>
        <span className="table-stack">
          <strong>
            {campaign.sentCount} / {campaign.targetDevices} enviadas
          </strong>
          <small>
            {campaign.failedCount} fallidas · {campaign.prunedCount} tokens eliminados
          </small>
        </span>
      </td>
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
  const [error, setError] = useState("");
  useEffect(() => {
    const controller = new AbortController();
    const timer = window.setTimeout(() => {
      requestJson<{ data: CustomerOption[] }>(
        "get",
        `/admin/campaigns/push/customers?q=${encodeURIComponent(query.trim())}`,
        undefined,
        controller.signal,
      )
        .then((response) => {
          setResults(response.data);
          setError("");
        })
        .catch(() => {
          if (!controller.signal.aborted) setError("No se pudo buscar clientes.");
        });
    }, 300);
    return () => {
      window.clearTimeout(timer);
      controller.abort();
    };
  }, [query]);
  const chosen = new Set(selected.map((customer) => customer.id));
  return (
    <div className="push-audience-detail">
      <Field label="Buscar clientes" hint={`Nombre, email o teléfono · máximo ${max} clientes`}>
        <input type="search" value={query} onChange={(event) => setQuery(event.target.value)} maxLength={120} />
      </Field>
      {error && (
        <p className="form-error" role="alert">
          {error}
        </p>
      )}
      <ul className="push-customer-results">
        {results
          .filter((customer) => !chosen.has(customer.id))
          .map((customer) => (
            <li key={customer.id}>
              <button
                type="button"
                disabled={selected.length >= max}
                onClick={() => onChange([...selected, customer])}
              >
                <span>
                  {customer.name}
                  <small> · {customer.email ?? customer.phone ?? "Sin contacto"}</small>
                </span>
                <small>{customer.devices === 1 ? "1 dispositivo" : `${customer.devices} dispositivos`}</small>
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
