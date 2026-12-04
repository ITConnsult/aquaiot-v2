<!-- AVISO ROTAÇÃO MOBILE -->
<div class="rotate-overlay" id="rotateOverlay" aria-hidden="true">
  <div class="rot-ico">&#128241;</div>
  <div class="rot-title">Gire o dispositivo</div>
  <div class="rot-sub">O dashboard funciona melhor no modo paisagem (horizontal)</div>
  <button onclick="document.getElementById('rotateOverlay').style.display='none'" style="margin-top:.8rem;background:rgba(0,207,255,.12);border:1px solid rgba(0,207,255,.3);border-radius:8px;color:var(--cyan);font-family:'Outfit',sans-serif;font-size:.8rem;font-weight:700;padding:.55rem 1.4rem;cursor:pointer">Continuar assim mesmo</button>
</div>

<div class="toast-wrap" id="toastWrap"></div>

<nav class="mob-nav" id="mobNav">
  <button class="mob-btn" data-target="cardAbast" onclick="mobToggle('cardAbast')">
    <span class="mob-ico">&#127807;</span>Medi&ccedil;&atilde;o
  </button>
  <button class="mob-btn" data-target="cardDiagrama" onclick="mobToggle('cardDiagrama')">
    <span class="mob-ico">&#128295;</span>Diagrama
  </button>
  <button class="mob-btn" data-target="colConsumos" onclick="mobToggle('colConsumos')">
    <span class="mob-ico">&#128336;</span>Eventos
  </button>
  <a class="mob-btn" id="mobLinkHistorico" href="historico.php">
    <span class="mob-ico">&#128200;</span>Hist&oacute;rico
  </a>
  <a class="mob-btn" id="mobLinkRelatorio" href="relatorio.php">
    <span class="mob-ico">&#128438;</span>Assembleia
  </a>
  <a class="mob-btn" href="perfil.php">
    <span class="mob-ico">&#128100;</span>Perfil
  </a>
</nav>
<!-- LOADING HÍDRICO v2 -->
<div class="loading-overlay lte-loader" id="loadingOverlay">
  <div class="lte-loader__aurora" aria-hidden="true"></div>
  <div class="lte-loader__grid" aria-hidden="true"></div>
  <div class="lte-loader__content">
    <div class="lte-loader__tanks" aria-hidden="true">
      <div class="lte-loader__tank lte-loader__tank--sup">
        <div class="lte-loader__tank-glass"></div>
        <div class="lte-loader__tank-water"><div class="lte-loader__wave"></div></div>
      </div>
      <div class="lte-loader__pipe"></div>
      <div class="lte-loader__tank lte-loader__tank--inf">
        <div class="lte-loader__tank-glass"></div>
        <div class="lte-loader__tank-water lte-loader__tank-water--delay"><div class="lte-loader__wave"></div></div>
      </div>
    </div>
    <div class="lte-loader__brand">
      <i class="bi bi-droplet-fill"></i>
      <span class="lte-loader__label">AquaIOT</span>
      <span class="lte-loader__tag">Sincronizando sistemas…</span>
    </div>
    <div class="lte-loader__progress-wrap">
      <div class="lte-loader__progress"><div class="lte-loader__bar" id="ldPctBar"></div></div>
      <span class="lte-loader__pct" id="ldPct">0%</span>
    </div>
    <div class="ld-sub lte-loader__dots"><span class="ld-dot"></span><span class="ld-dot"></span><span class="ld-dot"></span></div>
  </div>
</div>
<!-- ═══ VISÃO GERAL (multi-sistema) v2 ═══ -->
<div id="overviewPanel" class="lte-ov-panel" style="display:none">
  <div class="lte-ov-panel__hero">
    <div class="lte-ov-panel__hero-glow" aria-hidden="true"></div>
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 position-relative" style="z-index:1">
      <div class="d-flex align-items-center gap-3">
        <div class="lte-hydro-section__icon"><i class="bi bi-grid-3x3-gap"></i></div>
        <div>
          <h2 class="lte-hydro-section__title h5 mb-0">Visão Geral</h2>
          <p class="lte-hydro-section__sub mb-0">Todos os seus sistemas em um painel</p>
        </div>
      </div>
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <span id="ovCountdown" class="lte-ov-chip"></span>
        <span id="ovLastUpdate" class="lte-ov-chip"></span>
        <button type="button" class="btn btn-sm btn-outline-info" onclick="_ovCountdown=1"><i class="bi bi-arrow-clockwise me-1"></i>Atualizar</button>
      </div>
    </div>
  </div>
  <div id="ovGrid" class="row g-3 lte-ov-grid"></div>
</div>

<div id="mainContent" class="dash-grid" style="display:none">

