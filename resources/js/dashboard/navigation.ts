import {
  LayoutDashboard,
  Users,
  CarFront,
  Gem,
  Gift,
  BadgePercent,
  Ticket,
  Layers,
  Megaphone,
  ChartNoAxesCombined,
  Plug,
  Settings,
  ScrollText,
  Calculator,
  type LucideIcon,
} from "lucide-react";

export type NavItem = {
  label: string;
  section?: string;
  icon: LucideIcon;
  children?: { label: string; section: string }[];
  liveOnly?: boolean;
};
export const navigation: NavItem[] = [
  { label: "Vista general", section: "overview", icon: LayoutDashboard },
  { label: "Clientes", section: "customers", icon: Users },
  { label: "Trips / Reservas", section: "trips", icon: CarFront },
  {
    label: "Pricing",
    icon: Calculator,
    liveOnly: true,
    children: [
      { label: "Tipos de servicio", section: "pricing/service-types" },
      { label: "Tarifas por categoría", section: "pricing/vehicle-rates" },
      { label: "Rangos de distancia", section: "pricing/distance-pricing" },
      { label: "Zonas ZIP", section: "pricing/zones" },
      { label: "Tarifas entre zonas", section: "pricing/zone-pricing" },
      { label: "Simulador", section: "pricing/simulator" },
    ],
  },
  {
    label: "Fidelidad",
    icon: Gem,
    children: [
      { label: "Reglas", section: "loyalty-rules" },
      { label: "Ledger de puntos", section: "loyalty-ledger" },
      { label: "Niveles", section: "loyalty-tiers" },
    ],
  },
  { label: "Referidos", section: "referrals", icon: Gift },
  { label: "Promociones", section: "promotions", icon: BadgePercent },
  { label: "Cupones", section: "coupons", icon: Ticket },
  { label: "Membresías & paquetes", section: "products", icon: Layers },
  {
    label: "Campañas",
    icon: Megaphone,
    children: [
      { label: "Push", section: "campaigns-push" },
      { label: "Popups", section: "campaigns-popups" },
      { label: "App inbox", section: "campaigns-inbox" },
    ],
  },
  { label: "Reportes", section: "reports", icon: ChartNoAxesCombined },
  { label: "Integraciones", section: "integrations", icon: Plug },
  { label: "Configuración", section: "settings", icon: Settings },
  { label: "Auditoría", section: "audit-logs", icon: ScrollText },
];
export const sectionTitle = (section: string) =>
  navigation
    .flatMap(
      (item) =>
        item.children ??
        (item.section ? [{ label: item.label, section: item.section }] : []),
    )
    .find((item) => item.section === section)?.label ?? "Administración";
