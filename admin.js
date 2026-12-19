(function () {
  const cfg = window.NEXO_ADMIN || { csrf: '', apiBase: '../api/index.php?action=' };

  function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, (c) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));
  }

  function flash(msg, type) {
    const el = document.getElementById('flash');
    if (!el) { alert(msg); return; }
    el.textContent = msg;
    el.className = 'flash ' + (type || 'info');
    el.classList.remove('hidden');
    clearTimeout(flash._t);
    flash._t = setTimeout(() => el.classList.add('hidden'), 6000);
  }

  async function request(action, data, method) {
    const opt = {
      method: method || (data ? 'POST' : 'GET'),
      headers: { 'Accept': 'application/json' },
      credentials: 'same-origin'
    };
    if (data != null) {
      opt.headers['Content-Type'] = 'application/json';
      opt.headers['X-CSRF-Token'] = cfg.csrf || '';
      opt.body = JSON.stringify(data);
    }
    const url = cfg.apiBase + action;
    let r;
    try {
      r = await fetch(url, opt);
    } catch (e) {
      throw new Error('Falha de rede ao falar com a API. Verifique a conexão.');
    }
    const text = await r.text();
    let j;
    try {
      j = JSON.parse(text);
    } catch (e) {
      throw new Error('A API não retornou JSON (HTTP ' + r.status + '). Caminho: ' + url);
    }
    if (!j.ok) {
      throw new Error((j.error && j.error.message) || ('Erro HTTP ' + r.status));
    }
    if (j.csrf) cfg.csrf = j.csrf;
    return j;
  }

  window.AdminAPI = {
    esc,
    flash,
    get: (action) => request(action, null, 'GET'),
    post: (action, data) => request(action, data, 'POST')
  };

  const menuBtn = document.getElementById('menuBtn');
  if (menuBtn) {
    menuBtn.addEventListener('click', () => {
      document.querySelector('.sidebar')?.classList.toggle('open');
    });
  }
})();


// Magnetic buttons
document.querySelectorAll('.btn.primary, #btnPublish').forEach(btn => {
  btn.classList.add('magnetic');
  btn.addEventListener('mousemove', e => {
    const rect = btn.getBoundingClientRect();
    const x = e.clientX - rect.left - rect.width / 2;
    const y = e.clientY - rect.top - rect.height / 2;
    btn.style.transform = 'translate(' + (x * 0.25) + 'px, ' + (y * 0.25) + 'px)';
  });
  btn.addEventListener('mouseleave', () => {
    btn.style.transform = 'translate(0, 0)';
  });
});
