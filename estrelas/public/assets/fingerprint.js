'use strict';

async function fpSha256(text) {
  const buf = await crypto.subtle.digest('SHA-256', new TextEncoder().encode(text));
  return [...new Uint8Array(buf)].map(b => b.toString(16).padStart(2, '0')).join('');
}

function fpCanvas() {
  const c = document.createElement('canvas');
  c.width = 280;
  c.height = 60;
  const x = c.getContext('2d');
  x.textBaseline = 'top';
  x.font = '14px "Arial"';
  x.fillStyle = '#f60';
  x.fillRect(100, 1, 62, 20);
  x.fillStyle = '#069';
  x.fillText('ReviewOS, estrelas', 2, 15);
  x.fillStyle = 'rgba(102,204,0,0.7)';
  x.fillText('ReviewOS, estrelas', 4, 17);
  const g = x.createLinearGradient(0, 0, 280, 0);
  g.addColorStop(0, '#00f');
  g.addColorStop(1, '#0f0');
  x.fillStyle = g;
  x.fillRect(0, 40, 280, 20);
  return c.toDataURL();
}

function fpWebgl() {
  const out = { vendor: '', renderer: '' };
  for (const type of ['webgl', 'experimental-webgl']) {
    let gl = null;
    try { gl = document.createElement('canvas').getContext(type); } catch (e) { gl = null; }
    if (!gl) continue;
    const ext = gl.getExtension('WEBGL_debug_renderer_info');
    out.vendor = gl.getParameter(ext ? ext.UNMASKED_VENDOR_WEBGL : gl.VENDOR) || '';
    out.renderer = gl.getParameter(ext ? ext.UNMASKED_RENDERER_WEBGL : gl.RENDERER) || '';
    break;
  }
  return out;
}

document.querySelectorAll('[data-fp]').forEach(btn => {
  btn.addEventListener('click', async () => {
    const form = btn.closest('form');
    if (!form) return;
    const gl = fpWebgl();
    const data = new FormData(form);

    data.set('action', 'identity_fingerprint');
    data.set('user_agent', navigator.userAgent);
    data.set('platform', navigator.platform || '');
    data.set('viewport_w', String(window.innerWidth));
    data.set('viewport_h', String(window.innerHeight));
    data.set('screen_w', String(screen.width));
    data.set('screen_h', String(screen.height));
    data.set('color_depth', String(screen.colorDepth));
    data.set('pixel_ratio', String(window.devicePixelRatio || 1));
    data.set('canvas_hash', await fpSha256(fpCanvas()));
    data.set('webgl_vendor', gl.vendor);
    data.set('webgl_renderer', gl.renderer);
    data.set('timezone', Intl.DateTimeFormat().resolvedOptions().timeZone || '');
    data.set('language', navigator.language || '');
    data.set('hardware_concurrency', String(navigator.hardwareConcurrency || 0));
    data.set('device_memory', String(navigator.deviceMemory || 0));

    btn.disabled = true;
    try {
      const r = await fetch('?page=identities', { method: 'POST', body: data, credentials: 'same-origin' });
      const j = await r.json();
      btn.textContent = j.ok ? 'Digital coerente — recarregue' : 'Coletada com ' + j.issues.length + ' incoerência(s)';
    } catch (e) {
      btn.textContent = 'Falha ao coletar';
    } finally {
      btn.disabled = false;
    }
  });
});
