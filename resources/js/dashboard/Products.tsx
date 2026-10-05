import { useState } from "react";
import { Clock3, Plane, Plus, ArrowUpRight, Crown } from "lucide-react";
import DraftEditor, { type DraftField } from "./DraftEditor";
import {
  Button,
  Empty,
  ExportButton,
  PageHeader,
  Pill,
  SampleNote,
  SearchField,
} from "./primitives";
import { money } from "./sample-data";

type Product = {
  name: string;
  kind: "Membresía" | "Paquete";
  price: number;
  units: number;
  unit: string;
  interval: string;
  benefit: string;
};
const initialProducts: Product[] = [
  {
    name: "The Executive",
    kind: "Membresía",
    price: 24900,
    units: 2,
    unit: "beneficios incluidos",
    interval: "Mensual",
    benefit: "Atención preferente · ventajas configurables",
  },
  {
    name: "The Black Collection",
    kind: "Membresía",
    price: 249000,
    units: 12,
    unit: "beneficios incluidos",
    interval: "Anual",
    benefit: "Experiencias exclusivas · ventajas configurables",
  },
  {
    name: "Airport Collection",
    kind: "Paquete",
    price: 110000,
    units: 5,
    unit: "traslados al aeropuerto",
    interval: "180 días",
    benefit: "Transfers elegibles · uso según condiciones",
  },
  {
    name: "Time, Elevated",
    kind: "Paquete",
    price: 145000,
    units: 10,
    unit: "horas de servicio",
    interval: "90 días",
    benefit: "Servicio por hora · uso según condiciones",
  },
];
const subscriptions = [
  [
    "Isabella Morgan",
    "The Black Collection",
    "Activo",
    "05 nov 2026",
    "$2,490 / año",
  ],
  ["Alejandro Rivera", "The Executive", "Activo", "12 oct 2026", "$249 / mes"],
  [
    "Sofia Laurent",
    "The Executive",
    "Past due · ejemplo",
    "02 oct 2026",
    "$249 / mes",
  ],
  [
    "Olivia Chen",
    "The Black Collection",
    "Activo",
    "21 ene 2027",
    "$2,490 / año",
  ],
];
const usage = [
  {
    customer: "Isabella Morgan",
    package: "Airport Collection",
    used: 2,
    total: 5,
    unit: "traslados",
    expiry: "18 feb 2027",
  },
  {
    customer: "Alejandro Rivera",
    package: "Time, Elevated",
    used: 6,
    total: 10,
    unit: "horas",
    expiry: "12 dic 2026",
  },
  {
    customer: "Olivia Chen",
    package: "Airport Collection",
    used: 4,
    total: 5,
    unit: "traslados",
    expiry: "08 ene 2027",
  },
];

