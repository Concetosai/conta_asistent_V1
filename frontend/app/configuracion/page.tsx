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

export default function ConfiguracionPage() {
  const router = useRouter();
  const [active, setActive] = useState<string>("Configuración");
  const [mobileOpen, setMobileOpen] = useState<boolean>(false);
  const [notice, setNotice] = useState<string>("");
  const [enterprises, setEnterprises] = useState<EnterpriseItem[]>([
    { id: 1, nombre: "Norte Studio", rfc: "NSM210315AB1" },
    { id: 2, nombre: "Sur del Valle", rfc: "SUR200315CD2" },
    { id: 3, nombre: "Centro Norte", rfc: "CNM300315EF3" },
  ]);
  const [searchTerm, setSearchTerm] = useState("");

  const choose = (label: string) => {
    setActive(label);
    setMobileOpen(false);
    const item = nav.find(n => n.label === label);
    if (item?.href) {
      router.push(item.href);
    }
  };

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
            <button className="icon-button notification-button" aria-label="Notificaciones" onClick={() => setNotice(`Tienes ${enterprises.length} empresas registradas`)}><Bell size={19} /><i /></button>
            <div className="top-divider" />
            <button className="mini-profile" onClick={() => choose("Configuración")} aria-label="Perfil"><span className="avatar avatar-small">AM</span><ChevronDown size={15} /></button>
          </div>
        </header>

        <div className="content-wrap">
          {notice && <div className="notice" role="status">{notice}<button onClick={() => setNotice("")} aria-label="Cerrar"><X size={16} /></button></div>}

          <div className="welcome-row">
            <div>
              <div className="eyebrow"><Sparkles size={14} /> CONFIGURACIÓN</div>
              <h1>Configuración <span className="wave">✳</span></h1>
              <p className="welcome-subtitle">Administra tu empresa, usuarios y preferencias</p>
            </div>
            <button className="period-select" onClick={() => {}}><span className="period-dot" />Actual<ChevronDown size={16} /></button>
          </div>

          <section className="stats-grid" aria-label="Configuración general">
            <article className="stat-card"><div className="stat-top"><span className="stat-label">Empresas registradas</span><span className="stat-icon violet-icon"><Users size={18} /></span></div><div className="stat-value">{enterprises.length} <span className="value-unit">empresas</span></div><div className="stat-foot"><span className="trend"><TrendingUp size={14} /> 8.3%</span><span>vs. mes anterior</span></div></article>
            <article className="stat-card"><div className="stat-top"><span className="stat-label">Empleados</span><span className="stat-icon lime-icon"><Users size={18} /></span></div><div className="stat-value">1 <span className="value-unit">empleado</span></div><div className="stat-foot"><span className="trend"><TrendingUp size={14} /> 12.8%</span><span>vs. mes anterior</span></div></article>
            <article className="stat-card"><div className="stat-top"><span className="stat-label">Preferencias</span><span className="stat-icon lime-icon"><Settings2 size={18} /></span></div><div className="stat-value">12 <span className="value-unit">configuraciones</span></div><div className="stat-foot"><span className="trend"><TrendingUp size={14} /> 12.8%</span><span>vs. mes anterior</span></div></article>
          </section>

          <div className="dashboard-grid">
            <section className="panel revenue-panel" style={{minHeight: "unset", gridColumn: "1 / -1"}}>
              <div className="panel-heading">
                <div><h2>Configuración de empresa</h2><p>Modifica los datos de tu empresa y usuarios</p></div>
                <button className="more-button" aria-label="Más opciones"><MoreHorizontal /></button>
              </div>
              <div style={{display: "flex", gap: "8px", marginBottom: "16px", flexWrap: "wrap"}}>
                <div style={{display: "flex", gap: "8px", width: "100%"}}>
                  <input type="text" placeholder="Nombre de la empresa" value="Norte Studio" onChange={(e) => setNotice(`Nombre de empresa: ${e.target.value}`)} className="period-select" style={{width: "100%", justifyContent: "flex-start"}} />
                  <button className="more-button" aria-label="Filtros"><Filter size={18} /></button>
                </div>
              </div>
              <div style={{overflowX: "auto"}}>
                <table style={{width: "100%", borderCollapse: "collapse", fontSize: "12px"}}>
                  <thead>
                    <tr style={{borderBottom: "1px solid #e9eee9"}}>
                      <th style={{textAlign: "left", padding: "12px 8px", color: "#6e7b70", fontWeight: 600, fontSize: "10px"}}>Nombre</th>
                      <th style={{textAlign: "left", padding: "12px 8px", color: "#6e7b70", fontWeight: 600, fontSize: "10px"}}>RFC</th>
                      <th style={{textAlign: "left", padding: "12px 8px", color: "#6e7b70", fontWeight: 600, fontSize: "10px"}}>Estado</th>
                      <th style={{textAlign: "center", padding: "12px 8px", color: "#6e7b70", fontWeight: 600, fontSize: "10px"}}>Acciones</th>
                    </tr>
                  </thead>
                  <tbody>
                    {enterprises.map(e => (
                      <tr key={e.id} style={{borderBottom: "1px solid #f0f2f0"}}>
                        <td style={{padding: "12px 8px"}}><b>{e.nombre}</b></td>
                        <td style={{padding: "12px 8px", color: "#929c93", fontSize: "11px"}}>{e.rfc}</td>
                        <td style={{padding: "12px 8px", color: "#939d94", fontSize: "11px"}}>
                          <span style={{padding: "2px 8px", borderRadius: "4px", fontSize: "10px", fontWeight: 600, background: "#e7f6e7", color: "#32913c"}}>Activo</span>
                        </td>
                        <td style={{padding: "12px 8px", textAlign: "center"}}>
                          <div style={{display: "flex", gap: "4px", justifyContent: "center"}}>
                            <button onClick={() => setNotice(`Editar ${e.nombre}`)} className="text-link" style={{fontSize: "11px"}}><ChevronRight size={12} />Editar</button>
                            <button onClick={() => setNotice(`Eliminar ${e.nombre}`)} className="text-link" style={{fontSize: "11px"}}><ChevronRight size={12} />Eliminar</button>
                          </div>
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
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