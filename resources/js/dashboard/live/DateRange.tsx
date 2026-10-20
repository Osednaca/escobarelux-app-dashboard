import { useEffect, useState, type FormEvent } from "react";
import { router, usePage } from "@inertiajs/react";
import { Button } from "../primitives";
import type { ReadFilters } from "./types";

export default function DateRange({
  filters,
  endpoint,
  extraQuery = {},
}: {
  filters: ReadFilters;
  endpoint: string;
  extraQuery?: Record<string, string>;
}) {
  const [from, setFrom] = useState(filters.from ?? "");
  const [to, setTo] = useState(filters.to ?? "");
  const [processing, setProcessing] = useState(false);
  const { errors = {} } = usePage<{ errors: Record<string, string> }>().props;
  useEffect(() => {
    setFrom(filters.from ?? "");
    setTo(filters.to ?? "");
  }, [filters.from, filters.to]);
  const submit = (event: FormEvent) => {
    event.preventDefault();
    const dates = from || to ? { from, to } : {};
    router.get(
      endpoint,
      { ...extraQuery, ...dates },
      {
        preserveState: true,
        preserveScroll: true,
        onStart: () => setProcessing(true),
        onFinish: () => setProcessing(false),
      },
    );
  };
  return (
    <form
      onSubmit={submit}
      className="live-date-range"
      aria-label="Período de consulta"
      aria-busy={processing}
    >
      <label className="form-field">
        <span>Desde · Los Angeles</span>
        <input
          type="date"
          name="from"
          value={from}
          required={Boolean(to)}
          onChange={(event) => setFrom(event.target.value)}
        />
      </label>
      <label className="form-field">
        <span>Hasta · Los Angeles</span>
        <input
          type="date"
          name="to"
          min={from || undefined}
          value={to}
          required={Boolean(from)}
          onChange={(event) => setTo(event.target.value)}
        />
      </label>
      <Button type="submit" disabled={processing}>
        {processing ? "Consultando..." : "Consultar período"}
      </Button>
      {Object.keys(errors).length > 0 && (
        <div role="alert" className="live-filter-errors">
          {Object.entries(errors).map(([key, value]) => (
            <p key={key}>{value}</p>
          ))}
        </div>
      )}
    </form>
  );
}
