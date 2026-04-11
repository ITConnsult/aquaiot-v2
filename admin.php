<?php require_once __DIR__ . '/includes/require_admin_session.php'; ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>AquaIOT — Painel Admin</title>
<link rel="apple-touch-icon" href="/aquaiot-v2/icons/icon-192.png?v=4">
<link rel="icon" type="image/png" sizes="192x192" href="/aquaiot-v2/icons/icon-192.png?v=4">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{
  --bg:#07111d;--bg2:#0b1927;--sidebar:rgba(6,15,24,.88);
  --card:rgba(14,32,53,.70);--card2:rgba(17,37,64,.70);--card-solid:#0e2035;--card2-solid:#112540;
  --rim:#1a3a5c;--rim2:rgba(0,180,255,.12);
  --cyan:#00b4ff;--cyan2:#0088cc;
  --green:#00d97e;--amber:#f5a623;--red:#f0445a;--purple:#8b5cf6;
  --txt:#d0e4f7;--txt2:#6b8fad;--txt3:#3d5f7a;
}
html{background:url('../image/img-fundo.webp') center/cover no-repeat fixed}
body{background:rgba(5,11,22,.80);color:var(--txt);font-family:'Inter',sans-serif;font-size:13px;display:flex;min-height:100vh}

/* ── SIDEBAR ── */
.sidebar{width:220px;min-height:100vh;background:var(--sidebar);border-right:1px solid rgba(0,180,255,.07);display:flex;flex-direction:column;flex-shrink:0;position:sticky;top:0;height:100vh;overflow-y:auto;overflow-x:hidden;transition:width .22s ease}
.sb-logo{padding:1.4rem 1.2rem 1rem;border-bottom:1px solid rgba(0,180,255,.07);display:flex;align-items:center;gap:.65rem;min-height:64px}
.sb-logo-text{font-size:.9rem;font-weight:800;letter-spacing:.04em;white-space:nowrap;overflow:hidden;transition:opacity .15s,width .22s}
.sb-logo-text span{color:var(--cyan)}
.sb-section{padding:.8rem .7rem .35rem;font-size:.58rem;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:var(--txt3);white-space:nowrap;overflow:hidden;transition:opacity .15s}
.sb-nav{flex:1;padding:0 .6rem}
.sb-item{display:flex;align-items:center;gap:.65rem;padding:.6rem .7rem;border-radius:7px;cursor:pointer;color:var(--txt2);font-size:.82rem;font-weight:500;transition:all .18s;margin-bottom:2px;text-decoration:none;border:none;background:none;width:100%;text-align:left;position:relative;white-space:nowrap}
.sb-item:hover{background:rgba(0,180,255,.06);color:var(--txt)}
.sb-item.active{background:linear-gradient(90deg,rgba(0,180,255,.14),rgba(0,180,255,.05));color:var(--cyan);border-left:2px solid var(--cyan);margin-left:-2px;padding-left:calc(.7rem + 2px)}
.sb-icon{width:15px;height:15px;flex-shrink:0;opacity:.75;transition:filter .18s,opacity .18s}
.sb-item:hover .sb-icon{opacity:1;filter:drop-shadow(0 0 4px var(--cyan))}
.sb-item.active .sb-icon{opacity:1;filter:drop-shadow(0 0 5px var(--cyan))}
.sb-label{overflow:hidden;transition:opacity .15s,max-width .22s;max-width:160px}
.sb-badge{margin-left:auto;background:var(--cyan);color:#04111e;font-size:.55rem;font-weight:800;padding:.15rem .42rem;border-radius:20px;transition:opacity .15s,max-width .15s,padding .15s,margin .15s}
.sb-badge.red{background:var(--red);color:#fff}
.sb-bottom{padding:.8rem;border-top:1px solid rgba(0,180,255,.07)}
.sb-user{display:flex;align-items:center;gap:.6rem;padding:.55rem .65rem;border-radius:7px;background:rgba(0,180,255,.05);overflow:hidden}
.sb-avatar{width:30px;height:30px;border-radius:8px;background:linear-gradient(135deg,#0077cc,var(--cyan));display:flex;align-items:center;justify-content:center;font-weight:800;font-size:.78rem;flex-shrink:0;transition:box-shadow .2s}
.sb-avatar:hover{box-shadow:0 0 10px rgba(0,180,255,.5)}
.sb-uinfo{flex:1;min-width:0;overflow:hidden;transition:opacity .15s,max-width .22s;max-width:120px}
.sb-uname{font-size:.78rem;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.sb-urole{font-size:.6rem;color:var(--cyan);font-weight:600}
.sb-logout-btn{width:28px;height:28px;border-radius:6px;border:1px solid var(--rim);background:none;color:var(--txt2);cursor:pointer;display:flex;align-items:center;justify-content:center;flex-shrink:0;transition:all .15s}
.sb-logout-btn:hover{border-color:var(--red);color:var(--red)}
/* Toggle button */
.sb-toggle{margin-left:auto;flex-shrink:0;width:22px;height:22px;border-radius:5px;border:1px solid rgba(0,180,255,.15);background:none;color:var(--txt3);cursor:pointer;display:flex;align-items:center;justify-content:center;transition:all .18s}
.sb-toggle:hover{border-color:var(--cyan);color:var(--cyan)}
.sb-toggle svg{transition:transform .22s}
/* Collapsed state */
.sidebar.collapsed{width:56px}
.sidebar.collapsed .sb-logo-text{opacity:0;max-width:0;pointer-events:none}
.sidebar.collapsed .sb-logo img{display:none}
.sidebar.collapsed .sb-logo{justify-content:center;padding:.9rem .3rem}
.sidebar.collapsed .sb-toggle{margin-left:0}
.sidebar.collapsed .sb-section{opacity:0;height:0;padding:0;pointer-events:none}
.sidebar.collapsed .sb-label{opacity:0;max-width:0;pointer-events:none}
.sidebar.collapsed .sb-badge{display:none}
.sidebar.collapsed .sb-uinfo{opacity:0;max-width:0;pointer-events:none}
.sidebar.collapsed .sb-logout-btn{display:none}
.sidebar.collapsed .sb-nav{padding:0 .3rem}
.sidebar.collapsed .sb-item{justify-content:center;padding:.55rem 0;width:100%}
.sidebar.collapsed .sb-item.active{border-left:2px solid var(--cyan);padding-left:2px;margin-left:0}
.sidebar.collapsed .sb-toggle svg{transform:rotate(180deg)}
/* Avatar/bottom collapsed */
.sidebar.collapsed .sb-bottom{padding:.5rem .3rem}
.sidebar.collapsed .sb-user{justify-content:center;padding:.4rem;background:rgba(0,180,255,.08);border-radius:8px}
.sidebar.collapsed .sb-avatar{box-shadow:0 0 10px rgba(0,180,255,.35)}
/* Tooltip on hover when collapsed */
.sidebar.collapsed .sb-item::after{content:attr(data-tip);position:absolute;left:calc(100% + 8px);top:50%;transform:translateY(-50%);background:rgba(7,17,29,.97);border:1px solid var(--rim);border-radius:5px;padding:.28rem .65rem;font-size:.72rem;white-space:nowrap;pointer-events:none;opacity:0;transition:opacity .15s;z-index:300;color:var(--txt)}
.sidebar.collapsed .sb-item:hover::after{opacity:1}

/* ── MAIN ── */
.main{flex:1;display:flex;flex-direction:column;min-width:0}

/* TOPBAR */
.topbar{height:54px;background:rgba(7,17,29,.96);backdrop-filter:blur(12px);border-bottom:1px solid rgba(0,180,255,.07);display:flex;align-items:center;padding:0 1.6rem;gap:1rem;position:sticky;top:0;z-index:100}
.tb-breadcrumb{display:flex;align-items:center;gap:.4rem;font-size:.75rem;color:var(--txt2)}
.tb-sep{opacity:.3}
.tb-current{color:var(--txt);font-weight:600}
.tb-spacer{flex:1}
.tb-search{display:flex;align-items:center;gap:.5rem;background:var(--card);border:1px solid var(--rim2);border-radius:7px;padding:.38rem .75rem;min-width:220px}
.tb-search input{background:none;border:none;outline:none;color:var(--txt);font-family:'Inter',sans-serif;font-size:.78rem;flex:1}
.tb-search input::placeholder{color:var(--txt3)}
.tb-btn{display:flex;align-items:center;gap:.4rem;padding:.38rem .85rem;border-radius:7px;font-size:.78rem;font-weight:600;cursor:pointer;border:none;background:linear-gradient(135deg,#005fa3,var(--cyan));color:#fff;transition:opacity .18s}
.tb-btn:hover{opacity:.88}
.tb-alert-btn{position:relative;display:flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:8px;border:1px solid var(--rim);background:none;color:var(--txt2);cursor:pointer;transition:all .18s;flex-shrink:0}
.tb-alert-btn:hover{border-color:var(--cyan);color:var(--cyan);background:rgba(0,180,255,.07)}
.tb-alert-dot{position:absolute;top:5px;right:5px;width:8px;height:8px;border-radius:50%;background:var(--red);border:2px solid rgba(7,17,29,.96);animation:pulse-dot 2s ease-in-out infinite}
@keyframes pulse-dot{0%,100%{box-shadow:0 0 0 0 rgba(240,68,90,.6)}50%{box-shadow:0 0 0 4px rgba(240,68,90,0)}}

/* CONTENT */
.content{padding:1.5rem 1.6rem;flex:1;min-width:0}
.tab-content{display:none}.tab-content.active{display:block}

/* PAGE HEADER */
.page-header{display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:1.4rem}
.page-title{font-size:1.4rem;font-weight:800;letter-spacing:-.02em}
.page-sub{font-size:.78rem;color:var(--txt2);margin-top:.25rem}
.header-actions{display:flex;gap:.6rem}

/* KPI */
.kpi-strip{display:grid;grid-template-columns:repeat(4,1fr);gap:.9rem;margin-bottom:1.4rem}
.kpi-card{background:var(--card);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);border:1px solid var(--rim2);border-radius:10px;padding:1rem 1.1rem;position:relative;overflow:hidden;transition:transform .2s,border-color .2s}
.kpi-card:hover{transform:translateY(-2px);border-color:rgba(0,180,255,.22)}
.kpi-card::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;opacity:.6}
.kpi-card.blue::before{background:linear-gradient(90deg,transparent,var(--cyan),transparent)}
.kpi-card.green::before{background:linear-gradient(90deg,transparent,var(--green),transparent)}
.kpi-card.amber::before{background:linear-gradient(90deg,transparent,var(--amber),transparent)}
.kpi-card.purple::before{background:linear-gradient(90deg,transparent,var(--purple),transparent)}
.kpi-card.red::before{background:linear-gradient(90deg,transparent,var(--red),transparent)}
.kpi-val.red{color:var(--red)}
.kpi-label{font-size:.65rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--txt2);margin-bottom:.5rem}
.kpi-val{font-size:2rem;font-weight:800;letter-spacing:-.04em;line-height:1}
.kpi-val.blue{color:var(--cyan)}.kpi-val.green{color:var(--green)}.kpi-val.amber{color:var(--amber)}.kpi-val.purple{color:var(--purple)}
.kpi-val.sm{font-size:1.15rem;letter-spacing:-.02em}
.kpi-delta{font-size:.68rem;color:var(--txt2);margin-top:.4rem}

/* PANEL */
.panel{background:var(--card);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);border:1px solid var(--rim2);border-radius:10px;overflow:hidden;margin-bottom:1rem}
.panel-hdr{display:flex;align-items:center;gap:.55rem;padding:.85rem 1.1rem;border-bottom:1px solid rgba(0,180,255,.07)}
.panel-title{font-size:.78rem;font-weight:700;letter-spacing:.04em;text-transform:uppercase;flex:1;color:var(--txt)}
.panel-badge{font-size:.62rem;font-weight:700;padding:.16rem .5rem;border-radius:20px;background:rgba(0,180,255,.12);color:var(--cyan);border:1px solid rgba(0,180,255,.2)}

/* FILTER TABS */
.filter-bar{display:flex;align-items:center;gap:.4rem;padding:.65rem 1.1rem;border-bottom:1px solid rgba(0,180,255,.06);background:rgba(0,0,0,.08);flex-wrap:wrap}
.filter-tab{padding:.3rem .75rem;border-radius:5px;font-size:.72rem;font-weight:600;cursor:pointer;color:var(--txt2);transition:all .15s;border:none;background:none}
.filter-tab.active{background:rgba(0,180,255,.12);color:var(--cyan)}
.filter-tab:hover:not(.active){color:var(--txt);background:rgba(255,255,255,.04)}
.filter-spacer{flex:1}
.sub-tab,.fin-sub{padding:.3rem .85rem;border-radius:6px;font-size:.76rem;font-weight:600;cursor:pointer;color:var(--txt2);transition:all .15s;border:1px solid transparent;background:transparent;font-family:'Inter',sans-serif}
.sub-tab.active,.fin-sub.active{background:rgba(0,180,255,.12);color:var(--cyan);border-color:rgba(0,180,255,.25)}
.sub-tab:hover:not(.active),.fin-sub:hover:not(.active){color:var(--txt);background:rgba(255,255,255,.05);border-color:var(--rim)}

/* TABLE */
table{width:100%;border-collapse:collapse}
thead th{padding:.6rem 1.1rem;font-size:.62rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--txt3);text-align:left;border-bottom:1px solid rgba(0,180,255,.06);background:rgba(0,0,0,.08);white-space:nowrap}
tbody tr{border-bottom:1px solid rgba(0,180,255,.04);transition:background .14s;cursor:pointer}
tbody tr:last-child{border-bottom:none}
tbody tr:hover{background:rgba(0,180,255,.04)}
tbody td{padding:.7rem 1.1rem;font-size:.78rem;vertical-align:middle}

/* USER CELL */
.user-cell{display:flex;align-items:center;gap:.7rem}
.user-av{width:30px;height:30px;border-radius:8px;background:linear-gradient(135deg,#0055a0,var(--cyan));display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.72rem;flex-shrink:0}
.user-av.g{background:linear-gradient(135deg,#006644,var(--green))}
.user-av.p{background:linear-gradient(135deg,#4c1d95,var(--purple))}
.user-av.a{background:linear-gradient(135deg,#78350f,var(--amber))}
.user-name{font-weight:600;font-size:.8rem;line-height:1.2}
.user-email{font-size:.65rem;color:var(--txt2);margin-top:.05rem}

/* STATUS CHIP */
.status-chip{display:inline-flex;align-items:center;gap:.3rem;font-size:.65rem;font-weight:700;padding:.2rem .6rem;border-radius:20px;letter-spacing:.04em}
.sc-active{background:rgba(0,217,126,.1);color:var(--green);border:1px solid rgba(0,217,126,.2)}
.sc-inactive{background:rgba(240,68,90,.08);color:var(--red);border:1px solid rgba(240,68,90,.18)}
.sc-admin{background:rgba(0,180,255,.1);color:var(--cyan);border:1px solid rgba(0,180,255,.2)}
.dot{width:5px;height:5px;border-radius:50%;background:currentColor;flex-shrink:0}

/* ACTION BTNS */
.action-btn{display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:5px;border:1px solid var(--rim);cursor:pointer;color:var(--txt2);background:none;transition:all .15s}
.action-btn:hover{border-color:var(--cyan);color:var(--cyan);background:rgba(0,180,255,.06)}
.action-btn.danger:hover{border-color:var(--red);color:var(--red);background:rgba(240,68,90,.06)}
.action-btn+.action-btn{margin-left:3px}

/* SISTEMA CONFIG TABS */
.sc-tab{padding:.42rem 1.1rem;font-size:.78rem;font-weight:600;background:none;border:none;border-bottom:2px solid transparent;color:var(--txt2);cursor:pointer;transition:all .15s;letter-spacing:.01em;font-family:'Inter',sans-serif}
.sc-tab:hover{color:var(--txt)}
.sc-tab.active{color:var(--cyan);border-bottom-color:var(--cyan)}

/* BTN */
.btn{display:inline-flex;align-items:center;gap:.4rem;padding:.44rem .9rem;border-radius:7px;font-size:.78rem;font-weight:600;cursor:pointer;border:none;transition:all .2s;white-space:nowrap;font-family:'Inter',sans-serif}
.btn-primary{background:linear-gradient(135deg,#005fa3,var(--cyan));color:#fff}
.btn-primary:hover{opacity:.88}
.btn-outline{background:transparent;border:1px solid var(--rim);color:var(--txt2)}
.btn-outline:hover{border-color:var(--cyan);color:var(--cyan);background:rgba(0,180,255,.05)}
.btn-danger{background:rgba(240,68,90,.1);border:1px solid rgba(240,68,90,.2);color:var(--red)}
.btn-danger:hover{background:rgba(240,68,90,.2)}
.btn-success{background:rgba(0,217,126,.1);border:1px solid rgba(0,217,126,.2);color:var(--green)}
.btn-success:hover{background:rgba(0,217,126,.2)}

/* EMPTY STATE */
.empty-state{display:flex;flex-direction:column;align-items:center;justify-content:center;padding:3rem 1rem;color:var(--txt2);gap:.6rem}
.empty-icon{font-size:2rem;opacity:.4}
.empty-text{font-size:.85rem;font-weight:500}
.empty-sub{font-size:.73rem;color:var(--txt3);text-align:center}
.empty{text-align:center;padding:2.5rem;color:var(--txt2);font-size:.85rem}

/* PAGINATION */
.pagination{display:flex;align-items:center;justify-content:space-between;padding:.7rem 1.1rem;border-top:1px solid rgba(0,180,255,.06)}
.pagination-info{font-size:.68rem;color:var(--txt2)}
.pagination-btns{display:flex;gap:.3rem}

/* CONFIG */
.config-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:1rem;margin-bottom:1rem}
.config-card{background:var(--card2);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);border:1px solid var(--rim2);border-radius:10px;padding:1.2rem}
.config-card h3{font-size:.88rem;font-weight:700;margin-bottom:.9rem;color:var(--txt);display:flex;align-items:center;gap:.4rem}
.config-row{display:flex;justify-content:space-between;align-items:center;padding:.35rem 0;border-bottom:1px solid rgba(0,180,255,.04);font-size:.82rem}
.config-row:last-child{border-bottom:none}
.config-row .lbl{color:var(--txt2)}.config-row .val{font-weight:500;color:var(--txt)}

/* SYS SELECT BAR */
.sys-select-bar{display:flex;align-items:center;gap:.8rem;margin-bottom:1rem;flex-wrap:wrap;padding:1rem 1.1rem}
.sys-select-bar label{font-size:.65rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--txt3);white-space:nowrap}

/* CONFIG / MANUT ACTIONS */
.config-actions{display:flex;gap:.6rem;flex-wrap:wrap;padding:.9rem 0 .2rem;border-top:1px solid rgba(0,180,255,.07);margin-top:.6rem}
.cfg-tab-btn{background:transparent;border:1px solid rgba(255,255,255,.1);color:var(--txt2);border-radius:6px;padding:.3rem .8rem;font-size:.78rem;cursor:pointer;transition:all .15s}
.cfg-tab-btn.active,.cfg-tab-btn:hover{background:rgba(0,212,255,.12);border-color:rgba(0,212,255,.35);color:var(--cyan)}
.manut-actions{display:flex;justify-content:flex-end;padding:.6rem 0 .9rem}
.sys-select-bar select{background:var(--card);border:1px solid var(--rim2);border-radius:7px;padding:.45rem .9rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;cursor:pointer;outline:none;min-width:220px}
.sys-select-bar select option{background:var(--card-solid)}

/* FORM */
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:.8rem}
.form-grid-3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:.8rem}
.form-group{display:flex;flex-direction:column;gap:.3rem}
.form-group label{font-size:.72rem;text-transform:uppercase;letter-spacing:.06em;color:var(--txt2)}
.form-group input,.form-group input[type=number],.form-group select{background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.6rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.85rem;outline:none;width:100%}
.form-group input:focus,.form-group select:focus{border-color:var(--cyan)}
.form-group select option{background:var(--card-solid)}
.form-section-title{font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;color:var(--cyan);opacity:.8;margin:.8rem 0 .4rem;grid-column:1/-1}

/* MODAL */
.modal-bg{position:fixed;inset:0;background:rgba(0,0,0,.75);backdrop-filter:blur(4px);z-index:1000;display:flex;align-items:center;justify-content:center;padding:1rem;opacity:0;pointer-events:none;transition:opacity .2s}
.modal-bg.show{opacity:1;pointer-events:auto}
.modal{background:var(--card);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);border:1px solid rgba(0,180,255,.18);border-radius:14px;padding:2rem;width:100%;max-width:640px;max-height:90vh;overflow-y:auto}
.modal::before{content:'';display:block;height:2px;background:linear-gradient(90deg,transparent,var(--cyan),transparent);margin:-2rem -2rem .8rem;width:calc(100% + 4rem)}
.modal h3{font-size:1rem;font-weight:700;margin-bottom:1.4rem;padding-bottom:.9rem;border-bottom:1px solid rgba(0,180,255,.08)}
.modal-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:1.2rem;gap:.75rem}
.modal-header h3,.modal-header span:first-child{font-size:.95rem;font-weight:700;color:var(--txt);margin:0;padding:0;border:none;flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.modal-close{background:none;border:none;color:var(--txt2);font-size:1.1rem;cursor:pointer;padding:.2rem .4rem;border-radius:5px;line-height:1;transition:color .15s,background .15s;flex-shrink:0}
.modal-close:hover{color:var(--red);background:rgba(240,68,90,.1)}

/* SISTEMAS LIST (permissions modal) */
.sistemas-list{display:grid;gap:.35rem;max-height:320px;overflow-y:auto;padding-right:.3rem}
.sistema-item{display:flex;align-items:center;gap:.8rem;background:var(--card2);border-radius:8px;padding:.65rem 1rem;cursor:pointer;border:1px solid rgba(0,180,255,.05);transition:border-color .15s}
.sistema-item:hover,.sistema-item.checked{border-color:rgba(0,180,255,.35);background:rgba(0,180,255,.05)}
.sistema-item input[type=checkbox]{width:15px;height:15px;accent-color:var(--cyan);cursor:pointer;flex-shrink:0}
.sis-info{flex:1}.sis-nome{font-size:.85rem;font-weight:500}.sis-local{font-size:.72rem;color:var(--txt2)}
.sis-badge{font-size:.66rem;padding:.12rem .48rem;border-radius:4px;background:rgba(0,180,255,.1);color:var(--cyan);border:1px solid rgba(0,180,255,.15);flex-shrink:0;white-space:nowrap}

/* MANUT */
.btn-actions{display:flex;gap:.4rem;flex-wrap:wrap}

/* TOAST */
.toast{position:fixed;bottom:1.5rem;right:1.5rem;z-index:9999;display:flex;flex-direction:column;gap:.5rem}
.toast-item{background:var(--card2);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);border:1px solid var(--rim);border-radius:9px;padding:.75rem 1.2rem;font-size:.82rem;border-left:3px solid var(--cyan);box-shadow:0 4px 20px rgba(0,0,0,.4);animation:slideIn .3s ease;max-width:320px}
.toast-item.err,.toast-item.error{border-left-color:var(--red)}.toast-item.ok,.toast-item.success{border-left-color:var(--green)}.toast-item.warn,.toast-item.warning{border-left-color:#f59e0b}.toast-item.info{border-left-color:var(--cyan)}
@keyframes slideIn{from{transform:translateX(120%)}to{transform:translateX(0)}}

/* SPINNER */
.spinner{width:15px;height:15px;border:2px solid rgba(255,255,255,.2);border-top-color:#fff;border-radius:50%;animation:spin .7s linear infinite;display:inline-block;vertical-align:middle}
@keyframes spin{to{transform:rotate(360deg)}}

/* TOKEN BANNER */
.token-banner{background:rgba(245,166,35,.07);border:1px solid rgba(245,166,35,.3);border-radius:9px;padding:.9rem 1.1rem;margin-bottom:1.2rem;display:flex;align-items:flex-start;gap:.8rem}

/* VG GRID */
.vg-grid{display:grid;grid-template-columns:1fr 300px;gap:1rem}
.vg-right{display:flex;flex-direction:column;gap:1rem}

/* SYSTEMS MINI LIST */
.sys-list{padding:.5rem .8rem}
.sys-item{display:flex;align-items:center;gap:.6rem;padding:.55rem .5rem;border-radius:7px;border:1px solid rgba(0,180,255,.06);background:rgba(0,0,0,.12);margin-bottom:.4rem;transition:border-color .15s;cursor:pointer}
.sys-item:hover{border-color:rgba(0,180,255,.18)}
.sys-item:last-child{margin-bottom:0}
.sys-icon{width:26px;height:26px;border-radius:6px;background:rgba(0,180,255,.1);display:flex;align-items:center;justify-content:center;flex-shrink:0;color:var(--cyan)}
.sys-info{flex:1;min-width:0}
.sys-name{font-size:.75rem;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.sys-loc{font-size:.6rem;color:var(--txt2)}

/* PROGRESS BARS */
.progress-wrap{padding:.55rem 1.1rem 0}
.progress-label{display:flex;justify-content:space-between;font-size:.66rem;margin-bottom:.22rem;color:var(--txt2)}
.progress-label .pv{font-weight:700}
.pv.cyan{color:var(--cyan)}.pv.green{color:var(--green)}
.progress-bar{height:4px;background:rgba(255,255,255,.06);border-radius:3px;overflow:hidden;margin-bottom:.5rem}
.progress-fill{height:100%;border-radius:3px}
.pf-cyan{background:linear-gradient(90deg,var(--cyan2),var(--cyan))}
.pf-green{background:linear-gradient(90deg,#006644,var(--green))}

/* ACTIVITY */
.activity-item{display:flex;align-items:flex-start;gap:.65rem;padding:.62rem 1.1rem;border-bottom:1px solid rgba(0,180,255,.04)}
.activity-item:last-child{border-bottom:none}
.act-dot{width:7px;height:7px;border-radius:50%;flex-shrink:0;margin-top:.28rem}
.act-dot.blue{background:var(--cyan);box-shadow:0 0 5px rgba(0,180,255,.5)}
.act-dot.green{background:var(--green);box-shadow:0 0 5px rgba(0,217,126,.4)}
.act-dot.amber{background:var(--amber)}
.act-dot.red{background:var(--red)}
.act-text{font-size:.74rem;line-height:1.45;flex:1}
.act-time{font-size:.6rem;color:var(--txt3);font-family:'JetBrains Mono',monospace;margin-top:.1rem}

/* SCROLLBAR */
::-webkit-scrollbar{width:4px}::-webkit-scrollbar-thumb{background:var(--rim);border-radius:2px}
</style>
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar">
  <div class="sb-logo">
    <img src="../image/logo.png" width="32" height="32" alt="AquaIOT" style="object-fit:contain;flex-shrink:0">
    <span class="sb-logo-text">AQUA<span>IOT</span></span>
    <button class="sb-toggle" id="sbToggle" onclick="sbToggleCollapse()" title="Recolher menu">
      <svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 4l-4 4 4 4"/></svg>
    </button>
  </div>

  <div class="sb-nav">
    <div class="sb-section">Principal</div>
    <button class="sb-item active" data-tab="visaogeral" data-tip="Visão Geral" onclick="switchTab('visaogeral')">
      <svg class="sb-icon" viewBox="0 0 16 16" fill="currentColor"><rect x="2" y="2" width="5" height="5" rx="1"/><rect x="9" y="2" width="5" height="5" rx="1"/><rect x="2" y="9" width="5" height="5" rx="1"/><rect x="9" y="9" width="5" height="5" rx="1"/></svg>
      <span class="sb-label">Visão Geral</span>
    </button>

    <div class="sb-section">Administração</div>
    <button class="sb-item" data-tab="clientes" data-tip="Clientes" onclick="switchTab('clientes')">
      <svg class="sb-icon" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M8 9a3 3 0 100-6 3 3 0 000 6zM2 14c0-3.3 2.7-6 6-6s6 2.7 6 6"/></svg>
      <span class="sb-label">Clientes</span>
      <span class="sb-badge" id="sbBadgeClientes">—</span>
    </button>
    <button class="sb-item" data-tab="admins" data-tip="Administradores" onclick="switchTab('admins')">
      <svg class="sb-icon" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="4" y="7" width="8" height="7" rx="1.5"/><path d="M6 7V5a2 2 0 014 0v2"/></svg>
      <span class="sb-label">Administradores</span>
    </button>
    <button class="sb-item" data-tab="contratos" data-tip="Contratos" onclick="switchTab('contratos')">
      <svg class="sb-icon" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="1" width="10" height="14" rx="1.5"/><path d="M6 5h4M6 7.5h4M6 10h2.5"/><circle cx="11.5" cy="11.5" r="2.5" fill="var(--bg2)" stroke="currentColor"/><path d="M10.5 11.5h2M11.5 10.5v2"/></svg>
      <span class="sb-label">Contratos</span>
      <span class="sb-badge" id="sbBadgeContratos">—</span>
    </button>
    <button class="sb-item" data-tab="chamados" data-tip="Chamados" onclick="switchTab('chamados')">
      <svg class="sb-icon" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M2 3h12v8H9l-3 2.5V11H2z"/><path d="M5 6h6M5 8.5h4"/></svg>
      <span class="sb-label">Chamados</span>
      <span class="sb-badge" id="sbBadgeChamados" style="display:none"></span>
    </button>
    <button class="sb-item" data-tab="financeiro" data-tip="Financeiro" onclick="switchTab('financeiro')">
      <svg class="sb-icon" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="2" y="4" width="12" height="9" rx="1.5"/><path d="M2 7h12"/><circle cx="8" cy="10.5" r="1.5"/><path d="M5 2.5h6"/></svg>
      <span class="sb-label">Financeiro</span>
      <span class="sb-badge" id="sbBadgeFinanceiro" style="display:none"></span>
    </button>
    <button class="sb-item" data-tab="orcamento" data-tip="Orçamento" onclick="switchTab('orcamento')">
      <svg class="sb-icon" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="2" y="2" width="12" height="12" rx="1.5"/><path d="M5 5h6M5 7.5h6M5 10h4"/><path d="M12 10.5l1.5 1.5-1.5 1.5" stroke-linecap="round"/></svg>
      <span class="sb-label">Orçamento</span>
      <span class="sb-badge" id="sbBadgeOrcamento" style="display:none"></span>
    </button>

    <div class="sb-section">Monitron</div>
    <button class="sb-item" data-tab="sistemas" data-tip="Sistemas" onclick="switchTab('sistemas')">
      <svg class="sb-icon" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="2" y="3" width="12" height="9" rx="1.5"/><path d="M5 14h6M8 12v2"/></svg>
      <span class="sb-label">Sistemas</span>
      <span class="sb-badge" id="sbBadgeSistemas">—</span>
    </button>
    <button class="sb-item" data-tab="config" data-tip="Configuração" onclick="switchTab('config')">
      <svg class="sb-icon" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="8" cy="8" r="2.5"/><path d="M8 1v2m0 10v2M1 8h2m10 0h2m-2.4-4.6-1.4 1.4m-7.2 7.2-1.4 1.4m0-9L3 5.4m7.2 7.2 1.4 1.4"/></svg>
      <span class="sb-label">Configuração</span>
    </button>
    <button class="sb-item" data-tab="manutencao" data-tip="Manutenção" onclick="switchTab('manutencao')">
      <svg class="sb-icon" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M13 2l-4 4M2 14l4-4m0 0l4-8 2 2-8 4z"/></svg>
      <span class="sb-label">Manutenção</span>
    </button>
    <button class="sb-item" data-tab="historico" data-tip="Histórico" onclick="switchTab('historico')">
      <svg class="sb-icon" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="2" y="4" width="12" height="9" rx="1.5"/><path d="M5 2v2M11 2v2M2 7h12M5 10h1M8 10h1M11 10h1M5 12h1M8 12h1"/></svg>
      <span class="sb-label">Histórico</span>
    </button>

    <button class="sb-item" data-tab="rede" data-tip="Rede" onclick="switchTab('rede')">
      <svg class="sb-icon" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="8" cy="8" r="2"/><circle cx="2.5" cy="5" r="1.5"/><circle cx="13.5" cy="5" r="1.5"/><circle cx="8" cy="13.5" r="1.5"/><path d="M4 5.5L6.5 7M9.5 7L12 5.5M8 10v2"/></svg>
      <span class="sb-label">Rede</span>
      <span class="sb-badge" id="sbBadgeRede" style="display:none"></span>
    </button>

    <div class="sb-section">Sistema</div>
    <button class="sb-item" data-tab="planos" data-tip="Planos" onclick="switchTab('planos')">
      <svg class="sb-icon" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M2 4h12v9a1 1 0 01-1 1H3a1 1 0 01-1-1V4z"/><path d="M2 4l2-2h8l2 2"/><path d="M6 8h4M6 11h2"/></svg>
      <span class="sb-label">Planos</span>
    </button>
    <button class="sb-item" data-tab="perfis" data-tip="Perfis" onclick="switchTab('perfis')">
      <svg class="sb-icon" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="6" cy="5" r="2.5"/><path d="M1 13c0-2.8 2.2-5 5-5s5 2.2 5 5"/><path d="M11 7l1.5 1.5L15 6"/></svg>
      <span class="sb-label">Perfis de Acesso</span>
    </button>
    <button class="sb-item" data-tab="auditoria" data-tip="Auditoria" onclick="switchTab('auditoria')">
      <svg class="sb-icon" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M3 3h10v10H3z"/><path d="M5 6h6M5 8.5h4M5 11h3"/></svg>
      <span class="sb-label">Auditoria</span>
    </button>
    <button class="sb-item" data-tab="seguranca" data-tip="Segurança" onclick="switchTab('seguranca')">
      <svg class="sb-icon" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M8 2L3 4.5V8c0 3 2.5 5.2 5 6 2.5-.8 5-3 5-6V4.5L8 2z"/></svg>
      <span class="sb-label">Segurança</span>
      <span class="sb-badge" id="sbBadgeSeguranca" style="display:none"></span>
    </button>
  </div>

  <div class="sb-bottom">
    <div class="sb-user">
      <div class="sb-avatar" id="sbAvatar" title="Sair" style="cursor:pointer" onclick="document.querySelector('.sidebar').classList.contains('collapsed')&&logout()">A</div>
      <div class="sb-uinfo">
        <div class="sb-uname" id="sbNome">...</div>
        <div class="sb-urole">Super Admin</div>
      </div>
      <button class="sb-logout-btn" onclick="logout()" title="Sair">
        <svg width="13" height="13" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M10 8H3m7-3l3 3-3 3"/><path d="M6 3H2v10h4"/></svg>
      </button>
    </div>
  </div>
</aside>

<!-- MAIN -->
<div class="main">
  <header class="topbar">
    <div class="tb-breadcrumb">
      <span>Admin</span>
      <span class="tb-sep">/</span>
      <span class="tb-current" id="tbCurrent">Visão Geral</span>
    </div>
    <div class="tb-spacer"></div>
    <div class="tb-search">
      <svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="7" cy="7" r="5"/><path d="M11 11l3 3"/></svg>
      <input id="tbSearch" placeholder="Buscar clientes, sistemas...">
    </div>
    <button class="tb-alert-btn" id="tbAlertChamados" onclick="switchTab('chamados')" title="Chamados abertos" style="display:none">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg>
      <span class="tb-alert-dot" id="tbAlertDot"></span>
    </button>
    <button class="tb-btn" onclick="openNovoCliente()">
      <svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M8 2v12M2 8h12"/></svg>
      Novo cliente
    </button>
  </header>

  <div class="content">

    <!-- TOKEN BANNER -->
    <div id="bannerTokenActive" style="display:none" class="token-banner">
      <span style="font-size:1.2rem;flex-shrink:0">⚠️</span>
      <div>
        <strong style="color:var(--amber);font-size:.88rem">TOKEN_ACTIVE — Token Monitron já existente</strong>
        <p id="bannerTokenMsg" style="font-size:.78rem;color:var(--txt2);margin-top:.2rem"></p>
        <p id="bannerTokenTime" style="font-size:.72rem;color:var(--txt3);margin-top:.1rem"></p>
      </div>
    </div>

    <!-- TAB: VISÃO GERAL -->
    <div class="tab-content active" id="tab-visaogeral">
      <div class="page-header">
        <div>
          <div class="page-title">Painel Administrativo</div>
          <div class="page-sub">Gerencie clientes e defina quais sistemas cada um pode visualizar</div>
        </div>
        <div class="header-actions">
          <button class="btn btn-outline" onclick="switchTab('sistemas')">
            <svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="3" width="12" height="9" rx="1.5"/><path d="M5 14h6M8 12v2"/></svg>
            Sistemas
          </button>
          <button class="btn btn-primary" onclick="openNovoCliente()">
            <svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M8 2v12M2 8h12"/></svg>
            Novo cliente
          </button>
        </div>
      </div>
      <div class="kpi-strip">
        <div class="kpi-card blue">
          <div class="kpi-label">Clientes</div>
          <div class="kpi-val blue" id="statClientes">—</div>
          <div class="kpi-delta">Total cadastrado</div>
        </div>
        <div class="kpi-card green">
          <div class="kpi-label">Clientes Ativos</div>
          <div class="kpi-val green" id="statAtivos">—</div>
          <div class="kpi-delta" id="statAtivosPercent">—% de ativação</div>
        </div>
        <div class="kpi-card amber">
          <div class="kpi-label">Sistemas Monitron</div>
          <div class="kpi-val amber" id="statSistemas">—</div>
          <div class="kpi-delta">Dispositivos na API</div>
        </div>
        <div class="kpi-card purple">
          <div class="kpi-label">Administradores</div>
          <div class="kpi-val purple" id="statAdmins">—</div>
          <div class="kpi-delta">Com acesso total</div>
        </div>
      </div>

      <!-- KPIs Contratos -->
      <div class="kpi-strip" style="grid-template-columns:repeat(3,1fr);margin-bottom:1rem">
        <div class="kpi-card green">
          <div class="kpi-label">Contratos Ativos</div>
          <div class="kpi-val green" id="statCondAtivos">—</div>
          <div class="kpi-delta" id="statCondAtivosDelta">Comodatos vigentes</div>
        </div>
        <div class="kpi-card amber">
          <div class="kpi-label">A Vencer em 30 dias</div>
          <div class="kpi-val amber" id="statCondAVencer">—</div>
          <div class="kpi-delta">Requer atenção</div>
        </div>
        <div class="kpi-card red">
          <div class="kpi-label">Contratos Vencidos</div>
          <div class="kpi-val red" id="statCondVencidos">—</div>
          <div class="kpi-delta">Comodatos expirados</div>
        </div>
      </div>

      <!-- ── Status dos Condomínios (A1) ── -->
      <div class="panel" style="margin-bottom:1rem">
        <div class="panel-hdr">
          <span class="panel-title">Status dos Condomínios</span>
          <span class="panel-badge" id="condOvBadge">—</span>
          <div style="flex:1"></div>
          <span id="condOvRefreshInfo" style="font-size:.68rem;color:var(--txt3)">—</span>
          <button class="btn btn-outline" style="padding:.2rem .55rem;font-size:.68rem;margin-left:.5rem" onclick="loadCondOv(true)">↺ Agora</button>
        </div>
        <div id="condOvGrid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:.75rem;padding:.75rem"></div>
      </div>

      <!-- Grid 2 colunas -->
      <div class="vg-grid">

        <!-- Coluna esquerda: tabela de clientes -->
        <div class="panel">
          <div class="panel-hdr">
            <span class="panel-title">Clientes</span>
            <span class="panel-badge" id="badgeClientesVG">0 registros</span>
            <div style="flex:1"></div>
            <button class="btn btn-primary" style="padding:.3rem .72rem;font-size:.72rem" onclick="openNovoCliente()">
              <svg width="10" height="10" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M8 2v12M2 8h12"/></svg>
              Novo
            </button>
          </div>
          <div class="filter-bar">
            <button class="filter-tab active vg-filter-tab" data-filter="todos" onclick="setClienteFilter('todos')">Todos</button>
            <button class="filter-tab vg-filter-tab" data-filter="ativos" onclick="setClienteFilter('ativos')">Ativos</button>
            <button class="filter-tab vg-filter-tab" data-filter="inativos" onclick="setClienteFilter('inativos')">Inativos</button>
          </div>
          <div id="tabelaClientesVG"><div class="empty"><span class="spinner"></span> Carregando...</div></div>
        </div>

        <!-- Coluna direita -->
        <div class="vg-right">

          <!-- Sistemas Monitron -->
          <div class="panel">
            <div class="panel-hdr">
              <span class="panel-title">Sistemas Monitron</span>
              <span class="panel-badge" id="badgeSistemasVG">0 ativos</span>
            </div>
            <div id="sistemasVGContent"><div class="empty" style="padding:1.5rem 0"><span class="spinner"></span></div></div>
          </div>

          <!-- Atividade Recente -->
          <div class="panel">
            <div class="panel-hdr">
              <span class="panel-title">Atividade Recente</span>
              <span class="panel-badge" style="background:rgba(0,217,126,.1);color:var(--green);border-color:rgba(0,217,126,.2)">ao vivo</span>
            </div>
            <div id="atividadeVGContent"><div class="empty" style="padding:1.5rem 0"><span class="spinner"></span></div></div>
          </div>

          <!-- Alertas de Contratos -->
          <div class="panel">
            <div class="panel-hdr">
              <span class="panel-title">⚠️ Alertas de Contratos</span>
              <button class="btn btn-outline" style="padding:.2rem .55rem;font-size:.68rem" onclick="switchTab('contratos')">Ver todos</button>
            </div>
            <div id="contratosAlertasVG"><div class="empty" style="padding:1.2rem 0"><span class="spinner"></span></div></div>
          </div>

        </div>
      </div>
    </div>

    <!-- TAB: CLIENTES -->
    <div class="tab-content" id="tab-clientes">
      <div class="page-header">
        <div>
          <div class="page-title">Clientes</div>
          <div class="page-sub">Gerencie contas de clientes e suas permissões de acesso</div>
        </div>
        <div class="header-actions">
          <button class="btn btn-primary" onclick="openNovoCliente()">
            <svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M8 2v12M2 8h12"/></svg>
            Novo cliente
          </button>
        </div>
      </div>
      <div class="panel">
        <div class="panel-hdr">
          <span class="panel-title">Todos os clientes</span>
          <span class="panel-badge" id="badgeClientes">0 registros</span>
        </div>
        <div class="filter-bar">
          <button class="filter-tab active cli-filter-tab" data-filter="todos" onclick="setClienteFilter('todos')">Todos</button>
          <button class="filter-tab cli-filter-tab" data-filter="ativos" onclick="setClienteFilter('ativos')">Ativos</button>
          <button class="filter-tab cli-filter-tab" data-filter="inativos" onclick="setClienteFilter('inativos')">Inativos</button>
        </div>
        <div id="tabelaClientes"><div class="empty"><span class="spinner"></span> Carregando...</div></div>
      </div>
    </div>

    <!-- TAB: ADMINS -->
    <div class="tab-content" id="tab-admins">
      <div class="page-header">
        <div>
          <div class="page-title">Administradores</div>
          <div class="page-sub">Contas com acesso total ao painel administrativo</div>
        </div>
        <div class="header-actions">
          <button class="btn btn-primary" onclick="openNovoCliente();document.getElementById('fc_admin').checked=true">
            <svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M8 2v12M2 8h12"/></svg>
            Novo administrador
          </button>
        </div>
      </div>
      <div class="panel">
        <div class="panel-hdr">
          <span class="panel-title">Administradores cadastrados</span>
          <span class="panel-badge" id="badgeAdmins">0 registros</span>
        </div>
        <div id="tabelaAdmins"><div class="empty"><span class="spinner"></span> Carregando...</div></div>
      </div>
    </div>

    <!-- TAB: SISTEMAS -->
    <div class="tab-content" id="tab-sistemas">
      <div class="page-header">
        <div>
          <div class="page-title">Sistemas Monitron</div>
          <div class="page-sub">Dispositivos cadastrados na API Monitron</div>
        </div>
      </div>
      <div class="panel">
        <div class="panel-hdr">
          <span class="panel-title">Sistemas na API</span>
          <span class="panel-badge" id="badgeSistemas">0 sistemas</span>
        </div>
        <div id="tabelaSistemas"><div class="empty"><span class="spinner"></span> Carregando...</div></div>
      </div>
    </div>

    <!-- TAB: CONFIGURAÇÃO -->
    <div class="tab-content" id="tab-config">
      <div class="page-header">
        <div>
          <div class="page-title">Configuração</div>
          <div class="page-sub">Edite parâmetros dos reservatórios e bombas de cada sistema</div>
        </div>
      </div>
      <!-- Sub-tabs -->
      <div style="display:flex;gap:.3rem;margin-bottom:1rem;border-bottom:1px solid rgba(255,255,255,.08);padding-bottom:.5rem">
        <button class="cfg-tab-btn active" id="cfgsubtab-btn-sistema" onclick="switchConfigSubTab('sistema',this)">⚙️ Configuração do Sistema</button>
        <button class="cfg-tab-btn" id="cfgsubtab-btn-labels" onclick="switchConfigSubTab('labels',this)">🏷️ Labels I/O</button>
      </div>

      <!-- Sub-tab: Configuração do Sistema -->
      <div id="cfgsubtab-sistema">
        <div class="panel">
          <div class="panel-hdr"><span class="panel-title">Configuração do Sistema</span></div>
          <div class="sys-select-bar">
            <label>Sistema:</label>
            <select id="configSysSelect" onchange="loadConfig(this.value)">
              <option value="">— Selecione um sistema —</option>
            </select>
          </div>
          <div id="configContent" style="padding:0 1.1rem 1.1rem"><div class="empty" style="padding:2rem 0">Selecione um sistema para ver a configuração.</div></div>
        </div>
      </div>

      <!-- Sub-tab: Labels I/O -->
      <div id="cfgsubtab-labels" style="display:none">
        <div class="panel">
          <div class="panel-hdr">
            <span class="panel-title">Labels de Entradas/Saídas Digitais</span>
            <span class="panel-badge">Global</span>
          </div>
          <div style="padding:.9rem 1.1rem;font-size:.78rem;color:var(--txt2);border-bottom:1px solid rgba(0,180,255,.06)">
            Configure os nomes exibidos no dashboard, histórico e relatórios para cada entrada/saída digital.
            Defina o que significa o <strong style="color:var(--txt)">Valor 0</strong> e o <strong style="color:var(--txt)">Valor 1</strong> de cada entrada, e qual estado representa <span style="color:var(--red)">falha</span> no dashboard.
          </div>
          <div id="ioConfigEditor" style="padding:.9rem 1.1rem">
            <div class="empty"><span class="spinner"></span> Carregando...</div>
          </div>
        </div>
      </div>
    </div>

    <!-- TAB: MANUTENÇÃO -->
    <div class="tab-content" id="tab-manutencao">
      <div class="page-header">
        <div>
          <div class="page-title">Manutenção</div>
          <div class="page-sub">Histórico, fornecedores, leituras manuais e agenda dos sistemas</div>
        </div>
        <div style="display:flex;gap:.6rem;flex-wrap:wrap">
          <button class="btn btn-primary" onclick="openModalManutNova()">+ Registro</button>
          <button class="btn" onclick="openModalFornecedor()">+ Fornecedor</button>
        </div>
      </div>

      <!-- SUB-ABAS -->
      <div style="display:flex;gap:.3rem;border-bottom:1px solid var(--rim);margin-bottom:1rem;padding-bottom:.4rem;flex-wrap:wrap">
        <button class="sub-tab active" id="mTab-historico"   onclick="switchMTab('historico')">📋 Histórico</button>
        <button class="sub-tab"       id="mTab-planos"       onclick="switchMTab('planos')">📅 Planos</button>
        <button class="sub-tab"       id="mTab-agenda"       onclick="switchMTab('agenda')">🔧 Agenda Monitron</button>
        <button class="sub-tab"       id="mTab-fornecedores" onclick="switchMTab('fornecedores')">🏭 Fornecedores</button>
        <button class="sub-tab"       id="mTab-hidro"        onclick="switchMTab('hidro')">💧 Leitura Manual</button>
        <button class="sub-tab"       id="mTab-csv"          onclick="switchMTab('csv')">⬇ Exportar</button>
      </div>

      <!-- PLANOS DE MANUTENÇÃO (M1) -->
      <div id="mPane-planos" style="display:none">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;flex-wrap:wrap;gap:.5rem">
          <div>
            <div style="font-weight:700;font-size:.88rem">Planos de Manutenção por Condomínio</div>
            <div style="font-size:.72rem;color:var(--txt3)">Limpeza de caixa, troca de boia, manutenção de bombas e inspeções periódicas</div>
          </div>
          <div style="display:flex;gap:.5rem">
            <button class="btn btn-outline" style="font-size:.78rem" onclick="openModalManutTipo(0)">+ Tipo</button>
            <button class="btn btn-primary" style="font-size:.78rem" onclick="openModalManutContrato(0)">+ Plano</button>
          </div>
        </div>

        <!-- Tipos cadastrados -->
        <div class="panel" style="margin-bottom:1rem">
          <div style="padding:.7rem 1rem;border-bottom:1px solid var(--rim);font-size:.78rem;font-weight:700;color:var(--txt2);letter-spacing:.04em;text-transform:uppercase">Tipos de Manutenção</div>
          <div id="tabelaManutTipos" style="padding:.5rem 0"><div class="empty"><span class="spinner"></span></div></div>
        </div>

        <!-- Contratos / agenda -->
        <div style="display:flex;gap:.5rem;align-items:center;margin-bottom:.7rem;flex-wrap:wrap">
          <select id="planosFiltroCond" onchange="loadManutContratos()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-size:.8rem;outline:none;font-family:'Inter',sans-serif">
            <option value="">— Todos os condomínios —</option>
          </select>
          <button class="btn btn-outline" style="font-size:.78rem" onclick="loadManutContratos()">🔄 Atualizar</button>
        </div>
        <div class="panel">
          <div id="tabelaManutContratos"><div class="empty"><span class="spinner"></span></div></div>
        </div>
      </div>

      <!-- HISTÓRICO DE MANUTENÇÕES (S3/A5) -->
      <div id="mPane-historico">
        <div style="display:flex;gap:.6rem;margin-bottom:.8rem;flex-wrap:wrap;align-items:center">
          <select id="manutFiltroSistema" onchange="loadHistoricoManut()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
            <option value="">— Todos os sistemas —</option>
          </select>
          <select id="manutFiltroTipo" onchange="loadHistoricoManut()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
            <option value="">Todos os tipos</option>
            <option value="corretiva">Corretiva</option>
            <option value="preventiva">Preventiva</option>
            <option value="inspecao">Inspeção</option>
            <option value="outro">Outro</option>
          </select>
        </div>
        <div class="panel" id="manutHistoricoTabela"><div class="empty" style="padding:2rem 0">Carregando...</div></div>
      </div>

      <!-- AGENDA MONITRON (existente) -->
      <div id="mPane-agenda" style="display:none">
        <div class="panel">
          <div class="panel-hdr"><span class="panel-title">Agenda de Manutenção — Monitron</span></div>
          <div class="sys-select-bar">
            <label>Sistema:</label>
            <select id="manutSysSelect" onchange="loadManutencao(this.value)">
              <option value="">— Selecione um sistema —</option>
            </select>
          </div>
          <div id="manutContent" style="padding:0 1.1rem 1.1rem"><div class="empty" style="padding:2rem 0">Selecione um sistema.</div></div>
        </div>
      </div>

      <!-- FORNECEDORES (A8) -->
      <div id="mPane-fornecedores" style="display:none">
        <div class="panel" id="fornecedoresTabela"><div class="empty" style="padding:2rem 0">Carregando...</div></div>
      </div>

      <!-- LEITURA MANUAL HIDRÔMETRO (S5) -->
      <div id="mPane-hidro" style="display:none">
        <div style="display:flex;gap:.6rem;margin-bottom:.8rem;align-items:center">
          <select id="hidroManualSistema" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
            <option value="">— Selecione um sistema —</option>
          </select>
          <button class="btn btn-primary" onclick="openModalHidroManual()">+ Leitura Manual</button>
          <button class="btn" onclick="loadHidroManual()">Atualizar</button>
        </div>
        <div class="panel" id="hidroManualTabela"><div class="empty" style="padding:2rem 0">Selecione um sistema.</div></div>
      </div>

      <!-- EXPORTAR CSV (S9 + A9) -->
      <div id="mPane-csv" style="display:none">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
          <div class="panel">
            <div class="panel-title" style="margin-bottom:1rem">📊 Histórico por Sistema</div>
            <div class="form-group">
              <label>Sistema</label>
              <select id="csvSistema" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.45rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;width:100%;outline:none">
                <option value="">— Selecione —</option>
              </select>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:.6rem">
              <div class="form-group"><label>De</label><input type="month" id="csvDe" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.45rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;width:100%;outline:none"></div>
              <div class="form-group"><label>Até</label><input type="month" id="csvAte" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.45rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;width:100%;outline:none"></div>
            </div>
            <button class="btn btn-primary" style="margin-top:.5rem" onclick="exportHistoricoCsv()">⬇ Baixar CSV</button>
          </div>
          <div class="panel">
            <div class="panel-title" style="margin-bottom:1rem">📈 Consolidado Multi-condomínio</div>
            <p style="font-size:.8rem;color:var(--txt2);margin-bottom:1rem">Exporta resumo mensal de todos os sistemas no período selecionado.</p>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:.6rem">
              <div class="form-group"><label>De</label><input type="month" id="csvConsDe" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.45rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;width:100%;outline:none"></div>
              <div class="form-group"><label>Até</label><input type="month" id="csvConsAte" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.45rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;width:100%;outline:none"></div>
            </div>
            <button class="btn btn-primary" style="margin-top:.5rem" onclick="exportConsolidadoCsv()">⬇ Baixar CSV Consolidado</button>
          </div>
        </div>
      </div>
    </div>

    <!-- ══ HISTÓRICO ══ -->
    <div class="tab-content" id="tab-historico">
      <div class="page-header">
        <div>
          <div class="page-title">Histórico</div>
          <div class="page-sub">Série temporal de níveis e registro de alertas disparados</div>
        </div>
      </div>

      <!-- SUB-TABS -->
      <div style="display:flex;gap:.4rem;flex-wrap:wrap;margin-bottom:1rem">
        <button class="sub-tab active" id="hTab-nivel"   onclick="switchHTab('nivel')">📈 Nível</button>
        <button class="sub-tab"        id="hTab-alertas" onclick="switchHTab('alertas')">🚨 Alertas Disparados</button>
      </div>

      <!-- PAINEL NÍVEL -->
      <div id="hPane-nivel">

      <!-- FILTROS -->
      <div class="panel" style="margin-bottom:.8rem">
        <!-- Atalhos de período -->
        <div style="display:flex;gap:.4rem;flex-wrap:wrap;margin-bottom:.75rem">
          <span style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--txt3);align-self:center;margin-right:.2rem">Período:</span>
          <button onclick="setPeriodo('hoje')"   class="btn btn-outline" style="padding:.28rem .7rem;font-size:.73rem">Hoje</button>
          <button onclick="setPeriodo('ontem')"  class="btn btn-outline" style="padding:.28rem .7rem;font-size:.73rem">Ontem</button>
          <button onclick="setPeriodo('7dias')"  class="btn btn-outline" style="padding:.28rem .7rem;font-size:.73rem">7 dias</button>
          <button onclick="setPeriodo('mes')"    class="btn btn-outline" style="padding:.28rem .7rem;font-size:.73rem">Este mês</button>
        </div>
        <!-- Controles -->
        <div style="display:flex;flex-wrap:wrap;gap:.8rem;align-items:flex-end">
          <div style="display:flex;flex-direction:column;gap:.3rem;flex:1;min-width:180px">
            <label style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--txt2)">Sistema</label>
            <select id="histSysSelect" style="background:var(--bg2);border:1px solid var(--rim);border-radius:7px;padding:.5rem .8rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;outline:none">
              <option value="">— Selecione —</option>
            </select>
          </div>
          <div style="display:flex;flex-direction:column;gap:.3rem">
            <label style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--txt2)">Data início</label>
            <input type="datetime-local" id="histDtIni" style="background:var(--bg2);border:1px solid var(--rim);border-radius:7px;padding:.5rem .8rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;outline:none">
          </div>
          <div style="display:flex;flex-direction:column;gap:.3rem">
            <label style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--txt2)">Data fim</label>
            <input type="datetime-local" id="histDtFim" style="background:var(--bg2);border:1px solid var(--rim);border-radius:7px;padding:.5rem .8rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;outline:none">
          </div>
          <div style="display:flex;flex-direction:column;gap:.3rem">
            <label style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--txt2)">Resolução</label>
            <select id="histResolucao" style="background:var(--bg2);border:1px solid var(--rim);border-radius:7px;padding:.5rem .8rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;outline:none">
              <option value="auto">Auto</option>
              <option value="5">5 min</option>
              <option value="15">15 min</option>
              <option value="60">1 hora</option>
            </select>
          </div>
          <button class="btn btn-primary" onclick="buscarHistorico()" id="btnBuscarHist" style="height:36px;align-self:flex-end">Buscar</button>
          <button class="btn btn-outline" onclick="limparCacheHistorico()" title="Forçar nova busca na API Monitron" style="height:36px;align-self:flex-end;font-size:.75rem;opacity:.7">↺ Limpar cache</button>
          <button class="btn btn-outline" onclick="exportCSV()" id="btnExportCSV" style="height:36px;align-self:flex-end;display:none">↓ CSV</button>
          <div style="align-self:flex-end;font-size:.72rem;color:var(--txt3)" id="histInfo">—</div>
        </div>
      </div>

      <!-- KPIs RESUMO -->
      <div id="histKpis" style="display:none;grid-template-columns:repeat(auto-fit,minmax(155px,1fr));gap:.6rem;margin-bottom:.8rem"></div>

      <!-- GRÁFICO NÍVEL % -->
      <div class="panel" id="histChartPanel" style="display:none;margin-bottom:.8rem">
        <div class="panel-hdr" style="margin-bottom:.6rem">
          <span class="panel-title">Nível dos Reservatórios (%)</span>
          <span id="histAnomaliasBadge" style="display:none;font-size:.65rem;background:rgba(255,80,80,.15);color:#ff6b6b;border:1px solid rgba(255,80,80,.3);border-radius:5px;padding:.15rem .5rem;margin-left:.6rem"></span>
        </div>
        <div style="position:relative;height:220px"><canvas id="histChartNivel"></canvas></div>
      </div>

      <!-- GRÁFICO VOLUME -->
      <div class="panel" id="histChartVol" style="display:none;margin-bottom:.8rem">
        <div class="panel-hdr" style="margin-bottom:.6rem">
          <span class="panel-title">Volume dos Reservatórios (L)</span>
        </div>
        <div style="position:relative;height:190px"><canvas id="histChartVolume"></canvas></div>
      </div>

      <!-- GRÁFICO HIDRÔMETRO -->
      <div class="panel" id="histChartHidPanel" style="display:none;margin-bottom:.8rem">
        <div class="panel-hdr" style="margin-bottom:.6rem">
          <span class="panel-title">Hidrômetro (L)</span>
        </div>
        <div style="position:relative;height:170px"><canvas id="histChartHid"></canvas></div>
      </div>

      <!-- GRÁFICO BOMBAS -->
      <div class="panel" id="histChartBombasPanel" style="display:none;margin-bottom:.8rem">
        <div class="panel-hdr" style="margin-bottom:.6rem">
          <span class="panel-title">Estado das Bombas (Ligada/Desligada)</span>
        </div>
        <div style="position:relative;height:170px"><canvas id="histChartBombas"></canvas></div>
      </div>

      <!-- GRÁFICO VAZÃO -->
      <div class="panel" id="histChartVazaoPanel" style="display:none;margin-bottom:.8rem">
        <div class="panel-hdr" style="margin-bottom:.6rem">
          <span class="panel-title">Vazão Hidrômetro (L/dia)</span>
        </div>
        <div style="position:relative;height:170px"><canvas id="histChartVazao"></canvas></div>
      </div>

      <!-- REDE -->
      <div class="panel" id="histChartRedePanel" style="display:none;margin-bottom:.8rem">
        <div class="panel-hdr" style="margin-bottom:.6rem">
          <span class="panel-title">🌐 Internet — WAN &amp; Latência</span>
          <span id="histRedeBadge" style="display:none;margin-left:.6rem;font-size:.65rem;padding:.1rem .5rem;border-radius:10px;background:rgba(255,68,68,.15);color:#ff4444;font-weight:700"></span>
        </div>
        <div style="position:relative;height:160px"><canvas id="histChartRede"></canvas></div>
      </div>

      <!-- ENTRADAS DIGITAIS -->
      <div class="panel" id="histEntradasPanel" style="display:none;margin-bottom:.8rem">
        <div class="panel-hdr" style="margin-bottom:.8rem">
          <span class="panel-title">Entradas Digitais</span>
          <span style="font-size:.68rem;color:var(--txt3);margin-left:.5rem">Estado ao final do período · badge = nº de variações</span>
        </div>
        <div id="histEntradasGrid"></div>
      </div>

      <!-- ESTADO VAZIO -->
      <div id="histEmpty" class="panel" style="text-align:center;padding:3rem;color:var(--txt3);font-size:.85rem">
        Selecione um sistema e período para carregar o histórico.
      </div>

      </div><!-- /hPane-nivel -->

      <!-- PAINEL ALERTAS DISPARADOS -->
      <div id="hPane-alertas" style="display:none">

        <!-- KPIs -->
        <div id="hAlertKpis" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:.6rem;margin-bottom:.8rem"></div>

        <!-- FILTROS -->
        <div class="panel" style="margin-bottom:.8rem">
          <div style="display:flex;flex-wrap:wrap;gap:.8rem;align-items:flex-end">
            <div style="display:flex;flex-direction:column;gap:.3rem;flex:1;min-width:180px">
              <label style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--txt2)">Sistema</label>
              <select id="hAlertSys" style="background:var(--bg2);border:1px solid var(--rim);border-radius:7px;padding:.5rem .8rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;outline:none">
                <option value="0">— Todos —</option>
              </select>
            </div>
            <div style="display:flex;flex-direction:column;gap:.3rem;flex:1;min-width:160px">
              <label style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--txt2)">Tipo</label>
              <select id="hAlertTipo" style="background:var(--bg2);border:1px solid var(--rim);border-radius:7px;padding:.5rem .8rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;outline:none">
                <option value="todos">— Todos —</option>
                <option value="sup_critico">Sup Crítico</option>
                <option value="sup_aviso">Sup Aviso</option>
                <option value="inf_critico">Inf Crítico</option>
                <option value="inf_aviso">Inf Aviso</option>
                <option value="sup_transbordo">Sup Transbordo</option>
                <option value="inf_transbordo">Inf Transbordo</option>
                <option value="vazamento_noturno">Vazamento Noturno</option>
                <option value="consumo_anomalo_diario">Consumo Anômalo</option>
                <option value="dados_sem_retorno">Sem Retorno</option>
                <option value="dados_congelados">Dados Congelados</option>
                <option value="wan_offline">WAN Offline</option>
                <option value="bomba0_falha,bomba1_falha,bomba2_falha">Bomba Falha</option>
                <option value="bomba0_surto,bomba1_surto,bomba2_surto">Bomba Surto</option>
              </select>
            </div>
            <div style="display:flex;flex-direction:column;gap:.3rem">
              <label style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--txt2)">De</label>
              <input type="date" id="hAlertDtIni" style="background:var(--bg2);border:1px solid var(--rim);border-radius:7px;padding:.5rem .8rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;outline:none">
            </div>
            <div style="display:flex;flex-direction:column;gap:.3rem">
              <label style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--txt2)">Até</label>
              <input type="date" id="hAlertDtFim" style="background:var(--bg2);border:1px solid var(--rim);border-radius:7px;padding:.5rem .8rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;outline:none">
            </div>
            <div style="display:flex;flex-direction:column;gap:.3rem;justify-content:flex-end">
              <label style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--txt2)">&nbsp;</label>
              <label style="display:flex;align-items:center;gap:.4rem;cursor:pointer;font-size:.8rem;color:var(--txt2)">
                <input type="checkbox" id="hAlertNaoVis" style="accent-color:var(--cyan)"> Não visualizados
              </label>
            </div>
            <button class="btn btn-primary" onclick="buscarAlertasHistorico()" style="height:36px;align-self:flex-end">Buscar</button>
            <button class="btn btn-outline" id="btnHAlertCSV" onclick="exportarAlertasCSV()" style="height:36px;align-self:flex-end;display:none">↓ CSV</button>
          </div>
        </div>

        <!-- TABELA -->
        <div class="panel" style="overflow-x:auto">
          <div id="hAlertTable"><div class="empty" style="padding:2rem;text-align:center;color:var(--txt3);font-size:.85rem">Use os filtros acima para buscar alertas disparados.</div></div>
        </div>

      </div><!-- /hPane-alertas -->

    </div>

    <!-- ══ SEGURANÇA ══ -->
    <div class="tab-content" id="tab-seguranca">
      <div class="page-header">
        <div>
          <div class="page-title">Segurança</div>
          <div class="page-sub">IPs bloqueados por excesso de tentativas de login</div>
        </div>
        <div style="display:flex;gap:.6rem">
          <button class="btn btn-secondary" onclick="loadBloqueios()">↺ Atualizar</button>
          <button class="btn btn-danger" onclick="desbloquearTodos()">Desbloquear Todos</button>
        </div>
      </div>
      <div class="panel">
        <div id="bloqueiosGrid">
          <div class="empty" style="padding:2rem 0">Carregando...</div>
        </div>
      </div>
    </div>

    <!-- ════════════════════════════════════════════════
         PERFIS DE ACESSO
    ════════════════════════════════════════════════ -->
    <!-- ── TAB PLANOS ─────────────────────────────────────────────────────── -->
    <div class="tab-content" id="tab-planos">
      <div class="page-header">
        <div>
          <div class="page-title">Planos</div>
          <div class="page-sub">Configure os planos de serviço e as funcionalidades disponíveis em cada nível</div>
        </div>
        <div style="display:flex;gap:.6rem;align-items:center">
          <button class="btn btn-secondary" onclick="loadPlanos()">↺ Atualizar</button>
          <button class="btn btn-primary" onclick="openPlano(0)">＋ Novo Plano</button>
        </div>
      </div>

      <div id="planosGrid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(360px,1fr));gap:1rem">
        <div class="empty" style="grid-column:1/-1;padding:2rem 0"><span class="spinner"></span> Carregando...</div>
      </div>

      <div style="margin-top:1.5rem;padding:1rem 1.2rem;background:rgba(0,180,255,.04);border:1px solid rgba(0,180,255,.08);border-radius:10px">
        <div style="font-size:.72rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--cyan);opacity:.8;margin-bottom:.7rem">Features disponíveis no catálogo</div>
        <div id="planosCatalogo" style="display:flex;flex-wrap:wrap;gap:.4rem"></div>
      </div>
    </div>

    <!-- Modal: criar/editar plano -->
    <div class="modal-bg" id="modalPlano">
      <div class="modal" style="max-width:560px;width:95%">
        <div class="modal-header">
          <div class="modal-title" id="planoModalTitulo">Novo Plano</div>
          <button class="modal-close" onclick="closeModal('modalPlano')">&#x2715;</button>
        </div>
        <input type="hidden" id="planoId">
        <div style="padding:1.2rem 1.4rem;display:flex;flex-direction:column;gap:1rem">
          <div style="display:grid;grid-template-columns:1fr auto;gap:.8rem;align-items:end">
            <div>
              <label style="font-size:.75rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.35rem">Nome do Plano *</label>
              <input type="text" id="planoNome" placeholder="Ex: Gold" maxlength="80"
                style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.85rem;outline:none">
            </div>
            <div>
              <label style="font-size:.75rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.35rem">Cor</label>
              <input type="color" id="planoCor" value="#00b4ff"
                style="width:48px;height:36px;border:1px solid var(--rim);border-radius:7px;background:rgba(255,255,255,.05);cursor:pointer;padding:2px">
            </div>
          </div>
          <div style="display:grid;grid-template-columns:1fr auto;gap:.8rem;align-items:end">
            <div>
              <label style="font-size:.75rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.35rem">Descricao</label>
              <input type="text" id="planoDesc" placeholder="Breve descricao do plano" maxlength="500"
                style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.85rem;outline:none">
            </div>
            <div>
              <label style="font-size:.75rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.35rem">Ordem</label>
              <input type="number" id="planoOrdem" value="99" min="1" max="99"
                style="width:60px;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .6rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.85rem;outline:none;text-align:center">
            </div>
          </div>
          <div>
            <label style="font-size:.75rem;font-weight:700;color:var(--txt2);display:block;margin-bottom:.5rem">Features incluidas no plano</label>
            <div id="planoFeaturesGrid" style="display:flex;flex-direction:column;gap:.5rem"></div>
          </div>
        </div>
        <div style="padding:.9rem 1.4rem;border-top:1px solid rgba(0,180,255,.07);display:flex;justify-content:flex-end;gap:.7rem">
          <button class="btn btn-secondary" onclick="closeModal('modalPlano')">Cancelar</button>
          <button class="btn btn-primary" onclick="salvarPlano()">Salvar</button>
        </div>
      </div>
    </div>

    <!-- ── TAB PERFIS ─────────────────────────────────────────────────────── -->
    <div class="tab-content" id="tab-perfis">
      <div class="page-header">
        <div>
          <div class="page-title">Perfis de Acesso</div>
          <div class="page-sub">Defina quais funcionalidades cada perfil pode acessar no sistema</div>
        </div>
        <div style="display:flex;gap:.6rem;align-items:center">
          <button class="btn btn-secondary" onclick="loadPerfis()">↺ Atualizar</button>
          <button class="btn btn-primary" onclick="openPerfil(0)">＋ Novo Perfil</button>
        </div>
      </div>

      <!-- Grid de cards de perfis -->
      <div id="perfisGrid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(340px,1fr));gap:1rem">
        <div class="empty" style="grid-column:1/-1;padding:2rem 0"><span class="spinner"></span> Carregando...</div>
      </div>

      <!-- Legenda do catálogo -->
      <div style="margin-top:1.5rem;padding:1rem 1.2rem;background:rgba(0,180,255,.04);border:1px solid rgba(0,180,255,.08);border-radius:10px">
        <div style="font-size:.72rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--cyan);opacity:.8;margin-bottom:.7rem">Funcionalidades disponíveis</div>
        <div id="catalogoFuncs" style="display:flex;flex-wrap:wrap;gap:.4rem"></div>
      </div>
    </div>

    <!-- Modal: editar/criar perfil -->
    <div class="modal-bg" id="modalPerfil">
      <div class="modal" style="max-width:560px;width:95%">
        <div class="modal-header">
          <div class="modal-title" id="perfilModalTitulo">Novo Perfil</div>
          <button class="modal-close" onclick="closeModal('modalPerfil')">✕</button>
        </div>
        <input type="hidden" id="perfilId">
        <div style="padding:1.2rem 1.4rem;display:flex;flex-direction:column;gap:1rem">
          <div>
            <label style="font-size:.75rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.35rem">Nome do Perfil *</label>
            <input type="text" id="perfilNome" placeholder="Ex: Gestor Financeiro" maxlength="60"
              style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.85rem;outline:none">
          </div>
          <div>
            <label style="font-size:.75rem;font-weight:600;color:var(--txt2);display:block;margin-bottom:.35rem">Descrição</label>
            <input type="text" id="perfilDesc" placeholder="Breve descrição do perfil" maxlength="200"
              style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.85rem;outline:none">
          </div>
          <div>
            <label style="font-size:.75rem;font-weight:700;color:var(--txt2);display:block;margin-bottom:.5rem">Funcionalidades permitidas</label>
            <div id="perfilAcoesGrid" style="display:flex;flex-direction:column;gap:.5rem"></div>
          </div>
        </div>
        <div style="padding:.9rem 1.4rem;border-top:1px solid rgba(0,180,255,.07);display:flex;justify-content:flex-end;gap:.7rem">
          <button class="btn btn-secondary" onclick="closeModal('modalPerfil')">Cancelar</button>
          <button class="btn btn-success" id="btnSalvarPerfil" onclick="salvarPerfil()">✅ Salvar</button>
        </div>
      </div>
    </div>

    <!-- ════════════════════════════════════════════════
         AUDITORIA
    ════════════════════════════════════════════════ -->
    <div class="tab-content" id="tab-auditoria">
      <div class="page-header">
        <div>
          <div class="page-title">Log de Auditoria</div>
          <div class="page-sub">Histórico de ações administrativas</div>
        </div>
        <div style="display:flex;gap:.6rem;align-items:center">
          <input id="auditFiltro" type="text" placeholder="Filtrar..." style="background:var(--bg2);border:1px solid var(--rim);border-radius:7px;padding:.42rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;outline:none;width:200px">
          <button class="btn btn-secondary" onclick="loadAuditoria()">↺ Atualizar</button>
        </div>
      </div>
      <div class="panel">
        <div id="auditoriaGrid"><div class="empty" style="padding:2rem 0">Carregando...</div></div>
        <div id="auditoriaNav" style="display:flex;align-items:center;gap:.7rem;margin-top:.8rem;font-size:.75rem;color:var(--txt3)"></div>
      </div>
    </div>

    <!-- ── ABA REDE ───────────────────────────────────────────────────────── -->
    <div class="tab-content" id="tab-rede">
      <div class="page-header">
        <div>
          <div class="page-title">Monitoramento de Rede</div>
          <div class="page-sub">MikroTik via SNMP/VPN &mdash; status e métricas por condomínio</div>
        </div>
        <button class="btn btn-primary" onclick="openModalRede(0)">+ Adicionar dispositivo</button>
      </div>

      <!-- Grid de cards de dispositivos -->
      <div id="redeGrid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:1rem;margin-bottom:1.5rem">
        <div class="empty" style="grid-column:1/-1;padding:2rem 0">Carregando...</div>
      </div>
    </div>

    <!-- ── ABA CONTRATOS ──────────────────────────────────────────────────── -->
    <div class="tab-content" id="tab-contratos">
      <div class="page-header">
        <div>
          <div class="page-title">Contratos / Condomínios</div>
          <div class="page-sub">Gerencie condomínios, contratos e equipamentos vinculados</div>
        </div>
        <div style="display:flex;gap:.6rem;align-items:center">
          <span class="page-badge" id="badgeContratos">— condomínios</span>
          <button class="btn btn-primary" onclick="openCond(0)">＋ Novo Condomínio</button>
        </div>
      </div>
      <div class="panel">
        <div id="tabelaContratos"><div class="empty" style="padding:2rem 0"><span class="spinner"></span></div></div>
      </div>

      <!-- Calendário de Vencimentos (A7) -->
      <div class="panel" style="margin-top:1.2rem">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem">
          <div>
            <div style="font-weight:700;font-size:.9rem">📅 Calendário de Vencimentos</div>
            <div style="font-size:.72rem;color:var(--txt3)">Contratos, manutenções e cobranças nos próximos 90 dias</div>
          </div>
          <button class="btn btn-outline" style="font-size:.78rem" onclick="loadCalendarioVenc()">🔄 Atualizar</button>
        </div>
        <div id="calendarioVencContent"><div style="font-size:.8rem;color:var(--txt3);padding:.5rem 0">Clique em Atualizar para carregar.</div></div>
      </div>

      <!-- Reajuste em Lote (A11) -->
      <div class="panel" style="margin-top:1.2rem">
        <div style="font-weight:700;font-size:.9rem;margin-bottom:.3rem">📈 Reajuste em Lote</div>
        <div style="font-size:.72rem;color:var(--txt3);margin-bottom:1rem">Aplique um percentual de reajuste à mensalidade de múltiplos condomínios de uma vez</div>
        <div style="display:flex;gap:.8rem;align-items:flex-end;flex-wrap:wrap;margin-bottom:1rem">
          <div class="form-group" style="margin:0;min-width:180px">
            <label style="font-size:.75rem">Percentual de Reajuste (%)</label>
            <input type="number" id="reajustePerc" step="0.01" min="-50" max="200" placeholder="Ex: 5.50" style="font-size:.85rem">
          </div>
          <button class="btn btn-outline" onclick="previewReajuste()">🔍 Preview</button>
          <button class="btn btn-primary" id="btnAplicarReajuste" onclick="aplicarReajuste()" disabled>✅ Aplicar</button>
        </div>
        <div id="reajusteListaContratos" style="margin-bottom:.8rem;font-size:.8rem;color:var(--txt3)">Carregue os contratos acima para selecionar.</div>
        <div id="reajustePreviewResult" style="display:none;background:var(--bg3);border:1px solid var(--rim);border-radius:8px;padding:.8rem;font-size:.8rem;margin-top:.5rem"></div>
      </div>
    </div>

    <!-- ── ABA CHAMADOS (A6 + A10 SLA) ──────────────────────────────────── -->
    <div class="tab-content" id="tab-chamados">
      <div class="page-header">
        <div>
          <div class="page-title">Chamados</div>
          <div class="page-sub">Suporte interno entre síndico e administradora</div>
        </div>
        <div style="display:flex;gap:.6rem;align-items:center">
          <span class="page-badge" id="badgeChamados">—</span>
        </div>
      </div>

      <!-- KPIs SLA (A10) -->
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:.8rem;margin-bottom:1.2rem" id="chamadosKpis">
        <div class="kpi-card"><div class="kpi-label">Abertos</div><div class="kpi-val" id="kpiChamAberto">—</div></div>
        <div class="kpi-card"><div class="kpi-label">Em andamento</div><div class="kpi-val" id="kpiChamAndamento">—</div></div>
        <div class="kpi-card"><div class="kpi-label">Aguardando</div><div class="kpi-val" id="kpiChamAguardando">—</div></div>
        <div class="kpi-card"><div class="kpi-label">Urgentes</div><div class="kpi-val" id="kpiChamUrgente" style="color:var(--red)">—</div></div>
        <div class="kpi-card"><div class="kpi-label">Tempo Médio (h)</div><div class="kpi-val" id="kpiChamTempo">—</div></div>
      </div>

      <!-- Filtros -->
      <div style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;margin-bottom:1rem">
        <select id="chamFiltroStatus" onchange="loadChamados()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-size:.8rem;outline:none;font-family:'Inter',sans-serif">
          <option value="">Todos os status</option>
          <option value="aberto">Aberto</option>
          <option value="em_andamento">Em andamento</option>
          <option value="aguardando">Aguardando</option>
          <option value="resolvido">Resolvido</option>
          <option value="fechado">Fechado</option>
        </select>
        <select id="chamFiltroPrioridade" onchange="loadChamados()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-size:.8rem;outline:none;font-family:'Inter',sans-serif">
          <option value="">Toda prioridade</option>
          <option value="urgente">Urgente</option>
          <option value="alta">Alta</option>
          <option value="media">Média</option>
          <option value="baixa">Baixa</option>
        </select>
        <button class="btn btn-outline" style="font-size:.78rem" onclick="loadChamados()">🔄 Atualizar</button>
      </div>

      <!-- Lista de chamados -->
      <div class="panel">
        <div id="tabelaChamados"><div class="empty"><span class="spinner"></span></div></div>
      </div>
    </div>

    <!-- Modal: thread do chamado -->
    <div class="modal-bg" id="modalChamado" onclick="if(event.target===this)closeModal('modalChamado')">
      <div class="modal" style="max-width:640px;max-height:88vh;display:flex;flex-direction:column">
        <div class="modal-header">
          <span id="chamModalTitulo">Chamado</span>
          <button class="modal-close" onclick="closeModal('modalChamado')">✕</button>
        </div>
        <div style="padding:.6rem 1.2rem;border-bottom:1px solid var(--rim);display:flex;gap:.5rem;flex-wrap:wrap;align-items:center">
          <span id="chamModalBadgeStatus" class="badge"></span>
          <span id="chamModalBadgePrio" class="badge"></span>
          <span id="chamModalCond" style="font-size:.75rem;color:var(--txt3)"></span>
          <div style="flex:1"></div>
          <select id="chamModalNovoStatus" style="background:var(--bg3);border:1px solid var(--rim);border-radius:6px;padding:.28rem .6rem;color:var(--txt);font-size:.75rem;outline:none;font-family:'Inter',sans-serif">
            <option value="aberto">Aberto</option>
            <option value="em_andamento">Em andamento</option>
            <option value="aguardando">Aguardando resposta</option>
            <option value="resolvido">Resolvido</option>
            <option value="fechado">Fechado</option>
          </select>
          <button class="btn btn-outline" style="font-size:.74rem;padding:.28rem .7rem" onclick="chamSalvarStatus()">Salvar status</button>
        </div>
        <div id="chamMsgs" style="flex:1;overflow-y:auto;padding:1rem 1.2rem;display:flex;flex-direction:column;gap:.7rem"></div>
        <div style="padding:.8rem 1.2rem;border-top:1px solid var(--rim);display:flex;gap:.5rem">
          <textarea id="chamResposta" rows="2" placeholder="Digite sua resposta…" style="flex:1;background:var(--bg3);border:1px solid var(--rim);border-radius:7px;padding:.5rem .8rem;color:var(--txt);font-size:.82rem;resize:none;font-family:'Inter',sans-serif;outline:none"></textarea>
          <button class="btn btn-primary" style="align-self:flex-end" onclick="chamResponder()">Enviar</button>
        </div>
      </div>
    </div>

    <!-- ── ABA FINANCEIRO ─────────────────────────────────────────────────── -->
    <div class="tab-content" id="tab-financeiro">
      <div class="page-header">
        <div>
          <div class="page-title">Financeiro</div>
          <div class="page-sub">Cobranças, custos e serviços por condomínio</div>
        </div>
      </div>

      <!-- KPI Cards -->
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:.9rem;margin-bottom:1.2rem">
        <div class="kpi-card green">
          <div class="kpi-label">Recebido (mês)</div>
          <div class="kpi-val green sm" id="finKpiRecebido">—</div>
        </div>
        <div class="kpi-card blue">
          <div class="kpi-label">A receber</div>
          <div class="kpi-val blue sm" id="finKpiAreceber">—</div>
        </div>
        <div class="kpi-card red">
          <div class="kpi-label">Em atraso</div>
          <div class="kpi-val red sm" id="finKpiAtrasado">—</div>
        </div>
        <div class="kpi-card amber">
          <div class="kpi-label">Custos (mês)</div>
          <div class="kpi-val amber sm" id="finKpiCustos">—</div>
        </div>
        <div class="kpi-card purple">
          <div class="kpi-label">OS abertas</div>
          <div class="kpi-val purple" id="finKpiServicos">—</div>
        </div>
      </div>

      <!-- Sub-abas -->
      <div style="display:flex;gap:.3rem;margin-bottom:1rem;border-bottom:1px solid rgba(255,255,255,.08);padding-bottom:.5rem">
        <button class="cfg-tab-btn active" id="finSubBtnCob"  onclick="switchFinSub('cobrancas')">💳 Cobranças</button>
        <button class="cfg-tab-btn"        id="finSubBtnCust" onclick="switchFinSub('custos')">📉 Custos</button>
        <button class="cfg-tab-btn"        id="finSubBtnServ" onclick="switchFinSub('servicos')">🔧 Serviços</button>
        <button class="cfg-tab-btn"        id="finSubBtnLucr" onclick="switchFinSub('lucratividade')">📊 Lucratividade</button>
      </div>

      <!-- Sub: Cobranças -->
      <div id="finSubCob">
        <div style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap;margin-bottom:.8rem">
          <span style="font-size:.75rem;color:var(--txt3);display:flex;align-items:center;gap:.3rem">
            Competência:
            <button type="button" onclick="finNavMes(-1)" style="background:none;border:none;color:var(--txt2);cursor:pointer;font-size:1.1rem;padding:0 .25rem;line-height:1" title="Mês anterior">‹</button>
            <input type="month" id="finCompetencia" style="background:var(--bg2);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.25rem .5rem;border-radius:.4rem;font-size:.78rem" onchange="loadFinCobrancas()">
            <button type="button" onclick="finNavMes(1)" style="background:none;border:none;color:var(--txt2);cursor:pointer;font-size:1.1rem;padding:0 .25rem;line-height:1" title="Próximo mês">›</button>
          </span>
          <button class="btn btn-outline" onclick="finAtualizarAtraso()" style="font-size:.75rem">⏰ Atualizar atrasos</button>
          <button class="btn btn-primary" onclick="finGerarMes()" id="btnFinGerar">＋ Gerar mês</button>
        </div>
        <div class="panel">
          <div id="finTabela"><div class="empty" style="padding:2rem 0"><span class="spinner"></span></div></div>
        </div>
      </div>

      <!-- Sub: Custos -->
      <div id="finSubCust" style="display:none">
        <div style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap;margin-bottom:.8rem">
          <label style="font-size:.75rem;color:var(--txt3);display:flex;align-items:center;gap:.4rem">
            Período:
            <input type="month" id="finCustPeriodo" style="background:var(--bg2);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.25rem .5rem;border-radius:.4rem;font-size:.78rem" onchange="loadFinCustos()">
          </label>
          <select id="finCustCondFiltro" style="background:var(--bg2);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.25rem .5rem;border-radius:.4rem;font-size:.78rem" onchange="loadFinCustos()">
            <option value="">Todos os condomínios</option>
          </select>
          <button class="btn btn-primary" onclick="abrirFinCusto(0)">＋ Novo custo</button>
        </div>
        <div class="panel">
          <div id="finTabelaCust"><div class="empty" style="padding:2rem 0"><span class="spinner"></span></div></div>
        </div>
      </div>

      <!-- Sub: Serviços -->
      <div id="finSubServ" style="display:none">
        <div style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap;margin-bottom:.8rem">
          <label style="font-size:.75rem;color:var(--txt3);display:flex;align-items:center;gap:.4rem">
            Período:
            <input type="month" id="finServPeriodo" style="background:var(--bg2);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.25rem .5rem;border-radius:.4rem;font-size:.78rem" onchange="loadFinServicos()">
          </label>
          <select id="finServCondFiltro" style="background:var(--bg2);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.25rem .5rem;border-radius:.4rem;font-size:.78rem" onchange="loadFinServicos()">
            <option value="">Todos os condomínios</option>
          </select>
          <select id="finServStatusFiltro" style="background:var(--bg2);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.25rem .5rem;border-radius:.4rem;font-size:.78rem" onchange="loadFinServicos()">
            <option value="">Todos os status</option>
            <option value="agendado">Agendado</option>
            <option value="em_andamento">Em andamento</option>
            <option value="concluido">Concluído</option>
            <option value="cancelado">Cancelado</option>
          </select>
          <button class="btn btn-primary" onclick="abrirFinServico(0)">＋ Nova OS</button>
        </div>
        <div class="panel">
          <div id="finTabelaServ"><div class="empty" style="padding:2rem 0"><span class="spinner"></span></div></div>
        </div>
      </div>

      <!-- Sub: Lucratividade -->
      <div id="finSubLucr" style="display:none">
        <div style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap;margin-bottom:.8rem">
          <label style="font-size:.75rem;color:var(--txt3);display:flex;align-items:center;gap:.4rem">
            Tipo:
            <select id="finLucrTipo" onchange="finLucrTipoChange()" style="background:var(--bg2);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.25rem .5rem;border-radius:.4rem;font-size:.78rem">
              <option value="mes">Mensal</option>
              <option value="ano">Anual</option>
            </select>
          </label>
          <label style="font-size:.75rem;color:var(--txt3);display:flex;align-items:center;gap:.4rem">
            Período:
            <input type="month" id="finLucrMes" style="background:var(--bg2);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.25rem .5rem;border-radius:.4rem;font-size:.78rem">
            <input type="number" id="finLucrAno" style="display:none;background:var(--bg2);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.25rem .5rem;border-radius:.4rem;font-size:.78rem;width:5rem" min="2020" max="2099">
          </label>
          <button class="btn btn-primary" onclick="loadFinLucratividade()">Calcular</button>
        </div>
        <div class="panel">
          <div id="finTabelaLucr"><div class="empty" style="padding:2rem 0"><span class="spinner" style="display:none"></span><span style="color:var(--txt3);font-size:.85rem">Selecione o período e clique em Calcular</span></div></div>
        </div>
      </div>
    </div>

    <!-- ── ABA ORÇAMENTO ─────────────────────────────────────────────────── -->
    <div class="tab-content" id="tab-orcamento">
      <div class="page-header">
        <div>
          <div class="page-title">Orçamentos</div>
          <div class="page-sub">Catálogo, propostas comerciais, comissões e metas de vendas</div>
        </div>
        <div class="header-actions">
          <button class="btn btn-primary" onclick="orcNovoOrcamento()">+ Novo Orçamento</button>
        </div>
      </div>

      <!-- Sub-tabs -->
      <div style="display:flex;gap:.3rem;border-bottom:1px solid var(--rim);margin-bottom:1.2rem;flex-wrap:wrap;padding-bottom:.4rem">
        <button class="fin-sub active" id="orcSub-orcamentos" onclick="switchOrcSub('orcamentos')">📋 Orçamentos</button>
        <button class="fin-sub" id="orcSub-catalogo" onclick="switchOrcSub('catalogo')">📦 Catálogo</button>
        <button class="fin-sub" id="orcSub-comissoes" onclick="switchOrcSub('comissoes')">💰 Comissões</button>
        <button class="fin-sub" id="orcSub-metas" onclick="switchOrcSub('metas')">🎯 Metas</button>
        <button class="fin-sub" id="orcSub-dashboard" onclick="switchOrcSub('dashboard')">📊 Dashboard</button>
      </div>

      <!-- ── ORÇAMENTOS ── -->
      <div id="orcPane-orcamentos">
        <div style="display:flex;gap:.6rem;margin-bottom:.8rem;flex-wrap:wrap;align-items:center">
          <select id="orcFiltroStatus" onchange="loadOrcamentos()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
            <option value="">Todos os status</option>
            <option value="rascunho">Rascunho</option>
            <option value="enviado">Enviado</option>
            <option value="aprovado">Aprovado</option>
            <option value="reprovado">Reprovado</option>
            <option value="cancelado">Cancelado</option>
            <option value="expirado">Expirado</option>
          </select>
          <select id="orcFiltroVendedor" onchange="loadOrcamentos()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
            <option value="">Todos os vendedores</option>
          </select>
          <input type="month" id="orcFiltroMes" onchange="loadOrcamentos()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
          <div style="flex:1"></div>
          <button class="btn" style="padding:.35rem .7rem;font-size:.75rem" onclick="orcExportCsv('orcamentos')" title="Exportar CSV">⬇ CSV</button>
        </div>
        <div class="panel">
          <div id="orcTabelaOrcamentos"><div class="empty"><span class="spinner"></span></div></div>
        </div>
      </div>

      <!-- ── CATÁLOGO ── -->
      <div id="orcPane-catalogo" style="display:none">
        <!-- Sub-tabs catálogo -->
        <div style="display:flex;gap:.3rem;margin-bottom:1rem">
          <button class="fin-sub active" id="orcCatSub-produtos" onclick="switchOrcCatSub('produtos')" style="font-size:.74rem">Produtos</button>
          <button class="fin-sub" id="orcCatSub-servicos" onclick="switchOrcCatSub('servicos')" style="font-size:.74rem">Serviços</button>
          <button class="fin-sub" id="orcCatSub-kits" onclick="switchOrcCatSub('kits')" style="font-size:.74rem">Kits</button>
          <button class="fin-sub" id="orcCatSub-condicoes" onclick="switchOrcCatSub('condicoes')" style="font-size:.74rem">💳 Cond. Pagamento</button>
        </div>

        <div id="orcCatPane-produtos">
          <div style="display:flex;justify-content:flex-end;margin-bottom:.7rem">
            <button class="btn btn-primary" onclick="orcAbrirProduto()">+ Produto</button>
          </div>
          <div class="panel">
            <div id="orcTabelaProdutos"><div class="empty"><span class="spinner"></span></div></div>
          </div>
        </div>

        <div id="orcCatPane-servicos" style="display:none">
          <div style="display:flex;justify-content:flex-end;margin-bottom:.7rem">
            <button class="btn btn-primary" onclick="orcAbrirServico()">+ Serviço</button>
          </div>
          <div class="panel">
            <div id="orcTabelaServicos"><div class="empty"><span class="spinner"></span></div></div>
          </div>
        </div>

        <div id="orcCatPane-kits" style="display:none">
          <div style="display:flex;justify-content:flex-end;margin-bottom:.7rem">
            <button class="btn btn-primary" onclick="orcAbrirKit()">+ Kit</button>
          </div>
          <div class="panel">
            <div id="orcTabelaKits"><div class="empty"><span class="spinner"></span></div></div>
          </div>
        </div>

        <div id="orcCatPane-condicoes" style="display:none">
          <div class="panel" style="padding:1rem">
            <p style="font-size:.78rem;color:var(--txt2);margin-bottom:.8rem">Lista de condições de pagamento que aparece como opções no formulário de orçamento. Uma por linha.</p>
            <textarea id="orcCondicoesEdit" rows="10" placeholder="Uma condição por linha..." style="width:100%;background:rgba(255,255,255,.04);border:1px solid var(--rim);border-radius:7px;padding:.6rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.84rem;resize:vertical;outline:none;line-height:1.7"></textarea>
            <div style="display:flex;justify-content:flex-end;margin-top:.7rem">
              <button class="btn btn-primary" onclick="salvarCondicoesPag()">💾 Salvar condições</button>
            </div>
          </div>
        </div>
      </div>

      <!-- ── COMISSÕES ── -->
      <div id="orcPane-comissoes" style="display:none">
        <div style="display:flex;gap:.6rem;margin-bottom:.8rem;flex-wrap:wrap;align-items:center">
          <select id="orcComFiltroVendedor" onchange="loadOrcComissoes()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
            <option value="">Todos os vendedores</option>
          </select>
          <select id="orcComFiltroStatus" onchange="loadOrcComissoes()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
            <option value="">Todos os status</option>
            <option value="pendente">Pendente</option>
            <option value="aprovada">Aprovada</option>
            <option value="paga">Paga</option>
            <option value="cancelada">Cancelada</option>
          </select>
          <input type="month" id="orcComFiltroMes" onchange="loadOrcComissoes()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
          <div style="flex:1"></div>
          <button class="btn" style="padding:.35rem .7rem;font-size:.75rem" onclick="orcExportCsv('comissoes')" title="Exportar CSV">⬇ CSV</button>
        </div>
        <div class="panel">
          <div id="orcTabelaComissoes"><div class="empty"><span class="spinner"></span></div></div>
        </div>
      </div>

      <!-- ── METAS ── -->
      <div id="orcPane-metas" style="display:none">
        <div style="display:flex;gap:.6rem;margin-bottom:.8rem;align-items:center">
          <input type="month" id="orcMetaFiltroMes" onchange="loadOrcMetas()" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
          <div style="flex:1"></div>
          <button class="btn btn-primary" onclick="orcAbrirMeta()">+ Nova Meta</button>
        </div>
        <div class="panel">
          <div id="orcTabelaMetas"><div class="empty"><span class="spinner"></span></div></div>
        </div>
      </div>

      <!-- ── DASHBOARD ── -->
      <div id="orcPane-dashboard" style="display:none">
        <div style="display:flex;gap:.6rem;margin-bottom:1rem;align-items:center">
          <input type="month" id="orcDashMes" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.38rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
          <button class="btn btn-primary" onclick="loadOrcDashboard()">Carregar</button>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:.9rem;margin-bottom:1.2rem">
          <div class="kpi-card green"><div class="kpi-label">Receita Aprovada</div><div class="kpi-val green sm" id="orcKpiReceita">—</div></div>
          <div class="kpi-card blue"><div class="kpi-label">Orçamentos Enviados</div><div class="kpi-val blue sm" id="orcKpiEnviados">—</div></div>
          <div class="kpi-card amber"><div class="kpi-label">Aprovados</div><div class="kpi-val amber sm" id="orcKpiAprovados">—</div></div>
          <div class="kpi-card red"><div class="kpi-label">Reprovados / Exp.</div><div class="kpi-val red sm" id="orcKpiReprovados">—</div></div>
          <div class="kpi-card"><div class="kpi-label">Margem Média</div><div class="kpi-val sm" id="orcKpiMargem" style="color:var(--cyan)">—</div></div>
          <div class="kpi-card"><div class="kpi-label">Taxa de Conversão</div><div class="kpi-val sm" id="orcKpiConversao" style="color:var(--green)">—</div></div>
          <div class="kpi-card"><div class="kpi-label">Comissões (pend.)</div><div class="kpi-val sm" id="orcKpiComissoes" style="color:var(--amber)">—</div></div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.9rem">
          <div class="panel">
            <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--txt3);margin-bottom:.8rem">Por Vendedor</div>
            <div id="orcDashPorVendedor"><div class="empty" style="padding:2rem 0"><span style="color:var(--txt3)">Selecione o período e clique em Carregar</span></div></div>
          </div>
          <div class="panel">
            <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--txt3);margin-bottom:.8rem">Ranking de Kits</div>
            <div id="orcDashRankingKits"><div class="empty" style="padding:2rem 0"><span style="color:var(--txt3)">—</span></div></div>
          </div>
        </div>
      </div>
    </div><!-- /tab-orcamento -->

  </div><!-- /content -->
</div><!-- /main -->

<div class="toast" id="toastContainer"></div>

<!-- MODAL EDITAR CONFIGURAÇÃO -->
<div class="modal-bg" id="modalConfig">
  <div class="modal" style="max-width:780px">
    <h3>⚙️ Editar Configuração — <span id="cfgSisNome" style="color:var(--cyan)">...</span></h3>
    <!-- Tabs -->
    <div style="display:flex;gap:.3rem;margin-bottom:1.2rem;border-bottom:1px solid rgba(255,255,255,.08);padding-bottom:.5rem">
      <button class="cfg-tab-btn active" onclick="switchCfgTab('reservatorios',this)">🏗️ Reservatórios</button>
      <button class="cfg-tab-btn" onclick="switchCfgTab('bombas',this)">⚙️ Bombas</button>
      <button class="cfg-tab-btn" onclick="switchCfgTab('calibracao',this)">🎯 Calibração</button>
      <button class="cfg-tab-btn" onclick="switchCfgTab('manutencao_cfg',this)">🔧 Manutenção</button>
    </div>

    <!-- Tab: Reservatórios -->
    <div class="cfg-tab-content" id="cfgtab-reservatorios">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.2rem">
        <div>
          <div class="form-section-title">🏗️ Reservatório Superior</div>
          <div class="form-grid" style="grid-template-columns:1fr 1fr">
            <div class="form-group"><label>Nível Máx (%)</label><input id="cfg_sup_max" type="number" min="0" max="100"></div>
            <div class="form-group"><label>Nível Mín (%)</label><input id="cfg_sup_min" type="number" min="0" max="100"></div>
            <div class="form-group"><label>Alarme (%)</label><input id="cfg_sup_alarme" type="number" min="0" max="100"></div>
            <div class="form-group"><label>Tipo (0=Caixa 1=Cil.)</label><input id="cfg_sup_tipo" type="number" min="0" max="1"></div>
            <div class="form-group"><label>Raio/Lado A (cm)</label><input id="cfg_sup_raio" type="number" min="0"></div>
            <div class="form-group"><label>Lado B (cm)</label><input id="cfg_sup_ladob" type="number" min="0"></div>
            <div class="form-group"><label>Profundidade (cm)</label><input id="cfg_sup_prof" type="number" min="0"></div>
          </div>
        </div>
        <div>
          <div class="form-section-title">🏗️ Reservatório Inferior</div>
          <div class="form-grid" style="grid-template-columns:1fr 1fr">
            <div class="form-group"><label>Nível Máx (%)</label><input id="cfg_inf_max" type="number" min="0" max="100"></div>
            <div class="form-group"><label>Nível Mín (%)</label><input id="cfg_inf_min" type="number" min="0" max="100"></div>
            <div class="form-group"><label>Alarme (%)</label><input id="cfg_inf_alarme" type="number" min="0" max="100"></div>
            <div class="form-group"><label>Tipo (0=Caixa 1=Cil.)</label><input id="cfg_inf_tipo" type="number" min="0" max="1"></div>
            <div class="form-group"><label>Raio/Lado A (cm)</label><input id="cfg_inf_raio" type="number" min="0"></div>
            <div class="form-group"><label>Lado B (cm)</label><input id="cfg_inf_ladob" type="number" min="0"></div>
            <div class="form-group"><label>Profundidade (cm)</label><input id="cfg_inf_prof" type="number" min="0"></div>
          </div>
        </div>
      </div>
    </div>

    <!-- Tab: Bombas & Sistema -->
    <div class="cfg-tab-content" id="cfgtab-bombas" style="display:none">
      <div class="form-section-title">⚙️ Bombas Habilitadas</div>
      <div class="form-grid">
        <div class="form-group"><label>Bomba 1</label><select id="cfg_bomba1"><option value="S">✅ Habilitada</option><option value="N">❌ Desabilitada</option></select></div>
        <div class="form-group"><label>Bomba 2</label><select id="cfg_bomba2"><option value="S">✅ Habilitada</option><option value="N">❌ Desabilitada</option></select></div>
        <div class="form-group"><label>Bomba 3</label><select id="cfg_bomba3"><option value="S">✅ Habilitada</option><option value="N">❌ Desabilitada</option></select></div>
        <div class="form-group"><label>Intervalo envio status (min)</label><input id="cfg_intervalo" type="number" min="1" max="60"></div>
      </div>
      <div class="form-section-title" style="margin-top:1rem">🔄 Zerar Contadores</div>
      <div style="font-size:.73rem;color:var(--txt3);margin-bottom:.7rem">Use ao trocar ou reparar uma bomba para reiniciar horas e acionamentos no dispositivo. Ação imediata e irreversível.</div>
      <div style="display:flex;gap:.6rem;flex-wrap:wrap">
        <button class="btn btn-outline" style="color:var(--amber);border-color:rgba(255,170,0,.3);font-size:.78rem" type="button" onclick="zerarBomba(1)">🔄 Zerar Bomba 1</button>
        <button class="btn btn-outline" style="color:var(--amber);border-color:rgba(255,170,0,.3);font-size:.78rem" type="button" onclick="zerarBomba(2)">🔄 Zerar Bomba 2</button>
        <button class="btn btn-outline" style="color:var(--amber);border-color:rgba(255,170,0,.3);font-size:.78rem" type="button" onclick="zerarBomba(3)">🔄 Zerar Bomba 3</button>
      </div>
    </div>

    <!-- Tab: Calibração -->
    <div class="cfg-tab-content" id="cfgtab-calibracao" style="display:none">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
        <!-- Superior -->
        <div class="config-card" style="padding:1rem">
          <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.9rem">
            <h3 style="margin:0">🏗️ Superior</h3>
            <span id="calib_sup_live" style="font-size:.7rem;color:var(--cyan);background:rgba(0,212,255,.1);border-radius:4px;padding:.1rem .4rem"></span>
          </div>
          <div class="config-row">
            <span class="lbl">Altura 1 - Vazio (cm)</span>
            <input id="calib_sup_ptzero" type="number" placeholder="10" style="width:90px;background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.25rem .5rem;color:var(--txt);font-size:.82rem;text-align:right">
          </div>
          <div class="config-row">
            <span class="lbl">Valor Sensor <span style="color:var(--txt3);font-size:.7rem">EA1</span></span>
            <div style="display:flex;align-items:center;gap:.3rem">
              <input id="calib_sup_zero" type="number" placeholder="865" style="width:90px;background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.25rem .5rem;color:var(--txt);font-size:.82rem;text-align:right">
              <button title="Capturar valor atual do dispositivo" type="button" onclick="capturarAnalogica('sup','zero')" style="background:transparent;border:1px solid rgba(0,212,255,.25);border-radius:5px;color:var(--cyan);padding:.25rem .4rem;cursor:pointer;font-size:.75rem;line-height:1">📡</button>
            </div>
          </div>
          <div class="config-row">
            <span class="lbl">Altura 2 - Fundo (cm)</span>
            <input id="calib_sup_pt" type="number" placeholder="27" style="width:90px;background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.25rem .5rem;color:var(--txt);font-size:.82rem;text-align:right">
          </div>
          <div class="config-row">
            <span class="lbl">Valor Sensor <span style="color:var(--txt3);font-size:.7rem">EA1</span></span>
            <div style="display:flex;align-items:center;gap:.3rem">
              <input id="calib_sup_val" type="number" placeholder="995" style="width:90px;background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.25rem .5rem;color:var(--txt);font-size:.82rem;text-align:right">
              <button title="Capturar valor atual do dispositivo" type="button" onclick="capturarAnalogica('sup','val')" id="btnCapSup" style="background:transparent;border:1px solid rgba(0,212,255,.25);border-radius:5px;color:var(--cyan);padding:.25rem .4rem;cursor:pointer;font-size:.75rem;line-height:1">📡</button>
            </div>
          </div>
        </div>
        <!-- Inferior -->
        <div class="config-card" style="padding:1rem">
          <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.9rem">
            <h3 style="margin:0">🏗️ Inferior</h3>
            <span id="calib_inf_live" style="font-size:.7rem;color:var(--cyan);background:rgba(0,212,255,.1);border-radius:4px;padding:.1rem .4rem"></span>
          </div>
          <div class="config-row">
            <span class="lbl">Altura 1 - Vazio (cm)</span>
            <input id="calib_inf_ptzero" type="number" placeholder="15" style="width:90px;background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.25rem .5rem;color:var(--txt);font-size:.82rem;text-align:right">
          </div>
          <div class="config-row">
            <span class="lbl">Valor Sensor <span style="color:var(--txt3);font-size:.7rem">EA2</span></span>
            <div style="display:flex;align-items:center;gap:.3rem">
              <input id="calib_inf_zero" type="number" placeholder="685" style="width:90px;background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.25rem .5rem;color:var(--txt);font-size:.82rem;text-align:right">
              <button title="Capturar valor atual do dispositivo" type="button" onclick="capturarAnalogica('inf','zero')" style="background:transparent;border:1px solid rgba(0,212,255,.25);border-radius:5px;color:var(--cyan);padding:.25rem .4rem;cursor:pointer;font-size:.75rem;line-height:1">📡</button>
            </div>
          </div>
          <div class="config-row">
            <span class="lbl">Altura 2 - Fundo (cm)</span>
            <input id="calib_inf_pt" type="number" placeholder="55" style="width:90px;background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.25rem .5rem;color:var(--txt);font-size:.82rem;text-align:right">
          </div>
          <div class="config-row">
            <span class="lbl">Valor Sensor <span style="color:var(--txt3);font-size:.7rem">EA2</span></span>
            <div style="display:flex;align-items:center;gap:.3rem">
              <input id="calib_inf_val" type="number" placeholder="1226" style="width:90px;background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.25rem .5rem;color:var(--txt);font-size:.82rem;text-align:right">
              <button title="Capturar valor atual do dispositivo" type="button" onclick="capturarAnalogica('inf','val')" id="btnCapInf" style="background:transparent;border:1px solid rgba(0,212,255,.25);border-radius:5px;color:var(--cyan);padding:.25rem .4rem;cursor:pointer;font-size:.75rem;line-height:1">📡</button>
            </div>
          </div>
        </div>
      </div>
      <div style="display:flex;align-items:center;justify-content:space-between;margin-top:.9rem">
        <button class="btn btn-outline" id="btnCapturarAnalogica" type="button" onclick="capturarAnalogica()" style="font-size:.78rem;color:var(--txt2)">📡 Capturar ambos</button>
        <button class="btn btn-outline" style="color:var(--cyan);border-color:rgba(0,212,255,.3)" id="btnSalvarCalib" onclick="salvarCalibracao()">🎯 Salvar Calibração</button>
      </div>
    </div>

    <!-- Tab: Manutenção (períodos) -->
    <div class="cfg-tab-content" id="cfgtab-manutencao_cfg" style="display:none">
      <p style="font-size:.78rem;color:var(--txt3);margin-bottom:1rem">Períodos de manutenção preventiva em meses. Use <strong>0</strong> para desativar o alerta da respectiva bomba ou caixa d'água.</p>
      <div class="form-grid" style="grid-template-columns:1fr 1fr">
        <div class="form-group"><label>Período Bomba 1 (meses)</label><input id="cfg_manut_b1" type="number" min="0" placeholder="0"></div>
        <div class="form-group"><label>Período Bomba 2 (meses)</label><input id="cfg_manut_b2" type="number" min="0" placeholder="0"></div>
        <div class="form-group"><label>Período Bomba 3 (meses)</label><input id="cfg_manut_b3" type="number" min="0" placeholder="0"></div>
        <div class="form-group"><label>Período Bomba 4 (meses)</label><input id="cfg_manut_b4" type="number" min="0" placeholder="0"></div>
        <div class="form-group"><label>Período Caixa d'Água (meses)</label><input id="cfg_manut_cx" type="number" min="0" placeholder="0"></div>
      </div>
    </div>

    <div style="display:flex;gap:.6rem;margin-top:1.5rem;justify-content:flex-end">
      <button class="btn btn-danger" onclick="closeModal('modalConfig')">Cancelar</button>
      <button class="btn btn-outline" onclick="previewConfig()" title="Visualizar o JSON exato que será enviado ao dispositivo antes de salvar">🔍 Preview JSON</button>
      <button class="btn btn-primary" id="btnSalvarConfig" onclick="salvarConfig()">💾 Salvar Configuração</button>
    </div>
    <input type="hidden" id="cfg_codigo">
    <input type="hidden" id="cfg_full_json">
    <input type="hidden" id="cfg_calib_json">
  </div>
</div>

<!-- MODAL PREVIEW JSON -->
<div class="modal-bg" id="modalPreviewJson">
  <div class="modal" style="max-width:700px;width:95vw">
    <div class="modal-header">
      <h3>🔍 Preview do Payload — Enviado ao Dispositivo</h3>
      <button class="modal-close" onclick="closeModal('modalPreviewJson')">✕</button>
    </div>
    <div style="margin-bottom:.8rem;padding:.6rem .9rem;background:rgba(255,170,0,.08);border:1px solid rgba(255,170,0,.25);border-radius:8px;font-size:.78rem;color:var(--amber,#ffa500)">
      ⚠️ Verifique o JSON abaixo antes de confirmar. Este é o payload <strong>exato</strong> que será enviado ao Monitron via <code>/config/update</code>. A calibração deve sempre estar presente.
    </div>
    <div style="position:relative">
      <pre id="previewJsonContent" style="background:var(--bg2,#0d1b2a);border:1px solid var(--bdr,#1a3a5c);border-radius:8px;padding:1rem;font-size:.72rem;line-height:1.5;overflow:auto;max-height:55vh;color:var(--cyan,#00cfff);white-space:pre-wrap;word-break:break-all"></pre>
      <button onclick="copiarPreviewJson()" style="position:absolute;top:.5rem;right:.5rem;background:rgba(0,207,255,.12);border:1px solid rgba(0,207,255,.3);color:var(--cyan,#00cfff);border-radius:6px;padding:.25rem .6rem;font-size:.72rem;cursor:pointer" title="Copiar JSON">📋 Copiar</button>
    </div>
    <div id="previewJsonValidacao" style="margin-top:.6rem;font-size:.78rem"></div>
    <div style="display:flex;gap:.6rem;margin-top:1.2rem;justify-content:flex-end">
      <button class="btn btn-danger" onclick="_payloadConfirmado=null;closeModal('modalPreviewJson')">Cancelar</button>
      <button class="btn btn-primary" id="btnConfirmarEnvio" onclick="confirmarEnvioConfig()">✅ Confirmar e Salvar</button>
    </div>
  </div>
</div>

<!-- MODAL BACKUP -->
<div class="modal-bg" id="modalBackup">
  <div class="modal" style="max-width:420px">
    <h3>💾 Salvar Backup — <span id="backupSisNome" style="color:var(--cyan)">...</span></h3>
    <div class="form-group" style="margin-bottom:1.2rem">
      <label>Nome do backup *</label>
      <input id="backup_nome" placeholder="Ex: Configuração inicial, Pré-ajuste bomba...">
      <span style="font-size:.72rem;color:var(--txt3);margin-top:.3rem;display:block">Escolha um nome para identificar este backup.</span>
    </div>
    <div style="display:flex;gap:.6rem;justify-content:flex-end">
      <button class="btn btn-danger" onclick="closeModal('modalBackup')">Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarBackup" onclick="salvarBackup()">💾 Salvar Backup</button>
    </div>
    <input type="hidden" id="backup_codigo">
    <input type="hidden" id="backup_sis_nome">
    <input type="hidden" id="backup_local_nome">
  </div>
</div>

<!-- MODAL RESTORE -->
<div class="modal-bg" id="modalRestore">
  <div class="modal" style="max-width:500px">
    <h3>♻️ Restaurar Backup — <span id="restoreSisNome" style="color:var(--cyan)">...</span></h3>
    <p style="font-size:.82rem;color:var(--txt2);margin-bottom:1rem">Selecione um backup para restaurar a configuração do sistema:</p>
    <div id="restoreList" style="max-height:360px;overflow-y:auto;display:flex;flex-direction:column;gap:.4rem">
      <div class="empty"><span class="spinner"></span> Carregando...</div>
    </div>
    <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1.2rem">
      <button class="btn btn-danger" onclick="closeModal('modalRestore')">Fechar</button>
    </div>
    <input type="hidden" id="restore_codigo">
  </div>
</div>

<!-- MODAL ALERTAS CONFIGURÁVEIS — conteúdo movido para modalSistemaConfig -->
<div class="modal-bg" id="modalAlertas">
  <div>

    <!-- LINHA 1: Níveis + Autonomia Hídrica -->
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.7rem;margin-bottom:.7rem">

      <!-- Reservatório Superior -->
      <div style="background:rgba(0,180,255,.04);border:1px solid rgba(0,180,255,.14);border-radius:8px;padding:.75rem">
        <div style="font-size:.6rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--cyan);margin-bottom:.55rem">▲ RESERV. SUPERIOR</div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem">
          <div>
            <label style="font-size:.68rem;color:var(--txt3);display:block;margin-bottom:.2rem">⚠️ Atenção (%)</label>
            <input type="number" id="al_sup_warn" min="1" max="99" value="25" style="width:100%;font-size:.82rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.35rem .55rem;color:var(--txt);outline:none">
          </div>
          <div>
            <label style="font-size:.68rem;color:var(--txt3);display:block;margin-bottom:.2rem">🚨 Crítico (%)</label>
            <input type="number" id="al_sup_crit" min="1" max="99" value="15" style="width:100%;font-size:.82rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.35rem .55rem;color:var(--txt);outline:none">
          </div>
        </div>
        <div style="font-size:.63rem;color:var(--txt3);margin-top:.45rem">Push + toast ao cruzar cada threshold (cooldown 30 min)</div>
      </div>

      <!-- Reservatório Inferior -->
      <div style="background:rgba(0,80,200,.05);border:1px solid rgba(0,80,200,.18);border-radius:8px;padding:.75rem">
        <div style="font-size:.6rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#5599ff;margin-bottom:.55rem">▼ RESERV. INFERIOR</div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem">
          <div>
            <label style="font-size:.68rem;color:var(--txt3);display:block;margin-bottom:.2rem">⚠️ Atenção (%)</label>
            <input type="number" id="al_inf_warn" min="1" max="99" value="25" style="width:100%;font-size:.82rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.35rem .55rem;color:var(--txt);outline:none">
          </div>
          <div>
            <label style="font-size:.68rem;color:var(--txt3);display:block;margin-bottom:.2rem">🚨 Crítico (%)</label>
            <input type="number" id="al_inf_crit" min="1" max="99" value="15" style="width:100%;font-size:.82rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.35rem .55rem;color:var(--txt);outline:none">
          </div>
        </div>
        <div style="font-size:.63rem;color:var(--txt3);margin-top:.45rem">Push + toast ao cruzar cada threshold (cooldown 30 min)</div>
      </div>

      <!-- Autonomia Hídrica (R3) -->
      <div style="background:rgba(0,217,126,.04);border:1px solid rgba(0,217,126,.18);border-radius:8px;padding:.75rem">
        <div style="font-size:.6rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#00d97e;margin-bottom:.55rem">💧 AUTONOMIA HÍDRICA</div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem;margin-bottom:.5rem">
          <div>
            <label style="font-size:.68rem;color:var(--txt3);display:block;margin-bottom:.2rem">Cap. Superior (m³)</label>
            <input type="number" id="al_cap_sup" step="0.1" min="0" placeholder="Ex: 50" style="width:100%;font-size:.82rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.35rem .55rem;color:var(--txt);outline:none">
          </div>
          <div>
            <label style="font-size:.68rem;color:var(--txt3);display:block;margin-bottom:.2rem">Cap. Inferior (m³)</label>
            <input type="number" id="al_cap_inf" step="0.1" min="0" placeholder="Ex: 30" style="width:100%;font-size:.82rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.35rem .55rem;color:var(--txt);outline:none">
          </div>
        </div>
        <div style="margin-bottom:.5rem">
          <label style="font-size:.68rem;color:var(--txt3);display:block;margin-bottom:.2rem">Consumo diário estimado (m³/dia) <span style="color:var(--txt3);font-weight:400;font-style:italic">— usado quando não há hidrômetro</span></label>
          <input type="number" id="al_consumo_diario" step="0.1" min="0" placeholder="Ex: 2.5" style="width:100%;font-size:.82rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.35rem .55rem;color:var(--txt);outline:none">
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem;margin-bottom:.5rem">
          <div>
            <label style="font-size:.68rem;color:var(--txt3);display:block;margin-bottom:.2rem">⚠️ Alerta Atenção (h)</label>
            <input type="number" id="al_aut_aviso" step="1" min="1" max="720" placeholder="12" style="width:100%;font-size:.82rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.35rem .55rem;color:var(--txt);outline:none">
          </div>
          <div>
            <label style="font-size:.68rem;color:var(--txt3);display:block;margin-bottom:.2rem">🚨 Alerta Crítico (h)</label>
            <input type="number" id="al_aut_critico" step="1" min="1" max="720" placeholder="6" style="width:100%;font-size:.82rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.35rem .55rem;color:var(--txt);outline:none">
          </div>
        </div>
        <button type="button" onclick="calcCapacidadeDoHardware()" style="width:100%;font-size:.7rem;padding:.3rem .5rem;background:rgba(0,217,126,.08);border:1px solid rgba(0,217,126,.3);border-radius:6px;color:#00d97e;cursor:pointer">⚙️ Calcular capacidade do hardware</button>
        <div style="font-size:.63rem;color:var(--txt3);margin-top:.35rem">Consumo do hidrômetro tem prioridade sobre o estimado quando disponível</div>
      </div>
    </div>

    <!-- LINHA 2: Vazamentos + Bomba + WAN + Dados parados -->
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:.7rem;margin-bottom:.7rem">

      <!-- Consumo noturno -->
      <div style="background:var(--card2);border:1px solid var(--rim);border-radius:8px;padding:.75rem">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.5rem">
          <span style="font-size:.72rem;font-weight:700">🌙 Noturno</span>
          <label style="display:flex;align-items:center;gap:.25rem;cursor:pointer;font-size:.72rem">
            <input type="checkbox" id="al_vaz_not_ativo" style="accent-color:var(--cyan)"> Ativo
          </label>
        </div>
        <label style="font-size:.65rem;color:var(--txt3);display:block;margin-bottom:.2rem">Acima de (L/h)</label>
        <input type="number" id="al_vaz_not_lh" min="1" max="9999" value="20" style="width:100%;font-size:.82rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.35rem .55rem;color:var(--txt);outline:none">
        <div style="font-size:.62rem;color:var(--txt3);margin-top:.4rem">00h–05h · indica vazamento</div>
      </div>

      <!-- Consumo diário -->
      <div style="background:var(--card2);border:1px solid var(--rim);border-radius:8px;padding:.75rem">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.5rem">
          <span style="font-size:.72rem;font-weight:700">📈 Consumo Diário</span>
          <label style="display:flex;align-items:center;gap:.25rem;cursor:pointer;font-size:.72rem">
            <input type="checkbox" id="al_vaz_dia_ativo" style="accent-color:var(--cyan)"> Ativo
          </label>
        </div>
        <label style="font-size:.65rem;color:var(--txt3);display:block;margin-bottom:.2rem">× média histórica</label>
        <input type="number" id="al_vaz_dia_fator" min="1.1" max="10" step="0.1" value="2.0" style="width:100%;font-size:.82rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.35rem .55rem;color:var(--txt);outline:none">
        <div style="font-size:.62rem;color:var(--txt3);margin-top:.4rem">Vs. média dos últimos 3 meses</div>
      </div>

      <!-- Falha de bomba -->
      <div style="background:var(--card2);border:1px solid var(--rim);border-radius:8px;padding:.75rem">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.4rem">
          <span style="font-size:.72rem;font-weight:700">⚙️ Falha de Bomba</span>
          <label style="display:flex;align-items:center;gap:.25rem;cursor:pointer;font-size:.72rem">
            <input type="checkbox" id="al_bomba_ativo" style="accent-color:var(--cyan)"> Ativo
          </label>
        </div>
        <div style="font-size:.62rem;color:var(--txt3);margin-top:.3rem">Push ao detectar falha elétrica · cooldown 60 min</div>
      </div>

      <!-- Dados parados -->
      <div style="background:var(--card2);border:1px solid var(--rim);border-radius:8px;padding:.75rem">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.4rem">
          <span style="font-size:.72rem;font-weight:700">🔄 Dados Parados</span>
          <label style="display:flex;align-items:center;gap:.25rem;cursor:pointer;font-size:.72rem">
            <input type="checkbox" id="al_dados_parados_ativo" style="accent-color:var(--cyan)"> Ativo
          </label>
        </div>
        <div style="font-size:.62rem;color:var(--txt3);margin-top:.3rem">API sem retorno ou níveis sem variar por 1h · cooldown 2h</div>
      </div>
    </div>

    <!-- LINHA 3: WAN + Modo Manutenção lado a lado -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.7rem;margin-bottom:1rem">

      <!-- WAN offline -->
      <div id="al_wan_section" style="background:var(--card2);border:1px solid var(--rim);border-radius:8px;padding:.75rem">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.5rem">
          <span style="font-size:.72rem;font-weight:700">📡 Internet Offline (Mikrotik)</span>
          <label style="display:flex;align-items:center;gap:.25rem;cursor:pointer;font-size:.72rem">
            <input type="checkbox" id="al_wan_ativo" style="accent-color:var(--cyan)"> Ativo
          </label>
        </div>
        <div style="display:flex;align-items:center;gap:.6rem">
          <div style="flex:1">
            <label style="font-size:.65rem;color:var(--txt3);display:block;margin-bottom:.2rem">Alerta após (min offline)</label>
            <input type="number" id="al_wan_min" min="1" max="120" value="10" style="width:100%;font-size:.82rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.35rem .55rem;color:var(--txt);outline:none">
          </div>
          <div style="font-size:.62rem;color:var(--txt3);padding-top:.9rem">Cooldown 2h · só dispara se sensor ativo</div>
        </div>
      </div>

      <!-- Modo Manutenção -->
      <div style="background:rgba(255,170,0,.05);border:1px solid rgba(255,170,0,.2);border-radius:8px;padding:.75rem">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.5rem">
          <span style="font-size:.72rem;font-weight:700;color:#ffa500">🔧 Modo Manutenção</span>
          <label style="display:flex;align-items:center;gap:.25rem;cursor:pointer;font-size:.72rem">
            <input type="checkbox" id="al_manut_ativo" style="accent-color:#ffa500;width:14px;height:14px"> Ativo
          </label>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem">
          <div>
            <label style="font-size:.65rem;color:var(--txt3);display:block;margin-bottom:.2rem">Início</label>
            <input type="datetime-local" id="al_manut_inicio" style="width:100%;font-size:.78rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.35rem .55rem;color:var(--txt);outline:none">
          </div>
          <div>
            <label style="font-size:.65rem;color:var(--txt3);display:block;margin-bottom:.2rem">Fim</label>
            <input type="datetime-local" id="al_manut_fim" style="width:100%;font-size:.78rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.35rem .55rem;color:var(--txt);outline:none">
          </div>
        </div>
        <div style="font-size:.62rem;color:var(--txt3);margin-top:.4rem">Suprime todos os alertas durante a janela definida</div>
      </div>
    </div>

    <div style="display:flex;gap:.6rem;justify-content:flex-end">
      <button class="btn btn-danger" onclick="closeModal('modalAlertas')">Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarAlertas" onclick="salvarAlertas()">🔔 Salvar Alertas</button>
    </div>
    <input type="hidden" id="alertas_codigo">
  </div>
</div>

<!-- ── MODAL ORÇAMENTO (criar/editar) ─────────────────────────────────── -->
<div class="modal-bg" id="modalOrc">
  <div class="modal" style="max-width:720px">
    <h3 id="orcModalTitulo">Novo Orçamento</h3>

    <!-- Linha 1: Nome + Contato + Telefone -->
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.8rem">
      <div class="form-group" style="margin:0">
        <label>Cliente / Lead *</label>
        <input type="text" id="orcClienteNome" placeholder="Nome do cliente ou condomínio">
      </div>
      <div class="form-group" style="margin:0">
        <label>E-mail</label>
        <input type="text" id="orcClienteContato" placeholder="email@exemplo.com">
      </div>
      <div class="form-group" style="margin:0">
        <label>Telefone</label>
        <input type="text" id="orcClienteTelefone" placeholder="(00) 00000-0000">
      </div>
    </div>

    <!-- Linha 2: Endereço -->
    <div class="form-group" style="margin-top:.7rem">
      <label>Endereço completo</label>
      <input type="text" id="orcClienteEndereco" placeholder="Rua, número, bairro, cidade - UF">
    </div>

    <!-- Linha 3: Condomínio + Vendedor -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.8rem;margin-top:.7rem">
      <div class="form-group" style="margin:0">
        <label>Condomínio existente</label>
        <select id="orcCondominioId" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          <option value="">— Nenhum (lead) —</option>
        </select>
      </div>
      <div class="form-group" style="margin:0">
        <label>Vendedor</label>
        <select id="orcVendedorId" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          <option value="">— Sem vendedor —</option>
        </select>
      </div>
    </div>

    <!-- Linha 4: Mensalidade + Validade + Admin: Deslocamento + Dias -->
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:.8rem;margin-top:.7rem">
      <div class="form-group" style="margin:0">
        <label>Mensalidade proposta (R$)</label>
        <input type="text" id="orcMensalidadeProposta" placeholder="0,00" inputmode="decimal">
      </div>
      <div class="form-group" style="margin:0">
        <label>Validade</label>
        <input type="date" id="orcValidade">
      </div>
      <div class="form-group" style="margin:0">
        <label style="display:flex;gap:.4rem;align-items:center">Desp. deslocamento (R$) <span style="background:#1a3a5c;color:#7ab3d4;font-size:.6rem;padding:.1rem .35rem;border-radius:3px;font-weight:700">ADMIN</span></label>
        <input type="text" id="orcDespDesloc" placeholder="0,00" inputmode="decimal">
      </div>
      <div class="form-group" style="margin:0">
        <label style="display:flex;gap:.4rem;align-items:center">Dias de execução <span style="background:#1a3a5c;color:#7ab3d4;font-size:.6rem;padding:.1rem .35rem;border-radius:3px;font-weight:700">ADMIN</span></label>
        <input type="number" id="orcDiasExec" min="1" value="1" style="font-size:.85rem">
      </div>
    </div>

    <!-- Linha 5: Desconto + Condição -->
    <div style="display:grid;grid-template-columns:1fr 1fr 2fr;gap:.8rem;margin-top:.7rem">
      <div class="form-group" style="margin:0">
        <label>Desconto (%)</label>
        <input type="text" id="orcDescontoPct" placeholder="0" inputmode="decimal">
      </div>
      <div class="form-group" style="margin:0">
        <label>Desconto (R$)</label>
        <input type="text" id="orcDescontoVal" placeholder="0,00" inputmode="decimal">
      </div>
      <div class="form-group" style="margin:0">
        <label>Condição de Pagamento</label>
        <select id="orcCondicao" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          <option value="">— Selecione —</option>
        </select>
      </div>
    </div>

    <!-- Seção de Itens do Orçamento -->
    <div style="margin-top:.9rem;border:1px solid rgba(0,180,255,.15);border-radius:8px;padding:.75rem;background:rgba(0,180,255,.02)">
      <div style="font-size:.6rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--cyan);margin-bottom:.6rem">📦 ITENS DO ORÇAMENTO</div>
      <div style="display:grid;grid-template-columns:1fr auto 1fr auto 1fr auto;gap:.4rem;align-items:center;margin-bottom:.65rem">
        <select id="orcAddKitSel" style="background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.32rem .6rem;color:var(--txt);font-size:.8rem;outline:none;font-family:'Inter',sans-serif"><option value="">— Kit —</option></select>
        <button type="button" onclick="orcAdicionarKit()" class="btn btn-primary" style="font-size:.72rem;padding:.32rem .65rem;white-space:nowrap">+ Kit</button>
        <select id="orcAddProdSel" style="background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.32rem .6rem;color:var(--txt);font-size:.8rem;outline:none;font-family:'Inter',sans-serif"><option value="">— Produto —</option></select>
        <button type="button" onclick="orcAdicionarProduto()" class="btn" style="font-size:.72rem;padding:.32rem .65rem;white-space:nowrap">+ Produto</button>
        <select id="orcAddServSel" style="background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.32rem .6rem;color:var(--txt);font-size:.8rem;outline:none;font-family:'Inter',sans-serif"><option value="">— Serviço —</option></select>
        <button type="button" onclick="orcAdicionarServico()" class="btn" style="font-size:.72rem;padding:.32rem .65rem;white-space:nowrap">+ Serviço</button>
      </div>
      <div id="orcItensModalWrap" style="max-height:190px;overflow-y:auto">
        <div style="font-size:.78rem;color:var(--txt3);padding:.4rem 0">Nenhum item. Use os botões acima para montar o orçamento.</div>
      </div>
      <div id="orcItensModalTotal" style="text-align:right;font-size:.85rem;margin-top:.5rem;padding-top:.45rem;border-top:1px solid rgba(255,255,255,.07)"></div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.8rem;margin-top:.7rem">
      <div class="form-group" style="margin:0">
        <label>Observações internas</label>
        <textarea id="orcObsInterna" rows="3" placeholder="Visível apenas para a equipe..." style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.85rem;resize:vertical;outline:none"></textarea>
      </div>
      <div class="form-group" style="margin:0">
        <label>Observações ao cliente</label>
        <textarea id="orcObsCliente" rows="3" placeholder="Aparece na proposta enviada ao cliente..." style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.85rem;resize:vertical;outline:none"></textarea>
      </div>
    </div>

    <input type="hidden" id="orc_id">
    <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1.2rem">
      <button class="btn btn-danger" onclick="closeModal('modalOrc')">Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarOrc" onclick="salvarOrcamento()">💾 Salvar</button>
    </div>
  </div>
</div>

<!-- ── MODAL ITENS DO ORÇAMENTO ─────────────────────────────────────────── -->
<div class="modal-bg" id="modalOrcItens">
  <div class="modal" style="max-width:780px">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem">
      <h3>📋 Itens — <span id="orcItensNumero" style="color:var(--cyan)">ORC-—</span></h3>
      <button class="btn btn-primary" onclick="orcAbrirAddItem()">+ Adicionar Item</button>
    </div>
    <div id="orcItensTabela"><div class="empty"><span class="spinner"></span></div></div>
    <div style="margin-top:1rem;padding-top:.8rem;border-top:1px solid var(--rim);text-align:right;font-size:.82rem" id="orcItensTotais"></div>
    <div id="orcHistoricoWrap" style="display:none;margin-top:1rem;padding-top:.8rem;border-top:1px solid var(--rim)">
      <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--txt3);margin-bottom:.5rem">📋 Histórico</div>
      <div id="orcHistoricoLista"></div>
    </div>
    <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1rem">
      <button class="btn btn-danger" onclick="closeModal('modalOrcItens')">Fechar</button>
      <button class="btn btn-success" id="btnOrcEnviar" onclick="enviarOrcamento()">📧 Enviar Proposta</button>
    </div>
    <input type="hidden" id="orcItens_orcId">
  </div>
</div>

<!-- ── MODAL ADD/EDIT ITEM ─────────────────────────────────────────────── -->
<div class="modal-bg" id="modalOrcItem">
  <div class="modal" style="max-width:520px">
    <h3 id="orcItemTitulo">Adicionar Item</h3>
    <div class="form-group">
      <label>Tipo</label>
      <select id="orcItemTipo" onchange="orcItemTipoChange()" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        <option value="produto">Produto</option>
        <option value="servico">Serviço</option>
        <option value="personalizado">Personalizado</option>
      </select>
    </div>
    <div class="form-group" id="orcItemProdWrap">
      <label>Produto</label>
      <select id="orcItemProdId" onchange="orcItemProdChange()" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        <option value="">— Selecione —</option>
      </select>
    </div>
    <div class="form-group" id="orcItemServWrap" style="display:none">
      <label>Serviço</label>
      <select id="orcItemServId" onchange="orcItemServChange()" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        <option value="">— Selecione —</option>
      </select>
    </div>
    <div class="form-group">
      <label>Descrição *</label>
      <input type="text" id="orcItemDesc" placeholder="Descrição do item">
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.8rem">
      <div class="form-group" style="margin:0">
        <label>Quantidade</label>
        <input type="number" id="orcItemQtd" min="0.001" step="0.001" value="1">
      </div>
      <div class="form-group" style="margin:0">
        <label>Valor unitário (R$)</label>
        <input type="text" id="orcItemValUnit" placeholder="0,00" inputmode="decimal">
      </div>
      <div class="form-group" style="margin:0">
        <label>Desconto item (%)</label>
        <input type="text" id="orcItemDescPct" placeholder="0" inputmode="decimal">
      </div>
    </div>
    <input type="hidden" id="orcItem_id">
    <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1.2rem">
      <button class="btn btn-danger" onclick="closeModal('modalOrcItem')">Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarOrcItem" onclick="salvarOrcItem()">💾 Salvar</button>
    </div>
  </div>
</div>

<!-- ── MODAL PRODUTO ───────────────────────────────────────────────────── -->
<div class="modal-bg" id="modalOrcProduto">
  <div class="modal" style="max-width:540px">
    <h3 id="orcProdTitulo">Novo Produto</h3>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.8rem">
      <div class="form-group" style="margin:0">
        <label>SKU</label>
        <input type="text" id="orcProdSku" placeholder="Ex: SEN-001">
      </div>
      <div class="form-group" style="margin:0">
        <label>Categoria</label>
        <select id="orcProdCat" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          <option value="hardware">Hardware</option>
          <option value="sensor">Sensor</option>
          <option value="acessorio">Acessório</option>
          <option value="insumo">Insumo</option>
          <option value="software">Software</option>
        </select>
      </div>
    </div>
    <div class="form-group">
      <label>Nome *</label>
      <input type="text" id="orcProdNome" placeholder="Nome do produto">
    </div>
    <div class="form-group">
      <label>Fornecedor</label>
      <input type="text" id="orcProdFornec" placeholder="Nome do fornecedor">
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.8rem">
      <div class="form-group" style="margin:0">
        <label>Custo unit. (R$)</label>
        <input type="text" id="orcProdCusto" placeholder="0,00" inputmode="decimal">
      </div>
      <div class="form-group" style="margin:0">
        <label>Preço venda (R$)</label>
        <input type="text" id="orcProdPreco" placeholder="0,00" inputmode="decimal">
      </div>
      <div class="form-group" style="margin:0">
        <label>Margem mín. (%)</label>
        <input type="number" id="orcProdMargem" min="0" max="100" value="20">
      </div>
    </div>
    <div class="form-group">
      <label>Descrição</label>
      <textarea id="orcProdDesc" rows="2" placeholder="Descrição técnica..." style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.85rem;resize:vertical;outline:none"></textarea>
    </div>
    <input type="hidden" id="orcProd_id">
    <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1rem">
      <button class="btn btn-danger" onclick="closeModal('modalOrcProduto')">Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarOrcProd" onclick="salvarOrcProduto()">💾 Salvar</button>
    </div>
  </div>
</div>

<!-- ── MODAL SERVIÇO ───────────────────────────────────────────────────── -->
<div class="modal-bg" id="modalOrcServico">
  <div class="modal" style="max-width:480px">
    <h3 id="orcServTitulo">Novo Serviço</h3>
    <div class="form-group">
      <label>Nome *</label>
      <input type="text" id="orcServNome" placeholder="Nome do serviço">
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.8rem">
      <div class="form-group" style="margin:0">
        <label>Categoria</label>
        <select id="orcServCat" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          <option value="instalacao">Instalação</option>
          <option value="manutencao">Manutenção</option>
          <option value="calibracao">Calibração</option>
          <option value="treinamento">Treinamento</option>
          <option value="visita">Visita</option>
          <option value="outro">Outro</option>
        </select>
      </div>
      <div class="form-group" style="margin:0">
        <label>Unidade</label>
        <select id="orcServUnid" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          <option value="visita">Visita</option>
          <option value="hora">Hora</option>
          <option value="dia">Dia</option>
          <option value="unidade">Unidade</option>
        </select>
      </div>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.8rem">
      <div class="form-group" style="margin:0">
        <label>Valor unitário (R$)</label>
        <input type="text" id="orcServValor" placeholder="0,00" inputmode="decimal">
      </div>
      <div class="form-group" style="margin:0">
        <label>Custo interno (R$)</label>
        <input type="text" id="orcServCusto" placeholder="0,00" inputmode="decimal">
      </div>
    </div>
    <div class="form-group">
      <label>Descrição</label>
      <textarea id="orcServDesc" rows="2" placeholder="Descrição do serviço..." style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.85rem;resize:vertical;outline:none"></textarea>
    </div>
    <input type="hidden" id="orcServ_id">
    <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1rem">
      <button class="btn btn-danger" onclick="closeModal('modalOrcServico')">Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarOrcServ" onclick="salvarOrcServico()">💾 Salvar</button>
    </div>
  </div>
</div>

<!-- ── MODAL KIT ───────────────────────────────────────────────────────── -->
<div class="modal-bg" id="modalOrcKit">
  <div class="modal" style="max-width:540px">
    <h3 id="orcKitTitulo">Novo Kit</h3>
    <div class="form-group">
      <label>Nome *</label>
      <input type="text" id="orcKitNome" placeholder="Nome do kit">
    </div>
    <div class="form-group">
      <label>Descrição</label>
      <textarea id="orcKitDesc" rows="2" placeholder="Descrição do kit..." style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.85rem;resize:vertical;outline:none"></textarea>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.8rem">
      <div class="form-group" style="margin:0">
        <label>Mensalidade (R$)</label>
        <input type="text" id="orcKitMensalidade" placeholder="0,00" inputmode="decimal" title="Mensalidade sugerida para este kit — copiada automaticamente ao orçamento">
      </div>
      <div class="form-group" style="margin:0">
        <label>Comissão fixa (R$)</label>
        <input type="text" id="orcKitComissao" placeholder="0,00" inputmode="decimal">
      </div>
    </div>

    <div style="margin-top:.6rem;margin-bottom:.4rem;font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--txt3)">Itens do Kit</div>
    <div id="orcKitItensList" style="max-height:200px;overflow-y:auto;border:1px solid var(--rim);border-radius:7px;padding:.5rem"></div>
    <div style="display:grid;grid-template-columns:auto 1fr auto auto;gap:.5rem;margin-top:.6rem;align-items:center">
      <select id="orcKitItemTipo" onchange="orcKitItemTipoChange()" style="background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.4rem .6rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
        <option value="produto">Produto</option>
        <option value="servico">Serviço</option>
      </select>
      <select id="orcKitItemRef" style="background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.4rem .6rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
        <option value="">— Selecione —</option>
      </select>
      <input type="number" id="orcKitItemQtd" min="0.001" step="0.001" value="1" style="width:70px;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.4rem .5rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.8rem;outline:none">
      <button type="button" class="btn btn-primary" style="padding:.4rem .8rem;font-size:.78rem" onclick="orcKitAddItem()">+</button>
    </div>

    <input type="hidden" id="orcKit_id">
    <input type="hidden" id="orcKitItensData" value="[]">
    <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1.2rem">
      <button class="btn btn-danger" onclick="closeModal('modalOrcKit')">Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarOrcKit" onclick="salvarOrcKit()">💾 Salvar</button>
    </div>
  </div>
</div>

<!-- ── MODAL PAGAR COMISSÃO ────────────────────────────────────────────── -->
<div class="modal-bg" id="modalOrcPagarCom">
  <div class="modal" style="max-width:400px">
    <h3>💰 Pagar Comissão</h3>
    <p id="orcPagarComInfo" style="font-size:.85rem;color:var(--txt2);margin-bottom:1rem"></p>
    <div class="form-group">
      <label>Data de pagamento *</label>
      <input type="date" id="orcPagarComData">
    </div>
    <div class="form-group">
      <label>Observação</label>
      <input type="text" id="orcPagarComObs" placeholder="Banco, comprovante, etc.">
    </div>
    <input type="hidden" id="orcPagarCom_id">
    <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1.2rem">
      <button class="btn btn-danger" onclick="closeModal('modalOrcPagarCom')">Cancelar</button>
      <button class="btn btn-success" id="btnConfPagarCom" onclick="confirmarPagarCom()">✅ Confirmar Pagamento</button>
    </div>
  </div>
</div>

<!-- ── MODAL META VENDEDOR ─────────────────────────────────────────────── -->
<div class="modal-bg" id="modalOrcMeta">
  <div class="modal" style="max-width:420px">
    <h3 id="orcMetaTitulo">Nova Meta</h3>
    <div class="form-group">
      <label>Vendedor</label>
      <select id="orcMetaVendedor" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        <option value="">— Global (todos) —</option>
      </select>
    </div>
    <div class="form-group">
      <label>Mês de referência (YYYY-MM) *</label>
      <input type="month" id="orcMetaMes">
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.8rem">
      <div class="form-group" style="margin:0">
        <label>Meta (qtd. orçamentos)</label>
        <input type="number" id="orcMetaQtd" min="1" value="1">
      </div>
      <div class="form-group" style="margin:0">
        <label>Bônus (R$)</label>
        <input type="text" id="orcMetaBonus" placeholder="0,00" inputmode="decimal">
      </div>
    </div>
    <input type="hidden" id="orcMeta_id">
    <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1.2rem">
      <button class="btn btn-danger" onclick="closeModal('modalOrcMeta')">Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarOrcMeta" onclick="salvarOrcMeta()">💾 Salvar</button>
    </div>
  </div>
</div>

<!-- MODAL REGISTRO DE MANUTENÇÃO (S3/A5) -->
<!-- Modal: Tipo de Manutenção (M1) -->
<div class="modal-bg" id="modalManutTipo">
  <div class="modal" style="max-width:460px">
    <h3 id="modalManutTipoTitulo">📋 Tipo de Manutenção</h3>
    <input type="hidden" id="mtId">
    <div class="form-grid" style="grid-template-columns:1fr 1fr">
      <div class="form-group" style="grid-column:1/-1">
        <label>Nome *</label>
        <input type="text" id="mtNome" placeholder="Ex: Limpeza de Caixa d'Água">
      </div>
      <div class="form-group">
        <label>Slug (identificador)</label>
        <input type="text" id="mtSlug" placeholder="limpeza_caixa">
      </div>
      <div class="form-group">
        <label>Intervalo (meses)</label>
        <input type="number" id="mtIntervalo" min="1" max="120" placeholder="6">
      </div>
      <div class="form-group">
        <label>Custo Padrão (R$)</label>
        <input type="number" id="mtCusto" step="0.01" min="0" placeholder="0.00">
      </div>
      <div class="form-group" style="display:flex;align-items:center;gap:.5rem">
        <label style="margin:0"><input type="checkbox" id="mtAtivo" checked> Ativo</label>
      </div>
      <div class="form-group" style="grid-column:1/-1">
        <label>Descrição</label>
        <textarea id="mtDescricao" rows="2" style="resize:vertical"></textarea>
      </div>
    </div>
    <div style="display:flex;justify-content:flex-end;gap:.5rem;margin-top:.8rem">
      <button class="btn btn-danger" onclick="closeModal('modalManutTipo')">Cancelar</button>
      <button class="btn btn-primary" onclick="salvarManutTipo()">Salvar</button>
    </div>
  </div>
</div>

<!-- Modal: Contrato de Manutenção (M1) -->
<div class="modal-bg" id="modalManutContrato">
  <div class="modal" style="max-width:480px">
    <h3 id="modalManutContratoTitulo">📅 Plano de Manutenção</h3>
    <input type="hidden" id="mcId">
    <div class="form-grid" style="grid-template-columns:1fr 1fr">
      <div class="form-group" style="grid-column:1/-1">
        <label>Condomínio *</label>
        <select id="mcCondId" style="background:var(--bg3);border:1px solid var(--rim);border-radius:7px;padding:.45rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;width:100%;outline:none"></select>
      </div>
      <div class="form-group" style="grid-column:1/-1">
        <label>Tipo de Manutenção *</label>
        <select id="mcTipoId" style="background:var(--bg3);border:1px solid var(--rim);border-radius:7px;padding:.45rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;width:100%;outline:none"></select>
      </div>
      <div class="form-group">
        <label>Próxima Data</label>
        <input type="date" id="mcProxima">
      </div>
      <div class="form-group">
        <label>Custo Personalizado (R$)</label>
        <input type="number" id="mcCusto" step="0.01" min="0" placeholder="Usar padrão do tipo">
      </div>
      <div class="form-group" style="display:flex;align-items:center;gap:.8rem">
        <label style="margin:0"><input type="checkbox" id="mcAutoLancar" checked> Lançamento automático</label>
      </div>
      <div class="form-group" style="display:flex;align-items:center;gap:.8rem">
        <label style="margin:0"><input type="checkbox" id="mcAtivo" checked> Ativo</label>
      </div>
    </div>
    <div style="display:flex;justify-content:flex-end;gap:.5rem;margin-top:.8rem">
      <button class="btn btn-danger" onclick="closeModal('modalManutContrato')">Cancelar</button>
      <button class="btn btn-primary" onclick="salvarManutContrato()">Salvar</button>
    </div>
  </div>
</div>

<!-- Modal: Executar Manutenção Agendada -->
<div class="modal-bg" id="modalManutExecutar">
  <div class="modal" style="max-width:400px">
    <h3>✅ Executar Manutenção</h3>
    <input type="hidden" id="meId">
    <div id="meInfo" style="font-size:.82rem;color:var(--txt2);margin-bottom:1rem;background:var(--bg3);padding:.7rem;border-radius:7px"></div>
    <div class="form-grid" style="grid-template-columns:1fr 1fr">
      <div class="form-group">
        <label>Data de realização *</label>
        <input type="date" id="meData">
      </div>
      <div class="form-group" style="grid-column:1/-1">
        <label>Observação</label>
        <input type="text" id="meObs" placeholder="Opcional">
      </div>
    </div>
    <div style="font-size:.72rem;color:var(--txt3);margin-bottom:.8rem">Ao confirmar: cria registro no histórico, lança custo financeiro e calcula próxima data.</div>
    <div style="display:flex;justify-content:flex-end;gap:.5rem">
      <button class="btn btn-danger" onclick="closeModal('modalManutExecutar')">Cancelar</button>
      <button class="btn btn-primary" onclick="confirmarManutExecutar()">Confirmar</button>
    </div>
  </div>
</div>

<div class="modal-bg" id="modalManutNova">
  <div class="modal" style="max-width:540px">
    <h3 id="modalManutNovaTitulo">🔧 Registrar Manutenção</h3>
    <div class="form-grid">
      <div class="form-group">
        <label>Sistema *</label>
        <select id="mnSistema" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.45rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;width:100%;outline:none"></select>
      </div>
      <div class="form-group">
        <label>Tipo *</label>
        <select id="mnTipo" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.45rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;width:100%;outline:none">
          <option value="corretiva">Corretiva</option>
          <option value="preventiva">Preventiva</option>
          <option value="inspecao">Inspeção</option>
          <option value="outro">Outro</option>
        </select>
      </div>
      <div class="form-group" style="grid-column:1/-1"><label>Equipamento *</label><input id="mnEquipamento" placeholder="Ex.: Bomba 1, Sensor de nível superior..."></div>
      <div class="form-group" style="grid-column:1/-1"><label>Descrição</label><textarea id="mnDescricao" rows="2" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.45rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;width:100%;resize:vertical;outline:none"></textarea></div>
      <div class="form-group"><label>Técnico responsável</label><input id="mnTecnico" placeholder="Nome do técnico"></div>
      <div class="form-group">
        <label>Fornecedor</label>
        <select id="mnFornecedor" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.45rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;width:100%;outline:none"><option value="">— Nenhum —</option></select>
      </div>
      <div class="form-group"><label>Custo (R$)</label><input id="mnCusto" type="number" step="0.01" min="0" placeholder="0,00"></div>
      <div class="form-group"><label>Data início *</label><input id="mnDataInicio" type="date"></div>
      <div class="form-group"><label>Data fim</label><input id="mnDataFim" type="date"></div>
      <div class="form-group"><label>Próxima prevista</label><input id="mnProxima" type="date"></div>
      <div class="form-group" style="grid-column:1/-1">
        <label>Foto (JPG/PNG, máx 8 MB)</label>
        <div id="mnFotoAtual" style="display:none;margin-bottom:.4rem;font-size:.75rem;color:var(--cyan)"></div>
        <input type="file" id="mnFotoFile" accept=".jpg,.jpeg,.png,.webp"
          style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.4rem .6rem;color:var(--txt);font-size:.8rem;width:100%;cursor:pointer">
      </div>
    </div>
    <div style="display:flex;gap:.6rem;margin-top:1.2rem;justify-content:flex-end">
      <button class="btn btn-danger" onclick="closeModal('modalManutNova')">Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarManutNova" onclick="salvarManutNova()">💾 Salvar</button>
    </div>
    <input type="hidden" id="mnId">
  </div>
</div>

<!-- MODAL FORNECEDOR (A8) -->
<div class="modal-bg" id="modalFornecedor">
  <div class="modal" style="max-width:480px">
    <h3 id="modalFornecedorTitulo">🏭 Fornecedor / Técnico</h3>
    <div class="form-grid">
      <div class="form-group" style="grid-column:1/-1"><label>Nome *</label><input id="fNome" placeholder="Empresa ou nome do técnico"></div>
      <div class="form-group">
        <label>Tipo *</label>
        <select id="fTipo" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.45rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;width:100%;outline:none">
          <option value="empresa">Empresa</option>
          <option value="tecnico">Técnico (CLT)</option>
          <option value="autonomo">Autônomo</option>
        </select>
      </div>
      <div class="form-group"><label>CNPJ / CPF</label><input id="fCnpj" placeholder="Opcional"></div>
      <div class="form-group"><label>Especialidade</label><input id="fEspec" placeholder="Ex.: Hidráulica, Elétrica..."></div>
      <div class="form-group"><label>Telefone</label><input id="fTel" placeholder="(48) 99999-9999"></div>
      <div class="form-group"><label>E-mail</label><input id="fEmail" type="email" placeholder="contato@empresa.com"></div>
      <div class="form-group" style="grid-column:1/-1"><label>Observações</label><textarea id="fObs" rows="2" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.45rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;width:100%;resize:vertical;outline:none"></textarea></div>
    </div>
    <div style="display:flex;gap:.6rem;margin-top:1.2rem;justify-content:flex-end">
      <button class="btn btn-danger" onclick="closeModal('modalFornecedor')">Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarFornecedor" onclick="salvarFornecedor()">💾 Salvar</button>
    </div>
    <input type="hidden" id="fId">
  </div>
</div>

<!-- MODAL LEITURA MANUAL HIDRÔMETRO (S5) -->
<div class="modal-bg" id="modalHidroManual">
  <div class="modal" style="max-width:420px">
    <h3>💧 Leitura Manual do Hidrômetro</h3>
    <p style="color:var(--txt2);font-size:.82rem;margin-bottom:1rem">Use quando o sensor está inativo. A leitura será registrada no histórico.</p>
    <div class="form-group"><label>Leitura (m³) *</label><input id="hmLeitura" type="number" step="0.001" min="0" placeholder="Ex.: 1234.567"></div>
    <div class="form-group"><label>Data e hora *</label><input id="hmData" type="datetime-local"></div>
    <div class="form-group"><label>Observação</label><input id="hmObs" placeholder="Ex.: Sensor inativo, leitura presencial"></div>
    <div style="display:flex;gap:.6rem;margin-top:1.2rem;justify-content:flex-end">
      <button class="btn btn-danger" onclick="closeModal('modalHidroManual')">Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarHidroManual" onclick="salvarHidroManual()">💾 Salvar</button>
    </div>
  </div>
</div>

<!-- MODAL CONVERTER LEAD EM CONDOMÍNIO -->
<div class="modal-bg" id="modalOrcConverterLead">
  <div class="modal" style="max-width:440px">
    <h3>🏢 Converter Lead em Condomínio</h3>
    <p style="color:var(--txt2);font-size:.82rem;margin-bottom:1.1rem">
      Cria um novo condomínio com os dados deste orçamento e vincula automaticamente.
    </p>
    <div class="form-group">
      <label>Nome do Condomínio *</label>
      <input id="leadCondNome" placeholder="Ex.: Residencial Park Aqua" required>
    </div>
    <div class="form-group">
      <label>Tipo</label>
      <select id="leadCondTipo" style="background:var(--card);border:1px solid var(--rim);border-radius:7px;padding:.45rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;width:100%;outline:none">
        <option value="residencial">Residencial</option>
        <option value="comercial">Comercial</option>
        <option value="misto">Misto</option>
        <option value="industrial">Industrial</option>
      </select>
    </div>
    <p style="color:var(--txt3);font-size:.75rem;margin-top:.2rem">
      A mensalidade será preenchida automaticamente com o valor total do orçamento. Você pode ajustá-la depois em Contratos.
    </p>
    <div style="display:flex;gap:.6rem;margin-top:1.4rem;justify-content:flex-end">
      <button class="btn btn-danger" onclick="closeModal('modalOrcConverterLead')">Cancelar</button>
      <button class="btn btn-primary" id="btnConverterLead" onclick="confirmarConverterLead()">🏢 Criar Condomínio</button>
    </div>
    <input type="hidden" id="leadOrcId">
  </div>
</div>

<!-- MODAL RENOMEAR -->
<div class="modal-bg" id="modalRenomear">
  <div class="modal" style="max-width:420px">
    <h3 id="renomearTitulo">✏�� Renomear</h3>
    <div class="form-group" style="margin-bottom:1.2rem">
      <label id="renomearLabel">Novo nome</label>
      <input id="renomear_nome" placeholder="Digite o novo nome...">
    </div>
    <div style="display:flex;gap:.6rem;justify-content:flex-end">
      <button class="btn btn-danger" onclick="closeModal('modalRenomear')">Cancelar</button>
      <button class="btn btn-primary" id="btnRenomear" onclick="confirmarRenomear()">✅ Confirmar</button>
    </div>
    <input type="hidden" id="renomear_tipo">
    <input type="hidden" id="renomear_codigo">
  </div>
</div>

<!-- MODAL ALIAS SISTEMA -->
<div class="modal-bg" id="modalAlias">
  <div class="modal" style="max-width:420px">
    <h3>🏷️ Alias — <span id="aliasNome" style="color:var(--cyan)">...</span></h3>
    <p style="font-size:.8rem;color:var(--txt2);margin-bottom:1rem">Nome exibido no dashboard em vez do nome original. Deixe vazio para usar o nome padrão.</p>
    <div class="form-group" style="margin-bottom:1.2rem">
      <label>Alias (apelido)</label>
      <input id="aliasInput" placeholder="ex: Res. Bloco A — Torre 1" maxlength="120">
    </div>
    <div style="display:flex;gap:.6rem;justify-content:flex-end">
      <button class="btn btn-danger" onclick="closeModal('modalAlias')">Cancelar</button>
      <button class="btn btn-outline" onclick="document.getElementById('aliasInput').value='';salvarAlias()">🗑️ Limpar</button>
      <button class="btn btn-success" id="btnSalvarAlias" onclick="salvarAlias()">💾 Salvar</button>
    </div>
    <input type="hidden" id="aliasCodigo">
  </div>
</div>

<!-- MODAL NOVA MANUTENÇÃO -->
<div class="modal-bg" id="modalManut">
  <div class="modal" style="max-width:440px">
    <h3>🔧 Configurar Manutenção — <span id="manutSisNome" style="color:var(--cyan)">...</span></h3>
    <div class="form-group" style="margin-bottom:.8rem">
      <label>Tipo de Manutenção</label>
      <select id="manut_tipo" onchange="document.getElementById('manut_tipo_custom_wrap').style.display=this.value==='__custom'?'block':'none'">
        <option value="">— Selecione —</option>
      </select>
      <div id="manut_tipo_custom_wrap" style="display:none;margin-top:.5rem">
        <input id="manut_tipo_custom" type="number" min="1" placeholder="Código numérico do tipo Monitron...">
        <span style="font-size:.72rem;color:var(--txt3);display:block;margin-top:.3rem">Informe o código numérico fornecido pela Monitron.</span>
      </div>
    </div>
    <div class="form-group" style="margin-bottom:1.2rem">
      <label>Período (meses)</label>
      <input id="manut_periodo" type="number" min="1" max="120" placeholder="Ex: 6">
    </div>
    <div style="display:flex;gap:.6rem;justify-content:flex-end">
      <button class="btn btn-danger" onclick="closeModal('modalManut')">Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarManut" onclick="salvarManutencao()">💾 Configurar</button>
    </div>
    <input type="hidden" id="manut_codigo">
  </div>
</div>

<!-- MODAL CLIENTE -->
<div class="modal-bg" id="modalCliente">
  <div class="modal" style="max-width:560px">
    <h3 id="modalTitulo">Novo Cliente</h3>
    <div class="form-grid">
      <div class="form-group"><label>Nome completo *</label><input id="fc_nome" placeholder="João Silva" required></div>
      <div class="form-group"><label>Telefone *</label><input id="fc_tel" placeholder="(48) 99999-9999" required></div>
      <div class="form-group"><label>Email *</label><input id="fc_email" type="email" placeholder="joao@email.com" required></div>
      <div class="form-group">
        <label>Senha * <span id="fc_senha_hint" style="color:var(--txt3);display:none">(em branco = não alterar)</span></label>
        <input id="fc_senha" type="password" placeholder="Mín. 8 caracteres">
      </div>
    </div>

    <div class="form-section-title" style="margin-top:.9rem">📍 Endereço</div>
    <div class="form-grid">
      <div class="form-group" style="grid-column:1/-1;display:grid;grid-template-columns:140px 1fr;gap:.8rem">
        <div class="form-group" style="margin:0">
          <label>CEP *</label>
          <div style="position:relative">
            <input id="fc_cep" placeholder="00000-000" maxlength="9" required style="padding-right:2rem">
            <span id="fc_cep_spin" style="position:absolute;right:.6rem;top:50%;transform:translateY(-50%);display:none;width:12px;height:12px;border:2px solid rgba(255,255,255,.2);border-top-color:var(--cyan);border-radius:50%;animation:spin .7s linear infinite"></span>
          </div>
        </div>
        <div class="form-group" style="margin:0"><label>Logradouro *</label><input id="fc_logradouro" placeholder="Rua, Av., Travessa..." required></div>
      </div>
      <div class="form-group"><label>Número *</label><input id="fc_numero" placeholder="123" required></div>
      <div class="form-group"><label>Complemento</label><input id="fc_complemento" placeholder="Apto, Bloco..."></div>
      <div class="form-group"><label>Bairro *</label><input id="fc_bairro" placeholder="Centro" required></div>
      <div class="form-group" style="display:grid;grid-template-columns:1fr 72px;gap:.6rem">
        <div class="form-group" style="margin:0"><label>Cidade *</label><input id="fc_cidade" placeholder="Florianópolis" required></div>
        <div class="form-group" style="margin:0"><label>UF *</label><input id="fc_estado" placeholder="SC" maxlength="2" style="text-transform:uppercase" required></div>
      </div>
    </div>

    <div class="form-group" style="margin-top:.8rem;display:flex;flex-direction:column;gap:.5rem">
      <label style="display:flex;align-items:center;gap:.6rem;cursor:pointer;text-transform:none;letter-spacing:0">
        <input type="checkbox" id="fc_admin" style="width:15px;height:15px;accent-color:var(--cyan)">
        <span>Conta administrador</span>
        <span style="color:var(--txt3);font-size:.75rem">(acesso total ao painel admin)</span>
      </label>
      <label style="display:flex;align-items:center;gap:.6rem;cursor:pointer;text-transform:none;letter-spacing:0">
        <input type="checkbox" id="fc_vendedor" style="width:15px;height:15px;accent-color:var(--amber)">
        <span>Vendedor</span>
        <span style="color:var(--txt3);font-size:.75rem">(acesso ao módulo de orçamentos)</span>
      </label>
    </div>
    <div style="display:flex;gap:.6rem;margin-top:1.5rem;justify-content:flex-end">
      <button class="btn btn-danger" onclick="closeModal('modalCliente')">Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarCliente" onclick="salvarCliente()">💾 Salvar</button>
    </div>
    <input type="hidden" id="fc_id">
  </div>
</div>

<!-- MODAL PERMISSÕES -->
<!-- ── MODAL CONDOMÍNIO (criar/editar) ──────────────────────────────────── -->
<div class="modal-bg" id="modalCond">
  <div class="modal" style="max-width:540px">
    <h3 id="condModalTitulo">Novo Condomínio</h3>

    <div class="form-group">
      <label>Nome do Condomínio *</label>
      <input type="text" id="condNome" placeholder="Ex: Residencial Jardins">
    </div>
    <div class="form-group">
      <label>Endereço / Localização</label>
      <input type="text" id="condLocal" placeholder="Ex: Rua das Flores, 123 — Centro">
    </div>
    <div class="form-group">
      <label>Tipo de Contrato</label>
      <select id="condTipo" onchange="condToggleComodato()" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        <option value="comodato">Comodato</option>
        <option value="compra">Compra</option>
      </select>
    </div>

    <div id="condComodatoFields">
      <div class="form-group">
        <label>Tempo de Comodato</label>
        <select id="condTempoAnos" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          <option value="1">1 ano</option>
          <option value="2" selected>2 anos</option>
          <option value="3">3 anos</option>
          <option value="4">4 anos</option>
          <option value="5">5 anos</option>
        </select>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.8rem">
      <div class="form-group" style="margin:0">
        <label>Data de Instalação</label>
        <input type="date" id="condDataInst">
      </div>
      <div class="form-group" style="margin:0">
        <label>Mensalidade (R$)</label>
        <input type="text" id="condMensalidade" placeholder="0,00" inputmode="decimal">
      </div>
      <div class="form-group" style="margin:0">
        <label>Unidades</label>
        <input type="number" id="condNumUnidades" min="0" placeholder="0" title="Número de unidades do condomínio (usado para calcular custo por unidade)">
      </div>
    </div>

    <div class="form-group">
      <label style="display:flex;align-items:center;justify-content:space-between">
        <span>Índice de Reajuste Anual</span>
        <button type="button" onclick="buscarReajuste()" id="btnIgpm"
          style="background:rgba(0,207,255,.1);border:1px solid rgba(0,207,255,.25);border-radius:5px;padding:.2rem .6rem;color:var(--cyan);font-size:.7rem;cursor:pointer;font-family:'Inter',sans-serif;transition:background .15s"
          onmouseover="this.style.background='rgba(0,207,255,.2)'" onmouseout="this.style.background='rgba(0,207,255,.1)'">
          📊 Buscar Reajuste
        </button>
      </label>
      <select id="condReajuste" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        <option value="">— Sem reajuste —</option>
        <option value="igpm">IGP-M / FGV (conforme contrato)</option>
        <option value="ipca">IPCA / IBGE</option>
        <option value="inpc">INPC / IBGE</option>
        <option value="nenhum">Fixo / Sem reajuste</option>
      </select>
      <div id="condIgpmInfo" style="display:none;margin-top:.5rem;background:rgba(0,207,255,.05);border:1px solid rgba(0,207,255,.15);border-radius:6px;padding:.6rem .8rem;font-size:.75rem"></div>
    </div>

    <div class="form-group">
      <label>Plano de Servico</label>
      <select id="condPlanoId" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        <option value="">— Sem plano definido —</option>
      </select>
    </div>

    <div class="form-group">
      <label>Contrato (PDF ou imagem)</label>
      <div id="condContratoAtual" style="display:none;margin-bottom:.5rem;font-size:.78rem;color:var(--cyan)"></div>
      <input type="file" id="condContratoFile" accept=".pdf,.jpg,.jpeg,.png,.webp"
        style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.45rem .7rem;color:var(--txt);font-size:.82rem;cursor:pointer">
      <div style="font-size:.7rem;color:var(--txt3);margin-top:.3rem">PDF, JPG ou PNG • máx 10 MB</div>
    </div>

    <input type="hidden" id="cond_id">
    <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1.4rem">
      <button class="btn btn-danger" onclick="closeModal('modalCond')">Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarCond" onclick="salvarCond()">💾 Salvar</button>
    </div>
  </div>
</div>

<!-- ── MODAL DETALHES DO CONDOMÍNIO (Responsáveis + Bombas) ─────────────── -->
<div class="modal-bg" id="modalCondDetalhes">
  <div class="modal" style="max-width:700px;width:95vw;max-height:88vh;display:flex;flex-direction:column">
    <div class="modal-header">
      <h3>🏢 <span id="condDetNome" style="color:var(--cyan)">...</span></h3>
      <button class="modal-close" onclick="closeModal('modalCondDetalhes')">✕</button>
    </div>
    <!-- Sub-abas -->
    <div style="display:flex;gap:.3rem;border-bottom:1px solid var(--rim);margin-bottom:.8rem;flex-shrink:0">
      <button class="sub-tab active" id="detTab-resp"   onclick="switchDetTab('resp')">👥 Responsáveis</button>
      <button class="sub-tab"       id="detTab-bombas" onclick="switchDetTab('bombas')">⚙️ Bombas</button>
    </div>
    <div style="overflow-y:auto;flex:1">
      <!-- Painel Responsáveis -->
      <div id="detPane-resp">
        <div style="display:flex;justify-content:flex-end;margin-bottom:.6rem">
          <button class="btn btn-primary" style="font-size:.78rem" onclick="openModalResp(0)">+ Responsável</button>
        </div>
        <div id="detRespList"><div class="empty"><span class="spinner"></span></div></div>
      </div>
      <!-- Painel Bombas -->
      <div id="detPane-bombas" style="display:none">
        <div style="display:flex;justify-content:flex-end;margin-bottom:.6rem">
          <button class="btn btn-primary" style="font-size:.78rem" onclick="openModalBomba(0)">+ Bomba</button>
        </div>
        <div id="detBombaList"><div class="empty"><span class="spinner"></span></div></div>
      </div>
    </div>
    <input type="hidden" id="detCondId">
  </div>
</div>

<!-- ── MODAL RESPONSÁVEL ──────────────────────────────────────────────────── -->
<div class="modal-bg" id="modalResp">
  <div class="modal" style="max-width:480px">
    <div class="modal-header">
      <h3 id="respModalTitulo">Responsável</h3>
      <button class="modal-close" onclick="closeModal('modalResp')">✕</button>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.7rem">
      <div class="form-group" style="margin:0;grid-column:1/-1">
        <label>Cargo *</label>
        <select id="respCargo" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .8rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          <option value="sindico">Síndico</option>
          <option value="vice_sindico">Vice-síndico</option>
          <option value="conselheiro">Conselheiro</option>
          <option value="zelador">Zelador</option>
          <option value="administradora">Administradora</option>
          <option value="outro">Outro</option>
        </select>
      </div>
      <div class="form-group" style="margin:0;grid-column:1/-1">
        <label>Nome *</label>
        <input type="text" id="respNome" placeholder="Nome completo">
      </div>
      <div class="form-group" style="margin:0">
        <label>Telefone</label>
        <input type="text" id="respTelefone" placeholder="(48) 99999-9999">
      </div>
      <div class="form-group" style="margin:0">
        <label>CPF</label>
        <input type="text" id="respCpf" placeholder="000.000.000-00">
      </div>
      <div class="form-group" style="margin:0;grid-column:1/-1">
        <label>E-mail</label>
        <input type="email" id="respEmail" placeholder="email@exemplo.com">
      </div>
      <div class="form-group" style="margin:0">
        <label>Início do mandato</label>
        <input type="date" id="respMandatoInicio">
      </div>
      <div class="form-group" style="margin:0">
        <label>Fim do mandato</label>
        <input type="date" id="respMandatoFim">
      </div>
      <div class="form-group" style="margin:0;grid-column:1/-1">
        <label>Observações</label>
        <textarea id="respObs" rows="2" placeholder="Informações adicionais..." style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .8rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;resize:vertical;outline:none"></textarea>
      </div>
    </div>
    <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1rem">
      <button class="btn btn-danger" onclick="closeModal('modalResp')">Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarResp" onclick="salvarResp()">💾 Salvar</button>
    </div>
    <input type="hidden" id="resp_id">
  </div>
</div>

<!-- ── MODAL BOMBA ────────────────────────────────────────────────────────── -->
<div class="modal-bg" id="modalBomba">
  <div class="modal" style="max-width:560px;width:95vw">
    <div class="modal-header">
      <h3 id="bombaModalTitulo">Bomba</h3>
      <button class="modal-close" onclick="closeModal('modalBomba')">✕</button>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.7rem">
      <div class="form-group" style="margin:0">
        <label>Posição (B1, B2...)</label>
        <input type="number" id="bombaPosicao" min="1" max="8" value="1">
      </div>
      <div class="form-group" style="margin:0">
        <label>Sistema Monitron</label>
        <select id="bombaSistema" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .8rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.82rem">
          <option value="">— Nenhum —</option>
        </select>
      </div>
      <div class="form-group" style="margin:0;grid-column:1/-1">
        <label>Descrição</label>
        <input type="text" id="bombaDescricao" placeholder="Ex: Bomba de recalque principal">
      </div>
      <div class="form-group" style="margin:0">
        <label>Marca</label>
        <input type="text" id="bombaMarca" placeholder="Ex: WEG">
      </div>
      <div class="form-group" style="margin:0">
        <label>Modelo</label>
        <input type="text" id="bombaModelo" placeholder="Ex: BC-91S">
      </div>
      <div class="form-group" style="margin:0;grid-column:1/-1">
        <label>Número de Série</label>
        <input type="text" id="bombaNumSerie" placeholder="Número de série da plaqueta">
      </div>
      <div class="form-group" style="margin:0">
        <label>Potência (CV)</label>
        <input type="number" id="bombaPotencia" step="0.25" min="0" placeholder="Ex: 1.5">
      </div>
      <div class="form-group" style="margin:0">
        <label>Corrente nominal (A)</label>
        <input type="number" id="bombaCorrente" step="0.1" min="0" placeholder="Ex: 4.2">
      </div>
      <div class="form-group" style="margin:0">
        <label>Tensão (V)</label>
        <select id="bombaTensao" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .8rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.82rem">
          <option value="">—</option>
          <option value="110">110 V</option>
          <option value="220">220 V</option>
          <option value="380">380 V</option>
        </select>
      </div>
      <div class="form-group" style="margin:0">
        <label>Ano de Fabricação</label>
        <input type="number" id="bombaAnoFab" min="1990" max="2099" placeholder="Ex: 2022">
      </div>
      <div class="form-group" style="margin:0">
        <label>Data de Instalação</label>
        <input type="date" id="bombaDataInst">
      </div>
      <div class="form-group" style="margin:0;grid-column:1/-1">
        <label>Foto (JPG/PNG, máx 8 MB)</label>
        <div id="bombaFotoAtual" style="display:none;margin-bottom:.4rem"></div>
        <input type="file" id="bombaFotoFile" accept=".jpg,.jpeg,.png,.webp"
          style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.4rem .6rem;color:var(--txt);font-size:.8rem;cursor:pointer">
      </div>
      <div class="form-group" style="margin:0;grid-column:1/-1">
        <label>Observações</label>
        <textarea id="bombaObs" rows="2" placeholder="Condições, histórico, observações técnicas..." style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .8rem;color:var(--txt);font-family:'Inter',sans-serif;font-size:.82rem;resize:vertical;outline:none"></textarea>
      </div>
    </div>
    <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1rem">
      <button class="btn btn-danger" onclick="closeModal('modalBomba')">Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarBomba" onclick="salvarBomba()">💾 Salvar</button>
    </div>
    <input type="hidden" id="bomba_id">
  </div>
</div>

<!-- ── MODAL SISTEMAS DO CONDOMÍNIO ──────────────────────────────────────── -->
<div class="modal-bg" id="modalCondSistemas">
  <div class="modal" style="max-width:480px">
    <h3>🖥️ Sistemas de <span id="condSisNome" style="color:var(--cyan)">...</span></h3>
    <p style="font-size:.82rem;color:var(--txt2);margin-bottom:.8rem">Marque os equipamentos vinculados a este condomínio.</p>
    <input type="text" id="condSisBusca" placeholder="🔍 Buscar sistema..." oninput="renderCondSistemas(this.value)"
      style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;margin-bottom:.8rem;outline:none;font-size:.85rem">
    <div class="sistemas-list" id="condSisList" style="max-height:320px;overflow-y:auto"><div class="empty"><span class="spinner"></span></div></div>
    <div style="display:flex;align-items:center;justify-content:space-between;margin-top:1.2rem;flex-wrap:wrap;gap:.5rem">
      <span style="font-size:.78rem;color:var(--txt2)" id="condSisCount">0 selecionados</span>
      <div style="display:flex;gap:.6rem">
        <button class="btn btn-danger" onclick="closeModal('modalCondSistemas')">Cancelar</button>
        <button class="btn btn-success" id="btnSalvarCondSis" onclick="salvarCondSistemas()">✅ Salvar</button>
      </div>
    </div>
    <input type="hidden" id="cond_sis_id">
  </div>
</div>

<!-- ── MODAL MCX/MDR CONFIG ──────────────────────────────────────────────── -->
<div class="modal-bg" id="modalMcxConfig">
  <div class="modal" style="max-width:460px">
    <h3>⚙️ Config MCX/MDR — <span id="mcxConfigNome" style="color:var(--cyan)">...</span></h3>

    <!-- Badges informativas (readonly) -->
    <div style="display:flex;gap:.6rem;margin-bottom:1.2rem;align-items:center;flex-wrap:wrap">
      <span style="font-size:.72rem;color:var(--txt3)">Hardware:</span>
      <span id="mcxHwBadge" class="status-chip sc-admin" style="font-size:.7rem;padding:.2rem .6rem">—</span>
      <span style="font-size:.72rem;color:var(--txt3);margin-left:.6rem">Device ID (MAC):</span>
      <code id="mcxDeviceId" style="font-size:.72rem;color:var(--cyan);background:rgba(0,180,255,.08);border:1px solid rgba(0,180,255,.15);border-radius:5px;padding:.15rem .45rem">—</code>
      <span style="font-size:.72rem;color:var(--txt3);margin-left:.6rem">Valor lido atual:</span>
      <code id="mcxValorAtual" style="font-size:.72rem;color:var(--yellow);background:rgba(255,200,0,.08);border:1px solid rgba(255,200,0,.2);border-radius:5px;padding:.15rem .45rem">—</code>
      <button onclick="refreshMcxValorAtual()" title="Atualizar leitura" style="background:none;border:none;cursor:pointer;color:var(--txt3);font-size:.85rem;padding:0 .2rem;line-height:1" id="btnRefreshAi01">↺</button>
    </div>

    <!-- Reservatório -->
    <div class="form-group">
      <label>Reservatório monitorado pela entrada analógica (AI01)</label>
      <select id="mcxReservatorio" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        <option value="superior">Superior</option>
        <option value="inferior">Inferior</option>
      </select>
    </div>

    <!-- Label -->
    <div class="form-group">
      <label>Rótulo do sensor</label>
      <input type="text" id="mcxLabelAi01" placeholder="ex: Nível Reservatório Superior"
        style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
    </div>

    <!-- Forma e dimensões do reservatório -->
    <div class="form-group">
      <label>Forma do reservatório</label>
      <div style="display:flex;gap:1.2rem;margin-bottom:.7rem">
        <label style="display:flex;align-items:center;gap:.4rem;cursor:pointer;font-size:.85rem">
          <input type="radio" name="mcxForma" id="mcxFormaRetangular" value="retangular" onchange="toggleMcxForma()" checked> Retangular
        </label>
        <label style="display:flex;align-items:center;gap:.4rem;cursor:pointer;font-size:.85rem">
          <input type="radio" name="mcxForma" id="mcxFormaCilindrico" value="cilindrico" onchange="toggleMcxForma()"> Cilíndrico
        </label>
      </div>
      <div id="mcxDimsRetangular" style="display:grid;grid-template-columns:1fr 1fr;gap:.7rem">
        <div>
          <label style="font-size:.75rem;color:var(--txt3);margin-bottom:.3rem;display:block">Lado A (cm)</label>
          <input type="number" id="mcxLadoA" placeholder="ex: 100" step="0.1" min="0"
            style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        </div>
        <div>
          <label style="font-size:.75rem;color:var(--txt3);margin-bottom:.3rem;display:block">Lado B (cm)</label>
          <input type="number" id="mcxLadoB" placeholder="ex: 100" step="0.1" min="0"
            style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        </div>
      </div>
      <div id="mcxDimsCilindrico" style="display:none">
        <label style="font-size:.75rem;color:var(--txt3);margin-bottom:.3rem;display:block">Raio (cm)</label>
        <input type="number" id="mcxRaio" placeholder="ex: 50" step="0.1" min="0"
          style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
      </div>
    </div>

    <!-- Calibração dois pontos -->
    <div class="form-group">
      <label>Calibração (dois pontos)</label>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:.7rem;margin-bottom:.5rem">
        <div>
          <label style="font-size:.75rem;color:var(--txt3);margin-bottom:.3rem;display:block">Altura 1 (cm)</label>
          <input type="number" id="mcxCalAltura1" placeholder="ex: 10" step="0.1" min="0"
            style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        </div>
        <div>
          <label style="font-size:.75rem;color:var(--txt3);margin-bottom:.3rem;display:block">Valor lido 1 (raw)</label>
          <input type="number" id="mcxCalValor1" placeholder="ex: 1960" step="1"
            style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        </div>
        <div>
          <label style="font-size:.75rem;color:var(--txt3);margin-bottom:.3rem;display:block">Altura 2 (cm)</label>
          <input type="number" id="mcxCalAltura2" placeholder="ex: 100" step="0.1" min="0"
            style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        </div>
        <div>
          <label style="font-size:.75rem;color:var(--txt3);margin-bottom:.3rem;display:block">Valor lido 2 (raw)</label>
          <input type="number" id="mcxCalValor2" placeholder="ex: 2734" step="1"
            style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        </div>
      </div>
      <div>
        <label style="font-size:.75rem;color:var(--txt3);margin-bottom:.3rem;display:block">Altura total do reservatório (cm)</label>
        <input type="number" id="mcxReservatorioAltura" placeholder="ex: 100" step="0.1" min="1"
          style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
      </div>
      <p style="font-size:.72rem;color:var(--txt3);margin-top:.5rem">Meça a altura da sonda em dois pontos conhecidos e informe o valor bruto lido pelo sensor em cada ponto.</p>
    </div>

    <div style="display:flex;justify-content:flex-end;gap:.6rem;margin-top:1.2rem">
      <button class="btn btn-danger" onclick="closeModal('modalMcxConfig')">Cancelar</button>
      <button class="btn btn-success" id="btnSalvarMcx" onclick="salvarMcxConfig()">💾 Salvar</button>
    </div>
    <input type="hidden" id="mcxConfigCodigo">
  </div>
</div>

<!-- ── MODAL FICHA EQUIPAMENTO ──────────────────────────────────────────── -->
<div class="modal-bg" id="modalFicha">
  <div class="modal" style="max-width:520px">
    <h3>📋 Ficha de <span id="fichaNome" style="color:var(--cyan)">...</span></h3>

    <div class="form-group">
      <label>Tipo de Contrato</label>
      <select id="fichaTipo" onchange="fichaToggleComodato()" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        <option value="comodato">Comodato</option>
        <option value="compra">Compra</option>
      </select>
    </div>

    <div class="form-group">
      <label>Localização / Endereço</label>
      <input type="text" id="fichaLocal" placeholder="Ex: Rua das Flores, 123 — Bairro">
    </div>

    <div id="fichaComodatoFields">
      <div class="form-group">
        <label>Tempo de Comodato</label>
        <select id="fichaTempoAnos" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          <option value="1">1 ano</option>
          <option value="2" selected>2 anos</option>
          <option value="3">3 anos</option>
          <option value="4">4 anos</option>
          <option value="5">5 anos</option>
        </select>
      </div>
      <div class="form-group">
        <label>Contrato (PDF ou imagem)</label>
        <div id="fichaContratoAtual" style="display:none;margin-bottom:.5rem;font-size:.78rem;color:var(--cyan)"></div>
        <input type="file" id="fichaContratoFile" accept=".pdf,.jpg,.jpeg,.png,.webp"
          style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.45rem .7rem;color:var(--txt);font-size:.82rem;cursor:pointer">
        <div style="font-size:.7rem;color:var(--txt3);margin-top:.3rem">PDF, JPG ou PNG • máx 10 MB</div>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.8rem">
      <div class="form-group" style="margin:0">
        <label>Data de Instalação</label>
        <input type="date" id="fichaDataInst">
      </div>
      <div class="form-group" style="margin:0">
        <label>Mensalidade (R$)</label>
        <input type="text" id="fichaMensalidade" placeholder="0,00" inputmode="decimal">
      </div>
    </div>

    <input type="hidden" id="ficha_codigo">

    <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1.4rem">
      <button class="btn btn-danger" onclick="closeModal('modalFicha')">Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarFicha" onclick="salvarFicha()">💾 Salvar Ficha</button>
    </div>
  </div>
</div>

<div class="modal-bg" id="modalPerm">
  <div class="modal">
    <h3>🔑 Acesso de <span id="permNome" style="color:var(--cyan)">...</span></h3>
    <p style="font-size:.82rem;color:var(--txt2);margin-bottom:.8rem">Marque os sistemas que este cliente pode visualizar:</p>
    <input type="text" id="permBusca" placeholder="🔍 Buscar sistema..." style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;margin-bottom:.8rem;outline:none;font-size:.85rem" oninput="renderSistemas(this.value)">
    <div class="sistemas-list" id="sistemasList"><div class="empty"><span class="spinner"></span></div></div>
    <div style="display:flex;align-items:center;justify-content:space-between;margin-top:1.2rem;flex-wrap:wrap;gap:.5rem">
      <span style="font-size:.78rem;color:var(--txt2)" id="permCount">0 selecionados</span>
      <div style="display:flex;gap:.6rem">
        <button class="btn btn-danger" onclick="closeModal('modalPerm')">Cancelar</button>
        <button class="btn btn-success" id="btnSalvarPerm" onclick="salvarPermissoes()">✅ Salvar</button>
      </div>
    </div>
    <input type="hidden" id="perm_cid">
  </div>
</div>

<!-- ── MODAL CONFIGURAR SISTEMA (abas: Geral / Alertas / MCX / Ficha) ────── -->
<div class="modal-bg" id="modalSistemaConfig">
  <div class="modal" style="max-width:620px;padding:1.4rem 1.5rem 1.5rem">

    <!-- Header -->
    <div style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:1rem">
      <div>
        <div style="font-size:1rem;font-weight:700;color:var(--txt)">⚙️ <span id="scSisNome" style="color:var(--cyan)">...</span></div>
        <div id="scHwInfo" style="display:none;margin-top:.35rem;display:flex;gap:.5rem;align-items:center;flex-wrap:wrap">
          <span style="font-size:.7rem;color:var(--txt3)">HW:</span>
          <span id="scHwBadge" class="status-chip sc-admin" style="font-size:.68rem;padding:.18rem .5rem">—</span>
          <span style="font-size:.7rem;color:var(--txt3);margin-left:.3rem">MAC:</span>
          <code id="scDeviceId" style="font-size:.7rem;color:var(--cyan);background:rgba(0,180,255,.08);border:1px solid rgba(0,180,255,.15);border-radius:4px;padding:.1rem .4rem">—</code>
          <span style="font-size:.7rem;color:var(--txt3);margin-left:.3rem">Lido:</span>
          <code id="sc_mcxValorAtual" style="font-size:.7rem;color:var(--yellow);background:rgba(255,200,0,.08);border:1px solid rgba(255,200,0,.2);border-radius:4px;padding:.1rem .4rem">—</code>
          <button onclick="scRefreshMcxValor()" id="scBtnRefreshAi01" title="Atualizar leitura" style="background:none;border:none;cursor:pointer;color:var(--txt3);font-size:.9rem;padding:0 .2rem;line-height:1">↺</button>
        </div>
      </div>
      <button class="modal-close" onclick="closeModal('modalSistemaConfig')">✕</button>
    </div>

    <!-- Tab bar -->
    <div style="display:flex;border-bottom:1px solid var(--rim);margin-bottom:1.1rem">
      <button class="sc-tab active" id="scTabGeral"   onclick="scSwitchTab('geral')">Geral</button>
      <button class="sc-tab"        id="scTabAlertas" onclick="scSwitchTab('alertas')">Alertas</button>
      <button class="sc-tab"        id="scTabMcx"     onclick="scSwitchTab('mcx')" style="display:none">MCX/MDR</button>
      <button class="sc-tab"        id="scTabFicha"   onclick="scSwitchTab('ficha')">Ficha</button>
    </div>

    <!-- ── TAB GERAL ──────────────────────────────────────────────────── -->
    <div id="scPaneGeral">
      <!-- Alias -->
      <div class="form-group" style="margin-bottom:.7rem">
        <label>Alias (nome exibido no dashboard)</label>
        <input id="sc_aliasInput" placeholder="Deixe vazio para usar o nome original" maxlength="120"
          style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        <span style="font-size:.72rem;color:var(--txt3)">Define o apelido do sistema no dashboard do cliente.</span>
      </div>
      <div style="display:flex;gap:.5rem;justify-content:flex-end;margin-bottom:1rem">
        <button class="btn btn-outline" onclick="document.getElementById('sc_aliasInput').value=''">🗑 Limpar</button>
        <button class="btn btn-success" id="scBtnSalvarAlias" onclick="scSalvarAlias()">💾 Salvar Alias</button>
      </div>

      <hr style="border:none;border-top:1px solid var(--rim);margin:.8rem 0">

      <!-- Ativo -->
      <div style="display:flex;align-items:center;justify-content:space-between;padding:.5rem 0">
        <div>
          <div style="font-size:.85rem;font-weight:600">Sistema Ativo</div>
          <div style="font-size:.73rem;color:var(--txt3);margin-top:.15rem">Sistemas inativos não aparecem nos dashboards dos clientes</div>
        </div>
        <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;flex-shrink:0">
          <input type="checkbox" id="scAtivo" style="width:16px;height:16px;accent-color:var(--cyan)">
          <span style="font-size:.82rem;color:var(--txt2)">Ativo</span>
        </label>
      </div>
      <div style="display:flex;justify-content:flex-end;margin-bottom:1rem">
        <button class="btn btn-primary" id="scBtnSalvarAtivo" onclick="scSalvarAtivo()">💾 Salvar</button>
      </div>

      <hr style="border:none;border-top:1px solid var(--rim);margin:.8rem 0">

      <!-- Renomear -->
      <div class="form-group" style="margin-top:.5rem;margin-bottom:.7rem">
        <label>Renomear sistema no Monitron</label>
        <input id="scRenomearNome" placeholder="Novo nome do sistema"
          style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
      </div>
      <div style="display:flex;justify-content:flex-end">
        <button class="btn btn-outline" id="scBtnRenomear" onclick="scSalvarRenomear()">✅ Renomear</button>
      </div>
    </div>

    <!-- ── TAB ALERTAS ────────────────────────────────────────────────── -->
    <div id="scPaneAlertas" style="display:none;max-height:60vh;overflow-y:auto;padding-right:.2rem">

      <!-- Linha 1: Nível Superior + Inferior + Autonomia -->
      <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.65rem;margin-bottom:.65rem">
        <div style="background:rgba(0,180,255,.04);border:1px solid rgba(0,180,255,.14);border-radius:8px;padding:.7rem">
          <div style="font-size:.58rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--cyan);margin-bottom:.5rem">▲ RESERV. SUPERIOR</div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.4rem">
            <div><label style="font-size:.66rem;color:var(--txt3);display:block;margin-bottom:.2rem">⚠️ Atenção (%)</label>
              <input type="number" id="sc_al_sup_warn" min="1" max="99" value="25" style="width:100%;font-size:.8rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .5rem;color:var(--txt);outline:none"></div>
            <div><label style="font-size:.66rem;color:var(--txt3);display:block;margin-bottom:.2rem">🚨 Crítico (%)</label>
              <input type="number" id="sc_al_sup_crit" min="1" max="99" value="15" style="width:100%;font-size:.8rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .5rem;color:var(--txt);outline:none"></div>
          </div>
        </div>
        <div style="background:rgba(0,80,200,.05);border:1px solid rgba(0,80,200,.18);border-radius:8px;padding:.7rem">
          <div style="font-size:.58rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#5599ff;margin-bottom:.5rem">▼ RESERV. INFERIOR</div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.4rem">
            <div><label style="font-size:.66rem;color:var(--txt3);display:block;margin-bottom:.2rem">⚠️ Atenção (%)</label>
              <input type="number" id="sc_al_inf_warn" min="1" max="99" value="25" style="width:100%;font-size:.8rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .5rem;color:var(--txt);outline:none"></div>
            <div><label style="font-size:.66rem;color:var(--txt3);display:block;margin-bottom:.2rem">🚨 Crítico (%)</label>
              <input type="number" id="sc_al_inf_crit" min="1" max="99" value="15" style="width:100%;font-size:.8rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .5rem;color:var(--txt);outline:none"></div>
          </div>
        </div>
        <div style="background:rgba(0,217,126,.04);border:1px solid rgba(0,217,126,.18);border-radius:8px;padding:.7rem">
          <div style="font-size:.58rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#00d97e;margin-bottom:.5rem">💧 AUTONOMIA</div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.4rem;margin-bottom:.4rem">
            <div><label style="font-size:.63rem;color:var(--txt3);display:block;margin-bottom:.2rem">Cap. Sup (m³)</label>
              <input type="number" id="sc_al_cap_sup" step="0.1" min="0" placeholder="Ex: 50" style="width:100%;font-size:.8rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .5rem;color:var(--txt);outline:none"></div>
            <div><label style="font-size:.63rem;color:var(--txt3);display:block;margin-bottom:.2rem">Cap. Inf (m³)</label>
              <input type="number" id="sc_al_cap_inf" step="0.1" min="0" placeholder="Ex: 30" style="width:100%;font-size:.8rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .5rem;color:var(--txt);outline:none"></div>
          </div>
          <div style="margin-bottom:.4rem">
            <label style="font-size:.63rem;color:var(--txt3);display:block;margin-bottom:.2rem">Consumo diário est. (m³/dia)</label>
            <input type="number" id="sc_al_consumo_diario" step="0.1" min="0" placeholder="Ex: 2.5" style="width:100%;font-size:.8rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .5rem;color:var(--txt);outline:none">
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.4rem">
            <div><label style="font-size:.63rem;color:var(--txt3);display:block;margin-bottom:.2rem">⚠️ Aviso (h)</label>
              <input type="number" id="sc_al_aut_aviso" step="1" min="1" max="720" placeholder="12" style="width:100%;font-size:.8rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .5rem;color:var(--txt);outline:none"></div>
            <div><label style="font-size:.63rem;color:var(--txt3);display:block;margin-bottom:.2rem">🚨 Crítico (h)</label>
              <input type="number" id="sc_al_aut_critico" step="1" min="1" max="720" placeholder="6" style="width:100%;font-size:.8rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .5rem;color:var(--txt);outline:none"></div>
          </div>
        </div>
      </div>

      <!-- Linha 2: Noturno + Diário + Bomba + Dados parados -->
      <div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:.65rem;margin-bottom:.65rem">
        <div style="background:var(--card2);border:1px solid var(--rim);border-radius:8px;padding:.7rem">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.45rem">
            <span style="font-size:.7rem;font-weight:700">🌙 Noturno</span>
            <label style="display:flex;align-items:center;gap:.2rem;cursor:pointer;font-size:.7rem">
              <input type="checkbox" id="sc_al_vaz_not_ativo" style="accent-color:var(--cyan)"> Ativo</label>
          </div>
          <label style="font-size:.63rem;color:var(--txt3);display:block;margin-bottom:.2rem">Acima de (L/h)</label>
          <input type="number" id="sc_al_vaz_not_lh" min="1" max="9999" value="20" style="width:100%;font-size:.8rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .5rem;color:var(--txt);outline:none">
        </div>
        <div style="background:var(--card2);border:1px solid var(--rim);border-radius:8px;padding:.7rem">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.45rem">
            <span style="font-size:.7rem;font-weight:700">📈 Cons. Diário</span>
            <label style="display:flex;align-items:center;gap:.2rem;cursor:pointer;font-size:.7rem">
              <input type="checkbox" id="sc_al_vaz_dia_ativo" style="accent-color:var(--cyan)"> Ativo</label>
          </div>
          <label style="font-size:.63rem;color:var(--txt3);display:block;margin-bottom:.2rem">× média histórica</label>
          <input type="number" id="sc_al_vaz_dia_fator" min="1.1" max="10" step="0.1" value="2.0" style="width:100%;font-size:.8rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .5rem;color:var(--txt);outline:none">
        </div>
        <div style="background:var(--card2);border:1px solid var(--rim);border-radius:8px;padding:.7rem">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.3rem">
            <span style="font-size:.7rem;font-weight:700">⚙️ Falha Bomba</span>
            <label style="display:flex;align-items:center;gap:.2rem;cursor:pointer;font-size:.7rem">
              <input type="checkbox" id="sc_al_bomba_ativo" style="accent-color:var(--cyan)"> Ativo</label>
          </div>
          <div style="font-size:.6rem;color:var(--txt3)">Push ao detectar falha elétrica</div>
        </div>
        <div style="background:var(--card2);border:1px solid var(--rim);border-radius:8px;padding:.7rem">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.3rem">
            <span style="font-size:.7rem;font-weight:700">🔄 Dados Parados</span>
            <label style="display:flex;align-items:center;gap:.2rem;cursor:pointer;font-size:.7rem">
              <input type="checkbox" id="sc_al_dados_parados_ativo" style="accent-color:var(--cyan)"> Ativo</label>
          </div>
          <div style="font-size:.6rem;color:var(--txt3)">API sem retorno · cooldown 2h</div>
        </div>
      </div>

      <!-- Linha 3: WAN + Manutenção -->
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:.65rem;margin-bottom:.9rem">
        <div id="sc_al_wan_section" style="background:var(--card2);border:1px solid var(--rim);border-radius:8px;padding:.7rem">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.45rem">
            <span style="font-size:.7rem;font-weight:700">📡 Internet (Mikrotik)</span>
            <label style="display:flex;align-items:center;gap:.2rem;cursor:pointer;font-size:.7rem">
              <input type="checkbox" id="sc_al_wan_ativo" style="accent-color:var(--cyan)"> Ativo</label>
          </div>
          <label style="font-size:.63rem;color:var(--txt3);display:block;margin-bottom:.2rem">Alerta após (min offline)</label>
          <input type="number" id="sc_al_wan_min" min="1" max="120" value="10" style="width:100%;font-size:.8rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .5rem;color:var(--txt);outline:none">
        </div>
        <div style="background:rgba(255,170,0,.05);border:1px solid rgba(255,170,0,.2);border-radius:8px;padding:.7rem">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.45rem">
            <span style="font-size:.7rem;font-weight:700;color:#ffa500">🔧 Modo Manutenção</span>
            <label style="display:flex;align-items:center;gap:.2rem;cursor:pointer;font-size:.7rem">
              <input type="checkbox" id="sc_al_manut_ativo" style="accent-color:#ffa500;width:14px;height:14px"> Ativo</label>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.4rem">
            <div><label style="font-size:.63rem;color:var(--txt3);display:block;margin-bottom:.2rem">Início</label>
              <input type="datetime-local" id="sc_al_manut_inicio" style="width:100%;font-size:.76rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .5rem;color:var(--txt);outline:none"></div>
            <div><label style="font-size:.63rem;color:var(--txt3);display:block;margin-bottom:.2rem">Fim</label>
              <input type="datetime-local" id="sc_al_manut_fim" style="width:100%;font-size:.76rem;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:6px;padding:.3rem .5rem;color:var(--txt);outline:none"></div>
          </div>
        </div>
      </div>

      <div style="display:flex;justify-content:flex-end">
        <button class="btn btn-primary" id="scBtnSalvarAlertas" onclick="scSalvarAlertas()">🔔 Salvar Alertas</button>
      </div>
    </div>

    <!-- ── TAB MCX/MDR ────────────────────────────────────────────────── -->
    <div id="scPaneMcx" style="display:none">
      <!-- Reservatório monitorado -->
      <div class="form-group">
        <label>Reservatório monitorado (AI01)</label>
        <select id="sc_mcxReservatorio" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          <option value="superior">Superior</option>
          <option value="inferior">Inferior</option>
        </select>
      </div>
      <div class="form-group">
        <label>Rótulo do sensor</label>
        <input type="text" id="sc_mcxLabelAi01" placeholder="ex: Nível Reservatório Superior"
          style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
      </div>
      <!-- Forma do reservatório -->
      <div class="form-group">
        <label>Forma do reservatório</label>
        <div style="display:flex;gap:1.2rem;margin-bottom:.7rem">
          <label style="display:flex;align-items:center;gap:.4rem;cursor:pointer;font-size:.85rem">
            <input type="radio" name="sc_mcxForma" id="sc_mcxFormaRetangular" value="retangular" onchange="scToggleMcxForma()" checked> Retangular
          </label>
          <label style="display:flex;align-items:center;gap:.4rem;cursor:pointer;font-size:.85rem">
            <input type="radio" name="sc_mcxForma" id="sc_mcxFormaCilindrico" value="cilindrico" onchange="scToggleMcxForma()"> Cilíndrico
          </label>
        </div>
        <div id="sc_mcxDimsRetangular" style="display:grid;grid-template-columns:1fr 1fr;gap:.7rem">
          <div>
            <label style="font-size:.75rem;color:var(--txt3);margin-bottom:.3rem;display:block">Lado A (cm)</label>
            <input type="number" id="sc_mcxLadoA" placeholder="ex: 100" step="0.1" min="0" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          </div>
          <div>
            <label style="font-size:.75rem;color:var(--txt3);margin-bottom:.3rem;display:block">Lado B (cm)</label>
            <input type="number" id="sc_mcxLadoB" placeholder="ex: 100" step="0.1" min="0" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          </div>
        </div>
        <div id="sc_mcxDimsCilindrico" style="display:none">
          <label style="font-size:.75rem;color:var(--txt3);margin-bottom:.3rem;display:block">Raio (cm)</label>
          <input type="number" id="sc_mcxRaio" placeholder="ex: 50" step="0.1" min="0" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        </div>
      </div>
      <!-- Calibração -->
      <div class="form-group">
        <label>Calibração (dois pontos)</label>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.7rem;margin-bottom:.5rem">
          <div>
            <label style="font-size:.75rem;color:var(--txt3);margin-bottom:.3rem;display:block">Altura 1 (cm)</label>
            <input type="number" id="sc_mcxCalAltura1" placeholder="ex: 10" step="0.1" min="0" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          </div>
          <div>
            <label style="font-size:.75rem;color:var(--txt3);margin-bottom:.3rem;display:block">Valor lido 1 (raw)</label>
            <input type="number" id="sc_mcxCalValor1" placeholder="ex: 1960" step="1" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          </div>
          <div>
            <label style="font-size:.75rem;color:var(--txt3);margin-bottom:.3rem;display:block">Altura 2 (cm)</label>
            <input type="number" id="sc_mcxCalAltura2" placeholder="ex: 100" step="0.1" min="0" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          </div>
          <div>
            <label style="font-size:.75rem;color:var(--txt3);margin-bottom:.3rem;display:block">Valor lido 2 (raw)</label>
            <input type="number" id="sc_mcxCalValor2" placeholder="ex: 2734" step="1" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          </div>
        </div>
        <div>
          <label style="font-size:.75rem;color:var(--txt3);margin-bottom:.3rem;display:block">Altura total do reservatório (cm)</label>
          <input type="number" id="sc_mcxReservatorioAltura" placeholder="ex: 100" step="0.1" min="1" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        </div>
        <p style="font-size:.7rem;color:var(--txt3);margin-top:.45rem">Meça em dois pontos conhecidos e informe o valor bruto lido pelo sensor em cada um.</p>
      </div>
      <div style="display:flex;justify-content:flex-end;gap:.6rem;margin-top:1rem">
        <button class="btn btn-success" id="scBtnSalvarMcx" onclick="scSalvarMcxConfig()">💾 Salvar MCX</button>
      </div>
    </div>

    <!-- ── TAB FICHA ──────────────────────────────────────────────────── -->
    <div id="scPaneFicha" style="display:none">
      <div class="form-group">
        <label>Tipo de Contrato</label>
        <select id="sc_fichaTipo" onchange="scFichaToggleComodato()" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
          <option value="comodato">Comodato</option>
          <option value="compra">Compra</option>
        </select>
      </div>
      <div class="form-group">
        <label>Localização / Endereço</label>
        <input type="text" id="sc_fichaLocal" placeholder="Ex: Rua das Flores, 123 — Bairro"
          style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
      </div>
      <div id="sc_fichaComodatoFields">
        <div class="form-group">
          <label>Tempo de Comodato</label>
          <select id="sc_fichaTempoAnos" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
            <option value="1">1 ano</option>
            <option value="2" selected>2 anos</option>
            <option value="3">3 anos</option>
            <option value="4">4 anos</option>
            <option value="5">5 anos</option>
          </select>
        </div>
        <div class="form-group">
          <label>Contrato (PDF ou imagem)</label>
          <div id="sc_fichaContratoAtual" style="display:none;margin-bottom:.5rem;font-size:.78rem;color:var(--cyan)"></div>
          <input type="file" id="sc_fichaContratoFile" accept=".pdf,.jpg,.jpeg,.png,.webp"
            style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.45rem .7rem;color:var(--txt);font-size:.82rem;cursor:pointer">
          <div style="font-size:.7rem;color:var(--txt3);margin-top:.3rem">PDF, JPG ou PNG · máx 10 MB</div>
        </div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:.8rem">
        <div class="form-group" style="margin:0">
          <label>Data de Instalação</label>
          <input type="date" id="sc_fichaDataInst"
            style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        </div>
        <div class="form-group" style="margin:0">
          <label>Mensalidade (R$)</label>
          <input type="text" id="sc_fichaMensalidade" placeholder="0,00" inputmode="decimal"
            style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:7px;padding:.55rem .85rem;color:var(--txt);font-family:'Inter',sans-serif;outline:none;font-size:.85rem">
        </div>
      </div>
      <div style="display:flex;gap:.6rem;justify-content:flex-end;margin-top:1.2rem">
        <button class="btn btn-primary" id="scBtnSalvarFicha" onclick="scSalvarFicha()">💾 Salvar Ficha</button>
      </div>
    </div>

    <input type="hidden" id="sc_codigo">
  </div>
</div>

<script>
let clientes = [], sistemasMonitron = [], permAtual = [], perfisDisponiveis = [];
let clienteFilter = 'todos';
let clienteSearch  = '';
let statusMap = {}, updatesMap = {};
let ioConfig = null;

const TAB_LABELS = {visaogeral:'Visão Geral',clientes:'Clientes',admins:'Administradores',contratos:'Contratos',financeiro:'Financeiro',orcamento:'Orçamento',sistemas:'Sistemas Monitron',config:'Configuração',manutencao:'Manutenção',historico:'Histórico de Nível',seguranca:'Segurança',auditoria:'Auditoria',rede:'Monitoramento de Rede'};

// ── Sidebar collapse ────────────────────────────────────────────────────────
function sbToggleCollapse() {
  const sb = document.querySelector('.sidebar');
  const collapsed = sb.classList.toggle('collapsed');
  localStorage.setItem('adminSbCollapsed', collapsed ? '1' : '0');
}
(function() {
  if (localStorage.getItem('adminSbCollapsed') === '1')
    document.querySelector('.sidebar').classList.add('collapsed');
})();

function switchTab(n) {
  document.querySelectorAll('.sb-item[data-tab]').forEach(t => t.classList.toggle('active', t.dataset.tab === n));
  document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
  document.getElementById('tab-'+n).classList.add('active');
  document.getElementById('tbCurrent').textContent = TAB_LABELS[n] || n;
}

// Init
(async () => {
  const me = await api('me');
  if (!me.logged || !me.admin) { location.href = 'login.php'; return; }
  if (me.csrf) _csrfToken = me.csrf;
  document.getElementById('sbNome').textContent = me.nome;
  document.getElementById('sbAvatar').textContent = me.nome.charAt(0).toUpperCase();
  Promise.all([loadClientes(), loadSistemas(), checkMonitronStatus(), loadBloqueios(), loadIoConfig(), loadContratosVG(), loadPerfisDisponiveis(), loadCondOv()]);
  _startCondOvAutoRefresh();

  // Busca global na topbar
  let _searchTimer;
  document.getElementById('tbSearch').addEventListener('input', function() {
    clearTimeout(_searchTimer);
    const q = this.value.trim();
    _searchTimer = setTimeout(() => {
      const activeTab = document.querySelector('.tab-content.active')?.id?.replace('tab-','') || '';
      if (activeTab === 'clientes' || activeTab === 'visaogeral') {
        clienteSearch = q; renderClientes();
      } else if (activeTab === 'sistemas') {
        renderSistemas(q);
      } else if (q) {
        // Se digitou em outra aba, redireciona para clientes com filtro
        clienteSearch = q; switchTab('clientes'); renderClientes();
      }
    }, 250);
  });

  // Polling de chamados abertos a cada 60s
  async function _pollChamados() {
    const stats = await api('chamado_stats').catch(() => null);
    if (!stats) return;
    const total = parseInt(stats.aberto||0) + parseInt(stats.em_andamento||0) + parseInt(stats.aguardando||0);
    const btn  = document.getElementById('tbAlertChamados');
    const sbbg = document.getElementById('sbBadgeChamados');
    if (btn)  { btn.style.display  = total > 0 ? '' : 'none'; btn.title = total + ' chamado' + (total!==1?'s':'')+' aberto'+(total!==1?'s':''); }
    if (sbbg) { sbbg.style.display = total > 0 ? '' : 'none'; sbbg.textContent = total; }
  }
  _pollChamados();
  setInterval(_pollChamados, 60000);

  // CEP: formatar ao digitar e buscar ao completar 8 dígitos
  document.getElementById('fc_cep').addEventListener('input', function() {
    this.value = formatCep(this.value);
    if (this.value.replace(/\D/g,'').length === 8) buscarCep(this.value);
  });
})();

let _csrfToken = '';
async function api(action, opts = {}) {
  const headers = { ...(opts.headers || {}) };
  if ((opts.method || 'GET').toUpperCase() === 'POST' && _csrfToken) {
    headers['X-CSRF-Token'] = _csrfToken;
  }
  const r = await fetch('api/?action=' + action, { credentials: 'include', cache: 'no-store', ...opts, headers });
  if (!r.ok) {
    let errMsg = r.statusText;
    try { const j = await r.json(); if (j && j.error) errMsg = j.error; } catch(e) {}
    console.error('API error', action, r.status, errMsg);
    return { error: errMsg };
  }
  return r.json().catch(e => { console.error('API JSON parse error', action, e); return {}; });
}
async function post(action, body) {
  return api(action, { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify(body) });
}

async function checkMonitronStatus() {
  const d = await api('monitron_status');
  if (d.warning === 'TOKEN_EXPIRING') {
    const banner = document.getElementById('bannerTokenActive');
    document.getElementById('bannerTokenMsg').textContent = d.message || '';
    document.getElementById('bannerTokenTime').textContent = d.detected ? 'Expira em: ' + d.detected : '';
    banner.style.display = 'flex';
  }
}

async function loadClientes() {
  const d = await api('admin_clientes');
  clientes = d.clientes || [];
  const total   = clientes.filter(c=>!c.admin).length;
  const ativos  = clientes.filter(c=>!c.admin && c.ativo).length;
  const admins  = clientes.filter(c=> c.admin).length;
  document.getElementById('statClientes').textContent = total;
  document.getElementById('statAtivos').textContent   = ativos;
  document.getElementById('statAdmins').textContent   = admins;
  document.getElementById('statAtivosPercent').textContent = total ? Math.round(ativos/total*100)+'% de ativação' : '—';
  document.getElementById('sbBadgeClientes').textContent = total;
  renderClientes();
  renderAdmins();
}

function setClienteFilter(f) {
  clienteFilter = f;
  document.querySelectorAll('.cli-filter-tab, .vg-filter-tab').forEach(t => t.classList.toggle('active', t.dataset.filter === f));
  renderClientes();
}

function initials(nome) {
  return (nome||'').split(' ').filter(Boolean).slice(0,2).map(w=>w[0].toUpperCase()).join('');
}
const AV_COLORS = ['','g','p','a'];

function renderAdmins() {
  const el = document.getElementById('tabelaAdmins');
  const rows = clientes.filter(c => c.admin);
  document.getElementById('badgeAdmins').textContent = rows.length + ' registros';
  if (!rows.length) {
    el.innerHTML = '<div class="empty-state"><div class="empty-icon">🔐</div><div class="empty-text">Nenhum administrador adicional</div><div class="empty-sub">Crie uma conta com acesso total ao painel admin</div></div>';
    return;
  }
  el.innerHTML = `<table><thead><tr><th>Administrador</th><th>Telefone</th><th>Status</th><th>Último acesso</th><th>Ações</th></tr></thead><tbody>`
    + rows.map((c,i) => `<tr>
      <td><div class="user-cell"><div class="user-av ${AV_COLORS[i%4]}">${initials(c.nome)}</div><div><div class="user-name">${esc(c.nome)} <span class="status-chip sc-admin" style="font-size:.58rem;padding:.1rem .42rem;vertical-align:middle;margin-left:.3rem">ADMIN</span></div><div class="user-email">${esc(c.email)}</div></div></div></td>
      <td style="color:var(--txt2);font-family:'JetBrains Mono',monospace;font-size:.7rem">${esc(c.telefone||'—')}</td>
      <td><span class="status-chip ${c.ativo?'sc-active':'sc-inactive'}"><span class="dot"></span>${c.ativo?'Ativo':'Inativo'}</span></td>
      <td style="color:var(--txt2);font-size:.7rem;font-family:'JetBrains Mono',monospace">${c.ultimo_login?(c.ultimo_login+'').substring(0,16).replace('T',' '):'Nunca'}</td>
      <td>
        <button class="action-btn" title="Editar" onclick="openEditar(${c.id})"><svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M11 2l3 3-9 9H2v-3L11 2z"/></svg></button>
        <button class="action-btn ${c.ativo?'danger':''}" title="${c.ativo?'Desativar':'Ativar'}" onclick="toggleAtivo(${c.id},${c.ativo})"><svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8">${c.ativo?'<circle cx="8" cy="8" r="6"/><path d="M5 8h6"/>':'<circle cx="8" cy="8" r="6"/><path d="M6 6l4 4M10 6l-4 4"/>'}</svg></button>
      </td>
    </tr>`).join('') + '</tbody></table>';
}

function renderClientes() {
  const el = document.getElementById('tabelaClientes');
  let rows = clientes.filter(c => !c.admin);
  if (clienteFilter === 'ativos')   rows = rows.filter(c => c.ativo);
  if (clienteFilter === 'inativos') rows = rows.filter(c => !c.ativo);
  if (clienteSearch) {
    const q = clienteSearch.toLowerCase();
    rows = rows.filter(c => (c.nome||'').toLowerCase().includes(q) || (c.email||'').toLowerCase().includes(q) || (c.telefone||'').toLowerCase().includes(q));
  }
  document.getElementById('badgeClientes').textContent = rows.length + ' registros';
  if (!rows.length) {
    el.innerHTML = '<div class="empty-state"><div class="empty-icon">👥</div><div class="empty-text">Nenhum cliente encontrado</div><div class="empty-sub">Crie um novo cliente com o botão acima</div></div>';
    return;
  }
  const tableHTML = `<table><thead><tr><th>Cliente</th><th>Telefone</th><th>Status</th><th>Último acesso</th><th>Ações</th></tr></thead><tbody>`
    + rows.map((c,i) => `<tr>
      <td><div class="user-cell"><div class="user-av ${AV_COLORS[i%4]}">${initials(c.nome)}</div><div><div class="user-name">${esc(c.nome)}</div><div class="user-email">${esc(c.email)}</div></div></div></td>
      <td style="color:var(--txt2);font-family:'JetBrains Mono',monospace;font-size:.7rem">${esc(c.telefone||'—')}</td>
      <td><span class="status-chip ${c.ativo?'sc-active':'sc-inactive'}"><span class="dot"></span>${c.ativo?'Ativo':'Inativo'}</span></td>
      <td style="color:var(--txt2);font-size:.7rem;font-family:'JetBrains Mono',monospace">${c.ultimo_login?(c.ultimo_login+'').substring(0,16).replace('T',' '):'Nunca'}</td>
      <td>
        <button class="action-btn" title="Sistemas" onclick="openPerm(${c.id},'${esc(c.nome)}')"><svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="7" width="8" height="7" rx="1.5"/><path d="M6 7V5a2 2 0 014 0v2"/></svg></button>
        <button class="action-btn" title="Editar" onclick="openEditar(${c.id})"><svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M11 2l3 3-9 9H2v-3L11 2z"/></svg></button>
        <button class="action-btn ${c.ativo?'danger':''}" title="${c.ativo?'Desativar':'Ativar'}" onclick="toggleAtivo(${c.id},${c.ativo})"><svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8">${c.ativo?'<circle cx="8" cy="8" r="6"/><path d="M5 8h6"/>':'<circle cx="8" cy="8" r="6"/><path d="M6 6l4 4M10 6l-4 4"/>'}</svg></button>
      </td>
    </tr>`).join('') + '</tbody></table>';
  el.innerHTML = tableHTML;
  // Replica na Visão Geral
  const vgEl = document.getElementById('tabelaClientesVG');
  if (vgEl) { vgEl.innerHTML = tableHTML; }
  const vgBadge = document.getElementById('badgeClientesVG');
  if (vgBadge) vgBadge.textContent = rows.length + ' registros';
  // Atualiza painel de atividade após ter os dados
  renderAtividadeVG();
}

async function loadSistemas() {
  const d = await api('admin_sistemas_monitron');
  sistemasMonitron = d.sistemas || [];
  window.sistemasMonitron = sistemasMonitron; // expõe para outros blocos <script>
  document.getElementById('statSistemas').textContent = sistemasMonitron.length;
  document.getElementById('sbBadgeSistemas').textContent = sistemasMonitron.length;
  document.getElementById('badgeSistemas').textContent = sistemasMonitron.length + ' sistemas';

  const sistemasAtivos = sistemasMonitron.filter(s => s.ativo !== false);
  ['configSysSelect','manutSysSelect'].forEach(id => {
    const sel = document.getElementById(id);
    sel.innerHTML = '<option value="">— Selecione um sistema —</option>'
      + sistemasAtivos.map(s => `<option value="${s.codigo}" data-local="${s.fk_local||''}" data-nome="${esc(s.idtexto)}" data-local-nome="${esc(s.local_nome||'')}">${esc(s.idtexto)}${s.local_nome?' — '+esc(s.local_nome):''}</option>`).join('');
  });

  renderSistemasVG();
  loadStatusAll();
  const el = document.getElementById('tabelaSistemas');
  if (!sistemasMonitron.length) { el.innerHTML = '<div class="empty">Nenhum sistema na API Monitron.</div>'; return; }

  // Agrupar por local
  const grupos = {};
  sistemasMonitron.forEach(s => {
    const key = s.fk_local || '__sem_local';
    if (!grupos[key]) grupos[key] = { nome: s.local_nome || 'Sem local', cod: s.fk_local, sistemas: [] };
    grupos[key].sistemas.push(s);
  });

  const sisIcon = `<svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="2" y="3" width="12" height="9" rx="1.5"/><path d="M5 14h6M8 12v2"/></svg>`;
  const locIcon = `<svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M8 1C5.8 1 4 2.8 4 5c0 3.5 4 9 4 9s4-5.5 4-9c0-2.2-1.8-4-4-4z"/><circle cx="8" cy="5" r="1.5"/></svg>`;
  const chevronSvg = `<svg class="loc-chevron" width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" style="transition:transform .2s;flex-shrink:0;display:block"><path d="M4 6l4 4 4-4"/></svg>`;

  // Estado de collapse salvo no localStorage
  let collapsed = {};
  try { collapsed = JSON.parse(localStorage.getItem('aq_loc_collapsed') || '{}'); } catch(e){}

  const gruposList = Object.values(grupos);
  const rows = gruposList.map(g => {
    const gid = 'loc_' + (g.cod || 'sem');
    const isCollapsed = collapsed[gid] === true;
    const renameBtn = g.cod
      ? `<button class="action-btn" style="margin-right:.3rem" title="Renomear Local" onclick="event.stopPropagation();openRenomearLocal(${g.cod},'${esc(g.nome)}')"><svg width="10" height="10" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M11 2l3 3-9 9H2v-3L11 2z"/></svg></button>`
      : '';
    const groupRow = `<tr class="loc-group-header" data-gid="${gid}" onclick="toggleLocalGrupo(this)" style="cursor:pointer;user-select:none">
      <td colspan="6" style="padding:.45rem .9rem;background:rgba(0,180,255,.04);border-top:1px solid rgba(0,180,255,.1);border-bottom:${isCollapsed?'1px solid rgba(0,180,255,.08)':'none'}">
        <div style="display:flex;align-items:center;gap:.5rem">
          <span style="color:var(--cyan);opacity:.7;display:flex">${locIcon}</span>
          <span style="font-size:.72rem;font-weight:700;letter-spacing:.07em;text-transform:uppercase;color:var(--txt2)">${esc(g.nome)}</span>
          <span style="font-size:.68rem;color:var(--txt3);margin-left:.2rem">${g.sistemas.length} sistema${g.sistemas.length !== 1 ? 's' : ''}</span>
          <span style="margin-left:auto;display:flex;align-items:center">${renameBtn}<span style="color:var(--txt3);display:flex;transform:${isCollapsed?'rotate(-90deg)':'rotate(0)'};transition:transform .2s">${chevronSvg}</span></span>
        </div>
      </td>
    </tr>`;
    const dataRows = g.sistemas.map(s => `<tr class="loc-row-${gid}" style="display:${isCollapsed?'none':'table-row'}">
      <td style="padding:.6rem .9rem;vertical-align:middle;width:72px">
        <span style="font-family:'JetBrains Mono',monospace;color:var(--cyan);font-size:.75rem;font-weight:600;background:rgba(0,180,255,.08);border:1px solid rgba(0,180,255,.15);border-radius:5px;padding:.18rem .45rem">#${s.codigo}</span>
      </td>
      <td style="padding:.6rem .9rem;vertical-align:middle">
        <div style="display:flex;align-items:center;gap:.6rem">
          <div style="width:28px;height:28px;border-radius:6px;background:linear-gradient(135deg,#0d2844,#1a5cad);display:flex;align-items:center;justify-content:center;flex-shrink:0;border:1px solid rgba(0,180,255,.2)">${sisIcon}</div>
          <div>
            <div style="font-size:.8rem;font-weight:600;color:var(--txt);line-height:1.2">
              ${s.alias ? `<span style="color:var(--cyan)">${esc(s.alias)}</span> <span style="font-size:.65rem;color:var(--txt3);font-weight:400">(${esc(s.idtexto)})</span>` : esc(s.idtexto)}
            </div>
            <div style="font-size:.68rem;color:var(--txt3);font-family:'JetBrains Mono',monospace;margin-top:.1rem">${esc(s.imei||'—')}</div>
          </div>
        </div>
      </td>
      <td style="padding:.6rem .9rem;vertical-align:middle;width:140px">
        <span class="status-chip sc-admin" style="font-size:.68rem;padding:.22rem .6rem">${esc(s.tiposistemaNome||'—')}</span>
      </td>
      <td style="padding:.6rem .9rem;vertical-align:middle;width:110px;color:var(--txt3);font-size:.75rem;font-family:'JetBrains Mono',monospace">${(s.data_cadastro||'').substring(0,10)}</td>
      <td style="padding:.6rem .9rem;vertical-align:middle;width:68px;text-align:center" id="scoreCell_${s.codigo}">
        <span style="font-size:.65rem;color:var(--txt3)">—</span>
      </td>
      <td style="padding:.6rem .9rem;vertical-align:middle;width:80px">
        <div style="display:flex;align-items:center;gap:.3rem">
          <a class="action-btn" href="${[11,62].includes(s.tiposistemaCodigo)?'dashboard_nivel':'dashboard'}.php?sistema=${s.codigo}" target="_blank" title="Ver dashboard"><svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 2H2v12h12v-4M10 2h4v4M8 8l6-6"/></svg></a>
          <button class="action-btn" title="Configurar sistema" onclick="openSistemaConfig(${s.codigo})" style="${s.ativo===false?'color:var(--txt3)':''}"><svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="8" cy="8" r="2.5"/><path d="M8 1v2M8 13v2M1 8h2M13 8h2M3.05 3.05l1.41 1.41M11.54 11.54l1.41 1.41M3.05 12.95l1.41-1.41M11.54 4.46l1.41-1.41"/></svg></button>
          ${s.ativo===false ? `<span style="font-size:.58rem;padding:.1rem .35rem;background:rgba(240,68,90,.12);color:var(--red);border:1px solid rgba(240,68,90,.25);border-radius:4px">off</span>` : ''}
        </div>
      </td>
    </tr>`).join('');
    return groupRow + dataRows;
  }).join('');

  el.innerHTML = `<table style="table-layout:fixed;width:100%">
    <thead><tr>
      <th style="width:90px;padding:.55rem .9rem">Cód.</th>
      <th style="padding:.55rem .9rem">Nome / IMEI</th>
      <th style="width:140px;padding:.55rem .9rem">Tipo</th>
      <th style="width:110px;padding:.55rem .9rem">Cadastro</th>
      <th style="width:68px;padding:.55rem .9rem;text-align:center" title="Score de Saúde do Sistema (0–100)">Saúde</th>
      <th style="width:120px;padding:.55rem .9rem">Ações</th>
    </tr></thead>
    <tbody>${rows}</tbody>
  </table>`;

  // Carrega scores em background
  _loadScoresSistemas();
}

// ── SCORE DE SAÚDE (R5) ──────────────────────────────────────────────────────
async function _loadScoresSistemas() {
  const codigos = sistemasMonitron.map(s => s.codigo).join(',');
  if (!codigos) return;
  const d = await api(`admin_scores_get&codigos=${codigos}`).catch(() => null);
  if (!d?.scores) return;
  Object.entries(d.scores).forEach(([cod, sc]) => {
    const cell = document.getElementById(`scoreCell_${cod}`);
    if (!cell) return;
    const s = sc.score;
    const cor  = s >= 80 ? '#00d97e' : s >= 60 ? '#f5a623' : '#f0445a';
    const lbl  = s >= 80 ? 'Ótimo' : s >= 60 ? 'Regular' : 'Crítico';
    const tips = [
      `Disponibilidade: ${sc.disponibilidade}/25`,
      `Nível médio: ${sc.nivel_medio}/25${sc.nivel_med_val !== null ? ' ('+sc.nivel_med_val+'%)' : ''}`,
      `Bombas: ${sc.bombas}/25`,
      `Manutenção: ${sc.manutencao}/25${sc.dias_manut !== null ? ' ('+sc.dias_manut+'d atrás)' : ''}`,
    ].join('\n');
    cell.innerHTML = `<div title="${tips}" style="cursor:help;display:inline-flex;flex-direction:column;align-items:center;gap:1px">
      <span style="font-size:.8rem;font-weight:800;font-family:'JetBrains Mono',monospace;color:${cor};line-height:1">${s}</span>
      <span style="font-size:.57rem;color:${cor};opacity:.75;font-weight:600">${lbl}</span>
    </div>`;
  });
}

function toggleLocalGrupo(headerRow) {
  const gid = headerRow.dataset.gid;
  const chevronEl = headerRow.querySelector('.loc-chevron');
  let collapsed = {};
  try { collapsed = JSON.parse(localStorage.getItem('aq_loc_collapsed') || '{}'); } catch(e){}

  const dataRows = headerRow.closest('table').querySelectorAll('.' + CSS.escape('loc-row-' + gid));
  const firstRow = dataRows[0];
  const isNowCollapsed = firstRow && firstRow.style.display !== 'none';

  dataRows.forEach(r => r.style.display = isNowCollapsed ? 'none' : 'table-row');
  const td = headerRow.querySelector('td');
  if (td) td.style.borderBottom = isNowCollapsed ? '1px solid rgba(0,180,255,.08)' : 'none';
  if (chevronEl) chevronEl.style.transform = isNowCollapsed ? 'rotate(-90deg)' : 'rotate(0)';

  collapsed[gid] = isNowCollapsed;
  localStorage.setItem('aq_loc_collapsed', JSON.stringify(collapsed));
}

// ── VISÃO GERAL: painéis laterais ───────────────────────────────────��─────────
function renderSistemasVG() {
  const el = document.getElementById('sistemasVGContent');
  if (!el) return;
  const lista = sistemasMonitron.filter(s => s.ativo !== false);
  document.getElementById('badgeSistemasVG').textContent = lista.length + ' sistemas';
  if (!lista.length) { el.innerHTML = '<div class="empty" style="padding:1.5rem 0">Nenhum sistema</div>'; return; }
  const sisIcon = `<svg width="13" height="13" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.4"><rect x="2" y="3" width="12" height="9" rx="1.5"/><path d="M5 14h6M8 12v2"/></svg>`;
  el.innerHTML = `<div class="sys-list" style="max-height:340px;overflow-y:auto">` +
    lista.map(s => {
      const hasStatus = s.codigo in statusMap;
      const online = statusMap[s.codigo];
      const dot = hasStatus
        ? `<span style="display:inline-block;width:7px;height:7px;border-radius:50%;background:${online?'var(--green)':'var(--red)'};flex-shrink:0;margin-left:auto" title="${online?'Online':'Offline'}"></span>`
        : `<span style="display:inline-block;width:7px;height:7px;border-radius:50%;background:var(--txt3);flex-shrink:0;margin-left:auto" title="Verificando..."></span>`;
      return `<div class="sys-item" onclick="location.href='dashboard.php?sistema=${s.codigo}'">
        <div class="sys-icon">${sisIcon}</div>
        <div class="sys-info">
          <div class="sys-name">${esc(s.idtexto)}</div>
          <div class="sys-loc">${esc(s.local_nome||'Sem local')}</div>
        </div>
        ${dot}
      </div>`;
    }).join('') +
    `</div>`;
}

async function loadStatusAll() {
  try {
    const d = await api('admin_status_all');
    if (d.status) {
      statusMap  = d.status;
      updatesMap = d.updates || {};
      nivelSupMap = d.nivelSup || {};
      nivelInfMap = d.nivelInf || {};
      renderSistemasVG();
      renderAtividadeVG();
      renderCondOv();
    }
  } catch (e) { /* silencioso */ }
}

// ── MULTI-CONDOMÍNIO OVERVIEW (A1) ────────────────────────────────────────────
let condOvData       = [];
let nivelSupMap      = {};
let nivelInfMap      = {};
let _condOvInterval  = null;

async function loadCondOv(force) {
  try {
    const d = await api('admin_condominios_overview');
    if (d.ok) {
      condOvData = d.condominios || [];
      renderCondOv();
      const now = new Date().toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
      document.getElementById('condOvRefreshInfo').textContent = 'Atualizado ' + now;
    }
  } catch (e) { /* silencioso */ }
}

function renderCondOv() {
  const el = document.getElementById('condOvGrid');
  if (!el || !condOvData.length) {
    if (el) el.innerHTML = '<div class="empty" style="padding:1.5rem;grid-column:1/-1">Nenhum condomínio cadastrado</div>';
    return;
  }

  let online = 0, alertaTotal = 0;
  const cards = condOvData.map(c => {
    // Calcular status geral e niveis
    let totalSis = c.sistemas.length;
    let onlineSis = 0;
    let nivelSupVals = [], nivelInfVals = [];

    c.sistemas.forEach(s => {
      const cod = s.codigo;
      if (statusMap[cod] === true) { onlineSis++; online++; }
      if (nivelSupMap[cod] !== null && nivelSupMap[cod] !== undefined) nivelSupVals.push(nivelSupMap[cod]);
      if (nivelInfMap[cod] !== null && nivelInfMap[cod] !== undefined) nivelInfVals.push(nivelInfMap[cod]);
    });
    alertaTotal += c.alertas;

    const nivelSup = nivelSupVals.length ? Math.round(nivelSupVals.reduce((a,b)=>a+b,0) / nivelSupVals.length) : null;
    const nivelInf = nivelInfVals.length ? Math.round(nivelInfVals.reduce((a,b)=>a+b,0) / nivelInfVals.length) : null;

    // Cor de status
    const allOffline = totalSis > 0 && onlineSis === 0;
    const someOffline = onlineSis > 0 && onlineSis < totalSis;
    const statusColor = allOffline ? '#ff4d4d' : (someOffline ? '#f59e0b' : '#00d97e');
    const statusLabel = allOffline ? 'Offline' : (someOffline ? 'Parcial' : 'Online');

    // Cor de nível
    const lvlColor = (v) => v === null ? 'var(--txt3)' : (v < 20 ? '#ff4d4d' : (v < 40 ? '#f59e0b' : '#00d97e'));

    const alertBadge = c.alertas > 0
      ? `<span style="background:rgba(255,77,77,.15);color:#ff4d4d;border:1px solid rgba(255,77,77,.3);border-radius:5px;padding:.12rem .45rem;font-size:.68rem;font-weight:700">${c.alertas} alerta${c.alertas>1?'s':''}</span>`
      : `<span style="background:rgba(0,217,126,.08);color:#00d97e;border:1px solid rgba(0,217,126,.2);border-radius:5px;padding:.12rem .45rem;font-size:.68rem">OK</span>`;

    const nomeAbrev = c.nome.replace(/^Condomin[oi]o\s*[-–]\s*/i,'').replace(/^Residencial\s+/i,'');

    return `<div style="background:var(--card);border:1px solid var(--rim);border-radius:12px;padding:.85rem 1rem;display:flex;flex-direction:column;gap:.55rem;cursor:pointer;transition:border-color .15s"
        onmouseover="this.style.borderColor='rgba(0,180,255,.3)'" onmouseout="this.style.borderColor='var(--rim)'"
        onclick="switchTab('contratos')">
      <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:.5rem">
        <div style="font-size:.82rem;font-weight:700;color:var(--txt);line-height:1.3;flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="${esc(c.nome)}">${esc(nomeAbrev)}</div>
        ${alertBadge}
      </div>
      <div style="display:flex;align-items:center;gap:.5rem">
        <span style="width:7px;height:7px;border-radius:50%;background:${statusColor};flex-shrink:0;box-shadow:0 0 5px ${statusColor}55"></span>
        <span style="font-size:.72rem;color:${statusColor};font-weight:600">${statusLabel}</span>
        <span style="font-size:.7rem;color:var(--txt3);margin-left:.3rem">${onlineSis}/${totalSis} sistema${totalSis!==1?'s':''}</span>
      </div>
      <div style="display:flex;gap:.8rem">
        ${nivelSup !== null ? `<div style="flex:1">
          <div style="font-size:.65rem;color:var(--txt3);margin-bottom:.2rem">Sup</div>
          <div style="height:5px;background:rgba(255,255,255,.08);border-radius:3px;overflow:hidden">
            <div style="height:100%;width:${nivelSup}%;background:${lvlColor(nivelSup)};border-radius:3px;transition:width .4s"></div>
          </div>
          <div style="font-size:.7rem;color:${lvlColor(nivelSup)};font-weight:600;margin-top:.15rem">${nivelSup}%</div>
        </div>` : ''}
        ${nivelInf !== null ? `<div style="flex:1">
          <div style="font-size:.65rem;color:var(--txt3);margin-bottom:.2rem">Inf</div>
          <div style="height:5px;background:rgba(255,255,255,.08);border-radius:3px;overflow:hidden">
            <div style="height:100%;width:${nivelInf}%;background:${lvlColor(nivelInf)};border-radius:3px;transition:width .4s"></div>
          </div>
          <div style="font-size:.7rem;color:${lvlColor(nivelInf)};font-weight:600;margin-top:.15rem">${nivelInf}%</div>
        </div>` : ''}
        ${nivelSup === null && nivelInf === null ? `<div style="font-size:.7rem;color:var(--txt3)">Nível não disponível</div>` : ''}
      </div>
    </div>`;
  });

  el.innerHTML = cards.join('');
  document.getElementById('condOvBadge').textContent = condOvData.length + ' condomínio' + (condOvData.length!==1?'s':'');
}

function _startCondOvAutoRefresh() {
  if (_condOvInterval) clearInterval(_condOvInterval);
  // Cada 60s: busca dados do DB (alertas etc) + status ao vivo já vem do loadStatusAll que roda em paralelo
  _condOvInterval = setInterval(async () => {
    await Promise.all([loadCondOv(), loadStatusAll()]);
  }, 60000);
}

function renderAtividadeVG() {
  const el = document.getElementById('atividadeVGContent');
  if (!el) return;
  const lista = sistemasMonitron
    .filter(s => s.ativo !== false)
    .map(s => ({ ...s, upd: updatesMap[s.codigo] || null }))
    .sort((a,b) => {
      if (!a.upd && !b.upd) return 0;
      if (!a.upd) return 1;
      if (!b.upd) return -1;
      return new Date(b.upd) - new Date(a.upd);
    });
  if (!lista.length) { el.innerHTML = '<div class="empty" style="padding:1.5rem 0">Nenhuma atividade registrada.</div>'; return; }
  el.innerHTML = `<div style="max-height:300px;overflow-y:auto">` +
    lista.map(s => {
      const online = statusMap[s.codigo];
      const dotColor = (s.codigo in statusMap) ? (online ? 'green' : 'red') : 'blue';
      const upd = s.upd ? (s.upd+'').substring(0,16).replace('T',' ') : '—';
      return `<div class="activity-item">
        <div class="act-dot ${dotColor}"></div>
        <div>
          <div class="act-text"><strong>${esc(s.idtexto)}</strong> — ${esc(s.local_nome||'Sem local')}</div>
          <div class="act-time">��ltima atualização: ${upd}</div>
        </div>
      </div>`;
    }).join('') +
    `</div>`;
}

// ── MODAL CLIENTE ──────────────────────────────────────────────────────────────
const FC_ADDR = ['fc_cep','fc_logradouro','fc_numero','fc_complemento','fc_bairro','fc_cidade','fc_estado'];

function openNovoCliente() {
  ['fc_id','fc_nome','fc_email','fc_tel','fc_senha',...FC_ADDR].forEach(id => { const el=document.getElementById(id); if(el) el.value=''; });
  document.getElementById('fc_admin').checked    = false;
  document.getElementById('fc_vendedor').checked = false;
  document.getElementById('fc_email').disabled = false;
  document.getElementById('fc_senha_hint').style.display = 'none';
  document.getElementById('modalTitulo').textContent = 'Novo Cliente';
  openModal('modalCliente');
}
function openEditar(id) {
  const c = clientes.find(x=>x.id===id); if (!c) return;
  document.getElementById('fc_id').value         = c.id;
  document.getElementById('fc_nome').value        = c.nome||'';
  document.getElementById('fc_email').value       = c.email||'';
  document.getElementById('fc_tel').value         = c.telefone||'';
  document.getElementById('fc_senha').value       = '';
  document.getElementById('fc_cep').value         = c.cep ? formatCep(c.cep) : '';
  document.getElementById('fc_logradouro').value  = c.logradouro||'';
  document.getElementById('fc_numero').value      = c.numero||'';
  document.getElementById('fc_complemento').value = c.complemento||'';
  document.getElementById('fc_bairro').value      = c.bairro||'';
  document.getElementById('fc_cidade').value      = c.cidade||'';
  document.getElementById('fc_estado').value      = c.estado||'';
  document.getElementById('fc_email').disabled   = true;
  document.getElementById('fc_senha_hint').style.display = '';
  document.getElementById('fc_admin').checked    = !!parseInt(c.admin);
  document.getElementById('fc_vendedor').checked = !!parseInt(c.vendedor);
  document.getElementById('modalTitulo').textContent = 'Editar Cliente';
  openModal('modalCliente');
}
async function salvarCliente() {
  const id  = document.getElementById('fc_id').value;
  const get = i => document.getElementById(i)?.value.trim() || '';
  const nome=get('fc_nome'), email=get('fc_email'), senha=get('fc_senha'),
        telefone=get('fc_tel'), cep=get('fc_cep').replace(/\D/g,''),
        logradouro=get('fc_logradouro'), numero=get('fc_numero'),
        bairro=get('fc_bairro'), cidade=get('fc_cidade'), estado=get('fc_estado');

  if (!nome||!telefone||!cep||!logradouro||!numero||!bairro||!cidade||!estado)
    return toast('Preencha todos os campos obrigatórios (*)','err');
  if (!id && !email) return toast('Email é obrigatório','err');
  if (!id && !senha) return toast('Senha é obrigatória para novo cliente','err');

  const body = { nome, email, senha, telefone, cep, logradouro, numero,
    complemento: get('fc_complemento'), bairro, cidade, estado,
    admin:    document.getElementById('fc_admin').checked,
    vendedor: document.getElementById('fc_vendedor').checked };
  if (id) body.id = parseInt(id);

  const btn = document.getElementById('btnSalvarCliente');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post(id ? 'admin_editar_cliente' : 'admin_criar_cliente', body);
  btn.disabled = false; btn.textContent = '💾 Salvar';
  if (r.ok) { toast(id?'Cliente atualizado!':'Cliente criado!','ok'); closeModal('modalCliente'); loadClientes(); }
  else toast(r.error||'Erro ao salvar','err');
}

function formatCep(v) {
  v = v.replace(/\D/g,'').substring(0,8);
  return v.length > 5 ? v.replace(/^(\d{5})(\d)/,'$1-$2') : v;
}

async function buscarCep(cep) {
  cep = cep.replace(/\D/g,'');
  if (cep.length !== 8) return;
  const spin = document.getElementById('fc_cep_spin');
  spin.style.display = 'inline-block';
  try {
    const d = await api(`buscar_cep&cep=${cep}`);
    if (d.error) { toast(d.error, 'err'); return; }
    document.getElementById('fc_logradouro').value = d.logradouro||'';
    document.getElementById('fc_bairro').value     = d.bairro||'';
    document.getElementById('fc_cidade').value     = d.localidade||'';
    document.getElementById('fc_estado').value     = d.uf||'';
    document.getElementById('fc_numero').focus();
  } catch(e) {
    toast('Erro ao consultar CEP','err');
  } finally {
    spin.style.display = 'none';
  }
}
async function toggleAtivo(id, atual) {
  const r = await post('admin_editar_cliente', {id, ativo: !atual});
  if (r.ok) { toast(atual?'Desativado':'Ativado','ok'); loadClientes(); }
  else toast(r.error||'Erro','err');
}

// ── MODAL PERMISSÕES ──────────────────────────────────────────────────────────
// permAtual = [{codigo, perfil_id}]

async function loadPerfisDisponiveis() {
  if (perfisDisponiveis.length) return; // já carregado
  const d = await api('admin_perfis_listar');
  perfisDisponiveis = d.perfis || [];
  if (!_catalogoData.length) _catalogoData = d.catalogo || [];
}

function getPerfilId(c) {
  const item = permAtual.find(x => x.codigo === c);
  if (item) return item.perfil_id;
  return perfisDisponiveis.length ? perfisDisponiveis[0].id : 0;
}

async function openPerm(cid, nome) {
  document.getElementById('perm_cid').value = cid;
  document.getElementById('permNome').textContent = nome;
  document.getElementById('permBusca').value = '';
  document.getElementById('sistemasList').innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  openModal('modalPerm');
  if (!perfisDisponiveis.length) await loadPerfisDisponiveis();
  const d = await api('admin_permissoes&cliente_id='+cid);
  permAtual = (d.permissoes||[]).map(p => ({
    codigo: p.sistema_codigo,
    perfil_id: p.perfil_id || (perfisDisponiveis[0]?.id ?? 0),
  }));
  renderSistemas('');
}

function renderSistemas(f) {
  f = f.toLowerCase();
  const lista = sistemasMonitron.filter(s => !f || s.idtexto.toLowerCase().includes(f) || (s.local_nome||'').toLowerCase().includes(f));
  const el = document.getElementById('sistemasList');
  if (!lista.length) { el.innerHTML = '<div class="empty">Nenhum sistema encontrado.</div>'; return; }
  el.innerHTML = lista.map(s => {
    const chk = permAtual.some(x => x.codigo === s.codigo);
    const pid = getPerfilId(s.codigo);
    const opts = perfisDisponiveis.map(p =>
      `<option value="${p.id}"${p.id === pid ? ' selected' : ''}}>${esc(p.nome)}${!p.editavel ? ' ★' : ''}</option>`
    ).join('');
    return `<label class="sistema-item ${chk?'checked':''}" id="si_${s.codigo}" style="align-items:center">
      <input type="checkbox" ${chk?'checked':''} onchange="toggleSis(${s.codigo},this.checked)">
      <div class="sis-info"><div class="sis-nome">${esc(s.idtexto)}</div><div class="sis-local">📍 ${esc(s.local_nome||'Sem local')}</div></div>
      <select id="perfil_${s.codigo}" onchange="setPerfilSis(${s.codigo},+this.value)" ${chk?'':' disabled'} style="background:rgba(255,255,255,.07);border:1px solid var(--rim);border-radius:6px;color:var(--txt);padding:.3rem .5rem;font-size:.78rem;cursor:pointer">${opts}</select>
    </label>`;
  }).join('');
  updCount();
}
function toggleSis(c, chk) {
  const defPerfil = perfisDisponiveis.length ? perfisDisponiveis[0].id : 0;
  if (chk && !permAtual.some(x => x.codigo === c)) permAtual.push({codigo:c, perfil_id: defPerfil});
  if (!chk) permAtual = permAtual.filter(x => x.codigo !== c);
  const el = document.getElementById('si_'+c); if (el) el.classList.toggle('checked', chk);
  const sel = document.getElementById('perfil_'+c); if (sel) sel.disabled = !chk;
  updCount();
}
function setPerfilSis(c, perfil_id) {
  const item = permAtual.find(x => x.codigo === c);
  if (item) item.perfil_id = perfil_id;
}
function updCount() { document.getElementById('permCount').textContent = permAtual.length+' sistema(s) selecionado(s)'; }
async function salvarPermissoes() {
  const cid = parseInt(document.getElementById('perm_cid').value);
  const sistemas = permAtual.map(({codigo:c, perfil_id}) => {
    const s = sistemasMonitron.find(x => x.codigo === c) || {};
    return {codigo:c, nome:s.idtexto||'', perfil_id, local_cod:s.fk_local, local_nome:s.local_nome||''};
  });
  const btn = document.getElementById('btnSalvarPerm');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post('admin_salvar_permissoes', {cliente_id:cid, sistemas});
  btn.disabled = false; btn.textContent = '✅ Salvar';
  if (r.ok) { toast(r.vinculados+' sistema(s) vinculado(s)!','ok'); closeModal('modalPerm'); }
  else toast(r.error||'Erro','err');
}


// ── PERFIS DE ACESSO ─────────────────────────────────────────────────────────
let _perfisData    = [];   // [{id, nome, slug, editavel, acoes:[], descricao}]
let _catalogoData  = [];   // [{acao, label, categoria}]

async function loadPerfis() {
  const grid = document.getElementById('perfisGrid');
  grid.innerHTML = '<div class="empty" style="grid-column:1/-1;padding:2rem 0"><span class="spinner"></span></div>';
  const d = await api('admin_perfis_listar');
  if (d.error) { grid.innerHTML = `<div class="empty" style="grid-column:1/-1">❌ ${esc(d.error)}</div>`; return; }
  _perfisData   = d.perfis   || [];
  _catalogoData = d.catalogo || [];
  renderPerfisGrid();
  renderCatalogo();
}

const CATEGORIA_CORES = {
  'Monitoramento':        {bg:'rgba(0,180,255,.10)', color:'#00b4ff'},
  'Configurações':        {bg:'rgba(245,166,35,.10)', color:'#f5a623'},
  'Financeiro':           {bg:'rgba(0,217,126,.10)', color:'#00d97e'},
  'Inteligência Artificial': {bg:'rgba(139,92,246,.10)', color:'#8b5cf6'},
};

function renderPerfisGrid() {
  const grid = document.getElementById('perfisGrid');
  if (!_perfisData.length) {
    grid.innerHTML = '<div class="empty" style="grid-column:1/-1;padding:2rem 0">Nenhum perfil encontrado.</div>';
    return;
  }
  const byCategoria = {};
  _catalogoData.forEach(c => { byCategoria[c.acao] = c; });

  grid.innerHTML = _perfisData.map(p => {
    const acoesCats = {};
    (p.acoes || []).forEach(a => {
      const cat = byCategoria[a]?.categoria || 'Outros';
      acoesCats[cat] = (acoesCats[cat] || 0) + 1;
    });
    const catTags = Object.entries(acoesCats).map(([cat, n]) => {
      const c = CATEGORIA_CORES[cat] || {bg:'rgba(255,255,255,.07)', color:'var(--txt2)'};
      return `<span style="font-size:.65rem;font-weight:600;padding:.18rem .5rem;border-radius:4px;background:${c.bg};color:${c.color}">${cat} (${n})</span>`;
    }).join('');
    const sistemaBadge = !p.editavel
      ? `<span style="font-size:.6rem;font-weight:700;padding:.15rem .45rem;border-radius:4px;background:rgba(0,180,255,.12);color:var(--cyan);margin-left:.4rem">SISTEMA</span>`
      : '';
    const podeExcluir = p.editavel;
    return `<div class="panel" style="padding:1.1rem 1.2rem;display:flex;flex-direction:column;gap:.75rem">
      <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:.5rem">
        <div>
          <div style="font-size:.9rem;font-weight:700;color:var(--txt)">${esc(p.nome)}${sistemaBadge}</div>
          ${p.descricao ? `<div style="font-size:.75rem;color:var(--txt2);margin-top:.15rem">${esc(p.descricao)}</div>` : ''}
        </div>
        <div style="display:flex;gap:.4rem;flex-shrink:0">
          <button class="btn btn-secondary" style="padding:.28rem .7rem;font-size:.72rem" onclick="openPerfil(${p.id})">✏️ Editar</button>
          ${podeExcluir ? `<button class="btn btn-danger" style="padding:.28rem .7rem;font-size:.72rem" onclick="excluirPerfil(${p.id},'${esc(p.nome).replace(/'/g,"\\'")}')">🗑</button>` : ''}
        </div>
      </div>
      <div style="display:flex;flex-wrap:wrap;gap:.35rem">${catTags || '<span style="font-size:.72rem;color:var(--txt3)">Sem funcionalidades</span>'}</div>
      <div style="font-size:.72rem;color:var(--txt3)">${p.acoes.length} funcionalidade(s) habilitada(s)</div>
    </div>`;
  }).join('');
}

function renderCatalogo() {
  const el = document.getElementById('catalogoFuncs');
  if (!el) return;
  el.innerHTML = _catalogoData.map(c => {
    const cor = CATEGORIA_CORES[c.categoria] || {bg:'rgba(255,255,255,.07)', color:'var(--txt2)'};
    return `<span title="${esc(c.categoria)}" style="font-size:.68rem;padding:.2rem .55rem;border-radius:5px;background:${cor.bg};color:${cor.color}">${esc(c.label)}</span>`;
  }).join('');
}

function openPerfil(id) {
  const p = _perfisData.find(x => x.id === id) || {id:0, nome:'', descricao:'', editavel:1, acoes:[]};
  document.getElementById('perfilId').value   = p.id || 0;
  document.getElementById('perfilNome').value = p.nome || '';
  document.getElementById('perfilDesc').value = p.descricao || '';
  document.getElementById('perfilModalTitulo').textContent = p.id ? 'Editar Perfil' : 'Novo Perfil';
  // Nome só editável em perfis personalizados
  document.getElementById('perfilNome').disabled = !p.editavel && !!p.id;

  // Renderiza checkboxes por categoria
  const byCategoria = {};
  _catalogoData.forEach(c => {
    if (!byCategoria[c.categoria]) byCategoria[c.categoria] = [];
    byCategoria[c.categoria].push(c);
  });
  const acoesAtivas = new Set(p.acoes || []);
  let html = '';
  Object.entries(byCategoria).forEach(([cat, itens]) => {
    const cor = CATEGORIA_CORES[cat] || {bg:'rgba(255,255,255,.07)', color:'var(--txt2)'};
    html += `<div style="background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.06);border-radius:8px;padding:.65rem .9rem">
      <div style="font-size:.68rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:${cor.color};margin-bottom:.5rem;display:flex;align-items:center;gap:.4rem">
        <span style="display:inline-block;width:8px;height:8px;border-radius:2px;background:${cor.color}"></span>${cat}
      </div>
      <div style="display:flex;flex-wrap:wrap;gap:.3rem">`;
    itens.forEach(c => {
      const chk = acoesAtivas.has(c.acao) ? 'checked' : '';
      html += `<label style="display:flex;align-items:center;gap:.35rem;font-size:.78rem;color:var(--txt);cursor:pointer;padding:.2rem .5rem;border-radius:5px;border:1px solid rgba(255,255,255,.06);background:rgba(255,255,255,.04);min-width:fit-content">
        <input type="checkbox" value="${c.acao}" ${chk} style="accent-color:var(--cyan)">${esc(c.label)}
      </label>`;
    });
    html += `</div></div>`;
  });
  document.getElementById('perfilAcoesGrid').innerHTML = html;
  openModal('modalPerfil');
}

async function salvarPerfil() {
  const id   = parseInt(document.getElementById('perfilId').value) || 0;
  const nome = document.getElementById('perfilNome').value.trim();
  const desc = document.getElementById('perfilDesc').value.trim();
  if (!nome) { toast('Nome obrigatório','err'); return; }
  const acoes = [...document.querySelectorAll('#perfilAcoesGrid input[type=checkbox]:checked')].map(i=>i.value);
  const btn = document.getElementById('btnSalvarPerfil');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post('admin_perfil_salvar', {id, nome, descricao:desc, acoes});
  btn.disabled = false; btn.textContent = '✅ Salvar';
  if (r.ok) {
    toast('Perfil salvo!', 'ok');
    closeModal('modalPerfil');
    loadPerfis();
  } else toast(r.error || 'Erro', 'err');
}

async function excluirPerfil(id, nome) {
  if (!confirm(`Excluir perfil "${nome}"?\n\nEsta ação não pode ser desfeita.`)) return;
  const r = await post('admin_perfil_excluir', {id});
  if (r.ok) { toast('Perfil excluído', 'ok'); loadPerfis(); }
  else toast(r.error || 'Erro', 'err');
}

// ── PLANOS ───────────────────────────────────────────────────────────────────
let planosData = [];      // cache dos planos carregados
let planosCatalogo = [];  // cache do catalogo de features

async function loadPlanos() {
  const d = await api('admin_planos_listar');
  planosData = d.planos || [];
  planosCatalogo = d.catalogo || [];
  renderPlanosGrid(planosData);
  renderPlanosCatalogo(planosCatalogo);
}

function renderPlanosGrid(planos) {
  const el = document.getElementById('planosGrid');
  if (!planos.length) {
    el.innerHTML = '<div class="empty-state" style="grid-column:1/-1"><div class="empty-text">Nenhum plano cadastrado</div></div>';
    return;
  }
  el.innerHTML = planos.map(p => {
    const cor = p.cor || '#00b4ff';
    const features = (p.features || []);
    return `<div style="background:var(--card);border:1px solid ${cor}33;border-radius:10px;padding:1.2rem;display:flex;flex-direction:column;gap:.75rem">
      <div style="display:flex;align-items:center;justify-content:space-between;gap:.5rem">
        <div style="display:flex;align-items:center;gap:.55rem">
          <span style="width:10px;height:10px;border-radius:50%;background:${cor};display:inline-block;flex-shrink:0"></span>
          <span style="font-size:.88rem;font-weight:700;color:var(--txt)">${esc(p.nome)}</span>
          ${p.editavel ? '' : '<span style="font-size:.6rem;padding:.1rem .4rem;background:rgba(0,180,255,.1);color:var(--cyan);border-radius:5px;border:1px solid rgba(0,180,255,.2)">sistema</span>'}
        </div>
        <div style="display:flex;gap:.35rem">
          <button class="action-btn" title="Editar" onclick="openPlano(${p.id})"><svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M11 2l3 3-9 9H2v-3L11 2z"/></svg></button>
          ${p.editavel && !p.em_uso ? `<button class="action-btn danger" title="Excluir" onclick="excluirPlano(${p.id},'${esc(p.nome)}')"><svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 4h10M5 4V2h6v2M6 7v5M10 7v5"/><rect x="4" y="4" width="8" height="10" rx="1"/></svg></button>` : ''}
        </div>
      </div>
      ${p.descricao ? `<div style="font-size:.75rem;color:var(--txt2)">${esc(p.descricao)}</div>` : ''}
      <div style="display:flex;flex-wrap:wrap;gap:.3rem">
        ${features.map(f => {
          const cat = planosCatalogo.find(c => c.slug === f);
          return `<span style="font-size:.62rem;padding:.15rem .4rem;border-radius:5px;background:${cor}18;color:${cor};border:1px solid ${cor}33">${esc(cat?.label || f)}</span>`;
        }).join('')}
      </div>
      ${p.em_uso ? `<div style="font-size:.68rem;color:var(--txt3)">Em uso por ${p.em_uso} condomínio(s)</div>` : ''}
    </div>`;
  }).join('');
}

function renderPlanosCatalogo(catalogo) {
  const el = document.getElementById('planosCatalogo');
  if (!el) return;
  const categorias = [...new Set(catalogo.map(c => c.categoria))];
  el.innerHTML = categorias.map(cat => {
    const items = catalogo.filter(c => c.categoria === cat);
    return `<div style="display:flex;flex-wrap:wrap;gap:.3rem;align-items:center;margin-right:.8rem">
      <span style="font-size:.62rem;font-weight:700;color:var(--txt3);text-transform:uppercase;letter-spacing:.06em;margin-right:.2rem">${esc(cat)}:</span>
      ${items.map(c => `<span style="font-size:.65rem;padding:.15rem .42rem;border-radius:5px;background:rgba(0,180,255,.07);color:var(--txt2);border:1px solid rgba(0,180,255,.12)">${esc(c.label)}</span>`).join('')}
    </div>`;
  }).join('');
}

async function preencherPlanosSelect(selectId) {
  if (!planosData.length) {
    const d = await api('admin_planos_listar');
    planosData = d.planos || [];
    planosCatalogo = d.catalogo || [];
  }
  const sel = document.getElementById(selectId);
  const valAtual = sel.value;
  sel.innerHTML = '<option value="">— Sem plano definido —</option>' +
    planosData.map(p => `<option value="${p.id}" ${valAtual == p.id ? 'selected' : ''}>${esc(p.nome)}</option>`).join('');
  if (valAtual) sel.value = valAtual;
}

function openPlano(id) {
  document.getElementById('planoId').value = id;
  document.getElementById('planoModalTitulo').textContent = id ? 'Editar Plano' : 'Novo Plano';
  document.getElementById('planoNome').value = '';
  document.getElementById('planoCor').value = '#00b4ff';
  document.getElementById('planoDesc').value = '';
  document.getElementById('planoOrdem').value = 99;

  const plano = planosData.find(p => p.id === id) || null;
  const isSystem = plano && !plano.editavel;

  document.getElementById('planoNome').disabled = isSystem;
  document.getElementById('planoOrdem').disabled = isSystem;

  if (plano) {
    document.getElementById('planoNome').value  = plano.nome;
    document.getElementById('planoCor').value   = plano.cor || '#00b4ff';
    document.getElementById('planoDesc').value  = plano.descricao || '';
    document.getElementById('planoOrdem').value = plano.ordem;
  }

  // Renderiza checkboxes de features agrupadas por categoria
  const grid = document.getElementById('planoFeaturesGrid');
  const categorias = [...new Set(planosCatalogo.map(c => c.categoria))];
  grid.innerHTML = categorias.map(cat => {
    const items = planosCatalogo.filter(c => c.categoria === cat);
    return `<div style="background:rgba(0,180,255,.03);border:1px solid rgba(0,180,255,.08);border-radius:7px;padding:.65rem .85rem">
      <div style="font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--cyan);opacity:.8;margin-bottom:.5rem">${esc(cat)}</div>
      <div style="display:flex;flex-wrap:wrap;gap:.35rem .9rem">
        ${items.map(c => `<label style="display:flex;align-items:center;gap:.35rem;cursor:pointer;font-size:.78rem;color:var(--txt2)">
          <input type="checkbox" value="${c.slug}" ${plano?.features?.includes(c.slug) ? 'checked' : ''} style="accent-color:var(--cyan)">
          ${esc(c.label)}
        </label>`).join('')}
      </div>
    </div>`;
  }).join('');

  openModal('modalPlano');
}

async function salvarPlano() {
  const id       = parseInt(document.getElementById('planoId').value) || 0;
  const nome     = document.getElementById('planoNome').value.trim();
  const cor      = document.getElementById('planoCor').value;
  const desc     = document.getElementById('planoDesc').value.trim();
  const ordem    = parseInt(document.getElementById('planoOrdem').value) || 99;
  const features = [...document.querySelectorAll('#planoFeaturesGrid input[type=checkbox]:checked')].map(c => c.value);

  if (!nome) return toast('Informe o nome do plano', 'err');

  const r = await post('admin_plano_salvar', {id, nome, cor, descricao: desc, ordem, features});
  if (r.ok) {
    toast(id ? 'Plano atualizado!' : 'Plano criado!', 'ok');
    closeModal('modalPlano');
    planosData = [];
    loadPlanos();
  } else {
    toast(r.error || 'Erro ao salvar', 'err');
  }
}

async function excluirPlano(id, nome) {
  if (!confirm(`Excluir plano "${nome}"?

Esta ação não pode ser desfeita.`)) return;
  const r = await post('admin_plano_excluir', {id});
  if (r.ok) { toast('Plano excluído', 'ok'); planosData = []; loadPlanos(); }
  else toast(r.error || 'Erro', 'err');
}

// ── CONFIGURAÇÃO ──────────────────────────────────────────────────────────────
let configAtual    = null;
let calibracaoAtual = null;
let manutAtual  = [];

async function loadConfig(codigo) {
  if (!codigo) return;
  const el = document.getElementById('configContent');
  el.innerHTML = '<div class="empty"><span class="spinner"></span> Carregando...</div>';
  const d = await api('admin_config_get&codigo=' + codigo);
  if (d.error) { el.innerHTML = `<div class="empty">❌ ${esc(d.error)}</div>`; return; }
  // Suporta dois formatos de resposta do Monitron:
  // Formato A (aninhado): config_sistema.configuracao + config_sistema.calibracao
  // Formato B (plano):    campos diretamente em config_sistema (sem chave "configuracao")
  const cs = d.config_sistema ?? null;
  if (!cs) { el.innerHTML = '<div class="empty">Configuração não disponível.</div>'; return; }
  configAtual     = cs.configuracao ?? (cs.habilitaBomba1 !== undefined || cs.manutencao !== undefined ? cs : null);
  calibracaoAtual = cs.calibracao ?? null;
  if (!configAtual) { el.innerHTML = '<div class="empty">Configuração não disponível.</div>'; return; }
  renderConfig(codigo, configAtual, calibracaoAtual);
}
function renderConfig(codigo, cfg, calib) {
  const sup = cfg.reservatorioSuperior ?? {};
  const inf = cfg.reservatorioInferior ?? {};
  const sel = document.getElementById('configSysSelect');
  const opt = sel.options[sel.selectedIndex];
  const sisNome   = opt ? opt.dataset.nome : '';
  const localNome = opt ? opt.dataset.localNome : '';
  const localCod  = opt ? opt.dataset.local : '';
  const tipoLabel = t => t == '1' ? 'Cilíndrico' : 'Caixa';
  const bombaLabel = v => v === 'S'
    ? `<span class="status-chip sc-active"><span class="dot"></span>Habilitada</span>`
    : `<span class="status-chip sc-inactive"><span class="dot"></span>Desabilitada</span>`;
  document.getElementById('configContent').innerHTML = `
    <div class="config-grid">
      <div class="config-card"><h3>🏗️ Reservatório Superior</h3>
        <div class="config-row"><span class="lbl">Nível Máximo</span><span class="val">${sup.nivelMaximo??'—'}%</span></div>
        <div class="config-row"><span class="lbl">Nível Mínimo</span><span class="val">${sup.nivelMinimo??'—'}%</span></div>
        <div class="config-row"><span class="lbl">Alarme</span><span class="val">${sup.nivelAlarme??'—'}%</span></div>
        <div class="config-row"><span class="lbl">Tipo</span><span class="val">${tipoLabel(sup.tipo)}</span></div>
        <div class="config-row"><span class="lbl">Raio / Lado A</span><span class="val">${sup.raio??sup.medidaLadoA??'—'} cm</span></div>
        <div class="config-row"><span class="lbl">Lado B</span><span class="val">${sup.medidaLadoB??'—'} cm</span></div>
        <div class="config-row"><span class="lbl">Profundidade</span><span class="val">${sup.profundidade??'—'} cm</span></div>
        <div class="config-row"><span class="lbl">Calibração</span><span class="val">${sup.calibracao!=null&&sup.calibracao!==''?sup.calibracao+' cm':'—'}</span></div>
      </div>
      <div class="config-card"><h3>🏗️ Reservatório Inferior</h3>
        <div class="config-row"><span class="lbl">Nível Máximo</span><span class="val">${inf.nivelMaximo??'—'}%</span></div>
        <div class="config-row"><span class="lbl">Nível Mínimo</span><span class="val">${inf.nivelMinimo??'—'}%</span></div>
        <div class="config-row"><span class="lbl">Alarme</span><span class="val">${inf.nivelAlarme??'—'}%</span></div>
        <div class="config-row"><span class="lbl">Tipo</span><span class="val">${tipoLabel(inf.tipo)}</span></div>
        <div class="config-row"><span class="lbl">Raio / Lado A</span><span class="val">${inf.raio??inf.medidaLadoA??'—'} cm</span></div>
        <div class="config-row"><span class="lbl">Lado B</span><span class="val">${inf.medidaLadoB??'—'} cm</span></div>
        <div class="config-row"><span class="lbl">Profundidade</span><span class="val">${inf.profundidade??'—'} cm</span></div>
        <div class="config-row"><span class="lbl">Calibração</span><span class="val">${inf.calibracao!=null&&inf.calibracao!==''?inf.calibracao+' cm':'—'}</span></div>
      </div>
      <div class="config-card"><h3>⚙️ Bombas & Sistema</h3>
        <div class="config-row"><span class="lbl">Bomba 1</span><span class="val">${bombaLabel(cfg.habilitaBomba1)}</span></div>
        <div class="config-row"><span class="lbl">Bomba 2</span><span class="val">${bombaLabel(cfg.habilitaBomba2)}</span></div>
        <div class="config-row"><span class="lbl">Bomba 3</span><span class="val">${bombaLabel(cfg.habilitaBomba3)}</span></div>
        <div class="config-row"><span class="lbl">Intervalo envio</span><span class="val">${cfg.intervaloEnvioStatus??'—'} min</span></div>
      </div>
      ${calib ? `<div class="config-card"><h3>🎯 Calibração</h3>
        <div style="font-size:.72rem;color:var(--txt3);margin-bottom:.5rem;font-weight:600">SUPERIOR</div>
        <div class="config-row"><span class="lbl">Altura 1 - Vazio (cm)</span><span class="val">${calib.reservatorioSuperior?.AlturaPtoCalibracaoZero??'—'}</span></div>
        <div class="config-row"><span class="lbl">Valor Sensor (EA1)</span><span class="val">${calib.reservatorioSuperior?.VlrEntradaAnZero??'—'}</span></div>
        <div class="config-row"><span class="lbl">Altura 2 - Fundo (cm)</span><span class="val">${calib.reservatorioSuperior?.AlturaPtoCalibracao??'—'}</span></div>
        <div class="config-row"><span class="lbl">Valor Sensor (EA1)</span><span class="val">${calib.reservatorioSuperior?.ValorEntradaAnalogica??'—'}</span></div>
        <div style="font-size:.72rem;color:var(--txt3);margin:.7rem 0 .5rem;font-weight:600">INFERIOR</div>
        <div class="config-row"><span class="lbl">Altura 1 - Vazio (cm)</span><span class="val">${calib.reservatorioInferior?.AlturaPtoCalibracaoZero??'—'}</span></div>
        <div class="config-row"><span class="lbl">Valor Sensor (EA2)</span><span class="val">${calib.reservatorioInferior?.VlrEntradaAnZero??'—'}</span></div>
        <div class="config-row"><span class="lbl">Altura 2 - Fundo (cm)</span><span class="val">${calib.reservatorioInferior?.AlturaPtoCalibracao??'—'}</span></div>
        <div class="config-row"><span class="lbl">Valor Sensor (EA2)</span><span class="val">${calib.reservatorioInferior?.ValorEntradaAnalogica??'—'}</span></div>
      </div>` : ''}
    </div>
    <div class="config-actions">
      <button class="btn btn-primary" onclick="openEditConfig(${codigo},'${esc(sisNome)}')">✏️ Editar Configuração</button>
      <button class="btn btn-outline" onclick="openRenomearSistema(${codigo},'${esc(sisNome)}')">✏️ Renomear Sistema</button>
      ${localCod?`<button class="btn btn-outline" onclick="openRenomearLocal(${localCod},'${esc(localNome)}')">📍 Renomear Local</button>`:''}
      <button class="btn btn-outline" style="color:var(--green);border-color:rgba(0,217,126,.25)" onclick="openBackup(${codigo},'${esc(sisNome)}','${esc(localNome)}')">💾 Backup</button>
      <button class="btn btn-outline" style="color:var(--amber);border-color:rgba(255,170,0,.25)" onclick="openRestore(${codigo},'${esc(sisNome)}')">♻️ Restaurar</button>
    </div>`;
}
function openEditConfig(codigo, sisNome) {
  if (!configAtual) return;
  const cfg = configAtual;
  const sup = cfg.reservatorioSuperior ?? {};
  const inf = cfg.reservatorioInferior ?? {};
  const manut = cfg.manutencao ?? {};
  const csup = calibracaoAtual?.reservatorioSuperior ?? {};
  const cinf = calibracaoAtual?.reservatorioInferior ?? {};
  document.getElementById('cfg_codigo').value = codigo;
  document.getElementById('cfgSisNome').textContent = sisNome;
  // Reservatórios
  document.getElementById('cfg_sup_max').value    = sup.nivelMaximo ?? '';
  document.getElementById('cfg_sup_min').value    = sup.nivelMinimo ?? '';
  document.getElementById('cfg_sup_alarme').value = sup.nivelAlarme ?? '';
  document.getElementById('cfg_sup_tipo').value   = sup.tipo ?? '0';
  document.getElementById('cfg_sup_raio').value   = sup.raio ?? sup.medidaLadoA ?? '';
  document.getElementById('cfg_sup_ladob').value  = sup.medidaLadoB ?? '';
  document.getElementById('cfg_sup_prof').value   = sup.profundidade ?? '';
  document.getElementById('cfg_inf_max').value    = inf.nivelMaximo ?? '';
  document.getElementById('cfg_inf_min').value    = inf.nivelMinimo ?? '';
  document.getElementById('cfg_inf_alarme').value = inf.nivelAlarme ?? '';
  document.getElementById('cfg_inf_tipo').value   = inf.tipo ?? '0';
  document.getElementById('cfg_inf_raio').value   = inf.raio ?? inf.medidaLadoA ?? '';
  document.getElementById('cfg_inf_ladob').value  = inf.medidaLadoB ?? '';
  document.getElementById('cfg_inf_prof').value   = inf.profundidade ?? '';
  // Bombas
  document.getElementById('cfg_bomba1').value    = cfg.habilitaBomba1 ?? 'N';
  document.getElementById('cfg_bomba2').value    = cfg.habilitaBomba2 ?? 'N';
  document.getElementById('cfg_bomba3').value    = cfg.habilitaBomba3 ?? 'N';
  document.getElementById('cfg_intervalo').value = cfg.intervaloEnvioStatus ?? '10';
  // Manutenção (períodos)
  document.getElementById('cfg_manut_b1').value = manut.periodoBomba1 ?? '0';
  document.getElementById('cfg_manut_b2').value = manut.periodoBomba2 ?? '0';
  document.getElementById('cfg_manut_b3').value = manut.periodoBomba3 ?? '0';
  document.getElementById('cfg_manut_b4').value = manut.periodoBomba4 ?? '0';
  document.getElementById('cfg_manut_cx').value = manut.periodoCaixadagua ?? '0';
  // Calibração
  document.getElementById('calib_sup_zero').value  = csup.VlrEntradaAnZero ?? '';
  document.getElementById('calib_sup_ptzero').value = csup.AlturaPtoCalibracaoZero ?? '';
  document.getElementById('calib_sup_val').value   = csup.ValorEntradaAnalogica ?? '';
  document.getElementById('calib_sup_pt').value    = csup.AlturaPtoCalibracao ?? '';
  document.getElementById('calib_inf_zero').value  = cinf.VlrEntradaAnZero ?? '';
  document.getElementById('calib_inf_ptzero').value = cinf.AlturaPtoCalibracaoZero ?? '';
  document.getElementById('calib_inf_val').value   = cinf.ValorEntradaAnalogica ?? '';
  document.getElementById('calib_inf_pt').value    = cinf.AlturaPtoCalibracao ?? '';
  document.getElementById('cfg_full_json').value  = JSON.stringify(cfg);
  document.getElementById('cfg_calib_json').value = JSON.stringify(calibracaoAtual ?? {});
  switchCfgTab('reservatorios', document.querySelector('.cfg-tab-btn'));
  openModal('modalConfig');
}
// Monta o payload completo (dataconfig + calibracao) a partir dos campos do formulário
function montarPayloadConfig() {
  const codigo   = parseInt(document.getElementById('cfg_codigo').value);
  const _orig = JSON.parse(document.getElementById('cfg_full_json').value || '{}');
  const {calibracao: _dropCalib, configuracao: _dropConf, ...original} = _orig; // garante campos soltos apenas
  const sup = {...(original.reservatorioSuperior ?? {})};
  const inf = {...(original.reservatorioInferior ?? {})};
  sup.nivelMaximo  = document.getElementById('cfg_sup_max').value;
  sup.nivelMinimo  = document.getElementById('cfg_sup_min').value;
  sup.nivelAlarme  = document.getElementById('cfg_sup_alarme').value;
  sup.tipo         = document.getElementById('cfg_sup_tipo').value;
  sup.raio         = document.getElementById('cfg_sup_raio').value;
  sup.medidaLadoA  = document.getElementById('cfg_sup_raio').value;
  sup.medidaLadoB  = document.getElementById('cfg_sup_ladob').value;
  sup.profundidade = document.getElementById('cfg_sup_prof').value;
  inf.nivelMaximo  = document.getElementById('cfg_inf_max').value;
  inf.nivelMinimo  = document.getElementById('cfg_inf_min').value;
  inf.nivelAlarme  = document.getElementById('cfg_inf_alarme').value;
  inf.tipo         = document.getElementById('cfg_inf_tipo').value;
  inf.raio         = document.getElementById('cfg_inf_raio').value;
  inf.medidaLadoA  = document.getElementById('cfg_inf_raio').value;
  inf.medidaLadoB  = document.getElementById('cfg_inf_ladob').value;
  inf.profundidade = document.getElementById('cfg_inf_prof').value;
  const manutObj = {
    periodoBomba1:     document.getElementById('cfg_manut_b1').value,
    periodoBomba2:     document.getElementById('cfg_manut_b2').value,
    periodoBomba3:     document.getElementById('cfg_manut_b3').value,
    periodoBomba4:     document.getElementById('cfg_manut_b4').value,
    periodoCaixadagua: document.getElementById('cfg_manut_cx').value,
  };
  const configuracao = {
    ...original,
    habilitaBomba1: document.getElementById('cfg_bomba1').value,
    habilitaBomba2: document.getElementById('cfg_bomba2').value,
    habilitaBomba3: document.getElementById('cfg_bomba3').value,
    intervaloEnvioStatus: document.getElementById('cfg_intervalo').value,
    manutencao: manutObj,
    reservatorioSuperior: sup,
    reservatorioInferior: inf,
  };
  // Calibração lida dos campos do formulário (aba Calibração do modal)
  const calibracao = {
    reservatorioSuperior: {
      VlrEntradaAnZero:        document.getElementById('calib_sup_zero').value,
      AlturaPtoCalibracaoZero: document.getElementById('calib_sup_ptzero').value,
      ValorEntradaAnalogica:   document.getElementById('calib_sup_val').value,
      AlturaPtoCalibracao:     document.getElementById('calib_sup_pt').value,
    },
    reservatorioInferior: {
      VlrEntradaAnZero:        document.getElementById('calib_inf_zero').value,
      AlturaPtoCalibracaoZero: document.getElementById('calib_inf_ptzero').value,
      ValorEntradaAnalogica:   document.getElementById('calib_inf_val').value,
      AlturaPtoCalibracao:     document.getElementById('calib_inf_pt').value,
    },
  };
  // Estrutura final: dataconfig = { calibracao, configuracao }
  const temCalibracao = Object.values(calibracao.reservatorioSuperior).some(v => v !== '') ||
                        Object.values(calibracao.reservatorioInferior).some(v => v !== '');
  const dataconfig = { configuracao };
  if (temCalibracao) dataconfig.calibracao = calibracao;
  return { codigo, dataconfig };
}

// Payload travado no momento do preview — confirmarEnvioConfig usa exatamente este
let _payloadConfirmado = null;

// Mostra preview do JSON completo no mesmo formato do GET /config/{codigo}
function previewConfig() {
  const { codigo, dataconfig } = montarPayloadConfig();
  // Trava o payload agora — confirmarEnvioConfig vai usar este exato objeto
  _payloadConfirmado = { codigo, dataconfig };

  // Exibe no formato idêntico ao retorno do Monitron para fácil comparação
  const preview = {
    status: 'PREVIEW',
    config_sistema: {
      calibracao: dataconfig.calibracao ?? '(será mantida a calibração atual do dispositivo)',
      configuracao: dataconfig,
    },
  };

  document.getElementById('previewJsonContent').textContent = JSON.stringify(preview, null, 2);

  // Validações
  const avisos = [];
  if (dataconfig.habilitaBomba1 !== 'S' && dataconfig.habilitaBomba2 !== 'S') avisos.push('⚠️ Nenhuma bomba habilitada');
  if (!dataconfig.reservatorioSuperior?.profundidade) avisos.push('⚠️ Profundidade do reservatório superior não definida');
  if (!dataconfig.reservatorioInferior?.profundidade) avisos.push('⚠️ Profundidade do reservatório inferior não definida');
  if (!dataconfig.intervaloEnvioStatus || dataconfig.intervaloEnvioStatus === '0') avisos.push('⚠️ Intervalo de envio de status é 0');
  if (!dataconfig.calibracao) avisos.push('⚠️ Calibração não preenchida no formulário — o servidor usará a calibração atual do dispositivo');

  const divVal = document.getElementById('previewJsonValidacao');
  if (avisos.length) {
    divVal.innerHTML = avisos.map(a => `<div style="color:var(--amber,#ffa500)">${a}</div>`).join('');
  } else {
    divVal.innerHTML = '<div style="color:var(--green,#00e676)">✅ Payload completo — config e calibração incluídas</div>';
  }

  openModal('modalPreviewJson');
}

// Confirma e envia usando o payload travado no momento do preview (nunca remonta)
async function confirmarEnvioConfig() {
  if (!_payloadConfirmado) return toast('Erro: payload não encontrado, abra o Preview novamente.', 'err');
  const { codigo, dataconfig } = _payloadConfirmado;
  closeModal('modalPreviewJson');
  const btn = document.getElementById('btnSalvarConfig');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post('admin_config_update', { codigo, dataconfig });
  btn.disabled = false; btn.textContent = '💾 Salvar Configuração';
  _payloadConfirmado = null;
  if (r.ok) { toast(r.message||'Configuração atualizada!','ok'); closeModal('modalConfig'); loadConfig(codigo); }
  else toast(r.error||'Erro ao salvar','err');
}

async function salvarConfig() {
  const { codigo, dataconfig } = montarPayloadConfig();
  const btn = document.getElementById('btnSalvarConfig');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post('admin_config_update', { codigo, dataconfig });
  btn.disabled = false; btn.textContent = '💾 Salvar Configuração';
  if (r.ok) { toast(r.message||'Configuração atualizada!','ok'); closeModal('modalConfig'); loadConfig(codigo); }
  else toast(r.error||'Erro ao salvar','err');
}

function copiarPreviewJson() {
  const txt = document.getElementById('previewJsonContent').textContent;
  navigator.clipboard.writeText(txt).then(() => toast('JSON copiado!','ok')).catch(() => toast('Erro ao copiar','err'));
}

// ── ZERAR CONTADORES DE BOMBA ─────────────────────────────────────────────────
async function zerarBomba(num) {
  const codigo = parseInt(document.getElementById('cfg_codigo').value);
  if (!codigo) return toast('Nenhum sistema selecionado', 'err');
  if (!confirm(`Tem certeza que deseja zerar os contadores da Bomba ${num}?\nEsta ação reinicia horas e acionamentos no dispositivo e não pode ser desfeita.`)) return;
  const r = await post('admin_zerar_bomba', { codigo, bomba: num });
  if (r.ok) { toast(`Contadores da Bomba ${num} zerados com sucesso!`, 'ok'); loadConfig(codigo); }
  else toast(r.error || 'Erro ao zerar contadores', 'err');
}
async function salvarCalibracao() {
  const codigo = parseInt(document.getElementById('cfg_codigo').value);
  if (!codigo) return toast('Nenhum sistema selecionado', 'err');
  const calibracao = {
    reservatorioSuperior: {
      VlrEntradaAnZero:        document.getElementById('calib_sup_zero').value,
      AlturaPtoCalibracaoZero: document.getElementById('calib_sup_ptzero').value,
      ValorEntradaAnalogica:   document.getElementById('calib_sup_val').value,
      AlturaPtoCalibracao:     document.getElementById('calib_sup_pt').value,
    },
    reservatorioInferior: {
      VlrEntradaAnZero:        document.getElementById('calib_inf_zero').value,
      AlturaPtoCalibracaoZero: document.getElementById('calib_inf_ptzero').value,
      ValorEntradaAnalogica:   document.getElementById('calib_inf_val').value,
      AlturaPtoCalibracao:     document.getElementById('calib_inf_pt').value,
    },
  };
  const btn = document.getElementById('btnSalvarCalib');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post('admin_calibracao_update', { codigo, calibracao });
  btn.disabled = false; btn.textContent = '🎯 Salvar Calibração';
  if (r.ok) { toast('Calibração salva com sucesso!', 'ok'); loadConfig(codigo); }
  else toast(r.error || 'Erro ao salvar calibração', 'err');
}
async function capturarAnalogica(target, field) {
  // target: 'sup' | 'inf' | undefined (ambos)
  // field:  'zero' | 'val' | undefined (ambos campos do reservatório)
  const codigo = parseInt(document.getElementById('cfg_codigo').value);
  if (!codigo) return toast('Nenhum sistema selecionado', 'err');
  const btn = document.getElementById('btnCapturarAnalogica');
  if (btn && !target) { btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>'; }
  const d = await api('admin_sistema_status&codigo=' + codigo);
  if (btn && !target) { btn.disabled = false; btn.textContent = '📡 Capturar ambos'; }
  if (d.error) return toast(d.error || 'Erro ao capturar valores', 'err');
  const v1 = d.EntradaAnalogica1 ?? null;
  const v2 = d.EntradaAnalogica2 ?? null;
  const ts = d.data_update ? ` (${d.data_update})` : '';
  if (!target || target === 'sup') {
    if (v1 !== null) {
      if (!field || field === 'zero') document.getElementById('calib_sup_zero').value = v1;
      if (!field || field === 'val')  document.getElementById('calib_sup_val').value  = v1;
      const lbl = document.getElementById('calib_sup_live');
      if (lbl) lbl.textContent = v1 + ts;
    }
  }
  if (!target || target === 'inf') {
    if (v2 !== null) {
      if (!field || field === 'zero') document.getElementById('calib_inf_zero').value = v2;
      if (!field || field === 'val')  document.getElementById('calib_inf_val').value  = v2;
      const lbl = document.getElementById('calib_inf_live');
      if (lbl) lbl.textContent = v2 + ts;
    }
  }
  if (!target) toast('Valores analógicos capturados!', 'ok');
}
function switchConfigSubTab(tab, btn) {
  ['sistema','labels'].forEach(t => {
    const el = document.getElementById('cfgsubtab-' + t);
    if (el) el.style.display = t === tab ? '' : 'none';
  });
  document.querySelectorAll('[id^="cfgsubtab-btn-"]').forEach(b => b.classList.remove('active'));
  if (btn) btn.classList.add('active');
}
function switchCfgTab(tab, btn) {
  document.querySelectorAll('.cfg-tab-content').forEach(el => el.style.display = 'none');
  document.querySelectorAll('.cfg-tab-btn').forEach(b => b.classList.remove('active'));
  const el = document.getElementById('cfgtab-' + tab);
  if (el) el.style.display = '';
  if (btn) btn.classList.add('active');
}

// ── BACKUP / RESTORE ──────────────────────────────────────────────────────────
function openBackup(codigo, sisNome, localNome) {
  if (!configAtual) return toast('Carregue a configuração antes de fazer backup','err');
  document.getElementById('backup_codigo').value    = codigo;
  document.getElementById('backup_sis_nome').value  = sisNome;
  document.getElementById('backup_local_nome').value = localNome || '';
  document.getElementById('backupSisNome').textContent = sisNome;
  document.getElementById('backup_nome').value      = '';
  openModal('modalBackup');
  setTimeout(() => document.getElementById('backup_nome').focus(), 150);
}
async function salvarBackup() {
  const codigo     = parseInt(document.getElementById('backup_codigo').value);
  const sisNome    = document.getElementById('backup_sis_nome').value;
  const localNome  = document.getElementById('backup_local_nome').value;
  const nomeBackup = document.getElementById('backup_nome').value.trim();
  if (!nomeBackup) return toast('Digite um nome para o backup','err');
  const btn = document.getElementById('btnSalvarBackup');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const config_json = { configuracao: configAtual, calibracao: calibracaoAtual ?? null };
  const r = await post('admin_backup_salvar', { codigo, sistema_nome: sisNome, local_nome: localNome, nome_backup: nomeBackup, config_json });
  btn.disabled = false; btn.textContent = '💾 Salvar Backup';
  if (r.ok) { toast('Backup salvo com sucesso!','ok'); closeModal('modalBackup'); }
  else toast(r.error||'Erro ao salvar backup','err');
}

async function openRestore(codigo, sisNome) {
  document.getElementById('restore_codigo').value = codigo;
  document.getElementById('restoreSisNome').textContent = sisNome;
  document.getElementById('restoreList').innerHTML = '<div class="empty"><span class="spinner"></span> Carregando...</div>';
  openModal('modalRestore');
  const d = await api('admin_backup_listar');
  const lista = d.backups ?? [];
  if (!lista.length) {
    document.getElementById('restoreList').innerHTML = '<div class="empty" style="padding:1.5rem 0">Nenhum backup salvo.</div>';
    return;
  }
  document.getElementById('restoreList').innerHTML = lista.map(b => `
    <div data-backup-item style="display:flex;align-items:center;justify-content:space-between;background:rgba(0,0,0,.18);border:1px solid rgba(0,180,255,.08);border-radius:8px;padding:.7rem 1rem;gap:.6rem">
      <div style="min-width:0">
        <div style="font-size:.88rem;font-weight:600;color:var(--txt)">${esc(b.nome_backup)}</div>
        <div style="font-size:.72rem;color:var(--cyan);opacity:.8;margin-top:.1rem">${esc(b.sistema_nome||'Sistema #'+b.sistema_codigo)}</div>
        ${b.local_nome ? `<div style="font-size:.7rem;color:var(--txt2);margin-top:.1rem">📍 ${esc(b.local_nome)}</div>` : ''}
        <div style="font-size:.7rem;color:var(--txt3);margin-top:.1rem">${(b.criado_em+'').substring(0,16).replace('T',' ')}</div>
      </div>
      <div style="display:flex;gap:.4rem;flex-shrink:0">
        <button class="btn btn-primary" style="padding:.3rem .8rem;font-size:.75rem" onclick="confirmarRestore(${b.id},'${esc(b.nome_backup)}','${esc(b.sistema_nome||'')}')">♻️ Restaurar</button>
        <button class="btn btn-danger"  style="padding:.3rem .7rem;font-size:.75rem" onclick="excluirBackup(${b.id},this)">🗑</button>
      </div>
    </div>`).join('');
}
async function confirmarRestore(id, nome, origemNome) {
  const destino = document.getElementById('restoreSisNome').textContent;
  const aviso   = origemNome && origemNome !== destino ? `\n\nOrigem: ${origemNome}\nDestino: ${destino}` : '';
  if (!confirm(`Restaurar o backup "${nome}"?${aviso}\n\nA configuração atual do sistema será substituída.`)) return;
  const destCodigo = parseInt(document.getElementById('restore_codigo').value);
  const r = await post('admin_backup_restaurar', { id, destino_codigo: destCodigo });
  if (r.ok) {
    toast(r.message||'Configuração restaurada!','ok');
    closeModal('modalRestore');
    const codigo = parseInt(document.getElementById('restore_codigo').value);
    loadConfig(codigo);
  } else toast(r.error||'Erro ao restaurar','err');
}
async function excluirBackup(id, btn) {
  if (!confirm('Excluir este backup?')) return;
  btn.disabled = true;
  const r = await post('admin_backup_excluir', { id });
  if (r.ok) {
    btn.closest('[data-backup-item]').remove();
    toast('Backup excluído','ok');
  } else { btn.disabled = false; toast(r.error||'Erro','err'); }
}

// ── ALERTAS CONFIGURÁVEIS ─────────────────────────────────────────────────────
async function openAlertas(codigo, nome) {
  openSistemaConfig(codigo, 'alertas');
}

async function salvarAlertas() {
  const codigo        = parseInt(document.getElementById('alertas_codigo').value);
  const sup_warn      = parseInt(document.getElementById('al_sup_warn').value);
  const sup_crit      = parseInt(document.getElementById('al_sup_crit').value);
  const inf_warn      = parseInt(document.getElementById('al_inf_warn').value);
  const inf_crit      = parseInt(document.getElementById('al_inf_crit').value);
  const vaz_not_ativo = document.getElementById('al_vaz_not_ativo').checked ? 1 : 0;
  const vaz_not_lh    = parseInt(document.getElementById('al_vaz_not_lh').value) || 20;
  const vaz_dia_ativo  = document.getElementById('al_vaz_dia_ativo').checked ? 1 : 0;
  const vaz_dia_fator  = parseFloat(document.getElementById('al_vaz_dia_fator').value) || 2.0;
  const bomba_ativo    = document.getElementById('al_bomba_ativo').checked ? 1 : 0;
  const wan_ativo      = document.getElementById('al_wan_ativo').checked ? 1 : 0;
  const wan_min        = parseInt(document.getElementById('al_wan_min').value) || 10;
  const manut_ativo    = document.getElementById('al_manut_ativo').checked ? 1 : 0;
  const manut_inicio   = document.getElementById('al_manut_inicio').value || null;
  const manut_fim      = document.getElementById('al_manut_fim').value || null;
  const dados_parados  = document.getElementById('al_dados_parados_ativo').checked ? 1 : 0;

  if (sup_crit >= sup_warn) return toast('Crítico Superior deve ser menor que Atenção Superior', 'err');
  if (inf_crit >= inf_warn) return toast('Crítico Inferior deve ser menor que Atenção Inferior', 'err');

  const btn = document.getElementById('btnSalvarAlertas');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post('admin_alertas_save', {
    sistema_codigo: codigo,
    nivel_sup_warn: sup_warn, nivel_sup_crit: sup_crit,
    nivel_inf_warn: inf_warn, nivel_inf_crit: inf_crit,
    vazamento_noturno_ativo: vaz_not_ativo, vazamento_noturno_lh: vaz_not_lh,
    vazamento_diario_ativo:  vaz_dia_ativo, vazamento_diario_fator: vaz_dia_fator,
    bomba_falha_ativo: bomba_ativo,
    wan_offline_ativo: wan_ativo, wan_offline_duration_min: wan_min,
    manutencao_ativo: manut_ativo, manutencao_inicio: manut_inicio, manutencao_fim: manut_fim,
    dados_parados_ativo: dados_parados,
    capacidade_m3_sup:    document.getElementById('al_cap_sup').value        || null,
    capacidade_m3_inf:    document.getElementById('al_cap_inf').value        || null,
    consumo_diario_m3:    document.getElementById('al_consumo_diario').value || null,
    autonomia_aviso_h:    document.getElementById('al_aut_aviso').value      || 12,
    autonomia_critico_h:  document.getElementById('al_aut_critico').value    || 6,
  });
  btn.disabled = false; btn.textContent = '🔔 Salvar Alertas';
  if (r.ok) { toast('Alertas salvos!', 'ok'); closeModal('modalAlertas'); }
  else toast(r.error || 'Erro ao salvar', 'err');
}

async function calcCapacidadeDoHardware() {
  const codigo = parseInt(document.getElementById('alertas_codigo').value);
  if (!codigo) return;
  const d = await api('admin_config_get&codigo=' + codigo);
  if (d.error || !d.config_sistema) { toast('Configuração Monitron não disponível', 'err'); return; }
  const cs = d.config_sistema;
  const cfg = cs.configuracao ?? (cs.habilitaBomba1 !== undefined ? cs : null);
  if (!cfg) { toast('Configuração Monitron não disponível', 'err'); return; }
  const calcVol = (res) => {
    const prof = parseFloat(res.profundidade);
    if (!prof || prof <= 0) return null;
    if (res.tipo == '1') { // Cilíndrico
      const r = parseFloat(res.raio);
      if (!r || r <= 0) return null;
      return +(Math.PI * Math.pow(r / 100, 2) * (prof / 100)).toFixed(2);
    } else { // Retangular
      const a = parseFloat(res.medidaLadoA ?? res.raio);
      const b = parseFloat(res.medidaLadoB ?? res.medidaLadoA ?? res.raio);
      if (!a || a <= 0 || !b || b <= 0) return null;
      return +((a / 100) * (b / 100) * (prof / 100)).toFixed(2);
    }
  };
  const sup = cfg.reservatorioSuperior ?? {};
  const inf = cfg.reservatorioInferior ?? {};
  const vSup = calcVol(sup);
  const vInf = calcVol(inf);
  if (vSup !== null) document.getElementById('al_cap_sup').value = vSup;
  if (vInf !== null) document.getElementById('al_cap_inf').value = vInf;
  if (vSup === null && vInf === null) toast('Dimensões incompletas no hardware — preencha manualmente', 'err');
  else toast(`Capacidades calculadas: Sup ${vSup ?? '—'} m³ · Inf ${vInf ?? '—'} m³`, 'ok');
}

// ── FICHA DE EQUIPAMENTO ──────────────────────────────────────────────────────
async function openFicha(codigo, nome) {
  openSistemaConfig(codigo, 'ficha');
}

function fichaToggleComodato() {
  const isComodato = document.getElementById('fichaTipo').value === 'comodato';
  document.getElementById('fichaComodatoFields').style.display = isComodato ? '' : 'none';
}

async function salvarFicha() {
  const codigo   = parseInt(document.getElementById('ficha_codigo').value);
  const tipo     = document.getElementById('fichaTipo').value;
  const local    = document.getElementById('fichaLocal').value.trim();
  const dataInst = document.getElementById('fichaDataInst').value;
  const mensal   = document.getElementById('fichaMensalidade').value.trim();
  const tempo    = document.getElementById('fichaTempoAnos').value;
  const file     = document.getElementById('fichaContratoFile').files[0];

  if (!local) return toast('Informe a localização do equipamento', 'err');

  const fd = new FormData();
  fd.append('sistema_codigo',  codigo);
  fd.append('tipo',            tipo);
  fd.append('localizacao',     local);
  fd.append('data_instalacao', dataInst);
  fd.append('mensalidade',     mensal);
  if (tipo === 'comodato') {
    fd.append('tempo_anos', tempo);
    if (file) fd.append('contrato', file);
  }

  const btn = document.getElementById('btnSalvarFicha');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';

  try {
    const r = await fetch('api/?action=admin_ficha_save', {
      method: 'POST', credentials: 'same-origin',
      headers: { 'X-CSRF-Token': _csrfToken },
      body: fd
    }).then(res => res.json());

    if (r.ok) {
      toast('Ficha salva com sucesso!', 'ok');
      closeModal('modalFicha');
    } else {
      toast(r.error || 'Erro ao salvar ficha', 'err');
    }
  } catch(e) {
    toast('Erro de conexão', 'err');
  }

  btn.disabled = false; btn.textContent = '💾 Salvar Ficha';
}

// ── ALIAS ─────────────────────────────────────────────────────────────────────
function openAliasModal(codigo, aliasAtual, nomeOriginal) {
  openSistemaConfig(codigo, 'geral');
}

async function salvarAlias() {
  const codigo = parseInt(document.getElementById('aliasCodigo').value);
  const alias  = document.getElementById('aliasInput').value.trim();
  const btn    = document.getElementById('btnSalvarAlias');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post('admin_sistema_alias_save', { codigo, alias });
  btn.disabled = false; btn.textContent = '💾 Salvar';
  if (r.ok) {
    // Atualiza cache local
    const s = sistemasMonitron.find(x => x.codigo === codigo);
    if (s) s.alias = alias || null;
    toast(alias ? `Alias definido: "${alias}"` : 'Alias removido', 'ok');
    closeModal('modalAlias');
    renderSistemas(); // re-renderiza a lista para refletir o alias
    // Invalida cache Monitron para o próximo loadSistemas
  } else {
    toast(r.error || 'Erro ao salvar', 'err');
  }
}

// ── RENOMEAR ─────────────────────────────────────────��───────────────────────
function openRenomearSistema(codigo, nomeAtual) {
  openSistemaConfig(codigo, 'geral');
}
function openRenomearLocal(codigo, nomeAtual) {
  document.getElementById('renomearTitulo').textContent = '📍 Renomear Local';
  document.getElementById('renomearLabel').textContent = 'Novo nome do local';
  document.getElementById('renomear_nome').value = nomeAtual;
  document.getElementById('renomear_tipo').value = 'local';
  document.getElementById('renomear_codigo').value = codigo;
  openModal('modalRenomear');
}
async function confirmarRenomear() {
  const tipo   = document.getElementById('renomear_tipo').value;
  const codigo = parseInt(document.getElementById('renomear_codigo').value);
  const nome   = document.getElementById('renomear_nome').value.trim();
  if (!nome) { toast('Informe o novo nome','err'); return; }
  const action = tipo === 'local' ? 'admin_local_alterar' : 'admin_sistema_alterar';
  const btn = document.getElementById('btnRenomear');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post(action, { codigo, nome });
  btn.disabled = false; btn.textContent = '✅ Confirmar';
  if (r.ok) { toast(r.message||'Renomeado!','ok'); closeModal('modalRenomear'); loadSistemas(); }
  else toast(r.error||'Erro ao renomear','err');
}

// ── MANUTENÇÃO — sub-abas ────────────────────────────────────────────────────
let _mTabAtual = 'historico';
let _fornecedoresCache = [];

function switchMTab(t) {
  _mTabAtual = t;
  ['historico','planos','agenda','fornecedores','hidro','csv'].forEach(n => {
    document.getElementById('mTab-'+n)?.classList.toggle('active', n===t);
    const pane = document.getElementById('mPane-'+n);
    if (pane) pane.style.display = n===t ? '' : 'none';
  });
  if (t==='historico')    loadHistoricoManut();
  if (t==='fornecedores') loadFornecedores();
  if (t==='hidro')        loadHidroManual();
}

// ── Histórico de Manutenções (S3/A5) ─────────────────────────────────────
const MANUT_TIPO_LABEL = {corretiva:'🔧 Corretiva',preventiva:'🛡 Preventiva',inspecao:'🔍 Inspeção',outro:'📌 Outro'};

async function loadHistoricoManut() {
  const codigo = document.getElementById('manutFiltroSistema')?.value || '';
  const tipo   = document.getElementById('manutFiltroTipo')?.value   || '';
  let qs = 'admin_manutencoes_listar';
  if (codigo) qs += '&sistema_codigo=' + codigo;
  const el = document.getElementById('manutHistoricoTabela');
  el.innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  const d = await api(qs);
  let rows = (d.manutencoes || []);
  if (tipo) rows = rows.filter(m => m.tipo === tipo);
  if (!rows.length) { el.innerHTML = '<div class="empty">Nenhum registro encontrado</div>'; return; }
  el.innerHTML = `<div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:.8rem">
    <thead><tr style="color:var(--txt3);border-bottom:2px solid rgba(255,255,255,.12);font-size:.7rem;text-transform:uppercase">
      <th style="padding:.5rem;text-align:left">Sistema</th>
      <th style="padding:.5rem;text-align:left">Tipo</th>
      <th style="padding:.5rem;text-align:left">Equipamento</th>
      <th style="padding:.5rem;text-align:left">Técnico</th>
      <th style="padding:.5rem;text-align:right">Custo</th>
      <th style="padding:.5rem;text-align:center">Início</th>
      <th style="padding:.5rem;text-align:center">Próxima</th>
      <th style="padding:.5rem;text-align:right">Ações</th>
    </tr></thead><tbody>
    ${rows.map(m => `<tr style="border-bottom:1px solid rgba(255,255,255,.05)">
      <td style="padding:.45rem .5rem;color:var(--txt2);font-size:.75rem">${escHtml(m.sistema_nome||'#'+m.sistema_codigo)}</td>
      <td style="padding:.45rem .5rem">${MANUT_TIPO_LABEL[m.tipo]||m.tipo}</td>
      <td style="padding:.45rem .5rem;font-weight:600">${escHtml(m.equipamento)}</td>
      <td style="padding:.45rem .5rem;color:var(--txt2)">${m.tecnico?escHtml(m.tecnico):'—'}</td>
      <td style="padding:.45rem .5rem;text-align:right;color:var(--cyan)">${m.custo>0?'R$ '+parseFloat(m.custo).toLocaleString('pt-BR',{minimumFractionDigits:2}):'—'}</td>
      <td style="padding:.45rem .5rem;text-align:center;font-size:.75rem">${(m.data_inicio||'').slice(0,10)||'—'}</td>
      <td style="padding:.45rem .5rem;text-align:center;font-size:.75rem;color:${m.proxima_prevista?'var(--amber)':'var(--txt3)'}">${(m.proxima_prevista||'').slice(0,10)||'—'}</td>
      <td style="padding:.45rem .5rem;text-align:right">
        <button class="btn" style="padding:.2rem .5rem;font-size:.7rem" onclick="editarManutNova(${JSON.stringify(m).replace(/"/g,'&quot;')})">✏️</button>
        <button class="btn btn-danger" style="padding:.2rem .5rem;font-size:.7rem;margin-left:.3rem" onclick="excluirManutNova(${m.id})">🗑</button>
      </td>
    </tr>`).join('')}
    </tbody></table></div>`;
}

function _mnClearFoto() {
  const fa = document.getElementById('mnFotoAtual');
  const ff = document.getElementById('mnFotoFile');
  if (fa) { fa.innerHTML=''; fa.style.display='none'; }
  if (ff) ff.value='';
}

function openModalManutNova() {
  ['mnId','mnEquipamento','mnTecnico','mnCusto','mnDataFim','mnProxima'].forEach(i => { const el=document.getElementById(i); if(el) el.value=''; });
  document.getElementById('mnDescricao').value = '';
  document.getElementById('mnDataInicio').value = new Date().toISOString().slice(0,10);
  document.getElementById('mnTipo').value = 'corretiva';
  document.getElementById('mnFornecedor').value = '';
  _mnClearFoto();
  const sisEl = document.getElementById('manutFiltroSistema');
  if (sisEl) document.getElementById('mnSistema').value = sisEl.value || '';
  document.getElementById('modalManutNovaTitulo').textContent = '🔧 Registrar Manutenção';
  openModal('modalManutNova');
}

function editarManutNova(m) {
  document.getElementById('mnId').value          = m.id;
  document.getElementById('mnSistema').value     = m.sistema_codigo;
  document.getElementById('mnTipo').value        = m.tipo;
  document.getElementById('mnEquipamento').value = m.equipamento;
  document.getElementById('mnDescricao').value   = m.descricao||'';
  document.getElementById('mnTecnico').value     = m.tecnico||'';
  document.getElementById('mnFornecedor').value  = m.fornecedor_id||'';
  document.getElementById('mnCusto').value       = m.custo||'';
  document.getElementById('mnDataInicio').value  = (m.data_inicio||'').slice(0,10);
  document.getElementById('mnDataFim').value     = (m.data_fim||'').slice(0,10);
  document.getElementById('mnProxima').value     = (m.proxima_prevista||'').slice(0,10);
  // Foto existente
  const fa = document.getElementById('mnFotoAtual');
  const ff = document.getElementById('mnFotoFile');
  if (ff) ff.value='';
  if (fa) {
    if (m.foto_path) {
      fa.innerHTML = `📷 <a href="api/?action=admin_manutencao_foto_download&id=${m.id}" target="_blank" style="color:var(--cyan)">Ver foto atual</a> <span style="color:var(--txt3);font-size:.72rem">(enviar novo arquivo para substituir)</span>`;
      fa.style.display='block';
    } else { fa.innerHTML=''; fa.style.display='none'; }
  }
  document.getElementById('modalManutNovaTitulo').textContent = '✏️ Editar Manutenção';
  openModal('modalManutNova');
}

async function salvarManutNova() {
  const get = i => document.getElementById(i)?.value.trim()||'';
  const fotoFile = document.getElementById('mnFotoFile')?.files[0];

  const btn = document.getElementById('btnSalvarManutNova');
  const sistCod = parseInt(get('mnSistema'))||0;
  const equip   = get('mnEquipamento');
  if (!sistCod || !equip) { toast('Sistema e equipamento são obrigatórios','err'); return; }

  btn.disabled=true; btn.innerHTML='<span class="spinner"></span>';
  let r;
  if (fotoFile) {
    // Multipart para upload de foto
    const fd = new FormData();
    fd.append('id', parseInt(get('mnId'))||0);
    fd.append('sistema_codigo', sistCod);
    fd.append('tipo', get('mnTipo'));
    fd.append('equipamento', equip);
    fd.append('descricao', get('mnDescricao'));
    fd.append('tecnico', get('mnTecnico'));
    fd.append('fornecedor_id', parseInt(get('mnFornecedor'))||0);
    fd.append('custo', parseFloat(get('mnCusto'))||0);
    fd.append('data_inicio', get('mnDataInicio'));
    fd.append('data_fim', get('mnDataFim'));
    fd.append('proxima_prevista', get('mnProxima'));
    fd.append('foto', fotoFile);
    r = await fetch('api/?action=admin_manutencao_salvar', {
      method:'POST', credentials:'same-origin',
      headers:{'X-CSRF-Token': _csrfToken},
      body: fd
    }).then(res=>res.json()).catch(()=>({}));
  } else {
    r = await post('admin_manutencao_salvar', {
      id: parseInt(get('mnId'))||0,
      sistema_codigo: sistCod, tipo: get('mnTipo'), equipamento: equip,
      descricao: get('mnDescricao'), tecnico: get('mnTecnico'),
      fornecedor_id: parseInt(get('mnFornecedor'))||0,
      custo: parseFloat(get('mnCusto'))||0,
      data_inicio: get('mnDataInicio'), data_fim: get('mnDataFim'),
      proxima_prevista: get('mnProxima'),
    });
  }
  btn.disabled=false; btn.textContent='💾 Salvar';
  if (r.error) { toast(r.error,'err'); return; }
  toast('Manutenção salva!','ok'); closeModal('modalManutNova'); loadHistoricoManut();
}

async function excluirManutNova(id) {
  if (!confirm('Excluir este registro de manutenção?')) return;
  const r = await post('admin_manutencao_excluir', {id});
  if (r.error) toast(r.error,'err'); else { toast('Excluído','ok'); loadHistoricoManut(); }
}

// ── Fornecedores (A8) ─────────────────────────────────────────────────────
async function loadFornecedores() {
  const el = document.getElementById('fornecedoresTabela');
  el.innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  const d = await api('admin_fornecedores_listar');
  _fornecedoresCache = d.fornecedores || [];
  _atualizarSelectFornecedores();
  if (!_fornecedoresCache.length) { el.innerHTML = '<div class="empty">Nenhum fornecedor cadastrado</div>'; return; }
  el.innerHTML = `<div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:.8rem">
    <thead><tr style="color:var(--txt3);border-bottom:2px solid rgba(255,255,255,.12);font-size:.7rem;text-transform:uppercase">
      <th style="padding:.5rem;text-align:left">Nome</th><th style="padding:.5rem;text-align:left">Tipo</th>
      <th style="padding:.5rem;text-align:left">Especialidade</th><th style="padding:.5rem;text-align:left">Contato</th>
      <th style="padding:.5rem;text-align:center">Ativo</th><th style="padding:.5rem;text-align:right">Ações</th>
    </tr></thead><tbody>
    ${_fornecedoresCache.map(f => `<tr style="border-bottom:1px solid rgba(255,255,255,.05)">
      <td style="padding:.45rem .5rem;font-weight:600">${escHtml(f.nome)}</td>
      <td style="padding:.45rem .5rem;color:var(--txt2)">${{empresa:'Empresa',tecnico:'Técnico',autonomo:'Autônomo'}[f.tipo]||f.tipo}</td>
      <td style="padding:.45rem .5rem;color:var(--txt2)">${f.especialidade?escHtml(f.especialidade):'—'}</td>
      <td style="padding:.45rem .5rem;font-size:.75rem">${f.telefone?escHtml(f.telefone):''}${f.email?' · '+escHtml(f.email):''}</td>
      <td style="padding:.45rem .5rem;text-align:center">${parseInt(f.ativo)?'✅':'⛔'}</td>
      <td style="padding:.45rem .5rem;text-align:right">
        <button class="btn" style="padding:.2rem .5rem;font-size:.7rem" onclick="editarFornecedor(${JSON.stringify(f).replace(/"/g,'&quot;')})">✏️</button>
        <button class="btn btn-danger" style="padding:.2rem .5rem;font-size:.7rem;margin-left:.3rem" onclick="excluirFornecedor(${f.id})">🗑</button>
      </td>
    </tr>`).join('')}
    </tbody></table></div>`;
}

function _atualizarSelectFornecedores() {
  const opts = '<option value="">— Nenhum —</option>' + _fornecedoresCache.filter(f=>f.ativo).map(f=>`<option value="${f.id}">${escHtml(f.nome)}</option>`).join('');
  document.getElementById('mnFornecedor').innerHTML = opts;
}

function openModalFornecedor() {
  ['fId','fNome','fCnpj','fEspec','fTel','fEmail','fObs'].forEach(i=>{const el=document.getElementById(i);if(el)el.value='';});
  document.getElementById('fTipo').value='empresa';
  document.getElementById('modalFornecedorTitulo').textContent='🏭 Novo Fornecedor / Técnico';
  openModal('modalFornecedor');
}
function editarFornecedor(f) {
  document.getElementById('fId').value    = f.id;
  document.getElementById('fNome').value  = f.nome||'';
  document.getElementById('fTipo').value  = f.tipo||'empresa';
  document.getElementById('fCnpj').value  = f.cnpj_cpf||'';
  document.getElementById('fEspec').value = f.especialidade||'';
  document.getElementById('fTel').value   = f.telefone||'';
  document.getElementById('fEmail').value = f.email||'';
  document.getElementById('fObs').value   = f.obs||'';
  document.getElementById('modalFornecedorTitulo').textContent='✏️ Editar Fornecedor';
  openModal('modalFornecedor');
}
async function salvarFornecedor() {
  const get = i => document.getElementById(i)?.value.trim()||'';
  const body = {id:parseInt(get('fId'))||0, nome:get('fNome'), tipo:get('fTipo'), cnpj_cpf:get('fCnpj'), especialidade:get('fEspec'), telefone:get('fTel'), email:get('fEmail'), obs:get('fObs'), ativo:1};
  if (!body.nome) { toast('Nome é obrigatório','err'); return; }
  const btn=document.getElementById('btnSalvarFornecedor'); btn.disabled=true; btn.innerHTML='<span class="spinner"></span>';
  const r = await post('admin_fornecedor_salvar', body);
  btn.disabled=false; btn.textContent='💾 Salvar';
  if (r.error){toast(r.error,'err');return;}
  toast('Fornecedor salvo!','ok'); closeModal('modalFornecedor'); loadFornecedores();
}
async function excluirFornecedor(id) {
  if (!confirm('Excluir este fornecedor?')) return;
  const r = await post('admin_fornecedor_excluir', {id});
  if (r.error) toast(r.error,'err'); else { toast('Excluído','ok'); loadFornecedores(); }
}

// ── Leitura Manual do Hidrômetro (S5) ────────────────────────────────────
async function loadHidroManual() {
  const codigo = document.getElementById('hidroManualSistema')?.value;
  const el = document.getElementById('hidroManualTabela');
  if (!codigo) { el.innerHTML='<div class="empty">Selecione um sistema.</div>'; return; }
  el.innerHTML='<div class="empty"><span class="spinner"></span></div>';
  const d = await api('admin_hidro_manual_listar&sistema_codigo='+codigo);
  const rows = d.leituras||[];
  if (!rows.length) { el.innerHTML='<div class="empty">Nenhuma leitura manual registrada</div>'; return; }
  el.innerHTML=`<table style="width:100%;border-collapse:collapse;font-size:.8rem">
    <thead><tr style="color:var(--txt3);border-bottom:2px solid rgba(255,255,255,.12);font-size:.7rem;text-transform:uppercase">
      <th style="padding:.5rem;text-align:left">Data/Hora</th>
      <th style="padding:.5rem;text-align:right">Leitura (m³)</th>
      <th style="padding:.5rem;text-align:left">Obs</th>
      <th style="padding:.5rem;text-align:left">Por</th>
      <th style="padding:.5rem;text-align:right">Ações</th>
    </tr></thead><tbody>
    ${rows.map(r=>`<tr style="border-bottom:1px solid rgba(255,255,255,.05)">
      <td style="padding:.45rem .5rem;font-size:.75rem">${(r.leitura_em||'').replace('T',' ').slice(0,16)}</td>
      <td style="padding:.45rem .5rem;text-align:right;font-weight:700;color:var(--cyan)">${parseFloat(r.leitura_m3).toLocaleString('pt-BR',{minimumFractionDigits:3})} m³</td>
      <td style="padding:.45rem .5rem;color:var(--txt2)">${r.obs?escHtml(r.obs):'—'}</td>
      <td style="padding:.45rem .5rem;color:var(--txt3);font-size:.75rem">${escHtml(r.criado_por||'—')}</td>
      <td style="padding:.45rem .5rem;text-align:right">
        <button class="btn btn-danger" style="padding:.2rem .5rem;font-size:.7rem" onclick="excluirHidroManual(${r.id})">🗑</button>
      </td>
    </tr>`).join('')}
    </tbody></table>`;
}

function openModalHidroManual() {
  const codigo = document.getElementById('hidroManualSistema')?.value;
  if (!codigo) { toast('Selecione um sistema primeiro','err'); return; }
  document.getElementById('hmLeitura').value = '';
  document.getElementById('hmData').value = new Date().toISOString().slice(0,16);
  document.getElementById('hmObs').value = '';
  openModal('modalHidroManual');
}
async function salvarHidroManual() {
  const codigo = document.getElementById('hidroManualSistema')?.value;
  const leitura = parseFloat(document.getElementById('hmLeitura').value);
  const data    = document.getElementById('hmData').value;
  const obs     = document.getElementById('hmObs').value.trim();
  if (!codigo || !leitura || !data) { toast('Preencha todos os campos obrigatórios','err'); return; }
  const btn=document.getElementById('btnSalvarHidroManual'); btn.disabled=true; btn.innerHTML='<span class="spinner"></span>';
  const r = await post('admin_hidro_manual_salvar', {sistema_codigo:parseInt(codigo), leitura_m3:leitura, leitura_em:data, obs});
  btn.disabled=false; btn.textContent='💾 Salvar';
  if (r.error){toast(r.error,'err');return;}
  toast('Leitura registrada!','ok'); closeModal('modalHidroManual'); loadHidroManual();
}
async function excluirHidroManual(id) {
  if (!confirm('Excluir esta leitura?')) return;
  const r = await post('admin_hidro_manual_excluir', {id});
  if (r.error) toast(r.error,'err'); else { toast('Excluído','ok'); loadHidroManual(); }
}

// ── CSV Exports (S9 + A9) ─────────────────────────────────────────────────
function exportHistoricoCsv() {
  const codigo = document.getElementById('csvSistema').value;
  const de     = document.getElementById('csvDe').value;
  const ate    = document.getElementById('csvAte').value;
  if (!codigo) { toast('Selecione um sistema','err'); return; }
  let url = 'api/?action=admin_historico_csv&sistema_codigo='+codigo;
  if (de)  url += '&de='+de;
  if (ate) url += '&ate='+ate;
  window.open(url, '_blank');
}
function exportConsolidadoCsv() {
  const de  = document.getElementById('csvConsDe').value;
  const ate = document.getElementById('csvConsAte').value;
  let url = 'api/?action=admin_consolidado_csv';
  if (de)  url += '&de='+de;
  if (ate) url += '&ate='+ate;
  window.open(url, '_blank');
}

// ── Init da aba Manutenção ────────────────────────────────────────────────
function initTabManutencao() {
  // Popula selects de sistema na aba manutenção
  const sistemas = (window.sistemasMonitron || []).filter(s => s.ativo !== false);
  const opts = '<option value="">— Todos —</option>' + sistemas.map(s=>`<option value="${s.codigo}">${esc(s.idtexto||'Sistema #'+s.codigo)}${s.local_nome?' — '+esc(s.local_nome):''}</option>`).join('');
  ['manutFiltroSistema','hidroManualSistema','csvSistema'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.innerHTML = opts.replace('— Todos —', id==='manutFiltroSistema'?'— Todos os sistemas —':'— Selecione —');
  });
  // Também popula selects mnSistema (no modal)
  const optsMn = sistemas.map(s=>`<option value="${s.codigo}">${esc(s.idtexto||'Sistema #'+s.codigo)}${s.local_nome?' — '+esc(s.local_nome):''}</option>`).join('');
  const mnSis = document.getElementById('mnSistema'); if (mnSis) mnSis.innerHTML = '<option value="">—</option>'+optsMn;
  // Defaults CSV
  const hoje = new Date().toISOString().slice(0,7);
  const h11  = new Date(Date.now()-11*30*24*3600*1000).toISOString().slice(0,7);
  ['csvDe','csvConsDe'].forEach(id=>{const el=document.getElementById(id);if(el&&!el.value)el.value=h11;});
  ['csvAte','csvConsAte'].forEach(id=>{const el=document.getElementById(id);if(el&&!el.value)el.value=hoje;});
  // Carrega histórico
  loadHistoricoManut();
  loadFornecedores();
}

// ── MANUTENÇÃO (Monitron) ─────────────────────────────────────────────────
async function loadManutencao(codigo) {
  if (!codigo) return;
  const el = document.getElementById('manutContent');
  el.innerHTML = '<div class="empty"><span class="spinner"></span> Carregando...</div>';
  const d = await api('admin_manutencao_get&codigo=' + codigo);
  if (d.error) { el.innerHTML = `<div class="empty">❌ ${esc(d.error)}</div>`; return; }
  const lista = d.data ?? [];
  manutAtual = lista;
  const sel = document.getElementById('manutSysSelect');
  const opt = sel.options[sel.selectedIndex];
  const sisNome = opt ? opt.dataset.nome : '';
  let html = `<div class="manut-actions"><button class="btn btn-primary" onclick="openNovaManutencao(${codigo},'${esc(sisNome)}')">+ Nova Manutenção</button></div>`;
  if (!lista.length) {
    html += '<div class="empty">Nenhuma manutenção registrada para este sistema.</div>';
  } else {
    html += `<table><thead><tr><th>Tipo</th><th>Período</th><th>Próxima</th><th>Aviso</th><th>Ações</th></tr></thead><tbody>`
      + lista.map(m => {
        const nome    = esc(m.nome || m.tipoManutencaoNome || ('Tipo ' + (m.fk_tipoManutencao||'?')));
        const periodo = m.periodoMeses ? m.periodoMeses + ' meses' : '—';
        const proxima = (m.dataProxima||m.proxima_data||'').substring(0,10) || '—';
        const aviso   = (m.dataAviso||'').substring(0,10) || '—';
        return `<tr>
          <td>${nome}</td>
          <td>${periodo}</td>
          <td style="color:var(--txt2);font-size:.75rem;font-family:'JetBrains Mono',monospace">${proxima}</td>
          <td style="color:var(--txt2);font-size:.75rem;font-family:'JetBrains Mono',monospace">${aviso}</td>
          <td>
            <button class="action-btn" title="Editar" onclick="openEditManutencao(${codigo},'${esc(sisNome)}',${m.fk_tipoManutencao},${m.periodoMeses||0},'${esc(m.nome||'')}')">
              <svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M11 2l3 3-9 9H2v-3L11 2z"/></svg>
            </button>
          </td>
        </tr>`;
      }).join('') + '</tbody></table>';
  }
  el.innerHTML = html;
}
function _preencherSelectManut(tipoSelecionado) {
  const sel = document.getElementById('manut_tipo');
  const existentes = manutAtual.map(m =>
    `<option value="${m.fk_tipoManutencao}" ${m.fk_tipoManutencao == tipoSelecionado ? 'selected' : ''}>${esc(m.nome || 'Tipo ' + m.fk_tipoManutencao)}</option>`
  ).join('');
  sel.innerHTML = '<option value="">— Selecione —</option>'
    + existentes
    + `<option value="__custom" ${!tipoSelecionado && !existentes ? 'selected' : ''}>Outro código...</option>`;
  document.getElementById('manut_tipo_custom_wrap').style.display = 'none';
  document.getElementById('manut_tipo_custom').value = '';
}

function openNovaManutencao(codigo, sisNome) {
  document.getElementById('manut_codigo').value = codigo;
  document.getElementById('manutSisNome').textContent = sisNome;
  document.getElementById('manut_periodo').value = '';
  _preencherSelectManut(null);
  openModal('modalManut');
}

function openEditManutencao(codigo, sisNome, tipoId, periodo, tipoNome) {
  document.getElementById('manut_codigo').value = codigo;
  document.getElementById('manutSisNome').textContent = sisNome;
  document.getElementById('manut_periodo').value = periodo || '';
  _preencherSelectManut(tipoId);
  openModal('modalManut');
}

async function salvarManutencao() {
  const codigo  = parseInt(document.getElementById('manut_codigo').value);
  let tipoVal   = document.getElementById('manut_tipo').value;
  if (tipoVal === '__custom') tipoVal = document.getElementById('manut_tipo_custom').value;
  const tipo    = parseInt(tipoVal);
  const periodo = parseInt(document.getElementById('manut_periodo').value);
  if (!tipo || !periodo) { toast('Preencha todos os campos','err'); return; }
  const btn = document.getElementById('btnSalvarManut');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post('admin_manutencao_configurar', { codigo, fk_tipoManutencao: tipo, periodoMeses: periodo });
  btn.disabled = false; btn.textContent = '💾 Configurar';
  if (r.ok) { toast('Manutenção configurada!','ok'); closeModal('modalManut'); loadManutencao(codigo); }
  else toast(r.error||'Erro ao configurar','err');
}

function openModal(id)  { document.getElementById(id).classList.add('show'); }
function closeModal(id) { document.getElementById(id).classList.remove('show'); }
document.querySelectorAll('.modal-bg').forEach(m => m.addEventListener('click', e => { if(e.target===m) m.classList.remove('show'); }));

function esc(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
function toast(msg, t='') {
  const d = document.createElement('div');
  d.className = 'toast-item '+(t||''); d.textContent = msg;
  document.getElementById('toastContainer').appendChild(d);
  setTimeout(()=>d.remove(),3500);
}
async function logout() { await fetch('api/?action=logout',{credentials:'include'}); location.href='login.php'; }

// ── IO CONFIG ─────────────────────────────────────────────────────────────
async function loadIoConfig() {
  const d = await api('io_config_get');
  if (d.config) ioConfig = d.config;
  buildEntradasMap();
  renderIoConfigEditor();
}

function renderIoConfigEditor() {
  const el = document.getElementById('ioConfigEditor');
  if (!el) return;
  const entradas = ioConfig?.entradas ?? IO_DEFAULT_ENTRADAS;
  const saidas   = ioConfig?.saidas   ?? {'0':{label:'Bomba 1'},'1':{label:'Bomba 2'},'2':{label:'Bomba 3/4'}};
  const grupoOpts = ['sistema','bomba1','bomba2','bomba3','nivel']
    .map(g => `<option value="${g}">${g}</option>`).join('');

  const entRows = Object.entries(entradas).sort((a,b)=>parseInt(a[0])-parseInt(b[0])).map(([k,v]) => {
    const fw = v.fault_when !== undefined ? v.fault_when : (v.inverted ? 0 : null);
    const fwVal = fw === 0 ? '0' : fw === 1 ? '1' : '';
    return `
    <tr data-idx="${k}" data-tipo="entrada">
      <td style="padding:.35rem .6rem;font-family:'JetBrains Mono',monospace;color:var(--cyan);font-size:.72rem">${k}</td>
      <td style="padding:.35rem .4rem"><input type="text" value="${esc(v.label)}" style="background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.3rem .55rem;color:var(--txt);font-size:.78rem;width:100%" class="io-label-inp"></td>
      <td style="padding:.35rem .4rem"><input type="text" value="${esc(v.label0||'')}" placeholder="ex: Inativo" style="background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.3rem .45rem;color:var(--txt);font-size:.75rem;width:100%" class="io-l0-inp"></td>
      <td style="padding:.35rem .4rem"><input type="text" value="${esc(v.label1||'')}" placeholder="ex: Ativo" style="background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.3rem .45rem;color:var(--txt);font-size:.75rem;width:100%" class="io-l1-inp"></td>
      <td style="padding:.35rem .4rem"><select style="background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.3rem .45rem;color:var(--txt);font-size:.75rem" class="io-grupo-sel">${grupoOpts.replace(`"${v.grupo}"`,`"${v.grupo}" selected`)}</select></td>
      <td style="padding:.35rem .4rem"><select style="background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.3rem .45rem;color:var(--txt);font-size:.75rem" class="io-fw-sel" title="Qual estado representa falha no dashboard">
        <option value="">—</option>
        <option value="0"${fwVal==='0'?' selected':''}>Valor 0</option>
        <option value="1"${fwVal==='1'?' selected':''}>Valor 1</option>
      </select></td>
    </tr>`;
  }).join('');

  const saidaRows = Object.entries(saidas).sort((a,b)=>parseInt(a[0])-parseInt(b[0])).map(([k,v]) => `
    <tr data-idx="${k}" data-tipo="saida">
      <td style="padding:.35rem .6rem;font-family:'JetBrains Mono',monospace;color:var(--cyan);font-size:.72rem">${k}</td>
      <td style="padding:.35rem .4rem"><input type="text" value="${esc(v.label)}" style="background:var(--card);border:1px solid var(--rim2);border-radius:5px;padding:.3rem .55rem;color:var(--txt);font-size:.78rem;width:100%" class="io-label-inp"></td>
      <td colspan="2" style="padding:.35rem .4rem;color:var(--txt3);font-size:.72rem">—</td>
    </tr>`).join('');

  el.innerHTML = `
    <div style="margin-bottom:.6rem">
      <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--txt2);margin-bottom:.5rem">Entradas Digitais</div>
      <table style="width:100%;border-collapse:collapse">
        <thead><tr style="font-size:.65rem;font-weight:700;text-transform:uppercase;color:var(--txt3)">
          <th style="padding:.3rem .6rem;text-align:left">Idx</th>
          <th style="padding:.3rem .4rem;text-align:left">Label</th>
          <th style="padding:.3rem .4rem;text-align:left" title="O que significa quando o valor é 0">Valor 0</th>
          <th style="padding:.3rem .4rem;text-align:left" title="O que significa quando o valor é 1">Valor 1</th>
          <th style="padding:.3rem .4rem;text-align:left">Grupo</th>
          <th style="padding:.3rem .4rem;text-align:left" title="Qual estado representa falha no dashboard">Falha</th>
        </tr></thead>
        <tbody>${entRows}</tbody>
      </table>
    </div>
    <div style="margin-bottom:.8rem">
      <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--txt2);margin-bottom:.5rem">Saídas Digitais (Bombas)</div>
      <table style="width:100%;border-collapse:collapse">
        <thead><tr style="font-size:.65rem;font-weight:700;text-transform:uppercase;color:var(--txt3)">
          <th style="padding:.3rem .6rem;text-align:left">Idx</th>
          <th style="padding:.3rem .4rem;text-align:left">Label</th>
          <th colspan="2"></th>
        </tr></thead>
        <tbody>${saidaRows}</tbody>
      </table>
    </div>
    <div style="display:flex;gap:.6rem;padding-top:.6rem;border-top:1px solid rgba(0,180,255,.07)">
      <button class="btn btn-primary" onclick="saveIoConfig()">💾 Salvar Labels</button>
      <button class="btn btn-outline" onclick="resetIoConfig()">↺ Restaurar Padrão</button>
    </div>`;
}

async function saveIoConfig() {
  const el = document.getElementById('ioConfigEditor');
  if (!el) return;
  const config = { entradas: {}, saidas: {} };
  el.querySelectorAll('tr[data-idx]').forEach(row => {
    const idx  = row.dataset.idx;
    const tipo = row.dataset.tipo;
    const label = row.querySelector('.io-label-inp')?.value?.trim() || '';
    if (tipo === 'entrada') {
      const grupo  = row.querySelector('.io-grupo-sel')?.value || 'sistema';
      const label0 = row.querySelector('.io-l0-inp')?.value?.trim() || '';
      const label1 = row.querySelector('.io-l1-inp')?.value?.trim() || '';
      const fwStr  = row.querySelector('.io-fw-sel')?.value || '';
      const fault_when = fwStr === '0' ? 0 : fwStr === '1' ? 1 : null;
      config.entradas[idx] = { label, grupo, label0, label1, fault_when };
    } else {
      config.saidas[idx] = { label };
    }
  });
  const r = await post('admin_io_config_save', { config });
  if (r.ok) { ioConfig = config; buildEntradasMap(); toast('Labels de I/O salvas!', 'ok'); }
  else toast(r.error || 'Erro ao salvar', 'err');
}

async function resetIoConfig() {
  if (!confirm('Restaurar as labels para o padrão da documentação Monitron?')) return;
  const r = await post('admin_io_config_save', { config: {
    entradas: {
      '0': {label:'Sensor Fluxo / Poço', grupo:'nivel',   label0:'Inativo', label1:'Ativo',  fault_when:null},
      '1': {label:'Energia / Falha Fase',grupo:'sistema', label0:'Falha',   label1:'OK',     fault_when:0},
      '2': {label:'Quadro Manual',       grupo:'sistema', label0:'',        label1:'Manual', fault_when:null},
      '3': {label:'Quadro Auto',         grupo:'sistema', label0:'',        label1:'Auto',   fault_when:null},
      '4': {label:'Relé 1 / Ar B1',     grupo:'bomba1',  label0:'Falha',   label1:'Normal', fault_when:0},
      '5': {label:'Relé 2 / Ar B2',     grupo:'bomba2',  label0:'Falha',   label1:'Normal', fault_when:0},
      '6': {label:'Sobrecarga B1',       grupo:'bomba1',  label0:'Normal',  label1:'Falha',  fault_when:1},
      '7': {label:'Sobrecarga B2',       grupo:'bomba2',  label0:'Normal',  label1:'Falha',  fault_when:1},
      '10':{label:'Relé 3 / Ar B3',     grupo:'bomba3',  label0:'Falha',   label1:'Normal', fault_when:0},
      '11':{label:'Sobrecarga B3',       grupo:'bomba3',  label0:'Normal',  label1:'Falha',  fault_when:1},
    },
    saidas: {
      '0':{label:'Bomba 1'}, '1':{label:'Bomba 2'}, '2':{label:'Bomba 3/4'}
    }
  }});
  if (r.ok) { await loadIoConfig(); toast('Labels restauradas para o padrão!', 'ok'); }
  else toast(r.error || 'Erro', 'err');
}

// ── SEGURANÇA ──────────────────────────────────────────────────────────────
async function loadBloqueios() {
  const grid = document.getElementById('bloqueiosGrid');
  grid.innerHTML = '<div class="empty" style="padding:2rem 0"><span class="spinner"></span> Carregando...</div>';
  const d = await api('admin_rl_list');
  const badge = document.getElementById('sbBadgeSeguranca');
  if (!d.bloqueios || d.bloqueios.length === 0) {
    badge.style.display = 'none';
    grid.innerHTML = '<div class="empty" style="padding:2rem 0">✅ Nenhum IP bloqueado no momento.</div>';
    return;
  }
  badge.textContent = d.bloqueios.length;
  badge.style.display = '';
  const fmt = s => s ? s.substring(0,16).replace('T',' ') : '—';
  grid.innerHTML = `
    <table style="width:100%;border-collapse:collapse;font-size:.83rem">
      <thead>
        <tr style="color:var(--txt2);border-bottom:1px solid var(--rim)">
          <th style="padding:.55rem .8rem;text-align:left;font-weight:600">IP</th>
          <th style="padding:.55rem .8rem;text-align:center;font-weight:600">Tentativas</th>
          <th style="padding:.55rem .8rem;text-align:left;font-weight:600">Desde</th>
          <th style="padding:.55rem .8rem;text-align:left;font-weight:600">Libera em</th>
          <th style="padding:.55rem .8rem;text-align:right;font-weight:600">Ação</th>
        </tr>
      </thead>
      <tbody>
        ${d.bloqueios.map(b => `
        <tr style="border-bottom:1px solid rgba(255,255,255,.04)">
          <td style="padding:.55rem .8rem;font-family:monospace;color:var(--cyan)">${esc(b.ip)}</td>
          <td style="padding:.55rem .8rem;text-align:center">
            <span style="background:rgba(240,68,90,.15);color:#f47f8a;border-radius:4px;padding:.15rem .5rem;font-weight:600">${b.tentativas}</span>
          </td>
          <td style="padding:.55rem .8rem;color:var(--txt2)">${fmt(b.desde)}</td>
          <td style="padding:.55rem .8rem;color:var(--txt2)">${fmt(b.expira_em)}</td>
          <td style="padding:.55rem .8rem;text-align:right">
            <button class="btn btn-success" style="padding:.25rem .7rem;font-size:.75rem" onclick="desbloquearIP('${esc(b.chave)}')">Desbloquear</button>
          </td>
        </tr>`).join('')}
      </tbody>
    </table>`;
}

async function desbloquearIP(chave) {
  const r = await post('admin_rl_unblock', { chave });
  if (r.ok) { toast('IP desbloqueado.', 'ok'); loadBloqueios(); }
  else toast(r.error || 'Erro ao desbloquear.', 'error');
}

async function desbloquearTodos() {
  if (!confirm('Desbloquear todos os IPs?')) return;
  const r = await post('admin_rl_unblock_all', {});
  if (r.ok) { toast('Todos os bloqueios removidos.', 'ok'); loadBloqueios(); }
  else toast(r.error || 'Erro.', 'error');
}
async function limparCacheHistorico() {
  const codigo = document.getElementById('histSysSelect').value;
  const r = await fetch('api/?action=nivel_historico_cache_clear', {
    method: 'POST', credentials: 'include',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': _csrfToken },
    body: JSON.stringify({ codigo: codigo ? parseInt(codigo) : null })
  });
  const j = await r.json();
  toast(j.message || 'Cache limpo.', r.ok ? 'ok' : 'error');
}

async function loadContratosVG() {
  try {
    const d = await api('admin_cond_stats');
    if (!d || d.error) return;

    const s = d.stats || {};
    document.getElementById('statCondAtivos').textContent   = parseInt(s.ativos)   || 0;
    document.getElementById('statCondAVencer').textContent  = parseInt(s.a_vencer) || 0;
    document.getElementById('statCondVencidos').textContent = parseInt(s.vencidos) || 0;

    const alertas = d.alertas || [];
    const el = document.getElementById('contratosAlertasVG');
    if (!el) return;

    if (!alertas.length) {
      el.innerHTML = '<div class="empty" style="padding:1rem 0;text-align:center;color:var(--txt3);font-size:.75rem">Nenhum alerta no momento</div>';
      return;
    }

    const hoje = new Date(); hoje.setHours(0,0,0,0);
    const fmtD = sd => sd ? sd.substring(0,10).split('-').reverse().join('/') : '—';
    const fmtV = v => v != null ? 'R$ ' + parseFloat(v).toFixed(2).replace('.',',') : '—';

    el.innerHTML = alertas.map(a => {
      const venc = a.data_vencimento ? new Date(a.data_vencimento) : null;
      const vencido = venc && venc < hoje;
      const cor = vencido ? 'var(--red)' : 'var(--amber)';
      const label = vencido ? '🔴 Vencido' : '🟡 Vence em breve';
      return `<div style="display:flex;align-items:center;gap:.65rem;padding:.55rem 0;border-bottom:1px solid rgba(0,180,255,.06)">
        <div style="flex:1;min-width:0">
          <div style="font-size:.78rem;font-weight:600;color:var(--txt);white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${esc(a.nome)}</div>
          <div style="font-size:.67rem;color:var(--txt3)">${esc(a.localizacao||'—')} · ${fmtV(a.mensalidade)}</div>
        </div>
        <div style="text-align:right;flex-shrink:0">
          <div style="font-size:.67rem;font-weight:700;color:${cor}">${label}</div>
          <div style="font-size:.65rem;color:var(--txt3);font-family:'JetBrains Mono',monospace">${fmtD(a.data_vencimento)}</div>
        </div>
      </div>`;
    }).join('');
  } catch(e) { console.error('loadContratosVG:', e); }
}

let ENTRADAS_MAP = {};
let ENTRADAS_IDX = [];
const IO_DEFAULT_ENTRADAS = {
   0: { label:'Sensor Fluxo / Poço', grupo:'nivel',   label0:'Inativo', label1:'Ativo',  fault_when:null },
   1: { label:'Energia / Falha Fase',grupo:'sistema', label0:'Falha',   label1:'OK',     fault_when:0    },
   2: { label:'Quadro Manual',       grupo:'sistema', label0:'',        label1:'Manual', fault_when:null },
   3: { label:'Quadro Auto',         grupo:'sistema', label0:'',        label1:'Auto',   fault_when:null },
   4: { label:'Relé 1 / Ar B1',     grupo:'bomba1',  label0:'Falha',   label1:'Normal', fault_when:0    },
   5: { label:'Relé 2 / Ar B2',     grupo:'bomba2',  label0:'Falha',   label1:'Normal', fault_when:0    },
   6: { label:'Sobrecarga B1',       grupo:'bomba1',  label0:'Normal',  label1:'Falha',  fault_when:1    },
   7: { label:'Sobrecarga B2',       grupo:'bomba2',  label0:'Normal',  label1:'Falha',  fault_when:1    },
  10: { label:'Relé 3 / Ar B3',     grupo:'bomba3',  label0:'Falha',   label1:'Normal', fault_when:0    },
  11: { label:'Sobrecarga B3',       grupo:'bomba3',  label0:'Normal',  label1:'Falha',  fault_when:1    },
};

function buildEntradasMap() {
  const src = ioConfig?.entradas ?? IO_DEFAULT_ENTRADAS;
  ENTRADAS_MAP = {};
  Object.entries(src).forEach(([k,v]) => {
    const fw = v.fault_when !== undefined ? v.fault_when : (v.inverted ? 0 : null);
    ENTRADAS_MAP[parseInt(k)] = { label: v.label, grupo: v.grupo, label0: v.label0||'', label1: v.label1||'', fault_when: fw };
  });
  ENTRADAS_IDX = Object.keys(ENTRADAS_MAP).map(Number).sort((a,b)=>a-b);
}
buildEntradasMap(); // inicializa com defaults imediatamente
</script>

<!-- ══ HISTÓRICO: Chart.js + lógica ══ -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
// ── CONTRATOS / CONDOMÍNIOS ───────────────────────────────────────────────────
let condAtual = []; // sistemas já vinculados ao condomínio editado

async function loadContratos() {
  const d = await api('admin_cond_listar');
  const lista = d.condominios || [];
  document.getElementById('badgeContratos').textContent = lista.length + ' condomínio' + (lista.length !== 1 ? 's' : '');
  document.getElementById('sbBadgeContratos').textContent = lista.length;

  _renderReaujusteCheckboxes(lista);
  const el = document.getElementById('tabelaContratos');
  if (!lista.length) {
    el.innerHTML = '<div class="empty-state"><div class="empty-icon">🏢</div><div class="empty-text">Nenhum condomínio cadastrado</div><div class="empty-sub">Clique em "Novo Condomínio" para começar</div></div>';
    return;
  }

  const fmtData = d => d ? d.substring(0,10).split('-').reverse().join('/') : '—';
  const fmtVal  = v => v != null ? 'R$ ' + parseFloat(v).toFixed(2).replace('.',',') : '—';

  el.innerHTML = `<table>
    <thead><tr><th>Condomínio</th><th>Tipo</th><th>Plano</th><th>Equipamentos</th><th>Instalação</th><th>Mensalidade</th><th>Por Unidade</th><th>Ações</th></tr></thead>
    <tbody>` +
    lista.map(c => {
      const planoBadge = c.plano_nome
        ? `<span style="font-size:.65rem;font-weight:700;padding:.15rem .45rem;border-radius:12px;background:${c.plano_cor||'#00b4ff'}22;color:${c.plano_cor||'#00b4ff'};border:1px solid ${c.plano_cor||'#00b4ff'}44">${esc(c.plano_nome)}</span>`
        : `<span style="font-size:.65rem;color:var(--txt3)">—</span>`;
      const custoUnid = (c.mensalidade && c.num_unidades > 0)
        ? 'R$ ' + (parseFloat(c.mensalidade) / c.num_unidades).toFixed(2).replace('.',',')
        : '—';
      const unidLabel = c.num_unidades > 0 ? `<span style="font-size:.67rem;color:var(--txt3)">(${c.num_unidades} un.)</span>` : '';
      return `<tr>
      <td>
        <div class="user-name">${esc(c.nome)}</div>
        <div class="user-email">${esc(c.localizacao || '—')}</div>
      </td>
      <td><span class="status-chip ${c.tipo === 'comodato' ? 'sc-active' : 'sc-admin'}" style="font-size:.65rem">${c.tipo === 'comodato' ? '&#x1F4CB; Comodato' : '&#x1F6D2; Compra'}</span></td>
      <td>${planoBadge}</td>
      <td style="text-align:center">
        <span style="font-size:.82rem;color:var(--cyan);font-weight:700">${c.total_sistemas}</span>
        <span style="font-size:.7rem;color:var(--txt3)"> equip.</span>
      </td>
      <td style="font-size:.72rem;color:var(--txt3);font-family:'JetBrains Mono',monospace">${fmtData(c.data_instalacao)}</td>
      <td style="font-size:.78rem;color:var(--txt2)">${fmtVal(c.mensalidade)}</td>
      <td style="font-size:.78rem;color:var(--txt2)">${custoUnid} ${unidLabel}</td>
      <td style="white-space:nowrap">
        <button class="action-btn" title="Detalhes (Responsáveis / Bombas)" onclick="openCondDetalhes(${c.id},'${esc(c.nome)}')">👥</button>
        <button class="action-btn" title="Editar" onclick="openCond(${c.id})"><svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M11 2l3 3-9 9H2v-3L11 2z"/></svg></button>
        <button class="action-btn" title="Equipamentos" onclick="openCondSistemas(${c.id},'${esc(c.nome)}')"><svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="3" width="12" height="9" rx="1.5"/><path d="M5 14h6M8 12v2"/></svg></button>
        ${c.contrato_path ? `<a class="action-btn" href="api/?action=admin_cond_contrato_download&id=${c.id}" target="_blank" title="Ver Contrato"><svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 3h10v10H3zM5 6h6M5 8.5h4M5 11h3"/></svg></a>` : ''}
        <button class="action-btn" title="Relatório de Documentação" onclick="abrirRelatorioContrato(${c.id})">📋</button>
        <button class="action-btn danger" title="Excluir" onclick="excluirCond(${c.id},'${esc(c.nome)}')"><svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 4h10M5 4V2h6v2M6 7v5M10 7v5"/><rect x="4" y="4" width="8" height="10" rx="1"/></svg></button>
      </td>
    </tr>`;}).join('') +
    '</tbody></table>';
}

async function openCond(id) {
  document.getElementById('cond_id').value = id;
  document.getElementById('condModalTitulo').textContent = id ? 'Editar Condomínio' : 'Novo Condomínio';
  document.getElementById('condNome').value = '';
  document.getElementById('condLocal').value = '';
  document.getElementById('condTipo').value = 'comodato';
  document.getElementById('condTempoAnos').value = '2';
  document.getElementById('condDataInst').value = '';
  document.getElementById('condMensalidade').value = '';
  document.getElementById('condContratoFile').value = '';
  document.getElementById('condContratoAtual').style.display = 'none';
  document.getElementById('condReajuste').value = '';
  document.getElementById('condIgpmInfo').style.display = 'none';
  document.getElementById('condPlanoId').value = '';
  document.getElementById('condNumUnidades').value = '';
  condToggleComodato();
  await preencherPlanosSelect('condPlanoId');
  openModal('modalCond');

  if (id) {
    try {
      const d = await api('admin_cond_get&id=' + id);
      if (d.condominio) {
        const c = d.condominio;
        document.getElementById('condNome').value       = c.nome || '';
        document.getElementById('condLocal').value      = c.localizacao || '';
        document.getElementById('condTipo').value       = c.tipo || 'comodato';
        document.getElementById('condTempoAnos').value   = c.tempo_anos || '2';
        document.getElementById('condDataInst').value    = c.data_instalacao || '';
        document.getElementById('condMensalidade').value = c.mensalidade
          ? parseFloat(c.mensalidade).toFixed(2).replace('.', ',') : '';
        document.getElementById('condReajuste').value    = c.reajuste_indice || '';
        document.getElementById('condPlanoId').value     = c.plano_id || '';
        document.getElementById('condNumUnidades').value = c.num_unidades || '';
        condToggleComodato();
        if (c.contrato_nome) {
          const el = document.getElementById('condContratoAtual');
          el.innerHTML = `&#x1F4CE; <a href="api/?action=admin_cond_contrato_download&id=${id}" target="_blank" style="color:var(--cyan)">${esc(c.contrato_nome)}</a>`;
          el.style.display = 'block';
        }
      }
    } catch(e) { toast('Erro ao carregar condomínio', 'err'); }
  }
}

function condToggleComodato() {
  const show = document.getElementById('condTipo').value === 'comodato';
  document.getElementById('condComodatoFields').style.display = show ? '' : 'none';
}

async function salvarCond() {
  const nome    = document.getElementById('condNome').value.trim();
  const local   = document.getElementById('condLocal').value.trim();
  const tipo    = document.getElementById('condTipo').value;
  const tempo    = document.getElementById('condTempoAnos').value;
  const data     = document.getElementById('condDataInst').value;
  const mensal   = document.getElementById('condMensalidade').value.trim();
  const reajuste = document.getElementById('condReajuste').value;
  const planoId  = document.getElementById('condPlanoId').value;
  const file     = document.getElementById('condContratoFile').files[0];
  const numUnidades = parseInt(document.getElementById('condNumUnidades').value) || 0;
  const id          = parseInt(document.getElementById('cond_id').value) || 0;

  if (!nome) return toast('Informe o nome do condomínio', 'err');

  const fd = new FormData();
  fd.append('id',              id);
  fd.append('nome',            nome);
  fd.append('localizacao',      local);
  fd.append('tipo',             tipo);
  fd.append('data_instalacao',  data);
  fd.append('mensalidade',      mensal);
  fd.append('reajuste_indice',  reajuste);
  fd.append('num_unidades',     numUnidades);
  if (planoId) fd.append('plano_id', planoId);
  if (tipo === 'comodato') fd.append('tempo_anos', tempo);
  if (file) fd.append('contrato', file);

  const btn = document.getElementById('btnSalvarCond');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';

  try {
    const r = await fetch('api/?action=admin_cond_salvar', {
      method: 'POST', credentials: 'same-origin',
      headers: { 'X-CSRF-Token': _csrfToken },
      body: fd
    }).then(res => res.json());

    if (r.ok) {
      toast(id ? 'Condomínio atualizado!' : 'Condomínio criado!', 'ok');
      closeModal('modalCond');
      loadContratos();
      loadContratosVG();
    } else {
      toast(r.error || 'Erro ao salvar', 'err');
    }
  } catch(e) { toast('Erro de conexão', 'err'); }

  btn.disabled = false; btn.textContent = '💾 Salvar';
}

async function buscarReajuste() {
  const btn  = document.getElementById('btnIgpm');
  const info = document.getElementById('condIgpmInfo');
  btn.disabled = true; btn.textContent = '⏳ Consultando BCB...';
  info.style.display = 'none';

  try {
    const d = await api('admin_cond_igpm');
    const idx = d.indices || {};

    const renderIndice = (key, cor) => {
      const i = idx[key]; if (!i) return '';
      const acum     = i.acumulado_12m.toFixed(2).replace('.', ',');
      const acumNum  = i.acumulado_12m;
      const mes      = i.ultimo_mes;
      const label    = i.label;
      const sinal    = v => (v >= 0 ? '+' : '') + v.toFixed(2).replace('.', ',') + '%';
      const serie    = (i.serie || []).map(m =>
        `<span title="${m.data}" style="color:${m.valor>=0?'var(--green)':'var(--red);opacity:.8'}">${sinal(m.valor)}</span>`
      ).join(' ');

      // Calcula prévia da mensalidade
      const mensal = parseFloat((document.getElementById('condMensalidade').value||'0').replace(',','.')) || 0;
      const novoVal = mensal > 0 ? (mensal * (1 + acumNum / 100)).toFixed(2).replace('.', ',') : null;
      const preview = novoVal
        ? `<span style="color:var(--txt3);font-size:.68rem">R$ ${mensal.toFixed(2).replace('.',',')} → <strong style="color:rgb(${cor})">R$ ${novoVal}</strong></span>`
        : `<span style="color:var(--txt3);font-size:.68rem">Informe a mensalidade para ver o novo valor</span>`;

      return `
        <div style="border:1px solid rgba(${cor},.2);border-radius:6px;padding:.55rem .7rem;margin-bottom:.5rem">
          <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.3rem">
            <strong style="font-size:.78rem;color:var(--txt)">${esc(label)}</strong>
            <span style="font-size:.72rem;color:var(--txt2)">Último: <span style="color:${mes.variacao>=0?'var(--green)':'var(--red)'}">${sinal(mes.variacao)}</span> <span style="color:var(--txt3)">(${mes.referencia})</span></span>
          </div>
          <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.3rem">
            <span style="font-size:.72rem;color:var(--txt2)">Acumulado 12 meses:</span>
            <strong style="color:rgb(${cor});font-size:.88rem">${acum}%</strong>
          </div>
          <div style="font-size:.62rem;color:var(--txt3);line-height:1.7;flex-wrap:wrap;display:flex;gap:.15rem;margin-bottom:.4rem">${serie}</div>
          <div style="display:flex;align-items:center;justify-content:space-between;padding-top:.35rem;border-top:1px solid rgba(${cor},.1)">
            ${preview}
            <button type="button"
              onclick="aplicarReajuste(${acumNum},'${esc(label)}','${key}')"
              style="background:rgba(${cor},.15);border:1px solid rgba(${cor},.35);border-radius:5px;padding:.2rem .65rem;color:rgb(${cor});font-size:.7rem;font-weight:600;cursor:pointer;font-family:'Inter',sans-serif;white-space:nowrap;transition:background .15s"
              onmouseover="this.style.background='rgba(${cor},.28)'" onmouseout="this.style.background='rgba(${cor},.15)'">
              ✔ Aplicar ${esc(label).split(' ')[0]}
            </button>
          </div>
        </div>`;
    };

    info.innerHTML =
      renderIndice('igpm', '0,207,255') +
      renderIndice('ipca', '80,200,120') +
      renderIndice('inpc', '255,180,50') +
      `<div style="font-size:.62rem;color:var(--txt3);text-align:right;margin-top:.2rem">Fonte: Banco Central do Brasil · Séries 189 / 433 / 188</div>`;
    info.style.display = 'block';

    // Auto-seleciona IGP-M se nenhum definido
    const sel = document.getElementById('condReajuste');
    if (!sel.value) sel.value = 'igpm';
  } catch(e) {
    info.innerHTML = `<span style="color:var(--red)">Não foi possível consultar. Verifique a conexão.</span>`;
    info.style.display = 'block';
  }
  btn.disabled = false; btn.textContent = '📊 Buscar Reajuste';
}

function aplicarReajuste(acumuladoPct, label, key) {
  const campo = document.getElementById('condMensalidade');
  const atual = parseFloat((campo.value || '0').replace(',', '.'));
  if (!atual || isNaN(atual)) {
    toast('Informe a mensalidade atual antes de aplicar o reajuste', 'err');
    return;
  }
  const novo = atual * (1 + acumuladoPct / 100);
  campo.value = novo.toFixed(2).replace('.', ',');

  // Seleciona o índice correspondente
  document.getElementById('condReajuste').value = key;

  // Feedback visual no campo
  campo.style.transition = 'box-shadow .3s';
  campo.style.boxShadow  = '0 0 0 2px rgba(0,207,255,.5)';
  setTimeout(() => { campo.style.boxShadow = ''; }, 1400);

  toast(`Reajuste ${label} aplicado: R$ ${atual.toFixed(2).replace('.',',')} → R$ ${novo.toFixed(2).replace('.',',')}`, 'ok');
}

async function excluirCond(id, nome) {
  if (!confirm(`Excluir condomínio "${nome}"?\n\nOs vínculos de equipamentos serão removidos.`)) return;
  const r = await post('admin_cond_excluir', { id });
  if (r.ok) { toast('Condomínio excluído', 'ok'); loadContratos(); loadContratosVG(); }
  else toast(r.error || 'Erro ao excluir', 'err');
}

// Sistemas do condomínio
async function openCondSistemas(condId, nome) {
  document.getElementById('cond_sis_id').value = condId;
  document.getElementById('condSisNome').textContent = nome;
  document.getElementById('condSisBusca').value = '';
  document.getElementById('condSisList').innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  openModal('modalCondSistemas');

  const d = await api('admin_cond_get&id=' + condId);
  condAtual = (d.sistemas || []).map(Number);
  renderCondSistemas('');
  updCondSisCount();
}

function renderCondSistemas(filtro) {
  const f = filtro.toLowerCase();
  const lista = sistemasMonitron.filter(s =>
    (!f || s.idtexto.toLowerCase().includes(f) || (s.local_nome||'').toLowerCase().includes(f))
  );
  const el = document.getElementById('condSisList');
  if (!lista.length) { el.innerHTML = '<div class="empty" style="padding:1rem">Nenhum sistema encontrado</div>'; return; }

  el.innerHTML = lista.map(s => {
    const chk    = condAtual.includes(s.codigo);
    const isMcx  = [11, 62].includes(s.tiposistemaCodigo);
    const hwBadge = isMcx
      ? `<span style="font-size:.64rem;color:#00d4ff;background:rgba(0,212,255,.12);border:1px solid rgba(0,212,255,.25);border-radius:4px;padding:.1rem .35rem;margin-left:.4rem">${s.tiposistemaCodigo===62?'MCX-030':'MDR'}</span>`
      : '';
    return `<div class="sistema-item" onclick="toggleCondSis(${s.codigo})" style="display:flex;align-items:center;gap:.8rem;padding:.5rem .6rem;border-radius:7px;cursor:pointer;transition:background .12s" onmouseover="this.style.background='rgba(0,180,255,.06)'" onmouseout="this.style.background=''">
      <input type="checkbox" id="cs_${s.codigo}" ${chk?'checked':''} onclick="event.stopPropagation();toggleCondSis(${s.codigo})" style="accent-color:var(--cyan)">
      <div style="flex:1;min-width:0">
        <div style="font-size:.82rem;font-weight:600;display:flex;align-items:center;gap:.3rem">${esc(s.idtexto)}${hwBadge}</div>
        <div style="font-size:.7rem;color:var(--txt3)">${esc(s.local_nome||'Sem local')}</div>
      </div>
    </div>`;
  }).join('');
}

function toggleCondSis(codigo) {
  const el = document.getElementById('cs_' + codigo);
  const idx = condAtual.indexOf(codigo);
  if (idx >= 0) { condAtual.splice(idx, 1); if(el) el.checked = false; }
  else { condAtual.push(codigo); if(el) el.checked = true; }
  updCondSisCount();
}

function updCondSisCount() {
  document.getElementById('condSisCount').textContent = condAtual.length + ' equipamento(s) selecionado(s)';
}

async function salvarCondSistemas() {
  const condId = parseInt(document.getElementById('cond_sis_id').value);
  const btn = document.getElementById('btnSalvarCondSis');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post('admin_cond_sistemas_salvar', { condominio_id: condId, sistemas: condAtual });
  btn.disabled = false; btn.textContent = '✅ Salvar';
  if (r.ok) { toast('Equipamentos atualizados!', 'ok'); closeModal('modalCondSistemas'); loadContratos(); }
  else toast(r.error || 'Erro ao salvar', 'err');
}

// ── MODAL CONFIGURAR SISTEMA (unificado) ────────────────────────────────────
let _scCodigo = 0;

function scSwitchTab(t) {
  ['geral','alertas','mcx','ficha'].forEach(n => {
    const tab  = document.getElementById('scTab'  + n.charAt(0).toUpperCase() + n.slice(1));
    const pane = document.getElementById('scPane' + n.charAt(0).toUpperCase() + n.slice(1));
    if (tab)  tab.classList.toggle('active', n === t);
    if (pane) pane.style.display = n === t ? '' : 'none';
  });
}

async function openSistemaConfig(codigo, tab) {
  tab = tab || 'geral';
  _scCodigo = codigo;
  const s = sistemasMonitron.find(x => x.codigo === codigo);
  if (!s) return;

  const isMcx = [11, 62].includes(s.tiposistemaCodigo);

  // Header
  document.getElementById('scSisNome').textContent = s.alias || s.idtexto;
  document.getElementById('sc_codigo').value = codigo;

  // Geral
  document.getElementById('sc_aliasInput').value = s.alias || '';
  document.getElementById('scAtivo').checked = s.ativo !== false;
  document.getElementById('scRenomearNome').value = s.idtexto;

  // MCX tab visibility + HW info bar
  document.getElementById('scTabMcx').style.display = isMcx ? '' : 'none';
  const hwInfo = document.getElementById('scHwInfo');
  hwInfo.style.display = isMcx ? 'flex' : 'none';
  if (isMcx) {
    document.getElementById('scHwBadge').textContent = '...';
    document.getElementById('scDeviceId').textContent = '...';
    document.getElementById('sc_mcxValorAtual').textContent = '...';
    document.getElementById('sc_mcxReservatorio').value = 'superior';
    document.getElementById('sc_mcxLabelAi01').value = '';
    ['sc_mcxCalAltura1','sc_mcxCalValor1','sc_mcxCalAltura2','sc_mcxCalValor2',
     'sc_mcxReservatorioAltura','sc_mcxLadoA','sc_mcxLadoB','sc_mcxRaio'].forEach(id => {
      const el = document.getElementById(id); if (el) el.value = '';
    });
    document.getElementById('sc_mcxFormaRetangular').checked = true;
    scToggleMcxForma();
  }

  // Ficha reset
  document.getElementById('sc_fichaLocal').value = '';
  document.getElementById('sc_fichaDataInst').value = '';
  document.getElementById('sc_fichaMensalidade').value = '';
  document.getElementById('sc_fichaContratoFile').value = '';
  document.getElementById('sc_fichaContratoAtual').style.display = 'none';
  document.getElementById('sc_fichaContratoAtual').innerHTML = '';
  document.getElementById('sc_fichaTipo').value = 'comodato';
  document.getElementById('sc_fichaTempoAnos').value = '2';
  scFichaToggleComodato();

  scSwitchTab(tab);
  openModal('modalSistemaConfig');

  // Load all data in parallel (fire & forget — populate fields when ready)
  api(`admin_alertas_get&sistema=${codigo}`).then(d => {
    if (!d || d.error) return;
    document.getElementById('sc_al_sup_warn').value          = d.nivel_sup_warn ?? 25;
    document.getElementById('sc_al_sup_crit').value          = d.nivel_sup_crit ?? 15;
    document.getElementById('sc_al_inf_warn').value          = d.nivel_inf_warn ?? 25;
    document.getElementById('sc_al_inf_crit').value          = d.nivel_inf_crit ?? 15;
    document.getElementById('sc_al_vaz_not_ativo').checked   = +d.vazamento_noturno_ativo !== 0;
    document.getElementById('sc_al_vaz_not_lh').value        = d.vazamento_noturno_lh ?? 20;
    document.getElementById('sc_al_vaz_dia_ativo').checked   = +d.vazamento_diario_ativo !== 0;
    document.getElementById('sc_al_vaz_dia_fator').value     = d.vazamento_diario_fator ?? 2.0;
    document.getElementById('sc_al_bomba_ativo').checked     = +d.bomba_falha_ativo !== 0;
    document.getElementById('sc_al_wan_ativo').checked       = +d.wan_offline_ativo !== 0;
    document.getElementById('sc_al_wan_min').value           = d.wan_offline_duration_min ?? 10;
    document.getElementById('sc_al_wan_section').style.display = d.tem_mikrotik ? '' : 'none';
    document.getElementById('sc_al_manut_ativo').checked     = +d.manutencao_ativo !== 0;
    document.getElementById('sc_al_manut_inicio').value      = d.manutencao_inicio ? d.manutencao_inicio.replace(' ','T').slice(0,16) : '';
    document.getElementById('sc_al_manut_fim').value         = d.manutencao_fim    ? d.manutencao_fim.replace(' ','T').slice(0,16)    : '';
    document.getElementById('sc_al_dados_parados_ativo').checked = +d.dados_parados_ativo !== 0;
    document.getElementById('sc_al_cap_sup').value           = d.capacidade_m3_sup   ?? '';
    document.getElementById('sc_al_cap_inf').value           = d.capacidade_m3_inf   ?? '';
    document.getElementById('sc_al_consumo_diario').value    = d.consumo_diario_m3   ?? '';
    document.getElementById('sc_al_aut_aviso').value         = d.autonomia_aviso_h   ?? 12;
    document.getElementById('sc_al_aut_critico').value       = d.autonomia_critico_h ?? 6;
  }).catch(() => {});

  if (isMcx) {
    api('mcx_dispositivo_get&codigo=' + codigo).then(d => {
      if (!d || d.error) return;
      const hwL = { mcx30: 'MCX-030', mdr: 'MDR', monitron: 'Monitron' };
      document.getElementById('scHwBadge').textContent = hwL[d.tipo_hardware] || d.tipo_hardware || '—';
      document.getElementById('scDeviceId').textContent = d.device_id || '— não vinculado —';
      document.getElementById('sc_mcxReservatorio').value = d.ai01_reservatorio || 'superior';
      document.getElementById('sc_mcxLabelAi01').value    = d.label_ai01 || '';
      if (d.cal_altura1 != null) document.getElementById('sc_mcxCalAltura1').value = d.cal_altura1;
      if (d.cal_valor1  != null) document.getElementById('sc_mcxCalValor1').value  = d.cal_valor1;
      if (d.cal_altura2 != null) document.getElementById('sc_mcxCalAltura2').value = d.cal_altura2;
      if (d.cal_valor2  != null) document.getElementById('sc_mcxCalValor2').value  = d.cal_valor2;
      if (d.reservatorio_altura != null) document.getElementById('sc_mcxReservatorioAltura').value = d.reservatorio_altura;
      const forma = d.reservatorio_forma || 'retangular';
      document.getElementById(forma === 'cilindrico' ? 'sc_mcxFormaCilindrico' : 'sc_mcxFormaRetangular').checked = true;
      scToggleMcxForma();
      if (d.reservatorio_lado_a != null) document.getElementById('sc_mcxLadoA').value = d.reservatorio_lado_a;
      if (d.reservatorio_lado_b != null) document.getElementById('sc_mcxLadoB').value = d.reservatorio_lado_b;
      if (d.reservatorio_raio   != null) document.getElementById('sc_mcxRaio').value  = d.reservatorio_raio;
      document.getElementById('sc_mcxValorAtual').textContent = d.ai01_atual != null ? d.ai01_atual : '—';
    }).catch(() => {});
  }

  api('admin_ficha_get&sistema=' + codigo).then(d => {
    if (!d || !d.ficha) return;
    const f = d.ficha;
    document.getElementById('sc_fichaTipo').value        = f.tipo || 'comodato';
    document.getElementById('sc_fichaLocal').value       = f.localizacao || '';
    document.getElementById('sc_fichaTempoAnos').value   = f.tempo_anos || '2';
    document.getElementById('sc_fichaDataInst').value    = f.data_instalacao || '';
    document.getElementById('sc_fichaMensalidade').value = f.mensalidade ? parseFloat(f.mensalidade).toFixed(2).replace('.', ',') : '';
    scFichaToggleComodato();
    if (f.contrato_nome) {
      const el = document.getElementById('sc_fichaContratoAtual');
      el.innerHTML = `📎 <a href="api/?action=admin_ficha_contrato_download&sistema=${codigo}" target="_blank" style="color:var(--cyan)">${esc(f.contrato_nome)}</a>`;
      el.style.display = 'block';
    }
  }).catch(() => {});
}

function scToggleMcxForma() {
  const cil = document.getElementById('sc_mcxFormaCilindrico').checked;
  document.getElementById('sc_mcxDimsRetangular').style.display = cil ? 'none' : 'grid';
  document.getElementById('sc_mcxDimsCilindrico').style.display = cil ? 'block' : 'none';
}

function scFichaToggleComodato() {
  const isComodato = document.getElementById('sc_fichaTipo').value === 'comodato';
  document.getElementById('sc_fichaComodatoFields').style.display = isComodato ? '' : 'none';
}

async function scRefreshMcxValor() {
  const btn = document.getElementById('scBtnRefreshAi01');
  btn.textContent = '…'; btn.disabled = true;
  const d = await api('mcx_dispositivo_get&codigo=' + _scCodigo);
  btn.textContent = '↺'; btn.disabled = false;
  document.getElementById('sc_mcxValorAtual').textContent = d.ai01_atual != null ? d.ai01_atual : '—';
}

async function scSalvarAlias() {
  const codigo = _scCodigo;
  const alias  = document.getElementById('sc_aliasInput').value.trim();
  const btn    = document.getElementById('scBtnSalvarAlias');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post('admin_sistema_alias_save', { codigo, alias });
  btn.disabled = false; btn.textContent = '💾 Salvar Alias';
  if (r.ok) {
    const s = sistemasMonitron.find(x => x.codigo === codigo);
    if (s) s.alias = alias || null;
    document.getElementById('scSisNome').textContent = alias || (s?.idtexto || '');
    toast(alias ? `Alias definido: "${alias}"` : 'Alias removido', 'ok');
    renderSistemas('');
  } else toast(r.error || 'Erro ao salvar', 'err');
}

async function scSalvarAtivo() {
  const codigo = _scCodigo;
  const ativo  = document.getElementById('scAtivo').checked ? 1 : 0;
  const btn    = document.getElementById('scBtnSalvarAtivo');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post('admin_sistema_ativo_save', { codigo, ativo });
  btn.disabled = false; btn.textContent = '💾 Salvar';
  if (r.ok) {
    const s = sistemasMonitron.find(x => x.codigo === codigo);
    if (s) s.ativo = ativo === 1;
    toast(ativo ? 'Sistema ativado' : 'Sistema desativado', 'ok');
    renderSistemas('');
    loadSistemas();
  } else toast(r.error || 'Erro ao salvar', 'err');
}

async function scSalvarRenomear() {
  const codigo = _scCodigo;
  const nome   = document.getElementById('scRenomearNome').value.trim();
  if (!nome) { toast('Informe o novo nome', 'err'); return; }
  const btn    = document.getElementById('scBtnRenomear');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post('admin_sistema_alterar', { codigo, nome });
  btn.disabled = false; btn.textContent = '✅ Renomear';
  if (r.ok) {
    toast('Sistema renomeado!', 'ok');
    closeModal('modalSistemaConfig');
    loadSistemas();
  } else toast(r.error || 'Erro ao renomear', 'err');
}

async function scSalvarAlertas() {
  const codigo = _scCodigo;
  const sup_warn = parseInt(document.getElementById('sc_al_sup_warn').value);
  const sup_crit = parseInt(document.getElementById('sc_al_sup_crit').value);
  const inf_warn = parseInt(document.getElementById('sc_al_inf_warn').value);
  const inf_crit = parseInt(document.getElementById('sc_al_inf_crit').value);
  if (sup_crit >= sup_warn) return toast('Crítico Superior deve ser menor que Atenção Superior', 'err');
  if (inf_crit >= inf_warn) return toast('Crítico Inferior deve ser menor que Atenção Inferior', 'err');
  const btn = document.getElementById('scBtnSalvarAlertas');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post('admin_alertas_save', {
    sistema_codigo: codigo,
    nivel_sup_warn: sup_warn, nivel_sup_crit: sup_crit,
    nivel_inf_warn: inf_warn, nivel_inf_crit: inf_crit,
    vazamento_noturno_ativo:  document.getElementById('sc_al_vaz_not_ativo').checked  ? 1 : 0,
    vazamento_noturno_lh:     parseInt(document.getElementById('sc_al_vaz_not_lh').value)   || 20,
    vazamento_diario_ativo:   document.getElementById('sc_al_vaz_dia_ativo').checked  ? 1 : 0,
    vazamento_diario_fator:   parseFloat(document.getElementById('sc_al_vaz_dia_fator').value) || 2.0,
    bomba_falha_ativo:        document.getElementById('sc_al_bomba_ativo').checked    ? 1 : 0,
    wan_offline_ativo:        document.getElementById('sc_al_wan_ativo').checked      ? 1 : 0,
    wan_offline_duration_min: parseInt(document.getElementById('sc_al_wan_min').value) || 10,
    manutencao_ativo:         document.getElementById('sc_al_manut_ativo').checked    ? 1 : 0,
    manutencao_inicio:        document.getElementById('sc_al_manut_inicio').value     || null,
    manutencao_fim:           document.getElementById('sc_al_manut_fim').value        || null,
    dados_parados_ativo:      document.getElementById('sc_al_dados_parados_ativo').checked ? 1 : 0,
    capacidade_m3_sup:        document.getElementById('sc_al_cap_sup').value          || null,
    capacidade_m3_inf:        document.getElementById('sc_al_cap_inf').value          || null,
    consumo_diario_m3:        document.getElementById('sc_al_consumo_diario').value   || null,
    autonomia_aviso_h:        document.getElementById('sc_al_aut_aviso').value        || 12,
    autonomia_critico_h:      document.getElementById('sc_al_aut_critico').value      || 6,
  });
  btn.disabled = false; btn.textContent = '🔔 Salvar Alertas';
  if (r.ok) toast('Alertas salvos!', 'ok');
  else toast(r.error || 'Erro ao salvar', 'err');
}

async function scSalvarMcxConfig() {
  const codigo = _scCodigo;
  const btn    = document.getElementById('scBtnSalvarMcx');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const fv = id => { const v = document.getElementById(id)?.value; return v !== '' && v != null ? v : null; };
  const r = await post('mcx_dispositivo_save', {
    sistema_codigo:      codigo,
    ai01_reservatorio:   document.getElementById('sc_mcxReservatorio').value,
    label_ai01:          document.getElementById('sc_mcxLabelAi01').value.trim(),
    cal_altura1:         fv('sc_mcxCalAltura1'),
    cal_valor1:          fv('sc_mcxCalValor1'),
    cal_altura2:         fv('sc_mcxCalAltura2'),
    cal_valor2:          fv('sc_mcxCalValor2'),
    reservatorio_altura: fv('sc_mcxReservatorioAltura'),
    reservatorio_forma:  document.querySelector('input[name="sc_mcxForma"]:checked')?.value || 'retangular',
    reservatorio_lado_a: fv('sc_mcxLadoA'),
    reservatorio_lado_b: fv('sc_mcxLadoB'),
    reservatorio_raio:   fv('sc_mcxRaio'),
  });
  btn.disabled = false; btn.textContent = '💾 Salvar MCX';
  if (r.ok) toast('Calibração MCX salva!', 'ok');
  else toast(r.error || 'Erro ao salvar', 'err');
}

async function scSalvarFicha() {
  const codigo = _scCodigo;
  const local  = document.getElementById('sc_fichaLocal').value.trim();
  if (!local) return toast('Informe a localização do equipamento', 'err');
  const tipo    = document.getElementById('sc_fichaTipo').value;
  const dataInst = document.getElementById('sc_fichaDataInst').value;
  const mensal  = document.getElementById('sc_fichaMensalidade').value.trim();
  const tempo   = document.getElementById('sc_fichaTempoAnos').value;
  const file    = document.getElementById('sc_fichaContratoFile').files[0];
  const fd      = new FormData();
  fd.append('sistema_codigo', codigo);
  fd.append('tipo',           tipo);
  fd.append('localizacao',    local);
  fd.append('data_instalacao', dataInst);
  fd.append('mensalidade',    mensal);
  if (tipo === 'comodato') {
    fd.append('tempo_anos', tempo);
    if (file) fd.append('contrato', file);
  }
  const btn = document.getElementById('scBtnSalvarFicha');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  try {
    const r = await fetch('api/?action=admin_ficha_save', {
      method: 'POST', credentials: 'same-origin',
      headers: { 'X-CSRF-Token': _csrfToken },
      body: fd
    }).then(res => res.json());
    btn.disabled = false; btn.textContent = '💾 Salvar Ficha';
    if (r.ok) toast('Ficha salva!', 'ok');
    else toast(r.error || 'Erro ao salvar ficha', 'err');
  } catch(e) { btn.disabled = false; btn.textContent = '💾 Salvar Ficha'; toast('Erro de conexão', 'err'); }
}

// ── CONFIG MCX/MDR ──────────────────────────────────────────────────────────
async function openMcxConfig(codigo, nome) {
  openSistemaConfig(codigo, 'mcx');
}

function toggleMcxForma() {
  const cil = document.getElementById('mcxFormaCilindrico').checked;
  document.getElementById('mcxDimsRetangular').style.display = cil ? 'none' : 'grid';
  document.getElementById('mcxDimsCilindrico').style.display = cil ? 'block' : 'none';
}

async function refreshMcxValorAtual() {
  const codigo = parseInt(document.getElementById('mcxConfigCodigo').value);
  const btn = document.getElementById('btnRefreshAi01');
  btn.textContent = '…'; btn.disabled = true;
  const d = await api('mcx_dispositivo_get&codigo=' + codigo);
  btn.textContent = '↺'; btn.disabled = false;
  document.getElementById('mcxValorAtual').textContent = d.ai01_atual != null ? d.ai01_atual : '—';
}

async function salvarMcxConfig() {
  const codigo = parseInt(document.getElementById('mcxConfigCodigo').value);
  const btn    = document.getElementById('btnSalvarMcx');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';

  const payload = {
    sistema_codigo:      codigo,
    ai01_reservatorio:   document.getElementById('mcxReservatorio').value,
    label_ai01:          document.getElementById('mcxLabelAi01').value.trim(),
    cal_altura1:         document.getElementById('mcxCalAltura1').value,
    cal_valor1:          document.getElementById('mcxCalValor1').value,
    cal_altura2:         document.getElementById('mcxCalAltura2').value,
    cal_valor2:          document.getElementById('mcxCalValor2').value,
    reservatorio_altura: document.getElementById('mcxReservatorioAltura').value,
    reservatorio_forma:  document.querySelector('input[name="mcxForma"]:checked').value,
    reservatorio_lado_a: document.getElementById('mcxLadoA').value,
    reservatorio_lado_b: document.getElementById('mcxLadoB').value,
    reservatorio_raio:   document.getElementById('mcxRaio').value,
  };

  const r = await post('mcx_dispositivo_save', payload);
  btn.disabled = false; btn.textContent = '💾 Salvar';
  if (r.ok) { toast('Calibração salva!', 'ok'); closeModal('modalMcxConfig'); }
  else toast(r.error || 'Erro ao salvar', 'err');
}

// ── DETALHES DO CONDOMÍNIO (Responsáveis + Bombas) ───────────────────────────

const CARGO_LABEL = {sindico:'Síndico',vice_sindico:'Vice-síndico',conselheiro:'Conselheiro',zelador:'Zelador',administradora:'Administradora',outro:'Outro'};
let _detCondId = 0;

async function openCondDetalhes(condId, nome) {
  _detCondId = condId;
  document.getElementById('condDetNome').textContent = nome;
  document.getElementById('detCondId').value = condId;
  // Popular select de sistema no modal bomba com sistemas vinculados
  const sist = (window.sistemasMonitron||[]).filter(s => s.ativo !== false);
  document.getElementById('bombaSistema').innerHTML = '<option value="">— Nenhum —</option>' +
    sist.map(s=>`<option value="${s.codigo}">${esc(s.idtexto||'#'+s.codigo)}${s.local_nome?' — '+esc(s.local_nome):''}</option>`).join('');
  switchDetTab('resp');
  openModal('modalCondDetalhes');
}

function switchDetTab(t) {
  ['resp','bombas'].forEach(n => {
    document.getElementById(`detTab-${n}`)?.classList.toggle('active', n===t);
    document.getElementById(`detPane-${n}`)?.style && (document.getElementById(`detPane-${n}`).style.display = n===t?'':'none');
  });
  if (t==='resp')   loadDetResp();
  if (t==='bombas') loadDetBombas();
}

async function loadDetResp() {
  const el = document.getElementById('detRespList');
  el.innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  const d = await api('admin_resp_listar&condominio_id='+_detCondId);
  const lista = d.responsaveis||[];
  if (!lista.length) { el.innerHTML = '<div class="empty">Nenhum responsável cadastrado</div>'; return; }
  const fmtData = s => s ? s.slice(0,10).split('-').reverse().join('/') : '—';
  el.innerHTML = lista.map(r => `
    <div style="display:flex;align-items:flex-start;gap:.8rem;padding:.6rem .5rem;border-bottom:1px solid var(--rim)">
      <div style="flex:1;min-width:0">
        <div style="font-weight:700;font-size:.85rem">${esc(r.nome)}</div>
        <div style="font-size:.72rem;color:var(--cyan);margin:.1rem 0">${CARGO_LABEL[r.cargo]||r.cargo}</div>
        <div style="font-size:.72rem;color:var(--txt3)">${[r.telefone,r.email].filter(Boolean).join(' · ')||'—'}</div>
        ${r.mandato_inicio ? `<div style="font-size:.7rem;color:var(--txt3)">Mandato: ${fmtData(r.mandato_inicio)} → ${fmtData(r.mandato_fim)||'?'}</div>` : ''}
      </div>
      <div style="display:flex;gap:.3rem;flex-shrink:0">
        <button class="action-btn" title="Editar" onclick="editarResp(${JSON.stringify(r).replace(/"/g,'&quot;')})">✏️</button>
        <button class="action-btn danger" title="Excluir" onclick="excluirResp(${r.id})">🗑</button>
      </div>
    </div>`).join('');
}

function openModalResp(id) {
  ['respNome','respTelefone','respCpf','respEmail','respObs'].forEach(i=>{const el=document.getElementById(i);if(el)el.value='';});
  document.getElementById('respCargo').value='sindico';
  document.getElementById('respMandatoInicio').value='';
  document.getElementById('respMandatoFim').value='';
  document.getElementById('resp_id').value = id||'';
  document.getElementById('respModalTitulo').textContent = id ? '✏️ Editar Responsável' : '👤 Novo Responsável';
  openModal('modalResp');
}

function editarResp(r) {
  document.getElementById('resp_id').value          = r.id;
  document.getElementById('respCargo').value        = r.cargo||'outro';
  document.getElementById('respNome').value         = r.nome||'';
  document.getElementById('respTelefone').value     = r.telefone||'';
  document.getElementById('respEmail').value        = r.email||'';
  document.getElementById('respCpf').value          = r.cpf||'';
  document.getElementById('respMandatoInicio').value= (r.mandato_inicio||'').slice(0,10);
  document.getElementById('respMandatoFim').value   = (r.mandato_fim||'').slice(0,10);
  document.getElementById('respObs').value          = r.obs||'';
  document.getElementById('respModalTitulo').textContent = '✏️ Editar Responsável';
  openModal('modalResp');
}

async function salvarResp() {
  const nome = document.getElementById('respNome').value.trim();
  if (!nome) { toast('Informe o nome','err'); return; }
  const btn = document.getElementById('btnSalvarResp');
  btn.disabled=true; btn.innerHTML='<span class="spinner"></span>';
  const r = await post('admin_resp_salvar', {
    id: parseInt(document.getElementById('resp_id').value)||0,
    condominio_id: _detCondId,
    cargo:          document.getElementById('respCargo').value,
    nome,
    telefone:       document.getElementById('respTelefone').value.trim(),
    email:          document.getElementById('respEmail').value.trim(),
    cpf:            document.getElementById('respCpf').value.trim(),
    mandato_inicio: document.getElementById('respMandatoInicio').value||null,
    mandato_fim:    document.getElementById('respMandatoFim').value||null,
    obs:            document.getElementById('respObs').value.trim(),
  });
  btn.disabled=false; btn.textContent='💾 Salvar';
  if (r.error) { toast(r.error,'err'); return; }
  toast('Responsável salvo!','ok'); closeModal('modalResp'); loadDetResp();
}

async function excluirResp(id) {
  if (!confirm('Excluir este responsável?')) return;
  const r = await post('admin_resp_excluir', {id});
  if (r.error) toast(r.error,'err'); else { toast('Excluído','ok'); loadDetResp(); }
}

// ── Bombas ────────────────────────────────────────────────────────────────────

async function loadDetBombas() {
  const el = document.getElementById('detBombaList');
  el.innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  const d = await api('admin_bomba_listar&condominio_id='+_detCondId);
  const lista = d.bombas||[];
  if (!lista.length) { el.innerHTML = '<div class="empty">Nenhuma bomba cadastrada</div>'; return; }
  el.innerHTML = lista.map(b => {
    const specs = [
      b.potencia_cv ? b.potencia_cv+' CV' : '',
      b.corrente_a  ? b.corrente_a+' A'   : '',
      b.tensao_v    ? b.tensao_v+' V'     : '',
    ].filter(Boolean).join(' · ');
    return `<div style="display:flex;align-items:flex-start;gap:.8rem;padding:.7rem .5rem;border-bottom:1px solid var(--rim)">
      ${b.foto_path ? `<a href="api/?action=admin_bomba_foto_download&id=${b.id}" target="_blank" style="flex-shrink:0"><img src="api/?action=admin_bomba_foto_download&id=${b.id}" style="width:52px;height:52px;object-fit:cover;border-radius:6px;border:1px solid var(--rim)" alt="foto"></a>` : `<div style="width:52px;height:52px;background:var(--bg3);border:1px solid var(--rim);border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:1.4rem;flex-shrink:0">⚙️</div>`}
      <div style="flex:1;min-width:0">
        <div style="font-weight:700;font-size:.85rem">B${b.posicao} ${b.descricao?'— '+esc(b.descricao):''}</div>
        <div style="font-size:.78rem;color:var(--cyan);margin:.1rem 0">${[b.marca,b.modelo].filter(Boolean).join(' / ')||'—'}</div>
        ${b.numero_serie ? `<div style="font-size:.7rem;color:var(--txt3)">NS: ${esc(b.numero_serie)}</div>` : ''}
        ${specs ? `<div style="font-size:.72rem;color:var(--txt3)">${specs}</div>` : ''}
      </div>
      <div style="display:flex;gap:.3rem;flex-shrink:0">
        <button class="action-btn" title="Editar" onclick="editarBomba(${JSON.stringify(b).replace(/"/g,'&quot;')})">✏️</button>
        <button class="action-btn danger" title="Excluir" onclick="excluirBomba(${b.id})">🗑</button>
        <button class="action-btn" title="QR Code" onclick="openBombaQR(${b.id},'B${b.posicao}${b.descricao?' — '+esc(b.descricao):''}')">
          <svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="1" y="1" width="5" height="5" rx=".7"/><rect x="10" y="1" width="5" height="5" rx=".7"/><rect x="1" y="10" width="5" height="5" rx=".7"/><rect x="10" y="10" width="5" height="5" rx=".7"/><path d="M3 3h1v1H3zM12 3h1v1h-1zM3 12h1v1H3zM12 12h1v1h-1z"/></svg>
        </button>
      </div>
    </div>`;
  }).join('');
}

function openModalBomba(id) {
  ['bomba_id','bombaDescricao','bombaMarca','bombaModelo','bombaNumSerie','bombaPotencia','bombaCorrente','bombaAnoFab','bombaObs'].forEach(i=>{const el=document.getElementById(i);if(el)el.value='';});
  document.getElementById('bombaPosicao').value='1';
  document.getElementById('bombaTensao').value='';
  document.getElementById('bombaSistema').value='';
  document.getElementById('bombaDataInst').value='';
  document.getElementById('bombaFotoFile').value='';
  document.getElementById('bombaFotoAtual').style.display='none';
  document.getElementById('bombaModalTitulo').textContent = id ? '✏️ Editar Bomba' : '⚙️ Nova Bomba';
  openModal('modalBomba');
}

function editarBomba(b) {
  document.getElementById('bomba_id').value       = b.id;
  document.getElementById('bombaPosicao').value   = b.posicao||1;
  document.getElementById('bombaSistema').value   = b.sistema_codigo||'';
  document.getElementById('bombaDescricao').value = b.descricao||'';
  document.getElementById('bombaMarca').value     = b.marca||'';
  document.getElementById('bombaModelo').value    = b.modelo||'';
  document.getElementById('bombaNumSerie').value  = b.numero_serie||'';
  document.getElementById('bombaPotencia').value  = b.potencia_cv||'';
  document.getElementById('bombaCorrente').value  = b.corrente_a||'';
  document.getElementById('bombaTensao').value    = b.tensao_v||'';
  document.getElementById('bombaAnoFab').value    = b.ano_fabricacao||'';
  document.getElementById('bombaDataInst').value  = (b.data_instalacao||'').slice(0,10);
  document.getElementById('bombaObs').value       = b.obs||'';
  document.getElementById('bombaFotoFile').value  = '';
  const fa = document.getElementById('bombaFotoAtual');
  if (b.foto_path) {
    fa.innerHTML = `📷 <a href="api/?action=admin_bomba_foto_download&id=${b.id}" target="_blank" style="color:var(--cyan)">Ver foto atual</a> <span style="color:var(--txt3);font-size:.72rem">(enviar novo arquivo para substituir)</span>`;
    fa.style.display='block';
  } else { fa.style.display='none'; }
  document.getElementById('bombaModalTitulo').textContent = '✏️ Editar Bomba';
  openModal('modalBomba');
}

async function salvarBomba() {
  const btn = document.getElementById('btnSalvarBomba');
  btn.disabled=true; btn.innerHTML='<span class="spinner"></span>';
  const fotoFile = document.getElementById('bombaFotoFile')?.files[0];
  const fd = new FormData();
  fd.append('id',            parseInt(document.getElementById('bomba_id').value)||0);
  fd.append('condominio_id', _detCondId);
  fd.append('posicao',       document.getElementById('bombaPosicao').value||1);
  fd.append('sistema_codigo', document.getElementById('bombaSistema').value||'');
  fd.append('descricao',     document.getElementById('bombaDescricao').value.trim());
  fd.append('marca',         document.getElementById('bombaMarca').value.trim());
  fd.append('modelo',        document.getElementById('bombaModelo').value.trim());
  fd.append('numero_serie',  document.getElementById('bombaNumSerie').value.trim());
  fd.append('potencia_cv',   document.getElementById('bombaPotencia').value||'');
  fd.append('corrente_a',    document.getElementById('bombaCorrente').value||'');
  fd.append('tensao_v',      document.getElementById('bombaTensao').value||'');
  fd.append('ano_fabricacao',document.getElementById('bombaAnoFab').value||'');
  fd.append('data_instalacao',document.getElementById('bombaDataInst').value||'');
  fd.append('obs',           document.getElementById('bombaObs').value.trim());
  if (fotoFile) fd.append('foto', fotoFile);
  const r = await fetch('api/?action=admin_bomba_salvar', {
    method:'POST', credentials:'same-origin',
    headers:{'X-CSRF-Token': _csrfToken}, body: fd
  }).then(res=>res.json()).catch(()=>({}));
  btn.disabled=false; btn.textContent='💾 Salvar';
  if (r.error) { toast(r.error,'err'); return; }
  toast('Bomba salva!','ok'); closeModal('modalBomba'); loadDetBombas();
}

async function excluirBomba(id) {
  if (!confirm('Excluir este registro de bomba?')) return;
  const r = await post('admin_bomba_excluir', {id});
  if (r.error) toast(r.error,'err'); else { toast('Excluído','ok'); loadDetBombas(); }
}

function abrirRelatorioContrato(condId) {
  window.open('relatorio_contrato.php?id=' + condId, '_blank');
}

// ── A7: Calendário de Vencimentos ────────────────────────────────────────────
async function loadCalendarioVenc() {
  const el = document.getElementById('calendarioVencContent');
  el.innerHTML = '<div class="empty"><span class="spinner"></span> Carregando...</div>';
  const d = await api('admin_calendario_vencimentos');
  if (d.error) { el.innerHTML = `<div class="empty">❌ ${esc(d.error)}</div>`; return; }
  const items = d.eventos || [];
  if (!items.length) { el.innerHTML = '<div style="font-size:.8rem;color:var(--txt3);padding:.5rem 0">Nenhum vencimento nos próximos 90 dias.</div>'; return; }
  const fmtDt = s => s ? s.substring(0,10).split('-').reverse().join('/') : '—';
  const typeColor = {contrato:'var(--cyan)', manutencao:'#ffa500', cobranca:'var(--green)'};
  const typeLabel = {contrato:'Contrato', manutencao:'Manutenção', cobranca:'Cobrança'};
  el.innerHTML = '<div style="display:flex;flex-direction:column;gap:.4rem">' +
    items.map(i => {
      const cor = typeColor[i.tipo] || 'var(--txt2)';
      const diasRestantes = Math.round((new Date(i.data) - new Date()) / 86400000);
      const urgBg = diasRestantes <= 7 ? 'rgba(255,60,60,.08)' : diasRestantes <= 30 ? 'rgba(255,170,0,.06)' : 'transparent';
      return `<div style="display:flex;align-items:center;gap:.8rem;padding:.5rem .7rem;border-radius:7px;border:1px solid var(--rim);background:${urgBg}">
        <span style="font-size:.65rem;font-weight:700;padding:.15rem .45rem;border-radius:10px;background:${cor}22;color:${cor};white-space:nowrap">${typeLabel[i.tipo]||i.tipo}</span>
        <div style="flex:1;min-width:0">
          <div style="font-size:.82rem;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">${esc(i.descricao)}</div>
          ${i.condominio ? `<div style="font-size:.7rem;color:var(--txt3)">${esc(i.condominio)}</div>` : ''}
        </div>
        <div style="text-align:right;white-space:nowrap">
          <div style="font-size:.8rem;font-family:'JetBrains Mono',monospace;color:${diasRestantes<=7?'var(--red)':diasRestantes<=30?'#ffa500':'var(--txt2)'}">${fmtDt(i.data)}</div>
          <div style="font-size:.68rem;color:var(--txt3)">${diasRestantes <= 0 ? '⚠️ Vencido' : diasRestantes === 1 ? 'Amanhã' : `${diasRestantes} dias`}</div>
        </div>
      </div>`;
    }).join('') + '</div>';
}

// ── A11: Reajuste em Lote ────────────────────────────────────────────────────
let _reajusteIds = [];

async function previewReajuste() {
  const perc = parseFloat(document.getElementById('reajustePerc').value);
  if (isNaN(perc)) return toast('Informe o percentual', 'err');
  const ids = _reajusteIds;
  if (!ids.length) return toast('Nenhum condomínio selecionado', 'err');
  const d = await post('admin_reajuste_preview', { percentual: perc, ids });
  if (d.error) return toast(d.error, 'err');
  const items = d.preview || [];
  const fmtV = v => 'R$ ' + parseFloat(v||0).toFixed(2).replace('.',',');
  const el = document.getElementById('reajustePreviewResult');
  el.style.display = '';
  el.innerHTML = `<div style="font-weight:700;margin-bottom:.6rem">Preview — ${perc >= 0 ? '+' : ''}${perc}%</div>` +
    '<table style="width:100%;border-collapse:collapse">' +
    '<thead><tr><th style="text-align:left;padding:.3rem .5rem;font-size:.72rem;color:var(--txt3)">Condomínio</th><th style="text-align:right;padding:.3rem .5rem;font-size:.72rem;color:var(--txt3)">Atual</th><th style="text-align:right;padding:.3rem .5rem;font-size:.72rem;color:var(--txt3)">Novo</th><th style="text-align:right;padding:.3rem .5rem;font-size:.72rem;color:var(--txt3)">Δ</th></tr></thead>' +
    '<tbody>' + items.map(it => `<tr>
      <td style="padding:.3rem .5rem;font-size:.8rem">${esc(it.nome)}</td>
      <td style="padding:.3rem .5rem;font-size:.8rem;text-align:right;color:var(--txt3)">${fmtV(it.mensalidade_atual)}</td>
      <td style="padding:.3rem .5rem;font-size:.8rem;text-align:right;color:var(--cyan)">${fmtV(it.mensalidade_nova)}</td>
      <td style="padding:.3rem .5rem;font-size:.8rem;text-align:right;color:${it.delta>=0?'var(--green)':'var(--red)'}">+${fmtV(it.delta)}</td>
    </tr>`).join('') + '</tbody></table>';
  document.getElementById('btnAplicarReajuste').disabled = false;
}

async function aplicarReajuste() {
  const perc = parseFloat(document.getElementById('reajustePerc').value);
  if (isNaN(perc)) return toast('Informe o percentual', 'err');
  const ids = _reajusteIds;
  if (!ids.length) return toast('Nenhum condomínio selecionado', 'err');
  if (!confirm(`Aplicar reajuste de ${perc}% em ${ids.length} condomínio(s)?\n\nEsta ação não pode ser desfeita.`)) return;
  const btn = document.getElementById('btnAplicarReajuste');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post('admin_reajuste_aplicar', { percentual: perc, ids });
  btn.disabled = false; btn.textContent = '✅ Aplicar';
  if (r.ok) {
    toast(`Reajuste aplicado em ${r.atualizados} condomínio(s)!`, 'ok');
    document.getElementById('reajustePreviewResult').style.display = 'none';
    loadContratos();
  } else toast(r.error || 'Erro ao aplicar', 'err');
}

function _renderReaujusteCheckboxes(lista) {
  _reajusteIds = lista.filter(c => c.mensalidade > 0).map(c => c.id);
  const el = document.getElementById('reajusteListaContratos');
  if (!lista.length) { el.innerHTML = '<span style="color:var(--txt3)">Nenhum condomínio cadastrado.</span>'; return; }
  const comMens = lista.filter(c => c.mensalidade > 0);
  const semMens = lista.filter(c => !c.mensalidade || c.mensalidade <= 0);
  el.innerHTML = `<label style="display:flex;align-items:center;gap:.4rem;font-size:.8rem;margin-bottom:.5rem;cursor:pointer">
    <input type="checkbox" id="reajusteTodos" checked style="accent-color:var(--cyan)" onchange="_toggleTodosReajuste(this.checked)">
    <strong>Selecionar todos</strong> (${comMens.length} com mensalidade definida)
  </label>` +
  '<div style="display:flex;flex-wrap:wrap;gap:.4rem">' +
  comMens.map(c => `<label style="display:flex;align-items:center;gap:.3rem;font-size:.77rem;background:var(--bg3);border:1px solid var(--rim);border-radius:6px;padding:.25rem .5rem;cursor:pointer">
    <input type="checkbox" class="reajuste-chk" value="${c.id}" checked style="accent-color:var(--cyan)" onchange="_syncReajusteIds()">
    ${esc(c.nome)}
  </label>`).join('') +
  (semMens.length ? `<span style="font-size:.7rem;color:var(--txt3);align-self:center">(${semMens.length} sem mensalidade — ignorados)</span>` : '') +
  '</div>';
}

function _toggleTodosReajuste(v) {
  document.querySelectorAll('.reajuste-chk').forEach(cb => cb.checked = v);
  _syncReajusteIds();
}

function _syncReajusteIds() {
  _reajusteIds = [...document.querySelectorAll('.reajuste-chk:checked')].map(cb => +cb.value);
  const total  = document.querySelectorAll('.reajuste-chk').length;
  const todos  = document.getElementById('reajusteTodos');
  if (todos) todos.checked = _reajusteIds.length === total;
  document.getElementById('btnAplicarReajuste').disabled = true;
  document.getElementById('reajustePreviewResult').style.display = 'none';
}

// ── Intercepta switchTab para inicializar ao abrir ──────────────────────────
(function(){
  const orig = window.switchTab;
  window.switchTab = function(n) {
    orig(n);
    if (n === 'historico') { initHistoricoTab(); initHAlertTab(); }
    if (n === 'seguranca') loadBloqueios();
    if (n === 'auditoria') loadAuditoria();
    if (n === 'contratos') { loadContratos(); loadCalendarioVenc(); }
    if (n === 'planos') loadPlanos();
    if (n === 'perfis') loadPerfis();
    if (n === 'manutencao') initTabManutencao();
    if (n === 'chamados') loadChamados();
  };
})();

// ── Histórico Sub-tabs ───────────────────────────────────────────────────────
function switchHTab(t) {
  ['nivel','alertas'].forEach(p => {
    document.getElementById('hPane-' + p).style.display = p === t ? '' : 'none';
    document.getElementById('hTab-'  + p).classList.toggle('active', p === t);
  });
}

// ── Alertas Disparados ───────────────────────────────────────────────────────
let _hAlertInited = false;
let _hAlertData   = [];

function initHAlertTab() {
  if (_hAlertInited) return;
  _hAlertInited = true;
  // Popula select de sistemas a partir do cache global já carregado
  const sel = document.getElementById('hAlertSys');
  const lista = window.sistemasMonitron || [];
  lista.slice().sort((a,b) => (a.local_nome||'').localeCompare(b.local_nome||'')).forEach(s => {
    const opt = document.createElement('option');
    opt.value = s.codigo;
    opt.textContent = (s.local_nome || s.idtexto || s.codigo);
    sel.appendChild(opt);
  });
  // defaults de datas: últimos 30 dias
  const hoje = new Date();
  const ini  = new Date(hoje); ini.setDate(ini.getDate() - 30);
  document.getElementById('hAlertDtFim').value = hoje.toISOString().slice(0,10);
  document.getElementById('hAlertDtIni').value = ini.toISOString().slice(0,10);
}

async function buscarAlertasHistorico() {
  const btn = document.querySelector('[onclick="buscarAlertasHistorico()"]');
  if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>'; }
  const qs = [
    'sistema='  + encodeURIComponent(document.getElementById('hAlertSys').value),
    'tipo='     + encodeURIComponent(document.getElementById('hAlertTipo').value),
    'dt_ini='   + encodeURIComponent(document.getElementById('hAlertDtIni').value),
    'dt_fim='   + encodeURIComponent(document.getElementById('hAlertDtFim').value),
    'nao_visualizados=' + (document.getElementById('hAlertNaoVis').checked ? '1' : ''),
  ].join('&');
  const d = await api('admin_alertas_historico&' + qs);
  if (btn) { btn.disabled = false; btn.textContent = 'Buscar'; }
  if (d.error) return toast(d.error, 'err');
  _hAlertData = d.registros || [];
  renderHAlertKpis(d);
  renderHAlertTable(_hAlertData);
  document.getElementById('btnHAlertCSV').style.display = _hAlertData.length ? '' : 'none';
}

function renderHAlertKpis(d) {
  const kpiEl = document.getElementById('hAlertKpis');
  const TIPO_LABELS = {
    sup_critico:'Sup Crítico', sup_aviso:'Sup Aviso', inf_critico:'Inf Crítico', inf_aviso:'Inf Aviso',
    sup_transbordo:'Sup Transbordo', inf_transbordo:'Inf Transbordo',
    vazamento_noturno:'Vazamento Noturno', consumo_anomalo_diario:'Consumo Anômalo',
    dados_sem_retorno:'Sem Retorno', dados_congelados:'Dados Congelados',
    wan_offline:'WAN Offline',
  };
  const kpis = [
    { label:'Total', val: d.total, color:'var(--cyan)' },
    { label:'Não visualizados', val: d.nao_vis, color: d.nao_vis > 0 ? 'var(--yellow)' : 'var(--txt3)' },
    { label:'Tipo mais frequente', val: TIPO_LABELS[d.top_tipo] || d.top_tipo || '—', color:'var(--txt)' },
    { label:'Sistema mais crítico', val: d.top_sis || '—', color:'var(--txt)', small: true },
  ];
  kpiEl.innerHTML = kpis.map(k => `
    <div class="panel" style="padding:.75rem 1rem">
      <div style="font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--txt3);margin-bottom:.3rem">${k.label}</div>
      <div style="font-size:${k.small?'1rem':'1.35rem'};font-weight:700;color:${k.color}">${k.val}</div>
    </div>`).join('');
}

function _hAlertTipoBadge(tipo) {
  const map = {
    sup_critico:          { label:'Sup Crítico',       bg:'rgba(255,50,50,.18)',    color:'#ff6b6b' },
    sup_aviso:            { label:'Sup Aviso',          bg:'rgba(255,180,0,.18)',    color:'#ffc107' },
    inf_critico:          { label:'Inf Crítico',        bg:'rgba(255,50,50,.18)',    color:'#ff6b6b' },
    inf_aviso:            { label:'Inf Aviso',          bg:'rgba(255,180,0,.18)',    color:'#ffc107' },
    sup_transbordo:       { label:'Transbordo Sup',     bg:'rgba(0,120,255,.18)',    color:'#5bc0ff' },
    inf_transbordo:       { label:'Transbordo Inf',     bg:'rgba(0,120,255,.18)',    color:'#5bc0ff' },
    vazamento_noturno:    { label:'Vazamento Noturno',  bg:'rgba(0,220,180,.15)',    color:'#00dca0' },
    consumo_anomalo_diario:{ label:'Consumo Anômalo',  bg:'rgba(255,130,0,.18)',    color:'#ff9830' },
    dados_sem_retorno:    { label:'Sem Retorno',        bg:'rgba(150,150,150,.18)', color:'#aaa' },
    dados_congelados:     { label:'Dados Congelados',   bg:'rgba(150,150,150,.18)', color:'#aaa' },
    wan_offline:          { label:'WAN Offline',        bg:'rgba(200,50,50,.18)',   color:'#ff5050' },
  };
  // bomba*
  if (tipo.startsWith('bomba') && tipo.endsWith('_falha'))
    return `<span style="display:inline-block;padding:.15rem .5rem;border-radius:5px;font-size:.68rem;font-weight:700;background:rgba(255,50,50,.18);color:#ff6b6b">Bomba Falha</span>`;
  if (tipo.startsWith('bomba') && tipo.endsWith('_surto'))
    return `<span style="display:inline-block;padding:.15rem .5rem;border-radius:5px;font-size:.68rem;font-weight:700;background:rgba(255,130,0,.18);color:#ff9830">Bomba Surto</span>`;
  const m = map[tipo] || { label: tipo, bg:'rgba(100,100,100,.15)', color:'var(--txt2)' };
  return `<span style="display:inline-block;padding:.15rem .5rem;border-radius:5px;font-size:.68rem;font-weight:700;background:${m.bg};color:${m.color}">${m.label}</span>`;
}

function _hAlertValorFmt(tipo, valor) {
  if (valor === null || valor === '') return '—';
  const v = parseFloat(valor);
  if (isNaN(v)) return esc(valor);
  if (tipo.includes('nivel') || tipo.includes('sup') || tipo.includes('inf') || tipo.includes('transbordo'))
    return v.toFixed(1) + '%';
  if (tipo.includes('vazamento') || tipo.includes('consumo'))
    return v.toFixed(1) + ' L/h';
  return v.toFixed(1);
}

function renderHAlertTable(rows) {
  const wrap = document.getElementById('hAlertTable');
  if (!rows.length) {
    wrap.innerHTML = '<div class="empty" style="padding:2.5rem;text-align:center;color:var(--txt3);font-size:.85rem">Nenhum alerta encontrado no período.</div>';
    return;
  }
  const fmt = ts => ts ? ts.replace('T',' ').slice(0,16) : '—';
  wrap.innerHTML = `
    <table style="width:100%;border-collapse:collapse;font-size:.8rem">
      <thead>
        <tr style="border-bottom:1px solid var(--rim)">
          <th style="padding:.5rem .6rem;text-align:left;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--txt3)">Data</th>
          <th style="padding:.5rem .6rem;text-align:left;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--txt3)">Local / Cond.</th>
          <th style="padding:.5rem .6rem;text-align:left;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--txt3)">Tipo</th>
          <th style="padding:.5rem .6rem;text-align:right;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--txt3)">Valor</th>
          <th style="padding:.5rem .6rem;text-align:center;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--txt3)">Notif.</th>
          <th style="padding:.5rem .6rem;text-align:left;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--txt3)">Visualizado</th>
          <th style="padding:.5rem .6rem;text-align:center;font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--txt3)">Chamado</th>
        </tr>
      </thead>
      <tbody>
        ${rows.map((r,i) => `<tr style="border-bottom:1px solid var(--rim);background:${r.visualizado_em?'transparent':'rgba(255,200,0,.04)'}">
          <td style="padding:.45rem .6rem;color:var(--txt3);white-space:nowrap">${fmt(r.criado_em)}</td>
          <td style="padding:.45rem .6rem">
            <div style="font-weight:600;color:var(--txt)">${esc(r.local_nome||'Sis. '+r.sistema_codigo)}</div>
            ${r.condominio_nome ? `<div style="font-size:.7rem;color:var(--txt3)">${esc(r.condominio_nome)}</div>` : ''}
          </td>
          <td style="padding:.45rem .6rem">${_hAlertTipoBadge(r.tipo)}</td>
          <td style="padding:.45rem .6rem;text-align:right;font-weight:600;color:var(--txt)">${_hAlertValorFmt(r.tipo, r.valor)}</td>
          <td style="padding:.45rem .6rem;text-align:center;color:var(--txt3)">${r.notificados||0}</td>
          <td style="padding:.45rem .6rem;color:var(--txt3);font-size:.75rem;white-space:nowrap">${r.visualizado_em ? fmt(r.visualizado_em) : '<span style="color:var(--yellow);font-size:.7rem">Pendente</span>'}</td>
          <td style="padding:.45rem .6rem;text-align:center">${r.chamado_id ? `<span style="font-size:.72rem;color:var(--cyan)">#${r.chamado_id}</span>` : '<span style="color:var(--txt3)">—</span>'}</td>
        </tr>`).join('')}
      </tbody>
    </table>`;
}

async function exportarAlertasCSV() {
  const qs = [
    'sistema='  + encodeURIComponent(document.getElementById('hAlertSys').value),
    'tipo='     + encodeURIComponent(document.getElementById('hAlertTipo').value),
    'dt_ini='   + encodeURIComponent(document.getElementById('hAlertDtIni').value),
    'dt_fim='   + encodeURIComponent(document.getElementById('hAlertDtFim').value),
    'nao_visualizados=' + (document.getElementById('hAlertNaoVis').checked ? '1' : ''),
    'exportar=1',
  ].join('&');
  window.location = 'api/?action=admin_alertas_historico&' + qs;
}

let histTabInited = false;
let histChartNivel = null, histChartVolume = null, histChartHid = null,
    histChartBombas = null, histChartVazao = null, histChartRede = null;
let histRawData = [];

const H_PAD  = v => String(v).padStart(2,'0');
const H_FMT  = d => `${d.getFullYear()}-${H_PAD(d.getMonth()+1)}-${H_PAD(d.getDate())}T${H_PAD(d.getHours())}:${H_PAD(d.getMinutes())}`;

// ── Atalhos de período ───────────────────────────────────────────────────────
function setPeriodo(p) {
  const now = new Date();
  let ini, fim = new Date(now);
  if (p === 'hoje')  { ini = new Date(now); ini.setHours(0,0,0,0); }
  else if (p === 'ontem') {
    ini = new Date(now); ini.setDate(ini.getDate()-1); ini.setHours(0,0,0,0);
    fim = new Date(now); fim.setDate(fim.getDate()-1); fim.setHours(23,59,0,0);
  }
  else if (p === '7dias') { ini = new Date(now); ini.setDate(ini.getDate()-6); ini.setHours(0,0,0,0); }
  else if (p === 'mes')   { ini = new Date(now.getFullYear(), now.getMonth(), 1); }
  document.getElementById('histDtIni').value = H_FMT(ini);
  document.getElementById('histDtFim').value = H_FMT(fim);
}

// ── Resolução automática por duração ────────────────────────────────────────
function autoResolution(diffMs) {
  if (diffMs <= 12 * 3600000)  return 5;
  if (diffMs <= 3  * 86400000) return 15;
  if (diffMs <= 14 * 86400000) return 60;
  return 180;
}

// ── Agrupamento por janela temporal (média das métricas numéricas) ───────────
function groupByTime(raw, resMin) {
  const ms = resMin * 60000;
  const buckets = {};
  raw.forEach(r => {
    const t = Math.floor(new Date(r.data_update).getTime() / ms) * ms;
    if (!buckets[t]) buckets[t] = [];
    buckets[t].push(r);
  });
  return Object.entries(buckets).sort((a,b)=>a[0]-b[0]).map(([ts, group]) => {
    const mid = group[Math.floor(group.length / 2)]; // representante central
    return { ...mid, _ts: parseInt(ts) };
  });
}

// ── Insere null onde gap > 3× resolução (indica dispositivo offline) ─────────
function insertGaps(pts, resMin) {
  const threshold = resMin * 3 * 60000;
  const labels = [], data = { nSup:[], nInf:[], vSup:[], vInf:[], hid:[], vaz1:[], vaz2:[] };
  const pumps = [[],[],[]]; // saídas 0=Bomba1, 1=Bomba2, 2=Bomba3 (índices 3 e 4 = reset eventos, ignorados)
  const entradas = {}; ENTRADAS_IDX.forEach(i => entradas[i] = []);
  const isMulti = pts.length > 0 && ((pts[pts.length-1]._ts - pts[0]._ts) > 86400000);

  pts.forEach((r, i) => {
    if (i > 0 && (r._ts - pts[i-1]._ts) > threshold) {
      // Insere ponto nulo (gap = offline)
      labels.push('');
      Object.keys(data).forEach(k => data[k].push(null));
      pumps.forEach(p => p.push(null));
      ENTRADAS_IDX.forEach(i => entradas[i].push(null));
    }
    const d = new Date(r.data_update);

    labels.push(isMulti
      ? `${H_PAD(d.getDate())}/${H_PAD(d.getMonth()+1)} ${H_PAD(d.getHours())}:${H_PAD(d.getMinutes())}`
      : `${H_PAD(d.getHours())}:${H_PAD(d.getMinutes())}`
    );
    const s = r.status || {};
    data.nSup.push(parseFloat(s.nivelPrcTanqueSuperior  ?? null));
    data.nInf.push(parseFloat(s.nivelPrcTanqueInferior  ?? null));
    data.vSup.push(parseFloat(s.volumeNivelTanqueSuperior ?? null));
    data.vInf.push(parseFloat(s.volumeNivelTanqueInferior ?? null));
    data.hid.push( parseFloat(s.hidrometro1 ?? null));
    data.vaz1.push(parseFloat(s.vazaoLitroDiaH1 ?? null));
    data.vaz2.push(parseFloat(s.vazaoLitroDiaH2 ?? null));
    try {
      const saidas = JSON.parse(s.saidasDigitais || '[0,0,0]');
      for (let p = 0; p < 3; p++) pumps[p].push(saidas[p] ?? 0);
    } catch { for (let p = 0; p < 3; p++) pumps[p].push(null); }
    try {
      const ent = JSON.parse(s.entradasDigitais || '[]');
      ENTRADAS_IDX.forEach(i => entradas[i].push(ent[i] ?? null));
    } catch { ENTRADAS_IDX.forEach(i => entradas[i].push(null)); }
  });
  return { labels, data, pumps, entradas };
}

// ── Detecção de quedas bruscas (drop > 8% consecutivos) ─────────────────────
function detectAnomalias(labels, nSup, nInf) {
  const anomSup = nSup.map(() => null);
  const anomInf = nInf.map(() => null);
  let count = 0;
  for (let i = 1; i < nSup.length; i++) {
    if (nSup[i] !== null && nSup[i-1] !== null && (nSup[i-1] - nSup[i]) >= 8) {
      anomSup[i] = nSup[i]; count++;
    }
    if (nInf[i] !== null && nInf[i-1] !== null && (nInf[i-1] - nInf[i]) >= 8) {
      anomInf[i] = nInf[i]; count++;
    }
  }
  return { anomSup, anomInf, count };
}

// ── Inicialização da tab ─────────────────────────────────────────────────────
function initHistoricoTab() {
  if (histTabInited) return;
  histTabInited = true;

  const sel = document.getElementById('histSysSelect');
  const ativos = sistemasMonitron.filter(s => s.ativo !== false);
  sel.innerHTML = '<option value="">— Selecione —</option>'
    + ativos.map(s => `<option value="${s.codigo}">${s.local_nome ? esc(s.local_nome)+' — ' : ''}${esc(s.idtexto)}</option>`).join('');

  setPeriodo('hoje');

  const gc = 'rgba(255,255,255,.04)', tc = 'rgba(255,255,255,.25)';
  const base = () => ({
    responsive: true, maintainAspectRatio: false, animation: false,
    spanGaps: false,
    plugins: { legend: { labels: { color: tc, font: { size: 10 }, boxWidth: 12 } } },
    scales: {
      x: { ticks: { color: tc, font: { size: 9, family:'JetBrains Mono' }, maxTicksLimit: 14, maxRotation: 0 }, grid: { color: gc } },
      y: { ticks: { color: tc, font: { size: 9 } }, grid: { color: gc } }
    }
  });

  histChartNivel  = new Chart(document.getElementById('histChartNivel'),  { type:'line', data:{labels:[],datasets:[]}, options: base() });
  histChartVolume = new Chart(document.getElementById('histChartVolume'), { type:'line', data:{labels:[],datasets:[]}, options: base() });
  histChartHid    = new Chart(document.getElementById('histChartHid'),    { type:'line', data:{labels:[],datasets:[]}, options: base() });
  histChartBombas = new Chart(document.getElementById('histChartBombas'), { type:'line', data:{labels:[],datasets:[]}, options: (() => {
    const o = base();
    o.scales.y = { ...o.scales.y, min: -0.1, max: 1.1, ticks: { ...o.scales.y.ticks, callback: v => v === 1 ? 'Ligada' : v === 0 ? 'Deslig.' : '', stepSize: 1 } };
    return o;
  })() });
  histChartVazao  = new Chart(document.getElementById('histChartVazao'),  { type:'line', data:{labels:[],datasets:[]}, options: base() });
  histChartRede   = new Chart(document.getElementById('histChartRede'),   { type:'line', data:{labels:[],datasets:[]}, options: (() => {
    const o = base();
    o.scales.yLat = { type:'linear', position:'left',  ticks:{ color:tc, font:{size:9}, callback: v => v+'ms' }, grid:{ color:gc }, title:{ display:true, text:'Latência', color:tc, font:{size:9} } };
    o.scales.yWan = { type:'linear', position:'right', min:-0.1, max:1.1, ticks:{ color:tc, font:{size:9}, callback: v => v===1?'UP':v===0?'DOWN':'', stepSize:1 }, grid:{ drawOnChartArea:false } };
    delete o.scales.y;
    return o;
  })() });
}

// ── Busca e renderização ─────────────────────────────────────────────────────
async function buscarHistorico() {
  const codigo = document.getElementById('histSysSelect').value;
  const dtini  = document.getElementById('histDtIni').value;
  const dtfim  = document.getElementById('histDtFim').value;
  if (!codigo || !dtini || !dtfim) { toast('Preencha sistema e período.','error'); return; }

  const btn = document.getElementById('btnBuscarHist');
  const diffMs  = new Date(dtfim) - new Date(dtini);
  const diffH   = diffMs / 3600000;
  const selRes  = document.getElementById('histResolucao').value;
  const resMin  = selRes === 'auto' ? autoResolution(diffMs) : parseInt(selRes);

  // Limite máximo de 3 meses
  const diffDias = diffMs / 86400000;
  if (diffDias > 92) {
    toast('Período máximo permitido é 3 meses (92 dias).', 'error');
    return;
  }

  // Aviso para períodos longos
  if (diffH > 48) {
    const ok = confirm(`Período de ${Math.round(diffDias)} dias com resolução ${resMin}min pode demorar alguns segundos.\n\nContinuar?`);
    if (!ok) return;
  }

  btn.disabled = true;
  btn.innerHTML = diffH > 12
    ? '<span class="spinner"></span> Buscando...'
    : '<span class="spinner"></span>';
  document.getElementById('histInfo').textContent = diffH > 12 ? 'Aguarde, baixando dados...' : '—';

  try {
    const payload = { codigo: parseInt(codigo), dtini: dtini+':00', dtfim: dtfim+':59', resolucao: resMin };
    const hdrs    = { 'Content-Type': 'application/json', 'X-CSRF-Token': _csrfToken };

    const [res, redeRes] = await Promise.all([
      fetch('api/?action=nivel_historico', { method:'POST', credentials:'include', headers:hdrs, body:JSON.stringify(payload) }),
      fetch('api/?action=rede_historico',  { method:'POST', credentials:'include', headers:hdrs, body:JSON.stringify(payload) }).catch(() => null),
    ]);
    const json     = await res.json();
    const redeJson = redeRes ? await redeRes.json().catch(() => null) : null;
    if (!res.ok) { toast(`Erro ${res.status} ao buscar histórico.`, 'error'); return; }
    histRawData = json.data ?? [];

    if (!histRawData.length) { toast('Nenhum dado no período.','error'); return; }

    // resMin e diffMs já calculados antes do fetch
    // Server-side já filtrou pela resolução; groupByTime apenas organiza timestamps
    const pts = groupByTime(histRawData, resMin);
    const cacheInfo = json._cache ?? {};
    const cacheTag  = cacheInfo.hit
      ? `<span style="color:#00e676;font-weight:700">● cache</span> · ${(cacheInfo.criado_em||'').substring(0,16).replace('T',' ')}`
      : `<span style="color:#ffd600;font-weight:700">● ao vivo</span> · ${cacheInfo.registros??0} brutos`;
    document.getElementById('histInfo').innerHTML =
      `${pts.length} pts (${resMin}min) · ${cacheTag}`;

    const { labels, data, pumps, entradas } = insertGaps(pts, resMin);
    const { nSup, nInf, vSup, vInf, hid, vaz1, vaz2 } = data;

    // ── Anomalias ──
    const { anomSup, anomInf, count: nAnom } = detectAnomalias(labels, nSup, nInf);
    const badge = document.getElementById('histAnomaliasBadge');
    if (nAnom > 0) {
      badge.textContent = `⚠ ${nAnom} queda${nAnom>1?'s':''} brusca${nAnom>1?'s':''}`;
      badge.style.display = 'inline';
    } else {
      badge.style.display = 'none';
    }

    // ── Gráfico Nível % ──
    histChartNivel.data.labels = labels;
    histChartNivel.data.datasets = [
      { label:'Superior (%)', data:nSup, borderColor:'#00cfff', backgroundColor:'rgba(0,207,255,.07)', borderWidth:1.5, pointRadius:0, tension:0.3, fill:true },
      { label:'Inferior (%)', data:nInf, borderColor:'#2473d9', backgroundColor:'rgba(36,115,217,.07)', borderWidth:1.5, pointRadius:0, tension:0.3, fill:true },
      { label:'Queda Sup.',   data:anomSup, borderColor:'transparent', backgroundColor:'transparent', pointRadius:5, pointBackgroundColor:'#ff4444', pointBorderColor:'#ff4444', showLine:false },
      { label:'Queda Inf.',   data:anomInf, borderColor:'transparent', backgroundColor:'transparent', pointRadius:5, pointBackgroundColor:'#ffaa00', pointBorderColor:'#ffaa00', showLine:false },
    ];
    histChartNivel.options.scales.y.min = 0;
    histChartNivel.options.scales.y.max = 100;
    histChartNivel.update();

    // ── Gráfico Volume ──
    histChartVolume.data.labels = labels;
    histChartVolume.data.datasets = [
      { label:'Vol. Superior (L)', data:vSup, borderColor:'#00cfff', backgroundColor:'rgba(0,207,255,.05)', borderWidth:1.5, pointRadius:0, tension:0.3 },
      { label:'Vol. Inferior (L)', data:vInf, borderColor:'#2473d9', backgroundColor:'rgba(36,115,217,.05)', borderWidth:1.5, pointRadius:0, tension:0.3 },
    ];
    histChartVolume.update();

    // ── Gráfico Hidrômetro ──
    histChartHid.data.labels = labels;
    histChartHid.data.datasets = [
      { label:'Hidrômetro 1 (L)', data:hid, borderColor:'#00e676', backgroundColor:'rgba(0,230,118,.05)', borderWidth:1.5, pointRadius:0, tension:0.3 },
    ];
    histChartHid.update();

    // ── Gráfico Bombas (linhas degrau) ──
    const pumpColors  = ['#00cfff','#ffd600','#00e676'];
    const pumpLabels  = ['Bomba 1','Bomba 2','Bomba 3'];
    const activePumps = pumps.map((p,i) => ({ data:p, idx:i })).filter(({ data }) => data.some(v => v === 1));
    histChartBombas.data.labels = labels;
    histChartBombas.data.datasets = activePumps.map(({ data:d, idx }) => ({
      label: pumpLabels[idx],
      data: d,
      borderColor: pumpColors[idx],
      backgroundColor: 'transparent',
      borderWidth: 2,
      pointRadius: 0,
      stepped: 'before',
      tension: 0,
    }));
    histChartBombas.update();
    document.getElementById('histChartBombasPanel').style.display = activePumps.length ? 'block' : 'none';

    // ── Gráfico Vazão ──
    const temVaz = vaz1.some(v => v !== null && v > 0);
    histChartVazao.data.labels = labels;
    histChartVazao.data.datasets = [
      { label:'Vazão H1 (L/dia)', data:vaz1, borderColor:'#a78bfa', backgroundColor:'rgba(167,139,250,.05)', borderWidth:1.5, pointRadius:0, tension:0.3 },
      { label:'Vazão H2 (L/dia)', data:vaz2, borderColor:'#fb923c', backgroundColor:'rgba(251,146,60,.05)',  borderWidth:1.5, pointRadius:0, tension:0.3 },
    ];
    histChartVazao.update();
    document.getElementById('histChartVazaoPanel').style.display = temVaz ? 'block' : 'none';

    // ── Gráfico Rede + marcadores no histChartNivel ──────────────────────────
    const temRede = redeJson && !redeJson.sem_dispositivo && !redeJson.sem_dados;
    if (temRede) {
      const rs      = redeJson.series;
      const rLabels = rs.map(r => r.ts.substring(11,16));
      const rLat    = rs.map(r => r.lat  !== null ? parseFloat(r.lat) : null);
      const rWan    = rs.map(r => r.wan  !== null ? parseInt(r.wan)   : null);
      histChartRede.data.labels   = rLabels;
      histChartRede.data.datasets = [
        { label:'Latência (ms)', data:rLat, borderColor:'#ffd600', backgroundColor:'rgba(255,214,0,.05)',   borderWidth:1.5, pointRadius:0, tension:0.3, yAxisID:'yLat', spanGaps:true },
        { label:'WAN Status',   data:rWan, borderColor:'#00e676', backgroundColor:'rgba(0,230,118,.12)',   borderWidth:2,   pointRadius:0, stepped:'before', fill:true, yAxisID:'yWan', spanGaps:true },
      ];
      histChartRede.update();
      const rb = document.getElementById('histRedeBadge');
      const nq = redeJson.resumo.quedas;
      if (nq > 0) { rb.textContent = `${nq} queda${nq>1?'s':''} de internet`; rb.style.display='inline'; }
      else rb.style.display = 'none';
      document.getElementById('histChartRedePanel').style.display = 'block';
      // Marcadores de queda no gráfico de nível
      const internetDown = labels.map(lbl =>
        redeJson.quedas_periodos.some(q => lbl >= q.inicio.substring(11,16) && lbl <= q.fim.substring(11,16)) ? 50 : null
      );
      if (internetDown.some(v => v !== null)) {
        histChartNivel.data.datasets.push({ label:'🌐 Internet OFF', data:internetDown, borderColor:'transparent', backgroundColor:'rgba(255,68,68,.18)', fill:true, pointRadius:0, tension:0, order:10 });
        histChartNivel.update();
      }
    } else {
      document.getElementById('histChartRedePanel').style.display = 'none';
    }

    // ── KPIs ──
    const valid  = arr => arr.filter(v => v !== null);
    const avg    = arr => { const v = valid(arr); return v.length ? (v.reduce((a,b)=>a+b,0)/v.length).toFixed(1) : '—'; };
    const minV   = arr => { const v = valid(arr); return v.length ? Math.min(...v) : '—'; };
    const maxV   = arr => { const v = valid(arr); return v.length ? Math.max(...v) : '—'; };
    // Início/Fim = primeiro/último valor válido (cronológico), não min/max
    const hidValidos = hid.filter(v => v !== null && v > 0);
    const hidInicio = hidValidos.length ? hidValidos[0] : '—';
    const hidFim    = hidValidos.length ? hidValidos[hidValidos.length - 1] : '—';
    // Consumo = soma de incrementos positivos (ignora resets do medidor)
    let consumoTotal = 0;
    for (let i = 1; i < hidValidos.length; i++) {
      const diff = hidValidos[i] - hidValidos[i - 1];
      if (diff > 0) consumoTotal += diff;
    }
    const consumo = hidValidos.length > 1 ? consumoTotal.toFixed(2) : '—';

    // Tempo de bomba ligada (soma de pontos com estado 1 × resolução)
    const minBomba = pumps.map((p, i) => {
      const on = p.filter(v => v === 1).length;
      return { idx: i, mins: on * resMin };
    }).filter(b => b.mins > 0);

    const kpis = [
      { label:'Nível Sup. Médio', val: avg(nSup)+'%',          color:'#00cfff' },
      { label:'Nível Sup. Mín.',  val: minV(nSup)+'%',          color:'#00cfff' },
      { label:'Nível Sup. Máx.',  val: maxV(nSup)+'%',          color:'#00cfff' },
      { label:'Nível Inf. Médio', val: avg(nInf)+'%',          color:'#2473d9' },
      { label:'Nível Inf. Mín.',  val: minV(nInf)+'%',          color:'#2473d9' },
      { label:'Nível Inf. Máx.',  val: maxV(nInf)+'%',          color:'#2473d9' },
      { label:'Hidrômetro Início',val: hidInicio !== '—' ? hidInicio.toLocaleString('pt-BR',{maximumFractionDigits:0})+' L' : '—', color:'#00e676' },
      { label:'Hidrômetro Fim',   val: hidFim    !== '—' ? hidFim.toLocaleString('pt-BR',{maximumFractionDigits:0})+' L' : '—', color:'#00e676' },
      { label:'Consumo Período',  val: consumo !== '—' ? parseFloat(consumo).toLocaleString('pt-BR',{maximumFractionDigits:0})+' L' : '—', color:'#ffd600' },
      ...minBomba.map(b => ({
        label: `${pumpLabels[b.idx]} Ligada`,
        val: b.mins >= 60 ? `${Math.floor(b.mins/60)}h${b.mins%60?` ${b.mins%60}min`:''}` : `${b.mins}min`,
        color: pumpColors[b.idx]
      })),
      ...(temRede ? (() => {
        const r = redeJson.resumo;
        const dp = r.disponibilidade_pct;
        const dpColor = dp === null ? 'var(--txt3)' : dp >= 99 ? '#00e676' : dp >= 95 ? '#ffd600' : '#ff4444';
        const fmtM = m => m >= 60 ? `${Math.floor(m/60)}h${m%60?` ${m%60}min`:''}` : `${m}min`;
        return [
          { label:'🌐 Disponibilidade', val: dp !== null ? dp+'%' : '—', color: dpColor,
            sub: r.offline_min > 0 ? fmtM(r.offline_min)+' offline' : 'Sem quedas' },
          { label:'Quedas Internet',    val: String(r.quedas),  color: r.quedas > 0 ? '#ff4444' : '#00e676' },
          { label:'Latência Média',     val: r.latencia_media_ms !== null ? r.latencia_media_ms+' ms' : '—', color:'#ffd600' },
        ];
      })() : []),
    ];

    const kpiEl = document.getElementById('histKpis');
    kpiEl.style.display = 'grid';
    kpiEl.innerHTML = kpis.map(k => `
      <div style="background:var(--bg2);border:1px solid var(--rim2);border-radius:8px;padding:.65rem .9rem">
        <div style="font-size:.59rem;text-transform:uppercase;letter-spacing:.07em;color:var(--txt3);margin-bottom:.25rem">${k.label}</div>
        <div style="font-size:1.05rem;font-weight:800;color:${k.color};font-family:'JetBrains Mono',monospace">${k.val}</div>
        ${k.sub ? `<div style="font-size:.58rem;color:var(--txt3);margin-top:.1rem">${k.sub}</div>` : ''}
      </div>`).join('');

    ['histChartPanel','histChartVol','histChartHidPanel'].forEach(id => document.getElementById(id).style.display = 'block');
    document.getElementById('histEmpty').style.display = 'none';
    document.getElementById('btnExportCSV').style.display = 'inline-flex';

    // ── Painel Entradas Digitais ──
    const grupoColors = { sistema:'#a78bfa', bomba1:'#00cfff', bomba2:'#ffd600', bomba3:'#00e676', nivel:'#2473d9' };
    const grupoNomes  = { sistema:'Sistema', bomba1:'Bomba 1', bomba2:'Bomba 2', bomba3:'Bomba 3', nivel:'Nível' };
    const fmtMinEnt = m => m >= 60 ? `${Math.floor(m/60)}h${m%60 ? ` ${m%60}m` : ''}` : `${m}min`;
    // Agrupa por grupo
    const grupos = {};
    ENTRADAS_IDX.forEach(i => {
      const g = ENTRADAS_MAP[i].grupo;
      if (!grupos[g]) grupos[g] = [];
      grupos[g].push(i);
    });
    const entEl = document.getElementById('histEntradasGrid');
    entEl.innerHTML = Object.entries(grupos).map(([g, idxs]) => `
      <div style="margin-bottom:.9rem">
        <div style="font-size:.62rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:${grupoColors[g]};margin-bottom:.45rem">${grupoNomes[g]}</div>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:.4rem">
          ${idxs.map(i => {
            const cfg = ENTRADAS_MAP[i];
            const arr = (entradas[i] ?? []).filter(v => v !== null);
            if (!arr.length) return '';
            const minsOn  = arr.filter(v => v === 1).length * resMin;
            const minsOff = arr.filter(v => v === 0).length * resMin;
            const pctOn   = Math.round(arr.filter(v => v === 1).length / arr.length * 100);
            const fw = cfg.fault_when;
            const hasFault = fw !== null && fw !== undefined && arr.some(v => v === fw);
            let count = 0;
            for (let x = 1; x < arr.length; x++) if (arr[x] !== arr[x-1]) count++;
            const varBadge = count > 0 ? `<span style="font-size:.52rem;background:rgba(255,214,0,.15);color:#ffd600;border-radius:3px;padding:1px 4px;margin-left:4px">${count}×</span>` : '';
            const color = hasFault ? '#f0445a' : minsOn > 0 ? '#00e676' : 'var(--txt3)';
            const valTxt = minsOn > 0 ? fmtMinEnt(minsOn) : '0min';
            const subLbl = `${pctOn}% — ${minsOn > 0 ? (cfg.label1 || 'Ativo') : (cfg.label0 || 'Inativo')}`;
            return `<div style="background:var(--bg2);border:1px solid rgba(255,255,255,.07);border-radius:7px;padding:.55rem .75rem${hasFault?';border-color:rgba(240,68,90,.35)':''}">
              <div style="font-size:.58rem;text-transform:uppercase;letter-spacing:.06em;color:var(--txt3);margin-bottom:.2rem">${cfg.label}${varBadge}</div>
              <div style="font-size:1rem;font-weight:800;font-family:'JetBrains Mono',monospace;color:${color}">${valTxt}</div>
              <div style="font-size:.58rem;color:var(--txt3);margin-top:.15rem">${subLbl}</div>
            </div>`;
          }).join('')}
        </div>
      </div>`).join('');
    document.getElementById('histEntradasPanel').style.display = 'block';

  } catch(e) {
    toast('Erro ao buscar histórico.','error');
    console.error(e);
  } finally {
    btn.disabled = false; btn.innerHTML = 'Buscar';
  }
}

// ── Exportar CSV ─────────────────────────────────────────────────────────────
function exportCSV() {
  if (!histRawData.length) return;
  const headers = ['data_update','nivel_sup_pct','nivel_inf_pct','vol_sup_l','vol_inf_l',
                   'hidrometro1_L','hidrometro2_L','vazao_h1_l_dia','vazao_h2_l_dia',
                   'bomba1','bomba2','bomba3',
                   ...ENTRADAS_IDX.map(i => ENTRADAS_MAP[i].label.toLowerCase().replace(/\s/g,'_').replace(/[^a-z0-9_]/g,''))];
  const rows = histRawData.map(r => {
    const s = r.status || {};
    let saidas = [];
    try { saidas = JSON.parse(s.saidasDigitais || '[]'); } catch {}
    return [
      r.data_update,
      s.nivelPrcTanqueSuperior  ?? '',
      s.nivelPrcTanqueInferior  ?? '',
      s.volumeNivelTanqueSuperior ?? '',
      s.volumeNivelTanqueInferior ?? '',
      s.hidrometro1 ?? '',
      s.hidrometro2 ?? '',
      s.vazaoLitroDiaH1 ?? '',
      s.vazaoLitroDiaH2 ?? '',
      ...[0,1,2].map(i => saidas[i] ?? ''),
      ...(() => { let ent=[]; try{ent=JSON.parse(s.entradasDigitais||'[]');}catch{} return ENTRADAS_IDX.map(i=>ent[i]??''); })(),
    ].join(',');
  });
  const csv = '\uFEFF' + [headers.join(','), ...rows].join('\r\n'); // BOM para Excel
  const a = document.createElement('a');
  a.href = URL.createObjectURL(new Blob([csv], {type:'text/csv;charset=utf-8'}));
  const selEl = document.getElementById('histSysSelect');
  const sysNome = selEl.options[selEl.selectedIndex]?.text || 'sistema';
  const dtIni = document.getElementById('histDtIni').value.substring(0,10);
  a.download = `historico_${sysNome.replace(/[^a-z0-9]/gi,'_')}_${dtIni}.csv`;
  a.click();
}

// ── AUDITORIA ────────────────────────────────────────────────────────────────
let _auditOffset = 0;
const _auditLimit = 50;

async function loadAuditoria(offset = 0) {
  _auditOffset = offset;
  const filtro = document.getElementById('auditFiltro')?.value || '';
  const grid   = document.getElementById('auditoriaGrid');
  const nav    = document.getElementById('auditoriaNav');
  if (!grid) return;
  grid.innerHTML = '<div class="empty" style="padding:1.5rem 0">Carregando...</div>';

  const res = await api(`admin_auditoria&limit=${_auditLimit}&offset=${offset}&filtro=${encodeURIComponent(filtro)}`);
  if (!res || res.error) { grid.innerHTML = `<div class="empty">${res?.error || 'Erro'}</div>`; return; }

  const { logs = [], total = 0 } = res;
  if (!logs.length) { grid.innerHTML = '<div class="empty" style="padding:1.5rem 0">Nenhum registro encontrado.</div>'; nav.innerHTML = ''; return; }

  const acoesMap = {
    criar_cliente: '👤 Criar cliente', editar_cliente: '✏️ Editar cliente', excluir_cliente: '🗑️ Excluir cliente',
    salvar_permissoes: '🔑 Permissões', criar_admin: '⭐ Criar admin',
  };

  grid.innerHTML = `<table style="width:100%;border-collapse:collapse;font-size:.78rem">
    <thead><tr style="color:var(--txt3);text-align:left;border-bottom:1px solid var(--rim)">
      <th style="padding:.4rem .6rem;font-weight:600">Data</th>
      <th style="padding:.4rem .6rem;font-weight:600">Admin</th>
      <th style="padding:.4rem .6rem;font-weight:600">Ação</th>
      <th style="padding:.4rem .6rem;font-weight:600">Alvo</th>
      <th style="padding:.4rem .6rem;font-weight:600">IP</th>
    </tr></thead>
    <tbody>
      ${logs.map(l => `<tr style="border-bottom:1px solid rgba(255,255,255,.03)">
        <td style="padding:.38rem .6rem;color:var(--txt3);white-space:nowrap">${l.criado_em?.substring(0,16) || '-'}</td>
        <td style="padding:.38rem .6rem;font-weight:600">${l.admin_nome || '-'}</td>
        <td style="padding:.38rem .6rem">${acoesMap[l.acao] || l.acao}</td>
        <td style="padding:.38rem .6rem;color:var(--txt2)">${l.alvo_nome ? `${l.alvo_nome}${l.alvo_tipo ? ' <span style="color:var(--txt3);font-size:.7rem">('+l.alvo_tipo+')</span>' : ''}` : '-'}</td>
        <td style="padding:.38rem .6rem;color:var(--txt3);font-family:monospace">${l.ip || '-'}</td>
      </tr>`).join('')}
    </tbody>
  </table>`;

  // Paginação
  const pages = Math.ceil(total / _auditLimit);
  const cur   = Math.floor(offset / _auditLimit) + 1;
  nav.innerHTML = `<span>${total} registro${total !== 1 ? 's' : ''}</span>
    ${offset > 0 ? `<button class="btn btn-outline" onclick="loadAuditoria(${offset - _auditLimit})" style="padding:.25rem .6rem;font-size:.72rem">&#8592; Anterior</button>` : ''}
    <span style="margin:0 .3rem">Pág. ${cur}/${pages || 1}</span>
    ${offset + _auditLimit < total ? `<button class="btn btn-outline" onclick="loadAuditoria(${offset + _auditLimit})" style="padding:.25rem .6rem;font-size:.72rem">Próxima &#8594;</button>` : ''}`;
}

// Busca com debounce no filtro
document.addEventListener('DOMContentLoaded', () => {
  const inp = document.getElementById('auditFiltro');
  if (inp) {
    let t;
    inp.addEventListener('input', () => { clearTimeout(t); t = setTimeout(() => loadAuditoria(0), 350); });
  }
});
</script>

<!-- ══════════════════════════════════════════════════════════════════════
     MODAL — Teste de Conectividade
════════════════════════════════════════════════════════════════════════ -->
<div id="modalRedeTeste" style="display:none;position:fixed;inset:0;z-index:1001;background:rgba(0,0,0,.65);backdrop-filter:blur(4px);align-items:center;justify-content:center">
  <div style="background:var(--bg2);border:1px solid var(--rim);border-radius:12px;width:100%;max-width:400px;margin:1rem;overflow:hidden">
    <div style="padding:1rem 1.4rem;border-bottom:1px solid var(--rim);display:flex;justify-content:space-between;align-items:center">
      <div>
        <div style="font-weight:700;font-size:.9rem">🔌 Teste de Conectividade</div>
        <div id="redeTesteNome" style="font-size:.75rem;color:var(--txt3);margin-top:.15rem"></div>
      </div>
      <button onclick="document.getElementById('modalRedeTeste').style.display='none'" style="background:none;border:none;color:var(--txt3);font-size:1.2rem;cursor:pointer">×</button>
    </div>
    <div id="redeTesteBody" style="padding:1rem 1.4rem;min-height:120px"></div>
    <div style="padding:.75rem 1.4rem;border-top:1px solid var(--rim);display:flex;justify-content:flex-end">
      <button class="btn btn-outline" onclick="document.getElementById('modalRedeTeste').style.display='none'">Fechar</button>
    </div>
  </div>
</div>

<!-- ══════════════════════════════════════════════════════════════════════
     MODAL — Cadastro/Edição de Dispositivo de Rede
════════════════════════════════════════════════════════════════════════ -->
<div id="modalRede" style="display:none;position:fixed;inset:0;z-index:1000;background:rgba(0,0,0,.65);backdrop-filter:blur(4px);align-items:center;justify-content:center">
  <div style="background:var(--bg2);border:1px solid var(--rim);border-radius:12px;width:100%;max-width:480px;margin:1rem;overflow:hidden">
    <div style="padding:1.1rem 1.4rem;border-bottom:1px solid var(--rim);display:flex;justify-content:space-between;align-items:center">
      <span style="font-weight:700;font-size:.95rem" id="modalRedeTitulo">Dispositivo de Rede</span>
      <button onclick="closeModalRede()" style="background:none;border:none;color:var(--txt3);font-size:1.2rem;cursor:pointer;line-height:1">×</button>
    </div>
    <div style="padding:1.2rem 1.4rem;display:flex;flex-direction:column;gap:.85rem">
      <input type="hidden" id="redeId">
      <div class="form-group">
        <label>Sistemas vinculados</label>
        <div id="redeSistemasLista" style="max-height:140px;overflow-y:auto;border:1px solid var(--rim);border-radius:7px;padding:.5rem .75rem;background:var(--bg3);display:flex;flex-direction:column;gap:.4rem">
          <span style="color:var(--txt3);font-size:.8rem">Carregando sistemas...</span>
        </div>
      </div>
      <div class="form-group">
        <label>Nome do dispositivo</label>
        <input id="redeNome" type="text" placeholder="Ex: MikroTik Condomínio Villas Boas" class="form-input">
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:.7rem">
        <div class="form-group">
          <label>IP VPN</label>
          <input id="redeIpVpn" type="text" placeholder="10.8.0.x" class="form-input">
        </div>
        <div class="form-group">
          <label>Interface WAN</label>
          <input id="redeWanInterface" type="text" placeholder="ether1" class="form-input">
        </div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:.7rem">
        <div class="form-group">
          <label>Community SNMP</label>
          <input id="redeSnmpCommunity" type="text" placeholder="public" class="form-input">
        </div>
        <div class="form-group">
          <label>Porta SNMP</label>
          <input id="redeSnmpPort" type="number" placeholder="161" class="form-input">
        </div>
      </div>
      <div class="form-group">
        <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer">
          <input id="redeAtivo" type="checkbox" checked> Ativo
        </label>
      </div>
      <!-- Informações de acesso e credenciais do cliente -->
      <details id="redeDetalhesAcesso" style="border:1px solid var(--rim);border-radius:8px;overflow:hidden">
        <summary style="padding:.6rem .85rem;cursor:pointer;font-size:.8rem;font-weight:600;color:var(--txt2);background:var(--bg3);user-select:none">📋 Informações de Acesso do Cliente</summary>
        <div style="padding:.85rem;display:flex;flex-direction:column;gap:.7rem;background:var(--bg3)">
          <div style="font-size:.75rem;color:var(--txt3)">Dados de acesso para suporte e manutenção. Não são usados pelo sistema de monitoramento.</div>
          <!-- Acesso remoto ao Mikrotik -->
          <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--txt3);margin-bottom:-.3rem">Acesso Remoto (Winbox / WebFig)</div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.7rem">
            <div class="form-group" style="margin:0">
              <label>IP de Acesso</label>
              <input id="redeAcessoIp" type="text" placeholder="Ex: 192.168.1.1" class="form-input" autocomplete="off">
            </div>
            <div class="form-group" style="margin:0">
              <label>Porta</label>
              <input id="redeAcessoPorta" type="text" placeholder="8291 / 80" class="form-input">
            </div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.7rem">
            <div class="form-group" style="margin:0">
              <label>Usuário</label>
              <input id="redeAcessoUser" type="text" placeholder="admin" class="form-input" autocomplete="off">
            </div>
            <div class="form-group" style="margin:0">
              <label>Senha</label>
              <input id="redeAcessoPass" type="text" placeholder="••••••••" class="form-input" autocomplete="off">
            </div>
          </div>
          <!-- Rede IoT -->
          <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--txt3);margin-bottom:-.3rem;margin-top:.2rem">Rede IoT (sensores Monitron)</div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.7rem">
            <div class="form-group" style="margin:0">
              <label>SSID</label>
              <input id="redeIotSsid" type="text" placeholder="AquaIOT_IoT" class="form-input">
            </div>
            <div class="form-group" style="margin:0">
              <label>Senha</label>
              <input id="redeIotPass" type="text" placeholder="senha da rede IoT" class="form-input" autocomplete="off">
            </div>
          </div>
          <!-- WiFi -->
          <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--txt3);margin-bottom:-.3rem;margin-top:.2rem">WiFi do Condomínio</div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.7rem">
            <div class="form-group" style="margin:0">
              <label>SSID</label>
              <input id="redeWifiSsid" type="text" placeholder="Nome da rede WiFi" class="form-input">
            </div>
            <div class="form-group" style="margin:0">
              <label>Senha</label>
              <input id="redeWifiPass" type="text" placeholder="senha do WiFi" class="form-input" autocomplete="off">
            </div>
          </div>
          <!-- Observações livres -->
          <div class="form-group" style="margin:0;margin-top:.2rem">
            <label>Observações / Acesso Físico</label>
            <textarea id="redeObsGeral" rows="3" placeholder="Ex: Rack no subsolo sala elétrica, chave com zelador. CPE na cobertura…" class="form-input" style="resize:vertical;font-family:inherit;font-size:.8rem"></textarea>
          </div>
        </div>
      </details>

      <!-- RouterOS REST API credentials (opcional) -->
      <details style="border:1px solid var(--rim);border-radius:8px;overflow:hidden">
        <summary style="padding:.6rem .85rem;cursor:pointer;font-size:.8rem;font-weight:600;color:var(--txt2);background:var(--bg3);user-select:none">🔐 RouterOS REST API — Backup/Restore (opcional)</summary>
        <div style="padding:.85rem;display:flex;flex-direction:column;gap:.7rem;background:var(--bg3)">
          <div style="font-size:.75rem;color:var(--txt3)">Necessário para criar backups via REST API. Utilize um usuário com permissão <em>read</em> (ou <em>write</em> para restauração).</div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.7rem">
            <div class="form-group" style="margin:0">
              <label>Usuário</label>
              <input id="redeRosUser" type="text" placeholder="admin" class="form-input" autocomplete="off">
            </div>
            <div class="form-group" style="margin:0">
              <label>Senha <span id="redeRosPassHint" style="font-size:.7rem;color:var(--txt3);font-weight:400;display:none">(em branco = manter atual)</span></label>
              <input id="redeRosPass" type="password" placeholder="••••••••" class="form-input" autocomplete="new-password">
            </div>
          </div>
          <div class="form-group" style="margin:0;max-width:140px">
            <label>Porta HTTP</label>
            <input id="redeRosPort" type="number" placeholder="80" class="form-input" value="80">
          </div>
        </div>
      </details>
    </div>
    <div style="padding:.9rem 1.4rem;border-top:1px solid var(--rim);display:flex;justify-content:flex-end;gap:.6rem">
      <button class="btn btn-outline" onclick="closeModalRede()">Cancelar</button>
      <button class="btn btn-primary" onclick="salvarDispositivo()">💾 Salvar</button>
    </div>
  </div>
</div>

<!-- Modal: lista de backups do dispositivo -->
<div id="modalBackups" style="display:none;position:fixed;inset:0;z-index:1001;background:rgba(0,0,0,.65);backdrop-filter:blur(4px);align-items:center;justify-content:center">
  <div style="background:var(--bg2);border:1px solid var(--rim);border-radius:12px;width:100%;max-width:600px;margin:1rem;overflow:hidden;display:flex;flex-direction:column;max-height:90vh">
    <div style="padding:1.1rem 1.4rem;border-bottom:1px solid var(--rim);display:flex;justify-content:space-between;align-items:center;flex-shrink:0">
      <div>
        <span style="font-weight:700;font-size:.95rem">💾 Backups</span>
        <span id="bkpDispNome" style="font-size:.8rem;color:var(--txt3);margin-left:.5rem"></span>
      </div>
      <div style="display:flex;gap:.5rem;align-items:center">
        <button id="btnCriarBackup" class="btn btn-primary" style="font-size:.78rem;padding:.3rem .75rem" onclick="criarBackup()">+ Criar backup</button>
        <button onclick="fecharBackups()" style="background:none;border:none;color:var(--txt3);font-size:1.2rem;cursor:pointer;line-height:1">×</button>
      </div>
    </div>
    <div id="bkpBody" style="padding:1rem 1.2rem;overflow-y:auto;flex:1">
      <div style="text-align:center;padding:2rem;color:var(--txt3)">Carregando...</div>
    </div>
  </div>
</div>

<!-- Modal: detalhes de um backup -->
<div id="modalBkpDetalhe" style="display:none;position:fixed;inset:0;z-index:1002;background:rgba(0,0,0,.7);backdrop-filter:blur(4px);align-items:center;justify-content:center">
  <div style="background:var(--bg2);border:1px solid var(--rim);border-radius:12px;width:100%;max-width:700px;margin:1rem;overflow:hidden;display:flex;flex-direction:column;max-height:90vh">
    <div style="padding:1rem 1.4rem;border-bottom:1px solid var(--rim);display:flex;justify-content:space-between;align-items:center;flex-shrink:0">
      <span id="bkpDetalheTitulo" style="font-weight:700;font-size:.9rem">Detalhes do Backup</span>
      <button onclick="document.getElementById('modalBkpDetalhe').style.display='none'" style="background:none;border:none;color:var(--txt3);font-size:1.2rem;cursor:pointer">×</button>
    </div>
    <div id="bkpDetalheBody" style="padding:1rem 1.4rem;overflow-y:auto;flex:1;font-size:.8rem"></div>
  </div>
</div>

<script>
// ══════════════════════════════════════════════════════════════════════
// ABA REDE — Monitoramento MikroTik
// ══════════════════════════════════════════════════════════════════════

let _redeDispositivos = [];
let _redeClientes     = [];
let _redeRefreshTimer = null;
let _redeSistemas     = []; // sistemas disponíveis para vincular

// ── Carrega e renderiza todos os dispositivos ────────────────────────
async function loadRede() {
  const grid = document.getElementById('redeGrid');
  grid.innerHTML = '<div class="empty" style="grid-column:1/-1;padding:2rem 0"><span class="spinner"></span> Carregando...</div>';

  const devRes = await api('rede_dispositivos_listar');
  _redeDispositivos = devRes?.dispositivos ?? [];
  _redeSistemas     = []; // carregado sob demanda ao abrir o modal

  if (!_redeDispositivos.length) {
    grid.innerHTML = '<div class="empty" style="grid-column:1/-1;padding:3rem 0">Nenhum dispositivo cadastrado.<br><small style="color:var(--txt3)">Clique em "+ Adicionar dispositivo" para começar.</small></div>';
    document.getElementById('sbBadgeRede').style.display = 'none';
    return;
  }

  // Busca status em paralelo apenas para dispositivos ativos
  const statusPromises = _redeDispositivos.map(d =>
    d.ativo ? api('rede_status&dispositivo_id=' + d.id).catch(() => null) : Promise.resolve(null)
  );
  const statusList = await Promise.all(statusPromises);

  // Conta offline para badge no sidebar (apenas ativos)
  const offline = statusList.filter(s => s && s.wan_status === 0).length;
  const badge = document.getElementById('sbBadgeRede');
  if (offline > 0) {
    badge.textContent = offline;
    badge.style.display = '';
    badge.style.background = 'var(--red)';
  } else {
    badge.style.display = 'none';
  }

  grid.innerHTML = '';
  _redeDispositivos.forEach((dev, i) => {
    grid.appendChild(renderRedeCard(dev, statusList[i]));
  });
}

// ── Renderiza card de um dispositivo ─────────────────────────────────
function renderRedeCard(dev, st) {
  const inativo  = !dev.ativo;
  const isUp     = !inativo && st?.wan_status === 1;
  const isDown   = !inativo && st?.wan_status === 0;
  const semDado  = !inativo && (!st || st.wan_status === null);

  const corStatus   = inativo ? 'var(--txt3)' : semDado ? 'var(--txt3)' : isUp ? 'var(--green)' : 'var(--red)';
  const textoStatus = inativo ? 'Inativo' : semDado ? 'Sem dados' : isUp ? 'Online' : 'Offline';
  const dot         = inativo ? '○' : semDado ? '○' : isUp ? '●' : '●';

  const cpu   = st?.cpu_pct       != null ? st.cpu_pct + '%'       : '—';
  const ram   = st?.ram_pct       != null ? st.ram_pct + '%'       : '—';
  const lat   = st?.latencia_ms   != null ? st.latencia_ms + ' ms' : '—';
  const temp  = st?.temperatura   != null ? st.temperatura + ' °C' : '—';
  const rx    = st?.banda_rx_kbps != null ? fmtKbps(st.banda_rx_kbps) : '—';
  const tx    = st?.banda_tx_kbps != null ? fmtKbps(st.banda_tx_kbps) : '—';
  const uptime = st?.uptime_formatado ?? '—';
  const atualiz = st?.ultima_atualizacao ? st.ultima_atualizacao.substring(11,16) : '—';

  const sistemasTags = (dev.sistemas || []).map(s =>
    `<span style="background:rgba(0,207,255,.08);border:1px solid rgba(0,207,255,.2);border-radius:4px;padding:.05rem .4rem;font-size:.65rem;color:var(--cyan)">${esc(s.local_nome)}</span>`
  ).join(' ') || '<span style="color:var(--txt3);font-size:.68rem">Sem sistemas vinculados</span>';

  const d = document.createElement('div');
  d.className = 'panel';
  d.style.cssText = 'padding:1rem 1.1rem;border-left:3px solid ' + corStatus + ';position:relative';
  d.innerHTML = `
    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:.75rem">
      <div style="flex:1;min-width:0">
        <div style="font-weight:700;font-size:.88rem">${esc(dev.nome)}</div>
        <div style="font-size:.7rem;color:var(--txt3);margin-top:.15rem">${esc(dev.ip_vpn)}</div>
        <div style="margin-top:.35rem;display:flex;flex-wrap:wrap;gap:.25rem">${sistemasTags}</div>
      </div>
      <div style="display:flex;align-items:center;gap:.4rem">
        <span style="font-size:.72rem;font-weight:700;color:${corStatus}">${dot} ${textoStatus}</span>
        <button onclick="openModalRede(${dev.id})" style="background:none;border:none;color:var(--txt3);cursor:pointer;font-size:.8rem;padding:.2rem .4rem" title="Editar">✏️</button>
        <button onclick="excluirDispositivo(${dev.id},'${esc(dev.nome)}')" style="background:none;border:none;color:var(--txt3);cursor:pointer;font-size:.8rem;padding:.2rem .4rem" title="Excluir">🗑️</button>
      </div>
    </div>
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:.5rem;margin-bottom:.6rem">
      ${redeMetrica('CPU',  cpu,  '#00cfff')}
      ${redeMetrica('RAM',  ram,  '#2473d9')}
      ${redeMetrica('Lat.', lat,  '#ffd600')}
      ${redeMetrica('↓ RX', rx,   '#00e676')}
      ${redeMetrica('↑ TX', tx,   '#00e676')}
      ${redeMetrica('Temp', temp, '#ff8c42')}
    </div>
    <div style="display:flex;justify-content:space-between;align-items:center;border-top:1px solid var(--rim);padding-top:.5rem;margin-top:.25rem">
      <span style="font-size:.68rem;color:var(--txt3)">⏱ Uptime: <strong style="color:var(--txt2)">${uptime}</strong></span>
      <div style="display:flex;align-items:center;gap:.5rem">
        <span style="font-size:.65rem;color:var(--txt3)">Atualizado: ${atualiz}</span>
        <button onclick="testarDispositivo(${dev.id},'${esc(dev.nome)}')"
          style="background:rgba(0,207,255,.1);border:1px solid rgba(0,207,255,.25);border-radius:6px;color:var(--cyan);font-size:.72rem;padding:.2rem .55rem;cursor:pointer;line-height:1.4">
          🔌 Testar
        </button>
        <button onclick="abrirBackups(${dev.id},'${esc(dev.nome)}')"
          style="background:rgba(100,220,100,.08);border:1px solid rgba(100,220,100,.2);border-radius:6px;color:var(--green);font-size:.72rem;padding:.2rem .55rem;cursor:pointer;line-height:1.4">
          💾 Backup
        </button>
      </div>
    </div>
  `;
  return d;
}

function redeMetrica(lbl, val, cor) {
  return `<div style="background:var(--bg);border-radius:6px;padding:.35rem .5rem;text-align:center">
    <div style="font-size:.6rem;color:var(--txt3);text-transform:uppercase;letter-spacing:.05em">${lbl}</div>
    <div style="font-size:.82rem;font-weight:700;color:${cor};margin-top:.1rem">${val}</div>
  </div>`;
}

function fmtKbps(v) {
  if (v >= 1000) return (v / 1000).toFixed(1) + ' Mbps';
  return Math.round(v) + ' Kbps';
}

// ── Modal cadastro/edição ─────────────────────────────────────────────
async function openModalRede(id) {
  const dev = id ? _redeDispositivos.find(d => d.id == id) : null;
  const vinculados = (dev?.sistemas || []).map(s => +s.sistema_codigo);

  document.getElementById('modalRedeTitulo').textContent = id ? 'Editar Dispositivo' : 'Novo Dispositivo';
  document.getElementById('redeId').value            = id || '';
  document.getElementById('redeNome').value          = dev?.nome || '';
  document.getElementById('redeIpVpn').value         = dev?.ip_vpn || '';
  document.getElementById('redeWanInterface').value  = dev?.wan_interface || 'ether1';
  document.getElementById('redeSnmpCommunity').value = dev?.snmp_community || 'public';
  document.getElementById('redeSnmpPort').value      = dev?.snmp_port || 161;
  document.getElementById('redeAtivo').checked       = dev ? !!+dev.ativo : true;
  document.getElementById('redeRosUser').value       = dev?.routeros_user || '';
  document.getElementById('redeRosPass').value       = '';
  document.getElementById('redeRosPort').value       = dev?.routeros_port || 80;
  document.getElementById('redeRosPassHint').style.display = dev ? 'inline' : 'none';

  // Campos de acesso do cliente
  const obs = dev?.observacao || {};
  document.getElementById('redeAcessoIp').value   = obs.acesso_ip    || '';
  document.getElementById('redeAcessoPorta').value= obs.acesso_porta || '';
  document.getElementById('redeAcessoUser').value = obs.acesso_user  || '';
  document.getElementById('redeAcessoPass').value = obs.acesso_pass  || '';
  document.getElementById('redeIotSsid').value    = obs.iot_ssid     || '';
  document.getElementById('redeIotPass').value    = obs.iot_pass     || '';
  document.getElementById('redeWifiSsid').value   = obs.wifi_ssid    || '';
  document.getElementById('redeWifiPass').value   = obs.wifi_pass    || '';
  document.getElementById('redeObsGeral').value   = obs.obs_geral    || '';
  // Abre o painel se já tiver dados preenchidos
  if (Object.values(obs).some(v => v)) document.getElementById('redeDetalhesAcesso').open = true;

  // Abre o modal imediatamente com loading
  document.getElementById('modalRede').style.display = 'flex';
  const lista = document.getElementById('redeSistemasLista');
  lista.innerHTML = '<span style="color:var(--txt3);font-size:.8rem"><span class="spinner"></span> Carregando...</span>';

  // Busca sistemas disponíveis passando o dispositivo atual para liberar os próprios sistemas dele
  const sisRes = await api('rede_sistemas_listar' + (id ? '&dispositivo_id=' + id : ''));
  const disponiveis = sisRes?.sistemas ?? [];

  // Inclui também os sistemas já vinculados a este dispositivo (garantia caso API não retorne)
  const vinculadosObj = (dev?.sistemas || []).map(s => ({
    sistema_codigo: String(s.sistema_codigo),
    local_nome: s.local_nome || '#' + s.sistema_codigo,
  }));
  const dispCodigos = disponiveis.map(s => +s.sistema_codigo);
  const extras = vinculadosObj.filter(s => !dispCodigos.includes(+s.sistema_codigo));
  const todos = [...disponiveis, ...extras];

  if (!todos.length) {
    lista.innerHTML = '<span style="color:var(--txt3);font-size:.8rem">Nenhum sistema disponível</span>';
  } else {
    lista.innerHTML = todos.map(s => {
      const checked = vinculados.includes(+s.sistema_codigo) ? ' checked' : '';
      return `<label style="display:flex;align-items:center;gap:.75rem;cursor:pointer;padding:.35rem .5rem;border-radius:6px;transition:background .15s" onmouseover="this.style.background='rgba(0,207,255,.06)'" onmouseout="this.style.background=''">
        <input type="checkbox" name="redeSistema" value="${s.sistema_codigo}"${checked} style="flex-shrink:0;width:15px;height:15px;cursor:pointer">
        <span style="display:inline-block;background:rgba(0,207,255,.12);color:var(--cyan);border:1px solid rgba(0,207,255,.25);border-radius:5px;padding:1px 7px;font-size:.68rem;font-weight:700;font-family:monospace;flex-shrink:0">#${s.sistema_codigo}</span>
        <span style="flex:1;font-size:.82rem;color:var(--txt1);white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${esc(s.local_nome)}</span>
      </label>`;
    }).join('');
  }
}

function closeModalRede() {
  document.getElementById('modalRede').style.display = 'none';
}

async function salvarDispositivo() {
  const sistemas = [...document.querySelectorAll('input[name="redeSistema"]:checked')]
    .map(el => +el.value);

  const rosPass = document.getElementById('redeRosPass').value;
  const payload = {
    id:             +document.getElementById('redeId').value || 0,
    nome:           document.getElementById('redeNome').value.trim(),
    ip_vpn:         document.getElementById('redeIpVpn').value.trim(),
    wan_interface:  document.getElementById('redeWanInterface').value.trim() || 'ether1',
    snmp_community: document.getElementById('redeSnmpCommunity').value.trim() || 'public',
    snmp_port:      +document.getElementById('redeSnmpPort').value || 161,
    ativo:          document.getElementById('redeAtivo').checked ? 1 : 0,
    routeros_user:  document.getElementById('redeRosUser').value.trim() || null,
    routeros_pass:  rosPass || null,
    routeros_port:  +document.getElementById('redeRosPort').value || 80,
    sistemas,
    observacao: {
      acesso_ip:    document.getElementById('redeAcessoIp').value.trim(),
      acesso_porta: document.getElementById('redeAcessoPorta').value.trim(),
      acesso_user:  document.getElementById('redeAcessoUser').value.trim(),
      acesso_pass:  document.getElementById('redeAcessoPass').value.trim(),
      iot_ssid:     document.getElementById('redeIotSsid').value.trim(),
      iot_pass:     document.getElementById('redeIotPass').value.trim(),
      wifi_ssid:    document.getElementById('redeWifiSsid').value.trim(),
      wifi_pass:    document.getElementById('redeWifiPass').value.trim(),
      obs_geral:    document.getElementById('redeObsGeral').value.trim(),
    },
  };

  if (!payload.nome || !payload.ip_vpn) {
    toast('Preencha nome e IP VPN.', 'error'); return;
  }

  const r = await post('rede_dispositivo_salvar', payload);

  if (r.ok) {
    toast('Dispositivo salvo.', 'success');
    closeModalRede();
    loadRede();
  } else {
    toast(r.error || 'Erro ao salvar.', 'error');
  }
}

async function testarDispositivo(id, nome) {
  // Abre modal de teste
  const modal = document.getElementById('modalRedeTeste');
  modal.style.display = 'flex';
  document.getElementById('redeTesteNome').textContent = nome;
  const body = document.getElementById('redeTesteBody');
  body.innerHTML = '<div style="text-align:center;padding:1.5rem 0"><span class="spinner"></span><div style="margin-top:.75rem;color:var(--txt3);font-size:.82rem">Testando conectividade...</div></div>';

  const r = await api('rede_dispositivo_testar&id=' + id);

  if (r.error && !r.ip_vpn) {
    body.innerHTML = `<div style="color:var(--red);text-align:center;padding:1rem">${esc(r.error)}</div>`;
    return;
  }

  const linha = (lbl, val, ok) => `
    <div style="display:flex;justify-content:space-between;align-items:center;padding:.45rem 0;border-bottom:1px solid var(--rim)">
      <span style="font-size:.82rem;color:var(--txt2)">${lbl}</span>
      <span style="font-size:.82rem;font-weight:700;color:${ok === true ? 'var(--green)' : ok === false ? 'var(--red)' : 'var(--cyan)'}">${val}</span>
    </div>`;

  const uptimeFmt = r.uptime_fmt ?? '—';
  const latFmt    = r.latencia_ms != null ? r.latencia_ms.toFixed(1) + ' ms' : '—';
  const perdaFmt  = r.perda_pct != null ? r.perda_pct + '%' : '—';
  const cpuFmt    = r.cpu_pct != null ? r.cpu_pct + '%' : '—';
  const ifFmt     = r.wan_if_index != null
    ? `${r.wan_interface} (idx ${r.wan_if_index}) — ${r.wan_status === 1 ? 'UP' : r.wan_status === 0 ? 'DOWN' : '?'}`
    : `${r.wan_interface} — índice não encontrado`;
  const wanOk     = r.wan_status === 1 ? true : r.wan_status === 0 ? false : null;

  body.innerHTML = `
    <div style="padding:.25rem 0">
      ${linha('IP VPN', esc(r.ip_vpn), null)}
      ${linha('Ping', r.ping_ok ? latFmt + (r.perda_pct > 0 ? ` · perda ${perdaFmt}` : '') : 'Sem resposta', r.ping_ok)}
      ${linha('SNMP', r.snmp_ok ? '✓ Respondendo' : '✗ Sem resposta', r.snmp_ok)}
      ${linha('Uptime', uptimeFmt, r.snmp_ok ? true : null)}
      ${linha('CPU', cpuFmt, null)}
      ${linha('Interface WAN', ifFmt, wanOk)}
      ${linha('Tempo de teste', r.duracao_ms + ' ms', null)}
    </div>
    <div style="margin-top:.75rem;padding:.5rem .75rem;border-radius:7px;text-align:center;font-size:.82rem;font-weight:700;background:${r.snmp_ok && r.ping_ok ? 'rgba(0,230,118,.1)' : 'rgba(255,68,68,.1)'};color:${r.snmp_ok && r.ping_ok ? 'var(--green)' : 'var(--red)'}">
      ${r.snmp_ok && r.ping_ok ? '✓ Dispositivo acessível e respondendo' : '✗ Falha na comunicação — verifique VPN e SNMP'}
    </div>`;
}

async function excluirDispositivo(id, nome) {
  if (!confirm(`Excluir "${nome}" e todas as métricas associadas?`)) return;
  const r = await post('rede_dispositivo_excluir', { id });
  if (r.ok) { toast('Dispositivo excluído.', 'success'); loadRede(); }
  else toast(r.error || 'Erro ao excluir.', 'error');
}

// ══ Backup / Restore ══════════════════════════════════════════════════

let _bkpDispositivoId   = 0;
let _bkpDispositivoNome = '';

async function abrirBackups(id, nome) {
  _bkpDispositivoId   = id;
  _bkpDispositivoNome = nome;
  document.getElementById('bkpDispNome').textContent = nome;
  document.getElementById('modalBackups').style.display = 'flex';
  await _carregarBackups();
}

function fecharBackups() {
  document.getElementById('modalBackups').style.display = 'none';
}

async function _carregarBackups() {
  const body = document.getElementById('bkpBody');
  body.innerHTML = '<div style="text-align:center;padding:2rem;color:var(--txt3)"><span class="spinner"></span></div>';

  const r = await api('rede_backup_listar&dispositivo_id=' + _bkpDispositivoId);

  if (r.error) {
    body.innerHTML = `<div style="color:var(--red);padding:1rem">${esc(r.error)}</div>`;
    return;
  }

  const bkps = r.backups ?? [];
  if (!bkps.length) {
    body.innerHTML = '<div style="text-align:center;padding:2.5rem;color:var(--txt3)">Nenhum backup criado ainda.<br><small>Clique em "+ Criar backup" para começar.</small></div>';
    return;
  }

  body.innerHTML = bkps.map(b => {
    const tam = b.tamanho_bytes >= 1024
      ? (b.tamanho_bytes / 1024).toFixed(1) + ' KB'
      : b.tamanho_bytes + ' B';
    const data = b.criado_em ? b.criado_em.substring(0, 16) : '—';
    const quem = b.criado_por_nome ? ` · ${esc(b.criado_por_nome)}` : '';
    const obs  = b.observacao ? `<div style="font-size:.72rem;color:var(--txt3);margin-top:.2rem;font-style:italic">${esc(b.observacao)}</div>` : '';
    return `
    <div style="border:1px solid var(--rim);border-radius:8px;padding:.75rem 1rem;margin-bottom:.6rem;background:var(--bg3)">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:.5rem">
        <div style="flex:1;min-width:0">
          <div style="font-size:.82rem;font-weight:600;color:var(--txt1);overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="${esc(b.nome)}">${esc(b.nome)}</div>
          <div style="font-size:.72rem;color:var(--txt3);margin-top:.15rem">${data}${quem} · ${tam}${b.ros_version ? ' · ROS ' + esc(b.ros_version) : ''}</div>
          ${obs}
        </div>
        <div style="display:flex;gap:.35rem;flex-shrink:0">
          <button onclick="verBackup(${b.id},'${esc(b.nome)}')" style="background:rgba(0,207,255,.1);border:1px solid rgba(0,207,255,.25);border-radius:5px;color:var(--cyan);font-size:.7rem;padding:.2rem .5rem;cursor:pointer">🔍 Ver</button>
          <button onclick="restaurarBackupModal(${b.id},'${esc(b.nome)}')" style="background:rgba(255,200,0,.08);border:1px solid rgba(255,200,0,.2);border-radius:5px;color:#ffd600;font-size:.7rem;padding:.2rem .5rem;cursor:pointer">♻️ Restaurar</button>
          <button onclick="excluirBackupRede(${b.id})" style="background:rgba(255,68,68,.08);border:1px solid rgba(255,68,68,.2);border-radius:5px;color:var(--red);font-size:.7rem;padding:.2rem .5rem;cursor:pointer">🗑️</button>
        </div>
      </div>
    </div>`;
  }).join('');
}

async function criarBackup() {
  const btn = document.getElementById('btnCriarBackup');
  btn.disabled = true;
  btn.textContent = '⏳ Aguarde...';

  const r = await post('rede_backup_criar', { id: _bkpDispositivoId });

  btn.disabled = false;
  btn.textContent = '+ Criar backup';

  if (r.ok) {
    let msg = `Backup "${r.nome}" criado com sucesso.`;
    if (r.aviso) msg += '\n⚠️ ' + r.aviso;
    toast(msg, 'success');
    await _carregarBackups();
  } else {
    toast(r.error || 'Erro ao criar backup.', 'error');
  }
}

async function verBackup(id, nome) {
  const modal  = document.getElementById('modalBkpDetalhe');
  const titulo = document.getElementById('bkpDetalheTitulo');
  const body   = document.getElementById('bkpDetalheBody');

  titulo.textContent = '🔍 ' + nome;
  body.innerHTML = '<div style="text-align:center;padding:2rem"><span class="spinner"></span></div>';
  modal.style.display = 'flex';

  const r = await api('rede_backup_ver&id=' + id);

  if (r.error) {
    body.innerHTML = `<div style="color:var(--red)">${esc(r.error)}</div>`;
    return;
  }

  const recursos = r.conteudo?.recursos ?? {};
  const erros    = r.conteudo?.erros    ?? {};
  const versao   = r.conteudo?.versao_ros ?? r.ros_version ?? '—';
  const hostname = r.conteudo?.hostname ?? '—';

  const resumo = `
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:.5rem;margin-bottom:1rem">
      <div style="background:var(--bg3);border-radius:6px;padding:.5rem .75rem">
        <div style="font-size:.65rem;color:var(--txt3)">RouterOS</div>
        <div style="font-weight:700;font-size:.82rem">${esc(versao)}</div>
      </div>
      <div style="background:var(--bg3);border-radius:6px;padding:.5rem .75rem">
        <div style="font-size:.65rem;color:var(--txt3)">Hostname</div>
        <div style="font-weight:700;font-size:.82rem">${esc(hostname)}</div>
      </div>
      <div style="background:var(--bg3);border-radius:6px;padding:.5rem .75rem">
        <div style="font-size:.65rem;color:var(--txt3)">Data</div>
        <div style="font-weight:700;font-size:.82rem">${r.criado_em ? r.criado_em.substring(0,16) : '—'}</div>
      </div>
    </div>`;

  const secKeys = Object.keys(recursos);
  const secList = secKeys.map(k => {
    const val = recursos[k];
    const count = Array.isArray(val) ? val.length + ' itens' : 'OK';
    return `<div style="display:flex;justify-content:space-between;padding:.3rem 0;border-bottom:1px solid var(--rim)">
      <span style="color:var(--txt2)">${esc(k)}</span>
      <span style="color:var(--green);font-size:.78rem">✓ ${count}</span>
    </div>`;
  }).join('');

  const errList = Object.entries(erros).map(([k, v]) =>
    `<div style="display:flex;justify-content:space-between;padding:.3rem 0;border-bottom:1px solid var(--rim)">
      <span style="color:var(--txt2)">${esc(k)}</span>
      <span style="color:var(--red);font-size:.78rem">✗ ${esc(String(v))}</span>
    </div>`
  ).join('');

  body.innerHTML = resumo +
    `<div style="font-size:.75rem;font-weight:700;color:var(--txt3);margin-bottom:.35rem;text-transform:uppercase;letter-spacing:.06em">Recursos coletados</div>` +
    (secList || '<div style="color:var(--txt3);font-size:.8rem">Nenhum recurso</div>') +
    (errList ? `<div style="font-size:.75rem;font-weight:700;color:var(--txt3);margin:1rem 0 .35rem;text-transform:uppercase;letter-spacing:.06em">Recursos com falha</div>${errList}` : '');
}

async function restaurarBackupModal(bkpId, nome) {
  const secoesPermitidas = [
    { id: 'ip_dns',     label: 'DNS',        desc: 'Servidores DNS e configurações' },
    { id: 'snmp',       label: 'SNMP',       desc: 'Configurações SNMP' },
    { id: 'ntp_client', label: 'NTP',        desc: 'Servidor de horário' },
    { id: 'ip_routes',  label: 'Rotas',      desc: 'Rotas estáticas (cuidado!)' },
    { id: 'scheduler',  label: 'Scheduler',  desc: 'Tarefas agendadas' },
  ];

  const checks = secoesPermitidas.map(s =>
    `<label style="display:flex;align-items:flex-start;gap:.6rem;padding:.35rem 0;cursor:pointer;border-bottom:1px solid var(--rim)">
      <input type="checkbox" name="bkpRestSecao" value="${s.id}" style="margin-top:.2rem">
      <div>
        <div style="font-size:.82rem;font-weight:600">${s.label}</div>
        <div style="font-size:.72rem;color:var(--txt3)">${s.desc}</div>
      </div>
    </label>`
  ).join('');

  const modal  = document.getElementById('modalBkpDetalhe');
  const titulo = document.getElementById('bkpDetalheTitulo');
  const body   = document.getElementById('bkpDetalheBody');

  titulo.textContent = '♻️ Restaurar: ' + nome;
  modal.style.display = 'flex';

  body.innerHTML = `
    <div style="margin-bottom:.75rem;padding:.6rem .8rem;background:rgba(255,200,0,.08);border:1px solid rgba(255,200,0,.2);border-radius:7px;font-size:.8rem;color:#ffd600">
      ⚠️ A restauração sobrescreve as configurações atuais do dispositivo. Use apenas se necessário.
    </div>
    <div style="font-size:.8rem;font-weight:600;margin-bottom:.5rem">Selecione as seções a restaurar:</div>
    ${checks}
    <div style="margin-top:1rem;display:flex;gap:.6rem;justify-content:flex-end">
      <button onclick="document.getElementById('modalBkpDetalhe').style.display='none'" class="btn btn-outline" style="font-size:.8rem">Cancelar</button>
      <button onclick="executarRestore(${bkpId})" class="btn btn-primary" style="font-size:.8rem">♻️ Restaurar selecionados</button>
    </div>`;
}

async function executarRestore(bkpId) {
  const secoes = [...document.querySelectorAll('input[name="bkpRestSecao"]:checked')].map(el => el.value);
  if (!secoes.length) { toast('Selecione ao menos uma seção.', 'error'); return; }

  if (!confirm(`Confirmar restaura��ão de ${secoes.length} seção(ões) no dispositivo?\nEsta ação sobrescreve a configuração atual.`)) return;

  const body = document.getElementById('bkpDetalheBody');
  body.innerHTML = '<div style="text-align:center;padding:2rem"><span class="spinner"></span><div style="margin-top:.75rem;color:var(--txt3)">Aplicando configurações...</div></div>';

  const r = await post('rede_backup_restaurar', { backup_id: bkpId, secoes });

  if (r.error) {
    body.innerHTML = `<div style="color:var(--red);padding:1rem">${esc(r.error)}</div>`;
    return;
  }

  const linhas = Object.entries(r.resultado ?? {}).map(([sec, res]) => {
    const ok  = res.status === 'ok';
    const cor = ok ? 'var(--green)' : res.status === 'skip' ? 'var(--txt3)' : 'var(--red)';
    const det = res.aplicado ?? res.inseridos != null ? `(${res.aplicado ?? res.inseridos + ' inseridos'})` : res.motivo ?? '';
    return `<div style="display:flex;justify-content:space-between;padding:.3rem 0;border-bottom:1px solid var(--rim)">
      <span style="color:var(--txt2)">${esc(sec)}</span>
      <span style="color:${cor};font-size:.78rem">${ok ? '✓' : res.status === 'skip' ? '—' : '✗'} ${esc(String(det))}</span>
    </div>`;
  }).join('');

  body.innerHTML = `
    <div style="font-size:.82rem;font-weight:700;color:var(--green);margin-bottom:.75rem">✓ Restauração concluída</div>
    ${linhas}
    <div style="margin-top:1rem;text-align:right">
      <button onclick="document.getElementById('modalBkpDetalhe').style.display='none'" class="btn btn-outline" style="font-size:.8rem">Fechar</button>
    </div>`;
  toast('Configurações aplicadas ao dispositivo.', 'success');
}

async function excluirBackupRede(id) {
  if (!confirm('Excluir este backup permanentemente?')) return;
  const r = await post('rede_backup_excluir', { id });
  if (r.ok) {
    toast('Backup excluído.', 'success');
    await _carregarBackups();
  } else {
    toast(r.error || 'Erro ao excluir backup.', 'error');
  }
}

// ── Inicializa ao abrir a aba + auto-refresh a cada 60s ──────────────
(function() {
  const orig = window.switchTab;
  window.switchTab = function(n) {
    orig(n);
    if (n === 'rede') {
      loadRede();
      clearInterval(_redeRefreshTimer);
      _redeRefreshTimer = setInterval(loadRede, 60000);
    } else {
      clearInterval(_redeRefreshTimer);
    }
  };
})();

// Fecha modais clicando fora
document.getElementById('modalRede').addEventListener('click', function(e) {
  if (e.target === this) closeModalRede();
});
document.getElementById('modalBackups').addEventListener('click', function(e) {
  if (e.target === this) fecharBackups();
});
document.getElementById('modalBkpDetalhe').addEventListener('click', function(e) {
  if (e.target === this) this.style.display = 'none';
});
</script>


<!-- ── MODAL: Registrar Pagamento — Cobranças ────────────────────────── -->
<div id="modalFinPag" style="display:none;position:fixed;inset:0;z-index:1001;background:rgba(0,0,0,.65);backdrop-filter:blur(4px);align-items:center;justify-content:center">
  <div style="background:var(--bg2);border:1px solid var(--rim);border-radius:12px;width:100%;max-width:460px;margin:1rem;overflow:hidden">
    <div style="padding:1rem 1.4rem;border-bottom:1px solid var(--rim);display:flex;justify-content:space-between;align-items:center">
      <span style="font-weight:700;font-size:.9rem">💰 Registrar Pagamento</span>
      <button onclick="fecharFinPag()" style="background:none;border:none;color:var(--txt3);font-size:1.2rem;cursor:pointer">×</button>
    </div>
    <div style="padding:1.2rem 1.4rem">
      <div style="font-size:.8rem;color:var(--txt3);margin-bottom:1rem" id="finPagDesc">—</div>
      <input type="hidden" id="finPagId">
      <div class="form-grid" style="grid-template-columns:1fr 1fr;gap:.8rem">
        <div class="form-group">
          <label>Data do pagamento</label>
          <input type="date" id="finPagData">
        </div>
        <div class="form-group">
          <label>Valor pago (R$)</label>
          <input type="number" id="finPagValor" step="0.01" min="0" placeholder="Deixe vazio p/ valor contrato">
        </div>
        <div class="form-group" style="grid-column:1/-1">
          <label>Forma de pagamento</label>
          <select id="finPagForma" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%">
            <option value="">— Selecione —</option>
            <option>PIX</option><option>Boleto</option><option>Transferência</option>
            <option>Dinheiro</option><option>Cartão de Crédito</option><option>Débito Automático</option>
          </select>
        </div>
        <div class="form-group" style="grid-column:1/-1">
          <label>Observação</label>
          <input type="text" id="finPagObs" placeholder="Opcional">
        </div>
      </div>
      <div style="display:flex;justify-content:flex-end;gap:.6rem;margin-top:1.2rem">
        <button class="btn btn-outline" onclick="fecharFinPag()">Cancelar</button>
        <button class="btn btn-primary" onclick="confirmarFinPag()">Confirmar Pagamento</button>
      </div>
    </div>
  </div>
</div>

<!-- ── MODAL: Histórico de Cobranças ────────────────────────────────── -->
<div id="modalFinHist" style="display:none;position:fixed;inset:0;z-index:1001;background:rgba(0,0,0,.65);backdrop-filter:blur(4px);align-items:center;justify-content:center">
  <div style="background:var(--bg2);border:1px solid var(--rim);border-radius:12px;width:100%;max-width:600px;margin:1rem;overflow:hidden;display:flex;flex-direction:column;max-height:85vh">
    <div style="padding:1rem 1.4rem;border-bottom:1px solid var(--rim);display:flex;justify-content:space-between;align-items:center;flex-shrink:0">
      <span style="font-weight:700;font-size:.9rem" id="finHistTitulo">Histórico — Condomínio</span>
      <button onclick="document.getElementById('modalFinHist').style.display='none'" style="background:none;border:none;color:var(--txt3);font-size:1.2rem;cursor:pointer">×</button>
    </div>
    <div id="finHistBody" style="padding:1rem 1.4rem;overflow-y:auto;flex:1;font-size:.8rem"></div>
  </div>
</div>

<!-- ── MODAL: Formulário de Custo ────────────────────────────────────── -->
<div id="modalFinCusto" style="display:none;position:fixed;inset:0;z-index:1001;background:rgba(0,0,0,.65);backdrop-filter:blur(4px);align-items:center;justify-content:center">
  <div style="background:var(--bg2);border:1px solid var(--rim);border-radius:12px;width:100%;max-width:560px;margin:1rem;overflow:hidden;display:flex;flex-direction:column;max-height:92vh">
    <div style="padding:1rem 1.4rem;border-bottom:1px solid var(--rim);display:flex;justify-content:space-between;align-items:center;flex-shrink:0">
      <span style="font-weight:700;font-size:.9rem" id="finCustoTitulo">📉 Novo Custo</span>
      <button onclick="fecharFinCusto()" style="background:none;border:none;color:var(--txt3);font-size:1.2rem;cursor:pointer">×</button>
    </div>
    <div style="padding:1.2rem 1.4rem;overflow-y:auto;flex:1">
      <input type="hidden" id="finCustoId">
      <div class="form-grid" style="grid-template-columns:1fr 1fr;gap:.8rem">
        <div class="form-group" style="grid-column:1/-1">
          <label>Condomínio <span style="color:var(--red)">*</span></label>
          <select id="finCustoCondominio" onchange="finCustoCarregarOS()" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%">
            <option value="">— Selecione —</option>
          </select>
        </div>
        <div class="form-group">
          <label>Data <span style="color:var(--red)">*</span></label>
          <input type="date" id="finCustoData">
        </div>
        <div class="form-group">
          <label>Categoria</label>
          <select id="finCustoCategoria" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%">
            <option value="manutencao">Manutenção</option>
            <option value="pecas">Peças</option>
            <option value="energia">Energia</option>
            <option value="transporte">Transporte</option>
            <option value="mao_obra">Mão de obra</option>
            <option value="outros" selected>Outros</option>
          </select>
        </div>
        <div class="form-group" style="grid-column:1/-1">
          <label>Descrição <span style="color:var(--red)">*</span></label>
          <input type="text" id="finCustoDesc" placeholder="Ex: Troca de sensor de nível">
        </div>
        <div class="form-group">
          <label>Valor (R$) <span style="color:var(--red)">*</span></label>
          <input type="number" id="finCustoValor" step="0.01" min="0.01" placeholder="0,00">
        </div>
        <div class="form-group">
          <label>Fornecedor</label>
          <input type="text" id="finCustoFornec" placeholder="Nome / empresa">
        </div>
        <div class="form-group">
          <label>Nota Fiscal / Ref.</label>
          <input type="text" id="finCustoNF" placeholder="Número NF ou referência">
        </div>
        <div class="form-group" style="grid-column:1/-1">
          <label>Vincular a OS <span style="font-size:.7rem;color:var(--txt3)">(opcional — carregado após selecionar condomínio)</span></label>
          <select id="finCustoServico" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%">
            <option value="">— Nenhuma OS —</option>
          </select>
        </div>
        <div class="form-group">
          <label>Status pagamento</label>
          <select id="finCustoStatusPag" onchange="finCustoTogglePag()" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%">
            <option value="pendente">Pendente</option>
            <option value="pago">Pago</option>
            <option value="cancelado">Cancelado</option>
          </select>
        </div>
        <div class="form-group" id="fgCustoPagoEm">
          <label>Data do pagamento</label>
          <input type="date" id="finCustoPagoEm">
        </div>
        <div class="form-group" id="fgCustoValorPago">
          <label>Valor pago (R$)</label>
          <input type="number" id="finCustoValorPago" step="0.01" min="0" placeholder="Deixe vazio p/ valor igual">
        </div>
        <div class="form-group" style="grid-column:1/-1" id="fgCustoForma">
          <label>Forma de pagamento</label>
          <select id="finCustoForma" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%">
            <option value="">— Selecione —</option>
            <option>PIX</option><option>Boleto</option><option>Transferência</option>
            <option>Dinheiro</option><option>Cartão de Crédito</option><option>Débito Automático</option>
          </select>
        </div>
        <div class="form-group" style="grid-column:1/-1">
          <label>Observação</label>
          <textarea id="finCustoObs" rows="2" placeholder="Opcional" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%;resize:vertical"></textarea>
        </div>
      </div>
      <div style="display:flex;justify-content:flex-end;gap:.6rem;margin-top:1.2rem">
        <button class="btn btn-outline" onclick="fecharFinCusto()">Cancelar</button>
        <button class="btn btn-primary" onclick="salvarFinCusto()">Salvar</button>
      </div>
    </div>
  </div>
</div>

<!-- ── MODAL: Formulário de Serviço / OS ─────────────────────────────── -->
<div id="modalFinServico" style="display:none;position:fixed;inset:0;z-index:1001;background:rgba(0,0,0,.65);backdrop-filter:blur(4px);align-items:center;justify-content:center">
  <div style="background:var(--bg2);border:1px solid var(--rim);border-radius:12px;width:100%;max-width:600px;margin:1rem;overflow:hidden;display:flex;flex-direction:column;max-height:92vh">
    <div style="padding:1rem 1.4rem;border-bottom:1px solid var(--rim);display:flex;justify-content:space-between;align-items:center;flex-shrink:0">
      <span style="font-weight:700;font-size:.9rem" id="finServTitulo">🔧 Nova Ordem de Serviço</span>
      <button onclick="fecharFinServico()" style="background:none;border:none;color:var(--txt3);font-size:1.2rem;cursor:pointer">×</button>
    </div>
    <div style="padding:1.2rem 1.4rem;overflow-y:auto;flex:1">
      <input type="hidden" id="finServId">
      <div class="form-grid" style="grid-template-columns:1fr 1fr;gap:.8rem">
        <div class="form-group">
          <label>Condomínio <span style="color:var(--red)">*</span></label>
          <select id="finServCondominio" onchange="finServCarregarSistemas()" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%">
            <option value="">— Selecione —</option>
          </select>
        </div>
        <div class="form-group">
          <label>Sistema</label>
          <select id="finServSistema" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%">
            <option value="">— Opcional —</option>
          </select>
        </div>
        <div class="form-group">
          <label>Tipo</label>
          <select id="finServTipo" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%">
            <option value="preventiva">Preventiva</option>
            <option value="corretiva">Corretiva</option>
            <option value="instalacao">Instalação</option>
            <option value="calibracao">Calibração</option>
            <option value="vistoria">Vistoria</option>
            <option value="outros" selected>Outros</option>
          </select>
        </div>
        <div class="form-group">
          <label>Status</label>
          <select id="finServStatus" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%">
            <option value="agendado" selected>Agendado</option>
            <option value="em_andamento">Em andamento</option>
            <option value="concluido">Concluído</option>
            <option value="cancelado">Cancelado</option>
          </select>
        </div>
        <div class="form-group">
          <label>Data abertura <span style="color:var(--red)">*</span></label>
          <input type="date" id="finServDataAb">
        </div>
        <div class="form-group">
          <label>Data execução</label>
          <input type="date" id="finServDataEx">
        </div>
        <div class="form-group" style="grid-column:1/-1">
          <label>Técnico responsável</label>
          <input type="text" id="finServTecnico" placeholder="Nome do técnico">
        </div>
        <div class="form-group" style="grid-column:1/-1">
          <label>Descrição / Problema <span style="color:var(--red)">*</span></label>
          <textarea id="finServDesc" rows="2" placeholder="Descreva o serviço ou problema relatado" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%;resize:vertical"></textarea>
        </div>
        <div class="form-group" style="grid-column:1/-1">
          <label>Solução / O que foi feito</label>
          <textarea id="finServSolucao" rows="2" placeholder="Descreva a solução aplicada (preencher ao concluir)" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%;resize:vertical"></textarea>
        </div>
        <div class="form-group">
          <label>Valor do serviço (R$)</label>
          <input type="number" id="finServValor" step="0.01" min="0" placeholder="0,00 (opcional)">
        </div>
        <div class="form-group">
          <label>Status pagamento</label>
          <select id="finServStatusPag" onchange="finServTogglePag()" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%">
            <option value="pendente" selected>Pendente</option>
            <option value="pago">Pago</option>
            <option value="isento">Isento</option>
            <option value="cancelado">Cancelado</option>
          </select>
        </div>
        <div class="form-group" id="fgServPagoEm">
          <label>Data do pagamento</label>
          <input type="date" id="finServPagoEm">
        </div>
        <div class="form-group" id="fgServValorPago">
          <label>Valor pago (R$)</label>
          <input type="number" id="finServValorPago" step="0.01" min="0" placeholder="Deixe vazio p/ valor igual">
        </div>
        <div class="form-group" style="grid-column:1/-1" id="fgServForma">
          <label>Forma de pagamento</label>
          <select id="finServForma" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%">
            <option value="">— Selecione —</option>
            <option>PIX</option><option>Boleto</option><option>Transferência</option>
            <option>Dinheiro</option><option>Cartão de Crédito</option><option>Débito Automático</option>
          </select>
        </div>
        <div class="form-group" style="grid-column:1/-1">
          <label>Observação</label>
          <textarea id="finServObs" rows="2" placeholder="Opcional" style="background:var(--bg3);border:1px solid rgba(255,255,255,.1);color:var(--txt1);padding:.4rem .6rem;border-radius:.4rem;width:100%;resize:vertical"></textarea>
        </div>
      </div>
      <div style="display:flex;justify-content:flex-end;gap:.6rem;margin-top:1.2rem">
        <button class="btn btn-outline" onclick="fecharFinServico()">Cancelar</button>
        <button class="btn btn-primary" onclick="salvarFinServico()">Salvar</button>
      </div>
    </div>
  </div>
</div>

<script>
// ══════════════════════════════════════════════════════════════════════
// ABA FINANCEIRO
// ═══════════════════════════════════���══════════════════════════════════

const finFmt = v => 'R$ ' + Number(v||0).toLocaleString('pt-BR', {minimumFractionDigits:2});

const FIN_STATUS_LABEL = {
  pendente:    '<span style="color:var(--yellow)">● Pendente</span>',
  pago:        '<span style="color:var(--green)">● Pago</span>',
  atrasado:    '<span style="color:var(--red)">● Atrasado</span>',
  isento:      '<span style="color:var(--txt3)">● Isento</span>',
  cancelado:   '<span style="color:var(--txt3)">● Cancelado</span>',
  agendado:    '<span style="color:var(--cyan)">● Agendado</span>',
  em_andamento:'<span style="color:var(--yellow)">● Em andamento</span>',
  concluido:   '<span style="color:var(--green)">● Concluído</span>',
};
const FIN_CAT_LABEL  = { manutencao:'Manutenção', pecas:'Peças', energia:'Energia', transporte:'Transporte', mao_obra:'Mão de obra', outros:'Outros' };
const FIN_TIPO_LABEL = { preventiva:'Preventiva', corretiva:'Corretiva', instalacao:'Instalação', calibracao:'Calibração', vistoria:'Vistoria', outros:'Outros' };

function finFmtComp(c) {
  if (!c) return '—';
  const [y,m] = c.split('-');
  return new Date(+y,+m-1,1).toLocaleDateString('pt-BR',{month:'short',year:'numeric'}).replace('.',' ').replace(/^\w/,s=>s.toUpperCase());
}
function escHtml(s) {
  return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// ── Sub-abas ─────────────────────────────────────────────────────────────
let _finSubAtual = 'cobrancas';
function switchFinSub(sub) {
  _finSubAtual = sub;
  const subIds = { cobrancas:'finSubCob', custos:'finSubCust', servicos:'finSubServ', lucratividade:'finSubLucr' };
  const btnIds = { cobrancas:'finSubBtnCob', custos:'finSubBtnCust', servicos:'finSubBtnServ', lucratividade:'finSubBtnLucr' };
  Object.entries(subIds).forEach(([k,v]) => {
    document.getElementById(v).style.display = k === sub ? '' : 'none';
    const btn = document.getElementById(btnIds[k]);
    if (btn) btn.classList.toggle('active', k === sub);
  });
  if (sub === 'cobrancas')     loadFinCobrancas();
  if (sub === 'custos')        loadFinCustos();
  if (sub === 'servicos')      loadFinServicos();
  // lucratividade carrega apenas ao clicar em Calcular
}

// ── KPI Dashboard ─────────────────────────────────────────────────────────
async function loadFinDash() {
  const dash = await api('fin_dashboard');
  if (!dash || dash.error) return;
  document.getElementById('finKpiRecebido').textContent = finFmt(dash.recebido);
  document.getElementById('finKpiAreceber').textContent = finFmt(dash.a_receber);
  document.getElementById('finKpiAtrasado').textContent = finFmt(dash.atrasado);
  document.getElementById('finKpiCustos').innerHTML     = finFmt(dash.total_custos) + (dash.custos_pendentes > 0 ? ` <span style="font-size:.7rem;color:var(--yellow)">(${finFmt(dash.custos_pendentes)} pend.)</span>` : '');
  document.getElementById('finKpiServicos').textContent = dash.servicos_abertos + ' abertas';
  const sbBadge = document.getElementById('sbBadgeFinanceiro');
  if (dash.qt_atrasado > 0) { sbBadge.textContent = dash.qt_atrasado; sbBadge.style.display = ''; sbBadge.style.background = 'var(--red)'; }
  else if (dash.qt_pendente > 0) { sbBadge.textContent = dash.qt_pendente; sbBadge.style.display = ''; sbBadge.style.background = ''; }
  else sbBadge.style.display = 'none';
}

async function loadFinanceiro() {
  await loadFinDash();
  if (_finSubAtual === 'cobrancas') loadFinCobrancas();
  else if (_finSubAtual === 'custos') loadFinCustos();
  else if (_finSubAtual === 'servicos') loadFinServicos();
}

// Inicializa inputs de período
// finCompetencia usa "mês anterior" como padrão nos primeiros 10 dias do mês
// (período de vencimento de cobranças do mês anterior ainda vigente),
// e "mês atual" a partir do dia 11.
(function() {
  const now = new Date();
  const dia  = now.getDate();
  const ano  = now.getFullYear();
  const mes  = now.getMonth(); // 0-based
  // Para finCompetencia: primeiros 10 dias → mês anterior; resto → mês atual
  let compAno = ano, compMes = mes; // mes já é 0-based
  if (dia <= 10) {
    compMes = mes - 1;
    if (compMes < 0) { compMes = 11; compAno--; }
  }
  const compVal = compAno + '-' + String(compMes + 1).padStart(2, '0');
  const mesAtual = ano + '-' + String(mes + 1).padStart(2, '0');

  const elComp = document.getElementById('finCompetencia');
  if (elComp && !elComp.value) elComp.value = compVal;

  ['finCustPeriodo','finServPeriodo'].forEach(id => {
    const el = document.getElementById(id); if (el && !el.value) el.value = mesAtual;
  });
})();

// ══════════════════════════════════════════════════════════════════════
// COBRANÇAS
// ══════════════════════════════════════════════════════════════════════

let _finCobSeq = 0; // cancela respostas de chamadas anteriores (race condition)

async function loadFinCobrancas() {
  const seq = ++_finCobSeq;
  // Lê o mês ANTES de qualquer await para capturar o valor atual do seletor
  const comp = document.getElementById('finCompetencia').value || new Date().toISOString().slice(0,7);
  await loadFinDash();
  if (seq !== _finCobSeq) return; // chamada mais recente já foi disparada — descarta esta
  const d = await api('fin_cobrancas_listar&competencia=' + comp);
  if (seq !== _finCobSeq) return; // descarta se outra chamada chegou enquanto aguardava
  const el = document.getElementById('finTabela');
  if (!d || d.error) { el.innerHTML = '<div class="empty-state"><div class="empty-text">Erro ao carregar cobranças</div></div>'; return; }
  if (!d.cobrancas || d.cobrancas.length === 0) {
    el.innerHTML = `<div class="empty-state"><div class="empty-icon">💳</div><div class="empty-text">Nenhuma cobrança em ${finFmtComp(comp)}</div><div class="empty-sub">Clique em "Gerar mês" para criar as cobranças automaticamente</div></div>`;
    return;
  }
  const rows = d.cobrancas.map(c => `
    <tr>
      <td><span style="font-weight:600">${escHtml(c.condominio_nome)}</span>${c.reajuste_indice?`<span style="font-size:.68rem;color:var(--txt3);margin-left:.4rem">${escHtml(c.reajuste_indice)}</span>`:''}</td>
      <td style="text-align:right">${finFmt(c.valor)}</td>
      <td>${c.vencimento?new Date(c.vencimento+'T12:00').toLocaleDateString('pt-BR'):'—'}</td>
      <td>${FIN_STATUS_LABEL[c.status]||c.status}</td>
      <td>${c.pago_em?new Date(c.pago_em+'T12:00').toLocaleDateString('pt-BR'):'—'}</td>
      <td style="text-align:right">${c.valor_pago!=null?finFmt(c.valor_pago):'—'}</td>
      <td>${escHtml(c.forma_pagamento||'—')}</td>
      <td><div style="display:flex;gap:.3rem;justify-content:flex-end;flex-wrap:wrap">
        ${c.status==='pendente'||c.status==='atrasado'?`<button class="btn btn-outline" style="padding:.2rem .5rem;font-size:.68rem" onclick="abrirFinPag(${c.id},'${escHtml(c.condominio_nome)}','${c.competencia}',${c.valor})">Pagar</button>`:''}
        ${c.status==='pago'||c.status==='cancelado'?`<button class="btn btn-outline" style="padding:.2rem .5rem;font-size:.68rem;color:var(--txt3)" onclick="finReabrir(${c.id})">Reabrir</button>`:''}
        ${c.status!=='cancelado'&&c.status!=='pago'?`<button class="btn btn-outline" style="padding:.2rem .5rem;font-size:.68rem;color:var(--red)" onclick="finCancelar(${c.id})">Cancelar</button>`:''}
        <button class="btn btn-outline" style="padding:.2rem .5rem;font-size:.68rem;color:var(--cyan)" onclick="finHistorico(${c.condominio_id},'${escHtml(c.condominio_nome)}')">Hist.</button>
      </div></td>
    </tr>`).join('');
  el.innerHTML = `<div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:.8rem">
    <thead><tr style="color:var(--txt3);border-bottom:1px solid rgba(255,255,255,.08)">
      <th style="text-align:left;padding:.5rem .6rem;font-weight:500">Condomínio</th>
      <th style="text-align:right;padding:.5rem .6rem;font-weight:500">Valor</th>
      <th style="padding:.5rem .6rem;font-weight:500">Vencimento</th>
      <th style="padding:.5rem .6rem;font-weight:500">Status</th>
      <th style="padding:.5rem .6rem;font-weight:500">Pago em</th>
      <th style="text-align:right;padding:.5rem .6rem;font-weight:500">Valor pago</th>
      <th style="padding:.5rem .6rem;font-weight:500">Forma</th>
      <th style="text-align:right;padding:.5rem .6rem;font-weight:500">Ações</th>
    </tr></thead><tbody>${rows}</tbody></table></div>`;
}

async function finGerarMes() {
  const comp = document.getElementById('finCompetencia').value; if (!comp) return;
  if (!confirm(`Gerar cobranças para ${finFmtComp(comp)}?\nCondomínios sem cobrança neste mês serão incluídos.`)) return;
  const btn = document.getElementById('btnFinGerar');
  btn.disabled = true; btn.textContent = 'Gerando…';
  const r = await post('fin_gerar_mes', { competencia: comp });
  btn.disabled = false; btn.textContent = '＋ Gerar mês';
  if (r.error) { toast(r.error, 'err'); return; }
  const vencStr = r.vencimento ? new Date(r.vencimento+'T12:00').toLocaleDateString('pt-BR') : '—';
  if (r.criadas > 0) {
    toast(`${r.criadas} cobrança(s) criada(s). Vencimento: ${vencStr}`, 'ok');
  } else if (r.ignoradas > 0) {
    toast(`${r.ignoradas} cobrança(s) já existiam para ${finFmtComp(comp)} — exibindo abaixo.`, 'info');
  } else {
    toast(`Nenhum condomínio com mensalidade cadastrada.`, 'warn');
  }
  loadFinCobrancas();
}

function finNavMes(delta) {
  const el = document.getElementById('finCompetencia');
  if (!el.value) return;
  const [ano, mes] = el.value.split('-').map(Number);
  const d = new Date(ano, mes - 1 + delta, 1);
  el.value = d.getFullYear() + '-' + String(d.getMonth()+1).padStart(2,'0');
  loadFinCobrancas();
}

async function finAtualizarAtraso() {
  const r = await post('fin_atualizar_atraso', {});
  if (r.ok) { toast('Status de atraso atualizado.', 'success'); loadFinCobrancas(); }
  else toast(r.error||'Erro.', 'error');
}

function abrirFinPag(id, nome, comp, valor) {
  document.getElementById('finPagId').value = id;
  document.getElementById('finPagData').value = new Date().toISOString().slice(0,10);
  document.getElementById('finPagValor').value = '';
  document.getElementById('finPagForma').value = '';
  document.getElementById('finPagObs').value = '';
  document.getElementById('finPagDesc').textContent = `${nome} — ${finFmtComp(comp)} — ${finFmt(valor)}`;
  document.getElementById('modalFinPag').style.display = 'flex';
}
function fecharFinPag() { document.getElementById('modalFinPag').style.display = 'none'; }

async function confirmarFinPag() {
  const id = +document.getElementById('finPagId').value;
  const data = document.getElementById('finPagData').value;
  const valor = document.getElementById('finPagValor').value;
  const forma = document.getElementById('finPagForma').value;
  const obs = document.getElementById('finPagObs').value;
  if (!data) { toast('Informe a data do pagamento.', 'error'); return; }
  const r = await post('fin_registrar_pagamento', { id, pago_em:data, valor_pago:valor?+valor:null, forma_pagamento:forma, observacao:obs });
  if (r.ok) { fecharFinPag(); toast('Pagamento registrado!', 'success'); loadFinCobrancas(); }
  else toast(r.error||'Erro ao registrar pagamento.', 'error');
}

async function finCancelar(id) {
  const obs = prompt('Motivo do cancelamento (opcional):'); if (obs === null) return;
  const r = await post('fin_cancelar', { id, observacao: obs });
  if (r.ok) { toast('Cobrança cancelada.', 'success'); loadFinCobrancas(); }
  else toast(r.error||'Erro.', 'error');
}

async function finReabrir(id) {
  if (!confirm('Reabrir esta cobrança como pendente?')) return;
  const r = await post('fin_reabrir', { id });
  if (r.ok) { toast('Cobrança reaberta.', 'success'); loadFinCobrancas(); }
  else toast(r.error||'Erro.', 'error');
}

async function finHistorico(condId, nome) {
  document.getElementById('finHistTitulo').textContent = 'Histórico — ' + nome;
  document.getElementById('finHistBody').innerHTML = '<span class="spinner"></span>';
  document.getElementById('modalFinHist').style.display = 'flex';
  const d = await post('fin_historico_condominio', { condominio_id: condId });
  if (!d || d.error) { document.getElementById('finHistBody').innerHTML = '<div class="empty-state"><div class="empty-text">Erro</div></div>'; return; }
  const rows = (d.historico||[]).map(h => `
    <tr style="border-bottom:1px solid rgba(255,255,255,.06)">
      <td style="padding:.35rem .5rem">${finFmtComp(h.competencia)}</td>
      <td style="padding:.35rem .5rem;text-align:right">${finFmt(h.valor)}</td>
      <td style="padding:.35rem .5rem">${FIN_STATUS_LABEL[h.status]||h.status}</td>
      <td style="padding:.35rem .5rem">${h.pago_em?new Date(h.pago_em+'T12:00').toLocaleDateString('pt-BR'):'—'}</td>
      <td style="padding:.35rem .5rem;text-align:right">${h.valor_pago!=null?finFmt(h.valor_pago):'—'}</td>
      <td style="padding:.35rem .5rem">${escHtml(h.forma_pagamento||'—')}</td>
    </tr>`).join('');
  document.getElementById('finHistBody').innerHTML = rows
    ? `<table style="width:100%;border-collapse:collapse"><thead><tr style="color:var(--txt3);font-size:.75rem">
        <th style="text-align:left;padding:.3rem .5rem;font-weight:500">Mês</th><th style="text-align:right;padding:.3rem .5rem;font-weight:500">Valor</th>
        <th style="text-align:left;padding:.3rem .5rem;font-weight:500">Status</th><th style="text-align:left;padding:.3rem .5rem;font-weight:500">Pago em</th>
        <th style="text-align:right;padding:.3rem .5rem;font-weight:500">Valor pago</th><th style="text-align:left;padding:.3rem .5rem;font-weight:500">Forma</th>
      </tr></thead><tbody>${rows}</tbody></table>`
    : '<div class="empty-state"><div class="empty-text">Nenhum histórico</div></div>';
}

// ══════════════════════════════════════════════════════════════════════
// CUSTOS
// ══════════════════════════════════════════════════════════════════════

let _finCondominios = [];
let _finCustSeq = 0;
let _finServSeq = 0;

async function finCarregarCondominios() {
  if (_finCondominios.length) return;
  const d = await api('fin_condominios_listar');
  if (!d || d.error) return;
  _finCondominios = d.condominios || [];
  const opts = _finCondominios.map(c => `<option value="${c.id}">${escHtml(c.nome)}</option>`).join('');
  document.getElementById('finCustoCondominio').innerHTML = '<option value="">— Selecione —</option>' + opts;
  document.getElementById('finServCondominio').innerHTML  = '<option value="">— Selecione —</option>' + opts;
  document.getElementById('finCustCondFiltro').innerHTML  = '<option value="">Todos os condomínios</option>' + opts;
  document.getElementById('finServCondFiltro').innerHTML  = '<option value="">Todos os condomínios</option>' + opts;
}

async function loadFinCustos() {
  const seq    = ++_finCustSeq;
  const periodo = document.getElementById('finCustPeriodo').value || new Date().toISOString().slice(0,7);
  const condId  = document.getElementById('finCustCondFiltro').value;
  await finCarregarCondominios();
  if (seq !== _finCustSeq) return;
  let qs = 'fin_custos_listar&periodo=' + periodo;
  if (condId) qs += '&condominio_id=' + condId;
  const d = await api(qs);
  if (seq !== _finCustSeq) return;
  const el = document.getElementById('finTabelaCust');
  if (!d || d.error) { el.innerHTML = '<div class="empty-state"><div class="empty-text">Erro ao carregar custos</div></div>'; return; }
  if (!d.custos || d.custos.length === 0) {
    el.innerHTML = '<div class="empty-state"><div class="empty-icon">📉</div><div class="empty-text">Nenhum custo registrado neste período</div></div>'; return;
  }
  const total = d.custos.reduce((s,c) => s + +c.valor, 0);
  const rows = d.custos.map(c => {
    const dadosJson = escHtml(JSON.stringify(c));
    return `<tr>
      <td style="font-size:.75rem;color:var(--txt3)">${c.data?new Date(c.data+'T12:00').toLocaleDateString('pt-BR'):'—'}</td>
      <td><span style="font-weight:600;font-size:.82rem">${escHtml(c.condominio_nome)}</span></td>
      <td><span style="font-size:.72rem;background:rgba(255,255,255,.07);padding:.1rem .4rem;border-radius:.3rem">${FIN_CAT_LABEL[c.categoria]||c.categoria}</span></td>
      <td style="font-size:.82rem">${escHtml(c.descricao)}</td>
      <td style="text-align:right;font-weight:600">${finFmt(c.valor)}</td>
      <td style="font-size:.78rem">${escHtml(c.fornecedor||'—')}</td>
      <td>${FIN_STATUS_LABEL[c.status_pagamento]||c.status_pagamento}</td>
      <td>${c.pago_em?new Date(c.pago_em+'T12:00').toLocaleDateString('pt-BR'):'—'}</td>
      <td style="text-align:right;font-size:.82rem">${c.valor_pago!=null?finFmt(c.valor_pago):'—'}</td>
      <td style="font-size:.78rem">${escHtml(c.forma_pagamento||'—')}</td>
      <td><div style="display:flex;gap:.3rem;justify-content:flex-end;flex-wrap:wrap">
        <button class="btn btn-outline" style="padding:.2rem .5rem;font-size:.65rem" onclick='abrirFinCustoComDados(${dadosJson})'>Editar</button>
        ${c.status_pagamento==='pendente'?`<button class="btn btn-outline" style="padding:.2rem .5rem;font-size:.65rem;color:var(--green)" onclick="abrirFinCustoPagar(${c.id},${c.valor})">Pagar</button>`:''}
        <button class="btn btn-outline" style="padding:.2rem .5rem;font-size:.65rem;color:var(--red)" onclick="finCustoExcluir(${c.id})">Excluir</button>
      </div></td>
    </tr>`;
  }).join('');
  el.innerHTML = `<div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:.8rem">
    <thead><tr style="color:var(--txt3);border-bottom:1px solid rgba(255,255,255,.08)">
      <th style="padding:.5rem .5rem;font-weight:500">Data</th><th style="padding:.5rem .5rem;font-weight:500">Condomínio</th>
      <th style="padding:.5rem .5rem;font-weight:500">Categoria</th><th style="padding:.5rem .5rem;font-weight:500">Descrição</th>
      <th style="text-align:right;padding:.5rem .5rem;font-weight:500">Valor</th><th style="padding:.5rem .5rem;font-weight:500">Fornecedor</th>
      <th style="padding:.5rem .5rem;font-weight:500">St. Pag.</th><th style="padding:.5rem .5rem;font-weight:500">Pago em</th>
      <th style="text-align:right;padding:.5rem .5rem;font-weight:500">Valor pago</th><th style="padding:.5rem .5rem;font-weight:500">Forma</th>
      <th style="text-align:right;padding:.5rem .5rem;font-weight:500">Ações</th>
    </tr></thead><tbody>${rows}</tbody>
    <tfoot><tr style="border-top:1px solid rgba(255,255,255,.1);font-weight:600">
      <td colspan="4" style="padding:.5rem .5rem;color:var(--txt3)">Total (${d.custos.length} reg.)</td>
      <td style="text-align:right;padding:.5rem .5rem">${finFmt(total)}</td>
      <td colspan="6"></td>
    </tr></tfoot></table></div>`;
}

function finCustoReset() {
  document.getElementById('finCustoId').value = 0;
  document.getElementById('finCustoTitulo').textContent = '📉 Novo Custo';
  document.getElementById('finCustoCondominio').value = '';
  document.getElementById('finCustoData').value = new Date().toISOString().slice(0,10);
  document.getElementById('finCustoCategoria').value = 'outros';
  document.getElementById('finCustoDesc').value = '';
  document.getElementById('finCustoValor').value = '';
  document.getElementById('finCustoFornec').value = '';
  document.getElementById('finCustoNF').value = '';
  document.getElementById('finCustoServico').innerHTML = '<option value="">— Nenhuma OS —</option>';
  document.getElementById('finCustoStatusPag').value = 'pendente';
  document.getElementById('finCustoPagoEm').value = '';
  document.getElementById('finCustoValorPago').value = '';
  document.getElementById('finCustoForma').value = '';
  document.getElementById('finCustoObs').value = '';
  finCustoTogglePag();
}

async function finCustoCarregarOS() {
  const condId = document.getElementById('finCustoCondominio').value;
  const sel = document.getElementById('finCustoServico');
  sel.innerHTML = '<option value="">— Nenhuma OS —</option>';
  if (!condId) return;
  const d = await post('fin_servicos_abertos', { condominio_id: condId });
  if (d && d.servicos && d.servicos.length) {
    const tipos = { preventiva:'Prev.', corretiva:'Corr.', instalacao:'Inst.', calibracao:'Cal.', vistoria:'Vist.', outros:'OS' };
    d.servicos.forEach(s => {
      const dt = s.data_abertura ? new Date(s.data_abertura+'T12:00').toLocaleDateString('pt-BR') : '';
      sel.insertAdjacentHTML('beforeend', `<option value="${s.id}">[${tipos[s.tipo]||'OS'} ${dt}] ${escHtml(s.descricao).substring(0,60)}</option>`);
    });
  }
}

async function abrirFinCusto(id) {
  await finCarregarCondominios();
  finCustoReset();
  document.getElementById('modalFinCusto').style.display = 'flex';
}

function abrirFinCustoComDados(dados) {
  finCarregarCondominios().then(() => {
    finCustoReset();
    document.getElementById('finCustoId').value = dados.id || 0;
    document.getElementById('finCustoTitulo').textContent = '📉 Editar Custo';
    document.getElementById('finCustoCondominio').value = dados.condominio_id || '';
    document.getElementById('finCustoData').value = dados.data || '';
    document.getElementById('finCustoCategoria').value = dados.categoria || 'outros';
    document.getElementById('finCustoDesc').value = dados.descricao || '';
    document.getElementById('finCustoValor').value = dados.valor || '';
    document.getElementById('finCustoFornec').value = dados.fornecedor || '';
    document.getElementById('finCustoNF').value = dados.nota_fiscal || '';
    // Carregar OS do condomínio e pre-selecionar
    if (dados.condominio_id) {
      finCustoCarregarOS().then(() => {
        if (dados.servico_id) document.getElementById('finCustoServico').value = dados.servico_id;
      });
    }
    document.getElementById('finCustoStatusPag').value = dados.status_pagamento || 'pendente';
    document.getElementById('finCustoPagoEm').value = dados.pago_em || '';
    document.getElementById('finCustoValorPago').value = dados.valor_pago || '';
    document.getElementById('finCustoForma').value = dados.forma_pagamento || '';
    document.getElementById('finCustoObs').value = dados.observacao || '';
    finCustoTogglePag();
    document.getElementById('modalFinCusto').style.display = 'flex';
  });
}

function abrirFinCustoPagar(id, valor) {
  finCarregarCondominios().then(() => {
    finCustoReset();
    document.getElementById('finCustoId').value = id;
    document.getElementById('finCustoTitulo').textContent = '📉 Registrar Pagamento — Custo';
    document.getElementById('finCustoStatusPag').value = 'pago';
    document.getElementById('finCustoPagoEm').value = new Date().toISOString().slice(0,10);
    document.getElementById('finCustoValorPago').value = valor || '';
    finCustoTogglePag();
    document.getElementById('modalFinCusto').style.display = 'flex';
  });
}

function finCustoTogglePag() {
  const isPago = document.getElementById('finCustoStatusPag').value === 'pago';
  ['fgCustoPagoEm','fgCustoValorPago','fgCustoForma'].forEach(id => {
    const el = document.getElementById(id); if (el) el.style.display = isPago ? '' : 'none';
  });
}

function fecharFinCusto() { document.getElementById('modalFinCusto').style.display = 'none'; }

async function salvarFinCusto() {
  const payload = {
    id: +document.getElementById('finCustoId').value,
    condominio_id: +document.getElementById('finCustoCondominio').value,
    data: document.getElementById('finCustoData').value,
    categoria: document.getElementById('finCustoCategoria').value,
    descricao: document.getElementById('finCustoDesc').value.trim(),
    valor: document.getElementById('finCustoValor').value,
    fornecedor: document.getElementById('finCustoFornec').value.trim(),
    nota_fiscal: document.getElementById('finCustoNF').value.trim(),
    servico_id: document.getElementById('finCustoServico').value || '',
    status_pagamento: document.getElementById('finCustoStatusPag').value,
    pago_em: document.getElementById('finCustoPagoEm').value,
    valor_pago: document.getElementById('finCustoValorPago').value,
    forma_pagamento: document.getElementById('finCustoForma').value,
    observacao: document.getElementById('finCustoObs').value.trim(),
  };
  if (!payload.condominio_id) { toast('Selecione o condomínio.', 'error'); return; }
  if (!payload.data)          { toast('Informe a data.', 'error'); return; }
  if (!payload.descricao)     { toast('Informe a descrição.', 'error'); return; }
  if (!payload.valor || +payload.valor <= 0) { toast('Informe o valor.', 'error'); return; }
  const r = await post('fin_custo_salvar', payload);
  if (r.ok) { fecharFinCusto(); toast('Custo salvo!', 'success'); loadFinCustos(); }
  else toast(r.error||'Erro ao salvar.', 'error');
}

async function finCustoExcluir(id) {
  if (!confirm('Excluir este custo? Esta ação não pode ser desfeita.')) return;
  const r = await post('fin_custo_excluir', { id });
  if (r.ok) { toast('Custo excluído.', 'success'); loadFinCustos(); }
  else toast(r.error||'Erro.', 'error');
}

// ══════════════════════════════════════════════════════════════��═══════
// SERVIÇOS
// ══════════════════════════════════════════════════════════════════════

async function loadFinServicos() {
  const seq    = ++_finServSeq;
  const periodo = document.getElementById('finServPeriodo').value || new Date().toISOString().slice(0,7);
  const condId  = document.getElementById('finServCondFiltro').value;
  const status  = document.getElementById('finServStatusFiltro').value;
  await finCarregarCondominios();
  if (seq !== _finServSeq) return;
  let qs = 'fin_servicos_listar&periodo=' + periodo;
  if (condId) qs += '&condominio_id=' + condId;
  if (status) qs += '&status=' + status;
  const d = await api(qs);
  if (seq !== _finServSeq) return;
  const el = document.getElementById('finTabelaServ');
  if (!d || d.error) { el.innerHTML = '<div class="empty-state"><div class="empty-text">Erro ao carregar serviços</div></div>'; return; }
  if (!d.servicos || d.servicos.length === 0) {
    el.innerHTML = '<div class="empty-state"><div class="empty-icon">🔧</div><div class="empty-text">Nenhuma OS registrada neste período</div></div>'; return;
  }
  const rows = d.servicos.map(s => {
    const dadosJson = escHtml(JSON.stringify(s));
    return `<tr>
      <td style="font-size:.75rem;color:var(--txt3)">${s.data_abertura?new Date(s.data_abertura+'T12:00').toLocaleDateString('pt-BR'):'—'}</td>
      <td><span style="font-weight:600;font-size:.82rem">${escHtml(s.condominio_nome)}</span></td>
      <td><span style="font-size:.72rem;background:rgba(255,255,255,.07);padding:.1rem .4rem;border-radius:.3rem">${FIN_TIPO_LABEL[s.tipo]||s.tipo}</span></td>
      <td>${FIN_STATUS_LABEL[s.status]||s.status}</td>
      <td style="font-size:.82rem;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="${escHtml(s.descricao)}">${escHtml(s.descricao)}</td>
      <td style="font-size:.78rem">${escHtml(s.tecnico||'—')}</td>
      <td style="text-align:right;font-weight:600">${s.valor!=null?finFmt(s.valor):'—'}</td>
      <td>${FIN_STATUS_LABEL[s.status_pagamento]||s.status_pagamento}</td>
      <td>${s.pago_em?new Date(s.pago_em+'T12:00').toLocaleDateString('pt-BR'):'—'}</td>
      <td style="text-align:right;font-size:.82rem">${s.valor_pago!=null?finFmt(s.valor_pago):'—'}</td>
      <td style="font-size:.78rem">${escHtml(s.forma_pagamento||'—')}</td>
      <td style="text-align:center">
        ${+s.qt_custos > 0
          ? `<button class="btn btn-outline" style="padding:.2rem .4rem;font-size:.65rem;color:var(--amber)" title="Ver ${s.qt_custos} custo(s) vinculado(s) — ${finFmt(s.total_custos_vinculados)}" onclick="verCustosOS(${s.id},'${escHtml(s.descricao).substring(0,30)}')">💰 ${s.qt_custos}</button>`
          : '<span style="color:var(--txt3);font-size:.7rem">—</span>'}
      </td>
      <td><div style="display:flex;gap:.3rem;justify-content:flex-end;flex-wrap:wrap">
        <button class="btn btn-outline" style="padding:.2rem .5rem;font-size:.65rem" onclick='abrirFinServicoComDados(${dadosJson})'>Editar</button>
        ${s.status_pagamento==='pendente'&&s.valor?`<button class="btn btn-outline" style="padding:.2rem .5rem;font-size:.65rem;color:var(--green)" onclick="abrirFinServicoPagar(${s.id},${s.valor})">Pagar</button>`:''}
        <button class="btn btn-outline" style="padding:.2rem .5rem;font-size:.65rem" onclick="adicionarCustoOS(${s.id},${s.condominio_id})" title="Adicionar custo vinculado a esta OS">＋ Custo</button>
        <button class="btn btn-outline" style="padding:.2rem .5rem;font-size:.65rem;color:var(--red)" onclick="finServicoExcluir(${s.id})">Excluir</button>
      </div></td>
    </tr>`;
  }).join('');
  el.innerHTML = `<div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:.8rem">
    <thead><tr style="color:var(--txt3);border-bottom:1px solid rgba(255,255,255,.08)">
      <th style="padding:.5rem .5rem;font-weight:500">Abertura</th><th style="padding:.5rem .5rem;font-weight:500">Condomínio</th>
      <th style="padding:.5rem .5rem;font-weight:500">Tipo</th><th style="padding:.5rem .5rem;font-weight:500">Status</th>
      <th style="padding:.5rem .5rem;font-weight:500">Descrição</th><th style="padding:.5rem .5rem;font-weight:500">Técnico</th>
      <th style="text-align:right;padding:.5rem .5rem;font-weight:500">Valor</th><th style="padding:.5rem .5rem;font-weight:500">St. Pag.</th>
      <th style="padding:.5rem .5rem;font-weight:500">Pago em</th><th style="text-align:right;padding:.5rem .5rem;font-weight:500">Valor pago</th>
      <th style="padding:.5rem .5rem;font-weight:500">Forma</th>
      <th style="text-align:center;padding:.5rem .5rem;font-weight:500">Custos</th>
      <th style="text-align:right;padding:.5rem .5rem;font-weight:500">Ações</th>
    </tr></thead><tbody>${rows}</tbody></table></div>`;
}

function finServicoReset() {
  document.getElementById('finServId').value = 0;
  document.getElementById('finServTitulo').textContent = '🔧 Nova Ordem de Serviço';
  document.getElementById('finServCondominio').value = '';
  document.getElementById('finServSistema').innerHTML = '<option value="">— Opcional —</option>';
  document.getElementById('finServTipo').value = 'outros';
  document.getElementById('finServStatus').value = 'agendado';
  document.getElementById('finServDataAb').value = new Date().toISOString().slice(0,10);
  document.getElementById('finServDataEx').value = '';
  document.getElementById('finServTecnico').value = '';
  document.getElementById('finServDesc').value = '';
  document.getElementById('finServSolucao').value = '';
  document.getElementById('finServValor').value = '';
  document.getElementById('finServStatusPag').value = 'pendente';
  document.getElementById('finServPagoEm').value = '';
  document.getElementById('finServValorPago').value = '';
  document.getElementById('finServForma').value = '';
  document.getElementById('finServObs').value = '';
  finServTogglePag();
}

async function abrirFinServico(id) {
  await finCarregarCondominios();
  finServicoReset();
  document.getElementById('modalFinServico').style.display = 'flex';
}

function abrirFinServicoComDados(dados) {
  finCarregarCondominios().then(() => {
    finServicoReset();
    document.getElementById('finServId').value = dados.id || 0;
    document.getElementById('finServTitulo').textContent = '🔧 Editar OS';
    document.getElementById('finServCondominio').value = dados.condominio_id || '';
    document.getElementById('finServTipo').value = dados.tipo || 'outros';
    document.getElementById('finServStatus').value = dados.status || 'agendado';
    document.getElementById('finServDataAb').value = dados.data_abertura || '';
    document.getElementById('finServDataEx').value = dados.data_execucao || '';
    document.getElementById('finServTecnico').value = dados.tecnico || '';
    document.getElementById('finServDesc').value = dados.descricao || '';
    document.getElementById('finServSolucao').value = dados.solucao || '';
    document.getElementById('finServValor').value = dados.valor || '';
    document.getElementById('finServStatusPag').value = dados.status_pagamento || 'pendente';
    document.getElementById('finServPagoEm').value = dados.pago_em || '';
    document.getElementById('finServValorPago').value = dados.valor_pago || '';
    document.getElementById('finServForma').value = dados.forma_pagamento || '';
    document.getElementById('finServObs').value = dados.observacao || '';
    finServTogglePag();
    if (dados.condominio_id) {
      finServCarregarSistemas().then(() => {
        if (dados.sistema_codigo) document.getElementById('finServSistema').value = dados.sistema_codigo;
      });
    }
    document.getElementById('modalFinServico').style.display = 'flex';
  });
}

function abrirFinServicoPagar(id, valor) {
  finCarregarCondominios().then(() => {
    finServicoReset();
    document.getElementById('finServId').value = id;
    document.getElementById('finServTitulo').textContent = '🔧 Registrar Pagamento — OS';
    document.getElementById('finServStatusPag').value = 'pago';
    document.getElementById('finServPagoEm').value = new Date().toISOString().slice(0,10);
    document.getElementById('finServValorPago').value = valor || '';
    finServTogglePag();
    document.getElementById('modalFinServico').style.display = 'flex';
  });
}

async function finServCarregarSistemas() {
  const condId = document.getElementById('finServCondominio').value;
  const sel = document.getElementById('finServSistema');
  sel.innerHTML = '<option value="">— Opcional —</option>';
  if (!condId) return;
  const d = await post('fin_sistemas_listar', { condominio_id: condId });
  if (d && d.sistemas && d.sistemas.length)
    d.sistemas.forEach(s => sel.insertAdjacentHTML('beforeend', `<option value="${s.id}">Sistema ${s.nome}</option>`));
}

function finServTogglePag() {
  const isPago = document.getElementById('finServStatusPag').value === 'pago';
  ['fgServPagoEm','fgServValorPago','fgServForma'].forEach(id => {
    const el = document.getElementById(id); if (el) el.style.display = isPago ? '' : 'none';
  });
}

function fecharFinServico() { document.getElementById('modalFinServico').style.display = 'none'; }

async function salvarFinServico() {
  const payload = {
    id: +document.getElementById('finServId').value,
    condominio_id: +document.getElementById('finServCondominio').value,
    sistema_codigo: document.getElementById('finServSistema').value || '',
    tipo: document.getElementById('finServTipo').value,
    status: document.getElementById('finServStatus').value,
    data_abertura: document.getElementById('finServDataAb').value,
    data_execucao: document.getElementById('finServDataEx').value,
    tecnico: document.getElementById('finServTecnico').value.trim(),
    descricao: document.getElementById('finServDesc').value.trim(),
    solucao: document.getElementById('finServSolucao').value.trim(),
    valor: document.getElementById('finServValor').value,
    status_pagamento: document.getElementById('finServStatusPag').value,
    pago_em: document.getElementById('finServPagoEm').value,
    valor_pago: document.getElementById('finServValorPago').value,
    forma_pagamento: document.getElementById('finServForma').value,
    observacao: document.getElementById('finServObs').value.trim(),
  };
  if (!payload.condominio_id) { toast('Selecione o condomínio.', 'error'); return; }
  if (!payload.data_abertura) { toast('Informe a data de abertura.', 'error'); return; }
  if (!payload.descricao)     { toast('Informe a descrição.', 'error'); return; }
  const r = await post('fin_servico_salvar', payload);
  if (r.ok) { fecharFinServico(); toast('OS salva!', 'success'); loadFinServicos(); }
  else toast(r.error||'Erro ao salvar.', 'error');
}

async function finServicoExcluir(id) {
  if (!confirm('Excluir esta OS? Esta ação não pode ser desfeita.')) return;
  const r = await post('fin_servico_excluir', { id });
  if (r.ok) { toast('OS excluída.', 'success'); loadFinServicos(); }
  else toast(r.error||'Erro.', 'error');
}

// ── Vínculo OS → ver / adicionar custos ─────────────────────────────────
async function verCustosOS(servicoId, descOS) {
  // Incrementa seq ANTES do switchFinSub para cancelar o loadFinCustos genérico que ele dispara
  const seq = ++_finCustSeq;
  switchFinSub('custos');
  const el = document.getElementById('finTabelaCust');
  el.innerHTML = '<div class="empty" style="padding:2rem 0"><span class="spinner"></span></div>';
  const d = await api('fin_custos_listar&servico_id=' + servicoId);
  if (seq !== _finCustSeq) return;
  if (!d || d.error) { el.innerHTML = '<div class="empty-state"><div class="empty-text">Erro ao carregar</div></div>'; return; }
  if (!d.custos || d.custos.length === 0) {
    el.innerHTML = `<div class="empty-state"><div class="empty-icon">📉</div><div class="empty-text">Nenhum custo vinculado a esta OS</div><button class="btn btn-primary" style="margin-top:.8rem" onclick="adicionarCustoOS(${servicoId},0)">＋ Adicionar custo</button></div>`;
    return;
  }
  const total = d.custos.reduce((s,c) => s + +c.valor, 0);
  const rows = d.custos.map(c => {
    const dadosJson = escHtml(JSON.stringify(c));
    return `<tr>
      <td style="font-size:.75rem;color:var(--txt3)">${c.data?new Date(c.data+'T12:00').toLocaleDateString('pt-BR'):'—'}</td>
      <td><span style="font-weight:600;font-size:.82rem">${escHtml(c.condominio_nome)}</span></td>
      <td><span style="font-size:.72rem;background:rgba(255,255,255,.07);padding:.1rem .4rem;border-radius:.3rem">${FIN_CAT_LABEL[c.categoria]||c.categoria}</span></td>
      <td style="font-size:.82rem">${escHtml(c.descricao)}</td>
      <td style="text-align:right;font-weight:600">${finFmt(c.valor)}</td>
      <td style="font-size:.78rem">${escHtml(c.fornecedor||'—')}</td>
      <td>${FIN_STATUS_LABEL[c.status_pagamento]||c.status_pagamento}</td>
      <td>${c.pago_em?new Date(c.pago_em+'T12:00').toLocaleDateString('pt-BR'):'—'}</td>
      <td style="text-align:right;font-size:.82rem">${c.valor_pago!=null?finFmt(c.valor_pago):'—'}</td>
      <td style="font-size:.78rem">${escHtml(c.forma_pagamento||'—')}</td>
      <td><div style="display:flex;gap:.3rem;justify-content:flex-end;flex-wrap:wrap">
        <button class="btn btn-outline" style="padding:.2rem .5rem;font-size:.65rem" onclick='abrirFinCustoComDados(${dadosJson})'>Editar</button>
        ${c.status_pagamento==='pendente'?`<button class="btn btn-outline" style="padding:.2rem .5rem;font-size:.65rem;color:var(--green)" onclick="abrirFinCustoPagar(${c.id},${c.valor})">Pagar</button>`:''}
        <button class="btn btn-outline" style="padding:.2rem .5rem;font-size:.65rem;color:var(--red)" onclick="finCustoExcluir(${c.id})">Excluir</button>
      </div></td>
    </tr>`;
  }).join('');
  el.innerHTML = `<div style="font-size:.78rem;color:var(--txt3);margin-bottom:.5rem;padding:.3rem .5rem;background:rgba(255,180,0,.08);border-radius:.4rem;border-left:3px solid var(--amber)">
    Custos vinculados à OS: <strong>${escHtml(descOS)}</strong>
    <button class="btn btn-outline" style="padding:.1rem .4rem;font-size:.65rem;margin-left:.5rem" onclick="loadFinCustos()">Ver todos</button>
  </div>
  <div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:.8rem">
    <thead><tr style="color:var(--txt3);border-bottom:1px solid rgba(255,255,255,.08)">
      <th style="padding:.5rem .5rem;font-weight:500">Data</th><th style="padding:.5rem .5rem;font-weight:500">Condomínio</th>
      <th style="padding:.5rem .5rem;font-weight:500">Categoria</th><th style="padding:.5rem .5rem;font-weight:500">Descrição</th>
      <th style="text-align:right;padding:.5rem .5rem;font-weight:500">Valor</th><th style="padding:.5rem .5rem;font-weight:500">Fornecedor</th>
      <th style="padding:.5rem .5rem;font-weight:500">St. Pag.</th><th style="padding:.5rem .5rem;font-weight:500">Pago em</th>
      <th style="text-align:right;padding:.5rem .5rem;font-weight:500">Valor pago</th><th style="padding:.5rem .5rem;font-weight:500">Forma</th>
      <th style="text-align:right;padding:.5rem .5rem;font-weight:500">Ações</th>
    </tr></thead><tbody>${rows}</tbody>
    <tfoot><tr style="border-top:1px solid rgba(255,255,255,.1);font-weight:600">
      <td colspan="4" style="padding:.5rem;color:var(--txt3)">Total (${d.custos.length} custo(s))</td>
      <td style="text-align:right;padding:.5rem">${finFmt(total)}</td>
      <td colspan="6"></td>
    </tr></tfoot></table></div>`;
}

async function adicionarCustoOS(servicoId, condId) {
  await finCarregarCondominios();
  finCustoReset();
  if (condId) {
    document.getElementById('finCustoCondominio').value = condId;
    await finCustoCarregarOS();
    document.getElementById('finCustoServico').value = servicoId;
  }
  document.getElementById('finCustoTitulo').textContent = '📉 Novo Custo — vinculado à OS';
  document.getElementById('modalFinCusto').style.display = 'flex';
}

// ══════════════════════════════════════════════════════════════════════
// LUCRATIVIDADE
// ══════════════════════════════════════════════════════════════════════

function finLucrTipoChange() {
  const tipo = document.getElementById('finLucrTipo').value;
  document.getElementById('finLucrMes').style.display = tipo === 'mes' ? '' : 'none';
  document.getElementById('finLucrAno').style.display = tipo === 'ano' ? '' : 'none';
}

(function() {
  const mes = new Date().toISOString().slice(0,7);
  const ano = new Date().getFullYear();
  const m = document.getElementById('finLucrMes'); if (m && !m.value) m.value = mes;
  const a = document.getElementById('finLucrAno'); if (a && !a.value) a.value = ano;
})();

async function loadFinLucratividade() {
  const tipo    = document.getElementById('finLucrTipo').value;
  const periodo = tipo === 'ano'
    ? document.getElementById('finLucrAno').value
    : document.getElementById('finLucrMes').value;
  if (!periodo) { toast('Selecione o período.', 'error'); return; }

  const el = document.getElementById('finTabelaLucr');
  el.innerHTML = '<div class="empty" style="padding:2rem 0"><span class="spinner"></span></div>';

  const d = await api(`fin_lucratividade&tipo=${tipo}&periodo=${periodo}`);
  if (!d || d.error) { el.innerHTML = '<div class="empty-state"><div class="empty-text">Erro ao calcular</div></div>'; return; }
  if (!d.lucratividade || d.lucratividade.length === 0) {
    el.innerHTML = '<div class="empty-state"><div class="empty-icon">📊</div><div class="empty-text">Nenhum dado financeiro neste período</div></div>';
    return;
  }

  const T = d.totais;
  const corMargem = m => m === null ? 'var(--txt3)' : m >= 50 ? 'var(--green)' : m >= 0 ? 'var(--amber)' : 'var(--red)';
  const fmtMargem = m => m === null ? '—' : `<span style="color:${corMargem(m)};font-weight:700">${m > 0 ? '+' : ''}${m}%</span>`;

  const rows = d.lucratividade.map(r => `
    <tr style="border-bottom:1px solid rgba(255,255,255,.05)">
      <td style="padding:.45rem .5rem;font-weight:600;font-size:.82rem">${escHtml(r.condominio_nome)}</td>
      <td style="padding:.45rem .5rem;text-align:right;color:var(--txt3);font-size:.8rem">${r.mensalidade?finFmt(r.mensalidade):'—'}</td>
      <td style="padding:.45rem .5rem;text-align:right;color:var(--green)">${finFmt(r.recebido)}</td>
      <td style="padding:.45rem .5rem;text-align:right;color:var(--txt2)">${r.a_receber>0?finFmt(r.a_receber):'<span style="color:var(--txt3)">—</span>'}</td>
      <td style="padding:.45rem .5rem;text-align:right;color:var(--red)">${r.total_custos>0?finFmt(r.total_custos):'<span style="color:var(--txt3)">—</span>'}</td>
      <td style="padding:.45rem .5rem;text-align:center;font-size:.75rem;color:var(--txt3)">${r.qt_custos||0} / ${r.qt_servicos||0}</td>
      <td style="padding:.45rem .5rem;text-align:right;font-weight:700;color:${r.lucro_bruto>=0?'var(--green)':'var(--red)'}">${finFmt(r.lucro_bruto)}</td>
      <td style="padding:.45rem .5rem;text-align:center">${fmtMargem(r.margem)}</td>
    </tr>`).join('');

  const lucroBrutoTotal = T.lucro_bruto;
  el.innerHTML = `
    <div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:.8rem">
      <thead><tr style="color:var(--txt3);border-bottom:2px solid rgba(255,255,255,.12);font-size:.72rem;text-transform:uppercase;letter-spacing:.04em">
        <th style="padding:.5rem;text-align:left;font-weight:600">Condomínio</th>
        <th style="padding:.5rem;text-align:right;font-weight:600">Mensalidade</th>
        <th style="padding:.5rem;text-align:right;font-weight:600">Recebido</th>
        <th style="padding:.5rem;text-align:right;font-weight:600">A receber</th>
        <th style="padding:.5rem;text-align:right;font-weight:600">Custos</th>
        <th style="padding:.5rem;text-align:center;font-weight:600">Itens (C/OS)</th>
        <th style="padding:.5rem;text-align:right;font-weight:600">Lucro bruto</th>
        <th style="padding:.5rem;text-align:center;font-weight:600">Margem</th>
      </tr></thead>
      <tbody>${rows}</tbody>
      <tfoot><tr style="border-top:2px solid rgba(255,255,255,.15);background:rgba(255,255,255,.03)">
        <td style="padding:.55rem .5rem;font-weight:700">TOTAL (${d.lucratividade.length} cond.)</td>
        <td></td>
        <td style="padding:.55rem .5rem;text-align:right;font-weight:700;color:var(--green)">${finFmt(T.recebido)}</td>
        <td style="padding:.55rem .5rem;text-align:right;font-weight:700">${T.a_receber>0?finFmt(T.a_receber):'—'}</td>
        <td style="padding:.55rem .5rem;text-align:right;font-weight:700;color:var(--red)">${finFmt(T.custos)}</td>
        <td></td>
        <td style="padding:.55rem .5rem;text-align:right;font-weight:700;color:${lucroBrutoTotal>=0?'var(--green)':'var(--red)'}">${finFmt(lucroBrutoTotal)}</td>
        <td style="padding:.55rem .5rem;text-align:center">${fmtMargem(T.margem)}</td>
      </tr></tfoot>
    </table></div>`;
}

// ── Hook no switchTab ────────────────────────────────────────────────────
(function() {
  const orig = window.switchTab;
  window.switchTab = function(n) {
    orig(n);
    if (n === 'financeiro') loadFinanceiro();
    if (n === 'orcamento') loadOrcamento();
  };
})();

// ── Fecha modais ao clicar fora ──────────────────────────────────────────
['modalFinPag','modalFinHist','modalFinCusto','modalFinServico'].forEach(id => {
  const el = document.getElementById(id);
  if (el) el.addEventListener('click', function(e) { if (e.target === this) this.style.display = 'none'; });
});

// ═══════════════════════════════════════════════════════════════════════════
// MÓDULO ORÇAMENTO
// ═══════════════════════════════════════════════════════════════════════════
let _orcLoaded = false;
let _orcProdutos = [], _orcServicos = [], _orcKits = [], _orcVendedores = [], _orcCondominios = [];
let _orcKitItensTemp = [];
let _orcItensModal = [], _orcItensModalKey = 0, _orcFirstKitId = null;

const orcFmt = v => 'R$ ' + parseFloat(v||0).toLocaleString('pt-BR',{minimumFractionDigits:2,maximumFractionDigits:2});
const orcParseMoeda = s => parseFloat(String(s).replace(/[^\d,.-]/g,'').replace(',','.')) || 0;

const ORC_STATUS_BADGE = {
  rascunho: '<span style="background:rgba(107,143,173,.2);color:var(--txt2);border-radius:20px;padding:.15rem .6rem;font-size:.7rem;font-weight:700">Rascunho</span>',
  enviado:  '<span style="background:rgba(0,180,255,.2);color:var(--cyan);border-radius:20px;padding:.15rem .6rem;font-size:.7rem;font-weight:700">Enviado</span>',
  aprovado: '<span style="background:rgba(0,217,126,.2);color:var(--green);border-radius:20px;padding:.15rem .6rem;font-size:.7rem;font-weight:700">Aprovado</span>',
  reprovado:'<span style="background:rgba(240,68,90,.2);color:var(--red);border-radius:20px;padding:.15rem .6rem;font-size:.7rem;font-weight:700">Reprovado</span>',
  cancelado:'<span style="background:rgba(240,68,90,.15);color:var(--red);border-radius:20px;padding:.15rem .6rem;font-size:.7rem;font-weight:600">Cancelado</span>',
  expirado: '<span style="background:rgba(245,166,35,.15);color:var(--amber);border-radius:20px;padding:.15rem .6rem;font-size:.7rem;font-weight:600">Expirado</span>',
};

function switchOrcSub(sub) {
  ['orcamentos','catalogo','comissoes','metas','dashboard'].forEach(s => {
    document.getElementById('orcSub-'+s).classList.toggle('active', s === sub);
    document.getElementById('orcPane-'+s).style.display = s === sub ? '' : 'none';
  });
  if (sub === 'catalogo') { switchOrcCatSub('produtos'); loadOrcProdutos(); }
  if (sub === 'comissoes') loadOrcComissoes();
  if (sub === 'metas') loadOrcMetas();
}

function switchOrcCatSub(sub) {
  ['produtos','servicos','kits','condicoes'].forEach(s => {
    document.getElementById('orcCatSub-'+s).classList.toggle('active', s === sub);
    document.getElementById('orcCatPane-'+s).style.display = s === sub ? '' : 'none';
  });
  if (sub === 'produtos') loadOrcProdutos();
  if (sub === 'servicos') loadOrcServicos();
  if (sub === 'kits') loadOrcKits();
  if (sub === 'condicoes') loadOrcCondicoes();
}

let _orcCondicoes = [];
async function loadOrcCondicoes() {
  const d = await api('orc_condicoes_pag_get');
  _orcCondicoes = d.condicoes || [];
  const el = document.getElementById('orcCondicoesEdit');
  if (el) el.value = _orcCondicoes.join('\n');
  _orcPreencherSelectCondicoes();
}

function _orcPreencherSelectCondicoes() {
  const sels = ['orcCondicao'];
  sels.forEach(id => {
    const s = document.getElementById(id);
    if (!s) return;
    const cur = s.value;
    s.innerHTML = '<option value="">— Selecione —</option>'
      + _orcCondicoes.map(c => `<option value="${escHtml(c)}">${escHtml(c)}</option>`).join('');
    s.value = cur;
  });
}

async function salvarCondicoesPag() {
  const raw = document.getElementById('orcCondicoesEdit').value;
  const lista = raw.split('\n').map(s => s.trim()).filter(Boolean);
  const r = await post('orc_condicoes_pag_save', {condicoes: lista});
  if (r.error) { toast(r.error, 'err'); return; }
  _orcCondicoes = lista;
  _orcPreencherSelectCondicoes();
  toast('Condições salvas!', 'ok');
}

async function loadOrcamento() {
  if (_orcLoaded) return;
  _orcLoaded = true;
  // Inicializa mês default
  const mesEl = document.getElementById('orcFiltroMes');
  if (!mesEl.value) mesEl.value = new Date().toISOString().slice(0,7);
  document.getElementById('orcDashMes').value = new Date().toISOString().slice(0,7);
  document.getElementById('orcMetaFiltroMes').value = new Date().toISOString().slice(0,7);

  await Promise.all([_orcCarregarVendedores(), _orcCarregarCondominios(), _orcCarregarKitsSelect()]);
  loadOrcamentos();
}

async function _orcCarregarVendedores() {
  const d = await api('orc_vendedores_listar');
  _orcVendedores = d.vendedores || [];
  const opts = '<option value="">— Todos —</option>' + _orcVendedores.map(v => `<option value="${v.id}">${escHtml(v.nome)}</option>`).join('');
  ['orcFiltroVendedor','orcComFiltroVendedor'].forEach(id => { const el = document.getElementById(id); if(el) el.innerHTML = opts; });
  const optsSemTodos = '<option value="">— Sem vendedor —</option>' + _orcVendedores.map(v => `<option value="${v.id}">${escHtml(v.nome)}</option>`).join('');
  ['orcVendedorId'].forEach(id => { const el = document.getElementById(id); if(el) el.innerHTML = optsSemTodos; });
  const optsMeta = '<option value="">— Global (todos) —</option>' + _orcVendedores.map(v => `<option value="${v.id}">${escHtml(v.nome)}</option>`).join('');
  ['orcMetaVendedor'].forEach(id => { const el = document.getElementById(id); if(el) el.innerHTML = optsMeta; });
}

async function _orcCarregarCondominios() {
  const d = await api('orc_condominios_listar');
  _orcCondominios = d.condominios || [];
  const opts = '<option value="">— Nenhum (lead) —</option>' + _orcCondominios.map(c => `<option value="${c.id}">${escHtml(c.nome)}</option>`).join('');
  document.getElementById('orcCondominioId').innerHTML = opts;
}

async function _orcCarregarKitsSelect() {
  const [dk, dp, ds, dc] = await Promise.all([api('orc_kits_listar'), api('orc_produtos_listar'), api('orc_servicos_listar'), api('orc_condicoes_pag_get')]);
  _orcKits      = dk.kits     || [];
  _orcProdutos  = dp.produtos || [];
  _orcServicos  = ds.servicos || [];
  _orcCondicoes = dc.condicoes || [];
  _orcPopularAddSelects();
  _orcPreencherSelectCondicoes();
}

function _orcPopularAddSelects() {
  const atv = arr => arr.filter(x => x.ativo != '0' && x.ativo != 0);
  const el  = id  => document.getElementById(id);
  if (el('orcAddKitSel'))  el('orcAddKitSel').innerHTML  = '<option value="">— Kit —</option>'     + atv(_orcKits).map(k    => `<option value="${k.id}">${escHtml(k.nome)}</option>`).join('');
  if (el('orcAddProdSel')) el('orcAddProdSel').innerHTML = '<option value="">— Produto —</option>' + atv(_orcProdutos).map(p => `<option value="${p.id}">${escHtml(p.nome)}</option>`).join('');
  if (el('orcAddServSel')) el('orcAddServSel').innerHTML = '<option value="">— Serviço —</option>' + atv(_orcServicos).map(s => `<option value="${s.id}">${escHtml(s.nome)}</option>`).join('');
}

// ── Item builder inline do modal ────────────────────────────────────────────
function orcAdicionarKit() {
  const kitId = document.getElementById('orcAddKitSel').value;
  if (!kitId) return;
  const k = _orcKits.find(x => x.id == kitId);
  if (!k) return;
  if (_orcFirstKitId === null) _orcFirstKitId = parseInt(kitId);
  const campo = document.getElementById('orcMensalidadeProposta');
  if (k.mensalidade && campo && !campo.value) campo.value = parseFloat(k.mensalidade).toFixed(2).replace('.', ',');
  const itens = k.itens || [];
  if (!itens.length) {
    _orcItensModal.push({ _key:++_orcItensModalKey, tipo:'personalizado', produto_id:null, servico_id:null, descricao:k.nome, quantidade:1, valor_unitario:parseFloat(k.mensalidade||0), desconto_item_pct:0, custo_unitario:0 });
  } else {
    itens.forEach(it => _orcItensModal.push({ _key:++_orcItensModalKey, tipo:it.tipo, produto_id:it.produto_id||null, servico_id:it.servico_id||null, descricao:it.nome||it.descricao||k.nome, quantidade:parseFloat(it.quantidade)||1, valor_unitario:parseFloat(it.valor_unitario)||0, desconto_item_pct:0, custo_unitario:parseFloat(it.custo_unitario||0) }));
  }
  document.getElementById('orcAddKitSel').value = '';
  orcRenderItensModal();
}

function orcAdicionarProduto() {
  const prodId = document.getElementById('orcAddProdSel').value;
  if (!prodId) return;
  const p = _orcProdutos.find(x => x.id == prodId);
  if (!p) return;
  _orcItensModal.push({ _key:++_orcItensModalKey, tipo:'produto', produto_id:parseInt(prodId), servico_id:null, descricao:p.nome, quantidade:1, valor_unitario:parseFloat(p.preco_venda)||0, desconto_item_pct:0, custo_unitario:parseFloat(p.custo_unitario||0) });
  document.getElementById('orcAddProdSel').value = '';
  orcRenderItensModal();
}

function orcAdicionarServico() {
  const servId = document.getElementById('orcAddServSel').value;
  if (!servId) return;
  const s = _orcServicos.find(x => x.id == servId);
  if (!s) return;
  _orcItensModal.push({ _key:++_orcItensModalKey, tipo:'servico', produto_id:null, servico_id:parseInt(servId), descricao:s.nome, quantidade:1, valor_unitario:parseFloat(s.valor_unitario)||0, desconto_item_pct:0, custo_unitario:parseFloat(s.custo_interno||0) });
  document.getElementById('orcAddServSel').value = '';
  orcRenderItensModal();
}

function orcRemoverItemModal(key) {
  _orcItensModal = _orcItensModal.filter(i => i._key !== key);
  orcRenderItensModal();
}

function _orcUpdateItemQty(key, val) { const i = _orcItensModal.find(x => x._key === key); if (i) { i.quantidade = parseFloat(val) || 1; orcRenderItensTotal(); } }
function _orcUpdateItemVal(key, val) { const i = _orcItensModal.find(x => x._key === key); if (i) { i.valor_unitario = orcParseMoeda(val); orcRenderItensTotal(); } }

function orcRenderItensModal() {
  const wrap = document.getElementById('orcItensModalWrap');
  if (!wrap) return;
  if (!_orcItensModal.length) {
    wrap.innerHTML = '<div style="font-size:.78rem;color:var(--txt3);padding:.4rem 0">Nenhum item. Use os botões acima para montar o orçamento.</div>';
    const tot = document.getElementById('orcItensModalTotal'); if (tot) tot.innerHTML = '';
    return;
  }
  const badge = t => ({produto:'<span style="background:rgba(0,180,255,.15);color:#7ab8ff;font-size:.58rem;padding:.1rem .3rem;border-radius:3px;font-weight:700">PROD</span>',servico:'<span style="background:rgba(0,217,126,.15);color:#00d97e;font-size:.58rem;padding:.1rem .3rem;border-radius:3px;font-weight:700">SERV</span>'})[t]||'<span style="background:rgba(255,170,0,.15);color:#ffaa00;font-size:.58rem;padding:.1rem .3rem;border-radius:3px;font-weight:700">ITEM</span>';
  const ss = 'background:rgba(255,255,255,.05);border:1px solid var(--rim);border-radius:4px;padding:.22rem .4rem;color:var(--txt);font-size:.78rem;outline:none';
  const rows = _orcItensModal.map(it => `
    <tr>
      <td style="padding:.3rem .4rem;font-size:.78rem">${badge(it.tipo)} ${escHtml(it.descricao)}</td>
      <td style="padding:.3rem .4rem;width:62px"><input type="number" min="0.001" step="any" value="${it.quantidade}" style="${ss};width:58px;text-align:center" oninput="_orcUpdateItemQty(${it._key},this.value)"></td>
      <td style="padding:.3rem .4rem;width:92px"><input type="text" value="${parseFloat(it.valor_unitario).toLocaleString('pt-BR',{minimumFractionDigits:2,maximumFractionDigits:2})}" style="${ss};width:88px;text-align:right" oninput="_orcUpdateItemVal(${it._key},this.value)"></td>
      <td data-rowtotal="${it._key}" style="padding:.3rem .5rem;text-align:right;font-size:.78rem;font-weight:600;color:var(--cyan);white-space:nowrap">${orcFmt(it.quantidade*it.valor_unitario*(1-(it.desconto_item_pct||0)/100))}</td>
      <td style="padding:.3rem .4rem"><button type="button" onclick="orcRemoverItemModal(${it._key})" style="background:rgba(255,60,60,.08);border:1px solid rgba(255,60,60,.2);border-radius:4px;color:var(--red);padding:.18rem .45rem;font-size:.72rem;cursor:pointer;line-height:1">✕</button></td>
    </tr>`).join('');
  wrap.innerHTML = `<table style="width:100%;border-collapse:collapse">
    <thead><tr style="border-bottom:1px solid rgba(255,255,255,.1);font-size:.65rem;text-transform:uppercase;color:var(--txt3)">
      <th style="padding:.3rem .4rem;text-align:left;font-weight:600">Item</th>
      <th style="padding:.3rem .4rem;text-align:center;font-weight:600">Qtd</th>
      <th style="padding:.3rem .4rem;text-align:right;font-weight:600">Unit. (R$)</th>
      <th style="padding:.3rem .4rem;text-align:right;font-weight:600">Total</th>
      <th></th>
    </tr></thead><tbody>${rows}</tbody></table>`;
  orcRenderItensTotal();
}

function orcRenderItensTotal() {
  let tot = 0;
  _orcItensModal.forEach(i => {
    const rt = i.quantidade * i.valor_unitario * (1 - (i.desconto_item_pct || 0) / 100);
    tot += rt;
    const el = document.querySelector(`[data-rowtotal="${i._key}"]`);
    if (el) el.textContent = orcFmt(rt);
  });
  const el = document.getElementById('orcItensModalTotal');
  if (el) el.innerHTML = tot > 0 ? `Total dos itens: <strong style="color:var(--cyan)">${orcFmt(tot)}</strong>` : '';
}

// ── ORÇAMENTOS LIST ─────────────────────────────────────────────────────
async function loadOrcamentos() {
  const status   = document.getElementById('orcFiltroStatus').value;
  const vendedor = document.getElementById('orcFiltroVendedor').value;
  const mes      = document.getElementById('orcFiltroMes').value;
  let qs = 'orc_orcamentos_listar';
  const p = [];
  if (status)   p.push('status='+encodeURIComponent(status));
  if (vendedor) p.push('vendedor_id='+vendedor);
  if (mes)      p.push('periodo='+mes);
  if (p.length) qs += '&' + p.join('&');

  document.getElementById('orcTabelaOrcamentos').innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  const d = await api(qs);
  const orcs = d.orcamentos || [];
  if (!orcs.length) { document.getElementById('orcTabelaOrcamentos').innerHTML = '<div class="empty">Nenhum orçamento encontrado</div>'; return; }

  const rows = orcs.map(o => `
    <tr style="border-bottom:1px solid rgba(255,255,255,.05)">
      <td style="padding:.45rem .5rem;font-size:.8rem;font-weight:700;color:var(--cyan)">${escHtml(o.numero)}</td>
      <td style="padding:.45rem .5rem;font-size:.8rem">${escHtml(o.cliente_nome)}</td>
      <td style="padding:.45rem .5rem;font-size:.8rem;color:var(--txt2)">${o.vendedor_nome ? escHtml(o.vendedor_nome) : '<span style="color:var(--txt3)">—</span>'}</td>
      <td style="padding:.45rem .5rem">${ORC_STATUS_BADGE[o.status] || o.status}</td>
      <td style="padding:.45rem .5rem;text-align:right;font-size:.82rem;font-weight:600">${orcFmt(o.total)}</td>
      <td style="padding:.45rem .5rem;text-align:center;font-size:.75rem;color:var(--txt3)">${o.validade || '—'}</td>
      <td style="padding:.45rem .5rem;text-align:right">
        <div style="display:flex;gap:.4rem;justify-content:flex-end;flex-wrap:wrap">
          <button class="btn" style="padding:.28rem .6rem;font-size:.72rem" onclick="orcAbrirItens(${o.id})">Itens</button>
          ${o.status==='rascunho'||o.status==='enviado' ? `<button class="btn" style="padding:.28rem .6rem;font-size:.72rem" onclick="orcEditarOrcamento(${o.id})">✏️</button>` : ''}
          ${o.status==='enviado' ? `<button class="btn btn-success" style="padding:.28rem .6rem;font-size:.72rem" onclick="orcAltStatus(${o.id},'aprovado','${escHtml(o.numero)}')">✅</button><button class="btn btn-danger" style="padding:.28rem .6rem;font-size:.72rem" onclick="orcAltStatus(${o.id},'reprovado','${escHtml(o.numero)}')">❌</button>` : ''}
          ${o.status==='rascunho' ? `<button class="btn btn-danger" style="padding:.28rem .6rem;font-size:.72rem" onclick="orcExcluir(${o.id},'${escHtml(o.numero)}')">🗑</button>` : ''}
          ${o.token_aprovacao ? `<button class="btn" style="padding:.28rem .6rem;font-size:.72rem;background:rgba(0,180,255,.1)" onclick="orcCopyLink('${o.token_aprovacao}')">🔗</button>` : ''}
          <button class="btn" style="padding:.28rem .6rem;font-size:.72rem;background:rgba(0,180,255,.08)" onclick="orcAbrirProposta(${o.id},'${o.token_aprovacao||''}')" title="Ver proposta / PDF">📄</button>
          ${o.status==='aprovado' && !o.condominio_id ? `<button class="btn" style="padding:.28rem .6rem;font-size:.72rem;background:rgba(0,217,126,.1);border-color:rgba(0,217,126,.3);color:var(--green)" onclick="orcAbrirConverterLead(${o.id},'${escHtml(o.cliente_nome)}')" title="Converter lead em condomínio">🏢</button>` : ''}
        </div>
      </td>
    </tr>`).join('');

  document.getElementById('orcTabelaOrcamentos').innerHTML = `
    <div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:.8rem">
      <thead><tr style="color:var(--txt3);border-bottom:2px solid rgba(255,255,255,.12);font-size:.72rem;text-transform:uppercase;letter-spacing:.04em">
        <th style="padding:.5rem;text-align:left">Número</th>
        <th style="padding:.5rem;text-align:left">Cliente</th>
        <th style="padding:.5rem;text-align:left">Vendedor</th>
        <th style="padding:.5rem;text-align:left">Status</th>
        <th style="padding:.5rem;text-align:right">Total</th>
        <th style="padding:.5rem;text-align:center">Validade</th>
        <th style="padding:.5rem;text-align:right">Ações</th>
      </tr></thead>
      <tbody>${rows}</tbody>
    </table></div>`;
}

function orcNovoOrcamento() {
  document.getElementById('orcModalTitulo').textContent = 'Novo Orçamento';
  document.getElementById('orc_id').value = '';
  document.getElementById('orcClienteNome').value = '';
  document.getElementById('orcClienteContato').value = '';
  document.getElementById('orcClienteTelefone').value = '';
  document.getElementById('orcClienteEndereco').value = '';
  document.getElementById('orcCondominioId').value = '';
  document.getElementById('orcVendedorId').value = '';
  _orcItensModal = []; _orcFirstKitId = null; orcRenderItensModal();
  const v = new Date(); v.setDate(v.getDate()+30);
  document.getElementById('orcValidade').value = v.toISOString().slice(0,10);
  document.getElementById('orcDiasExec').value = 1;
  document.getElementById('orcDespDesloc').value = '';
  document.getElementById('orcDescontoPct').value = '';
  document.getElementById('orcDescontoVal').value = '';
  document.getElementById('orcCondicao').value = '';
  document.getElementById('orcObsInterna').value = '';
  document.getElementById('orcObsCliente').value = '';
  document.getElementById('orcMensalidadeProposta').value = '';
  if (!_orcCondicoes.length) loadOrcCondicoes(); else _orcPreencherSelectCondicoes();
  openModal('modalOrc');
}

async function orcEditarOrcamento(id) {
  const d = await api('orc_orcamento_get&id='+id);
  if (d.error) { toast(d.error,'err'); return; }
  const o = d.orcamento;
  document.getElementById('orcModalTitulo').textContent = 'Editar — ' + o.numero;
  document.getElementById('orc_id').value = o.id;
  document.getElementById('orcClienteNome').value = o.cliente_nome || '';
  document.getElementById('orcClienteContato').value = o.cliente_contato || '';
  document.getElementById('orcClienteTelefone').value = o.cliente_telefone || '';
  document.getElementById('orcClienteEndereco').value = o.cliente_endereco || '';
  document.getElementById('orcCondominioId').value = o.condominio_id || '';
  document.getElementById('orcVendedorId').value = o.vendedor_id || '';
  document.getElementById('orcValidade').value = o.validade || '';
  document.getElementById('orcDiasExec').value = o.dias_execucao || 1;
  document.getElementById('orcDespDesloc').value = o.despesa_deslocamento > 0 ? o.despesa_deslocamento : '';
  document.getElementById('orcDescontoPct').value = o.desconto_pct > 0 ? o.desconto_pct : '';
  document.getElementById('orcDescontoVal').value = o.desconto_valor > 0 ? o.desconto_valor : '';
  document.getElementById('orcObsInterna').value = o.obs_interna || '';
  document.getElementById('orcObsCliente').value = o.obs_cliente || '';
  document.getElementById('orcMensalidadeProposta').value = o.mensalidade_proposta > 0 ? parseFloat(o.mensalidade_proposta).toFixed(2).replace('.',',') : '';
  if (!_orcCondicoes.length) await loadOrcCondicoes(); else _orcPreencherSelectCondicoes();
  document.getElementById('orcCondicao').value = o.condicao_pagamento || '';
  _orcFirstKitId = o.kit_id || null;
  _orcItensModal = (d.itens || []).map(it => ({ _key:++_orcItensModalKey, tipo:it.tipo, produto_id:it.produto_id||null, servico_id:it.servico_id||null, descricao:it.descricao, quantidade:parseFloat(it.quantidade)||1, valor_unitario:parseFloat(it.valor_unitario)||0, desconto_item_pct:parseFloat(it.desconto_item_pct)||0, custo_unitario:parseFloat(it.custo_unitario||0) }));
  if (!_orcProdutos.length || !_orcServicos.length) await _orcCarregarKitsSelect(); else _orcPopularAddSelects();
  orcRenderItensModal();
  openModal('modalOrc');
}

async function salvarOrcamento() {
  const btn = document.getElementById('btnSalvarOrc');
  btn.disabled = true; btn.textContent = 'Salvando…';
  const body = {
    id: document.getElementById('orc_id').value || null,
    cliente_nome: document.getElementById('orcClienteNome').value.trim(),
    cliente_contato: document.getElementById('orcClienteContato').value.trim(),
    cliente_telefone: document.getElementById('orcClienteTelefone').value.trim(),
    cliente_endereco: document.getElementById('orcClienteEndereco').value.trim(),
    condominio_id: document.getElementById('orcCondominioId').value || null,
    vendedor_id: document.getElementById('orcVendedorId').value || null,
    kit_id: _orcFirstKitId,
    kit_quantidade: 1,
    validade: document.getElementById('orcValidade').value || null,
    dias_execucao: parseInt(document.getElementById('orcDiasExec').value) || 1,
    despesa_deslocamento: orcParseMoeda(document.getElementById('orcDespDesloc').value),
    desconto_pct: orcParseMoeda(document.getElementById('orcDescontoPct').value),
    desconto_valor: orcParseMoeda(document.getElementById('orcDescontoVal').value),
    condicao_pagamento: document.getElementById('orcCondicao').value.trim(),
    obs_interna: document.getElementById('orcObsInterna').value.trim(),
    obs_cliente: document.getElementById('orcObsCliente').value.trim(),
    mensalidade_proposta: orcParseMoeda(document.getElementById('orcMensalidadeProposta').value) || null,
  };
  if (!body.cliente_nome) { toast('Informe o nome do cliente','warn'); btn.disabled=false; btn.textContent='💾 Salvar'; return; }
  const r = await post('orc_orcamento_salvar', body);
  if (r.error) { toast(r.error,'err'); btn.disabled=false; btn.textContent='💾 Salvar'; return; }
  // Salvar itens
  const itensPayload = _orcItensModal.map(i => ({ tipo:i.tipo, produto_id:i.produto_id, servico_id:i.servico_id, descricao:i.descricao, quantidade:i.quantidade, valor_unitario:i.valor_unitario, desconto_item_pct:i.desconto_item_pct||0, custo_unitario:i.custo_unitario||0 }));
  const ri = await post('orc_itens_salvar', { orcamento_id: r.id, itens: itensPayload });
  btn.disabled = false; btn.textContent = '💾 Salvar';
  if (ri.error) { toast('Cabeçalho salvo, mas erro nos itens: ' + ri.error, 'warn'); return; }
  toast('Orçamento salvo!','ok');
  closeModal('modalOrc');
  loadOrcamentos();
}

async function orcExcluir(id, numero) {
  if (!confirm(`Excluir o orçamento ${numero}?`)) return;
  const r = await post('orc_orcamento_excluir', {id});
  if (r.error) { toast(r.error,'err'); return; }
  toast('Orçamento excluído','ok');
  loadOrcamentos();
}

async function orcAltStatus(id, status, numero) {
  const label = status === 'aprovado' ? 'Aprovar' : status === 'reprovado' ? 'Reprovar' : 'Cancelar';
  const obs = prompt(`${label} orçamento ${numero}\nObservação (opcional):`);
  if (obs === null) return; // cancelou
  const r = await post('orc_orcamento_status', {id, status, obs: obs.trim()});
  if (r.error) { toast(r.error,'err'); return; }
  toast(`Orçamento ${status}!`, status === 'aprovado' ? 'ok' : 'warn');
  loadOrcamentos();
}

function orcCopyLink(token) {
  const url = location.origin + '/aquaiot-v2/orcamento.php?t=' + token;
  navigator.clipboard.writeText(url).then(() => toast('Link copiado!','ok')).catch(() => toast(url,'warn'));
}

function orcAbrirProposta(id, token) {
  const url = token ? 'proposta.php?t=' + token : 'proposta.php?id=' + id;
  window.open(url, '_blank');
}

function orcAbrirConverterLead(id, clienteNome) {
  document.getElementById('leadOrcId').value  = id;
  document.getElementById('leadCondNome').value = clienteNome || '';
  document.getElementById('leadCondTipo').value = 'residencial';
  openModal('modalOrcConverterLead');
}
async function confirmarConverterLead() {
  const id   = parseInt(document.getElementById('leadOrcId').value);
  const nome = document.getElementById('leadCondNome').value.trim();
  const tipo = document.getElementById('leadCondTipo').value;
  if (!nome) { toast('Informe o nome do condomínio','err'); return; }
  const btn = document.getElementById('btnConverterLead');
  btn.disabled = true; btn.innerHTML = '<span class="spinner"></span>';
  const r = await post('orc_converter_lead', {id, nome, tipo});
  btn.disabled = false; btn.textContent = '🏢 Criar Condomínio';
  if (r.error) { toast(r.error,'err'); return; }
  toast('Condomínio "' + r.nome + '" criado e vinculado!', 'ok');
  closeModal('modalOrcConverterLead');
  loadOrcamentos();
}

function orcExportCsv(tipo) {
  const mesEl = tipo === 'orcamentos' ? document.getElementById('orcFiltroMes') : document.getElementById('orcComFiltroMes');
  const mes = mesEl ? mesEl.value : '';
  let url = 'api/?action=orc_export_csv&tipo=' + tipo;
  if (mes) url += '&mes=' + mes;
  window.open(url, '_blank');
}

// ── ITENS ───────────────────────────────────────────────────────────────
async function orcAbrirItens(orcId) {
  document.getElementById('orcItens_orcId').value = orcId;
  document.getElementById('orcItensTabela').innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  document.getElementById('orcItensTotais').innerHTML = '';
  const d = await api('orc_orcamento_get&id='+orcId);
  if (d.error) { toast(d.error,'err'); return; }
  document.getElementById('orcItensNumero').textContent = d.orcamento.numero;
  const podeEditar = ['rascunho','enviado'].includes(d.orcamento.status);
  document.getElementById('btnOrcEnviar').style.display = podeEditar && d.orcamento.status === 'rascunho' ? '' : 'none';
  _orcRenderItens(d, podeEditar);
  openModal('modalOrcItens');
}

function _orcRenderItens(d, podeEditar) {
  const itens = d.itens || [];
  const T = d.totais || {};
  if (!itens.length) {
    document.getElementById('orcItensTabela').innerHTML = '<div class="empty">Nenhum item adicionado</div>';
  } else {
    const rows = itens.map(it => `
      <tr style="border-bottom:1px solid rgba(255,255,255,.05)">
        <td style="padding:.4rem .5rem;font-size:.8rem">${escHtml(it.descricao)}</td>
        <td style="padding:.4rem .5rem;text-align:center;font-size:.78rem;color:var(--txt2)">${it.quantidade}</td>
        <td style="padding:.4rem .5rem;text-align:right;font-size:.78rem">${orcFmt(it.valor_unitario)}</td>
        <td style="padding:.4rem .5rem;text-align:center;font-size:.75rem;color:var(--txt3)">${it.desconto_item_pct > 0 ? it.desconto_item_pct+'%' : '—'}</td>
        <td style="padding:.4rem .5rem;text-align:right;font-size:.8rem;font-weight:600">${orcFmt(it.total_item)}</td>
        <td style="padding:.4rem .5rem;text-align:right">
          ${podeEditar ? `<button class="btn btn-danger" style="padding:.22rem .5rem;font-size:.7rem" onclick="orcExcluirItem(${it.id})">🗑</button>` : ''}
        </td>
      </tr>`).join('');
    document.getElementById('orcItensTabela').innerHTML = `
      <div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse">
        <thead><tr style="color:var(--txt3);border-bottom:2px solid rgba(255,255,255,.12);font-size:.72rem;text-transform:uppercase">
          <th style="padding:.45rem .5rem;text-align:left">Item</th>
          <th style="padding:.45rem .5rem;text-align:center">Qtd</th>
          <th style="padding:.45rem .5rem;text-align:right">Unit.</th>
          <th style="padding:.45rem .5rem;text-align:center">Desc.</th>
          <th style="padding:.45rem .5rem;text-align:right">Total</th>
          <th></th>
        </tr></thead>
        <tbody>${rows}</tbody>
      </table></div>`;
  }
  document.getElementById('orcItensTotais').innerHTML = `
    <div style="display:flex;flex-direction:column;gap:.3rem;align-items:flex-end">
      <div style="font-size:.8rem;color:var(--txt2)">Subtotal: <strong style="color:var(--txt)">${orcFmt(T.subtotal)}</strong></div>
      ${T.desconto>0 ? `<div style="font-size:.8rem;color:var(--red)">Desconto: -${orcFmt(T.desconto)}</div>` : ''}
      ${T.despesa_deslocamento>0 ? `<div style="font-size:.8rem;color:var(--txt2)">Deslocamento: +${orcFmt(T.despesa_deslocamento)}</div>` : ''}
      <div style="font-size:1rem;font-weight:800;color:var(--cyan)">Total: ${orcFmt(T.total)}</div>
      ${T.margem_bruta!==null ? `<div style="font-size:.75rem;color:var(--txt3)">Margem bruta: <span style="color:${T.margem_bruta>=30?'var(--green)':T.margem_bruta>=0?'var(--amber)':'var(--red)'};font-weight:700">${T.margem_bruta}%</span></div>` : ''}
    </div>`;

  // O4 — Histórico (timeline)
  const hist = d.historico || [];
  const histWrap = document.getElementById('orcHistoricoWrap');
  if (hist.length) {
    histWrap.style.display = '';
    const HIST_ICON = {criado:'📝',enviado:'📧',aprovado:'✅',aprovado_cliente:'🖊️',reprovado:'❌',cancelado:'🚫',item_adicionado:'➕',item_removido:'🗑',itens_atualizados:'🔄',status:'🔁'};
    document.getElementById('orcHistoricoLista').innerHTML = hist.map(h => `
      <div style="display:flex;gap:.6rem;align-items:flex-start;padding:.35rem 0;border-bottom:1px solid rgba(255,255,255,.04)">
        <span style="font-size:.9rem;flex-shrink:0">${HIST_ICON[h.tipo] || '•'}</span>
        <div style="flex:1;min-width:0">
          <div style="font-size:.78rem;color:var(--txt)">${escHtml(h.descricao)}</div>
          <div style="font-size:.68rem;color:var(--txt3);margin-top:.15rem">${escHtml(h.usuario_nome||'Sistema')} · ${(h.criado_em||'').replace('T',' ').slice(0,16)}</div>
        </div>
      </div>`).join('');
  } else {
    histWrap.style.display = 'none';
  }
}

async function orcExcluirItem(itemId) {
  if (!confirm('Remover este item?')) return;
  const orcId = document.getElementById('orcItens_orcId').value;
  const r = await post('orc_itens_salvar', {orcamento_id: orcId, excluir_id: itemId});
  if (r.error) { toast(r.error,'err'); return; }
  toast('Item removido','ok');
  const d = await api('orc_orcamento_get&id='+orcId);
  _orcRenderItens(d, true);
}

async function orcAbrirAddItem() {
  // Carrega produtos e serviços se necessário
  if (!_orcProdutos.length) { const d = await api('orc_produtos_listar'); _orcProdutos = d.produtos || []; }
  if (!_orcServicos.length) { const d = await api('orc_servicos_listar'); _orcServicos = d.servicos || []; }

  document.getElementById('orcItemTitulo').textContent = 'Adicionar Item';
  document.getElementById('orcItem_id').value = '';
  document.getElementById('orcItemTipo').value = 'produto';
  document.getElementById('orcItemDesc').value = '';
  document.getElementById('orcItemQtd').value = 1;
  document.getElementById('orcItemValUnit').value = '';
  document.getElementById('orcItemDescPct').value = '';
  orcItemTipoChange();
  openModal('modalOrcItem');
}

function orcItemTipoChange() {
  const tipo = document.getElementById('orcItemTipo').value;
  document.getElementById('orcItemProdWrap').style.display = tipo === 'produto' ? '' : 'none';
  document.getElementById('orcItemServWrap').style.display = tipo === 'servico' ? '' : 'none';
  if (tipo === 'produto') {
    const opts = '<option value="">— Selecione —</option>' + _orcProdutos.map(p => `<option value="${p.id}" data-preco="${p.preco_venda}">${escHtml(p.nome)}</option>`).join('');
    document.getElementById('orcItemProdId').innerHTML = opts;
  }
  if (tipo === 'servico') {
    const opts = '<option value="">— Selecione —</option>' + _orcServicos.map(s => `<option value="${s.id}" data-preco="${s.valor_unitario}">${escHtml(s.nome)}</option>`).join('');
    document.getElementById('orcItemServId').innerHTML = opts;
  }
}

function orcItemProdChange() {
  const sel = document.getElementById('orcItemProdId');
  const opt = sel.options[sel.selectedIndex];
  if (opt && opt.dataset.preco) document.getElementById('orcItemValUnit').value = parseFloat(opt.dataset.preco).toFixed(2);
  document.getElementById('orcItemDesc').value = opt ? opt.text : '';
}
function orcItemServChange() {
  const sel = document.getElementById('orcItemServId');
  const opt = sel.options[sel.selectedIndex];
  if (opt && opt.dataset.preco) document.getElementById('orcItemValUnit').value = parseFloat(opt.dataset.preco).toFixed(2);
  document.getElementById('orcItemDesc').value = opt ? opt.text : '';
}

async function salvarOrcItem() {
  const orcId = document.getElementById('orcItens_orcId').value;
  const tipo  = document.getElementById('orcItemTipo').value;
  const body = {
    orcamento_id: orcId,
    tipo,
    produto_id: tipo==='produto' ? (document.getElementById('orcItemProdId').value || null) : null,
    servico_id: tipo==='servico' ? (document.getElementById('orcItemServId').value || null) : null,
    descricao: document.getElementById('orcItemDesc').value.trim(),
    quantidade: parseFloat(document.getElementById('orcItemQtd').value) || 1,
    valor_unitario: orcParseMoeda(document.getElementById('orcItemValUnit').value),
    desconto_item_pct: orcParseMoeda(document.getElementById('orcItemDescPct').value),
  };
  if (!body.descricao) { toast('Informe a descrição do item','warn'); return; }
  const btn = document.getElementById('btnSalvarOrcItem');
  btn.disabled = true;
  const r = await post('orc_itens_salvar', body);
  btn.disabled = false;
  if (r.error) { toast(r.error,'err'); return; }
  toast('Item adicionado!','ok');
  closeModal('modalOrcItem');
  const d = await api('orc_orcamento_get&id='+orcId);
  _orcRenderItens(d, true);
}

async function enviarOrcamento() {
  const orcId = document.getElementById('orcItens_orcId').value;
  if (!confirm('Enviar esta proposta ao cliente? O status será alterado para "Enviado" e um link de aprovação será gerado.')) return;
  const r = await post('orc_orcamento_enviar', {id: orcId});
  if (r.error) { toast(r.error,'err'); return; }
  toast('Proposta enviada!','ok');
  if (r.token) { orcCopyLink(r.token); }
  closeModal('modalOrcItens');
  loadOrcamentos();
}

// ── CATÁLOGO — PRODUTOS ─────────────────────────────────────────────────
async function loadOrcProdutos() {
  document.getElementById('orcTabelaProdutos').innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  const d = await api('orc_produtos_listar');
  _orcProdutos = d.produtos || [];
  if (!_orcProdutos.length) { document.getElementById('orcTabelaProdutos').innerHTML = '<div class="empty">Nenhum produto cadastrado</div>'; return; }
  const rows = _orcProdutos.map(p => `
    <tr style="border-bottom:1px solid rgba(255,255,255,.05)">
      <td style="padding:.45rem .5rem;font-size:.78rem;color:var(--txt3)">${p.sku||'—'}</td>
      <td style="padding:.45rem .5rem;font-size:.82rem;font-weight:600">${escHtml(p.nome)}</td>
      <td style="padding:.45rem .5rem;font-size:.78rem;color:var(--txt2)">${p.categoria}</td>
      <td style="padding:.45rem .5rem;text-align:right;font-size:.8rem;color:var(--txt2)">${orcFmt(p.custo_unitario)}</td>
      <td style="padding:.45rem .5rem;text-align:right;font-size:.8rem;font-weight:600">${orcFmt(p.preco_venda)}</td>
      <td style="padding:.45rem .5rem;text-align:center;font-size:.75rem;color:${p.ativo?'var(--green)':'var(--red)'}">${p.ativo?'Ativo':'Inativo'}</td>
      <td style="padding:.45rem .5rem;text-align:right">
        <button class="btn" style="padding:.25rem .6rem;font-size:.72rem" onclick="orcAbrirProduto(${p.id})">✏️</button>
        <button class="btn btn-danger" style="padding:.25rem .6rem;font-size:.72rem" onclick="orcExcluirProd(${p.id},'${escHtml(p.nome)}')">🗑</button>
      </td>
    </tr>`).join('');
  document.getElementById('orcTabelaProdutos').innerHTML = `
    <div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse">
      <thead><tr style="color:var(--txt3);border-bottom:2px solid rgba(255,255,255,.12);font-size:.72rem;text-transform:uppercase">
        <th style="padding:.45rem .5rem;text-align:left">SKU</th><th style="padding:.45rem .5rem;text-align:left">Nome</th>
        <th style="padding:.45rem .5rem;text-align:left">Cat.</th><th style="padding:.45rem .5rem;text-align:right">Custo</th>
        <th style="padding:.45rem .5rem;text-align:right">Preço Venda</th><th style="padding:.45rem .5rem;text-align:center">Status</th>
        <th style="padding:.45rem .5rem;text-align:right">Ações</th>
      </tr></thead><tbody>${rows}</tbody></table></div>`;
}

async function orcAbrirProduto(id) {
  document.getElementById('orcProdTitulo').textContent = id ? 'Editar Produto' : 'Novo Produto';
  document.getElementById('orcProd_id').value = id || '';
  if (id) {
    const p = _orcProdutos.find(x => x.id == id) || {};
    document.getElementById('orcProdSku').value = p.sku||'';
    document.getElementById('orcProdCat').value = p.categoria||'hardware';
    document.getElementById('orcProdNome').value = p.nome||'';
    document.getElementById('orcProdFornec').value = p.fornecedor||'';
    document.getElementById('orcProdCusto').value = p.custo_unitario||'';
    document.getElementById('orcProdPreco').value = p.preco_venda||'';
    document.getElementById('orcProdMargem').value = p.margem_minima_pct||20;
    document.getElementById('orcProdDesc').value = p.descricao||'';
  } else {
    ['orcProdSku','orcProdNome','orcProdFornec','orcProdCusto','orcProdPreco','orcProdDesc'].forEach(i => document.getElementById(i).value='');
    document.getElementById('orcProdCat').value = 'hardware';
    document.getElementById('orcProdMargem').value = 20;
  }
  openModal('modalOrcProduto');
}

async function salvarOrcProduto() {
  const btn = document.getElementById('btnSalvarOrcProd');
  btn.disabled = true;
  const r = await post('orc_produto_salvar', {
    id: document.getElementById('orcProd_id').value || null,
    sku: document.getElementById('orcProdSku').value.trim(),
    nome: document.getElementById('orcProdNome').value.trim(),
    categoria: document.getElementById('orcProdCat').value,
    fornecedor: document.getElementById('orcProdFornec').value.trim(),
    custo_unitario: orcParseMoeda(document.getElementById('orcProdCusto').value),
    preco_venda: orcParseMoeda(document.getElementById('orcProdPreco').value),
    margem_minima_pct: parseFloat(document.getElementById('orcProdMargem').value)||20,
    descricao: document.getElementById('orcProdDesc').value.trim(),
  });
  btn.disabled = false;
  if (r.error) { toast(r.error,'err'); return; }
  toast('Produto salvo!','ok');
  closeModal('modalOrcProduto');
  loadOrcProdutos();
}

async function orcExcluirProd(id, nome) {
  if (!confirm(`Excluir o produto "${nome}"?`)) return;
  const r = await post('orc_produto_excluir', {id});
  if (r.error) { toast(r.error,'err'); return; }
  toast('Produto excluído','ok');
  loadOrcProdutos();
}

// ── CATÁLOGO — SERVIÇOS ─────────────────────────────────────────────────
async function loadOrcServicos() {
  document.getElementById('orcTabelaServicos').innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  const d = await api('orc_servicos_listar');
  _orcServicos = d.servicos || [];
  if (!_orcServicos.length) { document.getElementById('orcTabelaServicos').innerHTML = '<div class="empty">Nenhum serviço cadastrado</div>'; return; }
  const rows = _orcServicos.map(s => `
    <tr style="border-bottom:1px solid rgba(255,255,255,.05)">
      <td style="padding:.45rem .5rem;font-size:.82rem;font-weight:600">${escHtml(s.nome)}</td>
      <td style="padding:.45rem .5rem;font-size:.78rem;color:var(--txt2)">${s.categoria}</td>
      <td style="padding:.45rem .5rem;text-align:right;font-size:.8rem;font-weight:600">${orcFmt(s.valor_unitario)} / ${s.unidade}</td>
      <td style="padding:.45rem .5rem;text-align:center;font-size:.75rem;color:${s.ativo?'var(--green)':'var(--red)'}">${s.ativo?'Ativo':'Inativo'}</td>
      <td style="padding:.45rem .5rem;text-align:right">
        <button class="btn" style="padding:.25rem .6rem;font-size:.72rem" onclick="orcAbrirServico(${s.id})">✏️</button>
        <button class="btn btn-danger" style="padding:.25rem .6rem;font-size:.72rem" onclick="orcExcluirServ(${s.id},'${escHtml(s.nome)}')">🗑</button>
      </td>
    </tr>`).join('');
  document.getElementById('orcTabelaServicos').innerHTML = `
    <div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse">
      <thead><tr style="color:var(--txt3);border-bottom:2px solid rgba(255,255,255,.12);font-size:.72rem;text-transform:uppercase">
        <th style="padding:.45rem .5rem;text-align:left">Nome</th><th style="padding:.45rem .5rem;text-align:left">Cat.</th>
        <th style="padding:.45rem .5rem;text-align:right">Valor</th><th style="padding:.45rem .5rem;text-align:center">Status</th>
        <th style="padding:.45rem .5rem;text-align:right">Ações</th>
      </tr></thead><tbody>${rows}</tbody></table></div>`;
}

async function orcAbrirServico(id) {
  document.getElementById('orcServTitulo').textContent = id ? 'Editar Serviço' : 'Novo Serviço';
  document.getElementById('orcServ_id').value = id || '';
  if (id) {
    const s = _orcServicos.find(x => x.id == id) || {};
    document.getElementById('orcServNome').value = s.nome||'';
    document.getElementById('orcServCat').value = s.categoria||'instalacao';
    document.getElementById('orcServUnid').value = s.unidade||'visita';
    document.getElementById('orcServValor').value = s.valor_unitario||'';
    document.getElementById('orcServCusto').value = s.custo_interno||'';
    document.getElementById('orcServDesc').value = s.descricao||'';
  } else {
    ['orcServNome','orcServValor','orcServCusto','orcServDesc'].forEach(i => document.getElementById(i).value='');
    document.getElementById('orcServCat').value = 'instalacao';
    document.getElementById('orcServUnid').value = 'visita';
  }
  openModal('modalOrcServico');
}

async function salvarOrcServico() {
  const btn = document.getElementById('btnSalvarOrcServ');
  btn.disabled = true;
  const r = await post('orc_servico_salvar', {
    id: document.getElementById('orcServ_id').value || null,
    nome: document.getElementById('orcServNome').value.trim(),
    categoria: document.getElementById('orcServCat').value,
    unidade: document.getElementById('orcServUnid').value,
    valor_unitario: orcParseMoeda(document.getElementById('orcServValor').value),
    custo_interno: orcParseMoeda(document.getElementById('orcServCusto').value),
    descricao: document.getElementById('orcServDesc').value.trim(),
  });
  btn.disabled = false;
  if (r.error) { toast(r.error,'err'); return; }
  toast('Serviço salvo!','ok');
  closeModal('modalOrcServico');
  loadOrcServicos();
}

async function orcExcluirServ(id, nome) {
  if (!confirm(`Excluir o serviço "${nome}"?`)) return;
  const r = await post('orc_servico_excluir', {id});
  if (r.error) { toast(r.error,'err'); return; }
  toast('Serviço excluído','ok');
  loadOrcServicos();
}

// ── CATÁLOGO — KITS ─────────────────────────────────────────────────────
async function loadOrcKits() {
  document.getElementById('orcTabelaKits').innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  const d = await api('orc_kits_listar');
  _orcKits = d.kits || [];
  if (!_orcKits.length) { document.getElementById('orcTabelaKits').innerHTML = '<div class="empty">Nenhum kit cadastrado</div>'; return; }
  const rows = _orcKits.map(k => `
    <tr style="border-bottom:1px solid rgba(255,255,255,.05)">
      <td style="padding:.45rem .5rem;font-size:.82rem;font-weight:600">${escHtml(k.nome)}</td>
      <td style="padding:.45rem .5rem;text-align:right;font-size:.8rem;color:var(--cyan)">${k.mensalidade ? orcFmt(k.mensalidade) + '/mês' : '—'}</td>
      <td style="padding:.45rem .5rem;text-align:right;font-size:.8rem;color:var(--amber)">${orcFmt(k.comissao_valor)}</td>
      <td style="padding:.45rem .5rem;text-align:center;font-size:.75rem;color:var(--txt3)">${k.qt_itens||0} itens</td>
      <td style="padding:.45rem .5rem;text-align:center;font-size:.75rem;color:${k.ativo?'var(--green)':'var(--red)'}">${k.ativo?'Ativo':'Inativo'}</td>
      <td style="padding:.45rem .5rem;text-align:right">
        <button class="btn" style="padding:.25rem .6rem;font-size:.72rem" onclick="orcAbrirKit(${k.id})">✏️</button>
        <button class="btn btn-danger" style="padding:.25rem .6rem;font-size:.72rem" onclick="orcExcluirKit(${k.id},'${escHtml(k.nome)}')">🗑</button>
      </td>
    </tr>`).join('');
  document.getElementById('orcTabelaKits').innerHTML = `
    <div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse">
      <thead><tr style="color:var(--txt3);border-bottom:2px solid rgba(255,255,255,.12);font-size:.72rem;text-transform:uppercase">
        <th style="padding:.45rem .5rem;text-align:left">Nome</th><th style="padding:.45rem .5rem;text-align:right">Mensalidade</th>
        <th style="padding:.45rem .5rem;text-align:right">Comissão</th>
        <th style="padding:.45rem .5rem;text-align:center">Itens</th><th style="padding:.45rem .5rem;text-align:center">Status</th>
        <th style="padding:.45rem .5rem;text-align:right">Ações</th>
      </tr></thead><tbody>${rows}</tbody></table></div>`;
}

async function orcAbrirKit(id) {
  if (!_orcProdutos.length) { const d = await api('orc_produtos_listar'); _orcProdutos = d.produtos || []; }
  if (!_orcServicos.length) { const d = await api('orc_servicos_listar'); _orcServicos = d.servicos || []; }

  document.getElementById('orcKitTitulo').textContent = id ? 'Editar Kit' : 'Novo Kit';
  document.getElementById('orcKit_id').value = id || '';
  _orcKitItensTemp = [];
  document.getElementById('orcKitItensData').value = '[]';

  if (id) {
    const k = _orcKits.find(x => x.id == id) || {};
    document.getElementById('orcKitNome').value = k.nome||'';
    document.getElementById('orcKitDesc').value = k.descricao||'';
    document.getElementById('orcKitComissao').value = k.comissao_valor||'';
    document.getElementById('orcKitMensalidade').value = k.mensalidade||'';
    if (k.itens) { _orcKitItensTemp = k.itens; }
    else {
      const kd = await api('orc_kits_listar');
      const kk = (kd.kits||[]).find(x => x.id == id);
      _orcKitItensTemp = kk && kk.itens ? kk.itens : [];
    }
  } else {
    ['orcKitNome','orcKitDesc','orcKitComissao','orcKitMensalidade'].forEach(i => document.getElementById(i).value='');
  }

  orcKitItemTipoChange();
  _orcRenderKitItens();
  openModal('modalOrcKit');
}

function orcKitItemTipoChange() {
  const tipo = document.getElementById('orcKitItemTipo').value;
  const lista = tipo === 'produto' ? _orcProdutos : _orcServicos;
  document.getElementById('orcKitItemRef').innerHTML = '<option value="">— Selecione —</option>' +
    lista.map(x => `<option value="${x.id}">${escHtml(x.nome)}</option>`).join('');
}

function orcKitAddItem() {
  const tipo = document.getElementById('orcKitItemTipo').value;
  const refId = parseInt(document.getElementById('orcKitItemRef').value);
  const qtd = parseFloat(document.getElementById('orcKitItemQtd').value)||1;
  if (!refId) { toast('Selecione um item','warn'); return; }
  const lista = tipo === 'produto' ? _orcProdutos : _orcServicos;
  const item = lista.find(x => x.id == refId);
  _orcKitItensTemp.push({tipo, produto_id: tipo==='produto'?refId:null, servico_id: tipo==='servico'?refId:null, quantidade: qtd, _nome: item ? item.nome : refId});
  _orcRenderKitItens();
}

function _orcRenderKitItens() {
  const el = document.getElementById('orcKitItensList');
  if (!_orcKitItensTemp.length) { el.innerHTML = '<div style="color:var(--txt3);font-size:.78rem;padding:.3rem">Nenhum item</div>'; return; }
  el.innerHTML = _orcKitItensTemp.map((it, i) => `
    <div style="display:flex;align-items:center;gap:.5rem;padding:.3rem 0;border-bottom:1px solid rgba(255,255,255,.05)">
      <span style="font-size:.75rem;flex:1;color:var(--txt)">${escHtml(it._nome||it.tipo)} <span style="color:var(--txt3)">x${it.quantidade}</span></span>
      <button type="button" class="btn btn-danger" style="padding:.2rem .5rem;font-size:.7rem" onclick="_orcKitRemoveItem(${i})">×</button>
    </div>`).join('');
  document.getElementById('orcKitItensData').value = JSON.stringify(_orcKitItensTemp);
}

function _orcKitRemoveItem(i) {
  _orcKitItensTemp.splice(i,1);
  _orcRenderKitItens();
}

async function salvarOrcKit() {
  const btn = document.getElementById('btnSalvarOrcKit');
  btn.disabled = true;
  const r = await post('orc_kit_salvar', {
    id: document.getElementById('orcKit_id').value || null,
    nome: document.getElementById('orcKitNome').value.trim(),
    descricao: document.getElementById('orcKitDesc').value.trim(),
    comissao_valor: orcParseMoeda(document.getElementById('orcKitComissao').value),
    mensalidade: orcParseMoeda(document.getElementById('orcKitMensalidade').value) || null,
    itens: _orcKitItensTemp,
  });
  btn.disabled = false;
  if (r.error) { toast(r.error,'err'); return; }
  toast('Kit salvo!','ok');
  closeModal('modalOrcKit');
  loadOrcKits();
  _orcCarregarKitsSelect();
}

async function orcExcluirKit(id, nome) {
  if (!confirm(`Excluir o kit "${nome}"?`)) return;
  const r = await post('orc_kit_excluir', {id});
  if (r.error) { toast(r.error,'err'); return; }
  toast('Kit excluído','ok');
  loadOrcKits();
}

// ── COMISSÕES ────────────────────────────────────────────────────────────
async function loadOrcComissoes() {
  document.getElementById('orcTabelaComissoes').innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  const vendedor = document.getElementById('orcComFiltroVendedor').value;
  const status   = document.getElementById('orcComFiltroStatus').value;
  const mes      = document.getElementById('orcComFiltroMes').value;
  let qs = 'orc_comissoes_listar';
  const p = [];
  if (vendedor) p.push('vendedor_id='+vendedor);
  if (status)   p.push('status='+encodeURIComponent(status));
  if (mes)      p.push('mes='+mes);
  if (p.length) qs += '&' + p.join('&');
  const d = await api(qs);
  const comissoes = d.comissoes || [];
  if (!comissoes.length) { document.getElementById('orcTabelaComissoes').innerHTML = '<div class="empty">Nenhuma comissão encontrada</div>'; return; }

  const COM_BADGE = {pendente:'<span style="background:rgba(245,166,35,.2);color:var(--amber);border-radius:20px;padding:.15rem .55rem;font-size:.7rem;font-weight:700">Pendente</span>',aprovada:'<span style="background:rgba(0,180,255,.2);color:var(--cyan);border-radius:20px;padding:.15rem .55rem;font-size:.7rem;font-weight:700">Aprovada</span>',paga:'<span style="background:rgba(0,217,126,.2);color:var(--green);border-radius:20px;padding:.15rem .55rem;font-size:.7rem;font-weight:700">Paga</span>',cancelada:'<span style="background:rgba(240,68,90,.15);color:var(--red);border-radius:20px;padding:.15rem .55rem;font-size:.7rem;font-weight:600">Cancelada</span>'};

  const rows = comissoes.map(c => `
    <tr style="border-bottom:1px solid rgba(255,255,255,.05)">
      <td style="padding:.45rem .5rem;font-size:.8rem">${escHtml(c.vendedor_nome)}</td>
      <td style="padding:.45rem .5rem;font-size:.78rem;color:var(--cyan)">${escHtml(c.orc_numero||'—')}</td>
      <td style="padding:.45rem .5rem;font-size:.78rem;color:var(--txt2)">${c.tipo==='kit'?'Kit':'Bônus Meta'}</td>
      <td style="padding:.45rem .5rem;text-align:right;font-size:.82rem;font-weight:600;color:var(--amber)">${orcFmt(c.valor)}</td>
      <td style="padding:.45rem .5rem">${COM_BADGE[c.status]||c.status}</td>
      <td style="padding:.45rem .5rem;text-align:center;font-size:.75rem;color:var(--txt3)">${c.paga_em||'—'}</td>
      <td style="padding:.45rem .5rem;text-align:right">
        ${c.status==='pendente'||c.status==='aprovada' ? `<button class="btn btn-success" style="padding:.25rem .6rem;font-size:.72rem" onclick="orcAbrirPagarCom(${c.id},'${escHtml(c.vendedor_nome)}',${c.valor})">Pagar</button>` : ''}
      </td>
    </tr>`).join('');

  document.getElementById('orcTabelaComissoes').innerHTML = `
    <div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse">
      <thead><tr style="color:var(--txt3);border-bottom:2px solid rgba(255,255,255,.12);font-size:.72rem;text-transform:uppercase">
        <th style="padding:.45rem .5rem;text-align:left">Vendedor</th><th style="padding:.45rem .5rem;text-align:left">Orçamento</th>
        <th style="padding:.45rem .5rem;text-align:left">Tipo</th><th style="padding:.45rem .5rem;text-align:right">Valor</th>
        <th style="padding:.45rem .5rem;text-align:left">Status</th><th style="padding:.45rem .5rem;text-align:center">Pago em</th>
        <th style="padding:.45rem .5rem;text-align:right">Ações</th>
      </tr></thead><tbody>${rows}</tbody></table></div>`;
}

function orcAbrirPagarCom(id, nome, valor) {
  document.getElementById('orcPagarCom_id').value = id;
  document.getElementById('orcPagarComInfo').textContent = `Vendedor: ${nome} — Valor: ${orcFmt(valor)}`;
  document.getElementById('orcPagarComData').value = new Date().toISOString().slice(0,10);
  document.getElementById('orcPagarComObs').value = '';
  openModal('modalOrcPagarCom');
}

async function confirmarPagarCom() {
  const btn = document.getElementById('btnConfPagarCom');
  btn.disabled = true;
  const r = await post('orc_comissao_pagar', {
    id: document.getElementById('orcPagarCom_id').value,
    paga_em: document.getElementById('orcPagarComData').value,
    obs: document.getElementById('orcPagarComObs').value.trim(),
  });
  btn.disabled = false;
  if (r.error) { toast(r.error,'err'); return; }
  toast('Comissão marcada como paga!','ok');
  closeModal('modalOrcPagarCom');
  loadOrcComissoes();
}

// ── METAS ────────────────────────────────────────────────────────────────
async function loadOrcMetas() {
  document.getElementById('orcTabelaMetas').innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  const mes = document.getElementById('orcMetaFiltroMes').value;
  const qs = mes ? 'orc_metas_listar&mes='+mes : 'orc_metas_listar';
  const d = await api(qs);
  const metas = d.metas || [];
  if (!metas.length) { document.getElementById('orcTabelaMetas').innerHTML = '<div class="empty">Nenhuma meta cadastrada</div>'; return; }
  const rows = metas.map(m => `
    <tr style="border-bottom:1px solid rgba(255,255,255,.05)">
      <td style="padding:.45rem .5rem;font-size:.8rem">${m.vendedor_nome ? escHtml(m.vendedor_nome) : '<span style="color:var(--cyan)">Global</span>'}</td>
      <td style="padding:.45rem .5rem;font-size:.8rem">${m.mes_referencia}</td>
      <td style="padding:.45rem .5rem;text-align:center;font-size:.8rem">${m.aprovados||0} / ${m.meta_qtd}</td>
      <td style="padding:.45rem .5rem;text-align:right;font-size:.8rem;color:var(--amber)">${orcFmt(m.bonus_valor)}</td>
      <td style="padding:.45rem .5rem;text-align:center">${m.atingida ? '<span style="color:var(--green);font-weight:700">✓ Atingida</span>' : '<span style="color:var(--txt3)">—</span>'}</td>
      <td style="padding:.45rem .5rem;text-align:right">
        <button class="btn" style="padding:.25rem .6rem;font-size:.72rem" onclick="orcAbrirMeta(${m.id})">✏️</button>
        <button class="btn btn-danger" style="padding:.25rem .6rem;font-size:.72rem" onclick="orcExcluirMeta(${m.id})">🗑</button>
      </td>
    </tr>`).join('');
  document.getElementById('orcTabelaMetas').innerHTML = `
    <div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse">
      <thead><tr style="color:var(--txt3);border-bottom:2px solid rgba(255,255,255,.12);font-size:.72rem;text-transform:uppercase">
        <th style="padding:.45rem .5rem;text-align:left">Vendedor</th><th style="padding:.45rem .5rem;text-align:left">Mês</th>
        <th style="padding:.45rem .5rem;text-align:center">Progresso</th><th style="padding:.45rem .5rem;text-align:right">Bônus</th>
        <th style="padding:.45rem .5rem;text-align:center">Situação</th><th style="padding:.45rem .5rem;text-align:right">Ações</th>
      </tr></thead><tbody>${rows}</tbody></table></div>`;
}

function orcAbrirMeta(id) {
  document.getElementById('orcMetaTitulo').textContent = id ? 'Editar Meta' : 'Nova Meta';
  document.getElementById('orcMeta_id').value = id || '';
  if (id) {
    const d = (document.querySelector(`#orcTabelaMetas tr[data-id="${id}"]`)); // fallback to blank
    document.getElementById('orcMetaMes').value = '';
    document.getElementById('orcMetaQtd').value = 1;
    document.getElementById('orcMetaBonus').value = '';
  } else {
    document.getElementById('orcMetaMes').value = new Date().toISOString().slice(0,7);
    document.getElementById('orcMetaQtd').value = 1;
    document.getElementById('orcMetaBonus').value = '';
    document.getElementById('orcMetaVendedor').value = '';
  }
  openModal('modalOrcMeta');
}

async function salvarOrcMeta() {
  const btn = document.getElementById('btnSalvarOrcMeta');
  btn.disabled = true;
  const r = await post('orc_meta_salvar', {
    id: document.getElementById('orcMeta_id').value || null,
    vendedor_id: document.getElementById('orcMetaVendedor').value || null,
    mes_referencia: document.getElementById('orcMetaMes').value,
    meta_qtd: parseInt(document.getElementById('orcMetaQtd').value)||1,
    bonus_valor: orcParseMoeda(document.getElementById('orcMetaBonus').value),
  });
  btn.disabled = false;
  if (r.error) { toast(r.error,'err'); return; }
  toast('Meta salva!','ok');
  closeModal('modalOrcMeta');
  loadOrcMetas();
}

async function orcExcluirMeta(id) {
  if (!confirm('Excluir esta meta?')) return;
  const r = await post('orc_meta_excluir', {id});
  if (r.error) { toast(r.error,'err'); return; }
  toast('Meta excluída','ok');
  loadOrcMetas();
}

// ── DASHBOARD ────────────────────────────────────────────────────────────
async function loadOrcDashboard() {
  const mes = document.getElementById('orcDashMes').value;
  document.getElementById('orcDashPorVendedor').innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  const qs = mes ? 'orc_dashboard&mes='+mes : 'orc_dashboard';
  const d = await api(qs);
  if (d.error) { toast(d.error,'err'); return; }

  const enviados   = d.enviados  || 0;
  const aprovados  = d.aprovados || 0;
  const conversao  = enviados > 0 ? Math.round(aprovados / enviados * 100) : null;

  document.getElementById('orcKpiReceita').textContent    = orcFmt(d.receita_aprovada||0);
  document.getElementById('orcKpiEnviados').textContent   = enviados;
  document.getElementById('orcKpiAprovados').textContent  = aprovados;
  document.getElementById('orcKpiReprovados').textContent = (d.reprovados||0) + ' / ' + (d.expirados||0);
  document.getElementById('orcKpiMargem').textContent     = d.margem_media !== null ? (d.margem_media||0)+'%' : '—';
  document.getElementById('orcKpiConversao').textContent  = conversao !== null ? conversao+'%' : '—';
  document.getElementById('orcKpiComissoes').textContent  = orcFmt(d.comissoes_pendentes||0);

  // ── Por Vendedor ──────────────────────────────────────────────────────
  const vendedores = d.por_vendedor || [];
  if (!vendedores.length) {
    document.getElementById('orcDashPorVendedor').innerHTML = '<div class="empty">Nenhum dado no período</div>';
  } else {
    const rows = vendedores.map(v => {
      const vConv = (v.enviados||0) > 0 ? Math.round((v.aprovados||0) / v.enviados * 100) : null;
      return `
      <tr style="border-bottom:1px solid rgba(255,255,255,.05)">
        <td style="padding:.45rem .5rem">${escHtml(v.nome)}</td>
        <td style="padding:.45rem .5rem;text-align:center">${v.enviados||0}</td>
        <td style="padding:.45rem .5rem;text-align:center;color:var(--green)">${v.aprovados||0}</td>
        <td style="padding:.45rem .5rem;text-align:center;color:${vConv!==null&&vConv>=50?'var(--green)':vConv!==null&&vConv>=25?'var(--amber)':'var(--red)'}">${vConv!==null?vConv+'%':'—'}</td>
        <td style="padding:.45rem .5rem;text-align:right;font-weight:700;color:var(--cyan)">${orcFmt(v.receita)}</td>
        <td style="padding:.45rem .5rem;text-align:right;color:var(--amber)">${orcFmt(v.comissoes)}</td>
      </tr>`;
    }).join('');
    document.getElementById('orcDashPorVendedor').innerHTML = `
      <table style="width:100%;border-collapse:collapse;font-size:.8rem">
        <thead><tr style="color:var(--txt3);border-bottom:2px solid rgba(255,255,255,.12);font-size:.7rem;text-transform:uppercase">
          <th style="padding:.45rem .5rem;text-align:left">Vendedor</th>
          <th style="padding:.45rem .5rem;text-align:center">Env.</th>
          <th style="padding:.45rem .5rem;text-align:center">Apr.</th>
          <th style="padding:.45rem .5rem;text-align:center">Conv.</th>
          <th style="padding:.45rem .5rem;text-align:right">Receita</th>
          <th style="padding:.45rem .5rem;text-align:right">Com.</th>
        </tr></thead><tbody>${rows}</tbody></table>`;
  }

  // ── Ranking de Kits ───────────────────────────────────────────────────
  const kits = d.ranking_kits || [];
  if (!kits.length) {
    document.getElementById('orcDashRankingKits').innerHTML = '<div class="empty">Nenhum kit aprovado no período</div>';
  } else {
    const maxRec = Math.max(...kits.map(k => parseFloat(k.receita)||0));
    const kitRows = kits.map((k, i) => {
      const pct = maxRec > 0 ? Math.round((parseFloat(k.receita)||0) / maxRec * 100) : 0;
      const medal = i === 0 ? '🥇' : i === 1 ? '🥈' : i === 2 ? '🥉' : `${i+1}.`;
      return `
      <div style="margin-bottom:.7rem">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.25rem">
          <span style="font-size:.8rem">${medal} ${escHtml(k.nome)}</span>
          <span style="font-size:.75rem;color:var(--txt3)">${k.qtd_aprovados}× · <b style="color:var(--cyan)">${orcFmt(k.receita)}</b></span>
        </div>
        <div style="height:5px;border-radius:3px;background:rgba(255,255,255,.06)">
          <div style="height:100%;border-radius:3px;width:${pct}%;background:linear-gradient(90deg,var(--cyan2),var(--cyan));transition:width .4s"></div>
        </div>
      </div>`;
    }).join('');
    document.getElementById('orcDashRankingKits').innerHTML = kitRows;
  }
}

// ── Close modais ao clicar fora ──────────────────────────────────────────
['modalOrc','modalOrcItens','modalOrcItem','modalOrcProduto','modalOrcServico','modalOrcKit','modalOrcPagarCom','modalOrcMeta','modalOrcConverterLead'].forEach(id => {
  const el = document.getElementById(id);
  if (el) el.addEventListener('click', function(e) { if (e.target === this) closeModal(this.id); });
});

// ═══════════════════════════════════════════════════════════════════════════
// CHAMADOS (A6 + A10)
// ═══════════════════════════════════════════════════════════════════════════
const CHAM_STATUS_LABEL = {aberto:'Aberto',em_andamento:'Em andamento',aguardando:'Aguardando',resolvido:'Resolvido',fechado:'Fechado'};
const CHAM_PRIO_LABEL   = {baixa:'Baixa',media:'Média',alta:'Alta',urgente:'Urgente'};
const CHAM_PRIO_COLOR   = {baixa:'var(--txt3)',media:'var(--cyan)',alta:'#ffa500',urgente:'var(--red)'};
let _chamadoAtualId = null;

async function loadChamados() {
  const status     = document.getElementById('chamFiltroStatus')?.value     || '';
  const prioridade = document.getElementById('chamFiltroPrioridade')?.value || '';
  document.getElementById('tabelaChamados').innerHTML = '<div class="empty"><span class="spinner"></span></div>';
  const d = await api(`chamado_listar&status=${status}&prioridade=${prioridade}`);
  const stats = await api('chamado_stats');
  // KPIs
  document.getElementById('kpiChamAberto').textContent    = stats.aberto     ?? '—';
  document.getElementById('kpiChamAndamento').textContent = stats.em_andamento ?? '—';
  document.getElementById('kpiChamAguardando').textContent= stats.aguardando  ?? '—';
  document.getElementById('kpiChamUrgente').textContent   = stats.urgente     ?? '—';
  document.getElementById('kpiChamTempo').textContent     = stats.avg_resolucao_h ?? '—';
  const total = parseInt(stats.aberto||0) + parseInt(stats.em_andamento||0) + parseInt(stats.aguardando||0);
  document.getElementById('badgeChamados').textContent = total + ' chamados';
  const badge = document.getElementById('sbBadgeChamados');
  if (badge) { badge.style.display = total > 0 ? '' : 'none'; badge.textContent = total; }

  if (!d.chamados?.length) {
    document.getElementById('tabelaChamados').innerHTML = '<div class="empty" style="padding:2rem">Nenhum chamado encontrado</div>';
    return;
  }
  const rows = d.chamados.map(c => {
    const sc = c.status === 'resolvido' || c.status === 'fechado';
    const prioColor = CHAM_PRIO_COLOR[c.prioridade] || 'var(--txt2)';
    const ago = _chamAgo(c.atualizado_em);
    return `<tr style="${sc ? 'opacity:.55' : ''}">
      <td><span class="badge" style="background:rgba(0,180,255,.1);color:var(--cyan);font-size:.68rem">#${c.id}</span></td>
      <td>
        <div style="font-weight:600;font-size:.82rem;cursor:pointer;color:var(--cyan)" onclick="openChamado(${c.id})">${esc(c.assunto)}</div>
        <div style="font-size:.7rem;color:var(--txt3)">${esc(c.criado_por_nome||'')}${c.condominio_nome ? ' · '+esc(c.condominio_nome) : ''}</div>
      </td>
      <td><span style="font-size:.73rem;color:${prioColor};font-weight:600">${CHAM_PRIO_LABEL[c.prioridade]||c.prioridade}</span></td>
      <td><span style="font-size:.73rem;color:var(--txt2)">${CHAM_STATUS_LABEL[c.status]||c.status}</span></td>
      <td style="font-size:.72rem;color:var(--txt3)">${esc(c.responsavel_nome||'—')}</td>
      <td style="font-size:.7rem;color:var(--txt3)">${c.total_msgs} msg${c.total_msgs!=1?'s':''} · ${ago}</td>
      <td><button class="btn btn-outline" style="font-size:.72rem;padding:.2rem .6rem" onclick="openChamado(${c.id})">Abrir</button></td>
    </tr>`;
  }).join('');
  document.getElementById('tabelaChamados').innerHTML = `
    <table><thead><tr>
      <th style="width:60px">#</th><th>Assunto</th><th style="width:90px">Prioridade</th>
      <th style="width:110px">Status</th><th style="width:120px">Responsável</th>
      <th style="width:130px">Atividade</th><th style="width:70px"></th>
    </tr></thead><tbody>${rows}</tbody></table>`;
}

function _chamAgo(ts) {
  if (!ts) return '—';
  const diff = Math.floor((Date.now() - new Date(ts)) / 60000);
  if (diff < 60) return diff + 'min atrás';
  if (diff < 1440) return Math.floor(diff/60) + 'h atrás';
  return Math.floor(diff/1440) + 'd atrás';
}

async function openChamado(id) {
  _chamadoAtualId = id;
  const d = await api(`chamado_get&id=${id}`);
  const c = d.chamado;
  document.getElementById('chamModalTitulo').textContent = `#${c.id} — ${c.assunto}`;
  document.getElementById('chamModalCond').textContent   = c.condominio_nome ? '📍 '+c.condominio_nome : '';
  document.getElementById('chamModalNovoStatus').value   = c.status;

  const sbStatus = document.getElementById('chamModalBadgeStatus');
  sbStatus.textContent = CHAM_STATUS_LABEL[c.status] || c.status;
  sbStatus.style.cssText = 'background:rgba(0,180,255,.12);color:var(--cyan);font-size:.7rem;padding:.2rem .6rem;border-radius:4px';

  const sbPrio = document.getElementById('chamModalBadgePrio');
  sbPrio.textContent = CHAM_PRIO_LABEL[c.prioridade] || c.prioridade;
  sbPrio.style.cssText = `font-size:.7rem;padding:.2rem .6rem;border-radius:4px;color:${CHAM_PRIO_COLOR[c.prioridade]};background:rgba(0,0,0,.2)`;

  const msgs = (c.mensagens || []).map(m => {
    const isAdmin = m.is_admin == 1;
    return `<div style="display:flex;flex-direction:column;align-items:${isAdmin?'flex-end':'flex-start'}">
      <div style="max-width:85%;background:${isAdmin?'rgba(0,180,255,.12)':'var(--bg3)'};border:1px solid var(--rim);border-radius:10px;padding:.55rem .8rem">
        <div style="font-size:.68rem;color:var(--txt3);margin-bottom:.25rem">${esc(m.autor_nome||'?')} · ${m.criado_em?.slice(0,16).replace('T',' ')||''}</div>
        <div style="font-size:.82rem;white-space:pre-wrap">${esc(m.mensagem)}</div>
      </div>
    </div>`;
  }).join('');
  document.getElementById('chamMsgs').innerHTML = msgs || '<div class="empty">Sem mensagens</div>';
  document.getElementById('chamResposta').value = '';
  openModal('modalChamado');
  setTimeout(() => { const el = document.getElementById('chamMsgs'); if(el) el.scrollTop = el.scrollHeight; }, 100);
}

async function chamResponder() {
  const msg = document.getElementById('chamResposta').value.trim();
  if (!msg || !_chamadoAtualId) return;
  const r = await post('chamado_responder', { chamado_id: _chamadoAtualId, mensagem: msg });
  if (r.ok) { await openChamado(_chamadoAtualId); loadChamados(); }
  else toast(r.error || 'Erro ao enviar', 'err');
}

async function chamSalvarStatus() {
  const status = document.getElementById('chamModalNovoStatus').value;
  if (!_chamadoAtualId) return;
  const r = await post('chamado_status', { chamado_id: _chamadoAtualId, status });
  if (r.ok) { closeModal('modalChamado'); loadChamados(); toast('Status atualizado', 'ok'); }
  else toast(r.error || 'Erro', 'err');
}

// ═══════════════════════════════════════════════════════════════════════════
// PLANOS DE MANUTENÇÃO (M1)
// ═══════════════════════════════════════════════════════════════════════════
let _manutTipos = [];

// Carregado quando switchMTab('planos') é chamado
(function() {
  const orig = window.switchMTab;
  window.switchMTab = function(t) {
    orig(t);
    if (t === 'planos') { loadManutTipos(); loadManutContratos(); _preencherCondSelect('planosFiltroCond', true); }
  };
})();

async function loadManutTipos() {
  const d = await api('admin_manut_tipos_listar');
  _manutTipos = d.tipos || [];
  if (!_manutTipos.length) {
    document.getElementById('tabelaManutTipos').innerHTML = '<div class="empty" style="padding:1rem">Nenhum tipo cadastrado</div>';
    return;
  }
  const rows = _manutTipos.map(t => `<tr>
    <td style="font-size:.82rem;font-weight:600">${esc(t.nome)}</td>
    <td style="font-size:.75rem;color:var(--txt3)">${esc(t.slug)}</td>
    <td style="font-size:.78rem">${t.intervalo_meses ? t.intervalo_meses+'m' : 'Avulso'}</td>
    <td style="font-size:.78rem">${t.custo_padrao ? 'R$ '+parseFloat(t.custo_padrao).toFixed(2).replace('.',',') : '—'}</td>
    <td><span style="font-size:.7rem;color:${t.ativo?'var(--green)':'var(--red)'}">${t.ativo?'Ativo':'Inativo'}</span></td>
    <td>
      <button class="btn btn-outline" style="font-size:.7rem;padding:.2rem .55rem" onclick='editarManutTipo(${JSON.stringify(t)})'>✏️</button>
      <button class="btn btn-danger"  style="font-size:.7rem;padding:.2rem .55rem;margin-left:.3rem" onclick="excluirManutTipo(${t.id})">🗑</button>
    </td>
  </tr>`).join('');
  document.getElementById('tabelaManutTipos').innerHTML = `<table><thead><tr>
    <th>Nome</th><th>Slug</th><th>Intervalo</th><th>Custo Padrão</th><th>Status</th><th style="width:90px"></th>
  </tr></thead><tbody>${rows}</tbody></table>`;
}

async function loadManutContratos() {
  const condId = document.getElementById('planosFiltroCond')?.value || '';
  const d = await api(`admin_manut_contratos_listar${condId ? '&condominio_id='+condId : ''}`);
  const lista = d.contratos || [];
  if (!lista.length) {
    document.getElementById('tabelaManutContratos').innerHTML = '<div class="empty" style="padding:1.5rem">Nenhum plano cadastrado</div>';
    return;
  }
  const hoje = new Date().toISOString().slice(0,10);
  const rows = lista.map(mc => {
    const vencido  = mc.proxima_data && mc.proxima_data <= hoje;
    const proxCor  = vencido ? 'var(--red)' : mc.proxima_data ? 'var(--cyan)' : 'var(--txt3)';
    const custo    = mc.custo_personalizado ?? null;
    const custoStr = custo !== null ? 'R$ '+parseFloat(custo).toFixed(2).replace('.',',') :
                     (mc.custo_efetivo ? 'R$ '+parseFloat(mc.custo_efetivo||0).toFixed(2).replace('.',',') : '—');
    return `<tr>
      <td style="font-size:.82rem;font-weight:600">${esc(mc.condominio_nome)}</td>
      <td style="font-size:.8rem">${esc(mc.tipo_nome)}</td>
      <td style="font-size:.78rem">${mc.intervalo_meses ? mc.intervalo_meses+'m' : 'Avulso'}</td>
      <td style="font-size:.78rem;color:${proxCor};font-weight:${vencido?'700':'400'}">${mc.proxima_data || '—'}${vencido?' ⚠️':''}</td>
      <td style="font-size:.78rem;color:var(--txt3)">${mc.ultima_realizada || '—'}</td>
      <td style="font-size:.78rem">${custoStr}</td>
      <td><span style="font-size:.7rem;color:${mc.ativo?'var(--green)':'var(--red)'}">${mc.ativo?'Ativo':'Inativo'}</span></td>
      <td style="white-space:nowrap">
        <button class="btn btn-primary"  style="font-size:.7rem;padding:.2rem .55rem" onclick="openModalManutExecutar(${mc.id},'${esc(mc.tipo_nome)}','${esc(mc.condominio_nome)}')">✅ Executar</button>
        <button class="btn btn-outline"  style="font-size:.7rem;padding:.2rem .55rem;margin-left:.3rem" onclick='editarManutContrato(${JSON.stringify(mc)})'>✏️</button>
        <button class="btn btn-danger"   style="font-size:.7rem;padding:.2rem .55rem;margin-left:.3rem" onclick="excluirManutContrato(${mc.id})">🗑</button>
      </td>
    </tr>`;
  }).join('');
  document.getElementById('tabelaManutContratos').innerHTML = `<table><thead><tr>
    <th>Condomínio</th><th>Tipo</th><th>Intervalo</th><th>Próxima</th><th>Última</th><th>Custo</th><th>Status</th><th style="width:160px"></th>
  </tr></thead><tbody>${rows}</tbody></table>`;
}

function openModalManutTipo(id) {
  document.getElementById('mtId').value       = id || '';
  document.getElementById('mtNome').value     = '';
  document.getElementById('mtSlug').value     = '';
  document.getElementById('mtIntervalo').value = '';
  document.getElementById('mtCusto').value    = '';
  document.getElementById('mtDescricao').value = '';
  document.getElementById('mtAtivo').checked  = true;
  document.getElementById('modalManutTipoTitulo').textContent = id ? '✏️ Editar Tipo' : '📋 Novo Tipo';
  openModal('modalManutTipo');
}

function editarManutTipo(t) {
  document.getElementById('mtId').value        = t.id;
  document.getElementById('mtNome').value      = t.nome;
  document.getElementById('mtSlug').value      = t.slug;
  document.getElementById('mtIntervalo').value = t.intervalo_meses || '';
  document.getElementById('mtCusto').value     = t.custo_padrao || '';
  document.getElementById('mtDescricao').value = t.descricao || '';
  document.getElementById('mtAtivo').checked   = t.ativo == 1;
  document.getElementById('modalManutTipoTitulo').textContent = '✏️ Editar Tipo';
  openModal('modalManutTipo');
  // Auto-gera slug a partir do nome se vazio
  document.getElementById('mtNome').oninput = () => {
    if (!document.getElementById('mtSlug').value)
      document.getElementById('mtSlug').value = document.getElementById('mtNome').value.toLowerCase().replace(/[^a-z0-9]+/g,'_');
  };
}

async function salvarManutTipo() {
  const r = await post('admin_manut_tipo_salvar', {
    id:               parseInt(document.getElementById('mtId').value) || 0,
    nome:             document.getElementById('mtNome').value,
    slug:             document.getElementById('mtSlug').value,
    intervalo_meses:  parseInt(document.getElementById('mtIntervalo').value) || 0,
    custo_padrao:     parseFloat(document.getElementById('mtCusto').value) || 0,
    descricao:        document.getElementById('mtDescricao').value,
    ativo:            document.getElementById('mtAtivo').checked ? 1 : 0,
  });
  if (r.ok) { closeModal('modalManutTipo'); loadManutTipos(); toast('Tipo salvo', 'ok'); }
  else toast(r.error || 'Erro', 'err');
}

async function excluirManutTipo(id) {
  if (!confirm('Excluir este tipo de manutenção?')) return;
  const r = await post('admin_manut_tipo_excluir', { id });
  if (r.ok) { loadManutTipos(); toast('Tipo excluído', 'ok'); }
  else toast(r.error || 'Erro', 'err');
}

async function openModalManutContrato(id) {
  document.getElementById('mcId').value       = id || '';
  document.getElementById('mcProxima').value  = '';
  document.getElementById('mcCusto').value    = '';
  document.getElementById('mcAutoLancar').checked = true;
  document.getElementById('mcAtivo').checked  = true;
  document.getElementById('modalManutContratoTitulo').textContent = id ? '✏️ Editar Plano' : '📅 Novo Plano';
  // Popula selects
  await _preencherCondSelect('mcCondId', false);
  _preencherTipoSelect('mcTipoId');
  openModal('modalManutContrato');
}

function editarManutContrato(mc) {
  document.getElementById('mcId').value        = mc.id;
  document.getElementById('mcProxima').value   = mc.proxima_data || '';
  document.getElementById('mcCusto').value     = mc.custo_personalizado || '';
  document.getElementById('mcAutoLancar').checked = mc.auto_lancar == 1;
  document.getElementById('mcAtivo').checked   = mc.ativo == 1;
  document.getElementById('modalManutContratoTitulo').textContent = '✏️ Editar Plano';
  _preencherCondSelect('mcCondId', false).then(() => {
    document.getElementById('mcCondId').value = mc.condominio_id;
  });
  _preencherTipoSelect('mcTipoId');
  setTimeout(() => { document.getElementById('mcTipoId').value = mc.tipo_id; }, 100);
  openModal('modalManutContrato');
}

async function salvarManutContrato() {
  const r = await post('admin_manut_contrato_salvar', {
    id:                  parseInt(document.getElementById('mcId').value) || 0,
    condominio_id:       parseInt(document.getElementById('mcCondId').value),
    tipo_id:             parseInt(document.getElementById('mcTipoId').value),
    proxima_data:        document.getElementById('mcProxima').value || null,
    custo_personalizado: parseFloat(document.getElementById('mcCusto').value) || null,
    auto_lancar:         document.getElementById('mcAutoLancar').checked ? 1 : 0,
    ativo:               document.getElementById('mcAtivo').checked ? 1 : 0,
  });
  if (r.ok) { closeModal('modalManutContrato'); loadManutContratos(); toast('Plano salvo', 'ok'); }
  else toast(r.error || 'Erro', 'err');
}

async function excluirManutContrato(id) {
  if (!confirm('Excluir este plano de manutenção?')) return;
  const r = await post('admin_manut_contrato_excluir', { id });
  if (r.ok) { loadManutContratos(); toast('Plano excluído', 'ok'); }
  else toast(r.error || 'Erro', 'err');
}

function openModalManutExecutar(id, tipo, cond) {
  document.getElementById('meId').value = id;
  document.getElementById('meData').value = new Date().toISOString().slice(0,10);
  document.getElementById('meObs').value = '';
  document.getElementById('meInfo').innerHTML = `<strong>${esc(tipo)}</strong><br><span style="color:var(--txt3)">${esc(cond)}</span>`;
  openModal('modalManutExecutar');
}

async function confirmarManutExecutar() {
  const id   = parseInt(document.getElementById('meId').value);
  const data = document.getElementById('meData').value;
  const obs  = document.getElementById('meObs').value;
  if (!data) return toast('Informe a data', 'err');
  const r = await post('admin_manut_contrato_executar', { id, data, obs });
  if (r.ok) {
    closeModal('modalManutExecutar');
    loadManutContratos();
    toast('Manutenção registrada' + (r.proxima_data ? '. Próxima: '+r.proxima_data : ''), 'ok');
  } else toast(r.error || 'Erro', 'err');
}

function _preencherTipoSelect(selId) {
  const sel = document.getElementById(selId);
  if (!sel) return;
  sel.innerHTML = _manutTipos.filter(t => t.ativo).map(t =>
    `<option value="${t.id}">${esc(t.nome)}${t.intervalo_meses?' ('+t.intervalo_meses+'m)':''}</option>`
  ).join('');
}

async function _preencherCondSelect(selId, comTodos) {
  const sel = document.getElementById(selId);
  if (!sel) return;
  // reutiliza a lista do módulo contratos se disponível, senão chama API
  const conds = window._condominiosList || [];
  const opcoes = comTodos ? '<option value="">— Todos —</option>' : '';
  if (conds.length) {
    sel.innerHTML = opcoes + conds.map(c => `<option value="${c.id}">${esc(c.nome)}</option>`).join('');
    return;
  }
  const d = await api('admin_cond_listar');
  window._condominiosList = d.condominios || [];
  sel.innerHTML = opcoes + (d.condominios||[]).map(c => `<option value="${c.id}">${esc(c.nome)}</option>`).join('');
}
</script>

<!-- ── MODAL QR CODE BOMBA (R11) ──────────────────────────────────────────── -->
<div class="modal-bg" id="modalBombaQR">
  <div class="modal" style="max-width:380px;text-align:center">
    <div class="modal-header">
      <span id="qrModalTitulo">QR Code da Bomba</span>
      <button class="modal-close" onclick="closeModal('modalBombaQR')">✕</button>
    </div>
    <div style="font-size:.75rem;color:var(--txt2);margin-bottom:1rem">Escaneie para acessar a ficha completa do equipamento, incluindo dados técnicos e histórico de manutenções.</div>
    <div id="qrCodeWrap" style="display:flex;justify-content:center;align-items:center;min-height:200px">
      <span class="spinner"></span>
    </div>
    <div style="margin-top:.85rem;display:flex;gap:.5rem;justify-content:center">
      <button class="btn btn-outline" style="font-size:.75rem" onclick="copyQrUrl()">📋 Copiar Link</button>
      <button class="btn btn-outline" style="font-size:.75rem" onclick="printQR()">🖨 Imprimir</button>
      <button class="btn btn-danger" style="font-size:.75rem" onclick="closeModal('modalBombaQR')">Fechar</button>
    </div>
    <input type="hidden" id="qrUrl">
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.3/build/qrcode.min.js"></script>
<script>
let _qrCanvas = null;

async function openBombaQR(bombaId, titulo) {
  document.getElementById('qrModalTitulo').textContent = 'QR Code — ' + titulo;
  document.getElementById('qrCodeWrap').innerHTML = '<span class="spinner"></span>';
  document.getElementById('qrUrl').value = '';
  openModal('modalBombaQR');
  const d = await api('admin_bomba_qr&id=' + bombaId);
  if (!d.ok) { toast(d.error || 'Erro ao gerar QR', 'err'); closeModal('modalBombaQR'); return; }
  document.getElementById('qrUrl').value = d.url;
  const wrap = document.getElementById('qrCodeWrap');
  if (typeof QRCode !== 'undefined') {
    wrap.innerHTML = '';
    const canvas = document.createElement('canvas');
    wrap.appendChild(canvas);
    _qrCanvas = canvas;
    try {
      QRCode.toCanvas(canvas, d.url, { width: 220, margin: 2,
        color: { dark: '#cdd8f0', light: '#071428' }
      }, err => { if (err) _qrFallbackImg(wrap, d.url); });
    } catch(e) { _qrFallbackImg(wrap, d.url); }
  } else {
    _qrFallbackImg(wrap, d.url);
  }
}

function _qrFallbackImg(wrap, url) {
  _qrCanvas = null;
  wrap.innerHTML = '';
  const img = document.createElement('img');
  img.src = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&qzone=1&data=' + encodeURIComponent(url);
  img.width = 220; img.height = 220;
  img.style.cssText = 'border-radius:8px;display:block';
  img.alt = 'QR Code';
  img.onerror = () => { wrap.innerHTML = `<div style="color:var(--red);font-size:.8rem;padding:1rem">Erro ao gerar QR</div><div style="font-size:.7rem;color:var(--txt3);padding:.5rem;word-break:break-all">${url}</div>`; };
  wrap.appendChild(img);
}

function copyQrUrl() {
  const url = document.getElementById('qrUrl').value;
  if (!url) return;
  navigator.clipboard.writeText(url).then(() => toast('Link copiado!', 'ok'));
}

function printQR() {
  const url = document.getElementById('qrUrl').value;
  const titulo = document.getElementById('qrModalTitulo').textContent;
  if (!url) return;
  const imgSrc = _qrCanvas ? _qrCanvas.toDataURL()
    : 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&qzone=1&data=' + encodeURIComponent(url);
  const w = window.open('', '_blank', 'width=400,height=500');
  w.document.write(`<!DOCTYPE html><html><head><title>${titulo}</title>
    <style>body{font-family:Arial,sans-serif;text-align:center;padding:2rem;background:#fff;color:#000}
    h2{font-size:1rem;margin-bottom:.5rem}p{font-size:.75rem;color:#555;margin-bottom:1rem}
    img{border:1px solid #ddd;border-radius:6px;padding:.5rem}
    .url{font-size:.6rem;word-break:break-all;color:#888;margin-top:.75rem}</style></head>
    <body><h2>⚙️ ${titulo}</h2><p>Escaneie para acessar a ficha completa do equipamento</p>
    <img src="${imgSrc}" width="220"><div class="url">${url}</div>
    <script>window.onload=()=>{window.print();}<\/script></body></html>`);
  w.document.close();
}
</script>
</body>
</html>