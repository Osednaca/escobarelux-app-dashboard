import { useEffect, useState } from "react";
import {
  Bell,
  ImagePlus,
  Inbox,
  Smartphone,
  X,
  Send,
  CalendarDays,
} from "lucide-react";
import { Button, Field, PageHeader, Pill, SampleNote } from "./primitives";

const segments: Record<string, number> = {
  "Todos los clientes": 128,
  Miembros: 46,
  "Sin membresía": 82,
  "Nivel Silver": 54,
  "Nivel Gold": 48,
  "Nivel Black": 26,
  Inactivos: 18,
  "Sin viaje en N días": 22,
  "Cumpleaños del mes": 9,
};
const destinations = [
  "Inicio",
  "Mis viajes",
  "Fidelidad",
  "Membresías",
  "App inbox",
];
const examples = [
  {
    title: "Your next escape, elevated.",
    body: "Tu próximo destino merece un comienzo extraordinario.",
    channel: "Push",
    date: "06 oct · 09:00",
    status: "Programada · ejemplo",
  },
  {
    title: "Una bienvenida especial",
    body: "Descubre los beneficios de viajar con Escobare Lux.",
    channel: "Popup",
    date: "01 oct · 12:00",
    status: "Borrador de ejemplo",
  },
  {
    title: "Bienvenido al nivel Gold",
    body: "Una experiencia que evoluciona contigo.",
    channel: "App inbox",
    date: "30 sep · 16:00",
    status: "Ejemplo",
  },
];

