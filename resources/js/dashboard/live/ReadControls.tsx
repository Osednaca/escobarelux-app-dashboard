import { useEffect, useState, type FormEvent } from "react";
import { router, usePage } from "@inertiajs/react";
import { ArrowRight, Search, X } from "lucide-react";
import { Button } from "../primitives";
import type { PageMeta, ReadFilters } from "./types";

function params(
  filters: ReadFilters,
  page: number,
  perPage: number,
  extraQuery: Record<string, string> = {},
) {
  return Object.fromEntries(
    Object.entries({
      ...extraQuery,
      ...filters,
      page,
      per_page: perPage,
    }).filter(([, value]) => value !== null && value !== ""),
  );
}

export function ReadControls({
  section,
  filters,
  pagination,
  endpoint = `/admin/${section}`,
  extraQuery = {},
}: {
  section: "customers" | "trips";
  filters: ReadFilters;
  pagination: PageMeta;
  endpoint?: string;
  extraQuery?: Record<string, string>;
}) {
  const [draft, setDraft] = useState(filters);
  const [size, setSize] = useState(pagination.perPage);
  const [processing, setProcessing] = useState(false);
  const { errors = {} } = usePage<{ errors: Record<string, string> }>().props;
  useEffect(() => {
    setDraft(filters);
    setSize(pagination.perPage);
  }, [filters, pagination.perPage]);

  const visit = (next: ReadFilters, perPage: number) => {
    router.get(endpoint, params(next, 1, perPage, extraQuery), {
      preserveState: true,
      preserveScroll: true,
      onStart: () => setProcessing(true),
      onFinish: () => setProcessing(false),
    });
  };
  const submit = (event: FormEvent) => {
    event.preventDefault();
    visit(draft, size);
  };
  const update = (field: keyof ReadFilters, value: string) =>
    setDraft((current) => ({ ...current, [field]: value }));

  return (
    <form
      className="live-filters"
      onSubmit={submit}
      aria-label="Filtros de consulta"
      aria-busy={processing}
    >
      <label className="form-field live-search">
        <span>
          {section === "customers" ? "Buscar cliente" : "Buscar reserva"}
        </span>
        <span className="live-search-input">
          <Search size={16} aria-hidden="true" />
          <input
            name="q"
            type="search"
            maxLength={100}
            value={draft.q}
            onChange={(event) => update("q", event.target.value)}
            placeholder={
              section === "customers"
                ? "Nombre, email o teléfono"
                : "Referencia, cliente o ruta"
            }
          />
        </span>
      </label>
      {section === "trips" && (
        <>
          <label className="form-field">
            <span>Desde · Los Angeles</span>
            <input
              name="from"
              type="date"
              value={draft.from ?? ""}
              required={Boolean(draft.to)}
              onChange={(event) => update("from", event.target.value)}
            />
          </label>
          <label className="form-field">
            <span>Hasta · Los Angeles</span>
            <input
              name="to"
              type="date"
              value={draft.to ?? ""}
              required={Boolean(draft.from)}
              min={draft.from || undefined}
              onChange={(event) => update("to", event.target.value)}
            />
          </label>
          <label className="form-field">
            <span>Estado del viaje</span>
            <select
              name="status"
              value={draft.status ?? ""}
              onChange={(event) => update("status", event.target.value)}
            >
              <option value="">Todos los estados</option>
              <option value="scheduled">Programado</option>
              <option value="on_my_way">En camino</option>
              <option value="on_location">En el lugar</option>
              <option value="passenger_on_board">Con pasajero</option>
              <option value="trip_complete">Finalizado</option>
              <option value="document_uploaded">Documento cargado</option>
            </select>
          </label>
          <label className="form-field">
            <span>Origen</span>
            <select
              name="source"
              value={draft.source ?? ""}
              onChange={(event) => update("source", event.target.value)}
            >
              <option value="">Todos los orígenes</option>
              <option value="dispatch">Dispatch</option>
              <option value="driver">Conductor</option>
              <option value="admin">Administración</option>
              <option value="mobile_app">App móvil</option>
              <option value="moovs">Moovs</option>
              <option value="api">API</option>
            </select>
          </label>
        </>
      )}
      <label className="form-field live-page-size">
        <span>Por página</span>
        <select
          name="per_page"
          value={size}
          onChange={(event) => setSize(Number(event.target.value))}
        >
          {[25, 50, 100].map((value) => (
            <option key={value}>{value}</option>
          ))}
        </select>
      </label>
      <div className="live-filter-actions">
        <Button type="submit" disabled={processing}>
          {processing ? "Consultando..." : "Aplicar filtros"}
        </Button>
        <Button
          type="button"
          variant="ghost"
          disabled={processing}
          onClick={() =>
            visit(
              { q: "", from: null, to: null, status: null, source: null },
              25,
            )
          }
        >
          <X size={14} /> Restablecer
        </Button>
      </div>
      {Object.keys(errors).length > 0 && (
        <div className="live-filter-errors" role="alert">
          {Object.entries(errors).map(([key, value]) => (
            <p key={key}>{value}</p>
          ))}
        </div>
      )}
    </form>
  );
}

export function ServerPagination({
  section,
  filters,
  pagination,
  endpoint = `/admin/${section}`,
  extraQuery = {},
}: {
  section: "customers" | "trips";
  filters: ReadFilters;
  pagination: PageMeta;
  endpoint?: string;
  extraQuery?: Record<string, string>;
}) {
  const visit = (page: number) =>
    router.get(
      endpoint,
      params(filters, page, pagination.perPage, extraQuery),
      { preserveState: true, preserveScroll: true },
    );
  return (
    <nav className="pagination" aria-label="Paginación de resultados">
      <span>{pagination.total.toLocaleString("es-US")} resultados</span>
      <div>
        <Button
          variant="ghost"
          disabled={pagination.page <= 1}
          onClick={() => visit(pagination.page - 1)}
        >
          Anterior
        </Button>
        <span aria-live="polite">
          {pagination.page} / {Math.max(1, pagination.lastPage)}
        </span>
        <Button
          variant="ghost"
          disabled={pagination.page >= pagination.lastPage}
          onClick={() => visit(pagination.page + 1)}
        >
          Siguiente <ArrowRight size={14} />
        </Button>
      </div>
    </nav>
  );
}
