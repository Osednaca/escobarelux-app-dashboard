import { useState } from "react";
import { Gem, Plus, ArrowUpRight, Check, Edit3 } from "lucide-react";
import {
  Button,
  Empty,
  ExportButton,
  MetricStrip,
  PageHeader,
  Pill,
  SampleNote,
  SearchField,
  Select,
} from "./primitives";
import DraftEditor, { type DraftField } from "./DraftEditor";
import { money, number } from "./sample-data";

const initialRules = [
  {
    name: "Viaje completado",
    description: "Por cada USD elegible de un Trip completado.",
    value: 1,
    unit: "punto / USD",
  },
  {
    name: "Registro",
    description: "Después de validar la elegibilidad de la cuenta.",
    value: 100,
    unit: "puntos",
  },
  {
    name: "Referido",
    description: "Primer Trip completado y elegible del invitado.",
    value: 250,
    unit: "puntos",
  },
  {
    name: "Google Review",
    description: "Después de validación manual.",
    value: 50,
    unit: "puntos",
  },
  {
    name: "Canje",
    description: "Puntos para un descuento de USD 25.",
    value: 1000,
    unit: "puntos / canje",
  },
];
const ledger = [
  [
    "DEMO-L01",
    "Isabella Morgan",
    "Trip completado · DEMO-1490",
    "245",
    "Crédito",
    "05 oct 2026",
  ],
  [
    "DEMO-L02",
    "Alejandro Rivera",
    "Canje ilustrativo",
    "-1000",
    "Débito",
    "04 oct 2026",
  ],
  [
    "DEMO-L03",
    "Olivia Chen",
    "Primer Trip de referido",
    "250",
    "Crédito",
    "03 oct 2026",
  ],
  [
    "DEMO-L04",
    "Sofia Laurent",
    "Trip completado · DEMO-1484",
    "325",
    "Crédito",
    "30 sep 2026",
  ],
  [
    "DEMO-L05",
    "Daniel Brooks",
    "Registro elegible",
    "100",
    "Crédito",
    "02 sep 2026",
  ],
];
const initialTiers = [
  {
    name: "Silver",
    minimum: 0,
    multiplier: 1,
    benefit: "Acceso al programa",
    members: 54,
  },
  {
    name: "Gold",
    minimum: 2500,
    multiplier: 1.25,
    benefit: "Atención preferente",
    members: 48,
  },
  {
    name: "Black",
    minimum: 7500,
    multiplier: 1.5,
    benefit: "Experiencias exclusivas",
    members: 26,
  },
];
const referrals = [
  [
    "DEMO-OLIVIA",
    "Olivia Chen",
    "Daniel Brooks",
    "Primer Trip completado",
    "250 puntos",
  ],
  [
    "DEMO-ISABELLA",
    "Isabella Morgan",
    "Charlotte Bennett",
    "Trip elegible pendiente",
    "Pendiente",
  ],
  [
    "DEMO-SOFIA",
    "Sofia Laurent",
    "Ethan Williams",
    "Registro de ejemplo",
    "Pendiente",
  ],
];

