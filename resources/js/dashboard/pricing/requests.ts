import { http } from "@inertiajs/react";

export async function pricingRequest<T>(
  method: "get" | "post" | "put" | "delete",
  url: string,
  data?: unknown,
  signal?: AbortSignal,
): Promise<T> {
  const response = await http
    .getClient()
    .request({
      method,
      url,
      data,
      signal,
      headers: { Accept: "application/json" },
    });
  return JSON.parse(response.data) as T;
}

export function requestErrors(error: unknown): Record<string, string> {
  const response = (error as { response?: { status?: number; data?: string } })
    .response;
  if (response?.data) {
    try {
      const body = JSON.parse(response.data) as {
        errors?: Record<string, string[]>;
        message?: string;
        error?: { message?: string; details?: Record<string, string[]> };
      };
      const fields = body.errors ?? body.error?.details;
      if (fields && Object.keys(fields).length > 0)
        return Object.fromEntries(
          Object.entries(fields).map(([key, values]) => [
            key,
            values[0] ?? "Revisa este campo.",
          ]),
        );
      if (body.error?.message || body.message)
        return { general: body.error?.message ?? body.message ?? "" };
    } catch {
      // Non-JSON/session/server errors share a safe, actionable fallback.
    }
  }
  return {
    general:
      response?.status === 419
        ? "La sesión ha caducado. Recarga la página antes de volver a guardar."
        : "No se pudo completar la solicitud. Revisa la conexión e inténtalo de nuevo.",
  };
}

export function money(minor: number | null | undefined): string {
  return minor == null
    ? "Sin configurar"
    : new Intl.NumberFormat("en-US", {
        style: "currency",
        currency: "USD",
      }).format(minor / 100);
}

export function dollarInput(minor: number | null | undefined): string {
  return minor == null
    ? ""
    : `${Math.trunc(minor / 100)}.${String(minor % 100).padStart(2, "0")}`;
}

/** Form serialization only; the server remains the fare authority. No float money. */
export function minorInput(value: string, optional = false): number | null {
  if (optional && value.trim() === "") return null;
  const parts = /^(0|[1-9]\d{0,7})(?:\.(\d{1,2}))?$/.exec(value.trim());
  if (!parts)
    throw new Error(
      "Introduce un importe USD válido, con un máximo de dos decimales.",
    );
  return Number(`${parts[1]}${(parts[2] ?? "").padEnd(2, "0")}`);
}

export function losAngelesUtc(value: string): string {
  if (!/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/.test(value))
    throw new Error("Selecciona la fecha y hora de Los Ángeles.");
  const [year, month, day, hour, minute] = value.split(/[-T:]/).map(Number);
  const wallClock = Date.UTC(year, month - 1, day, hour, minute);
  const formatter = new Intl.DateTimeFormat("en-CA", {
    timeZone: "America/Los_Angeles",
    year: "numeric",
    month: "2-digit",
    day: "2-digit",
    hour: "2-digit",
    minute: "2-digit",
    hourCycle: "h23",
  });
  const candidates = [7, 8]
    .map((offset) => new Date(wallClock + offset * 3_600_000))
    .filter((date) => {
      const parts = Object.fromEntries(
        formatter.formatToParts(date).map((part) => [part.type, part.value]),
      );
      return (
        `${parts.year}-${parts.month}-${parts.day}T${parts.hour}:${parts.minute}` ===
        value
      );
    });
  if (candidates.length !== 1)
    throw new Error(
      "Esa hora coincide con un cambio de horario. Selecciona una hora distinta y vuelve a calcular.",
    );
  return candidates[0].toISOString().replace(".000Z", "Z");
}