<!-- ═══════════ COLUNA ESQUERDA ═══════════ -->
<div class="col-left lte-col-side lte-col-side--left">

  <article class="card lte-dash-panel lte-dash-panel--sys">
    <header class="lte-dash-panel__hdr">
      <div class="lte-dash-panel__icon lte-dash-panel__icon--sys"><i class="bi bi-broadcast-pin"></i></div>
      <div class="lte-dash-panel__titles">
        <h3 class="lte-dash-panel__title">Informações do Sistema</h3>
        <p class="lte-dash-panel__sub">Conectividade e consumo do dia</p>
      </div>
      <span class="lte-dash-pill" id="sysOnlineBadge">--</span>
    </header>
    <div class="lte-kpi-grid sys-grid">
      <div class="lte-kpi-mini sf">
        <span class="lte-kpi-mini__icon"><i class="bi bi-hdd-network"></i></span>
        <div class="lte-kpi-mini__body">
          <span class="sf-lbl lte-kpi-mini__lbl">IP Local</span>
          <span class="sf-val c lte-kpi-mini__val" id="sysIp">--</span>
        </div>
      </div>
      <div class="lte-kpi-mini sf">
        <span class="lte-kpi-mini__icon"><i class="bi bi-clock-history"></i></span>
        <div class="lte-kpi-mini__body">
          <span class="sf-lbl lte-kpi-mini__lbl">Atualização</span>
          <span class="sf-val lte-kpi-mini__val" id="sysUpdate">--</span>
        </div>
      </div>
      <div class="lte-kpi-mini sf">
        <span class="lte-kpi-mini__icon"><i class="bi bi-shield-check"></i></span>
        <div class="lte-kpi-mini__body">
          <span class="sf-lbl lte-kpi-mini__lbl">Alarme</span>
          <span class="sf-val g lte-kpi-mini__val" id="sysAlarm">--</span>
        </div>
      </div>
      <div class="lte-kpi-mini sf">
        <span class="lte-kpi-mini__icon"><i class="bi bi-wifi-off"></i></span>
        <div class="lte-kpi-mini__body">
          <span class="sf-lbl lte-kpi-mini__lbl">Quedas Internet Hoje</span>
          <span class="sf-val lte-kpi-mini__val lte-kpi-mini__val--cyan" id="sysQuedasInternet">--</span>
        </div>
      </div>
      <div class="lte-kpi-mini sf lte-kpi-mini--highlight">
        <span class="lte-kpi-mini__icon lte-kpi-mini__icon--warn"><i class="bi bi-droplet"></i></span>
        <div class="lte-kpi-mini__body">
          <span class="sf-lbl lte-kpi-mini__lbl">Consumo Hoje (m³)</span>
          <span class="sf-val y lte-kpi-mini__val lte-kpi-mini__val--lg" id="kpiConsumoHoje">--</span>
        </div>
      </div>
      <div class="lte-kpi-mini sf lte-kpi-mini--highlight">
        <span class="lte-kpi-mini__icon lte-kpi-mini__icon--warn"><i class="bi bi-speedometer2"></i></span>
        <div class="lte-kpi-mini__body">
          <span class="sf-lbl lte-kpi-mini__lbl">Consumo Hoje (L)</span>
          <span class="sf-val y lte-kpi-mini__val lte-kpi-mini__val--lg" id="kpiConsumoHojeL">--</span>
        </div>
      </div>
    </div>
  </article>

  <article class="card lte-dash-panel lte-dash-panel--autonomy" id="cardAutonomia" style="display:none">
    <header class="lte-dash-panel__hdr">
      <div class="lte-dash-panel__icon lte-dash-panel__icon--water"><i class="bi bi-moisture"></i></div>
      <div class="lte-dash-panel__titles">
        <h3 class="lte-dash-panel__title">Autonomia Hídrica</h3>
        <p class="lte-dash-panel__sub">Estimativa com base no consumo</p>
      </div>
      <span class="lte-dash-pill lte-dash-pill--cyan" id="autonomiaBadge">--</span>
    </header>
    <div class="lte-autonomy">
      <div class="lte-autonomy__hero">
        <span class="lte-autonomy__hero-lbl">Total dos dois reservatórios</span>
        <div class="lte-autonomy__hero-val" id="autonomiaTotalVal">--</div>
        <div class="lte-autonomy__hero-sub" id="autonomiaTotalSub"></div>
      </div>
      <div class="lte-autonomy__split">
        <div class="lte-autonomy__cell lte-autonomy__cell--sup">
          <span class="lte-autonomy__cell-tag"><i class="bi bi-arrow-up-short"></i> Superior</span>
          <div class="lte-autonomy__cell-val" id="autonomiaSupVal">--</div>
          <div class="lte-autonomy__cell-sub" id="autonomiaSupSub"></div>
        </div>
        <div class="lte-autonomy__cell lte-autonomy__cell--inf">
          <span class="lte-autonomy__cell-tag"><i class="bi bi-arrow-down-short"></i> Inferior</span>
          <div class="lte-autonomy__cell-val" id="autonomiaInfVal">--</div>
          <div class="lte-autonomy__cell-sub" id="autonomiaInfSub"></div>
        </div>
      </div>
      <p class="lte-autonomy__foot" id="autonomiaConsumoInfo"></p>
    </div>
  </article>

  <article class="card lte-dash-panel lte-dash-panel--quadro" id="quadroCard" style="display:none">
    <header class="lte-dash-panel__hdr">
      <div class="lte-dash-panel__icon lte-dash-panel__icon--power"><i class="bi bi-lightning-charge"></i></div>
      <div class="lte-dash-panel__titles">
        <h3 class="lte-dash-panel__title">Estado do Painel</h3>
        <p class="lte-dash-panel__sub">Entradas digitais do quadro</p>
      </div>
      <span class="lte-dash-pill" id="quadroBadge">--</span>
    </header>
    <div id="quadroRows" class="lte-status-list"></div>
  </article>

  <article class="card lte-dash-panel lte-dash-panel--abast" id="cardAbast">
    <header class="lte-dash-panel__hdr">
      <div class="lte-dash-panel__icon lte-dash-panel__icon--green"><i class="bi bi-funnel"></i></div>
      <div class="lte-dash-panel__titles">
        <h3 class="lte-dash-panel__title">Abastecimento e Medição</h3>
        <p class="lte-dash-panel__sub">Sensores de nível e hidrômetro</p>
      </div>
      <span class="lte-dash-pill lte-dash-pill--ok" id="abastSummary">--</span>
    </header>
    <div id="abastRows" class="lte-status-list"></div>
  </article>