export default function Campaigns({ section }: { section: string }) {
  const channel =
    section === "campaigns-push"
      ? "Push"
      : section === "campaigns-popups"
        ? "Popup"
        : "App inbox";
  const [title, setTitle] = useState("Your next escape, elevated.");
  const [body, setBody] = useState(
    "Tu próximo destino merece un comienzo extraordinario. Reserva una experiencia a tu altura.",
  );
  const [cta, setCta] = useState("Explorar experiencias");
  const [destination, setDestination] = useState("Mis viajes");
  const [segment, setSegment] = useState("Todos los clientes");
  const [timing, setTiming] = useState("Ahora");
  const [includeInbox, setIncludeInbox] = useState(false);
  const [image, setImage] = useState<string | null>(null);
  const [error, setError] = useState("");
  const [notice, setNotice] = useState("");
  const [history, setHistory] = useState(examples);
  useEffect(
    () => () => {
      if (image) URL.revokeObjectURL(image);
    },
    [image],
  );

  return (
    <>
      <PageHeader
        eyebrow={`CAMPAÑAS / ${channel.toUpperCase()}`}
        title={
          channel === "Push"
            ? "Una invitación, a tiempo."
            : channel === "Popup"
              ? "Un momento para destacar."
              : "Una conversación que permanece."
        }
        description={
          channel === "Push"
            ? "Diseña notificaciones relevantes para cada audiencia."
            : channel === "Popup"
              ? "Compón experiencias dentro de la app, con límites claros."
              : "Contenido útil en el inbox personal del cliente."
        }
      />
      <div className="campaign-layout">
        <section className="panel campaign-editor">
          <div className="panel-heading">
            <div>
              <p className="eyebrow">COMPOSITOR LOCAL</p>
              <h2>Contenido & audiencia</h2>
            </div>
            <Pill tone="gold">{channel} · ejemplo</Pill>
          </div>
          <form
            onSubmit={(event) => {
              event.preventDefault();
              const values = Object.fromEntries(
                new FormData(event.currentTarget).entries(),
              ) as Record<string, string>;
              if (values.start && values.end && values.end < values.start) {
                setError("El final debe ser posterior al inicio.");
                return;
              }
              setError("");
              setHistory((current) => [
                {
                  title,
                  body,
                  channel:
                    includeInbox && channel !== "App inbox"
                      ? `${channel} + inbox`
                      : channel,
                  date: "Borrador de esta sesión",
                  status: "Solo local · sin envío",
                },
                ...current,
              ]);
              setNotice(
                `Borrador ${channel} creado para ${segment.toLowerCase()}. No se envió, publicó ni programó realmente.`,
              );
            }}
          >
            <div className="form-grid">
              <Field label="Título">
                <input
                  name="title"
                  value={title}
                  onChange={(event) => setTitle(event.target.value)}
                  required
                  maxLength={80}
                />
              </Field>
              <Field label="Segmento de ejemplo">
                <select
                  name="segment"
                  value={segment}
                  onChange={(event) => setSegment(event.target.value)}
                >
                  {Object.keys(segments).map((name) => (
                    <option key={name}>{name}</option>
                  ))}
                </select>
              </Field>
              {segment === "Sin viaje en N días" && (
                <Field label="Días sin viaje">
                  <input
                    name="inactiveDays"
                    type="number"
                    min={1}
                    max={730}
                    defaultValue={30}
                    required
                  />
                </Field>
              )}
              {segment === "Cumpleaños del mes" && (
                <Field label="Mes">
                  <select name="month" defaultValue="Octubre">
                    {[
                      "Enero",
                      "Febrero",
                      "Marzo",
                      "Abril",
                      "Mayo",
                      "Junio",
                      "Julio",
                      "Agosto",
                      "Septiembre",
                      "Octubre",
                      "Noviembre",
                      "Diciembre",
                    ].map((month) => (
                      <option key={month}>{month}</option>
                    ))}
                  </select>
                </Field>
              )}
              <div className="span-full">
                <Field label="Mensaje">
                  <textarea
                    name="body"
                    value={body}
                    onChange={(event) => setBody(event.target.value)}
                    required
                    maxLength={500}
                  />
                </Field>
                <div className="character-count">
                  {body.length} / 500 caracteres
                </div>
              </div>
              <Field label="Texto del CTA">
                <input
                  name="cta"
                  value={cta}
                  onChange={(event) => setCta(event.target.value)}
                  required
                  maxLength={40}
                />
              </Field>
              <Field label="Destino dentro de la app">
                <select
                  name="destination"
                  value={destination}
                  onChange={(event) => setDestination(event.target.value)}
                >
                  {destinations.map((name) => (
                    <option key={name}>{name}</option>
                  ))}
                </select>
              </Field>
              <div className="span-full">
                <label className="image-upload">
                  <ImagePlus size={19} />
                  <span>
                    {image
                      ? "Cambiar imagen de vista previa"
                      : "Añadir imagen a la vista previa"}
                    <small>PNG, JPG o WebP · máximo 8 MB · archivo local</small>
                  </span>
                  <input
                    type="file"
                    accept="image/png,image/jpeg,image/webp"
                    aria-label="Imagen local de campaña"
                    onChange={(event) => {
                      const file = event.target.files?.[0];
                      if (!file) return;
                      if (
                        !["image/png", "image/jpeg", "image/webp"].includes(
                          file.type,
                        ) ||
                        file.size > 8 * 1024 * 1024
                      ) {
                        setError(
                          "Elige una imagen PNG, JPG o WebP de hasta 8 MB.",
                        );
                        return;
                      }
                      setError("");
                      setImage(URL.createObjectURL(file));
                    }}
                  />
                </label>
                {image && (
                  <Button
                    variant="ghost"
                    type="button"
                    onClick={() => setImage(null)}
                  >
                    Quitar imagen
                  </Button>
                )}
              </div>
              <Field label="Momento de ejemplo">
                <select
                  name="timing"
                  value={timing}
                  onChange={(event) => setTiming(event.target.value)}
                >
                  <option>Ahora</option>
                  <option>Programar</option>
                </select>
              </Field>
              {timing === "Programar" && (
                <Field label="Fecha y hora · Los Angeles">
                  <input name="schedule" type="datetime-local" required />
                </Field>
              )}
              {channel === "Popup" && (
                <>
                  <Field label="Inicio de vigencia">
                    <input name="start" type="datetime-local" required />
                  </Field>
                  <Field label="Fin de vigencia">
                    <input name="end" type="datetime-local" required />
                  </Field>
                  <Field label="Máximo de impresiones por cliente">
                    <input
                      name="impressions"
                      type="number"
                      defaultValue={2}
                      min={1}
                      max={20}
                      step={1}
                      required
                    />
                  </Field>
                </>
              )}
            </div>
            {channel !== "App inbox" && (
              <label className="checkbox-field">
                <input
                  type="checkbox"
                  checked={includeInbox}
                  onChange={(event) => setIncludeInbox(event.target.checked)}
                />{" "}
                Incluir también en App inbox · ejemplo combinado
              </label>
            )}
            <div className="audience-summary">
              <span>Audiencia ilustrativa</span>
              <strong>{segments[segment]} clientes</strong>
            </div>
            {error && (
              <p className="form-error" role="alert">
                {error}
              </p>
            )}
            <SampleNote>
              El compositor muestra un borrador local. Las preferencias de
              contacto, elegibilidad y entrega reales deben validarse antes de
              publicar.
            </SampleNote>
            <div className="form-actions">
              <Button type="submit">
                <Send size={14} /> Crear borrador local
              </Button>
            </div>
          </form>
        </section>
        <aside className="campaign-preview">
          <p className="eyebrow">VISTA PREVIA EN LA APP</p>
          <div className="phone-frame">
            <div className="phone-header">
              <span>9:41</span>
              <span>•••</span>
            </div>
            <div className="phone-brand">ESCOBARE LUX</div>
            <div className="phone-greeting">
              Welcome back,
              <br />
              <strong>Isabella.</strong>
            </div>
            {channel === "Push" ? (
              <div className="push-preview">
                <div>
                  <Bell size={14} />
                  <span>ESCOBARE LUX · ejemplo</span>
                  <small>ahora</small>
                </div>
                <h3>{title || "Título de la notificación"}</h3>
                <p>{body || "Mensaje de la notificación"}</p>
                {image && (
                  <img src={image} alt="Imagen de la campaña de ejemplo" />
                )}
              </div>
            ) : channel === "Popup" ? (
              <div className="popup-preview">
                <X size={14} className="popup-close" aria-hidden="true" />
                {image ? (
                  <img src={image} alt="Imagen del popup de ejemplo" />
                ) : (
                  <div className="preview-illustration">
                    <span>EL</span>
                    <p>THE ART OF ARRIVING</p>
                  </div>
                )}
                <p className="eyebrow">EXCLUSIVAMENTE PARA TI</p>
                <h3>{title || "Título del popup"}</h3>
                <p>{body}</p>
                <span className="phone-cta">{cta || "Ver más"}</span>
              </div>
            ) : (
              <div className="inbox-preview">
                <div>
                  <Inbox size={15} />
                  <span>Tu inbox</span>
                </div>
                {image && (
                  <img src={image} alt="Imagen del mensaje de ejemplo" />
                )}
                <small>Mensaje de ejemplo · hoy</small>
                <h3>{title || "Título del mensaje"}</h3>
                <p>{body}</p>
                <span className="phone-cta">{cta || "Ver más"}</span>
              </div>
            )}
            <div className="phone-footer">
              <Smartphone size={14} />
              <span>Vista previa · sin transmisión</span>
            </div>
          </div>
          <div className="preview-destination">
            <span>Destino ilustrativo</span>
            <strong>{destination}</strong>
          </div>
        </aside>
      </div>
      {notice && (
        <p className="draft-notice" role="status">
          {notice}
        </p>
      )}
      <section className="panel campaign-history">
        <div className="panel-heading">
          <div>
            <p className="eyebrow">CONTENIDO DE EJEMPLO</p>
            <h2>
              {channel === "App inbox"
                ? "Mensajes de la muestra"
                : "Campañas de la muestra"}
            </h2>
          </div>
          <CalendarDays size={18} className="muted" />
        </div>
        <div className="table-scroll">
          <table>
            <caption className="sr-only">
              Campañas sintéticas, sin entrega real
            </caption>
            <thead>
              <tr>
                <th>Contenido</th>
                <th>Canal</th>
                <th>Fecha de ejemplo</th>
                <th>Estado</th>
                <th>Vista previa</th>
              </tr>
            </thead>
            <tbody>
              {history
                .filter((item) => item.channel.startsWith(channel))
                .map((item, index) => (
                  <tr key={`${item.title}-${index}`}>
                    <td>{item.title}</td>
                    <td>{item.channel}</td>
                    <td>{item.date}</td>
                    <td>
                      <Pill tone="gold">{item.status}</Pill>
                    </td>
                    <td>
                      <Button
                        variant="ghost"
                        onClick={() => {
                          setTitle(item.title);
                          setBody(item.body);
                          window.scrollTo({
                            top: 0,
                            behavior: matchMedia(
                              "(prefers-reduced-motion: reduce)",
                            ).matches
                              ? "auto"
                              : "smooth",
                          });
                        }}
                      >
                        Usar ejemplo
                      </Button>
                    </td>
                  </tr>
                ))}
            </tbody>
          </table>
        </div>
      </section>
    </>
  );
}
