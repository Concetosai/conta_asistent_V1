"use client";

import React, { useEffect, useState } from "react";
import {
  Bell,
  ChevronDown,
  ChevronRight,
  CircleHelp,
  Download,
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
  Upload,
  Users,
  Wallet,
  X,
} from "lucide-react";
import { useRouter } from "next/navigation";

type TxType = "income" | "expense";

interface TransactionItem {
  name: string;
  detail: string;
  date: string;
  amount: string;
  type: TxType;
  initials: string;
}

interface ReceiptItem {
  id: string;
  emisor: string;
  rfc: string;
  fecha: string;
  total: number;
  status: "pendiente" | "clasificado" | "rechazado";
  tipo: "gasto" | "inversion" | "servicio";
  xmlUrl?: string;
  pdfUrl?: string;
}

const API_URL = process.env.NEXT_PUBLIC_API_URL || "http://localhost:8083";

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

const INITIAL_RECEIPTS: ReceiptItem[] = [
  {
    id: "rec-001",
    emisor: "Office Depot de México",
    rfc: "ODM120315AB1",
    fecha: "2026-11-28",
    total: 2340.50,
    status: "pendiente",
    tipo: "gasto",
  },
  {
    id: "rec-002",
    emisor: "Uber México",
    rfc: "UBE210315CD2",
    fecha: "2026-11-27",
    total: 185.00,
    status: "pendiente",
    tipo: "servicio",
  },
  {
    id: "rec-003",
    emisor: "Amazon México",
    rfc: "AMX180315EF3",
    fecha: "2026-11-25",
    total: 1250.00,
    status: "clasificado",
    tipo: "inversion",
  },
];

