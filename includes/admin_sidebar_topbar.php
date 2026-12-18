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
    <button class="sb-item" data-tab="whatsapp" data-tip="WhatsApp Inbox" onclick="switchTab('whatsapp')">
      <svg class="sb-icon" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M8 2.2a5.8 5.8 0 00-5.8 5.8c0 1 .3 2 .8 2.9L2 14l3.2-1a5.8 5.8 0 102.8-10.8z"/><path d="M6 6.8c.2-.4.5-.4.7-.4h.3c.1 0 .3 0 .4.2l.6 1.4c.1.2 0 .3 0 .4l-.3.4c-.1.1-.2.2-.1.4.1.2.4.7.9 1.1.6.5 1.1.7 1.3.8.2.1.3 0 .4-.1l.5-.6c.1-.1.3-.2.4-.1l1.3.6c.1 0 .2.1.2.2v.2c-.1.5-.3 1-.7 1.2-.4.3-.8.3-1.1.2-.3-.1-1.3-.5-2.4-1.5-.8-.7-1.4-1.7-1.5-1.9-.1-.3-.4-.9-.2-1.4z"/></svg>
      <span class="sb-label">WhatsApp Inbox</span>
      <span class="sb-badge" id="sbBadgeWhatsapp" style="display:none"></span>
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
    <button class="sb-item" data-tab="instagram" data-tip="Instagram Marketing" onclick="switchTab('instagram')">
      <svg class="sb-icon" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="10" height="10" rx="3"/><circle cx="8" cy="8" r="2.2"/><circle cx="11.8" cy="4.2" r=".65" fill="currentColor" stroke="none"/></svg>
      <span class="sb-label">Instagram</span>
    </button>
    <button class="sb-item" data-tab="blog" data-tip="Blog Landing" onclick="switchTab('blog')">
      <svg class="sb-icon" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M3 2.5h10a1 1 0 011 1v9a1 1 0 01-1 1H3a1 1 0 01-1-1v-9a1 1 0 011-1z"/><path d="M5 5h6M5 7.5h4M5 10h5"/></svg>
      <span class="sb-label">Blog</span>
    </button>
    <button class="sb-item" data-tab="parceiros" data-tip="API Parceiros" onclick="switchTab('parceiros')">
      <svg class="sb-icon" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M2 5h5v6H2zM9 5h5v6H9z"/><path d="M4.5 3.5v1.5M11.5 3.5v1.5M4.5 11v1.5M11.5 11v1.5"/></svg>
      <span class="sb-label">API Parceiros</span>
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
    <?php $contaHidroEstilo = 'display:flex;align-items:center;gap:.35rem;padding:.38rem .85rem;border-radius:7px;font-size:.78rem;font-weight:600;cursor:pointer;background:transparent;border:1px solid rgba(0,207,255,.35);color:inherit;font-family:inherit'; include __DIR__ . '/conta_hidro_botao.php'; ?>
    <button class="tb-btn" id="tbNovoClienteBtn" onclick="openNovoCliente()">
      <svg width="11" height="11" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M8 2v12M2 8h12"/></svg>
      Novo cliente
    </button>
  </header>
