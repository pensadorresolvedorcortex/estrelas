'use strict';

document.querySelectorAll('[data-gps]').forEach(btn => {
  btn.addEventListener('click', () => {
    const form = btn.closest('form');
    if (!form) return;
    if (!navigator.geolocation) {
      btn.textContent = 'Sem suporte a GPS';
      return;
    }
    btn.disabled = true;
    btn.textContent = 'Obtendo…';

    navigator.geolocation.getCurrentPosition(
      pos => {
        form.querySelector('[name=gps_lat]').value = pos.coords.latitude.toFixed(7);
        form.querySelector('[name=gps_lng]').value = pos.coords.longitude.toFixed(7);
        form.querySelector('[name=gps_accuracy]').value = String(Math.round(pos.coords.accuracy));
        btn.textContent = 'GPS capturado';
        btn.disabled = false;
      },
      err => {
        btn.textContent = err.code === 1 ? 'Permissão negada' : 'GPS indisponível';
        btn.disabled = false;
      },
      { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
    );
  });
});
