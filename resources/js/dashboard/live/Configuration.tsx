import { useState } from "react";
import { Check, MessageCircle, Plug } from "lucide-react";
import { Button, Dialog, Empty, PageHeader, Pill } from "../primitives";
import type { IntegrationsPage, SettingsPage } from "./types";

export function LiveIntegrations({ data }: { data: IntegrationsPage }) {
  const [selected, setSelected] = useState<
    IntegrationsPage["items"][number] | null
  >(null);
  return (
    <>
      <PageHeader
        eyebrow="INTEGRACIONES"
        title="Conectado con propósito."
        description="Estado y requisitos de los servicios de la aplicación."
      />
      <div className="integration-grid">
        {data.items.map((item) => (
          <section className="integration-card" key={item.id}>
            <Plug className="integration-icon" size={26} strokeWidth={1.2} />
            <p className="eyebrow">{item.label}</p>
            <h2>{item.name}</h2>
            <p>{item.description}</p>
            <Pill
              tone={
                item.status === "configured"
                  ? "green"
                  : item.id === "moovs"
                    ? "gold"
                    : "neutral"
              }
            >
              {item.status === "documentation_pending"
                ? "Documentación pendiente"
                : item.status === "configured"
                  ? "Conectado"
                  : item.status === "not_configured"
                    ? "Sin configurar"
                    : "Por conectar"}
            </Pill>
            <Button variant="secondary" onClick={() => setSelected(item)}>
              Ver requisitos
            </Button>
          </section>
        ))}
      </div>
      {selected && (
        <Dialog
          title={selected.name}
          eyebrow="INTEGRACIÓN"
          onClose={() => setSelected(null)}
        >
          <h3 className="detail-subtitle">Requisitos para conectar</h3>
          <ul className="requirements-list">
            {selected.requirements.map((requirement) => (
              <li key={requirement}>
                <Check size={14} /> {requirement}
              </li>
            ))}
          </ul>
          <p className="live-data-note">
            {selected.status === "configured"
              ? "Esta integración está habilitada para este entorno."
              : "Esta integración permanece deshabilitada."}
          </p>
        </Dialog>
      )}
    </>
  );
}

export function LiveSettings({ data }: { data: SettingsPage }) {
  return (
    <>
      <PageHeader
        eyebrow="CONFIGURACIÓN"
        title="La atención empieza aquí."
        description="Contacto y mensajes de soporte configurados para la aplicación."
      />
      <section className="panel live-settings">
        <div className="panel-heading">
          <div>
            <p className="eyebrow">WHATSAPP SUPPORT</p>
            <h2>Un contacto cercano.</h2>
          </div>
          <MessageCircle size={24} strokeWidth={1.2} />
        </div>
        {!data.configured && (
          <Empty
            title="Soporte sin configurar"
            description="Aún no hay un contacto de soporte listo para la aplicación."
          />
        )}
        <dl className="live-settings-list">
          <div>
            <dt>Teléfono de soporte</dt>
            <dd>{data.support.phone ?? "Sin configurar"}</dd>
          </div>
          <div>
            <dt>Plantilla en inglés</dt>
            <dd>{data.support.templateEn ?? "Sin configurar"}</dd>
          </div>
          <div>
            <dt>Plantilla en español</dt>
            <dd>{data.support.templateEs ?? "Sin configurar"}</dd>
          </div>
        </dl>
      </section>
    </>
  );
}
