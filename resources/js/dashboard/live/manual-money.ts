// Display-unit conversion only; Core validates and stores the administrator's quote.
export function usdInputToMinor(value: string): number | null {
  const match = /^(0|[1-9]\d{0,7})(?:\.(\d{1,2}))?$/.exec(value.trim());
  if (!match) return null;
  const minor = Number(match[1] + (match[2] ?? "").padEnd(2, "0"));
  return minor > 0 && minor <= 9999999999 ? minor : null;
}

export function minorToUsdInput(value: number | null): string {
  if (value === null) return "";
  const digits = value.toString().padStart(3, "0");
  return `${digits.slice(0, -2)}.${digits.slice(-2)}`;
}
