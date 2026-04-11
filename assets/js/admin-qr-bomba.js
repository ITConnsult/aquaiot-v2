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
