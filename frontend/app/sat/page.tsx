"use client";

import React, { useState } from "react";
import {
  Bell,
  ChevronDown,
  ChevronRight,
  CircleHelp,
  FilePlus2,
  FileText,
  Filter,
  LayoutDashboard,
  Menu,
  MoreHorizontal,
  Package,
  ReceiptText,
  Search,
  Settings2,
  ShieldCheck,
  Sparkles,
  TrendingUp,
  Users,
  Wallet,
  X,
} from "lucide-react";
import { useRouter } from "next/navigation";

interface SatRow {
  name: string;
  date: string;
  status: string;
  actions: React.ReactNode;
}

const nav = [
  { label: "Inicio", icon: LayoutDashboard, href: "/" },
  { label: "Recibos", icon: ReceiptText, count: "3", href: "/recibos" },
  { label: "Facturas", icon: FileText, count: "24", href: "/facturas" },
  { label: "Costos", icon: Wallet, count: "12", href: "/costos" },
  { label: "Clientes", icon: Users, count: "48", href: "/clientes" },
  { label: "Productos", icon: Package, count: "156", href: "/productos" },
  { label: "Mi situación SAT", icon: ShieldCheck, count: null, href: "/sat" },
  { label: "Configuración", icon: Settings2, count: null, href: "/configuracion" },
];

function Brand() {
  return (
    <div className="brand">
      <img
        className="brand-logo"
        src="https://hebbkx1anhila5yf.public.blob.vercel-storage.com/Logo%20corporativo%20CONTA%20AGENT-36qwgjWoy2yWG51vFlvME4UW65Uz30.png"
        alt="CONTA AGENT — Tu aliado contable inteligente"
      />
    </div>
  );
}