export default function Products() {
  const [products, setProducts] = useState(initialProducts);
  const [tab, setTab] = useState("Catálogo");
  const [kind, setKind] = useState("Todos");
  const [query, setQuery] = useState("");
  const [editing, setEditing] = useState<{
    index?: number;
    product?: Product;
  } | null>(null);
  const [notice, setNotice] = useState("");
  const filtered = products.filter(
    (product) =>
      (kind === "Todos" || product.kind === kind) &&
      product.name.toLowerCase().includes(query.toLowerCase()),
  );
  const fields: DraftField[] = [
    { name: "name", label: "Nombre", value: editing?.product?.name },
    {
      name: "kind",
      label: "Tipo de producto",
      value: editing?.product?.kind ?? "Paquete",
      options: ["Membresía", "Paquete"],
    },
    {
      name: "price",
      label: "Precio de ejemplo USD",
      value: (editing?.product?.price ?? 10000) / 100,
      type: "number",
      min: 0,
    },
    {
      name: "interval",
      label: "Periodicidad o vigencia",
      value: editing?.product?.interval ?? "180 días",
    },
    {
      name: "units",
      label: "Cantidad de derechos / unidades",
      value: editing?.product?.units ?? 5,
      type: "number",
      min: 1,
    },
    {
      name: "unit",
      label: "Unidad de uso",
      value: editing?.product?.unit ?? "traslados al aeropuerto",
    },
    {
      name: "benefit",
      label: "Beneficios y condiciones",
      value: editing?.product?.benefit,
      type: "textarea",
    },
  ];
  return (
    <>
      <PageHeader
        eyebrow="MEMBRESÍAS & PAQUETES"
        title="Más que un viaje."
        description="Un catálogo flexible de beneficios, tiempo y experiencias."
        actions={
          <Button onClick={() => setEditing({})}>
            <Plus size={15} /> Producto de ejemplo
          </Button>
        }
      />
      <div className="section-tabs" aria-label="Vistas de productos">
        {["Catálogo", "Membresías", "Utilización"].map((label) => (
          <button
            key={label}
            aria-pressed={tab === label}
            className={tab === label ? "selected" : ""}
            onClick={() => {
              setTab(label);
              setQuery("");
            }}
          >
            {label}
          </button>
        ))}
      </div>
      {tab === "Catálogo" ? (
        <>
          <div className="catalog-toolbar">
            <div className="segmented" aria-label="Tipo de producto">
              {["Todos", "Membresía", "Paquete"].map((label) => (
                <button
                  key={label}
                  className={kind === label ? "selected" : ""}
                  aria-pressed={kind === label}
                  onClick={() => setKind(label)}
                >
                  {label === "Membresía"
                    ? "Membresías"
                    : label === "Paquete"
                      ? "Paquetes"
                      : label}
                </button>
              ))}
            </div>
            <SearchField
              value={query}
              onChange={setQuery}
              placeholder="Buscar producto de ejemplo"
            />
          </div>
          <div className="product-grid">
            {filtered.map((product) => (
              <section className="product-card" key={product.name}>
                <div className="product-card-top">
                  {product.kind === "Membresía" ? (
                    <Crown size={25} strokeWidth={1.2} />
                  ) : product.unit.includes("horas") ? (
                    <Clock3 size={25} strokeWidth={1.2} />
                  ) : (
                    <Plane size={25} strokeWidth={1.2} />
                  )}
                  <Pill tone="gold">{product.kind} · ejemplo</Pill>
                </div>
                <h2>{product.name}</h2>
                <p>{product.benefit}</p>
                <div className="product-price">
                  {money(product.price)}
                  <span>USD · {product.interval}</span>
                </div>
                <div className="product-entitlement">
                  <strong>{product.units}</strong>
                  <span>{product.unit}</span>
                </div>
                <Button
                  variant="secondary"
                  onClick={() =>
                    setEditing({ index: products.indexOf(product), product })
                  }
                >
                  Editar borrador <ArrowUpRight size={14} />
                </Button>
              </section>
            ))}
          </div>
          {!filtered.length && <Empty />}
        </>
      ) : tab === "Membresías" ? (
        <section className="panel">
          <div className="table-toolbar">
            <SearchField
              value={query}
              onChange={setQuery}
              placeholder="Buscar miembro o producto"
            />
            <Pill tone="gold">Estados ilustrativos</Pill>
          </div>
          <div className="table-scroll">
            <table>
              <caption className="sr-only">Membresías sintéticas</caption>
              <thead>
                <tr>
                  {[
                    "Cliente",
                    "Membresía",
                    "Estado",
                    "Renovación",
                    "Precio de ejemplo",
                  ].map((label) => (
                    <th key={label}>{label}</th>
                  ))}
                </tr>
              </thead>
              <tbody>
                {subscriptions
                  .filter((row) =>
                    row.join(" ").toLowerCase().includes(query.toLowerCase()),
                  )
                  .map((row) => (
                    <tr key={row[0]}>
                      {row.map((cell, index) => (
                        <td key={index}>
                          {index === 2 ? (
                            <Pill tone={cell === "Activo" ? "green" : "amber"}>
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
          {!subscriptions.some((row) =>
            row.join(" ").toLowerCase().includes(query.toLowerCase()),
          ) && <Empty />}
        </section>
      ) : (
        <section className="panel">
          <div className="table-toolbar">
            <SearchField
              value={query}
              onChange={setQuery}
              placeholder="Buscar cliente o paquete"
            />
            <ExportButton
              name="utilizacion"
              headers={["Cliente", "Paquete", "Usadas", "Incluidas", "Unidad"]}
              rows={usage
                .filter((row) =>
                  `${row.customer} ${row.package}`
                    .toLowerCase()
                    .includes(query.toLowerCase()),
                )
                .map((row) => [
                  row.customer,
                  row.package,
                  row.used,
                  row.total,
                  row.unit,
                ])}
            />
          </div>
          <div className="table-scroll">
            <table>
              <caption className="sr-only">Uso sintético de paquetes</caption>
              <thead>
                <tr>
                  <th>Cliente</th>
                  <th>Paquete</th>
                  <th>Uso</th>
                  <th>Disponibles</th>
                  <th>Vencimiento</th>
                </tr>
              </thead>
              <tbody>
                {usage
                  .filter((row) =>
                    `${row.customer} ${row.package}`
                      .toLowerCase()
                      .includes(query.toLowerCase()),
                  )
                  .map((row) => (
                    <tr key={row.customer}>
                      <td>{row.customer}</td>
                      <td>{row.package}</td>
                      <td>
                        <div className="usage-progress">
                          <span>
                            {row.used} / {row.total} {row.unit}
                          </span>
                          <progress value={row.used} max={row.total} />
                        </div>
                      </td>
                      <td>
                        {row.total - row.used} {row.unit}
                      </td>
                      <td>{row.expiry}</td>
                    </tr>
                  ))}
              </tbody>
            </table>
          </div>
          {!usage.some((row) =>
            `${row.customer} ${row.package}`
              .toLowerCase()
              .includes(query.toLowerCase()),
          ) && <Empty />}
        </section>
      )}
      <SampleNote>
        Precios, planes, estados y derechos son ejemplos configurables. No se
        vende, factura ni consume ninguna unidad real. La suscripción real
        dependerá de Stripe Billing.
      </SampleNote>
      {notice && (
        <p className="draft-notice" role="status">
          {notice}
        </p>
      )}
      {editing && (
        <DraftEditor
          title={
            editing.product
              ? "Editar producto de ejemplo"
              : "Nuevo producto de ejemplo"
          }
          fields={fields}
          onClose={() => setEditing(null)}
          onDraft={(values) => {
            const product: Product = {
              name: values.name,
              kind: values.kind as Product["kind"],
              price: Math.round(Number(values.price) * 100),
              units: Number(values.units),
              unit: values.unit,
              interval: values.interval,
              benefit: values.benefit,
            };
            setProducts((current) =>
              editing.index === undefined
                ? [...current, product]
                : current.map((item, index) =>
                    index === editing.index ? product : item,
                  ),
            );
            setNotice(
              "Catálogo de ejemplo actualizado en esta página. El borrador se descarta al recargar.",
            );
          }}
        />
      )}
    </>
  );
}
