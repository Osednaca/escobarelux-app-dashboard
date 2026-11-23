import { useEffect, useId, useRef, useState } from "react";
import { MapPin } from "lucide-react";
import { pricingRequest } from "./requests";

export type PlaceSelection = {
  address: string;
  place_id: string | null;
  latitude: number | null;
  longitude: number | null;
};
type Suggestion = { address: string; place_id: string };

export const emptyPlace = (): PlaceSelection => ({
  address: "",
  place_id: null,
  latitude: null,
  longitude: null,
});

export default function PlaceField({
  label,
  value,
  onChange,
}: {
  label: string;
  value: PlaceSelection;
  onChange: (place: PlaceSelection) => void;
}) {
  const id = useId();
  const [suggestions, setSuggestions] = useState<Suggestion[]>([]);
  const [active, setActive] = useState(-1);
  const [loading, setLoading] = useState(false);
  const [resolving, setResolving] = useState(false);
  const [error, setError] = useState("");
  const [focused, setFocused] = useState(false);
  const resolution = useRef<AbortController | null>(null);
  const selectedLabel = useRef<string | null>(null);
  useEffect(() => {
    if (
      resolution.current &&
      selectedLabel.current !== null &&
      (value.address !== selectedLabel.current || value.place_id !== null)
    ) {
      resolution.current.abort();
      resolution.current = null;
      selectedLabel.current = null;
      setResolving(false);
    }
  }, [value.address, value.place_id]);
  useEffect(() => {
    const controller = new AbortController();
    setSuggestions([]);
    setActive(-1);
    if (resolving || value.place_id || value.address.trim().length < 3) {
      setLoading(false);
      return;
    }
    const timer = window.setTimeout(() => {
      setLoading(true);
      pricingRequest<{ data: Suggestion[] }>(
        "get",
        `/admin/pricing/places?${new URLSearchParams({ input: value.address.trim(), language: "es" })}`,
        undefined,
        controller.signal,
      )
        .then((response) => {
          if (!controller.signal.aborted) setSuggestions(response.data);
        })
        .catch(() => {
          if (!controller.signal.aborted)
            setError(
              "No se pudieron cargar los lugares. Revisa la conexión y vuelve a escribir.",
            );
        })
        .finally(() => {
          if (!controller.signal.aborted) setLoading(false);
        });
    }, 350);
    return () => {
      window.clearTimeout(timer);
      controller.abort();
    };
  }, [value.address, value.place_id, resolving]);
  useEffect(() => () => resolution.current?.abort(), []);

  const choose = async (suggestion: Suggestion) => {
    resolution.current?.abort();
    const controller = new AbortController();
    resolution.current = controller;
    selectedLabel.current = suggestion.address;
    setResolving(true);
    setError("");
    // A suggestion label can differ from the canonical place address. Keep the
    // selection unverified until the server resolves the ID and displays that text.
    onChange({
      address: suggestion.address,
      place_id: null,
      latitude: null,
      longitude: null,
    });
    setSuggestions([]);
    setActive(-1);
    setFocused(false);
    try {
      const response = await pricingRequest<{ data: PlaceSelection }>(
        "get",
        `/admin/pricing/places/resolve?${new URLSearchParams({ place_id: suggestion.place_id, language: "es" })}`,
        undefined,
        controller.signal,
      );
      if (controller.signal.aborted) return;
      const place = response.data;
      if (
        place.place_id !== suggestion.place_id ||
        !place.address?.trim() ||
        typeof place.latitude !== "number" ||
        !Number.isFinite(place.latitude) ||
        Math.abs(place.latitude) > 90 ||
        typeof place.longitude !== "number" ||
        !Number.isFinite(place.longitude) ||
        Math.abs(place.longitude) > 180
      ) {
        throw new Error("The selected place could not be verified.");
      }
      // Whitelist only Location fields; provider ZIP/country data is not client input.
      resolution.current = null;
      selectedLabel.current = null;
      onChange({
        address: place.address,
        place_id: place.place_id,
        latitude: place.latitude,
        longitude: place.longitude,
      });
    } catch {
      if (!controller.signal.aborted)
        setError(
          "No se pudo verificar la dirección. Vuelve a seleccionarla antes de calcular.",
        );
    } finally {
      if (!controller.signal.aborted) {
        resolution.current = null;
        selectedLabel.current = null;
        setResolving(false);
      }
    }
  };
  const expanded = focused && suggestions.length > 0;
  return (
    <div className="form-field pricing-place-field">
      <label htmlFor={id}>{label}</label>
      <input
        id={id}
        role="combobox"
        aria-autocomplete="list"
        aria-controls={`${id}-suggestions`}
        aria-expanded={expanded}
        aria-activedescendant={
          expanded && active >= 0 ? `${id}-${active}` : undefined
        }
        value={value.address}
        placeholder="Escribe y selecciona una dirección"
        required
        aria-busy={loading || resolving}
        autoComplete="off"
        onFocus={() => setFocused(true)}
        onBlur={() => window.setTimeout(() => setFocused(false), 160)}
        onChange={(event) => {
          resolution.current?.abort();
          resolution.current = null;
          selectedLabel.current = null;
          setResolving(false);
          setError("");
          onChange({
            address: event.target.value,
            place_id: null,
            latitude: null,
            longitude: null,
          });
        }}
        onKeyDown={(event) => {
          if (event.key === "Escape") {
            setFocused(false);
            setActive(-1);
          }
          if (
            suggestions.length &&
            ["ArrowDown", "ArrowUp"].includes(event.key)
          ) {
            event.preventDefault();
            setFocused(true);
            setActive(
              (current) =>
                (current +
                  (event.key === "ArrowDown" ? 1 : -1) +
                  suggestions.length) %
                suggestions.length,
            );
          }
          if (event.key === "Enter" && expanded && active >= 0) {
            event.preventDefault();
            void choose(suggestions[active]);
          }
        }}
      />
      {loading && <small role="status">Buscando lugares…</small>}
      {resolving && <small role="status">Verificando dirección…</small>}
      {error && <small role="status">{error}</small>}
      {value.place_id && (
        <small className="pricing-place-selected">
          <MapPin size={11} /> Dirección seleccionada
        </small>
      )}
      {expanded && (
        <ul
          className="pricing-place-results"
          id={`${id}-suggestions`}
          role="listbox"
          aria-label={`Sugerencias de ${label}`}
        >
          {suggestions.map((item, index) => (
            <li
              key={item.place_id}
              role="option"
              id={`${id}-${index}`}
              aria-selected={active === index}
            >
              <button
                type="button"
                onMouseDown={(event) => event.preventDefault()}
                onClick={() => void choose(item)}
              >
                {item.address}
              </button>
            </li>
          ))}
        </ul>
      )}
      <small className="pricing-attribution">Powered by Google</small>
    </div>
  );
}
