<?php /** Painel de dados — reservatório inferior */ ?>
              <div class="lte-tank-data lte-tank-v2__stats">
                <div class="lte-tank-data__hero">
                  <div class="lte-tank-data__hero-row">
                    <div class="lte-tank-data__hero-icon"><i class="bi bi-arrow-down-circle"></i></div>
                    <div class="lte-tank-data__hero-text">
                      <span class="lte-tank-data__hero-lbl">Reservatório inferior</span>
                      <span class="lte-tank-data__hero-val rc-val" id="infLv">--</span>
                    </div>
                    <span class="sbadge b-ok lte-tank-data__badge" id="infBadge">Normal</span>
                  </div>
                  <div class="lte-tank-data__bar" role="presentation">
                    <div class="lte-tank-data__bar-track">
                      <div class="lte-tank-data__bar-fill" id="infDataBar"></div>
                    </div>
                    <div class="lte-tank-data__bar-ticks"><span>0</span><span>50</span><span>100</span></div>
                  </div>
                </div>
                <div class="lte-tank-data__limits">
                  <div class="lte-tank-data__limit lte-tank-data__limit--max">
                    <i class="bi bi-arrow-up-short"></i>
                    <span class="lte-tank-data__limit-lbl">Máx</span>
                    <span class="lte-tank-data__limit-val rc-val" id="infMax">--</span>
                  </div>
                  <div class="lte-tank-data__limit lte-tank-data__limit--min">
                    <i class="bi bi-arrow-down-short"></i>
                    <span class="lte-tank-data__limit-lbl">Mín</span>
                    <span class="lte-tank-data__limit-val rc-val" id="infMin">--</span>
                  </div>
                  <div class="lte-tank-data__limit lte-tank-data__limit--crit">
                    <i class="bi bi-exclamation-triangle"></i>
                    <span class="lte-tank-data__limit-lbl">Crítico</span>
                    <span class="lte-tank-data__limit-val rc-val" id="infCrit">--</span>
                  </div>
                </div>
                <div class="lte-tank-data__metrics">
                  <div class="lte-tank-data__metric lte-tank-data__metric--vol">
                    <div class="lte-tank-data__metric-icon"><i class="bi bi-water"></i></div>
                    <div>
                      <span class="lte-tank-data__metric-lbl">Volume</span>
                      <span class="lte-tank-data__metric-val rc-val" id="infVol">--</span>
                    </div>
                  </div>
                  <div class="lte-tank-data__metric lte-tank-data__metric--ea">
                    <div class="lte-tank-data__metric-icon"><i class="bi bi-lightning-charge"></i></div>
                    <div>
                      <span class="lte-tank-data__metric-lbl">Entrada analógica</span>
                      <span class="lte-tank-data__metric-val rc-val" id="infEA">--</span>
                    </div>
                  </div>
                </div>
              </div>
