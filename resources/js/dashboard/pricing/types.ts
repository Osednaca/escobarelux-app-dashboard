export type PricingResource =
  | "service-types"
  | "vehicle-rates"
  | "distance-pricing"
  | "zones"
  | "zone-pricing"
  | "simulator";

export type PricingRecord = {
  id: number;
  is_active: boolean;
  slug?: string;
  name?: string;
  description?: string | null;
  sort_order?: number;
  category?: string;
  price_per_mile_minor?: number | null;
  minimum_trip_minor?: number;
  price_per_hour_minor?: number | null;
  minimum_hours?: number;
  currency?: string;
  min_miles?: string;
  max_miles?: string | null;
  calculation_type?: "fixed" | "per_mile";
  price_minor?: number;
  zip_codes?: string[];
  origin_zone_id?: number;
  destination_zone_id?: number;
  fixed_price_minor?: number;
};

export type PricingVehicle = {
  id: string;
  name: string;
  category: string;
  available: boolean;
};

export type PricingCatalog = {
  revision: number;
  categories: string[];
  service_types: PricingRecord[];
  rates: PricingRecord[];
  tiers: PricingRecord[];
  zones: PricingRecord[];
  zone_rates: PricingRecord[];
  vehicles?: PricingVehicle[];
};

export const pricingSections: {
  section: PricingResource;
  label: string;
  description: string;
}[] = [
  {
    section: "service-types",
    label: "Tipos de servicio",
    description:
      "Define qué servicios pueden cotizar los clientes y en qué orden aparecen.",
  },
  {
    section: "vehicle-rates",
    label: "Tarifas por categoría",
    description:
      "Una tarifa compartida por los vehículos de la misma categoría, siempre en USD.",
  },
  {
    section: "distance-pricing",
    label: "Rangos de distancia",
    description:
      "Define importes fijos o tarifas por milla para cada rango de distancia.",
  },
  {
    section: "zones",
    label: "Zonas ZIP",
    description:
      "Agrupa códigos postales de Estados Unidos sin mapas ni polígonos.",
  },
  {
    section: "zone-pricing",
    label: "Tarifas entre zonas",
    description:
      "Un precio fijo para ambos sentidos. Tiene prioridad sobre el cálculo por distancia.",
  },
  {
    section: "simulator",
    label: "Simulador",
    description:
      "Comprueba el precio de un recorrido con el mismo motor que utiliza la app, sin crear una reserva.",
  },
];

export const serviceNames: Record<string, string> = {
  point_to_point: "Point to Point",
  airport: "Airport Pickup / Drop-off",
  hourly: "Hourly / As Directed",
  round_trip: "Round Trip",
};

export const catalogKey = {
  "service-types": "service_types",
  "vehicle-rates": "rates",
  "distance-pricing": "tiers",
  zones: "zones",
  "zone-pricing": "zone_rates",
} as const;
