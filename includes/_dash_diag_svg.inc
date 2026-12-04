        <svg id="diag" width="100%" viewBox="0 0 1100 520" preserveAspectRatio="xMidYMid meet" style="display:block;overflow:visible">
          <defs>
            <linearGradient id="dgPH" x1="0" y1="0" x2="0" y2="1">
              <stop offset="0%" stop-color="#8a96a8"/>
              <stop offset="22%" stop-color="#5c6878"/>
              <stop offset="55%" stop-color="#3a4452"/>
              <stop offset="100%" stop-color="#181e28"/>
            </linearGradient>
            <linearGradient id="dgPV" x1="0" y1="0" x2="1" y2="0">
              <stop offset="0%" stop-color="#181e28"/>
              <stop offset="22%" stop-color="#3a4452"/>
              <stop offset="55%" stop-color="#5c6878"/>
              <stop offset="100%" stop-color="#8a96a8"/>
            </linearGradient>
            <linearGradient id="dgPipeHCyl" x1="0" y1="0" x2="0" y2="1">
              <stop offset="0%" stop-color="#9aa5b5"/>
              <stop offset="15%" stop-color="#707d8f"/>
              <stop offset="45%" stop-color="#434d5c"/>
              <stop offset="75%" stop-color="#2a323e"/>
              <stop offset="100%" stop-color="#141a22"/>
            </linearGradient>
            <linearGradient id="dgPipeVCyl" x1="0" y1="0" x2="1" y2="0">
              <stop offset="0%" stop-color="#141a22"/>
              <stop offset="25%" stop-color="#2a323e"/>
              <stop offset="55%" stop-color="#707d8f"/>
              <stop offset="85%" stop-color="#9aa5b5"/>
              <stop offset="100%" stop-color="#181e28"/>
            </linearGradient>
            <linearGradient id="dgPipeBoreH" x1="0" y1="0" x2="0" y2="1">
              <stop offset="0%" stop-color="#243040"/>
              <stop offset="50%" stop-color="#0a1018"/>
              <stop offset="100%" stop-color="#243040"/>
            </linearGradient>
            <linearGradient id="dgPipeBoreV" x1="0" y1="0" x2="1" y2="0">
              <stop offset="0%" stop-color="#0a1018"/>
              <stop offset="50%" stop-color="#182430"/>
              <stop offset="100%" stop-color="#0a1018"/>
            </linearGradient>
            <radialGradient id="dgElbowGrad" cx="50%" cy="50%" r="50%">
              <stop offset="0%" stop-color="#6a7585"/>
              <stop offset="70%" stop-color="#3a4452"/>
              <stop offset="100%" stop-color="#222830"/>
            </radialGradient>
            <linearGradient id="dgFlange" x1="0" y1="0" x2="1" y2="0">
              <stop offset="0%" stop-color="#555f6e"/>
              <stop offset="50%" stop-color="#8a95a5"/>
              <stop offset="100%" stop-color="#555f6e"/>
            </linearGradient>
            <linearGradient id="dgWater" x1="0" y1="0" x2="0" y2="1">
              <stop offset="0%"   stop-color="#66eeff" stop-opacity=".75"/>
              <stop offset="100%" stop-color="#0077cc" stop-opacity=".9"/>
            </linearGradient>
            <linearGradient id="dgWaterInf" x1="0" y1="0" x2="0" y2="1">
              <stop offset="0%" stop-color="#7ab8ff" stop-opacity=".8"/>
              <stop offset="100%" stop-color="#1a44aa" stop-opacity=".95"/>
            </linearGradient>
            <linearGradient id="dgWaterSup" x1="0" y1="0" x2="0" y2="1">
              <stop offset="0%" stop-color="#88f0ff" stop-opacity=".85"/>
              <stop offset="100%" stop-color="#0099dd" stop-opacity=".95"/>
            </linearGradient>
            <linearGradient id="dgPumpMotor" x1="0" y1="0" x2="0" y2="1">
              <stop offset="0%" stop-color="#3a5068"/><stop offset="100%" stop-color="#141c28"/>
            </linearGradient>
            <linearGradient id="dgRoof" x1="0" y1="0" x2="0" y2="1">
              <stop offset="0%" stop-color="#3a4a5a"/><stop offset="100%" stop-color="#1a2430"/>
            </linearGradient>
            <linearGradient id="dgWinLit" x1="0" y1="0" x2="0" y2="1">
              <stop offset="0%" stop-color="rgba(0,207,255,.18)"/><stop offset="100%" stop-color="rgba(0,80,140,.08)"/>
            </linearGradient>
            <linearGradient id="dgMetal" x1="0" y1="0" x2="1" y2="0">
              <stop offset="0%" stop-color="#555"/><stop offset="30%" stop-color="#777"/><stop offset="50%" stop-color="#999"/><stop offset="70%" stop-color="#777"/><stop offset="100%" stop-color="#555"/>
            </linearGradient>
            <linearGradient id="dgGlass" x1="0" y1="0" x2="1" y2="0">
              <stop offset="0%"   stop-color="rgba(255,255,255,.10)"/>
              <stop offset="30%"  stop-color="rgba(255,255,255,.02)"/>
              <stop offset="70%"  stop-color="rgba(255,255,255,.02)"/>
              <stop offset="100%" stop-color="rgba(255,255,255,.08)"/>
            </linearGradient>
            <linearGradient id="dgBuild" x1="0" y1="0" x2="0" y2="1">
              <stop offset="0%"   stop-color="#2a3545"/>
              <stop offset="100%" stop-color="#1a2230"/>
            </linearGradient>
            <!-- Cisterna: x=169,y=436 w=160,h=70 (subterrânea) -->
            <clipPath id="clipCis"><rect x="169" y="436" width="160" height="70" rx="3"/></clipPath>
            <!-- Caixa Superior: x=636,y=81 w=158,h=98 -->
            <clipPath id="clipSup"><rect x="636" y="81" width="158" height="98" rx="3"/></clipPath>
            <filter id="fgC" x="-50%" y="-50%" width="200%" height="200%">
              <feGaussianBlur stdDeviation="2.5" result="b"/><feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge>
            </filter>
            <filter id="fgW" x="-30%" y="-30%" width="160%" height="160%">
              <feGaussianBlur stdDeviation="1.8" result="b"/><feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge>
            </filter>
            <filter id="dgShadow"><feDropShadow dx="0" dy="2" stdDeviation="4" flood-color="#000" flood-opacity=".5"/></filter>
            <filter id="dgPipeSh"><feDropShadow dx="0" dy="1.5" stdDeviation="2" flood-color="#000" flood-opacity=".55"/></filter>
            <filter id="dgNeon"><feGaussianBlur stdDeviation="2.5" result="b"/><feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge></filter>
            <!-- Tubo horizontal (sem flanges — junções limpas) -->
            <symbol id="dgSymPipeH" viewBox="0 0 100 16" preserveAspectRatio="none">
              <rect x="0" y="0" width="100" height="16" rx="8" fill="url(#dgPipeHCyl)" stroke="#2e3846" stroke-width=".7"/>
              <rect x="1.5" y="1" width="97" height="3.5" rx="1.8" fill="rgba(255,255,255,.14)"/>
              <rect x="3" y="5.5" width="94" height="5" rx="2.5" fill="url(#dgPipeBoreH)"/>
              <rect x="3" y="6.5" width="94" height="1.2" rx=".6" fill="rgba(0,200,255,.07)"/>
              <rect x="3" y="12" width="94" height="2" rx="1" fill="rgba(0,0,0,.22)"/>
            </symbol>
            <!-- Tubo vertical (sem flanges) -->
            <symbol id="dgSymPipeV" viewBox="0 0 16 100" preserveAspectRatio="none">
              <rect x="0" y="0" width="16" height="100" rx="8" fill="url(#dgPipeVCyl)" stroke="#2e3846" stroke-width=".7"/>
              <rect x="1" y="1.5" width="3.5" height="97" rx="1.8" fill="rgba(255,255,255,.12)"/>
              <rect x="5.5" y="3" width="5" height="94" rx="2.5" fill="url(#dgPipeBoreV)"/>
              <rect x="6.5" y="3" width="1.2" height="94" rx=".6" fill="rgba(0,200,255,.06)"/>
              <rect x="12" y="3" width="2" height="94" rx="1" fill="rgba(0,0,0,.2)"/>
            </symbol>
            <!-- Flange terminal -->
            <symbol id="dgSymFlangeH" viewBox="0 0 5 16">
              <ellipse cx="2.5" cy="8" rx="2.5" ry="8" fill="url(#dgFlange)" stroke="#5a6474" stroke-width=".5"/>
            </symbol>
            <symbol id="dgSymFlangeV" viewBox="0 0 16 5">
              <ellipse cx="8" cy="2.5" rx="8" ry="2.5" fill="url(#dgFlange)" stroke="#5a6474" stroke-width=".5"/>
            </symbol>
            <!-- Cotovelo 90° (H→V para baixo) -->
            <symbol id="dgSymElbowBR" viewBox="0 0 20 20">
              <path d="M2 10 H10 A10 10 0 0 1 20 20" fill="none" stroke="url(#dgPipeHCyl)" stroke-width="16" stroke-linecap="round" stroke-linejoin="round"/>
              <path d="M2 10 H10 A10 10 0 0 1 20 20" fill="none" stroke="url(#dgPipeBoreH)" stroke-width="6" stroke-linecap="round" stroke-linejoin="round" opacity=".85"/>
              <circle cx="10" cy="10" r="9" fill="url(#dgElbowGrad)" stroke="#3a4452" stroke-width=".8"/>
              <circle cx="10" cy="10" r="4.5" fill="url(#dgPipeBoreH)"/>
            </symbol>
            <!-- Cotovelo 90° (V→H para direita, topo) -->
            <symbol id="dgSymElbowTR" viewBox="0 0 20 20">
              <path d="M10 18 V10 A10 10 0 0 1 20 0" fill="none" stroke="url(#dgPipeVCyl)" stroke-width="16" stroke-linecap="round" stroke-linejoin="round"/>
              <circle cx="10" cy="10" r="9" fill="url(#dgElbowGrad)" stroke="#3a4452" stroke-width=".8"/>
              <circle cx="10" cy="10" r="4.5" fill="url(#dgPipeBoreV)"/>
            </symbol>
            <!-- Cotovelo 90° (V→H para direita, base) -->
            <symbol id="dgSymElbowBL" viewBox="0 0 20 20">
              <path d="M0 10 H10 A10 10 0 0 0 10 0 V0" fill="none" stroke="url(#dgPipeHCyl)" stroke-width="16" stroke-linecap="round"/>
              <circle cx="10" cy="10" r="9" fill="url(#dgElbowGrad)" stroke="#3a4452" stroke-width=".8"/>
              <circle cx="10" cy="10" r="4.5" fill="url(#dgPipeBoreH)"/>
            </symbol>
            <marker id="dgArrow" viewBox="0 0 10 6" refX="10" refY="3" markerWidth="8" markerHeight="6" orient="auto">
              <path d="M0,0 L10,3 L0,6 Z" fill="#00b4ff" opacity=".7"/>
            </marker>
            <linearGradient id="dgBgGrad" x1="0" y1="0" x2="1100" y2="520" gradientUnits="userSpaceOnUse">
              <stop offset="0%" stop-color="#050b14"/>
              <stop offset="45%" stop-color="#071422"/>
              <stop offset="100%" stop-color="#030810"/>
            </linearGradient>
            <radialGradient id="dgBgGlow" cx="550" cy="280" r="400" gradientUnits="userSpaceOnUse">
              <stop offset="0%" stop-color="rgba(0,120,200,.12)"/>
              <stop offset="100%" stop-color="rgba(0,0,0,0)"/>
            </radialGradient>
            <!-- Fluxo de água — gradiente animável -->
            <linearGradient id="dgFlowGrad" x1="0" y1="0" x2="1" y2="0">
              <stop offset="0%" stop-color="#006699" stop-opacity=".15"/>
              <stop offset="35%" stop-color="#22ccff" stop-opacity=".85"/>
              <stop offset="50%" stop-color="#aaf8ff" stop-opacity="1"/>
              <stop offset="65%" stop-color="#22ccff" stop-opacity=".85"/>
              <stop offset="100%" stop-color="#006699" stop-opacity=".15"/>
            </linearGradient>
            <linearGradient id="dgFlowGradV" x1="0" y1="1" x2="0" y2="0">
              <stop offset="0%" stop-color="#006699" stop-opacity=".15"/>
              <stop offset="35%" stop-color="#22ccff" stop-opacity=".85"/>
              <stop offset="50%" stop-color="#aaf8ff" stop-opacity="1"/>
              <stop offset="65%" stop-color="#22ccff" stop-opacity=".85"/>
              <stop offset="100%" stop-color="#006699" stop-opacity=".15"/>
            </linearGradient>
            <filter id="dgFlowGlow" x="-30%" y="-30%" width="160%" height="160%">
              <feGaussianBlur stdDeviation="2.2" result="b"/>
              <feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge>
            </filter>
          </defs>
    
          <!-- Grid tubulação: PH=16 | solo Y=415 | sub Y=471 | recalque Y=395/127 | gravidade Y=289 -->
          <rect x="0" y="0" width="1100" height="520" fill="url(#dgBgGrad)"/>
          <rect x="0" y="0" width="1100" height="520" fill="url(#dgBgGlow)"/>
    
          <!-- ═══ CHÃO / SOLO ═══ -->
          <line x1="0" y1="430" x2="1100" y2="430" stroke="rgba(60,200,80,.4)" stroke-width="1.6" stroke-dasharray="16 8"/>
          <text x="550" y="424" text-anchor="middle" fill="rgba(60,200,80,.42)" font-size="7.5" font-weight="700" font-family="sans-serif" letter-spacing="3">NÍVEL DO SOLO</text>
          <rect x="0" y="430" width="1100" height="90" fill="rgba(3,8,16,.65)"/>
          <line x1="0" y1="462" x2="1100" y2="462" stroke="rgba(40,80,30,.1)" stroke-width=".6" stroke-dasharray="6 11"/>
          <line x1="0" y1="494" x2="1100" y2="494" stroke="rgba(40,80,30,.07)" stroke-width=".6" stroke-dasharray="6 11"/>
    
          <!-- ═══════════════════════════════════════════════════════
               1. CONCESSIONÁRIA — fundo da caixa alinhado ao solo (y=430)
          ═══════════════════════════════════════════════════════ -->
          <text x="98" y="335" text-anchor="middle" fill="#fff" font-family="sans-serif" font-size="11" font-weight="700" letter-spacing="1">CONCESSIONÁRIA</text>
          <text x="98" y="323" text-anchor="middle" fill="rgba(200,214,229,.35)" font-family="sans-serif" font-size="9" letter-spacing="2">ENTRADA</text>
          <!-- Tubo vindo da rua -->
          <g filter="url(#dgPipeSh)">
            <use href="#dgSymPipeH" x="0" y="407" width="38" height="16"/>
            <use href="#dgSymFlangeH" x="0" y="407" width="5" height="16"/>
          </g>
          <!-- Caixa do hidrômetro -->
          <rect x="36" y="346" width="124" height="84" rx="10" fill="#141e28" stroke="rgba(0,207,255,.2)" stroke-width="1.2" filter="url(#dgShadow)"/>
          <rect x="36" y="346" width="124" height="84" rx="10" fill="url(#dgGlass)" opacity=".35" pointer-events="none"/>
          <rect x="42" y="353" width="112" height="30" rx="5" fill="#0a121c" stroke="rgba(0,180,255,.22)" stroke-width=".6"/>
          <text x="98" y="365" text-anchor="middle" fill="rgba(0,207,255,.5)" font-family="sans-serif" font-size="7" font-weight="500" letter-spacing=".8">CONSUMO HOJE</text>
          <text id="diagHidro" x="98" y="381" text-anchor="middle" fill="rgba(0,207,255,.75)" font-size="13" font-weight="900" font-family="monospace">-- L</text>
          <line x1="42" y1="391" x2="154" y2="391" stroke="rgba(0,180,255,.12)" stroke-width=".5"/>
          <!-- Arco do medidor (base em y=427, apex ~y=400, não alcança CONSUMO HOJE) -->
          <path d="M55 427 A48 48 0 0 1 141 427" fill="none" stroke="rgba(0,207,255,.06)" stroke-width="10" stroke-linecap="round"/>
          <path d="M55 427 A48 48 0 0 1 74 407"  fill="none" stroke="rgba(0,207,255,.45)" stroke-width="8" stroke-linecap="round" filter="url(#dgNeon)"/>
          <path d="M74 407 A48 48 0 0 1 98  400"  fill="none" stroke="rgba(255,214,0,.5)"  stroke-width="8" stroke-linecap="round"/>
          <path d="M98 400 A48 48 0 0 1 122 407" fill="none" stroke="rgba(255,80,60,.35)" stroke-width="8" stroke-linecap="round"/>
          <circle cx="98" cy="423" r="52" fill="none" stroke="rgba(0,207,255,.04)" stroke-width="1"/>
          <line id="gaugeNeedle" x1="98" y1="423" x2="112" y2="409" stroke="#00cfff" stroke-width="2.8" stroke-linecap="round" filter="url(#fgC)">
            <animateTransform attributeName="transform" type="rotate" values="0 98 423;4 98 423;0 98 423" dur="1.8s" repeatCount="indefinite"/>
          </line>
          <circle cx="98" cy="423" r="6" fill="#0a1520" stroke="rgba(0,207,255,.35)" stroke-width="1.2"/>
          <circle cx="98" cy="423" r="3" fill="rgba(0,207,255,.75)" filter="url(#fgC)"/>
          <text x="98" y="429" text-anchor="middle" fill="rgba(200,214,229,.4)" font-family="sans-serif" font-size="8" font-weight="500">HIDRÔMETRO</text>
          <!-- Tubo saída do medidor → cotovelo cisterna -->
          <g filter="url(#dgPipeSh)">
            <use href="#dgSymPipeH" x="160" y="407" width="37" height="16"/>
            <circle cx="197" cy="415" r="9" fill="url(#dgElbowGrad)" stroke="#3a4452" stroke-width=".8"/>
            <circle cx="197" cy="415" r="4.5" fill="url(#dgPipeBoreH)"/>
            <use href="#dgSymPipeV" x="189" y="424" width="16" height="14"/>
            <use href="#dgSymFlangeV" x="189" y="436" width="16" height="5"/>
          </g>
          <!-- Boia automática (fora do medidor, no trecho de saída) -->
          <circle id="diagBoia" cx="178" cy="415" r="11" fill="#0c141c" stroke="rgba(0,255,136,.55)" stroke-width="1.4" filter="url(#dgShadow)"/>
          <circle cx="178" cy="415" r="7" fill="none" stroke="rgba(0,255,136,.15)" stroke-width=".8"/>
          <text id="diagBoiaTxt" x="178" y="419" text-anchor="middle" fill="#00ff88" font-family="system-ui,sans-serif" font-size="7.5" font-weight="800">A</text>
          <text x="178" y="404" text-anchor="middle" fill="rgba(200,214,229,.3)" font-family="sans-serif" font-size="7">BOIA</text>
    
          <!-- ═══════════════════════════════════════════════════════
               PIPE 4 — ALIMENTAÇÃO: CONCESSIONÁRIA → CISTERNA
               Saída do medidor → cotovelo → desce para a cisterna subterrânea
          ═══════════════════════════════════════════════════════ -->
          <!-- Cotovelo H→V + descida para cisterna (continuação) -->
          <!-- (integrado acima — centro eixo Y=415 / X=197) -->
          <path d="M4 415 L36 415"
            stroke="rgba(0,207,255,.35)" stroke-width="3" fill="none" stroke-linecap="round"/>
          <path id="pConc" d="M162 415 L197 415 L197 436"
            stroke="rgba(0,207,255,.35)" stroke-width="3" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
          <!-- Fluxo animado — controlado por JS via flowConc -->
          <g id="flowConc">
            <path class="dg-flow-glow" d="M4 415 H36 M162 415 H197 V436"/>
            <path class="dg-flow-core dg-flow-h" d="M4 415 H36 M162 415 H197 V436"/>
            <path class="dg-flow-shine dg-flow-h" d="M4 415 H36 M162 415 H197 V436"/>
            <circle class="dg-flow-particle" r="1.4" fill="#88eeff" opacity=".9">
              <animateMotion dur="0.7s" repeatCount="indefinite" path="M4 415 H36"/>
            </circle>
            <circle class="dg-flow-particle" r="2.2" fill="#aaf8ff" filter="url(#dgFlowGlow)">
              <animateMotion dur="1.6s" repeatCount="indefinite" path="M162 415 H197 V436"/>
            </circle>
            <circle class="dg-flow-particle" r="1.6" fill="#66ddff" opacity=".8">
              <animateMotion dur="1.6s" repeatCount="indefinite" begin=".5s" path="M162 415 H197 V436"/>
            </circle>
            <circle class="dg-flow-particle" r="1.2" fill="#ccf8ff" opacity=".7">
              <animateMotion dur="1.6s" repeatCount="indefinite" begin="1s" path="M162 415 H197 V436"/>
            </circle>
          </g>
    
          <!-- ═══════════════════════════════════════════════════════
               2. CISTERNA — x=162-338, subterrânea (abaixo do solo)
          ═══════════════════════════════════════════════════════ -->
          <!-- Rótulo acima do solo -->
          <text x="250" y="374" text-anchor="middle" fill="#fff" font-family="sans-serif" font-size="11" font-weight="700" letter-spacing="1">CISTERNA</text>
          <text x="250" y="362" text-anchor="middle" fill="rgba(200,214,229,.35)" font-family="sans-serif" font-size="9" letter-spacing="2">SUBTERRÂNEA</text>
          <!-- Badge acima do solo -->
          <rect x="162" y="381" width="176" height="16" rx="4" fill="rgba(36,115,217,.1)" stroke="rgba(36,115,217,.24)" stroke-width=".7"/>
          <text x="250" y="392.5" text-anchor="middle" fill="rgba(80,160,255,.75)" font-size="8.5" font-weight="700" font-family="sans-serif">RESERV. INFERIOR</text>
          <!-- Tampão acesso (nível do solo) -->
          <rect x="207" y="424" width="88" height="8" rx="3" fill="#060e18" stroke="rgba(36,115,217,.44)" stroke-width="1.1"/>
          <line x1="234" y1="424" x2="234" y2="432" stroke="rgba(36,115,217,.22)" stroke-width=".7"/>
          <line x1="252" y1="424" x2="252" y2="432" stroke="rgba(36,115,217,.22)" stroke-width=".7"/>
          <line x1="270" y1="424" x2="270" y2="432" stroke="rgba(36,115,217,.22)" stroke-width=".7"/>
          <text x="252" y="422" text-anchor="middle" fill="rgba(36,115,217,.44)" font-family="sans-serif" font-size="5.5" font-weight="700">ACESSO</text>
          <!-- Glow pulsante subterrâneo -->
          <rect x="158" y="432" width="188" height="78" rx="8" fill="none" stroke="rgba(36,115,217,.06)" stroke-width="18">
            <animate attributeName="stroke-opacity" values=".03;.22;.03" dur="5s" repeatCount="indefinite"/>
          </rect>
          <!-- Paredes subterrâneas -->
          <rect x="162" y="432" width="176" height="78" rx="8" fill="rgba(36,115,217,.06)" stroke="rgba(85,140,255,.65)" stroke-width="1.8"/>
          <rect x="166" y="434" width="168" height="74" rx="6" fill="#030810"/>
          <ellipse cx="250" cy="434" rx="78" ry="5" fill="rgba(85,140,255,.12)" opacity=".8"/>
          <!-- Reflexo topo interno -->
          <line x1="172" y1="440" x2="328" y2="440" stroke="rgba(255,255,255,.08)" stroke-width="1.5"/>
          <!-- ÁGUA CISTERNA -->
          <g clip-path="url(#clipCis)">
            <rect id="cisFill" x="169" y="471" width="160" height="35" fill="url(#dgWaterInf)" filter="url(#fgW)"/>
            <!-- Wrapper vertical — JS move só este g para acompanhar o nível -->
            <g id="cisW1">
              <!-- Onda frente: 3x largura para loop suave -->
              <path class="wave-cis-1" fill="rgba(64,200,255,.30)"
                d="M169,471 C174,464 184,464 189,471 C194,478 204,478 209,471 C214,464 224,464 229,471 C234,478 244,478 249,471 C254,464 264,464 269,471 C274,478 284,478 289,471 C294,464 304,464 309,471 C314,478 324,478 329,471 C334,464 344,464 349,471 C354,478 364,478 369,471 C374,464 384,464 389,471 C394,478 404,478 409,471 C414,464 424,464 429,471 C434,478 444,478 449,471 C454,464 464,464 469,471 C474,478 484,478 489,471 C494,464 504,464 509,471 C514,478 524,478 529,471 L529,600 L169,600 Z"/>
              <!-- Onda atrás: phase invertida e opacidade menor -->
              <path class="wave-cis-2" fill="rgba(36,115,217,.20)"
                d="M169,473 C174,478 184,478 189,473 C194,468 204,468 209,473 C214,478 224,478 229,473 C234,468 244,468 249,473 C254,478 264,478 269,473 C274,468 284,468 289,473 C294,478 304,478 309,473 C314,468 324,468 329,473 C334,478 344,478 349,473 C354,468 364,468 369,473 C374,478 384,478 389,473 C394,468 404,468 409,473 C414,478 424,478 429,473 C434,468 444,468 449,473 C454,478 464,478 469,473 C474,468 484,468 489,473 C494,478 504,478 509,473 C514,468 524,468 529,473 L529,600 L169,600 Z"/>
            </g>
            <!-- Bolhas -->
            <circle cx="192" cy="505" r="2.2" fill="rgba(255,255,255,.2)"><animate attributeName="cy" values="505;437" dur="5.5s" repeatCount="indefinite"/><animate attributeName="opacity" values=".22;0" dur="5.5s" repeatCount="indefinite"/></circle>
            <circle cx="238" cy="507" r="1.8" fill="rgba(255,255,255,.16)"><animate attributeName="cy" values="507;438" dur="4.8s" repeatCount="indefinite" begin="1.2s"/><animate attributeName="opacity" values=".16;0" dur="4.8s" repeatCount="indefinite" begin="1.2s"/></circle>
            <circle cx="294" cy="503" r="2.4" fill="rgba(255,255,255,.14)"><animate attributeName="cy" values="503;437" dur="6.2s" repeatCount="indefinite" begin="2.6s"/><animate attributeName="opacity" values=".14;0" dur="6.2s" repeatCount="indefinite" begin="2.6s"/></circle>
          </g>
          <!-- Borda sobreposta -->
          <rect x="162" y="432" width="176" height="78" rx="6" fill="none" stroke="rgba(36,115,217,.58)" stroke-width="1.7"/>
          <!-- Sonda sensor -->
          <line x1="328" y1="434" x2="328" y2="508" stroke="rgba(0,207,255,.2)" stroke-width="1.3"/>
          <rect x="323" y="432" width="10" height="6" rx="1.5" fill="rgba(0,207,255,.4)" stroke="rgba(0,207,255,.6)" stroke-width=".8"/>
          <circle cx="328" cy="509" r="3.5" fill="rgba(0,207,255,.1)" stroke="rgba(0,207,255,.55)" stroke-width="1.1" filter="url(#fgC)"><animate attributeName="stroke-opacity" values=".3;1;.3" dur="2s" repeatCount="indefinite"/></circle>
          <!-- Barra sensor nível cisterna (lado esquerdo) -->
          <rect x="125" y="440" width="15" height="62" rx="3" fill="rgba(0,180,255,.04)" stroke="rgba(0,180,255,.18)" stroke-width=".6"/>
          <rect x="127" y="440" width="11" height="62" rx="2" fill="rgba(0,0,0,.25)"/>
          <rect id="cisLvBar" x="128" y="471" width="9" height="31" rx="1.5" fill="url(#dgWaterInf)" opacity=".55" filter="url(#fgW)"/>
          <text x="132" y="514" text-anchor="middle" fill="rgba(200,214,229,.3)" font-family="sans-serif" font-size="7">SENSOR</text>
          <!-- % e label -->
          <text id="cisPct" x="249" y="476" text-anchor="middle" fill="#fff" font-size="24" font-weight="900" font-family="sans-serif" style="filter:drop-shadow(0 0 6px rgba(36,115,217,.5))">50%</text>
          <text x="249" y="492" text-anchor="middle" fill="rgba(80,160,255,.42)" font-size="8" font-weight="700" font-family="sans-serif" letter-spacing="1.2">CISTERNA</text>
    
          <!-- ═══════════════════════════════════════════════════════
               PIPE 3 — SUCÇÃO: CISTERNA → CASA DE BOMBAS
          ═══════════════════════════════════════════════════════ -->
          <!-- Tubo sucção: cisterna→bomba — eixo Y=471 (centro cisterna) -->
          <g filter="url(#dgPipeSh)">
            <use href="#dgSymPipeH" x="338" y="463" width="45" height="16"/>
            <use href="#dgSymFlangeH" x="338" y="463" width="5" height="16"/>
            <!-- Válvula de sucção -->
            <rect x="352" y="458" width="14" height="26" rx="3" fill="#2a3545" stroke="#4a5568" stroke-width=".8"/>
            <rect x="354" y="461" width="10" height="8" rx="2" fill="#1a2230" stroke="rgba(255,255,255,.08)" stroke-width=".5"/>
            <line x1="359" y1="469" x2="359" y2="481" stroke="#6a7588" stroke-width="2" stroke-linecap="round"/>
            <circle cx="359" cy="456" r="3" fill="#4a5568" stroke="#8a95a5" stroke-width=".6"/>
            <circle cx="383" cy="471" r="9" fill="url(#dgElbowGrad)" stroke="#3a4452" stroke-width=".8"/>
            <circle cx="383" cy="471" r="4.5" fill="url(#dgPipeBoreV)"/>
            <use href="#dgSymPipeV" x="375" y="402" width="16" height="69"/>
            <use href="#dgSymFlangeV" x="375" y="399" width="16" height="5"/>
            <rect x="373" y="430" width="20" height="4" rx="1" fill="#3a4452" stroke="#5a6474" stroke-width=".4"/>
            <rect x="373" y="452" width="20" height="4" rx="1" fill="#3a4452" stroke="#5a6474" stroke-width=".4"/>
          </g>
          <path id="pSucao"
            d="M343 471 L383 471 L383 402"
            stroke="rgba(0,207,255,.35)" stroke-width="3" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
          <!-- Fluxo sucção (controlado por JS) -->
          <g id="flowSucao" opacity="0">
            <path class="dg-flow-glow" d="M343 471 H383 V402"/>
            <path class="dg-flow-core dg-flow-h" d="M343 471 H383 V402"/>
            <path class="dg-flow-shine dg-flow-h" d="M343 471 H383 V402"/>
            <circle class="dg-flow-particle" r="2" fill="#aaf8ff" filter="url(#dgFlowGlow)">
              <animateMotion dur="1.2s" repeatCount="indefinite" path="M343 471 H383 V402"/>
            </circle>
            <circle class="dg-flow-particle" r="1.5" fill="#66ddff" opacity=".85">
              <animateMotion dur="1.2s" repeatCount="indefinite" begin=".4s" path="M343 471 H383 V402"/>
            </circle>
          </g>
          <!-- Rótulo sucção -->
          <rect x="338" y="448" width="46" height="12" rx="3" fill="rgba(36,115,217,.06)" stroke="rgba(36,115,217,.12)" stroke-width=".5"/>
          <text x="361" y="457" text-anchor="middle" fill="rgba(80,160,255,.58)" font-family="sans-serif" font-size="6.2" font-weight="700">SUCÇÃO</text>
    
          <!-- ═══════════════════════════════════════════════════════
               3. CASA DE BOMBAS — x=378-548, y=318-430
          ═══════════════════════════════════════════════════════ -->
          <!-- Telhado -->
          <path d="M368,358 L463,308 L558,358 Z" fill="url(#dgRoof)" stroke="rgba(255,255,255,.1)" stroke-width="1.2" filter="url(#dgShadow)"/>
          <path d="M378,356 L463,318 L548,356" fill="none" stroke="rgba(255,255,255,.08)" stroke-width="1"/>
          <!-- Friso -->
          <rect x="375" y="354" width="176" height="6" rx="2" fill="url(#dgMetal)" opacity=".75"/>
          <!-- Corpo -->
          <rect x="378" y="358" width="170" height="72" rx="6" fill="#121a26" stroke="rgba(0,207,255,.15)" stroke-width="1.2" filter="url(#dgShadow)"/>
          <rect x="382" y="362" width="162" height="64" rx="4" fill="url(#dgGlass)" opacity=".25" pointer-events="none"/>
          <!-- Bomba B1 -->
          <g id="bg1" transform="translate(384,364)">
            <rect width="50" height="50" rx="8" fill="#06101e" stroke="rgba(255,255,255,.12)" stroke-width=".9"/>
            <rect x="3" y="10" width="16" height="22" rx="4" fill="url(#dgPumpMotor)" stroke="rgba(255,255,255,.08)" stroke-width=".5"/>
            <circle cx="34" cy="24" r="13" fill="rgba(0,0,0,.35)" stroke="rgba(0,207,255,.15)" stroke-width=".8"/>
            <g id="imp1">
              <circle cx="34" cy="24" r="11" fill="none" stroke="rgba(255,255,255,.14)" stroke-width="1.2"/>
              <line x1="34" y1="13" x2="34" y2="35" stroke="rgba(255,255,255,.1)" stroke-width="1"/>
              <line x1="23" y1="24" x2="45" y2="24" stroke="rgba(255,255,255,.1)" stroke-width="1"/>
              <line x1="26" y1="16" x2="42" y2="32" stroke="rgba(255,255,255,.08)" stroke-width=".8"/>
              <line x1="42" y1="16" x2="26" y2="32" stroke="rgba(255,255,255,.08)" stroke-width=".8"/>
              <line x1="28" y1="14" x2="40" y2="34" stroke="rgba(255,255,255,.06)" stroke-width=".6"/>
              <line x1="40" y1="14" x2="28" y2="34" stroke="rgba(255,255,255,.06)" stroke-width=".6"/>
              <circle cx="34" cy="24" r="3.5" fill="rgba(255,255,255,.12)"/>
            </g>
            <circle id="led1" cx="43" cy="7" r="4.5" fill="rgba(255,255,255,.12)"/>
            <text x="25" y="46" text-anchor="middle" fill="rgba(255,255,255,.45)" font-size="7" font-family="system-ui,sans-serif" font-weight="800">B1</text>
          </g>
          <!-- Bomba B2 -->
          <g id="bg2" transform="translate(439,364)">
            <rect width="50" height="50" rx="8" fill="#06101e" stroke="rgba(255,255,255,.12)" stroke-width=".9"/>
            <rect x="3" y="10" width="16" height="22" rx="4" fill="url(#dgPumpMotor)" stroke="rgba(255,255,255,.08)" stroke-width=".5"/>
            <circle cx="34" cy="24" r="13" fill="rgba(0,0,0,.35)" stroke="rgba(0,207,255,.15)" stroke-width=".8"/>
            <g id="imp2">
              <circle cx="34" cy="24" r="11" fill="none" stroke="rgba(255,255,255,.14)" stroke-width="1.2"/>
              <line x1="34" y1="13" x2="34" y2="35" stroke="rgba(255,255,255,.1)" stroke-width="1"/>
              <line x1="23" y1="24" x2="45" y2="24" stroke="rgba(255,255,255,.1)" stroke-width="1"/>
              <line x1="26" y1="16" x2="42" y2="32" stroke="rgba(255,255,255,.08)" stroke-width=".8"/>
              <line x1="42" y1="16" x2="26" y2="32" stroke="rgba(255,255,255,.08)" stroke-width=".8"/>
              <line x1="28" y1="14" x2="40" y2="34" stroke="rgba(255,255,255,.06)" stroke-width=".6"/>
              <line x1="40" y1="14" x2="28" y2="34" stroke="rgba(255,255,255,.06)" stroke-width=".6"/>
              <circle cx="34" cy="24" r="3.5" fill="rgba(255,255,255,.12)"/>
            </g>
            <circle id="led2" cx="43" cy="7" r="4.5" fill="rgba(255,255,255,.12)"/>
            <text x="25" y="46" text-anchor="middle" fill="rgba(255,255,255,.45)" font-size="7" font-family="system-ui,sans-serif" font-weight="800">B2</text>
          </g>
          <!-- Bomba B3 -->
          <g id="bg3" transform="translate(494,364)">
            <rect width="50" height="50" rx="8" fill="#06101e" stroke="rgba(255,255,255,.12)" stroke-width=".9"/>
            <rect x="3" y="10" width="16" height="22" rx="4" fill="url(#dgPumpMotor)" stroke="rgba(255,255,255,.08)" stroke-width=".5"/>
            <circle cx="34" cy="24" r="13" fill="rgba(0,0,0,.35)" stroke="rgba(0,207,255,.15)" stroke-width=".8"/>
            <g id="imp3">
              <circle cx="34" cy="24" r="11" fill="none" stroke="rgba(255,255,255,.14)" stroke-width="1.2"/>
              <line x1="34" y1="13" x2="34" y2="35" stroke="rgba(255,255,255,.1)" stroke-width="1"/>
              <line x1="23" y1="24" x2="45" y2="24" stroke="rgba(255,255,255,.1)" stroke-width="1"/>
              <line x1="26" y1="16" x2="42" y2="32" stroke="rgba(255,255,255,.08)" stroke-width=".8"/>
              <line x1="42" y1="16" x2="26" y2="32" stroke="rgba(255,255,255,.08)" stroke-width=".8"/>
              <line x1="28" y1="14" x2="40" y2="34" stroke="rgba(255,255,255,.06)" stroke-width=".6"/>
              <line x1="40" y1="14" x2="28" y2="34" stroke="rgba(255,255,255,.06)" stroke-width=".6"/>
              <circle cx="34" cy="24" r="3.5" fill="rgba(255,255,255,.12)"/>
            </g>
            <circle id="led3" cx="43" cy="7" r="4.5" fill="rgba(255,255,255,.12)"/>
            <text x="25" y="46" text-anchor="middle" fill="rgba(255,255,255,.45)" font-size="7" font-family="system-ui,sans-serif" font-weight="800">B3</text>
          </g>
          <!-- Janelas ventilação -->
          <rect x="394" y="420" width="60" height="8" rx="2" fill="rgba(36,115,217,.08)" stroke="rgba(36,115,217,.22)" stroke-width=".6"/>
          <rect x="474" y="420" width="60" height="8" rx="2" fill="rgba(36,115,217,.08)" stroke="rgba(36,115,217,.22)" stroke-width=".6"/>
          <!-- Spec texto -->
          <text x="463" y="440" text-anchor="middle" fill="rgba(200,214,229,.4)" font-family="sans-serif" font-size="8" font-weight="500">2 CV / 220V</text>
          <!-- Badge -->
          <rect x="378" y="300" width="170" height="14" rx="4" fill="rgba(36,115,217,.1)" stroke="rgba(36,115,217,.24)" stroke-width=".7"/>
          <text x="463" y="310.5" text-anchor="middle" fill="rgba(80,160,255,.75)" font-family="sans-serif" font-size="7.5" font-weight="700">CASA DE BOMBAS</text>
          <!-- Rótulo acima -->
          <text x="463" y="289" text-anchor="middle" fill="#fff" font-family="sans-serif" font-size="11" font-weight="700" letter-spacing="1">CASA DE BOMBAS</text>
          <text x="463" y="277" text-anchor="middle" fill="rgba(200,214,229,.35)" font-family="sans-serif" font-size="9" letter-spacing="2">BOMBEAMENTO</text>
          <!-- Calçada casa bombas -->
          <rect x="368" y="428" width="192" height="7" rx="2" fill="rgba(255,255,255,.07)" stroke="rgba(255,255,255,.06)" stroke-width=".5"/>
    
          <!-- ═══════════════════════════════════════════════════════
               PIPE 1 — RECALQUE: CASA DE BOMBAS → CAIXA SUPERIOR
          ═══════════════════════════════════════════════════════ -->
          <!-- RECALQUE: eixo Y=395 horizontal / Y=127 topo / X=600 vertical -->
          <g filter="url(#dgPipeSh)">
            <use href="#dgSymPipeH" x="548" y="387" width="52" height="16"/>
            <circle cx="600" cy="395" r="9" fill="url(#dgElbowGrad)" stroke="#3a4452" stroke-width=".8"/>
            <circle cx="600" cy="395" r="4.5" fill="url(#dgPipeBoreV)"/>
            <use href="#dgSymPipeV" x="592" y="127" width="16" height="268"/>
            <rect x="590" y="160" width="20" height="4" rx="1" fill="#3a4452" stroke="#5a6474" stroke-width=".4"/>
            <rect x="590" y="220" width="20" height="4" rx="1" fill="#3a4452" stroke="#5a6474" stroke-width=".4"/>
            <rect x="590" y="300" width="20" height="4" rx="1" fill="#3a4452" stroke="#5a6474" stroke-width=".4"/>
            <rect x="590" y="360" width="20" height="4" rx="1" fill="#3a4452" stroke="#5a6474" stroke-width=".4"/>
            <circle cx="600" cy="127" r="9" fill="url(#dgElbowGrad)" stroke="#3a4452" stroke-width=".8"/>
            <circle cx="600" cy="127" r="4.5" fill="url(#dgPipeBoreH)"/>
            <use href="#dgSymPipeH" x="600" y="119" width="38" height="16"/>
            <use href="#dgSymFlangeH" x="634" y="119" width="5" height="16"/>
          </g>
          <!-- Manômetro -->
          <circle cx="600" cy="260" r="14" fill="#0c141c" stroke="rgba(255,255,255,.12)" stroke-width="1" filter="url(#dgShadow)"/>
          <circle cx="600" cy="260" r="10" fill="none" stroke="rgba(0,255,136,.2)" stroke-width="1.2" stroke-dasharray="3 2"/>
          <text x="600" y="263" text-anchor="middle" fill="#00ff88" font-family="monospace" font-size="7" font-weight="700">2.4</text>
          <text x="600" y="277" text-anchor="middle" fill="rgba(200,214,229,.3)" font-family="sans-serif" font-size="7">bar</text>
          <!-- Badge recalque -->
          <rect x="516" y="106" width="70" height="12" rx="3" fill="rgba(36,115,217,.07)" stroke="rgba(36,115,217,.15)" stroke-width=".5"/>
          <text x="551" y="115" text-anchor="middle" fill="rgba(80,160,255,.65)" font-family="sans-serif" font-size="6.5" font-weight="700">↑ RECALQUE</text>
          <!-- Linha azul recalque (sempre visível, tracejado por cima quando bomba liga) -->
          <path id="pRecalque"
            d="M551 395 L600 395 L600 127 L634 127"
            stroke="rgba(0,207,255,.35)" stroke-width="3" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
          <!-- Fluxo recalque (controlado por JS) -->
          <g id="flowRecalque" opacity="0">
            <path class="dg-flow-glow" d="M551 395 H600 V127 H634"/>
            <path class="dg-flow-core dg-flow-up" d="M551 395 H600 V127 H634"/>
            <path class="dg-flow-shine dg-flow-up" d="M551 395 H600 V127 H634"/>
            <circle class="dg-flow-particle" r="2.2" fill="#aaf8ff" filter="url(#dgFlowGlow)">
              <animateMotion dur="2.2s" repeatCount="indefinite" path="M600 395 V127 H634"/>
            </circle>
            <circle class="dg-flow-particle" r="1.6" fill="#66ddff" opacity=".85">
              <animateMotion dur="2.2s" repeatCount="indefinite" begin=".7s" path="M600 395 V127 H634"/>
            </circle>
            <circle class="dg-flow-particle" r="1.4" fill="#ccf8ff" opacity=".75">
              <animateMotion dur="2.2s" repeatCount="indefinite" begin="1.4s" path="M551 395 H600"/>
            </circle>
          </g>
          <!-- Balls mantidos invisíveis (compat. JS) -->
          <circle id="ballR1" r="0" fill="none"/>
          <circle id="ballR2" r="0" fill="none"/>
          <circle id="ballS1" r="0" fill="none"/>
          <circle id="ballS2" r="0" fill="none"/>
    
          <!-- ═══════════════════════════════════════════════════════
               4. CAIXA D'ÁGUA SUPERIOR — x=632-800, elevada
          ═══════════════════════════════════════════════════════ -->
          <!-- Pernas de suporte -->
          <rect x="652" y="186" width="8" height="244" rx="3" fill="url(#dgMetal)" opacity=".55" filter="url(#dgShadow)"/>
          <rect x="780" y="186" width="8" height="244" rx="3" fill="url(#dgMetal)" opacity=".55" filter="url(#dgShadow)"/>
          <rect x="654" y="186" width="4" height="244" rx="1" fill="rgba(255,255,255,.08)" opacity=".4"/>
          <rect x="782" y="186" width="4" height="244" rx="1" fill="rgba(255,255,255,.08)" opacity=".4"/>
          <line x1="656" y1="255" x2="784" y2="335" stroke="rgba(255,255,255,.05)" stroke-width="2"/>
          <line x1="784" y1="255" x2="656" y2="335" stroke="rgba(255,255,255,.05)" stroke-width="2"/>
          <!-- Base estrutura -->
          <rect x="648" y="424" width="148" height="8" rx="3" fill="url(#dgMetal)" opacity=".45"/>
          <!-- Glow pulsante -->
          <rect x="625" y="0" width="180" height="194" rx="8" fill="none" stroke="rgba(0,207,255,.07)" stroke-width="12">
            <animate attributeName="stroke-opacity" values=".04;.24;.04" dur="4s" repeatCount="indefinite"/>
          </rect>
          <!-- Aro superior -->
          <rect x="626" y="72" width="178" height="12" rx="4" fill="url(#dgMetal)" filter="url(#dgShadow)"/>
          <rect x="629" y="73" width="172" height="3"  rx="1" fill="rgba(255,255,255,.14)"/>
          <!-- Aro inferior -->
          <rect x="626" y="178" width="178" height="10"  rx="4" fill="url(#dgMetal)" opacity=".8"/>
          <!-- Corpo -->
          <rect x="628" y="78"  width="174" height="108" rx="8" fill="rgba(0,207,255,.04)" stroke="rgba(0,207,255,.55)" stroke-width="1.6" filter="url(#dgShadow)"/>
          <rect x="634" y="81"  width="162" height="102" rx="6" fill="#02060e"/>
          <rect x="636" y="82" width="8" height="100" rx="2" fill="url(#dgGlass)" opacity=".35" pointer-events="none"/>
          <rect x="786" y="82" width="8" height="100" rx="2" fill="url(#dgGlass)" opacity=".2" pointer-events="none"/>
          <!-- Tubo entrada recalque na caixa (continuação do trecho acima) -->
          <!-- ÁGUA CAIXA SUPERIOR -->
          <g clip-path="url(#clipSup)">
            <rect id="supFill" x="636" y="130" width="158" height="49" fill="url(#dgWaterSup)" filter="url(#fgW)"/>
            <!-- Wrapper vertical — JS move só este g para acompanhar o nível -->
            <g id="supW1">
              <!-- Onda frente: 3x largura para loop suave -->
              <path class="wave-sup-1" fill="rgba(0,207,255,.30)"
                d="M636,130 C641,123 651,123 656,130 C661,137 671,137 676,130 C681,123 691,123 696,130 C701,137 711,137 716,130 C721,123 731,123 736,130 C741,137 751,137 756,130 C761,123 771,123 776,130 C781,137 791,137 796,130 C801,123 811,123 816,130 C821,137 831,137 836,130 C841,123 851,123 856,130 C861,137 871,137 876,130 C881,123 891,123 896,130 C901,137 911,137 916,130 C921,123 931,123 936,130 C941,137 951,137 956,130 C961,123 971,123 976,130 C981,137 991,137 996,130 L996,300 L636,300 Z"/>
              <!-- Onda atrás: phase invertida e opacidade menor -->
              <path class="wave-sup-2" fill="rgba(0,100,180,.20)"
                d="M636,132 C641,137 651,137 656,132 C661,127 671,127 676,132 C681,137 691,137 696,132 C701,127 711,127 716,132 C721,137 731,137 736,132 C741,127 751,127 756,132 C761,137 771,137 776,132 C781,127 791,127 796,132 C801,137 811,137 816,132 C821,127 831,127 836,132 C841,137 851,137 856,132 C861,127 871,127 876,132 C881,137 891,137 896,132 C901,127 911,127 916,132 C921,137 931,137 936,132 C941,127 951,127 956,132 C961,137 971,137 976,132 C981,127 991,127 996,132 L996,300 L636,300 Z"/>
            </g>
            <!-- Sensor wifi -->
            <path d="M700 94 Q715 87 730 94" stroke="rgba(0,207,255,.38)" stroke-width="1.2" fill="none"/>
            <path d="M705 99 Q715 92 725 99" stroke="rgba(0,207,255,.6)"  stroke-width="1.2" fill="none"/>
            <circle cx="715" cy="105" r="2.2" fill="#00cfff" filter="url(#fgC)"><animate attributeName="opacity" values="1;.3;1" dur="2s" repeatCount="indefinite"/></circle>
            <!-- Bolhas -->
            <circle cx="652" cy="176" r="1.8" fill="rgba(255,255,255,.2)"><animate attributeName="cy" values="178;87" dur="3s" repeatCount="indefinite"/><animate attributeName="opacity" values=".2;0" dur="3s" repeatCount="indefinite"/></circle>
            <circle cx="692" cy="178" r="1.4" fill="rgba(255,255,255,.16)"><animate attributeName="cy" values="178;88" dur="2.5s" repeatCount="indefinite" begin=".7s"/><animate attributeName="opacity" values=".16;0" dur="2.5s" repeatCount="indefinite" begin=".7s"/></circle>
            <circle cx="742" cy="176" r="1.6" fill="rgba(255,255,255,.14)"><animate attributeName="cy" values="177;88" dur="3.5s" repeatCount="indefinite" begin="1.4s"/><animate attributeName="opacity" values=".14;0" dur="3.5s" repeatCount="indefinite" begin="1.4s"/></circle>
            <circle cx="778" cy="174" r="1.3" fill="rgba(255,255,255,.12)"><animate attributeName="cy" values="175;88" dur="2.8s" repeatCount="indefinite" begin="2.1s"/><animate attributeName="opacity" values=".12;0" dur="2.8s" repeatCount="indefinite" begin="2.1s"/></circle>
          </g>
          <!-- Reflexo topo -->
          <line x1="638" y1="84" x2="788" y2="84" stroke="rgba(255,255,255,.12)" stroke-width="2"/>
          <ellipse cx="715" cy="86" rx="55" ry="4" fill="rgba(255,255,255,.04)"/>
          <!-- Borda sobreposta -->
          <rect x="628" y="78" width="174" height="108" rx="8" fill="none" stroke="rgba(0,207,255,.45)" stroke-width="1.4"/>
          <!-- Barra sensor nível superior -->
          <rect x="804" y="90" width="15" height="76" rx="3" fill="rgba(0,180,255,.04)" stroke="rgba(0,180,255,.18)" stroke-width=".6"/>
          <rect x="806" y="90" width="11" height="76" rx="2" fill="rgba(0,0,0,.25)"/>
          <rect id="supLvBar" x="807" y="130" width="9" height="36" rx="1.5" fill="url(#dgWaterSup)" opacity=".55" filter="url(#fgW)"/>
          <text x="811" y="178" text-anchor="middle" fill="rgba(200,214,229,.3)" font-family="sans-serif" font-size="7">SENSOR</text>
          <!-- % texto -->
          <text id="supPctD" x="715" y="156" text-anchor="middle" fill="#fff" font-size="24" font-weight="900" font-family="sans-serif" style="filter:drop-shadow(0 0 8px rgba(0,180,255,.5))">73%</text>
          <text x="715" y="171" text-anchor="middle" fill="rgba(0,207,255,.4)" font-family="sans-serif" font-size="7" font-weight="700" letter-spacing=".8">CAIXA D'ÁGUA</text>
          <!-- Badge -->
          <rect x="630" y="60" width="170" height="15" rx="4" fill="rgba(0,207,255,.09)" stroke="rgba(0,207,255,.2)" stroke-width=".7"/>
          <text x="715" y="71" text-anchor="middle" fill="rgba(0,207,255,.75)" font-family="sans-serif" font-size="7.5" font-weight="700">RESERV. SUPERIOR</text>
          <!-- Rótulo acima -->
          <text x="715" y="49" text-anchor="middle" fill="#fff" font-family="sans-serif" font-size="11" font-weight="700" letter-spacing="1">CAIXA SUPERIOR</text>
          <text x="715" y="37" text-anchor="middle" fill="rgba(200,214,229,.35)" font-family="sans-serif" font-size="9" letter-spacing="2">RESERVATÓRIO ELEVADO</text>
    
          <!-- ═══════════════════════════════════════════════════════
               PIPE 2 — GRAVIDADE: CAIXA SUPERIOR → PRÉDIO
          ═══════════════════════════════════════════════════════ -->
          <!-- GRAVIDADE: eixo X=789 vertical / Y=289 horizontal / X=865 prédio -->
          <g filter="url(#dgPipeSh)">
            <use href="#dgSymFlangeV" x="781" y="184" width="16" height="5"/>
            <use href="#dgSymPipeV" x="781" y="186" width="16" height="103"/>
            <circle cx="789" cy="289" r="9" fill="url(#dgElbowGrad)" stroke="#3a4452" stroke-width=".8"/>
            <circle cx="789" cy="289" r="4.5" fill="url(#dgPipeBoreH)"/>
            <use href="#dgSymPipeH" x="789" y="281" width="76" height="16"/>
            <circle cx="865" cy="289" r="9" fill="url(#dgElbowGrad)" stroke="#3a4452" stroke-width=".8"/>
            <circle cx="865" cy="289" r="4.5" fill="url(#dgPipeBoreV)"/>
            <use href="#dgSymPipeV" x="857" y="291" width="16" height="38"/>
            <use href="#dgSymFlangeV" x="857" y="327" width="16" height="5"/>
            <!-- Registro gravidade -->
            <rect x="783" y="232" width="12" height="18" rx="2" fill="#2a3545" stroke="#5a6474" stroke-width=".7"/>
            <line x1="789" y1="236" x2="789" y2="246" stroke="#8a95a5" stroke-width="1.5" stroke-linecap="round"/>
          </g>
          <path id="pGrav"
            d="M789 188 L789 289 L865 289 L865 327"
            stroke="rgba(0,207,255,.35)" stroke-width="3" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
          <!-- Fluxo gravidade (sempre ativo) -->
          <g id="flowGrav">
            <path class="dg-flow-glow" d="M789 188 V289 H865 V327"/>
            <path class="dg-flow-core dg-flow-down" d="M789 188 V289 H865 V327"/>
            <path class="dg-flow-shine dg-flow-down" d="M789 188 V289 H865 V327"/>
            <circle class="dg-flow-particle" r="2" fill="#aaf8ff" filter="url(#dgFlowGlow)">
              <animateMotion dur="1.8s" repeatCount="indefinite" path="M789 188 V289 H865 V327"/>
            </circle>
            <circle class="dg-flow-particle" r="1.5" fill="#66ddff" opacity=".85">
              <animateMotion dur="1.8s" repeatCount="indefinite" begin=".6s" path="M789 188 V289 H865 V327"/>
            </circle>
            <circle class="dg-flow-particle" r="1.2" fill="#ccf8ff" opacity=".7">
              <animateMotion dur="1.8s" repeatCount="indefinite" begin="1.2s" path="M789 188 V289 H865 V327"/>
            </circle>
          </g>
          <!-- Rótulo gravidade -->
          <text x="778" y="244" text-anchor="end" fill="rgba(0,180,255,.35)" font-family="sans-serif" font-size="8" font-weight="500" transform="rotate(-90,778,244)">GRAVIDADE</text>
    
          <!-- ════���══════════════════════════════════════════════════
               5. PRÉDIO — x=822-1002, y=326-430
          ═══════════════════════════════════════════════════════ -->
          <!-- Corpo -->
          <rect x="822" y="326" width="178" height="104" rx="8" fill="url(#dgBuild)" stroke="rgba(255,255,255,.08)" stroke-width="1.2" filter="url(#dgShadow)"/>
          <!-- Friso topo -->
          <rect x="817" y="318" width="188" height="12" rx="4" fill="url(#dgMetal)" opacity=".6"/>
          <rect x="820" y="319" width="182" height="3" rx="1" fill="rgba(255,255,255,.1)"/>
          <!-- Antenas -->
          <line x1="862" y1="318" x2="862" y2="300" stroke="rgba(255,255,255,.25)" stroke-width="1.2"/>
          <circle cx="862" cy="300" r="2.5" fill="rgba(0,207,255,.6)" filter="url(#fgC)"/>
          <line x1="952" y1="318" x2="952" y2="305" stroke="rgba(255,255,255,.18)" stroke-width="1.1"/>
          <circle cx="952" cy="305" r="2" fill="rgba(255,255,255,.35)"/>
          <!-- Janelas linha 1 (y=342, h=20 → fundo=362) -->
          <rect x="838" y="342" width="34" height="20" rx="3" fill="#080e16" stroke="rgba(0,180,255,.2)" stroke-width=".9"/>
          <rect x="882" y="342" width="34" height="20" rx="3" fill="#080e16" stroke="rgba(0,180,255,.2)" stroke-width=".9"/>
          <rect x="926" y="342" width="34" height="20" rx="3" fill="#080e16" stroke="rgba(0,180,255,.2)" stroke-width=".9"/>
          <!-- Janelas linha 2 (y=370, h=20 → fundo=390) -->
          <rect x="838" y="370" width="34" height="20" rx="3" fill="#080e16" stroke="rgba(0,180,255,.15)" stroke-width=".9"/>
          <rect x="882" y="370" width="34" height="20" rx="3" fill="#080e16" stroke="rgba(0,180,255,.15)" stroke-width=".9"/>
          <rect x="926" y="370" width="34" height="20" rx="3" fill="#080e16" stroke="rgba(0,180,255,.15)" stroke-width=".9"/>
          <!-- Brilho janelas linha 1 -->
          <rect x="840" y="344" width="30" height="16" rx="2" fill="url(#dgWinLit)" opacity=".9"/>
          <rect x="884" y="344" width="30" height="16" rx="2" fill="url(#dgWinLit)" opacity=".75"/>
          <rect x="928" y="344" width="30" height="16" rx="2" fill="url(#dgWinLit)" opacity=".85"/>
          <!-- Brilho janelas linha 2 -->
          <rect x="840" y="372" width="30" height="16" rx="2" fill="url(#dgWinLit)" opacity=".45"/>
          <rect x="884" y="372" width="30" height="16" rx="2" fill="url(#dgWinLit)" opacity=".55"/>
          <rect x="928" y="372" width="30" height="16" rx="2" fill="url(#dgWinLit)" opacity=".4"/>
          <!-- Divisórias entre andares -->
          <line x1="828" y1="366" x2="994" y2="366" stroke="rgba(255,255,255,.04)" stroke-width="1"/>
          <!-- Porta (y=396 → y=430, 6px de margem abaixo das janelas) -->
          <rect x="893" y="396" width="36" height="34" rx="3" fill="#060a10" stroke="rgba(255,255,255,.1)" stroke-width=".8"/>
          <rect x="895" y="398" width="32" height="30" rx="2" fill="rgba(0,0,0,.3)"/>
          <line x1="911" y1="396" x2="911" y2="430" stroke="rgba(255,255,255,.06)" stroke-width=".8"/>
          <circle cx="921" cy="414" r="2.2" fill="rgba(255,214,0,.45)"/>
          <!-- Pulso de uso (ondas circulares) -->
          <circle cx="878" cy="386" r="2" fill="none" stroke="#00b4ff" stroke-width=".5" opacity=".3"><animate attributeName="r" values="2;7;2" dur="1.5s" repeatCount="indefinite"/><animate attributeName="opacity" values=".5;0;.5" dur="1.5s" repeatCount="indefinite"/></circle>
          <circle cx="920" cy="386" r="2" fill="none" stroke="#00b4ff" stroke-width=".5" opacity=".3"><animate attributeName="r" values="2;7;2" dur="1.8s" repeatCount="indefinite"/><animate attributeName="opacity" values=".5;0;.5" dur="1.8s" repeatCount="indefinite"/></circle>
          <circle cx="962" cy="386" r="2" fill="none" stroke="#00b4ff" stroke-width=".5" opacity=".3"><animate attributeName="r" values="2;7;2" dur="2.1s" repeatCount="indefinite"/><animate attributeName="opacity" values=".5;0;.5" dur="2.1s" repeatCount="indefinite"/></circle>
          <!-- Rótulo -->
          <text x="911" y="308" text-anchor="middle" fill="#fff" font-family="sans-serif" font-size="11" font-weight="700" letter-spacing="1">PRÉDIO</text>
          <text x="911" y="296" text-anchor="middle" fill="rgba(200,214,229,.35)" font-family="sans-serif" font-size="9" letter-spacing="2">CONSUMO</text>
          <!-- Calçada prédio -->
          <rect x="814" y="428" width="196" height="7" rx="2" fill="rgba(255,255,255,.07)" stroke="rgba(255,255,255,.06)" stroke-width=".5"/>
    
          <!-- Calçada concessionária -->
          <rect x="8" y="428" width="168" height="7" rx="2" fill="rgba(255,255,255,.07)" stroke="rgba(255,255,255,.06)" stroke-width=".5"/>
    
        </svg>
    