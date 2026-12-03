"use client"

import { useState } from "react"
import {
  Bell,
  ChevronDown,
  ChevronRight,
  CircleHelp,
  FilePlus2,
  FileText,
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
  Upload,
  Users,
  Wallet,
  X,
} from "lucide-react"

const nav = [
  { label: "Inicio", icon: LayoutDashboard, href: "/" },
  { label: "Recibos", icon: ReceiptText, count: "3", href: "/recibos" },
  { label: "Facturas", icon: FileText, count: "24", href: "/facturas" },
  { label: "Costos", icon: Wallet, count: "12", href: "/costos" },
  { label: "Clientes", icon: Users, count: "48", href: "/clientes" },
  { label: "Productos", icon: Package, count: "156", href: "/productos" },
  { label: "Mi situación SAT", icon: ShieldCheck, count: null, href: "/sat" },
  { label: "Configuración", icon: Settings2, count: null, href: "/configuracion" },
]

const transactions = [
  { initials: "MC", name: "Marketing Creativo MX", detail: "Factura emitida · FAC-0248", date: "Hoy, 10:42", amount: "+$18,560.00", type: "income" as const },
  { initials: "OF", name: "Office Depot de México", detail: "Recibo procesado · Gastos de oficina", date: "Ayer, 16:18", amount: "−$2,340.50", type: "expense" as const },
  { initials: "DS", name: "Diseño Studio", detail: "Factura emitida · FAC-0247", date: "18 jun, 12:06", amount: "+$32,800.00", type: "income" as const },
]

const chartPoints = "M0 150 C40 144 48 130 75 137 S120 105 150 120 S195 82 225 98 S270 112 300 78 S345 89 375 61 S420 72 450 49 S495 73 525 38 S570 45 600 25 S635 32 650 18"

function Brand() {
  return (
    <div className="brand">
      <img
        className="brand-logo"
        src="https://hebbkx1anhila5yf.public.blob.vercel-storage.com/Logo%20corporativo%20CONTA%20AGENT-36qwgjWoy2yWG51vFlvME4UW65Uz30.png"
        alt="CONTA AGENT — Tu aliado contable inteligente"
      />
    </div>
  )
}

