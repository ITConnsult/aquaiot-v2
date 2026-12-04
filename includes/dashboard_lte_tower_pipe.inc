<?php /** Tubo horizontal entre reservatórios (torre lado a lado) */ ?>
          <div class="lte-hydro-tower__pipe">
            <svg class="lte-hydro-tower__pipe-svg lte-hydro-tower__pipe-svg--h" viewBox="0 0 72 48" width="72" height="48">
              <defs>
                <linearGradient id="towerPipeGradH" x1="0" y1="0" x2="1" y2="0">
                  <stop offset="0%" stop-color="#667788"/><stop offset="50%" stop-color="#c8d8e8"/><stop offset="100%" stop-color="#8899aa"/>
                </linearGradient>
                <linearGradient id="towerFlowGradH" x1="0" y1="0" x2="1" y2="0">
                  <stop offset="0%" stop-color="#00e8ff" stop-opacity=".6"/>
                  <stop offset="50%" stop-color="#00e8ff" stop-opacity=".95"/>
                  <stop offset="100%" stop-color="#5599ff" stop-opacity=".5"/>
                </linearGradient>
              </defs>
              <rect x="2" y="18" width="8" height="12" rx="3" fill="url(#towerPipeGradH)" stroke="#556677" stroke-width=".6"/>
              <rect x="62" y="18" width="8" height="12" rx="3" fill="url(#towerPipeGradH)" stroke="#556677" stroke-width=".6"/>
              <rect x="8" y="20" width="56" height="8" rx="4" fill="rgba(8,18,32,.9)" stroke="rgba(0,180,255,.25)" stroke-width="1"/>
              <rect x="10" y="22" width="52" height="4" rx="2" fill="url(#towerPipeGradH)" opacity=".35"/>
              <rect x="12" y="22" width="12" height="4" rx="2" fill="url(#towerFlowGradH)" opacity=".85">
                <animate attributeName="x" values="12;48;12" dur="2s" repeatCount="indefinite"/>
                <animate attributeName="opacity" values=".9;.25;.9" dur="2s" repeatCount="indefinite"/>
              </rect>
              <circle cx="24" cy="24" r="1.8" fill="#00e8ff" opacity=".85">
                <animate attributeName="cx" values="14;58;14" dur="1.6s" repeatCount="indefinite"/>
              </circle>
              <circle cx="40" cy="24" r="1.4" fill="#66eeff" opacity=".65">
                <animate attributeName="cx" values="18;54;18" dur="2.1s" repeatCount="indefinite"/>
              </circle>
              <path d="M36 8 L36 18" stroke="rgba(0,180,255,.25)" stroke-width="1.2" stroke-linecap="round"/>
              <path d="M36 30 L36 40" stroke="rgba(85,153,255,.3)" stroke-width="1.2" stroke-linecap="round"/>
            </svg>
            <span class="lte-hydro-tower__pipe-tag"><i class="bi bi-arrow-right"></i> Gravidade</span>
          </div>