export default function Rewards({ section }: { section: string }) {
  const [rules, setRules] = useState(initialRules);
  const [tiers, setTiers] = useState(initialTiers);
  const [query, setQuery] = useState("");
  const [filter, setFilter] = useState("Todos");
  const [draft, setDraft] = useState<{
    title: string;
    fields: DraftField[];
    kind: string;
    index?: number;
  } | null>(null);
  const [notice, setNotice] = useState("");
  const [offers, setOffers] = useState([
    {
      title: "Welcome to Los Angeles",
      description: "Una bienvenida a la ciudad, con atención en cada detalle.",
      discount: 15,
      segment: "Nuevos clientes",
    },
    {
      title: "The Black Experience",
      description: "Un beneficio exclusivo para quienes eligen volver.",
      discount: 10,
      segment: "Nivel Black",
    },
  ]);
  const [coupons, setCoupons] = useState([
    {
      code: "DEMO-WELCOME",
      type: "Porcentaje",
      value: 15,
      uses: 24,
      limit: 100,
      segment: "Nuevos clientes",
    },
    {
      code: "DEMO-AIRPORT",
      type: "Fijo USD",
      value: 25,
      uses: 12,
      limit: 50,
      segment: "Todos los clientes",
    },
    {
      code: "DEMO-BLACK",
      type: "Porcentaje",
      value: 10,
      uses: 8,
      limit: 30,
      segment: "Nivel Black",
    },
  ]);
  const applyDraft = (values: Record<string, string>) => {
    if (draft?.kind === "rule")
      setRules((current) =>
        current.map((rule, index) =>
          index === draft.index
            ? { ...rule, value: Number(values.value) }
            : rule,
        ),
      );
    if (draft?.kind === "tier")
      setTiers((current) =>
        current.map((tier, index) =>
          index === draft.index
            ? {
                ...tier,
                minimum: Number(values.minimum),
                multiplier: Number(values.multiplier),
                benefit: values.benefit,
              }
            : tier,
        ),
      );
    if (draft?.kind === "promotion")
      setOffers((current) => [
        ...current,
        {
          title: values.title,
          description: values.description,
          discount: Number(values.discount),
          segment: values.segment,
        },
      ]);
    if (draft?.kind === "coupon")
      setCoupons((current) => [
        ...current,
        {
          code: values.code,
          type: values.type,
          value: Number(values.value),
          uses: 0,
          limit: Number(values.limit),
          segment: values.segment,
        },
      ]);
    setNotice(
      "Borrador aplicado solo en esta página. Se descarta al recargar; no se publicó ni se guardó en Core.",
    );
  };
  let content;

  if (section === "loyalty-rules") {
    content = (
      <>
        <PageHeader
          eyebrow="FIDELIDAD / REGLAS"
          title="Razones para volver."
          description="Configura cómo se ganan y se canjean los puntos."
        />
        <div className="rules-layout">
          <section className="panel rule-list">
            {rules.map((rule, index) => (
              <div className="rule-row" key={rule.name}>
                <div>
                  <h3>{rule.name}</h3>
                  <p>{rule.description}</p>
                </div>
                <div className="rule-value">
                  <strong>{number(rule.value)}</strong>
                  <span>{rule.unit}</span>
                </div>
                <Button
                  variant="ghost"
                  aria-label={`Editar ${rule.name}`}
                  onClick={() =>
                    setDraft({
                      title: `Regla: ${rule.name}`,
                      kind: "rule",
                      index,
                      fields: [
                        {
                          name: "value",
                          label: rule.unit,
                          value: rule.value,
                          type: "number",
                          min: 0,
                        },
                      ],
                    })
                  }
                >
                  <Edit3 size={15} />
                </Button>
              </div>
            ))}
          </section>
          <aside className="guidance-panel">
            <Gem size={27} strokeWidth={1.3} />
            <h2>Un ledger, una historia.</h2>
            <p>
              El saldo se deriva de movimientos. Los puntos por viaje se otorgan
              únicamente cuando el Trip canónico se completa.
            </p>
            <ul>
              <li>Premios idempotentes</li>
              <li>Reglas configurables</li>
              <li>Canjes validados en servidor</li>
            </ul>
            <SampleNote>
              Reglas editables de ejemplo. La aplicación real está pendiente.
            </SampleNote>
          </aside>
        </div>
      </>
    );
  } else if (section === "loyalty-ledger") {
    const rows = ledger.filter(
      (row) =>
        row.join(" ").toLowerCase().includes(query.toLowerCase()) &&
        (filter === "Todos" || row[4] === filter),
    );
    content = (
      <>
        <PageHeader
          eyebrow="FIDELIDAD / LEDGER"
          title="Cada punto cuenta."
          description="Trazabilidad de premios y canjes."
          actions={
            <ExportButton
              name="ledger"
              headers={["ID", "Cliente", "Motivo", "Puntos", "Tipo", "Fecha"]}
              rows={rows}
            />
          }
        />
        <MetricStrip
          items={[
            {
              label: "Créditos de ejemplo",
              value: "920",
              detail: "Cuatro movimientos",
            },
            { label: "Canjes", value: "1,000", detail: "Un débito" },
            { label: "Movimientos", value: "5", detail: "Ledger ilustrativo" },
            {
              label: "Saldo",
              value: "Por cliente",
              detail: "Calculado desde el ledger",
            },
          ]}
        />
        <section className="panel">
          <div className="table-toolbar">
            <SearchField
              value={query}
              onChange={setQuery}
              placeholder="Buscar cliente o concepto"
            />
            <Select
              label="Tipo de movimiento"
              value={filter}
              onChange={setFilter}
              options={["Todos", "Crédito", "Débito"]}
            />
          </div>
          <div className="table-scroll">
            <table>
              <caption className="sr-only">Ledger sintético</caption>
              <thead>
                <tr>
                  {["ID", "Cliente", "Concepto", "Puntos", "Tipo", "Fecha"].map(
                    (label) => (
                      <th key={label}>{label}</th>
                    ),
                  )}
                </tr>
              </thead>
              <tbody>
                {rows.map((row) => (
                  <tr key={row[0]}>
                    {row.map((cell, index) => (
                      <td key={index}>
                        {index === 4 ? (
                          <Pill tone={cell === "Crédito" ? "green" : "gold"}>
                            {cell}
                          </Pill>
                        ) : (
                          cell
                        )}
                      </td>
                    ))}
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          {!rows.length && <Empty />}
        </section>
      </>
    );
  } else if (section === "loyalty-tiers") {
    content = (
      <>
        <PageHeader
          eyebrow="FIDELIDAD / NIVELES"
          title="Una experiencia que evoluciona."
          description="Criterios, multiplicadores y beneficios definidos por tu negocio."
        />
        <div className="tier-grid">
          {tiers.map((tier, index) => (
            <section
              className={`tier-card ${index === 2 ? "tier-black" : ""}`}
              key={tier.name}
            >
              <div className="tier-top">
                <Gem size={24} strokeWidth={1.2} />
                <Pill tone="gold">Ejemplo activo</Pill>
              </div>
              <p className="eyebrow">ESCOBARE LUX</p>
              <h2>{tier.name}</h2>
              <div className="tier-number">
                {number(tier.minimum)}
                <span>puntos de calificación · ejemplo</span>
              </div>
              <div className="tier-details">
                <p>
                  <Check size={14} /> Multiplicador ×{tier.multiplier}
                </p>
                <p>
                  <Check size={14} /> {tier.benefit}
                </p>
                <p>
                  <Check size={14} /> {tier.members} clientes ilustrativos
                </p>
              </div>
              <Button
                variant="secondary"
                onClick={() =>
                  setDraft({
                    title: `Nivel ${tier.name}`,
                    kind: "tier",
                    index,
                    fields: [
                      {
                        name: "minimum",
                        label: "Mínimo de puntos de ejemplo",
                        value: tier.minimum,
                        type: "number",
                        min: 0,
                      },
                      {
                        name: "multiplier",
                        label: "Multiplicador",
                        value: tier.multiplier,
                        type: "number",
                        min: 1,
                        max: 10,
                      },
                      {
                        name: "benefit",
                        label: "Beneficios",
                        value: tier.benefit,
                        type: "textarea",
                      },
                    ],
                  })
                }
              >
                Editar ejemplo <ArrowUpRight size={14} />
              </Button>
            </section>
          ))}
        </div>
        <SampleNote>
          Umbrales ilustrativos y editables. No son reglas de producción.
        </SampleNote>
      </>
    );
  } else if (section === "referrals") {
    const rows = referrals.filter((row) =>
      row.join(" ").toLowerCase().includes(query.toLowerCase()),
    );
    content = (
      <>
        <PageHeader
          eyebrow="REFERIDOS"
          title="Una recomendación vale más."
          description="Del código compartido al primer viaje elegible."
          actions={
            <ExportButton
              name="referidos"
              headers={["Código", "Referrer", "Referido", "Etapa", "Premio"]}
              rows={rows}
            />
          }
        />
        <MetricStrip
          items={[
            {
              label: "Invitaciones de ejemplo",
              value: "3",
              detail: "Relaciones sintéticas",
            },
            {
              label: "Primer Trip completado",
              value: "1",
              detail: "Elegibilidad por validar",
            },
            {
              label: "Recompensa",
              value: "250",
              detail: "Puntos configurables",
            },
            {
              label: "Premio",
              value: "Una vez",
              detail: "Por primer Trip elegible",
            },
          ]}
        />
        <section className="panel">
          <div className="table-toolbar">
            <SearchField
              value={query}
              onChange={setQuery}
              placeholder="Buscar código o cliente"
            />
            <Pill tone="gold">Referidos de ejemplo</Pill>
          </div>
          <div className="table-scroll">
            <table>
              <caption className="sr-only">Referidos sintéticos</caption>
              <thead>
                <tr>
                  {[
                    "Código",
                    "Referrer",
                    "Referido",
                    "Etapa",
                    "Recompensa",
                  ].map((label) => (
                    <th key={label}>{label}</th>
                  ))}
                </tr>
              </thead>
              <tbody>
                {rows.map((row) => (
                  <tr key={row[0]}>
                    {row.map((cell, index) => (
                      <td key={index}>{cell}</td>
                    ))}
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          {!rows.length && <Empty />}
        </section>
        <SampleNote>
          El backend validará registro, primer Trip y recompensa idempotente. No
          se emiten puntos.
        </SampleNote>
      </>
    );
  } else if (section === "promotions") {
    content = (
      <>
        <PageHeader
          eyebrow="PROMOCIONES"
          title="El momento perfecto."
          description="Beneficios relevantes para cada segmento."
          actions={
            <Button
              onClick={() =>
                setDraft({
                  title: "Promoción de ejemplo",
                  kind: "promotion",
                  fields: [
                    { name: "title", label: "Nombre" },
                    {
                      name: "description",
                      label: "Descripción",
                      type: "textarea",
                    },
                    {
                      name: "discount",
                      label: "Descuento %",
                      type: "number",
                      min: 0,
                      max: 100,
                      value: 10,
                    },
                    {
                      name: "segment",
                      label: "Segmento",
                      options: [
                        "Todos los clientes",
                        "Nuevos clientes",
                        "Miembros",
                        "Nivel Black",
                      ],
                    },
                    { name: "start", label: "Inicio", type: "date" },
                    { name: "end", label: "Fin", type: "date" },
                  ],
                })
              }
            >
              <Plus size={15} /> Crear borrador
            </Button>
          }
        />
        <div className="offer-grid">
          {offers.map((offer, index) => (
            <section className="offer-card" key={`${offer.title}-${index}`}>
              <div className="offer-top">
                <Pill tone="gold">Ejemplo · borrador local</Pill>
                <span>{String(index + 1).padStart(2, "0")}</span>
              </div>
              <p className="eyebrow">BENEFICIO DE EJEMPLO</p>
              <h2>{offer.title}</h2>
              <p>{offer.description}</p>
              <div className="offer-bottom">
                <strong>
                  {offer.discount}
                  <span>%</span>
                </strong>
                <div>
                  <span>DESCUENTO ILUSTRATIVO</span>
                  <p>{offer.segment}</p>
                </div>
              </div>
            </section>
          ))}
        </div>
        <SampleNote>
          La elegibilidad, límites y publicación reales requieren el backend.
        </SampleNote>
      </>
    );
  } else {
    const rows = coupons.filter((coupon) =>
      coupon.code.toLowerCase().includes(query.toLowerCase()),
    );
    const fields: DraftField[] = [
      { name: "code", label: "Código", value: "DEMO-NEW" },
      { name: "type", label: "Tipo", options: ["Porcentaje", "Fijo USD"] },
      {
        name: "value",
        label: "Valor de descuento",
        value: 10,
        type: "number",
        min: 0,
        max: 100,
      },
      {
        name: "limit",
        label: "Límite total",
        value: 100,
        type: "number",
        min: 1,
      },
      {
        name: "perCustomer",
        label: "Límite por cliente",
        value: 1,
        type: "number",
        min: 1,
      },
      {
        name: "minimum",
        label: "Gasto mínimo USD",
        value: 100,
        type: "number",
        min: 0,
      },
      {
        name: "maximum",
        label: "Descuento máximo USD",
        value: 25,
        type: "number",
        min: 0,
      },
      {
        name: "service",
        label: "Servicio",
        options: [
          "Todos",
          "Airport transfer",
          "Point to point",
          "Hourly service",
        ],
      },
      {
        name: "segment",
        label: "Segmento",
        options: [
          "Todos los clientes",
          "Nuevos clientes",
          "Miembros",
          "Nivel Black",
        ],
      },
      { name: "start", label: "Inicio", type: "date" },
      { name: "end", label: "Fin", type: "date" },
    ];
    content = (
      <>
        <PageHeader
          eyebrow="CUPONES"
          title="Un beneficio, bien definido."
          description="Límites, vigencia y condiciones de cada código."
          actions={
            <Button
              onClick={() =>
                setDraft({ title: "Cupón de ejemplo", kind: "coupon", fields })
              }
            >
              <Plus size={15} /> Crear borrador
            </Button>
          }
        />
        <section className="panel">
          <div className="table-toolbar">
            <SearchField
              value={query}
              onChange={setQuery}
              placeholder="Buscar código de cupón"
            />
            <Pill tone="gold">USD · ejemplos</Pill>
          </div>
          <div className="table-scroll">
            <table>
              <caption className="sr-only">Cupones sintéticos</caption>
              <thead>
                <tr>
                  <th>Código</th>
                  <th>Beneficio</th>
                  <th>Usos</th>
                  <th>Segmento</th>
                  <th>Estado</th>
                </tr>
              </thead>
              <tbody>
                {rows.map((coupon, index) => (
                  <tr key={`${coupon.code}-${index}`}>
                    <td className="code-cell">{coupon.code}</td>
                    <td>
                      {coupon.type === "Porcentaje"
                        ? `${coupon.value}%`
                        : money(coupon.value * 100)}
                    </td>
                    <td>
                      <div className="usage-progress">
                        <span>
                          {coupon.uses} / {coupon.limit}
                        </span>
                        <progress value={coupon.uses} max={coupon.limit} />
                      </div>
                    </td>
                    <td>{coupon.segment}</td>
                    <td>
                      <Pill tone="gold">Ejemplo</Pill>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          {!rows.length && <Empty />}
        </section>
        <SampleNote>
          No se valida ni redime ningún cupón real. La elegibilidad y
          concurrencia se resuelven en servidor.
        </SampleNote>
      </>
    );
  }
  return (
    <>
      {content}
      {notice && (
        <p className="draft-notice" role="status">
          {notice}
        </p>
      )}
      {draft && (
        <DraftEditor
          title={draft.title}
          fields={draft.fields}
          onClose={() => setDraft(null)}
          onDraft={applyDraft}
        />
      )}
    </>
  );
}
