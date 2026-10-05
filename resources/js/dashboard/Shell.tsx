import { useState, type ReactNode } from 'react';
import { Link } from '@inertiajs/react';
import { ArrowUpRight, ChevronDown, Menu, PanelLeftClose, Sparkles, X } from 'lucide-react';
import { navigation, sectionTitle } from './navigation';
import { Button } from './primitives';

export default function Shell({ section, children }: { section: string; children: ReactNode }) {
  const [mobileOpen, setMobileOpen] = useState(false);
  const [expanded, setExpanded] = useState<string[]>(['Fidelidad', 'Campañas']);
  const toggle = (label: string) => setExpanded((current) => current.includes(label) ? current.filter((item) => item !== label) : [...current, label]);
  return <div className="dashboard-shell">
    {mobileOpen && <button className="nav-scrim" aria-label="Cerrar navegación" onClick={() => setMobileOpen(false)} />}
    <aside className={`sidebar ${mobileOpen ? 'sidebar-open' : ''}`} aria-label="Navegación de administración">
      <div className="brand"><div className="brand-monogram">E<span>L</span></div><div><span className="brand-name">ESCOBARE LUX</span><span className="brand-subtitle">CUSTOMER EXPERIENCE</span></div><Button className="mobile-close" variant="ghost" onClick={() => setMobileOpen(false)} aria-label="Cerrar menú"><X size={20} /></Button></div>
      <div className="workspace-label"><span className="workspace-dot" /> Los Angeles <span className="workspace-line" /></div>
      <nav>{navigation.map((item, index) => <div key={item.label} className={index === 9 ? 'nav-divider' : ''}>
        {item.children ? <><button className={`nav-link nav-group ${item.children.some((child) => child.section === section) ? 'nav-group-current' : ''}`} onClick={() => toggle(item.label)} aria-expanded={expanded.includes(item.label)}><item.icon size={17} strokeWidth={1.5} /><span>{item.label}</span><ChevronDown size={13} className={expanded.includes(item.label) ? 'chevron-open' : ''} /></button>{expanded.includes(item.label) && <div className="nav-children">{item.children.map((child) => <Link key={child.section} href={`/admin/${child.section}`} className={`nav-child ${section === child.section ? 'active' : ''}`} aria-current={section === child.section ? 'page' : undefined} onClick={() => setMobileOpen(false)}>{child.label}</Link>)}</div>}</>
          : <Link href={`/admin/${item.section}`} className={`nav-link ${section === item.section ? 'active' : ''}`} aria-current={section === item.section ? 'page' : undefined} onClick={() => setMobileOpen(false)}><item.icon size={17} strokeWidth={1.5} /><span>{item.label}</span>{section === item.section && <span className="active-dot" />}</Link>}
      </div>)}</nav>
      <div className="sidebar-footer"><Sparkles size={17} strokeWidth={1.3} /><div><strong>Diseño del panel</strong><span>Vista previa local</span></div><PanelLeftClose size={16} className="footer-icon" /></div>
    </aside>
    <div className="workspace"><div className="topbar"><div className="breadcrumb"><Button className="mobile-menu" variant="ghost" onClick={() => setMobileOpen(true)} aria-label="Abrir menú" aria-expanded={mobileOpen}><Menu size={20} /></Button><span>Administración</span><span className="breadcrumb-separator">/</span><strong>{sectionTitle(section)}</strong></div><div className="preview-badge"><span /> Vista previa <span className="preview-text">· Datos de ejemplo</span></div></div>
      <main id="main-content">{children}</main>
      <footer className="workspace-footer"><span>ESCOBARE LUX <span className="footer-separator">/</span> Un estándar superior.</span><span>Los Angeles, California <ArrowUpRight size={12} /></span></footer>
    </div>
  </div>;
}
