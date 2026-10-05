import { useState } from "react";
import {
  ArrowUpRight,
  ShieldCheck,
  Plug,
  CreditCard,
  BellRing,
  MessageCircle,
  Check,
  Activity,
} from "lucide-react";
import {
  Button,
  Dialog,
  Empty,
  ExportButton,
  Field,
  MetricStrip,
  PageHeader,
  Pill,
  SampleNote,
  SearchField,
  Select,
} from "./primitives";
import { RevenueChart } from "./Overview";
import { customers, trips, money } from "./sample-data";

type Report = {
  title: string;
  columns: string[];
  rows: (string | number)[][];
  metric: string;
  value: string;
};
const reports: Record<string, Report> = {
  "Reservas / Trips": {
    title: "Reservas por cliente",
    columns: ["Reserva", "Cliente", "Fecha", "Estado", "Total USD centavos"],
    rows: trips.map((trip) => [
      trip.id,
      trip.customer,
      trip.date,
      trip.status,
      trip.amount,
    ]),
    metric: "Reservas de muestra",
    value: "6",
  },
  Ingresos: {
    title: "Ingresos ilustrativos",
    columns: ["Servicio", "Trips", "Ingreso USD", "Participación"],
    rows: [
      ["Airport transfer", 82, "$28,450", "34%"],
      ["Point to point", 64, "$22,860", "27%"],
      ["Hourly service", 40, "$33,340", "39%"],
    ],
    metric: "Ingresos ilustrativos",
    value: "$84,650",
  },
  "Actividad de clientes": {
    title: "Relación con el cliente",
    columns: ["Cliente", "Viajes", "Gasto USD", "Último viaje"],
    rows: customers.map((customer) => [
      customer.name,
      customer.trips,
      money(customer.spent),
      customer.lastTrip,
    ]),
    metric: "Clientes de muestra",
    value: "8",
  },
  Membresías: {
    title: "Distribución de membresías",
    columns: [
      "Producto de ejemplo",
      "Activas",
      "Past due",
      "Ingreso ilustrativo",
    ],
    rows: [
      ["The Executive", 31, 2, "$7,719"],
      ["The Black Collection", 15, 0, "$3,112"],
    ],
    metric: "Miembros ilustrativos",
    value: "46",
  },
  "Utilización de paquetes": {
    title: "Uso de derechos incluidos",
    columns: [
      "Paquete",
      "Vendidos de ejemplo",
      "Unidades utilizadas",
      "Utilización",
    ],
    rows: [
      ["Airport Collection", 18, 54, "60%"],
      ["Time, Elevated", 12, 78, "65%"],
    ],
    metric: "Utilización ilustrativa",
    value: "62%",
  },
  Fidelidad: {
    title: "Movimientos de puntos",
    columns: ["Concepto", "Puntos de ejemplo", "Movimientos"],
    rows: [
      ["Trips completados", 45250, 186],
      ["Referidos", 2750, 11],
      ["Canjes", -18000, 18],
    ],
    metric: "Puntos emitidos · ejemplo",
    value: "48,000",
  },
  "Uso de cupones": {
    title: "Cupones en la muestra",
    columns: ["Código", "Usos de ejemplo", "Descuento USD", "Límite"],
    rows: [
      ["DEMO-WELCOME", 24, "$720", 100],
      ["DEMO-AIRPORT", 12, "$300", 50],
      ["DEMO-BLACK", 8, "$240", 30],
    ],
    metric: "Canjes ilustrativos",
    value: "44",
  },
  Referidos: {
    title: "Primer viaje del referido",
    columns: ["Etapa", "Clientes de ejemplo", "Recompensas de ejemplo"],
    rows: [
      ["Registro", 28, 0],
      ["Primer Trip elegible", 11, 11],
      ["Pendiente", 17, 0],
    ],
    metric: "Conversión ilustrativa",
    value: "39%",
  },
  Campañas: {
    title: "Rendimiento de campañas",
    columns: [
      "Canal",
      "Entregas de ejemplo",
      "Aperturas de ejemplo",
      "CTR ilustrativo",
    ],
    rows: [
      ["Push", 116, 72, "14%"],
      ["Popup", 84, 84, "21%"],
      ["App inbox", 128, 67, "12%"],
    ],
    metric: "Entrega ilustrativa",
    value: "328",
  },
  "Clientes inactivos": {
    title: "Sin viajes recientes",
    columns: ["Cliente", "Último viaje", "Nivel", "Viajes históricos"],
    rows: customers
      .filter((customer) =>
        ["Daniel Brooks", "Ethan Williams"].includes(customer.name),
      )
      .map((customer) => [
        customer.name,
        customer.lastTrip,
        customer.tier,
        customer.trips,
      ]),
    metric: "Clientes de muestra",
    value: "2",
  },
};
const integrations = [
  {
    name: "Moovs",
    category: "Reservas & operación",
    status: "Documentación pendiente",
    icon: Plug,
    description:
      "El proveedor debe confirmar los servicios disponibles para la cuenta.",
    requirements: [
      "Documentación de la API para la cuenta",
      "Autenticación y entorno de pruebas",
      "Quotes, reservas y clientes disponibles",
      "Webhooks, firma y límites de uso",
    ],
    footnote:
      "La integración permanece deshabilitada. No se realizan solicitudes ni se confirman reservas.",
  },
  {
    name: "Stripe",
    category: "Pagos & membresías",
    status: "Por conectar",
    icon: CreditCard,
    description: "Pagos seguros, métodos guardados y suscripciones.",
    requirements: [
      "Cuenta y claves del entorno de prueba",
      "Configuración de webhooks firmados",
      "Flujo de autorización y captura",
      "Productos de suscripción y reembolsos",
    ],
    footnote:
      "No se cobra ni se almacena información de tarjeta en esta vista previa.",
  },
  {
    name: "Firebase",
    category: "Push notifications",
    status: "Por conectar",
    icon: BellRing,
    description: "Notificaciones para Android e iOS mediante APNs.",
    requirements: [
      "Proyecto Firebase y credenciales del servidor",
      "Configuración APNs para iOS",
      "Registro y limpieza de tokens",
      "Preferencias y entrega por dispositivo",
    ],
    footnote:
      "No se registran dispositivos ni se envían notificaciones desde el compositor de ejemplo.",
  },
  {
    name: "Google & Apple",
    category: "Acceso del cliente",
    status: "Por configurar",
    icon: ShieldCheck,
    description: "Inicio de sesión para la aplicación móvil.",
    requirements: [
      "Identificadores y dominios de la aplicación",
      "Validación de tokens en servidor",
      "Vinculación segura a la identidad del cliente",
      "Permisos y configuración de cada proveedor",
    ],
    footnote:
      "La autenticación real y los permisos del dashboard todavía no están implementados.",
  },
];
const audit = [
  {
    id: "DEMO-A01",
    date: "05 oct 2026 · 10:42",
    actor: "Administrador de ejemplo",
    action: "Cupón actualizado",
    entity: "DEMO-WELCOME",
    category: "Promociones",
    detail:
      "Ejemplo: límite total cambiado de 50 a 100. Este registro es sintético.",
  },
  {
    id: "DEMO-A02",
    date: "05 oct 2026 · 09:18",
    actor: "Marketing de ejemplo",
    action: "Borrador creado",
    entity: "Welcome to Los Angeles",
    category: "Campañas",
    detail:
      "Ejemplo: se creó un borrador de campaña para clientes nuevos. No hubo envío real.",
  },
  {
    id: "DEMO-A03",
    date: "04 oct 2026 · 16:35",
    actor: "Administrador de ejemplo",
    action: "Regla revisada",
    entity: "Fidelidad · registro",
    category: "Fidelidad",
    detail:
      "Ejemplo: recompensa de registro revisada. No se emitieron puntos reales.",
  },
  {
    id: "DEMO-A04",
    date: "04 oct 2026 · 11:02",
    actor: "Soporte de ejemplo",
    action: "Perfil consultado",
    entity: "DEMO-C002",
    category: "Clientes",
    detail:
      "Ejemplo de lectura de perfil. El identificador no corresponde a una cuenta real.",
  },
];

