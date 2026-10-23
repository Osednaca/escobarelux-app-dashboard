const amount = new Intl.NumberFormat("es-US", {
  style: "currency",
  currency: "USD",
  minimumFractionDigits: 2,
});

export function money(minor: number | null): string {
  if (minor === null) return "Pendiente de cotización";
  return amount.format(minor / 100);
}

export function serviceDate(value: string | null): string {
  if (!value) return "Sin fecha";
  const [year, month, day] = value.slice(0, 10).split("-").map(Number);
  if (!year || !month || !day) return value;
  // A date-only service day is displayed without interpreting it as a UTC trip.
  return new Intl.DateTimeFormat("es-US", {
    day: "2-digit",
    month: "short",
    year: "numeric",
    timeZone: "UTC",
  }).format(new Date(Date.UTC(year, month - 1, day)));
}

export function sourceLabel(value: string | null): string {
  if (!value) return "Sin registrar";
  const labels: Record<string, string> = {
    dispatch: "Dispatch",
    driver: "Conductor",
    admin: "Administración",
    mobile_app: "App móvil",
    moovs: "Moovs",
    api: "API",
  };
  return labels[value] ?? value;
}

export function initials(name: string): string {
  return name
    .trim()
    .split(/\s+/)
    .slice(0, 2)
    .map((part) => part[0])
    .join("");
}
