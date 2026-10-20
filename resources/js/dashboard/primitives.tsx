import {
  useEffect,
  useId,
  useRef,
  type ButtonHTMLAttributes,
  type ReactNode,
} from "react";
import { Download, Search, X, ArrowRight } from "lucide-react";

export function Button({
  children,
  className = "",
  variant = "primary",
  ...props
}: ButtonHTMLAttributes<HTMLButtonElement> & {
  variant?: "primary" | "secondary" | "ghost";
}) {
  return (
    <button className={`button button-${variant} ${className}`} {...props}>
      {children}
    </button>
  );
}

export function PageHeader({
  eyebrow,
  title,
  description,
  actions,
}: {
  eyebrow: string;
  title: string;
  description: string;
  actions?: ReactNode;
}) {
  return (
    <header className="page-heading">
      <div>
        <p className="eyebrow">{eyebrow}</p>
        <h1>{title}</h1>
        <p className="page-description">{description}</p>
      </div>
      <div className="heading-actions">{actions}</div>
    </header>
  );
}

export function Pill({
  children,
  tone = "neutral",
}: {
  children: ReactNode;
  tone?: "neutral" | "gold" | "green" | "amber" | "dark";
}) {
  return <span className={`pill pill-${tone}`}>{children}</span>;
}

export function SearchField({
  value,
  onChange,
  placeholder = "Buscar...",
}: {
  value: string;
  onChange: (value: string) => void;
  placeholder?: string;
}) {
  return (
    <label className="search-field">
      <Search size={16} aria-hidden="true" />
      <span className="sr-only">{placeholder}</span>
      <input
        type="search"
        value={value}
        onChange={(event) => onChange(event.target.value)}
        placeholder={placeholder}
      />
    </label>
  );
}

export function Select({
  label,
  value,
  onChange,
  options,
}: {
  label: string;
  value: string;
  onChange: (value: string) => void;
  options: string[];
}) {
  return (
    <label className="select-field">
      <span className="sr-only">{label}</span>
      <select
        aria-label={label}
        value={value}
        onChange={(event) => onChange(event.target.value)}
      >
        {options.map((option) => (
          <option key={option}>{option}</option>
        ))}
      </select>
    </label>
  );
}

export function Empty({
  title = "No hay resultados",
  description = "Prueba con otra búsqueda o cambia los filtros.",
}: {
  title?: string;
  description?: string;
}) {
  return (
    <div className="empty-state">
      <Search size={26} aria-hidden="true" />
      <h3>{title}</h3>
      <p>{description}</p>
    </div>
  );
}

export function Dialog({
  title,
  children,
  onClose,
  wide = false,
  eyebrow = "Datos de ejemplo",
}: {
  title: string;
  children: ReactNode;
  onClose: () => void;
  wide?: boolean;
  eyebrow?: string;
}) {
  const ref = useRef<HTMLDialogElement>(null);
  const titleId = useId();
  useEffect(() => {
    const previous =
      document.activeElement instanceof HTMLElement
        ? document.activeElement
        : null;
    const dialog = ref.current;
    dialog?.showModal();
    return () => {
      dialog?.close();
      previous?.focus();
    };
  }, []);
  return (
    <dialog
      ref={ref}
      className={`detail-dialog ${wide ? "dialog-wide" : ""}`}
      aria-labelledby={titleId}
      onCancel={(event) => {
        event.preventDefault();
        onClose();
      }}
      onClick={(event) => {
        if (event.target === ref.current) onClose();
      }}
    >
      <div className="dialog-heading">
        <div>
          <p className="eyebrow">{eyebrow}</p>
          <h2 id={titleId}>{title}</h2>
        </div>
        <Button variant="ghost" onClick={onClose} aria-label="Cerrar diálogo">
          <X size={20} />
        </Button>
      </div>
      {children}
    </dialog>
  );
}

export function SampleNote({
  children = "Los cambios son borradores de esta vista previa. No se guardan ni se envían; se descartan al recargar.",
}: {
  children?: ReactNode;
}) {
  return <p className="sample-note">{children}</p>;
}

export function ExportButton({
  name,
  headers,
  rows,
}: {
  name: string;
  headers: string[];
  rows: (string | number)[][];
}) {
  const download = () => {
    const escape = (value: string | number) => {
      const text = String(value);
      // Spreadsheet formula injection is neutralized even for future local form values.
      return `"${(/^[\s]*[=+@\-]|^[\t\r\n]/.test(text) ? `'${text}` : text).replaceAll('"', '""')}"`;
    };
    const csv =
      "\uFEFF" +
      [headers, ...rows].map((row) => row.map(escape).join(",")).join("\r\n");
    const url = URL.createObjectURL(
      new Blob([csv], { type: "text/csv;charset=utf-8;" }),
    );
    const anchor = document.createElement("a");
    anchor.href = url;
    anchor.download = `ejemplo-${name}.csv`;
    anchor.click();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
  };
  return (
    <Button variant="secondary" onClick={download}>
      <Download size={15} /> Exportar ejemplo
    </Button>
  );
}

export function Pagination({
  page,
  pages,
  onChange,
  count,
}: {
  page: number;
  pages: number;
  onChange: (page: number) => void;
  count: number;
}) {
  return (
    <div className="pagination">
      <span>{count} registros de ejemplo</span>
      <div>
        <Button
          variant="ghost"
          disabled={page === 1}
          onClick={() => onChange(page - 1)}
        >
          Anterior
        </Button>
        <span>
          {page} / {Math.max(1, pages)}
        </span>
        <Button
          variant="ghost"
          disabled={page >= pages}
          onClick={() => onChange(page + 1)}
        >
          Siguiente <ArrowRight size={14} />
        </Button>
      </div>
    </div>
  );
}

export function MetricStrip({
  items,
  label = "Métricas de ejemplo",
}: {
  items: { label: string; value: string; detail: string }[];
  label?: string;
}) {
  return (
    <section className="metric-strip" aria-label={label}>
      {items.map((item) => (
        <div className="metric" key={item.label}>
          <span className="metric-label">{item.label}</span>
          <strong>{item.value}</strong>
          <span className="metric-detail">{item.detail}</span>
        </div>
      ))}
    </section>
  );
}

export function Field({
  label,
  children,
  hint,
}: {
  label: string;
  children: ReactNode;
  hint?: string;
}) {
  return (
    <label className="form-field">
      <span>{label}</span>
      {children}
      {hint && <small>{hint}</small>}
    </label>
  );
}
