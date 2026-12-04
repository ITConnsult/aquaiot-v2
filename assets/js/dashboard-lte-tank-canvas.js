/**
 * Reservatórios — renderização Canvas (ondas senoidais + vidro)
 * API: window.LteTankPro.setLevel('sup'|'inf', pct, { top, bottom, accent })
 */
(function () {
  'use strict';

  const tanks = new Map();
  let rafId = null;

  function roundRect(ctx, x, y, w, h, r) {
    const rad = Math.min(r, w / 2, h / 2);
    ctx.beginPath();
    ctx.moveTo(x + rad, y);
    ctx.lineTo(x + w - rad, y);
    ctx.quadraticCurveTo(x + w, y, x + w, y + rad);
    ctx.lineTo(x + w, y + h - rad);
    ctx.quadraticCurveTo(x + w, y + h, x + w - rad, y + h);
    ctx.lineTo(x + rad, y + h);
    ctx.quadraticCurveTo(x, y + h, x, y + h - rad);
    ctx.lineTo(x, y + rad);
    ctx.quadraticCurveTo(x, y, x + rad, y);
    ctx.closePath();
  }

  class TankRenderer {
    constructor(canvas, kind) {
      this.canvas = canvas;
      this.kind = kind;
      this.pct = 0;
      this.targetPct = 0;
      this.t = 0;
      this.colors = kind === 'sup'
        ? { top: '#5eead4', bottom: '#0e7490', accent: 'rgba(45,212,191,.12)' }
        : { top: '#93c5fd', bottom: '#1e40af', accent: 'rgba(96,165,250,.1)' };
      this.bubbles = Array.from({ length: 14 }, (_, i) => ({
        x: 0.25 + Math.random() * 0.5,
        y: Math.random(),
        r: 0.8 + Math.random() * 1.8,
        speed: 0.0008 + Math.random() * 0.0012,
        phase: Math.random() * Math.PI * 2,
        drift: (Math.random() - 0.5) * 0.0003
      }));
      this._ro = new ResizeObserver(() => this.resize());
      this._ro.observe(canvas.parentElement);
      this.resize();
    }

    resize() {
      const parent = this.canvas.parentElement;
      if (!parent) return;
      const dpr = Math.min(window.devicePixelRatio || 1, 2);
      const w = Math.max(parent.clientWidth, 120);
      const h = Math.max(parent.clientHeight, 200);
      this.canvas.width = Math.round(w * dpr);
      this.canvas.height = Math.round(h * dpr);
      this.canvas.style.width = w + 'px';
      this.canvas.style.height = h + 'px';
      this.ctx = this.canvas.getContext('2d');
      this.ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      this.w = w;
      this.h = h;
    }

    setLevel(pct, colors) {
      this.targetPct = Math.max(0, Math.min(100, pct));
      if (colors) Object.assign(this.colors, colors);
    }

    surfaceY(x, baseY) {
      const t = this.t;
      return baseY
        + Math.sin(x * 0.038 + t * 1.15) * 4.2
        + Math.sin(x * 0.062 - t * 0.85 + 1.2) * 2.6
        + Math.sin(x * 0.022 + t * 0.55) * 1.8;
    }

    drawChamber() {
      const { ctx, w, h } = this;
      const padX = w * 0.1;
      const padTop = h * 0.04;
      const padBot = h * 0.1;
      const cx = padX;
      const cy = padTop;
      const cw = w - padX * 2;
      const ch = h - padTop - padBot;
      const r = Math.min(14, cw * 0.06);
      return { cx, cy, cw, ch, r };
    }

    drawProbe(cx, cy, cw, ch, baseSurface, waterH) {
      const { ctx } = this;
      const probeX = cx + cw * 0.78;
      const mountY = cy + 6;
      const floorY = cy + ch - 8;
      const sensorY = floorY - 4;
      const accent = this.kind === 'sup' ? '#2dd4bf' : '#60a5fa';
      const accentDim = this.kind === 'sup' ? 'rgba(45,212,191,0.35)' : 'rgba(96,165,250,0.35)';
      const pulse = 0.55 + Math.sin(this.t * 3.2) * 0.25;

      /* suporte superior */
      ctx.fillStyle = '#475569';
      roundRect(ctx, probeX - 9, mountY - 2, 18, 8, 2);
      ctx.fill();
      ctx.strokeStyle = 'rgba(255,255,255,0.2)';
      ctx.lineWidth = 0.8;
      ctx.stroke();

      /* cabo / haste fixo até o fundo (sonda imersa no fundo) */
      const cableGrad = ctx.createLinearGradient(probeX, mountY, probeX, floorY);
      cableGrad.addColorStop(0, '#94a3b8');
      cableGrad.addColorStop(0.45, '#64748b');
      cableGrad.addColorStop(1, '#334155');
      ctx.beginPath();
      ctx.moveTo(probeX, mountY + 6);
      ctx.lineTo(probeX, sensorY - 10);
      ctx.strokeStyle = cableGrad;
      ctx.lineWidth = 2.2;
      ctx.lineCap = 'round';
      ctx.stroke();

      /* marcas no cabo (escala de referência) */
      ctx.strokeStyle = 'rgba(255,255,255,0.08)';
      ctx.lineWidth = 1;
      for (let my = mountY + 18; my < sensorY - 12; my += 14) {
        ctx.beginPath();
        ctx.moveTo(probeX - 3, my);
        ctx.lineTo(probeX + 3, my);
        ctx.stroke();
      }

      /* coluna de pressão — altura da água sobre o sensor */
      if (waterH > 2) {
        const colTop = Math.min(baseSurface, sensorY - 10);
        const colH = sensorY - colTop;
        if (colH > 2) {
          const colGrad = ctx.createLinearGradient(probeX, colTop, probeX, sensorY);
          colGrad.addColorStop(0, accentDim);
          colGrad.addColorStop(1, this.kind === 'sup' ? 'rgba(45,212,191,0.55)' : 'rgba(96,165,250,0.5)');
          ctx.fillStyle = colGrad;
          ctx.fillRect(probeX - 2.5, colTop, 5, colH);
        }

        /* traço horizontal — nível calculado pela pressão hidrostática */
        ctx.beginPath();
        ctx.moveTo(cx + 8, baseSurface);
        ctx.lineTo(probeX - 12, baseSurface);
        ctx.strokeStyle = accent;
        ctx.globalAlpha = 0.5 + pulse * 0.25;
        ctx.lineWidth = 1;
        ctx.setLineDash([4, 3]);
        ctx.stroke();
        ctx.setLineDash([]);
        ctx.globalAlpha = 1;

        /* marcador na linha de nível */
        ctx.beginPath();
        ctx.arc(probeX, baseSurface, 2.5, 0, Math.PI * 2);
        ctx.fillStyle = accent;
        ctx.globalAlpha = 0.85;
        ctx.fill();
        ctx.globalAlpha = 1;
      }

      /* cápsula do sensor — fixa no fundo do reservatório */
      ctx.save();
      ctx.shadowColor = accent;
      ctx.shadowBlur = 5 + pulse * 5;
      roundRect(ctx, probeX - 7, sensorY - 9, 14, 18, 5);
      ctx.fillStyle = '#1e293b';
      ctx.fill();
      ctx.strokeStyle = accent;
      ctx.lineWidth = 1.4;
      ctx.stroke();
      ctx.restore();

      /* janela do sensor de pressão */
      ctx.beginPath();
      ctx.arc(probeX, sensorY, 3.2, 0, Math.PI * 2);
      ctx.fillStyle = accent;
      ctx.globalAlpha = 0.7 + pulse * 0.25;
      ctx.fill();
      ctx.globalAlpha = 1;

      ctx.beginPath();
      ctx.arc(probeX, sensorY, 8 + pulse * 2, 0, Math.PI * 2);
      ctx.strokeStyle = accentDim;
      ctx.lineWidth = 1.2;
      ctx.stroke();

      /* rótulo */
      ctx.font = '600 5.5px system-ui,sans-serif';
      ctx.fillStyle = 'rgba(148,163,184,0.85)';
      ctx.textAlign = 'center';
      ctx.fillText('HIDROSTÁTICA', probeX, mountY - 4);
    }

    draw() {
      const { ctx, w, h } = this;
      if (!ctx) return;

      this.pct += (this.targetPct - this.pct) * 0.06;

      ctx.clearRect(0, 0, w, h);

      const { cx, cy, cw, ch, r } = this.drawChamber();
      const accent = this.colors.accent || 'rgba(56,189,248,.1)';

      /* sombra ambiente */
      ctx.save();
      roundRect(ctx, cx - 2, cy + ch + 6, cw + 4, 8, 4);
      ctx.fillStyle = this.kind === 'sup' ? 'rgba(45,212,191,0.22)' : 'rgba(96,165,250,0.18)';
      ctx.filter = 'blur(8px)';
      ctx.fill();
      ctx.restore();

      /* pedestal */
      roundRect(ctx, cx + cw * 0.08, cy + ch + 2, cw * 0.84, h - cy - ch - 2, 5);
      ctx.fillStyle = '#0f172a';
      ctx.fill();
      ctx.strokeStyle = 'rgba(148,163,184,0.12)';
      ctx.lineWidth = 1;
      ctx.stroke();

      /* moldura externa */
      roundRect(ctx, cx - 3, cy - 3, cw + 6, ch + 6, r + 3);
      const frameGrad = ctx.createLinearGradient(cx, cy, cx, cy + ch);
      frameGrad.addColorStop(0, '#334155');
      frameGrad.addColorStop(1, '#1e293b');
      ctx.fillStyle = frameGrad;
      ctx.fill();

      /* câmara interna */
      roundRect(ctx, cx, cy, cw, ch, r);
      ctx.fillStyle = '#030712';
      ctx.fill();

      const waterH = (ch * this.pct) / 100;
      const baseSurface = cy + ch - waterH;

      ctx.save();
      roundRect(ctx, cx, cy, cw, ch, r);
      ctx.clip();

      if (waterH > 1) {
        /* corpo da água */
        const grad = ctx.createLinearGradient(0, baseSurface - 20, 0, cy + ch);
        grad.addColorStop(0, this.colors.top);
        grad.addColorStop(0.35, this.colors.top);
        grad.addColorStop(1, this.colors.bottom);

        ctx.beginPath();
        ctx.moveTo(cx, cy + ch);
        for (let x = cx; x <= cx + cw; x += 1.5) {
          ctx.lineTo(x, this.surfaceY(x, baseSurface));
        }
        ctx.lineTo(cx + cw, cy + ch);
        ctx.closePath();
        ctx.fillStyle = grad;
        ctx.fill();

        /* brilho volumétrico central */
        const vol = ctx.createRadialGradient(cx + cw * 0.5, baseSurface + waterH * 0.35, 0, cx + cw * 0.5, baseSurface + waterH * 0.35, cw * 0.45);
        vol.addColorStop(0, 'rgba(255,255,255,0.08)');
        vol.addColorStop(1, 'rgba(255,255,255,0)');
        ctx.fillStyle = vol;
        ctx.fillRect(cx, baseSurface, cw, waterH);

        /* linha de superfície */
        ctx.beginPath();
        for (let x = cx; x <= cx + cw; x += 1.5) {
          const y = this.surfaceY(x, baseSurface);
          if (x === cx) ctx.moveTo(x, y);
          else ctx.lineTo(x, y);
        }
        ctx.strokeStyle = 'rgba(255,255,255,0.42)';
        ctx.lineWidth = 1.3;
        ctx.stroke();

        ctx.beginPath();
        for (let x = cx; x <= cx + cw; x += 1.5) {
          const y = this.surfaceY(x, baseSurface) - 1.5;
          if (x === cx) ctx.moveTo(x, y);
          else ctx.lineTo(x, y);
        }
        ctx.strokeStyle = 'rgba(255,255,255,0.12)';
        ctx.lineWidth = 2.5;
        ctx.stroke();

        /* bolhas */
        const floor = cy + ch;
        this.bubbles.forEach((b) => {
          b.y -= b.speed;
          b.x += b.drift;
          if (b.y < 0 || b.x < 0.1 || b.x > 0.9) {
            b.y = 1;
            b.x = 0.2 + Math.random() * 0.6;
          }
          const by = floor - b.y * waterH;
          if (by < baseSurface + 4 || by > floor - 2) return;
          const bx = cx + b.x * cw;
          ctx.beginPath();
          ctx.arc(bx, by, b.r, 0, Math.PI * 2);
          ctx.fillStyle = `rgba(255,255,255,${0.15 + Math.sin(this.t * 2 + b.phase) * 0.08})`;
          ctx.fill();
        });
      }

      ctx.restore();

      /* reflexo de vidro */
      ctx.save();
      roundRect(ctx, cx, cy, cw, ch, r);
      ctx.clip();
      const glass = ctx.createLinearGradient(cx, cy, cx + cw * 0.35, cy);
      glass.addColorStop(0, 'rgba(255,255,255,0.14)');
      glass.addColorStop(0.4, 'rgba(255,255,255,0.03)');
      glass.addColorStop(1, 'rgba(255,255,255,0)');
      ctx.fillStyle = glass;
      ctx.fillRect(cx, cy, cw * 0.4, ch);
      ctx.restore();

      /* borda vidro */
      roundRect(ctx, cx, cy, cw, ch, r);
      ctx.strokeStyle = 'rgba(255,255,255,0.18)';
      ctx.lineWidth = 1.2;
      ctx.stroke();

      roundRect(ctx, cx + 1, cy + 1, cw - 2, ch - 2, r - 1);
      ctx.strokeStyle = 'rgba(255,255,255,0.05)';
      ctx.lineWidth = 1;
      ctx.stroke();

      /* sonda hidrostática — leitura do nível */
      this.drawProbe(cx, cy, cw, ch, baseSurface, waterH);

      this.t += 0.018;
    }
  }

  function tick() {
    tanks.forEach((t) => t.draw());
    rafId = requestAnimationFrame(tick);
  }

  window.LteTankPro = {
    init() {
      if (rafId) cancelAnimationFrame(rafId);
      tanks.clear();
      [['sup', 'tankSupCanvas'], ['inf', 'tankInfCanvas']].forEach(([kind, id]) => {
        const el = document.getElementById(id);
        if (el) tanks.set(kind, new TankRenderer(el, kind));
      });
      if (tanks.size) rafId = requestAnimationFrame(tick);
    },
    resizeAll() {
      tanks.forEach((t) => t.resize());
    },
    setLevel(kind, pct, colors) {
      const t = tanks.get(kind);
      if (t) t.setLevel(pct, colors);
    }
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => window.LteTankPro.init());
  } else {
    window.LteTankPro.init();
  }
})();
