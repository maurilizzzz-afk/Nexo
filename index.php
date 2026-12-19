<?php
declare(strict_types=1);
require_once __DIR__ . '/_auth.php';
$adminUser = admin_require_login();
$pageTitle = 'Dashboard';
$active = 'dashboard';
require __DIR__ . '/_layout.php';
?>
<section class="stats" id="statsGrid">
  <div class="stat"><small>Carregando…</small><b>—</b></div>
</section>
<section class="grid-2">
  <div class="panel">
    <h2>Questões por área</h2>
    <div id="byArea" class="bars"></div>
  </div>
  <div class="panel">
    <h2>Por dificuldade</h2>
    <div id="byDiff" class="bars"></div>
  </div>
</section>
<section class="panel">
  <h2>Status das questões</h2>
  <div id="byStatus" class="chips"></div>
</section>
<script>
document.addEventListener('DOMContentLoaded', async () => {
  try {
    const data = await AdminAPI.get('admin_stats');
    const s = data.stats;
    document.getElementById('statsGrid').innerHTML = [
      ['Usuários jogadores', s.users],
      ['Questões', s.questions],
      ['Publicadas', s.published],
      ['Rascunhos/Pendentes', s.pending],
      ['Aprovadas', s.approved],
      ['Partidas registradas', s.matches],
    ].map(([k,v]) => `<div class="stat"><small>${AdminAPI.esc(k)}</small><b>${v}</b></div>`).join('');
    const bar = (obj) => Object.entries(obj||{}).map(([k,v]) =>
      `<div class="bar-row"><span>${AdminAPI.esc(k)}</span><div class="bar"><i style="width:${Math.min(100, v*8)}%"></i></div><b>${v}</b></div>`
    ).join('') || '<p class="muted">Sem dados</p>';
    document.getElementById('byArea').innerHTML = bar(s.by_area);
    document.getElementById('byDiff').innerHTML = bar(s.by_difficulty);
    document.getElementById('byStatus').innerHTML = Object.entries(s.by_status||{}).map(([k,v]) =>
      `<span class="chip status-${AdminAPI.esc(k)}">${AdminAPI.esc(k)} · ${v}</span>`
    ).join('') || '<p class="muted">Sem dados</p>';
  } catch (e) {
    AdminAPI.flash(e.message, 'error');
  }
});
</script>
<?php require __DIR__ . '/_layout_end.php'; ?>
