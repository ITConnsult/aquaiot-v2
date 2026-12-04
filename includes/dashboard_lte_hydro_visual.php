<?php
/** Reservatórios — torre hidráulica conectada + diagrama (dashboard_lte) */
?>
  <!-- RESERVATÓRIOS — Torre hidráulica -->
  <section class="lte-hydro-section lte-tanks-section">
    <div class="lte-hydro-hero">
      <div class="lte-hydro-hero__glow" aria-hidden="true"></div>
      <div class="lte-hydro-hero__grid" aria-hidden="true"></div>
      <div class="lte-hydro-section__head" style="position:relative;z-index:1;margin-bottom:.75rem">
        <div class="lte-hydro-section__icon"><i class="bi bi-droplet-half"></i></div>
        <div>
          <h2 class="lte-hydro-section__title">Reservatórios</h2>
          <p class="lte-hydro-section__sub">Torre hidráulica — níveis, volume e sensores em tempo real</p>
        </div>
      </div>

      <div class="lte-tower-layout">
        <!-- Linha 1: tanques + conexão -->
        <div class="lte-tower-viz lte-tower-viz--sup">
          <div class="lte-hydro-tower__unit lte-hydro-tower__unit--sup">
            <span class="lte-hydro-tower__unit-tag lte-hydro-tower__unit-tag--sup">
              <i class="bi bi-house-fill"></i> Caixa d'água
            </span>
            <div class="lte-hydro-tower__tank tank-wrap">
<?php include __DIR__ . '/dashboard_lte_tank_sup_v3.inc'; ?>
            </div>
          </div>
        </div>

        <div class="lte-tower-bridge" aria-hidden="true">
<?php include __DIR__ . '/dashboard_lte_tower_pipe.inc'; ?>
        </div>

        <div class="lte-tower-viz lte-tower-viz--inf">
          <div class="lte-hydro-tower__unit lte-hydro-tower__unit--inf">
            <span class="lte-hydro-tower__unit-tag lte-hydro-tower__unit-tag--inf">
              <i class="bi bi-layers-fill"></i> Cisterna
            </span>
            <div class="lte-hydro-tower__tank tank-wrap">
<?php include __DIR__ . '/dashboard_lte_tank_inf_v3.inc'; ?>
            </div>
          </div>
          <div class="lte-hydro-tower__ground" aria-hidden="true">
            <span class="lte-hydro-tower__ground-line"></span>
            <span class="lte-hydro-tower__ground-lbl">Nível do solo</span>
          </div>
        </div>

        <!-- Linha 2: painéis de dados alinhados -->
        <article class="res-card sup lte-tank-v2 lte-tank-v2--data lte-tower-data" style="--tank-pct:0">
          <div class="lte-tank-v2__accent"></div>
<?php include __DIR__ . '/dashboard_lte_tank_data_sup.inc'; ?>
        </article>

        <div class="lte-tower-bridge lte-tower-bridge--spacer" aria-hidden="true"></div>

        <article class="res-card inf lte-tank-v2 lte-tank-v2--data lte-tower-data" style="--tank-pct:0">
          <div class="lte-tank-v2__accent"></div>
<?php include __DIR__ . '/dashboard_lte_tank_data_inf.inc'; ?>
        </article>
      </div>
    </div>
  </section>

  <!-- BOMBAS DE RECALQUE -->
  <section class="lte-hydro-section lte-pumps-section">
    <div class="lte-hydro-hero lte-pumps-hero">
      <div class="lte-hydro-hero__glow" aria-hidden="true"></div>
      <div class="lte-hydro-hero__grid" aria-hidden="true"></div>
      <header class="lte-pumps-hero__head">
        <div class="lte-hydro-section__head" style="position:relative;z-index:1;margin:0">
          <div class="lte-hydro-section__icon lte-hydro-section__icon--pump"><i class="bi bi-gear-wide-connected"></i></div>
          <div>
            <h2 class="lte-hydro-section__title">Bombas de Recalque</h2>
            <p class="lte-hydro-section__sub">Cisterna → recalque → caixa d'água</p>
          </div>
        </div>
        <span class="lte-pumps-hero__summary hdr-badge" id="bombasSummary" style="color:var(--muted)">--</span>
      </header>
      <div id="bombasRows" class="lte-pumps-grid"></div>
    </div>
  </section>

  <!-- DIAGRAMA v2 -->
  <section class="lte-hydro-section">
    <div class="scene-card lte-diagram-stage" id="cardDiagrama">
      <div class="lte-diagram-stage__corners" aria-hidden="true"></div>
      <div class="lte-diagram-stage__scan" aria-hidden="true"></div>
      <header class="lte-diagram-stage__head scene-hdr">
        <div>
          <div class="lte-hydro-section__head" style="margin-bottom:0">
            <div class="lte-hydro-section__icon lte-hydro-section__icon--diagram"><i class="bi bi-diagram-3"></i></div>
            <div>
              <h2 class="lte-hydro-section__title scene-title" style="margin:0">Diagrama Hidráulico</h2>
              <p class="lte-hydro-section__sub">Fluxo completo do sistema</p>
            </div>
          </div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
          <span class="lte-diagram-stage__live"><span class="lte-diagram-stage__live-dot"></span> Ao vivo</span>
          <span class="small font-monospace" style="color:var(--txt3)">Refresh 30s</span>
        </div>
      </header>
      <div class="lte-diagram-stage__canvas">
<?php include __DIR__ . '/_dash_diag_svg.inc'; ?>
      </div>
      <footer class="lte-diagram-legend">
        <span class="lte-diagram-legend__item"><span class="lte-diagram-legend__dot lte-diagram-legend__dot--flow"></span> Fluxo ativo</span>
        <span class="lte-diagram-legend__item"><span class="lte-diagram-legend__dot lte-diagram-legend__dot--pump"></span> Bomba ligada</span>
        <span class="lte-diagram-legend__item"><span class="lte-diagram-legend__dot lte-diagram-legend__dot--ground"></span> Nível do solo</span>
        <span class="lte-diagram-legend__item"><i class="bi bi-arrow-up-short" style="color:var(--cyan)"></i> Recalque</span>
        <span class="lte-diagram-legend__item"><i class="bi bi-arrow-down-short" style="color:#5599ff"></i> Gravidade</span>
      </footer>
    </div>
  </section>