export default function SATPage() {
  const router = useRouter();
  const [active, setActive] = useState<string>("Mi situación SAT");
  const [mobileOpen, setMobileOpen] = useState<boolean>(false);
  const [notice, setNotice] = useState<string>("");
  const [status] = useState<"Al corriente" | "En revisión" | "En mora" | "Suspendido">("Al corriente");
  const [lastConsultation] = useState("18 jun 2025");

  const choose = (label: string) => {
    setActive(label);
    setMobileOpen(false);
    const item = nav.find((n) => n.label === label);
    if (item?.href) router.push(item.href);
  };

  const rows: SatRow[] = [
    {
      name: "Consulta de estado",
      date: "Hoy, 14:30",
      status: "Al corriente",
      actions: (
        <div style={{ display: "flex", gap: "8px", justifyContent: "center" }}>
          <button onClick={() => setNotice("Consultando tu estado fiscal...")} className="text-link" style={{ fontSize: "11px" }}>
            <ChevronRight size={12} />Ver estado
          </button>
          <button onClick={() => setNotice("Consultando tus CFDI...")} className="text-link" style={{ fontSize: "11px" }}>
            <ChevronRight size={12} />Ver CFDI
          </button>
        </div>
      ),
    },
    {
      name: "Consulta de mora",
      date: "15 jun 2025, 16:15",
      status: "Al corriente",
      actions: (
        <div style={{ display: "flex", gap: "8px", justifyContent: "center" }}>
          <button onClick={() => setNotice("Consultando tu situación...")} className="text-link" style={{ fontSize: "11px" }}>
            <ChevronRight size={12} />Ver mora
          </button>
          <button onClick={() => setNotice("Consultando tus CFDI...")} className="text-link" style={{ fontSize: "11px" }}>
            <ChevronRight size={12} />Ver CFDI
          </button>
        </div>
      ),
    },
  ];

  return (
    <main className="app-shell">
      <aside className={`sidebar ${mobileOpen ? "sidebar-open" : ""}`}>
        <div className="sidebar-top">
          <Brand />
          <button className="close-nav" aria-label="Cerrar menú" onClick={() => setMobileOpen(false)}>
            <X />
          </button>
        </div>
        <div className="business-box">
          <div className="business-avatar">N</div>
          <div className="business-meta">
            <b>Norte Studio</b>
            <small>NSM210315AB1</small>
          </div>
        </div>
        <nav className="side-nav" aria-label="Navegación principal">
          {nav.map(({ label, icon: Icon, count, href }) => (
            <button key={label} onClick={() => choose(label)} className={`nav-item ${active === label ? "nav-active" : ""}`}>
              <Icon size={19} />
              <span>{label}</span>
              {count && <span className="nav-count">{count}</span>}
            </button>
          ))}
        </nav>
        <div className="sidebar-bottom">
          <div className="help-card">
            <div className="help-icon"><CircleHelp size={18} /></div>
            <b>¿Necesitas ayuda?</b>
            <p>Estamos aquí para acompañarte.</p>
            <button onClick={() => setNotice("Nuestro equipo te contactará pronto")}>
              Contactar soporte <ChevronRight size={14} />
            </button>
          </div>
          <div className="profile">
            <div className="avatar">AM</div>
            <div className="profile-text"><b>Andrea Martínez</b><small>Administradora</small></div>
            <MoreHorizontal size={19} />
          </div>
        </div>
      </aside>

      {mobileOpen && <button className="scrim" aria-label="Cerrar menú" onClick={() => setMobileOpen(false)} />}

      <section className="main-area">
        <header className="topbar">
          <button className="mobile-menu" aria-label="Abrir menú" onClick={() => setMobileOpen(true)}><Menu /></button>
          <div className="breadcrumbs">
            <span>Portal Empresarial</span>
            <span className="crumb-sep">/</span>
            <b>{active}</b>
            <span className="portal-badge">EMPRESARIAL</span>
          </div>
          <div className="top-actions">
            <button className="icon-button search-button" aria-label="Buscar" onClick={() => setNotice("Búsqueda rápida disponible")}>
              <Search size={19} />
            </button>
            <button className="icon-button notification-button" aria-label="Notificaciones" onClick={() => setNotice(`Situación SAT: ${status} - Última consulta: ${lastConsultation}`)}>
              <Bell size={19} /><i />
            </button>
            <div className="top-divider" />
            <button className="mini-profile" onClick={() => choose("Configuración")} aria-label="Perfil">
              <span className="avatar avatar-small">AM</span><ChevronDown size={15} />
            </button>
          </div>
        </header>

        <div className="content-wrap">
          {notice && (
            <div className="notice" role="status">
              {notice}
              <button onClick={() => setNotice("")} aria-label="Cerrar"><X size={16} /></button>
            </div>
          )}

          <div className="welcome-row">
            <div>
              <div className="eyebrow"><Sparkles size={14} /> SITUACIÓN SAT</div>
              <h1>Estado fiscal <span className="wave">✳</span></h1>
              <p className="welcome-subtitle">Verifica tu cumplimiento ante el SAT en tiempo real</p>
            </div>
            <button className="period-select" onClick={() => {}}><span className="period-dot" />Actual<ChevronDown size={16} /></button>
          </div>

          <section className="stats-grid" aria-label="Resumen SAT">
            <article className="stat-card">
              <div className="stat-top"><span className="stat-label">Estado actual</span><span className="stat-icon green-icon"><ShieldCheck size={18} /></span></div>
              <div className="stat-value">{status}</div>
              <div className="stat-foot"><span className="trend"><TrendingUp size={14} /> 100%</span><span>Cumplimiento total</span></div>
            </article>
            <article className="stat-card">
              <div className="stat-top"><span className="stat-label">Última consulta</span><span className="stat-icon violet-icon"><CircleHelp size={18} /></span></div>
              <div className="stat-value">{lastConsultation}</div>
              <div className="stat-foot"><span className="trend"><TrendingUp size={14} /> 100%</span><span>Última actualización</span></div>
            </article>
            <article className="stat-card">
              <div className="stat-top"><span className="stat-label">Opinión</span><span className="stat-icon green-icon"><ShieldCheck size={18} /></span></div>
              <div className="stat-value">Opinión positiva</div>
              <div className="stat-foot"><span className="stat-secondary">Clasificado como cumplido</span></div>
            </article>
          </section>

          <div className="dashboard-grid">
            <section className="panel revenue-panel" style={{ minHeight: "unset", gridColumn: "1 / -1" }}>
              <div className="panel-heading">
                <div><h2>Consultas SAT</h2><p>Realiza consultas y descargas de tus CFDI</p></div>
                <button className="more-button" aria-label="Más opciones"><MoreHorizontal /></button>
              </div>
              <div style={{ display: "flex", gap: "8px", marginBottom: "16px", flexWrap: "wrap" }}>
                <div style={{ display: "flex", gap: "8px", width: "100%" }}>
                  <input
                    type="file"
                    accept=".xml,.pdf"
                    multiple
                    className="sr-only"
                    id="upload-sat"
                    onChange={(e) => {
                      const files = Array.from(e.target.files || []);
                      setNotice(`${files.length} archivo(s) seleccionado(s) para procesar`);
                    }}
                  />
                  <label
                    htmlFor="upload-sat"
                    className="quick-actions"
                    style={{ padding: "8px 12px", borderRadius: "9px", background: "#0b4f1f", color: "white", border: "none", cursor: "pointer" }}
                  >
                    <span className="quick-icon quick-lime" style={{ background: "rgba(255,255,255,0.2)" }}>
                      <FilePlus2 size={19} />
                    </span>
                    <span><b>Consultar SAT</b><small>XML o PDF</small></span>
                  </label>
                  <button className="more-button" aria-label="Filtros"><Filter size={18} /></button>
                </div>
              </div>
              <div style={{ overflowX: "auto" }}>
                <table style={{ width: "100%", borderCollapse: "collapse", fontSize: "12px" }}>
                  <thead>
                    <tr style={{ borderBottom: "1px solid #e9eee9" }}>
                      <th style={{ textAlign: "left", padding: "12px 8px", color: "#6e7b70", fontWeight: 600, fontSize: "10px" }}>Tipo</th>
                      <th style={{ textAlign: "left", padding: "12px 8px", color: "#6e7b70", fontWeight: 600, fontSize: "10px" }}>Fecha</th>
                      <th style={{ textAlign: "right", padding: "12px 8px", color: "#6e7b70", fontWeight: 600, fontSize: "10px" }}>Estado</th>
                      <th style={{ textAlign: "center", padding: "12px 8px", color: "#6e7b70", fontWeight: 600, fontSize: "10px" }}>Acciones</th>
                    </tr>
                  </thead>
                  <tbody>
                    {rows.map((r) => (
                      <tr key={r.name} style={{ borderBottom: "1px solid #f0f2f0" }}>
                        <td style={{ padding: "12px 8px" }}><b>{r.name}</b></td>
                        <td style={{ padding: "12px 8px", color: "#929c93", fontSize: "11px" }}>{r.date}</td>
                        <td style={{ padding: "12px 8px", textAlign: "right" }}>{r.status}</td>
                        <td style={{ padding: "12px 8px", textAlign: "center" }}>{r.actions}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            </section>
          </div>

          <footer className="footer-note">
            <span>CONTA AGENT <i>·</i> Portal Empresarial</span>
            <span>Tu información, siempre al día <span className="footer-heart">♥</span></span>
          </footer>
        </div>

        <nav className="bottom-nav" aria-label="Navegación móvil">
          {[
            { label: "Inicio", icon: LayoutDashboard },
            { label: "Recibos", icon: ReceiptText },
            { label: "Facturas", icon: FileText },
            { label: "Costos", icon: Wallet },
            { label: "Clientes", icon: Users },
            { label: "Más", icon: MoreHorizontal },
          ].map(({ label, icon: Icon }) => (
            <button key={label} onClick={() => (label === "Más" ? setMobileOpen(true) : choose(label))} className={active === label ? "bottom-active" : ""}>
              <Icon size={19} /><span>{label}</span>
            </button>
          ))}
        </nav>
      </section>
    </main>
  );
}
