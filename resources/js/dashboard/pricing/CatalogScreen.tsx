import { useMemo, useState, type FormEvent } from "react";
import { router } from "@inertiajs/react";
import { ArrowLeftRight, Pencil, Plus } from "lucide-react";
import { Button, Dialog, Empty, Field, Pill } from "../primitives";
import {
  dollarInput,
  minorInput,
  money,
  pricingRequest,
  requestErrors,
} from "./requests";
import {
  catalogKey,
  serviceNames,
  type PricingCatalog,
  type PricingRecord,
  type PricingResource,
} from "./types";

type Resource = Exclude<PricingResource, "simulator">;
type Draft = Record<string, string | boolean>;

function initialDraft(resource: Resource, row?: PricingRecord): Draft {
  return {
    name: row?.name ?? "",
    description: row?.description ?? "",
    slug: row?.slug ?? "point_to_point",
    sort_order: String(row?.sort_order ?? 0),
    category: row?.category ?? "",
    is_active: row?.is_active ?? false,
    price_per_mile_minor: dollarInput(row?.price_per_mile_minor),
    minimum_trip_minor: dollarInput(row?.minimum_trip_minor ?? 0),
    price_per_hour_minor: dollarInput(row?.price_per_hour_minor),
    minimum_hours: String(row?.minimum_hours ?? 1),
    min_miles: row?.min_miles ?? "0",
    max_miles: row?.max_miles ?? "",
    calculation_type: row?.calculation_type ?? "fixed",
    price_minor: dollarInput(row?.price_minor),
    zip_codes: row?.zip_codes?.join("\n") ?? "",
    origin_zone_id: String(row?.origin_zone_id ?? ""),
    destination_zone_id: String(row?.destination_zone_id ?? ""),
    fixed_price_minor: dollarInput(row?.fixed_price_minor),
  };
}

function payload(
  resource: Resource,
  draft: Draft,
  existing: boolean,
): Record<string, unknown> {
  const text = (key: string) => String(draft[key] ?? "").trim();
  const active = { is_active: draft.is_active === true };
  switch (resource) {
    case "service-types":
      return {
        ...active,
        ...(!existing ? { slug: text("slug") } : {}),
        name: text("name"),
        description: text("description") || null,
        sort_order: Number(text("sort_order")),
      };
    case "vehicle-rates":
      return {
        ...active,
        category: text("category"),
        price_per_mile_minor: minorInput(text("price_per_mile_minor"), true),
        minimum_trip_minor: minorInput(text("minimum_trip_minor")),
        price_per_hour_minor: minorInput(text("price_per_hour_minor"), true),
        minimum_hours: Number(text("minimum_hours")),
        currency: "USD",
      };
    case "distance-pricing":
      return {
        ...active,
        category: text("category"),
        min_miles: text("min_miles"),
        max_miles: text("max_miles") || null,
        calculation_type: text("calculation_type"),
        price_minor: minorInput(text("price_minor")),
      };
    case "zones":
      return {
        ...active,
        name: text("name"),
        description: text("description") || null,
        zip_codes: text("zip_codes"),
      };
    case "zone-pricing":
      return {
        ...active,
        category: text("category"),
        origin_zone_id: Number(text("origin_zone_id")),
        destination_zone_id: Number(text("destination_zone_id")),
        fixed_price_minor: minorInput(text("fixed_price_minor")),
      };
  }
}

function title(
  resource: Resource,
  row: PricingRecord,
  catalog: PricingCatalog,
): string {
  const zone = (id?: number) =>
    catalog.zones.find((item) => item.id === id)?.name ?? "Zona no disponible";
  if (resource === "zone-pricing")
    return `${zone(row.origin_zone_id)} ↔ ${zone(row.destination_zone_id)}`;
  if (resource === "distance-pricing")
    return `${row.min_miles} – ${row.max_miles ?? "sin límite"} mi`;
  return row.name ?? row.category ?? "Tarifa";
}

