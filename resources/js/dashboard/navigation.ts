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
  type LucideIcon,
} from "lucide-react";

export type NavItem = {
  label: string;
  section?: string;
  icon: LucideIcon;
  children?: { label: string; section: string }[];
};
export const navigation: NavItem[] = [
  { label: "Vista general", section: "overview", icon: LayoutDashboard },
  { label: "Clientes", section: "customers", icon: Users },
  { label: "Trips / Reservas", section: "trips", icon: CarFront },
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
