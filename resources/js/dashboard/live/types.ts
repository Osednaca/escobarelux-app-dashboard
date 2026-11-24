export type { Administrator } from "./identity";

export type ReadFilters = {
  q: string;
  from: string | null;
  to: string | null;
  status: string | null;
  source: string | null;
};

export type PageMeta = {
  page: number;
  perPage: number;
  total: number;
  lastPage: number;
};

export type CustomerRecord = {
  id: string;
  name: string;
  email: string | null;
  phone: string | null;
  preferredLanguage: string;
  source: string | null;
  hasAccount: boolean;
  lastTripAt: string | null;
  tripCount: number;
  recordedTotalMinor: number;
  lastServiceDate: string | null;
};

export type TripRecord = {
  id: string;
  tripNumber: string | null;
  customerId: string | null;
  clientName: string;
  clientEmail: string | null;
  clientPhone: string | null;
  serviceDate: string;
  pickupTime: string | null;
  dropoffTime: string | null;
  scheduledAt: string | null;
  endedAt: string | null;
  pickupAddress: string | null;
  dropoffAddress: string | null;
  service: string | null;
  currentStatus: string;
  statusLabel: string;
  reservationState:
    | "pending_quote"
    | "pending_confirmation"
    | "confirmed"
    | null;
  requestedVehicleOptionId: string | null;
  acceptedQuote?: {
    id: string;
    totalMinor: number;
    currency: "USD";
    returnLeg: {
      pickupAddress: string;
      dropoffAddress: string;
      scheduledAt: string;
    } | null;
  } | null;
  calendar?: {
    status: "scheduled" | "failed" | "not_configured";
    errorCode: string | null;
    syncedAt: string | null;
    htmlLink: string | null;
  } | null;
  assignmentStatus: string;
  source: string;
  paymentStatus: string;
  paymentMethod: string;
  paymentRecipient: string | null;
  baseFareMinor: number | null;
  tipMinor: number;
  totalMinor: number | null;
  currency: "USD";
  moovsReservationId: string | null;
};

export type CustomerPage = {
  kind: "customers";
  items: CustomerRecord[];
  pagination: PageMeta;
  filters: ReadFilters;
};

export type TripPage = {
  kind: "trips";
  items: TripRecord[];
  pagination: PageMeta;
  filters: ReadFilters;
};

export type UnavailablePage = {
  kind: "unavailable";
  title?: string;
  reason?: string;
};

export type OverviewPage = {
  kind: "overview";
  filters: ReadFilters;
  summary: {
    tripCount: number;
    customerCount: number;
    unlinkedTripCount: number;
    completedTripCount: number;
    recordedTotalMinor: number;
    currency: "USD";
  };
  statuses: { value: string; label: string; count: number }[];
  recentTrips: TripRecord[];
  upcomingTrips: TripRecord[];
};

export type AmountsPage = {
  kind: "amounts";
  items: {
    paymentStatus: string;
    tripCount: number;
    recordedTotalMinor: number;
  }[];
  filters: ReadFilters;
  currency: "USD";
};

export type ReportsPage = {
  kind: "reports";
  report: "trips" | "customers" | "amounts";
  result: TripPage | CustomerPage | AmountsPage;
};

export type IntegrationsPage = {
  kind: "integrations";
  items: {
    id: "moovs" | "stripe" | "firebase" | "social" | "google_calendar";
    name: string;
    label: string;
    status: "documentation_pending" | "not_implemented" | "configured" | "not_configured";
    description: string;
    requirements: string[];
  }[];
};

export type SettingsPage = {
  kind: "settings";
  configured: boolean;
  support: {
    phone: string | null;
    templateEn: string | null;
    templateEs: string | null;
  };
};

export type PushAudienceSpec = {
  type: "all" | "upcoming_trip" | "inactive" | "specific";
  days: number | null;
  customer_ids: string[] | null;
  language: "en" | "es" | null;
  platform: "ios" | "android" | null;
};

export type PushCampaignRecord = {
  id: string;
  title: string;
  body: string;
  destination: { screen: string; resourceId: string | null };
  audience: PushAudienceSpec;
  status: "sending" | "sent" | "partial" | "failed";
  targetDevices: number;
  sentCount: number;
  failedCount: number;
  prunedCount: number;
  createdAt: string | null;
  sentAt: string | null;
};

export type PushCampaignsPage = {
  kind: "push_campaigns";
  configured: boolean;
  pushEnabledForApp: boolean;
  ready: boolean;
  campaigns: PushCampaignRecord[];
  destinations: { value: string; label: string; requiresResource: boolean }[];
  languages: { value: "en" | "es"; label: string }[];
  platforms: { value: "ios" | "android"; label: string }[];
  limits: { title: number; body: number; devices: number; customers: number };
};

export type InboxAudienceSpec = Omit<PushAudienceSpec, "platform">;

export type InboxDelivery = {
  id: string;
  title: string;
  body: string;
  imageUrl: string | null;
  ctaLabel: string | null;
  destination: { screen: string; resourceId: string | null } | null;
  customer: { id: string; name: string; hasAccount: boolean };
  createdAt: string;
  readAt: string | null;
  expiresAt: string | null;
  status: "unread" | "read" | "expired";
};

export type InboxMessagesPage = {
  kind: "inbox_messages";
  ready: boolean;
  items: InboxDelivery[];
  pagination: PageMeta;
  destinations: { value: string; label: string; requiresResource: boolean }[];
  languages: { value: "en" | "es"; label: string }[];
  limits: { title: number; body: number; ctaLabel: number; recipients: number; customers: number };
};

export type LiveData =
  | CustomerPage
  | PushCampaignsPage
  | InboxMessagesPage
  | TripPage
  | OverviewPage
  | ReportsPage
  | IntegrationsPage
  | SettingsPage
  | UnavailablePage;
