import { Head } from "@inertiajs/react";
import { Clock3 } from "lucide-react";
import Shell from "../../dashboard/Shell";
import { PageHeader } from "../../dashboard/primitives";
import { sectionTitle } from "../../dashboard/navigation";
import Customers from "../../dashboard/live/Customers";
import Trips from "../../dashboard/live/Trips";
import Overview from "../../dashboard/live/Overview";
import Reports from "../../dashboard/live/Reports";
import PushCampaigns from "../../dashboard/live/PushCampaigns";
import InboxMessages from "../../dashboard/live/InboxMessages";
import {
  LiveIntegrations,
  LiveSettings,
} from "../../dashboard/live/Configuration";
import type { Administrator, LiveData } from "../../dashboard/live/types";

type LiveDashboardProps = {
  section: string;
  auth: { user: Administrator };
  data: LiveData;
};

export default function LiveDashboard({
  section,
  auth,
  data,
}: LiveDashboardProps) {
  return (
    <Shell section={section} mode="live" authUser={auth.user} basePath="/admin">
      <Head title={sectionTitle(section)} />
      <div className="live-workspace">
        {data.kind === "customers" ? (
          <Customers data={data} />
        ) : data.kind === "trips" ? (
          <Trips data={data} />
        ) : data.kind === "overview" ? (
          <Overview data={data} />
        ) : data.kind === "reports" ? (
          <Reports data={data} />
        ) : data.kind === "integrations" ? (
          <LiveIntegrations data={data} />
        ) : data.kind === "settings" ? (
          <LiveSettings data={data} />
        ) : data.kind === "push_campaigns" ? (
          <PushCampaigns data={data} />
        ) : data.kind === "inbox_messages" ? (
          <InboxMessages data={data} />
        ) : (
          <>
            <PageHeader
              eyebrow="CUSTOMER EXPERIENCE"
              title={data.title ?? sectionTitle(section)}
              description="Una experiencia conectada con tu negocio."
            />
            <section className="panel live-unavailable">
              <Clock3 size={30} strokeWidth={1.2} aria-hidden="true" />
              <h2>Disponible próximamente</h2>
              <p>
                {data.reason ??
                  "Este módulo todavía no está conectado. Aquí aparecerá la información real cuando esté disponible."}
              </p>
            </section>
          </>
        )}
      </div>
    </Shell>
  );
}
