import { useEffect, useRef, useState, type FormEvent } from "react";
import { Calculator, Route } from "lucide-react";
import { Button, Field, Pill } from "../primitives";
import PlaceField, { emptyPlace } from "./PlaceField";
import {
  losAngelesUtc,
  money,
  pricingRequest,
  requestErrors,
} from "./requests";
import {
  serviceNames,
  type PricingCatalog,
  type PricingVehicle,
} from "./types";

type CalculationLeg = {
  kind: string;
  total_minor: number;
  calculation_method: string;
  snapshot: {
    origin_zip: string | null;
    destination_zip: string | null;
    origin_zone_id: string | null;
    destination_zone_id: string | null;
    zone_rate_id?: string | number;
    distance_tier_id?: string | number | null;
    price_per_mile_minor?: number | null;
    fixed_price_minor?: number | null;
    minimum_trip_minor?: number;
    minimum_applied?: boolean;
  };
};
type Geography = {
  kind?: string;
  address?: string;
  zip_code?: string | null;
  origin?: { address: string; zip_code: string | null };
  destination?: { address: string; zip_code: string | null };
  distance_meters?: number;
  duration_seconds?: number;
};
type Preview = {
  total_minor: number;
  currency: "USD";
  calculation: {
    legs: CalculationLeg[];
    snapshot: {
      price_per_hour_minor?: number;
      requested_hours?: number;
      minimum_hours?: number;
    };
  };
  geography: Geography[];
};

const methodNames: Record<string, string> = {
  zone_pricing: "Tarifa fija entre zonas",
  distance_fixed: "Rango de distancia · precio fijo",
  distance_per_mile: "Rango de distancia · por milla",
  standard_per_mile: "Tarifa estándar por milla",
  hourly: "Tarifa por hora",
};