export default function PricingCatalogScreen({
  resource,
  catalog,
}: {
  resource: Resource;
  catalog: PricingCatalog;
}) {
  const [editing, setEditing] = useState<PricingRecord | "new" | null>(null);
  const [notice, setNotice] = useState("");
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [busy, setBusy] = useState(false);
  const [draft, setDraft] = useState<Draft>(() => initialDraft(resource));
  const [search, setSearch] = useState("");
  const [category, setCategory] = useState("");
  const [zoneFilter, setZoneFilter] = useState("");
  const [status, setStatus] = useState("");
  const allRows = catalog[catalogKey[resource]];
  const rows = useMemo(
    () =>
      allRows.filter(
        (row) =>
          (!category || row.category === category) &&
          (!zoneFilter ||
            String(row.origin_zone_id) === zoneFilter ||
            String(row.destination_zone_id) === zoneFilter) &&
          (!status || row.is_active === (status === "active")) &&
          `${title(resource, row, catalog)} ${row.category ?? ""} ${row.zip_codes?.join(" ") ?? ""}`
            .toLocaleLowerCase()
            .includes(search.toLocaleLowerCase()),
      ),
    [allRows, category, zoneFilter, status, search, resource, catalog],
  );
  const canCreate =
    resource !== "service-types" ||
    Object.keys(serviceNames).some(
      (slug) => !catalog.service_types.some((row) => row.slug === slug),
    );
  const open = (row?: PricingRecord) => {
    const values = initialDraft(resource, row);
    if (!row) {
      values.category = catalog.categories[0] ?? "";
      values.slug =
        Object.keys(serviceNames).find(
          (slug) => !catalog.service_types.some((item) => item.slug === slug),
        ) ?? "point_to_point";
      values.name =
        resource === "service-types" ? serviceNames[String(values.slug)] : "";
    }
    setDraft(values);
    setErrors({});
    setEditing(row ?? "new");
  };
  const save = async (event: FormEvent) => {
    event.preventDefault();
    if (busy || editing === null) return;
    setErrors({});
    setNotice("");
    let body: Record<string, unknown>;
    try {
      body = payload(resource, draft, editing !== "new");
    } catch (error) {
      setErrors({ general: (error as Error).message });
      return;
    }
    setBusy(true);
    try {
      await pricingRequest(
        editing === "new" ? "post" : "put",
        `/admin/pricing/${resource}${editing === "new" ? "" : `/${editing.id}`}`,
        body,
      );
      setEditing(null);
      setNotice(
        "Configuración guardada. Las cotizaciones ya aceptadas conservan su precio.",
      );
      router.reload({ only: ["catalog"] });
    } catch (error) {
      setErrors(requestErrors(error));
    } finally {
      setBusy(false);
    }
  };
  const deactivate = async (row: PricingRecord) => {
    if (busy) return;
    setBusy(true);
    setErrors({});
    setNotice("");
    try {
      await pricingRequest("delete", `/admin/pricing/${resource}/${row.id}`);
      setNotice(
        "Registro desactivado. El historial y las cotizaciones aceptadas se conservan.",
      );
      router.reload({ only: ["catalog"] });
    } catch (error) {
      setErrors(requestErrors(error));
    } finally {
      setBusy(false);
    }
  };
  const set = (name: string, value: string | boolean) =>
    setDraft((current) => ({ ...current, [name]: value }));
  const input = (
    name: string,
    label: string,
    options: {
      type?: string;
      hint?: string;
      required?: boolean;
      min?: number;
      max?: number;
    } = {},
  ) => (
    <Field label={label} hint={errors[name] ?? options.hint}>
      <input
        type={options.type ?? "text"}
        inputMode={name.endsWith("_minor") ? "decimal" : undefined}
        value={String(draft[name])}
        onChange={(event) => set(name, event.target.value)}
        required={options.required ?? true}
        min={options.min}
        max={options.max}
        aria-invalid={Boolean(errors[name])}
      />
    </Field>
  );
  const selectCategory = (
    <Field label="Categoría">
      <select
        value={String(draft.category)}
        onChange={(event) => set("category", event.target.value)}
        required
      >
        <option value="" disabled>
          Selecciona una categoría
        </option>
        {catalog.categories.map((item) => (
          <option key={item}>{item}</option>
        ))}
      </select>
    </Field>
  );
  const zoneSelect = (name: string, label: string) => (
    <Field label={label} hint={errors[name]}>
      <select
        value={String(draft[name])}
        onChange={(event) => set(name, event.target.value)}
        required
      >
        <option value="">Selecciona una zona</option>
        {catalog.zones.map((zone) => (
          <option key={zone.id} value={zone.id}>
            {zone.name}
            {!zone.is_active ? " · Inactiva" : ""}
          </option>
        ))}
      </select>
    </Field>
  );

  return (
    <>
      <div className="pricing-toolbar">
        <div>
          <span className="eyebrow">CONFIGURACIÓN COMERCIAL</span>
          <p>{allRows.length} registros · Cambios auditados</p>
        </div>
        {canCreate && (
          <Button onClick={() => open()}>
            <Plus size={15} />
            {resource === "zones"
              ? "Nueva zona"
              : resource === "service-types"
                ? "Añadir servicio"
                : "Nueva tarifa"}
          </Button>
        )}
      </div>
      {notice && (
        <p className="draft-notice" role="status">
          {notice}
        </p>
      )}
      {editing === null && Object.values(errors).length > 0 && (
        <div className="pricing-errors" role="alert">
          {Object.values(errors).map((error) => (
            <p key={error}>{error}</p>
          ))}
        </div>
      )}
      <div className="pricing-filters">
        <Field label={resource === "zones" ? "Buscar zona o ZIP" : "Buscar"}>
          <input
            type="search"
            value={search}
            onChange={(event) => setSearch(event.target.value)}
            placeholder={
              resource === "zones"
                ? "Nombre o código postal"
                : "Nombre o categoría"
            }
          />
        </Field>
        {["vehicle-rates", "distance-pricing", "zone-pricing"].includes(
          resource,
        ) && (
          <Field label="Categoría">
            <select
              value={category}
              onChange={(event) => setCategory(event.target.value)}
            >
              <option value="">Todas las categorías</option>
              {catalog.categories.map((item) => (
                <option key={item}>{item}</option>
              ))}
            </select>
          </Field>
        )}
        {resource === "zone-pricing" && (
          <Field label="Zona">
            <select
              value={zoneFilter}
              onChange={(event) => setZoneFilter(event.target.value)}
            >
              <option value="">Todas las zonas</option>
              {catalog.zones.map((zone) => (
                <option key={zone.id} value={zone.id}>
                  {zone.name}
                </option>
              ))}
            </select>
          </Field>
        )}
        <Field label="Estado">
          <select
            value={status}
            onChange={(event) => setStatus(event.target.value)}
          >
            <option value="">Todos</option>
            <option value="active">Activos</option>
            <option value="inactive">Inactivos</option>
          </select>
        </Field>
      </div>
      <section className="panel pricing-records">
        {!rows.length ? (
          <Empty
            title={
              allRows.length
                ? "Sin coincidencias"
                : "Configura tu primera tarifa"
            }
            description={
              allRows.length
                ? "Prueba otra búsqueda o cambia los filtros."
                : "No hay precios de producción precargados. Añade únicamente las tarifas aprobadas por Escobare Lux."
            }
          />
        ) : (
          <div className="table-scroll">
            <table>
              <thead>
                <tr>
                  <th>
                    {resource === "zone-pricing"
                      ? "Recorrido bidireccional"
                      : resource === "distance-pricing"
                        ? "Distancia"
                        : resource === "zones"
                          ? "Zona"
                          : "Servicio / categoría"}
                  </th>
                  <th>
                    {resource === "zones"
                      ? "Códigos ZIP"
                      : resource === "service-types"
                        ? "Descripción"
                        : "Tarifa"}
                  </th>
                  {resource === "vehicle-rates" && (
                    <>
                      <th>Mínimo por viaje</th>
                      <th>Por hora / mínimo</th>
                    </>
                  )}
                  {["zone-pricing", "distance-pricing"].includes(resource) && (
                    <th>Categoría</th>
                  )}
                  <th>Estado</th>
                  <th>
                    <span className="sr-only">Acciones</span>
                  </th>
                </tr>
              </thead>
              <tbody>
                {rows.map((row) => (
                  <tr key={row.id}>
                    <td>
                      <strong>{title(resource, row, catalog)}</strong>
                      {resource === "service-types" && (
                        <small className="pricing-cell-detail">
                          Orden: {row.sort_order}
                        </small>
                      )}
                    </td>
                    <td>
                      {resource === "service-types" ? (
                        row.description || "Sin descripción"
                      ) : resource === "zones" ? (
                        <>
                          <strong>{row.zip_codes?.length ?? 0} códigos</strong>
                          <small className="pricing-cell-detail">
                            {row.zip_codes?.slice(0, 7).join(", ")}
                            {(row.zip_codes?.length ?? 0) > 7 ? "…" : ""}
                          </small>
                        </>
                      ) : resource === "vehicle-rates" ? (
                        <>
                          {money(row.price_per_mile_minor)}
                          <small className="pricing-cell-detail">
                            por milla
                          </small>
                        </>
                      ) : resource === "zone-pricing" ? (
                        <>
                          {money(row.fixed_price_minor)}
                          <small className="pricing-cell-detail">
                            precio fijo · ambos sentidos
                          </small>
                        </>
                      ) : (
                        <>
                          {money(row.price_minor)}
                          <small className="pricing-cell-detail">
                            {row.calculation_type === "fixed"
                              ? "Precio fijo"
                              : "Por milla · distancia total"}
                          </small>
                        </>
                      )}
                    </td>
                    {resource === "vehicle-rates" && (
                      <>
                        <td>{money(row.minimum_trip_minor)}</td>
                        <td>
                          {money(row.price_per_hour_minor)}
                          <small className="pricing-cell-detail">
                            Mínimo {row.minimum_hours} h
                          </small>
                        </td>
                      </>
                    )}
                    {["zone-pricing", "distance-pricing"].includes(
                      resource,
                    ) && <td>{row.category}</td>}
                    <td>
                      <Pill tone={row.is_active ? "green" : "neutral"}>
                        {row.is_active ? "Activo" : "Inactivo"}
                      </Pill>
                    </td>
                    <td>
                      <div className="pricing-row-actions">
                        <Button
                          variant="ghost"
                          disabled={busy}
                          onClick={() => open(row)}
                          aria-label={`Editar ${title(resource, row, catalog)}`}
                        >
                          <Pencil size={14} /> Editar
                        </Button>
                        {row.is_active && (
                          <Button
                            variant="ghost"
                            disabled={busy}
                            onClick={() => void deactivate(row)}
                          >
                            Desactivar
                          </Button>
                        )}
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </section>
      <p className="pricing-footnote">
        {resource === "distance-pricing"
          ? "Cada límite superior está incluido. El siguiente rango excluye su límite inferior. Los rangos por milla se aplican sobre toda la distancia, sin acumular bloques."
          : resource === "zone-pricing"
            ? "El precio de zona reemplaza los rangos, la tarifa por milla y el mínimo de viaje. Una sola regla cubre ida y vuelta de forma independiente."
            : resource === "zones"
              ? "Un ZIP solo puede estar en una zona activa. Los códigos ZIP+4 se normalizan a cinco dígitos, conservando los ceros iniciales."
              : "Los cambios afectan a nuevas cotizaciones. Las solicitudes con un precio ya aceptado mantienen ese importe."}
      </p>
      {editing !== null && (
        <Dialog
          title={
            editing === "new"
              ? resource === "zones"
                ? "Nueva zona"
                : "Nueva configuración"
              : `Editar ${title(resource, editing, catalog)}`
          }
          eyebrow="Pricing · USD"
          wide
          onClose={() => {
            if (!busy) setEditing(null);
          }}
        >
          <form onSubmit={(event) => void save(event)} className="pricing-form">
            {Object.values(errors).length > 0 && (
              <div className="pricing-errors" role="alert" tabIndex={-1}>
                {Object.values(errors).map((error) => (
                  <p key={error}>{error}</p>
                ))}
              </div>
            )}
            <div className="form-grid">
              {resource === "service-types" && (
                <>
                  <Field label="Tipo de servicio">
                    <select
                      value={String(draft.slug)}
                      disabled={editing !== "new"}
                      onChange={(event) => {
                        set("slug", event.target.value);
                        set("name", serviceNames[event.target.value]);
                      }}
                    >
                      {Object.entries(serviceNames)
                        .filter(
                          ([slug]) =>
                            editing !== "new" ||
                            !catalog.service_types.some(
                              (row) => row.slug === slug,
                            ),
                        )
                        .map(([slug, name]) => (
                          <option value={slug} key={slug}>
                            {name}
                          </option>
                        ))}
                    </select>
                  </Field>
                  {input("name", "Nombre visible")}
                  {input("sort_order", "Orden", {
                    type: "number",
                    min: 0,
                    max: 10000,
                  })}
                </>
              )}
              {["vehicle-rates", "distance-pricing", "zone-pricing"].includes(
                resource,
              ) && selectCategory}
              {resource === "vehicle-rates" && (
                <>
                  {input("price_per_mile_minor", "USD por milla", {
                    required: false,
                    hint: "Vacío si no ofreces cálculo por milla.",
                  })}
                  {input("minimum_trip_minor", "Mínimo por viaje · USD")}
                  {input("price_per_hour_minor", "USD por hora", {
                    required: false,
                  })}
                  {input("minimum_hours", "Mínimo de horas", {
                    type: "number",
                    min: 1,
                    max: 24,
                  })}
                </>
              )}
              {resource === "distance-pricing" && (
                <>
                  {input("min_miles", "Desde · millas")}
                  {input("max_miles", "Hasta · millas", {
                    required: false,
                    hint: "Déjalo vacío para un rango sin límite.",
                  })}
                  <Field label="Modalidad">
                    <select
                      value={String(draft.calculation_type)}
                      onChange={(event) =>
                        set("calculation_type", event.target.value)
                      }
                    >
                      <option value="fixed">Precio fijo</option>
                      <option value="per_mile">
                        Precio por milla · distancia total
                      </option>
                    </select>
                  </Field>
                  {input(
                    "price_minor",
                    draft.calculation_type === "fixed"
                      ? "Precio fijo · USD"
                      : "USD por milla",
                  )}
                </>
              )}
              {resource === "zones" && (
                <>
                  {input("name", "Nombre de la zona")}
                  <Field
                    label="Códigos ZIP"
                    hint="Pega una lista separada por comas o saltos de línea."
                  >
                    <textarea
                      rows={6}
                      value={String(draft.zip_codes)}
                      onChange={(event) => set("zip_codes", event.target.value)}
                      required
                    />
                  </Field>
                </>
              )}
              {resource === "zone-pricing" && (
                <>
                  {zoneSelect("origin_zone_id", "Primera zona")}
                  {zoneSelect("destination_zone_id", "Segunda zona")}
                  {input("fixed_price_minor", "Precio fijo por trayecto · USD")}
                  <p className="pricing-direction">
                    <ArrowLeftRight size={18} /> La tarifa aplica en ambos
                    sentidos.
                  </p>
                </>
              )}
              {["service-types", "zones"].includes(resource) && (
                <Field label="Descripción" hint="Opcional">
                  <textarea
                    rows={3}
                    value={String(draft.description)}
                    onChange={(event) => set("description", event.target.value)}
                    maxLength={2000}
                  />
                </Field>
              )}
            </div>
            <label className="pricing-checkbox">
              <input
                type="checkbox"
                checked={draft.is_active === true}
                onChange={(event) => set("is_active", event.target.checked)}
              />{" "}
              Activo para nuevas cotizaciones
            </label>
            <div className="pricing-form-actions">
              <Button
                variant="secondary"
                type="button"
                disabled={busy}
                onClick={() => setEditing(null)}
              >
                Cancelar
              </Button>
              <Button type="submit" disabled={busy}>
                {busy ? "Guardando…" : "Guardar configuración"}
              </Button>
            </div>
          </form>
        </Dialog>
      )}
    </>
  );
}