const INITIAL_TRANSACTIONS: TransactionItem[] = [
  {
    initials: "MC",
    name: "Marketing Creativo MX",
    detail: "Factura emitida · FAC-0248",
    date: "Hoy, 10:42",
    amount: "+$18,560.00",
    type: "income",
  },
  {
    initials: "OD",
    name: "Office Depot de México",
    detail: "Recibo procesado · Gastos de oficina",
    date: "Ayer, 16:18",
    amount: "-$2,340.50",
    type: "expense",
  },
  {
    initials: "DS",
    name: "Diseño Studio",
    detail: "Factura emitida · FAC-0247",
    date: "18 jun, 12:06",
    amount: "+$32,800.00",
    type: "income",
  },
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

export default function CostosPage() {
  const router = useRouter();
  const [active, setActive] = useState<string>("Costos");
  const [mobileOpen, setMobileOpen] = useState<boolean>(false);
  const [notice, setNotice] = useState<string>("");
  const [transactions, setTransactions] = useState<TransactionItem[]>(INITIAL_TRANSACTIONS);
  const [filterStatus, setFilterStatus] = useState<"all" | "ingreso" | "egreso" | "anulado">("all");
  const [searchTerm, setSearchTerm] = useState("");

  const choose = (label: string) => {
    setActive(label);
    setMobileOpen(false);
    const item = nav.find(n => n.label === label);
    if (item?.href) {
      router.push(item.href);
    }
  };

  const filteredTransactions = transactions.filter(t => {
    const matchesStatus = filterStatus === "all" || 
      (t.type === "income" && filterStatus === "ingreso") ||
      (t.type === "expense" && filterStatus === "egreso") ||
      (t.type === "expense" && filterStatus === "anulado");
    const matchesSearch = t.name.toLowerCase().includes(searchTerm.toLowerCase()) ||
                         t.detail.toLowerCase().includes(searchTerm.toLowerCase());
    return matchesStatus && matchesSearch;
  });

  const incomeCount = filteredTransactions.filter(t => t.type === "income").length;
  const expenseCount = filteredTransactions.filter(t => t.type === "expense").length;
  const totalAmount = filteredTransactions.reduce((sum, t) => sum + (t.type === "income" ? parseFloat(t.amount) : -parseFloat(t.amount.replace(/[^0-9.]/g, "") / 1000)), 0);

  return (
    <main className="app-shell">
      <aside className={`sidebar ${mobileOpen ? "sidebar-open" : ""}`}>
        <div className="sidebar-top">
          <Brand />
          <button className="close-nav" aria-label="Cerrar menú" onClick={() => setMobileOpen(false)}><X /></button>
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
            <button onClick={() => setNotice("Nuestro equipo te contactará pronto")}>Contactar soporte <ChevronRight size={14} /></button>
          </div>
          <div className="profile"><div className="avatar">AM</div><div className="profile-text"><b>Andrea Martínez</b><small>Administradora</small></div><MoreHorizontal size={19} /></div>
        </div>
      </aside>

      {mobileOpen && <button className="scrim" aria-label="Cerrar menú" onClick={() => setMobileOpen(false)} />}

      <section className="main-area">
        <header className="topbar">
          <button className="mobile-menu" aria-label="Abrir menú" onClick={() => setMobileOpen(true)}><Menu /></button>
          <div className="breadcrumbs"><span>Portal Empresarial</span><span className="crumb-sep">/</span><b>{active}</b><span className="portal-badge">EMPRESARIAL</span></div>
          <div className="top-actions">
            <button className="icon-button search-button" aria-label="Buscar" onClick={() => setNotice("Búsqueda rápida disponible")}><Search size={19} /></button>
            <button className="icon-button notification-button" aria-label="Notificaciones" onClick={() => setNotice(`${incomeCount} ingresos, ${expenseCount} egresos`)}><Bell size={19} /><i /></button>
            <div className="top-divider" />
            <button className="mini-profile" onClick={() => choose("Configuración")} aria-label="Perfil"><span className="avatar avatar-small">AM</span><ChevronDown size={15} /></button>
          </div>
        </header>

        <div className="content-wrap">
          {notice && <div className="notice" role="status">{notice}<button onClick={() => setNotice("")} aria-label="Cerrar"><X size={16} /></button></div>}

          <div className="welcome-row">
            <div>
              <div className="eyebrow"><Sparkles size={14} /> COSTOS</div>
              <h1>Gestión de costos <span className="wave">✳</span></h1>
              <p className="welcome-subtitle">Administra tus gastos, inversiones y servicios</p>
            </div>
            <button className="period-select" onClick={() => {}}><span className="period-dot" />Este mes<ChevronDown size={16} /></button>
          </div>

          <section className="stats-grid" aria-label="Resumen de costos">
            <article className="stat-card"><div className="stat-top"><span className="stat-label">Ingresos</span><span className="stat-icon lime-icon"><Wallet size={18} /></span></div><div className="stat-value">{incomeCount} <span className="value-unit">CFDI</span></div><div className="stat-foot"><span className="trend"><TrendingUp size={14} /> 12.8%</span><span>vs. mes anterior</span></div></article>
            <article className="stat-card"><div className="stat-top"><span className="stat-label">Gastos</span><span className="stat-icon amber-icon"><ReceiptText size={18} /></span></div><div className="stat-value">{expenseCount} <span className="value-unit">registrados</span></div><div className="stat-foot"><span className="trend"><TrendingUp size={14} /> 8.3%</span><span>vs. mes anterior</span></div></article>
            <article className="stat-card"><div className="stat-top"><span className="stat-label">Monto total</span><span className="stat-icon violet-icon"><Wallet size={18} /></span></div><div className="stat-value">${totalAmount.toLocaleString("es-MX", {minimumFractionDigits: 2})}</div><div className="stat-foot"><span className="trend"><TrendingUp size={14} /> 12.8%</span><span>vs. mes anterior</span></div></article>
            <article className="stat-card"><div className="stat-top"><span className="stat-label">Anulados</span><span className="stat-icon green-icon"><ShieldCheck size={18} /></span></div><div className="stat-value">0 <span className="value-unit">cancelados</span></div><div className="stat-foot"><span className="stat-secondary">Sin cancelaciones</span></div></article>
          </section>

          <div className="dashboard-grid">
            <section className="panel revenue-panel" style={{minHeight: "unset", gridColumn: "1 / -1"}}>
              <div className="panel-heading">
                <div><h2>Gastos y servicios</h2><p>Administra tus gastos operativos y de inversión</p></div>
                <button className="more-button" aria-label="Más opciones"><MoreHorizontal /></button>
              </div>
              <div style={{display: "flex", gap: "8px", marginBottom: "16px", flexWrap: "wrap"}}>
                <div style={{display: "flex", gap: "8px", width: "100%"}}>
                  <input type="file" accept=".xml" multiple className="sr-only" id="upload-costo" onChange={(e) => {
                    const files = Array.from(e.target.files || []);
                    setNotice(`${files.length} archivo(s) seleccionado(s) para procesar`);
                  }} />
                  <label htmlFor="upload-costo" className="quick-actions" style={{padding: "8px 12px", borderRadius: "9px", background: "#0b4f1f", color: "white", border: "none", cursor: "pointer"}}><span className="quick-icon quick-lime" style={{background: "rgba(255,255,255,0.2)"}}><FilePlus2 size={19} /></span><span><b>Subir gasto</b><small>XML o PDF</small></span></label>
                  <button className="more-button" aria-label="Filtros"><Filter size={18} /></button>
                </div>
              </div>
              <div style={{overflowX: "auto"}}>
                <table style={{width: "100%", borderCollapse: "collapse", fontSize: "12px"}}>
                  <thead>
                    <tr style={{borderBottom: "1px solid #e9eee9"}}>
                      <th style={{textAlign: "left", padding: "12px 8px", color: "#6e7b70", fontWeight: 600, fontSize: "10px"}}>Emisor/Proveedor</th>
                      <th style={{textAlign: "left", padding: "12px 8px", color: "#6e7b70", fontWeight: 600, fontSize: "10px"}}>RFC</th>
                      <th style={{textAlign: "left", padding: "12px 8px", color: "#6e7b70", fontWeight: 600, fontSize: "10px"}}>Fecha</th>
                      <th style={{textAlign: "right", padding: "12px 8px", color: "#6e7b70", fontWeight: 600, fontSize: "10px"}}>Total</th>
                      <th style={{textAlign: "left", padding: "12px 8px", color: "#6e7b70", fontWeight: 600, fontSize: "10px"}}>Tipo</th>
                      <th style={{textAlign: "left", padding: "12px 8px", color: "#6e7b70", fontWeight: 600, fontSize: "10px"}}>Estado</th>
                      <th style={{textAlign: "center", padding: "12px 8px", color: "#6e7b70", fontWeight: 600, fontSize: "10px"}}>Acciones</th>
                    </tr>
                  </thead>
                  <tbody>
                    {filteredTransactions.map(t => (
                      <tr key={t.name} style={{borderBottom: "1px solid #f0f2f0"}}>
                        <td style={{padding: "12px 8px"}}><b>{t.name}</b></td>
                        <td style={{padding: "12px 8px", color: "#929c93", fontSize: "11px"}}>{t.detail.split(" · ")[0]}</td>
                        <td style={{padding: "12px 8px", color: "#939d94", fontSize: "11px"}}>{new Date(t.date).toLocaleDateString("es-MX", {day: "2-digit", month: "short", year: "numeric"})}</td>
                        <td style={{padding: "12px 8px", textAlign: "right", fontWeight: 750}}>{t.amount}</td>
                        <td style={{padding: "12px 8px"}}><span style={{padding: "2px 8px", borderRadius: "4px", fontSize: "10px", fontWeight: 600, background: t.type === "income" ? "#eff9e7" : t.type === "expense" ? "#fdeaea" : "#edf4ff", color: t.type === "income" ? "#488e2d" : t.type === "expense" ? "#bd7900" : "#5c86ca"}}>{t.type === "income" ? "Ingreso" : "Egreso"}</span></td>
                        <td style={{padding: "12px 8px"}}><span style={{padding: "2px 8px", borderRadius: "4px", fontSize: "10px", fontWeight: 600, background: t.type === "income" ? "#eff9e7" : t.type === "expense" ? "#fdeaea" : "#edf4ff", color: t.type === "income" ? "#488e2d" : t.type === "expense" ? "#bd7900" : "#5c86ca"}}>{t.type === "income" ? "Emitido" : "Pendiente"}</span></td>
                        <td style={{padding: "12px 8px", textAlign: "center"}}>
                          <div style={{display: "flex", gap: "4px", justifyContent: "center"}}>
                            {t.type === "income" && <button onClick={() => setNotice(`Ingreso registrado: ${t.name}`)} className="text-link" style={{fontSize: "11px"}}><ChevronRight size={12} />Ver</button>}
                            {t.type === "expense" && <button onClick={() => setNotice(`Gasto registrado: ${t.name}`)} className="text-link" style={{fontSize: "11px"}}><ChevronRight size={12} />Ver</button>}
                          </div>
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
                {filteredTransactions.length === 0 && <div style={{padding: "40px", textAlign: "center", color: "#9aa49b"}}>No hay transacciones que coincidan con el filtro</div>}
              </div>
            </section>
          </div>

          <footer className="footer-note"><span>CONTA AGENT <i>·</i> Portal Empresarial</span><span>Tu información, siempre al día <span className="footer-heart">♥</span></span></footer>
        </div>

        <nav className="bottom-nav" aria-label="Navegación móvil">
          {[{label:"Inicio",icon:LayoutDashboard},{label:"Recibos",icon:ReceiptText},{label:"Facturas",icon:FileText},{label:"Costos",icon:Wallet},{label:"Clientes",icon:Users},{label:"Más",icon:MoreHorizontal}].map(({label,icon:Icon})=> <button key={label} onClick={()=>label==="Más"?setMobileOpen(true):choose(label)} className={active===label?"bottom-active":""}><Icon size={19}/><span>{label}</span></button>)}
        </nav>
      </section>
    </main>
  );
}