export default function PricingSimulator({
  catalog,
  vehicles,
}: {
  catalog: PricingCatalog;
  vehicles: PricingVehicle[];
}) {
  const services = catalog.service_types.filter((item) => item.is_active);
  const [service, setService] = useState(services[0]?.slug ?? "");
  const [vehicleId, setVehicleId] = useState(vehicles[0]?.id ?? "");
  const [pickup, setPickup] = useState(emptyPlace);
  const [dropoff, setDropoff] = useState(emptyPlace);
  const [returnPickup, setReturnPickup] = useState(emptyPlace);
  const [returnDropoff, setReturnDropoff] = useState(emptyPlace);
  const [departure, setDeparture] = useState("");
  const [returnDate, setReturnDate] = useState("");
  const [hours, setHours] = useState("1");
  const [passengers, setPassengers] = useState("1");
  const [carryOn, setCarryOn] = useState("0");
  const [checked, setChecked] = useState("0");
  const [busy, setBusy] = useState(false);
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [result, setResult] = useState<Preview | null>(null);
  const request = useRef<AbortController | null>(null);
  const vehicle = vehicles.find((item) => item.id === vehicleId);
  const rate = catalog.rates.find(
    (item) => item.category === vehicle?.category && item.is_active,
  );
  const minimumHours = rate?.minimum_hours ?? 1;
  const hourly = service === "hourly";
  const roundTrip = service === "round_trip";
  const signature = JSON.stringify({
    service,
    vehicleId,
    pickup,
    dropoff,
    returnPickup,
    returnDropoff,
    departure,
    returnDate,
    hours,
    passengers,
    carryOn,
    checked,
  });
  useEffect(() => {
    setResult(null);
    setErrors({});
    request.current?.abort();
    setBusy(false);
  }, [signature]);
  useEffect(() => () => request.current?.abort(), []);
  useEffect(() => {
    setHours(String(minimumHours));
  }, [minimumHours]);
  useEffect(() => {
    if (
      roundTrip &&
      pickup.place_id &&
      dropoff.place_id &&
      !returnPickup.address &&
      !returnDropoff.address
    ) {
      setReturnPickup({ ...dropoff });
      setReturnDropoff({ ...pickup });
    }
  }, [roundTrip, pickup, dropoff, returnPickup.address, returnDropoff.address]);
  const simulate = async (event: FormEvent) => {
    event.preventDefault();
    setErrors({});
    setResult(null);
    if (
      !pickup.place_id ||
      (!hourly && !dropoff.place_id) ||
      (roundTrip && (!returnPickup.place_id || !returnDropoff.place_id))
    ) {
      setErrors({
        pickup:
          "Selecciona las direcciones desde las sugerencias de Google antes de calcular.",
      });
      return;
    }
    let payload: Record<string, unknown>;
    try {
      payload = {
        service_type: service,
        vehicle_option_id: vehicleId,
        pickup,
        dropoff: hourly ? null : dropoff,
        scheduled_at: losAngelesUtc(departure),
        timezone: "America/Los_Angeles",
        stops: [],
        passenger_count: Number(passengers),
        carry_on_luggage: Number(carryOn),
        checked_luggage: Number(checked),
        ...(hourly ? { service_hours: Number(hours) } : {}),
        ...(roundTrip
          ? {
              return_leg: {
                pickup: returnPickup,
                dropoff: returnDropoff,
                scheduled_at: losAngelesUtc(returnDate),
              },
            }
          : {}),
      };
    } catch (error) {
      setErrors({ scheduled_at: (error as Error).message });
      return;
    }
    const controller = new AbortController();
    request.current = controller;
    setBusy(true);
    try {
      const response = await pricingRequest<{ data: Preview }>(
        "post",
        "/admin/pricing/simulator",
        payload,
        controller.signal,
      );
      if (!controller.signal.aborted) setResult(response.data);
    } catch (error) {
      if (!controller.signal.aborted) setErrors(requestErrors(error));
    } finally {
      if (!controller.signal.aborted) setBusy(false);
    }
  };
  const zoneName = (id: string | null) =>
    id === null
      ? "Sin zona"
      : (catalog.zones.find((item) => String(item.id) === String(id))?.name ??
        "Sin zona");

  return (
    <div className="pricing-simulator-layout">
      <section className="panel pricing-simulator-form">
        <div className="panel-heading">
          <div>
            <p className="eyebrow">RECORRIDO A COTIZAR</p>
            <h2>Prueba antes de publicar.</h2>
          </div>
          <Calculator size={23} strokeWidth={1.3} />
        </div>
        {!services.length || !vehicles.length ? (
          <p className="draft-notice" role="status">
            Activa un tipo de servicio y publica al menos una opción de vehículo
            para utilizar el simulador.
          </p>
        ) : null}
        <form onSubmit={(event) => void simulate(event)}>
          <fieldset
            disabled={busy || !services.length || !vehicles.length}
            className="pricing-fieldset"
          >
            <div className="form-grid">
              <Field label="Servicio">
                <select
                  value={service}
                  required
                  onChange={(event) => setService(event.target.value)}
                >
                  <option value="" disabled>
                    Selecciona un servicio
                  </option>
                  {services.map((item) => (
                    <option value={item.slug} key={item.id}>
                      {item.name}
                    </option>
                  ))}
                </select>
              </Field>
              <Field label="Opción de vehículo">
                <select
                  value={vehicleId}
                  required
                  onChange={(event) => setVehicleId(event.target.value)}
                >
                  <option value="" disabled>
                    Selecciona un vehículo
                  </option>
                  {vehicles.map((item) => (
                    <option value={item.id} key={item.id}>
                      {item.name} · {item.category}
                    </option>
                  ))}
                </select>
              </Field>
              <PlaceField label="Origen" value={pickup} onChange={setPickup} />
              {!hourly && (
                <PlaceField
                  label="Destino"
                  value={dropoff}
                  onChange={setDropoff}
                />
              )}
              <Field label="Salida · hora de Los Ángeles">
                <input
                  type="datetime-local"
                  required
                  value={departure}
                  onChange={(event) => setDeparture(event.target.value)}
                />
              </Field>
              {hourly && (
                <Field
                  label="Horas solicitadas"
                  hint={`Mínimo configurado: ${minimumHours} h.`}
                >
                  <input
                    type="number"
                    required
                    min={minimumHours}
                    max={24}
                    step={1}
                    value={hours}
                    onChange={(event) => setHours(event.target.value)}
                  />
                </Field>
              )}
              <Field label="Pasajeros">
                <input
                  type="number"
                  required
                  min={1}
                  max={100}
                  step={1}
                  value={passengers}
                  onChange={(event) => setPassengers(event.target.value)}
                />
              </Field>
              <Field label="Equipaje de mano">
                <input
                  type="number"
                  required
                  min={0}
                  max={100}
                  step={1}
                  value={carryOn}
                  onChange={(event) => setCarryOn(event.target.value)}
                />
              </Field>
              <Field label="Equipaje facturado">
                <input
                  type="number"
                  required
                  min={0}
                  max={100}
                  step={1}
                  value={checked}
                  onChange={(event) => setChecked(event.target.value)}
                />
              </Field>
            </div>
            {roundTrip && (
              <div className="pricing-return">
                <div className="pricing-return-heading">
                  <h3>Trayecto de regreso</h3>
                  <Button
                    type="button"
                    variant="secondary"
                    onClick={() => {
                      setReturnPickup({ ...dropoff });
                      setReturnDropoff({ ...pickup });
                    }}
                  >
                    Invertir direcciones de ida
                  </Button>
                </div>
                <div className="form-grid">
                  <PlaceField
                    label="Origen del regreso"
                    value={returnPickup}
                    onChange={setReturnPickup}
                  />
                  <PlaceField
                    label="Destino del regreso"
                    value={returnDropoff}
                    onChange={setReturnDropoff}
                  />
                  <Field label="Regreso · hora de Los Ángeles">
                    <input
                      type="datetime-local"
                      required
                      value={returnDate}
                      onChange={(event) => setReturnDate(event.target.value)}
                    />
                  </Field>
                </div>
              </div>
            )}
            {!rate && vehicle && (
              <p className="draft-notice" role="status">
                La categoría {vehicle.category} todavía no tiene una
                configuración de tarifas activa.
              </p>
            )}
            <Button type="submit" disabled={!rate}>
              <Calculator size={16} />
              {busy ? "Calculando…" : "Calcular precio"}
            </Button>
          </fieldset>
          {Object.values(errors).length > 0 && (
            <div className="pricing-errors" role="alert">
              {Object.values(errors).map((error) => (
                <p key={error}>{error}</p>
              ))}
            </div>
          )}
        </form>
        <p className="pricing-footnote">
          Las direcciones y distancias se verifican en Google. Esta prueba no
          guarda una cotización ni crea un viaje.
        </p>
      </section>
      <section
        className={`panel pricing-simulator-result ${result ? "pricing-result-ready" : ""}`}
        aria-live="polite"
        aria-busy={busy}
      >
        <p className="eyebrow">COTIZACIÓN DE PRUEBA</p>
        {result ? (
          <>
            <p className="pricing-result-service">
              {serviceNames[service]} · {vehicle?.name}
            </p>
            <strong className="pricing-result-total">
              {money(result.total_minor)}
            </strong>
            <span className="pricing-currency">USD · Precio total</span>
            {hourly ? (
              <dl className="pricing-detail-list">
                <div>
                  <dt>Modalidad</dt>
                  <dd>Por hora</dd>
                </div>
                <div>
                  <dt>Tarifa por hora</dt>
                  <dd>
                    {money(result.calculation.snapshot.price_per_hour_minor)}
                  </dd>
                </div>
                <div>
                  <dt>Duración</dt>
                  <dd>{result.calculation.snapshot.requested_hours} h</dd>
                </div>
                <div>
                  <dt>Mínimo de horas</dt>
                  <dd>{result.calculation.snapshot.minimum_hours} h</dd>
                </div>
              </dl>
            ) : (
              result.calculation.legs.map((leg, index) => {
                const geography = result.geography[index];
                const snapshot = leg.snapshot;
                return (
                  <article className="pricing-leg-result" key={leg.kind}>
                    <div className="pricing-leg-heading">
                      <h3>{leg.kind === "return" ? "Regreso" : "Ida"}</h3>
                      <Pill tone="gold">{money(leg.total_minor)}</Pill>
                    </div>
                    <p>
                      {geography?.origin?.address}
                      <span aria-hidden="true"> → </span>
                      {geography?.destination?.address}
                    </p>
                    <dl className="pricing-detail-list">
                      <div>
                        <dt>Método</dt>
                        <dd>
                          {methodNames[leg.calculation_method] ??
                            leg.calculation_method}
                        </dd>
                      </div>
                      <div>
                        <dt>Distancia real</dt>
                        <dd>
                          {geography?.distance_meters == null
                            ? "No disponible"
                            : `${(geography.distance_meters / 1609.344).toLocaleString("es-US", { maximumFractionDigits: 2 })} mi`}
                        </dd>
                      </div>
                      <div>
                        <dt>Duración estimada</dt>
                        <dd>
                          {geography?.duration_seconds == null
                            ? "No disponible"
                            : `${Math.ceil(geography.duration_seconds / 60)} min`}
                        </dd>
                      </div>
                      <div>
                        <dt>ZIP de origen / destino</dt>
                        <dd>
                          {snapshot.origin_zip ?? "No encontrado"} /{" "}
                          {snapshot.destination_zip ?? "No encontrado"}
                        </dd>
                      </div>
                      <div>
                        <dt>Zonas</dt>
                        <dd>
                          {zoneName(snapshot.origin_zone_id)} ↔{" "}
                          {zoneName(snapshot.destination_zone_id)}
                        </dd>
                      </div>
                      {snapshot.zone_rate_id != null && (
                        <div>
                          <dt>Regla de zona</dt>
                          <dd>
                            Tarifa bidireccional ·{" "}
                            {money(snapshot.fixed_price_minor)}
                          </dd>
                        </div>
                      )}
                      {snapshot.distance_tier_id != null && (
                        <div>
                          <dt>Rango aplicado</dt>
                          <dd>
                            {
                              catalog.tiers.find(
                                (item) =>
                                  String(item.id) ===
                                  String(snapshot.distance_tier_id),
                              )?.min_miles
                            }{" "}
                            –{" "}
                            {catalog.tiers.find(
                              (item) =>
                                String(item.id) ===
                                String(snapshot.distance_tier_id),
                            )?.max_miles ?? "sin límite"}{" "}
                            mi
                          </dd>
                        </div>
                      )}
                      {snapshot.price_per_mile_minor != null && (
                        <div>
                          <dt>Precio por milla</dt>
                          <dd>{money(snapshot.price_per_mile_minor)}</dd>
                        </div>
                      )}
                      {snapshot.minimum_trip_minor != null && (
                        <div>
                          <dt>Mínimo de viaje</dt>
                          <dd>
                            {money(snapshot.minimum_trip_minor)}
                            {snapshot.minimum_applied
                              ? " · aplicado"
                              : " · no aplicado"}
                          </dd>
                        </div>
                      )}
                    </dl>
                  </article>
                );
              })
            )}
            <p className="pricing-result-note">
              El cliente verá el total. Al aceptar, conservará ese precio y su
              reserva quedará pendiente de confirmación administrativa.
            </p>
          </>
        ) : (
          <div className="pricing-result-empty">
            <Route size={42} strokeWidth={1} />
            <h2>Un recorrido, un precio.</h2>
            <p>
              Selecciona las direcciones y la categoría para ver la tarifa y
              cómo se aplicaron sus reglas.
            </p>
          </div>
        )}
      </section>
    </div>
  );
}
