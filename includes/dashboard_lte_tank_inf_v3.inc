<?php /** Tanque inferior — Canvas Pro (IDs: tankInfCanvas, tankInfPct) */ ?>
                <div class="lte-tank-pro lte-tank-pro--inf" data-tank="inf">
                  <div class="lte-tank-pro__frame">
                    <canvas id="tankInfCanvas" class="lte-tank-pro__canvas" aria-hidden="true"></canvas>
                    <div class="lte-tank-pro__pct" id="tankInfPctBg">
                      <span id="tankInfPct" class="lte-tank-pro__pct-val">--%</span>
                    </div>
                  </div>
                  <svg aria-hidden="true" width="0" height="0" style="position:absolute;overflow:hidden">
                    <defs>
                      <linearGradient id="wGradI"><stop id="tankInfGradA"/><stop id="tankInfGradB" offset="100%"/></linearGradient>
                    </defs>
                    <ellipse id="tankInfGlow" cx="0" cy="0" rx="1" ry="1"/>
                    <rect id="tankInfFill" width="0" height="0"/>
                    <rect id="tankInfFillGlow" width="0" height="0"/>
                    <rect id="tankInfWaterDeep" width="0" height="0"/>
                    <rect id="tankInfWaterClip" width="0" height="0"/>
                    <g id="tankInfWaterFx"><g id="tankInfWaveG"/></g>
                    <line id="tankInfLevelLine" x1="0" y1="0" x2="0" y2="0"/>
                    <rect id="tankInfHudBar" width="0" height="0"/>
                  </svg>
                </div>
