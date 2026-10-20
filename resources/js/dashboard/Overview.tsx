import { useState } from "react";
import { Link } from "@inertiajs/react";
import { ArrowRight, ArrowUpRight, CalendarDays, Gem } from "lucide-react";
import { customers, trips, money, dateLabel } from "./sample-data";
import { MetricStrip, PageHeader, Pill, Select } from "./primitives";

const series: Record<string, number[]> = {
  "Últimos 30 días": [20, 31, 25, 38, 32, 44, 39, 52, 47, 62, 58, 74],
  "Últimos 7 días": [28, 39, 34, 52, 41, 61, 70, 65, 81, 75, 92, 88],
  "Este año": [25, 20, 34, 39, 31, 43, 55, 47, 60, 57, 69, 83],
};

export function RevenueChart({
  period,
  label = "ingresos",
}: {
  period: string;
  label?: string;
}) {
  const values = series[period] ?? series["Últimos 30 días"];
  const points = values
    .map((value, index) => `${index * 60},${160 - value * 1.5}`)
    .join(" ");
  return (
    <div className="revenue-chart">
      <svg
        viewBox="0 0 660 185"
        role="img"
        aria-label={`Tendencia ilustrativa de ${label}: ${period}. Datos sintéticos.`}
        preserveAspectRatio="none"
      >
        <defs>
          <linearGradient id="revenue-fill" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stopColor="#a99058" stopOpacity=".16" />
            <stop offset="100%" stopColor="#a99058" stopOpacity="0" />
          </linearGradient>
        </defs>
        {[35, 80, 125, 170].map((y) => (
          <line
            key={y}
            x1="0"
            y1={y}
            x2="660"
            y2={y}
            stroke="#e8e4db"
            strokeDasharray="3 5"
          />
        ))}
        <polygon points={`0,185 ${points} 660,185`} fill="url(#revenue-fill)" />
        <polyline
          points={points}
          fill="none"
          stroke="#9e8857"
          strokeWidth="2.5"
          vectorEffect="non-scaling-stroke"
        />
      </svg>
      <div className="chart-labels">
        <span>Inicio del período</span>
        <span>Período ilustrativo</span>
        <span>Hoy</span>
      </div>
    </div>
  );
}

export default function Overview({
  basePath = "/preview/admin",
}: {
  basePath?: string;
}) {
  const [period, setPeriod] = useState("Últimos 30 días");
  const weekly = period === "Últimos 7 días";
  return (
    <>
      <PageHeader
        eyebrow="CUSTOMER EXPERIENCE / LOS ANGELES"
        title="Cada viaje, una relación."
        description="Una mirada a tus clientes, reservas y experiencias."
        actions={
          <Select
            label="Período de ejemplo"
            value={period}
            onChange={setPeriod}
            options={Object.keys(series)}
          />
        }
      />
      <MetricStrip
        items={[
          {
            label: "Ingresos de ejemplo",
            value: weekly ? "$18,420" : "$84,650",
            detail: "+12.8% vs. período anterior · ejemplo",
          },
          {
            label: "Reservas",
            value: weekly ? "42" : "186",
            detail: "24 próximas reservas · ejemplo",
          },
          {
            label: "Clientes activos",
            value: weekly ? "38" : "128",
            detail: "18 nuevos clientes · ejemplo",
          },
          {
            label: "Miembros",
            value: "46",
            detail: "36% de clientes activos · ejemplo",
          },
        ]}
      />
      <div className="overview-grid">
        <section className="panel revenue-panel">
          <div className="panel-heading">
            <div>
              <p className="eyebrow">CRECIMIENTO</p>
              <h2>Ingresos por viajes</h2>
            </div>
            <Pill tone="gold">USD · ejemplo</Pill>
          </div>
          <div className="chart-headline">
            <strong>{weekly ? "$18,420" : "$84,650"}</strong>
            <span>
              <ArrowUpRight size={15} /> 12.8%{" "}
              <small>variación ilustrativa</small>
            </span>
          </div>
          <RevenueChart period={period} />
          <div className="chart-footnote">
            Datos ilustrativos. No representa la facturación real.
          </div>
        </section>
        <section className="experience-panel">
          <div className="experience-crest">
            <Gem size={27} strokeWidth={1.2} />
          </div>
          <p className="eyebrow">THE ESCOBARE STANDARD</p>
          <h2>
            La lealtad se construye
            <br />
            en cada detalle.
          </h2>
          <p>
            Reconoce a quienes eligen volver. Una visión de la experiencia más
            allá del viaje.
          </p>
          <div className="experience-stats">
            <div>
              <strong>68%</strong>
              <span>Clientes recurrentes</span>
            </div>
            <div>
              <strong>
                4.9<span>/5</span>
              </strong>
              <span>Satisfacción ilustrativa</span>
            </div>
          </div>
          <Link href={`${basePath}/loyalty-tiers`}>
            Explorar fidelidad <ArrowRight size={16} />
          </Link>
        </section>
      </div>
      <div className="overview-lower">
        <section className="panel">
          <div className="panel-heading">
            <div>
              <p className="eyebrow">EN EL HORIZONTE</p>
              <h2>Próximas reservas</h2>
            </div>
            <Link className="text-link" href={`${basePath}/trips`}>
              Ver todas <ArrowRight size={14} />
            </Link>
          </div>
          <div className="reservation-list">
            {trips
              .filter((trip) => trip.status !== "Completado")
              .map((trip) => (
                <Link
                  href={`${basePath}/trips`}
                  className="reservation-row"
                  key={trip.id}
                >
                  <div className="reservation-date">
                    <CalendarDays size={15} />
                    <strong>{dateLabel(trip.date)}</strong>
                    <span>{trip.time}</span>
                  </div>
                  <div className="reservation-route">
                    <strong>{trip.customer}</strong>
                    <span>
                      {trip.pickup} <ArrowRight size={11} /> {trip.dropoff}
                    </span>
                  </div>
                  <Pill tone={trip.status === "Pendiente" ? "amber" : "green"}>
                    {trip.status}
                  </Pill>
                </Link>
              ))}
          </div>
        </section>
        <section className="panel">
          <div className="panel-heading">
            <div>
              <p className="eyebrow">RELACIONES QUE IMPORTAN</p>
              <h2>Clientes destacados</h2>
            </div>
            <Link className="text-link" href={`${basePath}/customers`}>
              <ArrowUpRight size={17} />
              <span className="sr-only">Ver clientes</span>
            </Link>
          </div>
          <div className="customer-highlights">
            {[customers[4], customers[0], customers[6]].map((customer) => (
              <Link
                href={`${basePath}/customers`}
                className="highlight-row"
                key={customer.id}
              >
                <span className="avatar">{customer.initials}</span>
                <div>
                  <strong>{customer.name}</strong>
                  <span>
                    {customer.trips} viajes · {customer.city}
                  </span>
                </div>
                <span className="highlight-spent">{money(customer.spent)}</span>
              </Link>
            ))}
          </div>
        </section>
      </div>
      <div className="editorial-note">
        <span className="eyebrow">SOLO VISTA PREVIA</span>
        <p>
          Todo lo que ves aquí es un ejemplo del diseño. La conexión con
          clientes, reservas y pagos reales será el siguiente paso.
        </p>
      </div>
    </>
  );
}