export default function Dashboard() {
  const [active, setActive] = useState("Inicio")
  const [period, setPeriod] = useState("Este mes")
  const [mobileOpen, setMobileOpen] = useState(false)
  const [notice, setNotice] = useState("")

  const choose = (label: string) => {
    setActive(label)
    setMobileOpen(false)
    if (label !== "Inicio") setNotice(`${label}: vista de demostración`)
  }

  const facturacionEntera = "184,250"
  const facturacionDelta = 12.8
  const facturasCount = 24
  const facturasDelta = 8.3
  const recibosCount = 3
  const incomeCount = transactions.filter((t) => t.type === "income").length
  const expenseCount = transactions.filter((t) => t.type === "expense").length

  return (
    <main className="app-shell">
      <aside className={`sidebar ${mobileOpen ? "sidebar-open" : ""}`}>
        <div className="sidebar-top">
          <Brand />
          <button className="close-nav" aria-label="Cerrar menú" onClick={() => setMobileOpen(false)}>
            <X />
          </button>
        </div>

        <div className="workspace-label">TU NEGOCIO</div>
        <div className="company-switch">
          <div className="company-logo">N</div>
          <div className="company-info"><b>Norte Studio</b><small>NSM210315AB1</small></div>
          <ChevronDown size={15} />
        </div>

        <div className="workspace-label menu-label">MENÚ PRINCIPAL</div>
        <nav className="side-nav" aria-label="Navegación principal">
          {nav.map(({ label, icon: Icon, count }) => (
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
            <span>Portal Empresarial</span><span className="crumb-sep">/</span>
            <b>{active}</b><span className="portal-badge">EMPRESARIAL</span>
          </div>
          <div className="top-actions">
            <button className="icon-button search-button" aria-label="Buscar"><Search size={19} /></button>
            <button className="icon-button notification-button" aria-label="Notificaciones" onClick={() => setNotice("Tienes 3 recibos pendientes de revisar")}>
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
              <button onClick={() => setNotice("")} aria-label="Cerrar aviso"><X size={16} /></button>
            </div>
          )}

          <div className="welcome-row">
            <div>
              <div className="eyebrow"><Sparkles size={14} /> MIÉRCOLES, 2 DE DICIEMBRE, 2026</div>
              <h1>¡Hola, Andrea! <span className="wave">✳</span></h1>
              <p className="welcome-subtitle">Aquí tienes el resumen de tu negocio.</p>
            </div>
            <button className="period-select" onClick={() => setPeriod(period === "Este mes" ? "Último trimestre" : "Este mes")}>
              <span className="period-dot" />{period}<ChevronDown size={16} />
            </button>
          </div>

          <section className="stats-grid" aria-label="Resumen del mes">
            <article className="stat-card">
              <div className="stat-top"><span className="stat-label">Facturación del mes</span><span className="stat-icon lime-icon"><Wallet size={18} /></span></div>
              <div className="stat-value">${facturacionEntera}<span>.00</span></div>
              <div className="stat-foot"><span className="trend"><TrendingUp size={14} /> {facturacionDelta}%</span><span>vs. mes anterior</span></div>
            </article>
            <article className="stat-card">
              <div className="stat-top"><span className="stat-label">Facturas emitidas</span><span className="stat-icon violet-icon"><FileText size={18} /></span></div>
              <div className="stat-value">{facturasCount} <span className="value-unit">CFDI</span></div>
              <div className="stat-foot"><span className="trend"><TrendingUp size={14} /> {facturasDelta}%</span><span>vs. mes anterior</span></div>
            </article>
            <article className="stat-card">
              <div className="stat-top"><span className="stat-label">Recibos por revisar</span><span className="stat-icon amber-icon"><ReceiptText size={18} /></span></div>
              <div className="stat-value">{String(recibosCount).padStart(2, "0")} <span className="value-unit">pendientes</span></div>
              <div className="stat-foot"><span className="stat-secondary">Listos para clasificar</span><button className="text-link" onClick={() => choose("Recibos")}>Revisar <ChevronRight size={14} /></button></div>
            </article>
            <article className="stat-card sat-stat">
              <div className="stat-top"><span className="stat-label">Situación ante el SAT</span><span className="stat-icon green-icon"><ShieldCheck size={18} /></span></div>
              <div className="sat-status"><span className="sat-check">✓</span><strong>Al corriente</strong></div>
              <div className="stat-foot"><span className="stat-secondary">Opinión positiva · 18 jun 2025</span><button className="text-link" onClick={() => choose("Mi situación SAT")}>Ver detalle <ChevronRight size={14} /></button></div>
            </article>
          </section>

          <div className="dashboard-grid">
            <section className="panel revenue-panel">
              <div className="panel-heading">
                <div><h2>Ingresos del negocio</h2><p>Así se mueve tu facturación</p></div>
                <button className="more-button" aria-label="Más opciones"><MoreHorizontal /></button>
              </div>
              <div className="revenue-legend">
                <span><i className="legend-current" />Este año</span>
                <span><i className="legend-prior" />Año anterior</span>
                <b>${facturacionEntera}</b>
                <small>+{facturacionDelta}%</small>
              </div>
              <div className="chart">
                <div className="chart-y"><span>$200k</span><span>$150k</span><span>$100k</span><span>$50k</span><span>$0</span></div>
                <div className="chart-body">
                  <div className="chart-gridline" /><div className="chart-gridline" /><div className="chart-gridline" /><div className="chart-gridline" />
                  <svg className="chart-svg" viewBox="0 0 650 190" preserveAspectRatio="none" aria-label="Gráfica de ingresos de enero a diciembre">
                    <defs>
                      <linearGradient id="fillGreen" x1="0" x2="0" y1="0" y2="1">
                        <stop offset="0%" stopColor="#7fe030" stopOpacity=".22" />
                        <stop offset="100%" stopColor="#7fe030" stopOpacity="0" />
                      </linearGradient>
                    </defs>
                    <path className="chart-area" d={chartPoints + " L650 190 L0 190Z"} />
                    <path className="chart-line" d={chartPoints} />
                  </svg>
                </div>
                <div className="chart-x">
                  {["Ene","Feb","Mar","Abr","May","Jun","Jul","Ago","Sep","Oct","Nov","Dic"].map((m) => <span key={m}>{m}</span>)}
                </div>
              </div>
            </section>

            <section className="panel actions-panel">
              <div className="panel-heading">
                <div><h2>Accesos rápidos</h2><p>Lo que necesitas, a un clic</p></div>
                <span className="spark-small"><Sparkles size={15} /></span>
              </div>
              <div className="quick-actions">
                <button onClick={() => choose("Nueva factura")}><span className="quick-icon quick-lime"><FilePlus2 size={19} /></span><span><b>Emitir factura</b><small>Crea un CFDI nuevo</small></span><ChevronRight size={16} /></button>
                <button onClick={() => choose("Recibos")}><span className="quick-icon quick-purple"><Upload size={19} /></span><span><b>Subir un recibo</b><small>Digitaliza tus gastos</small></span><ChevronRight size={16} /></button>
                <button onClick={() => choose("Descarga SAT")}><span className="quick-icon quick-blue"><ShieldCheck size={19} /></span><span><b>Descargar del SAT</b><small>Consulta tus CFDI</small></span><ChevronRight size={16} /></button>
              </div>
              <div className="assistant-tip">
                <div className="tip-spark"><Sparkles size={16} /></div>
                <p><b>Un consejo para ti</b><br />Llevas un {facturacionDelta}% más de ingresos que el mes pasado. ¡Buen trabajo!</p>
              </div>
            </section>
          </div>

          <section className="panel movements-panel">
            <div className="panel-heading movements-heading">
              <div><h2>Actividad reciente</h2><p>Lo último que ha pasado en tu negocio</p></div>
              <button className="all-link" onClick={() => choose("Facturas")}>Ver todo <ChevronRight size={15} /></button>
            </div>
            <div className="transaction-list">
              {transactions.map((t) => (
                <div className="transaction" key={t.name}>
                  <div className={`transaction-avatar ${t.type === "income" ? "income-avatar" : "expense-avatar"}`}>{t.initials}</div>
                  <div className="transaction-info"><b>{t.name}</b><span>{t.detail}</span></div>
                  <span className="transaction-date">{t.date}</span>
                  <strong className={t.type === "income" ? "amount-income" : "amount-expense"}>{t.amount}</strong>
                  <button className="row-more" aria-label={`Opciones de ${t.name}`}><MoreHorizontal size={19} /></button>
                </div>
              ))}
            </div>
          </section>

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
            { label: "Más", icon: MoreHorizontal },
          ].map(({ label, icon: Icon }) => (
            <button key={label} onClick={() => (label === "Más" ? setMobileOpen(true) : choose(label))} className={active === label ? "bottom-active" : ""}>
              <Icon size={19} /><span>{label}</span>
            </button>
          ))}
        </nav>
      </section>
    </main>
  )
}
