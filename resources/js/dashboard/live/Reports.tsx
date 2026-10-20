import { router } from "@inertiajs/react";
import { Empty, PageHeader } from "../primitives";
import Customers from "./Customers";
import DateRange from "./DateRange";
import Trips from "./Trips";
import { money } from "./format";
import type { ReportsPage } from "./types";

export default function LiveReports({ data }: { data: ReportsPage }) {
  return (
    <>
      <PageHeader
        eyebrow="REPORTES"
        title="La perspectiva completa."
        description="Consulta la información registrada de clientes, viajes e importes."
      />
      <label className="form-field live-report-selector">
        <span>Tipo de reporte</span>
        <select
          value={data.report}
          onChange={(event) =>
            router.get("/admin/reports", { report: event.target.value })
          }
        >
          <option value="amounts">Importes registrados</option>
          <option value="trips">Reservas / Trips</option>
          <option value="customers">Clientes persistentes</option>
        </select>
      </label>
      {data.result.kind === "customers" ? (
        <Customers
          data={data.result}
          embedded
          endpoint="/admin/reports"
          extraQuery={{ report: data.report }}
        />
      ) : data.result.kind === "trips" ? (
        <Trips
          data={data.result}
          embedded
          endpoint="/admin/reports"
          extraQuery={{ report: data.report }}
        />
      ) : (
        <>
          <DateRange
            filters={data.result.filters}
            endpoint="/admin/reports"
            extraQuery={{ report: data.report }}
          />
          <section className="panel">
            <div className="panel-heading">
              <div>
                <p className="eyebrow">USD / POR ESTADO DE PAGO</p>
                <h2>Importes registrados</h2>
              </div>
            </div>
            <div className="table-scroll">
              <table>
                <caption className="sr-only">
                  Importes registrados por estado de pago
                </caption>
                <thead>
                  <tr>
                    <th>Estado de pago guardado</th>
                    <th>Viajes</th>
                    <th>Importe registrado · USD</th>
                  </tr>
                </thead>
                <tbody>
                  {data.result.items.map((item) => (
                    <tr key={item.paymentStatus}>
                      <td>{item.paymentStatus || "Sin registrar"}</td>
                      <td>{item.tripCount.toLocaleString("es-US")}</td>
                      <td className="numeric">
                        {money(item.recordedTotalMinor)}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
            {data.result.items.length === 0 && (
              <Empty
                title="Sin importes en este período"
                description="Consulta otro rango de fechas para ver los registros."
              />
            )}
          </section>
          <p className="live-data-note">
            Estos importes reflejan las reservas guardadas, incluidos pagos
            pendientes o sin pagar. No representan ingresos cobrados ni
            conciliación bancaria.
          </p>
        </>
      )}
    </>
  );
}
