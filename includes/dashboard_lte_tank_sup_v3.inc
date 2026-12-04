<?php /** Tanque superior — Canvas Pro (IDs: tankSupCanvas, tankSupPct) */ ?>
                <div class="lte-tank-pro lte-tank-pro--sup" data-tank="sup">
                  <div class="lte-tank-pro__frame">
                    <canvas id="tankSupCanvas" class="lte-tank-pro__canvas" aria-hidden="true"></canvas>
                    <div class="lte-tank-pro__pct" id="tankSupPctBg">
                      <span id="tankSupPct" class="lte-tank-pro__pct-val">--%</span>
                    </div>
                  </div>
                  <!-- stubs invisíveis — compat setRC legado -->
                  <svg aria-hidden="true" width="0" height="0" style="position:absolute;overflow:hidden">
                    <defs>
                      <linearGradient id="wGradS"><stop id="tankSupGradA"/><stop id="tankSupGradB" offset="100%"/></linearGradient>
                    </defs>
                    <ellipse id="tankSupGlow" cx="0" cy="0" rx="1" ry="1"/>
                    <rect id="tankSupFill" width="0" height="0"/>
                    <rect id="tankSupFillGlow" width="0" height="0"/>
                    <rect id="tankSupWaterDeep" width="0" height="0"/>
                    <rect id="tankSupWaterClip" width="0" height="0"/>
                    <g id="tankSupWaterFx"><g id="tankSupWaveG"/></g>
                    <line id="tankSupLevelLine" x1="0" y1="0" x2="0" y2="0"/>
                    <rect id="tankSupHudBar" width="0" height="0"/>
                  </svg>
                </div>
