import { useEffect, useRef, useState, type ReactNode } from "react";
import { Link, router } from "@inertiajs/react";
import {
  ArrowUpRight,
  ChevronDown,
  Menu,
  PanelLeftClose,
  Sparkles,
  LogOut,
  X,
} from "lucide-react";
import { navigation, sectionTitle } from "./navigation";
import { Button } from "./primitives";
import type { Administrator } from "./live/identity";

export default function Shell({
  section,
  children,
  mode = "preview",
  authUser,
  basePath = "/preview/admin",
}: {
  section: string;
  children: ReactNode;
  mode?: "preview" | "live";
  authUser?: Administrator;
  basePath?: string;
}) {
  const [mobileOpen, setMobileOpen] = useState(false);
  const [mobile, setMobile] = useState(false);
  const [loggingOut, setLoggingOut] = useState(false);
  const navRef = useRef<HTMLElement>(null);
  const menuRef = useRef<HTMLButtonElement>(null);
  useEffect(() => {
    const query = matchMedia("(max-width: 850px)");
    const update = () => {
      setMobile(query.matches);
      if (!query.matches) setMobileOpen(false);
    };
    update();
    query.addEventListener("change", update);
    return () => query.removeEventListener("change", update);
  }, []);
  useEffect(() => {
    if (!mobile || !mobileOpen) return;
    navRef.current?.querySelector<HTMLElement>("button, a")?.focus();
    return () => menuRef.current?.focus();
  }, [mobile, mobileOpen]);
  const [expanded, setExpanded] = useState<string[]>([
    "Fidelidad", "Campañas", ...(section.startsWith("pricing/") ? ["Pricing"] : []),
  ]);
  const toggle = (label: string) =>
    setExpanded((current) =>
      current.includes(label)
        ? current.filter((item) => item !== label)
        : [...current, label],
    );
  return (
    <div className="dashboard-shell">
      {mobileOpen && (
        <button
          className="nav-scrim"
          aria-label="Cerrar navegación"
          onClick={() => setMobileOpen(false)}
        />
      )}
      <aside
        ref={navRef}
        className={`sidebar ${mobileOpen ? "sidebar-open" : ""}`}
        aria-label="Navegación de administración"
        inert={mobile && !mobileOpen}
        aria-hidden={mobile && !mobileOpen ? true : undefined}
        role={mobile && mobileOpen ? "dialog" : undefined}
        aria-modal={mobile && mobileOpen ? true : undefined}
        onKeyDown={(event) => {
          if (!mobile || !mobileOpen) return;
          if (event.key === "Escape") {
            event.preventDefault();
            setMobileOpen(false);
          }
          if (event.key === "Tab") {
            const focusable = Array.from(
              navRef.current?.querySelectorAll<HTMLElement>(
                "a[href], button:not([disabled])",
              ) ?? [],
            );
            const first = focusable[0];
            const last = focusable.at(-1);
            if (event.shiftKey && document.activeElement === first) {
              event.preventDefault();
              last?.focus();
            }
            if (!event.shiftKey && document.activeElement === last) {
              event.preventDefault();
              first?.focus();
            }
          }
        }}
      >
        <div className="brand">
          <div className="brand-monogram">
            E<span>L</span>
          </div>
          <div>
            <span className="brand-name">ESCOBARE LUX</span>
            <span className="brand-subtitle">CUSTOMER EXPERIENCE</span>
          </div>
          <Button
            className="mobile-close"
            variant="ghost"
            onClick={() => setMobileOpen(false)}
            aria-label="Cerrar menú"
          >
            <X size={20} />
          </Button>
        </div>
        <div className="workspace-label">
          <span className="workspace-dot" /> Los Angeles{" "}
          <span className="workspace-line" />
        </div>
        <nav>
          {navigation.filter((item) => mode === "live" || !item.liveOnly).map((item) => (
            <div key={item.label} className={item.section === "reports" ? "nav-divider" : ""}>
              {item.children ? (
                <>
                  <button
                    className={`nav-link nav-group ${item.children.some((child) => child.section === section) ? "nav-group-current" : ""}`}
                    onClick={() => toggle(item.label)}
                    aria-expanded={expanded.includes(item.label)}
                  >
                    <item.icon size={17} strokeWidth={1.5} />
                    <span>{item.label}</span>
                    <ChevronDown
                      size={13}
                      className={
                        expanded.includes(item.label) ? "chevron-open" : ""
                      }
                    />
                  </button>
                  {expanded.includes(item.label) && (
                    <div className="nav-children">
                      {item.children.map((child) => (
                        <Link
                          key={child.section}
                          href={`${basePath}/${child.section}`}
                          className={`nav-child ${section === child.section ? "active" : ""}`}
                          aria-current={
                            section === child.section ? "page" : undefined
                          }
                          onClick={() => setMobileOpen(false)}
                        >
                          {child.label}
                        </Link>
                      ))}
                    </div>
                  )}
                </>
              ) : (
                <Link
                  href={`${basePath}/${item.section}`}
                  className={`nav-link ${section === item.section ? "active" : ""}`}
                  aria-current={section === item.section ? "page" : undefined}
                  onClick={() => setMobileOpen(false)}
                >
                  <item.icon size={17} strokeWidth={1.5} />
                  <span>{item.label}</span>
                  {section === item.section && <span className="active-dot" />}
                </Link>
              )}
            </div>
          ))}
        </nav>
        <div className="sidebar-footer">
          <Sparkles size={17} strokeWidth={1.3} />
          <div>
            <strong>
              {mode === "live" ? "Experiencia del cliente" : "Diseño del panel"}
            </strong>
            <span>
              {mode === "live" ? "Administración" : "Vista previa local"}
            </span>
          </div>
          <PanelLeftClose size={16} className="footer-icon" />
        </div>
      </aside>
      <div className="workspace">
        <div className="topbar">
          <div className="breadcrumb">
            <button
              ref={menuRef}
              className="button button-ghost mobile-menu"
              onClick={() => setMobileOpen(true)}
              aria-label="Abrir menú"
              aria-expanded={mobileOpen}
            >
              <Menu size={20} />
            </button>
            <span>Administración</span>
            <span className="breadcrumb-separator">/</span>
            <strong>{sectionTitle(section)}</strong>
          </div>
          {mode === "preview" ? (
            <div className="preview-badge">
              <span /> Vista previa{" "}
              <span className="preview-text">· Datos de ejemplo</span>
            </div>
          ) : (
            <div className="live-account">
              <span className="live-data-badge">Datos reales</span>
              <span className="live-account-name" title={authUser?.name}>
                {authUser?.name}
              </span>
              <Button
                variant="ghost"
                disabled={loggingOut}
                aria-label="Cerrar sesión"
                onClick={() =>
                  router.post(
                    "/admin/logout",
                    {},
                    {
                      onStart: () => setLoggingOut(true),
                      onFinish: () => setLoggingOut(false),
                    },
                  )
                }
              >
                <LogOut size={16} />{" "}
                <span className="live-logout-text">Salir</span>
              </Button>
            </div>
          )}
        </div>
        <main id="main-content">{children}</main>
        <footer className="workspace-footer">
          <span>
            ESCOBARE LUX <span className="footer-separator">/</span> Un estándar
            superior.
          </span>
          <span>
            Los Angeles, California <ArrowUpRight size={12} />
          </span>
        </footer>
      </div>
    </div>
  );
}