</div>

<!-- ═══════════ COLUNA DIREITA ═══════════ -->
<div class="col-right">

  <!-- Alarm banner -->
  <div class="alarm-banner hidden" id="alarmBanner">
    <span style="font-size:.95rem;animation:alarmShake 2s ease infinite">&#x1F6A8;</span>
    <span class="alarm-text" id="alarmText">Alarme ativo</span>
  </div>
  <?php include __DIR__ . '/dashboard_lte_hydro_visual.php'; ?>


</div><!-- /col-right -->

<!-- ═══════════ COLUNA DIREITA — EVENTOS & GRÁFICOS ═══════════ -->
<div class="col-left lte-col-side lte-col-side--right" id="colConsumos">

  <article class="card lte-dash-panel lte-dash-panel--events">
    <header class="lte-dash-panel__hdr">
      <div class="lte-dash-panel__icon lte-dash-panel__icon--events"><i class="bi bi-clock-history"></i></div>
      <div class="lte-dash-panel__titles">
        <h3 class="lte-dash-panel__title">Últimos Eventos</h3>
        <p class="lte-dash-panel__sub">Alertas e ocorrências recentes</p>
      </div>
      <span class="lte-dash-pill" id="evBadge">--</span>
    </header>
    <div class="ev-list lte-ev-list" id="evList"></div>
  </article>

  <article class="chart-card lte-chart-panel lte-chart-panel--sup">
    <header class="lte-chart-panel__hdr cht-hdr">
      <div class="lte-chart-panel__accent cht-dot"></div>
      <div class="lte-chart-panel__titles">
        <h3 class="lte-chart-panel__title">Consumo Superior</h3>
        <span class="lte-chart-panel__period">Últimos 30 dias</span>
      </div>
      <div class="lte-chart-panel__kpis">
        <span class="lte-chart-kpi" id="kpiSup30"></span>
        <span class="lte-chart-kpi lte-chart-kpi--muted" id="kpiSupMedia"></span>
      </div>
    </header>
    <div class="chart-wrap lte-chart-panel__canvas"><canvas id="chartSup"></canvas></div>
  </article>

  <article class="chart-card lte-chart-panel lte-chart-panel--inf">
    <header class="lte-chart-panel__hdr cht-hdr">
      <div class="lte-chart-panel__accent cht-dot"></div>
      <div class="lte-chart-panel__titles">
        <h3 class="lte-chart-panel__title">Consumo Inferior</h3>
        <span class="lte-chart-panel__period">Últimos 30 dias</span>
      </div>
      <div class="lte-chart-panel__kpis">
        <span class="lte-chart-kpi" id="kpiInf30"></span>
        <span class="lte-chart-kpi lte-chart-kpi--muted" id="kpiInfMedia"></span>
      </div>
    </header>
    <div class="chart-wrap lte-chart-panel__canvas"><canvas id="chartInf"></canvas></div>
  </article>

</div><!-- /col-consumos -->
</div>