function ReportTable({ report, query }: { report: Report; query: string }) {
  const rows = report.rows.filter((row) =>
    row.join(" ").toLowerCase().includes(query.toLowerCase()),
  );
  return (
    <>
      <div className="table-scroll">
        <table>
          <caption className="sr-only">
            {report.title} · datos sintéticos
          </caption>
          <thead>
            <tr>
              {report.columns.map((column) => (
                <th key={column}>{column}</th>
              ))}
            </tr>
          </thead>
          <tbody>
            {rows.map((row, index) => (
              <tr key={index}>
                {row.map((cell, cellIndex) => (
                  <td key={cellIndex}>{cell}</td>
                ))}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      {!rows.length && <Empty />}
    </>
  );
}

export default function Operations({ section }: { section: string }) {
  const [reportName, setReportName] = useState("Ingresos");
  const [period, setPeriod] = useState("Últimos 30 días");
  const [query, setQuery] = useState("");
  const [category, setCategory] = useState("Todas las categorías");
  const [integration, setIntegration] = useState<
    (typeof integrations)[number] | null
  >(null);
  const [event, setEvent] = useState<(typeof audit)[number] | null>(null);
  const [phone, setPhone] = useState("+15555550100");
  const [english, setEnglish] = useState(
    "Hello Escobare Lux, I need help with reservation {trip_reference}.",
  );
  const [spanish, setSpanish] = useState(
    "Hola Escobare Lux, necesito ayuda con la reserva {trip_reference}.",
  );
  const [language, setLanguage] = useState("Español");
  const [supportPreview, setSupportPreview] = useState(false);
  const [notice, setNotice] = useState("");
  const [error, setError] = useState("");

  if (section === "reports") {
    const report = reports[reportName];
    const rows = report.rows.filter((row) =>
      row.join(" ").toLowerCase().includes(query.toLowerCase()),
    );
    return (
      <>
        <PageHeader
          eyebrow="REPORTES"
          title="La perspectiva completa."
          description="Explora la actividad de clientes y el desempeño de tu negocio."
          actions={
            <ExportButton
              name={`reporte-${reportName.toLowerCase().replaceAll(" ", "-")}`}
              headers={report.columns}
              rows={rows}
            />
          }
        />
        <div className="report-controls">
          <Select
            label="Tipo de reporte"
            value={reportName}
            onChange={(value) => {
              setReportName(value);
              setQuery("");
            }}
            options={Object.keys(reports)}
          />
          <Select
            label="Período ilustrativo"
            value={period}
            onChange={setPeriod}
            options={["Últimos 30 días", "Últimos 7 días", "Este año"]}
          />
          <Pill tone="gold">Conjunto sintético fijo</Pill>
        </div>
        <MetricStrip
          items={[
            {
              label: report.metric,
              value: report.value,
              detail: "Datos de ejemplo",
            },
            {
              label: "Período del gráfico",
              value:
                period === "Este año"
                  ? "2026"
                  : period === "Últimos 7 días"
                    ? "7 días"
                    : "30 días",
              detail: "Tendencia ilustrativa",
            },
            {
              label: "Filas del reporte",
              value: String(rows.length),
              detail: "Filtrado local",
            },
            { label: "Moneda", value: "USD", detail: "Sin conciliación real" },
          ]}
        />
        <section className="panel">
          <div className="panel-heading">
            <div>
              <p className="eyebrow">TENDENCIA ILUSTRATIVA</p>
              <h2>{report.title}</h2>
            </div>
            <Activity size={18} className="muted" />
          </div>
          <RevenueChart period={period} label={report.title} />
          <div className="chart-footnote">
            El período cambia la ilustración del gráfico; la tabla muestra el
            mismo conjunto fijo de ejemplo.
          </div>
          <div className="table-toolbar">
            <SearchField
              value={query}
              onChange={setQuery}
              placeholder="Buscar dentro del reporte"
            />
          </div>
          <ReportTable report={report} query={query} />
        </section>
        <SampleNote>
          Estas cifras no son reportes financieros reales. La conciliación y
          agregación desde reservas, pagos y membresías quedan pendientes.
        </SampleNote>
      </>
    );
  }
  if (section === "integrations")
    return (
      <>
        <PageHeader
          eyebrow="INTEGRACIONES"
          title="Conectado con propósito."
          description="Visibilidad del estado y los requisitos de cada servicio."
        />
        <div className="integration-banner">
          <ShieldCheck size={21} />
          <div>
            <strong>Vista previa sin conexiones externas</strong>
            <p>
              Los servicios están pendientes de implementación y configuración.
              No se intercambian datos desde esta interfaz.
            </p>
          </div>
        </div>
        <div className="integration-grid">
          {integrations.map((item) => (
            <section className="integration-card" key={item.name}>
              <div className="integration-icon">
                <item.icon size={26} strokeWidth={1.3} />
              </div>
              <p className="eyebrow">{item.category}</p>
              <h2>{item.name}</h2>
              <p>{item.description}</p>
              <Pill tone="amber">{item.status}</Pill>
              <Button variant="secondary" onClick={() => setIntegration(item)}>
                Ver requisitos <ArrowUpRight size={14} />
              </Button>
            </section>
          ))}
        </div>
        {integration && (
          <Dialog title={integration.name} onClose={() => setIntegration(null)}>
            <Pill tone="amber">{integration.status}</Pill>
            <h3 className="detail-subtitle">Requisitos para conectar</h3>
            <ul className="requirements-list">
              {integration.requirements.map((requirement) => (
                <li key={requirement}>
                  <Check size={14} />
                  {requirement}
                </li>
              ))}
            </ul>
            <SampleNote>{integration.footnote}</SampleNote>
          </Dialog>
        )}
      </>
    );
  if (section === "settings") {
    const message = (language === "Español" ? spanish : english).replaceAll(
      "{trip_reference}",
      "DEMO-1500",
    );
    const deepLink = `https://wa.me/${phone.replaceAll(/[^0-9]/g, "")}?text=${encodeURIComponent(message)}`;
    const validatePhone = () => /^\+[1-9]\d{7,14}$/.test(phone);
    return (
      <>
        <PageHeader
          eyebrow="CONFIGURACIÓN"
          title="La atención empieza aquí."
          description="Idioma y contacto de soporte para la experiencia del cliente."
        />
        <div className="settings-layout">
          <section className="panel settings-form">
            <div className="panel-heading">
              <div>
                <p className="eyebrow">WHATSAPP SUPPORT</p>
                <h2>Un contacto cercano.</h2>
              </div>
              <MessageCircle size={21} className="muted" />
            </div>
            <form
              onSubmit={(submit) => {
                submit.preventDefault();
                if (!validatePhone()) {
                  setError(
                    "Usa un teléfono internacional: + seguido de 8 a 15 dígitos.",
                  );
                  return;
                }
                setError("");
                setNotice(
                  "Configuración de ejemplo revisada. No se guardó ningún ajuste real.",
                );
              }}
            >
              <Field
                label="Teléfono de soporte · ejemplo"
                hint="Formato internacional. El número mostrado es sintético."
              >
                <input
                  value={phone}
                  onChange={(change) => setPhone(change.target.value)}
                  required
                  maxLength={16}
                />
              </Field>
              <Field label="Plantilla en inglés">
                <textarea
                  value={english}
                  onChange={(change) => setEnglish(change.target.value)}
                  required
                  maxLength={500}
                />
              </Field>
              <Field label="Plantilla en español">
                <textarea
                  value={spanish}
                  onChange={(change) => setSpanish(change.target.value)}
                  required
                  maxLength={500}
                />
              </Field>
              <p className="template-hint">
                Usa {"{trip_reference}"} para incluir la referencia de reserva.
              </p>
              {error && (
                <p className="form-error" role="alert">
                  {error}
                </p>
              )}
              <div className="form-actions">
                <Button
                  variant="secondary"
                  type="button"
                  onClick={() => {
                    if (!validatePhone()) {
                      setError(
                        "Revisa el teléfono internacional antes de previsualizar.",
                      );
                      return;
                    }
                    setError("");
                    setSupportPreview(true);
                  }}
                >
                  Previsualizar
                </Button>
                <Button type="submit">Revisar borrador</Button>
              </div>
            </form>
          </section>
          <aside className="guidance-panel">
            <MessageCircle size={27} strokeWidth={1.3} />
            <h2>Ayuda en su idioma.</h2>
            <p>
              Una acción de soporte desde la app abre WhatsApp con el mensaje y
              la referencia del viaje.
            </p>
            <ul>
              <li>Plantillas en inglés y español</li>
              <li>Referencia de reserva</li>
              <li>Contacto elegido por el cliente</li>
            </ul>
            <SampleNote>
              La vista previa no abre WhatsApp ni envía mensajes. No conecta al
              bot de reservas.
            </SampleNote>
          </aside>
        </div>
        {notice && (
          <p className="draft-notice" role="status">
            {notice}
          </p>
        )}
        {supportPreview && (
          <Dialog
            title="Vista previa de soporte"
            onClose={() => setSupportPreview(false)}
          >
            <Select
              label="Idioma del mensaje"
              value={language}
              onChange={setLanguage}
              options={["Español", "English"]}
            />
            <div className="support-message">
              <MessageCircle size={18} />
              <p>{message}</p>
            </div>
            <Field label="Enlace ilustrativo · no se abre">
              <textarea value={deepLink} readOnly />
            </Field>
            <SampleNote>
              Teléfono y reserva de ejemplo. No se ha enviado ningún mensaje.
            </SampleNote>
          </Dialog>
        )}
      </>
    );
  }
  const events = audit.filter(
    (item) =>
      `${item.actor} ${item.action} ${item.entity}`
        .toLowerCase()
        .includes(query.toLowerCase()) &&
      (category === "Todas las categorías" || item.category === category),
  );
  return (
    <>
      <PageHeader
        eyebrow="AUDITORÍA"
        title="Una historia transparente."
        description="Actividad y cambios, con su contexto."
      />
      <section className="panel">
        <div className="table-toolbar">
          <SearchField
            value={query}
            onChange={setQuery}
            placeholder="Buscar actor, acción o referencia"
          />
          <Select
            label="Categoría de auditoría"
            value={category}
            onChange={setCategory}
            options={[
              "Todas las categorías",
              "Promociones",
              "Campañas",
              "Fidelidad",
              "Clientes",
            ]}
          />
        </div>
        <div className="table-scroll">
          <table>
            <caption className="sr-only">
              Eventos sintéticos de auditoría
            </caption>
            <thead>
              <tr>
                <th>Fecha</th>
                <th>Actor</th>
                <th>Acción</th>
                <th>Referencia</th>
                <th>Detalle</th>
              </tr>
            </thead>
            <tbody>
              {events.map((item) => (
                <tr key={item.id}>
                  <td>{item.date}</td>
                  <td>{item.actor}</td>
                  <td>{item.action}</td>
                  <td>{item.entity}</td>
                  <td>
                    <Button
                      variant="ghost"
                      aria-label={`Ver evento ${item.id}`}
                      onClick={() => setEvent(item)}
                    >
                      <ArrowUpRight size={15} />
                    </Button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        {!events.length && <Empty />}
      </section>
      <SampleNote>
        Registro ilustrativo sin actividad real. Los borradores de esta vista no
        crean eventos persistentes.
      </SampleNote>
      {event && (
        <Dialog title={event.action} onClose={() => setEvent(null)}>
          <dl className="definition-list">
            <div>
              <dt>Evento</dt>
              <dd>{event.id}</dd>
            </div>
            <div>
              <dt>Actor</dt>
              <dd>{event.actor}</dd>
            </div>
            <div>
              <dt>Fecha</dt>
              <dd>{event.date}</dd>
            </div>
            <div>
              <dt>Referencia</dt>
              <dd>{event.entity}</dd>
            </div>
          </dl>
          <p className="muted">{event.detail}</p>
          <SampleNote>
            Datos sintéticos. No se muestran registros reales ni información
            sensible.
          </SampleNote>
        </Dialog>
      )}
    </>
  );
}
