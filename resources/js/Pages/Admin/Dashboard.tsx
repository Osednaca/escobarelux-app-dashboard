import { Head } from "@inertiajs/react";
import Shell from "../../dashboard/Shell";
import Overview from "../../dashboard/Overview";
import Customers from "../../dashboard/Customers";
import Trips from "../../dashboard/Trips";
import Rewards from "../../dashboard/Rewards";
import Products from "../../dashboard/Products";
import Campaigns from "../../dashboard/Campaigns";
import Operations from "../../dashboard/Operations";
import { sectionTitle } from "../../dashboard/navigation";
import type { Preview } from "../../dashboard/types";

type DashboardProps = { section: string; preview: Preview };

export default function Dashboard({ section }: DashboardProps) {
  const page =
    section === "overview" ? (
      <Overview />
    ) : section === "customers" ? (
      <Customers />
    ) : section === "trips" ? (
      <Trips />
    ) : [
        "loyalty-rules",
        "loyalty-ledger",
        "loyalty-tiers",
        "referrals",
        "promotions",
        "coupons",
      ].includes(section) ? (
      <Rewards key={section} section={section} />
    ) : section === "products" ? (
      <Products />
    ) : section.startsWith("campaigns-") ? (
      <Campaigns key={section} section={section} />
    ) : (
      <Operations key={section} section={section} />
    );
  return (
    <Shell section={section}>
      <Head title={sectionTitle(section)} />
      {page}
    </Shell>
  );
}
