(function () {
  var script = document.currentScript;
  var url = (script && script.dataset.notifUrl) || window.ADMIN_NOTIF_URL || '/newkencana/api/admin/notifikasi.php';
  var intervalMs = 1000;
  var keyLast = 'nk_admin_last_pemesanan';
  var keyPending = 'nk_admin_pending_pesanan';
  var timer = null;

  function ensureToastWrap() {
    var w = document.getElementById('nk-admin-toast-wrap');
    if (w) return w;
    w = document.createElement('div');
    w.id = 'nk-admin-toast-wrap';
    w.style.cssText = 'position:fixed;top:16px;right:16px;z-index:99999;display:flex;flex-direction:column;gap:10px;max-width:min(360px,calc(100vw - 32px));';
    document.body.appendChild(w);
    return w;
  }

  function showToast(title, msg, href) {
    var wrap = ensureToastWrap();
    var t = document.createElement('div');
    t.style.cssText = 'background:rgba(11,27,69,.96);color:#fff;border:1px solid rgba(127,166,255,.35);border-left:4px solid #7fa6ff;padding:12px 14px;border-radius:10px;box-shadow:0 10px 30px rgba(0,0,0,.35);font:14px/1.4 Inter,system-ui,sans-serif;backdrop-filter:blur(10px)';
    var h = document.createElement('div');
    h.style.cssText = 'font-weight:700;margin-bottom:4px;color:#cfe0ff';
    h.textContent = title;
    var p = document.createElement('div');
    p.style.cssText = 'opacity:.92;font-size:13px';
    p.textContent = msg;
    t.appendChild(h);
    t.appendChild(p);
    var actions = document.createElement('div');
    actions.style.cssText = 'display:flex;gap:8px;margin-top:10px';
    if (href) {
      var a = document.createElement('a');
      a.href = href;
      a.textContent = 'Lihat';
      a.style.cssText = 'background:#fff;color:#0b1b45;text-decoration:none;padding:6px 10px;border-radius:8px;font-weight:600;font-size:12px';
      actions.appendChild(a);
    }
    var b = document.createElement('button');
    b.type = 'button';
    b.textContent = 'Muat ulang';
    b.style.cssText = 'background:rgba(255,255,255,.12);color:#fff;border:1px solid rgba(255,255,255,.25);padding:6px 10px;border-radius:8px;font-weight:600;font-size:12px;cursor:pointer';
    b.onclick = function () { location.reload(); };
    actions.appendChild(b);
    var c = document.createElement('button');
    c.type = 'button';
    c.textContent = 'Tutup';
    c.style.cssText = 'background:transparent;color:rgba(255,255,255,.8);border:0;padding:6px 4px;font-size:12px;cursor:pointer;margin-left:auto';
    c.onclick = function () { t.remove(); };
    actions.appendChild(c);
    t.appendChild(actions);
    wrap.appendChild(t);
    setTimeout(function () { if (t.isConnected) t.remove(); }, 15000);
    try { if (navigator.vibrate) navigator.vibrate([80, 40, 80]); } catch (e) {}
  }

  function updateBadges(data) {
    var map = {
      pending_pesanan: data.pending_pesanan,
      pending_bayar: data.pending_bayar,
      refund_requested: data.refund_requested
    };
    Object.keys(map).forEach(function (k) {
      document.querySelectorAll('[data-notif-count="' + k + '"]').forEach(function (el) {
        var v = Number(map[k] || 0);
        el.textContent = String(v);
        el.style.display = v > 0 ? '' : 'none';
      });
    });
  }

  async function poll(initial) {
    try {
      var res = await fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
      if (!res.ok) return;
      var json = await res.json();
      if (!json || !json.ok || !json.data) return;
      var d = json.data;
      updateBadges(d);

      var latestId = d.latest_pemesanan && d.latest_pemesanan.id_pemesanan ? String(d.latest_pemesanan.id_pemesanan) : '';
      var prevId = sessionStorage.getItem(keyLast);
      var prevPending = Number(sessionStorage.getItem(keyPending) || '0');
      var pendingNow = Number(d.pending_pesanan || 0);

      if (initial) {
        if (latestId) sessionStorage.setItem(keyLast, latestId);
        sessionStorage.setItem(keyPending, String(pendingNow));
        return;
      }

      var isNew = latestId && prevId && latestId !== prevId;
      var increased = pendingNow > prevPending;
      if (isNew || increased) {
        var tamu = d.latest_pemesanan && d.latest_pemesanan.tamu ? d.latest_pemesanan.tamu : 'Tamu';
        var id = latestId || 'baru';
        showToast('Pesanan baru masuk', tamu + ' - ' + id + '. Klik muat ulang untuk melihat pembaruan.', (script && script.dataset.pemesananUrl) || '');
      }

      if (latestId) sessionStorage.setItem(keyLast, latestId);
      sessionStorage.setItem(keyPending, String(pendingNow));
    } catch (e) {}
  }

  function start() {
    if (!document.body) return;
    poll(true);
    timer = setInterval(function () { poll(false); }, intervalMs);
    document.addEventListener('visibilitychange', function () {
      if (document.hidden) { if (timer) { clearInterval(timer); timer = null; } }
      else { poll(false); if (!timer) timer = setInterval(function () { poll(false); }, intervalMs); }
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();
})();
