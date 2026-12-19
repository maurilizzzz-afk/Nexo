<?php
declare(strict_types=1);
require_once __DIR__ . '/_auth.php';
$adminUser = admin_require_login();
$pageTitle = 'Questões';
$active = 'questions';
require __DIR__ . '/_layout.php';
?>
<section class="toolbar">
  <div class="filters">
    <input type="search" id="qSearch" placeholder="Buscar enunciado, título…">
    <select id="fStatus">
      <option value="">Todos os status</option>
      <option value="draft">Rascunho</option>
      <option value="pending">Pendente</option>
      <option value="approved">Aprovada</option>
      <option value="published">Publicada</option>
      <option value="rejected">Rejeitada</option>
    </select>
    <select id="fArea">
      <option value="">Todas as áreas</option>
      <option>Tecnologia</option>
      <option>Conhecimentos gerais</option>
      <option>Matemática</option>
      <option>Saúde e bem-estar</option>
    </select>
    <select id="fDiff">
      <option value="">Dificuldade</option>
      <option value="facil">Fácil</option>
      <option value="medio">Médio</option>
      <option value="dificil">Difícil</option>
    </select>
    <select id="fMode">
      <option value="">Modo</option>
      <option value="roguelike">Roguelike</option>
      <option value="investigation">Investigação</option>
      <option value="escape-room">Escape Room</option>
    </select>
    <button class="btn" type="button" id="btnFilter">Filtrar</button>
  </div>
  <a class="btn primary" href="question-form.php">+ Nova questão</a>
</section>
<section class="panel">
  <div class="table-wrap">
    <table class="table" id="qTable">
      <thead>
        <tr>
          <th>Título / enunciado</th>
          <th>Área</th>
          <th>Dif.</th>
          <th>Status</th>
          <th>Modos</th>
          <th></th>
        </tr>
      </thead>
      <tbody id="qBody"><tr><td colspan="6">Carregando…</td></tr></tbody>
    </table>
  </div>
</section>
<script>
async function loadQuestions() {
  const params = new URLSearchParams();
  const q = document.getElementById('qSearch').value.trim();
  const st = document.getElementById('fStatus').value;
  const ar = document.getElementById('fArea').value;
  const df = document.getElementById('fDiff').value;
  const md = document.getElementById('fMode').value;
  if (q) params.set('q', q);
  if (st) params.set('status', st);
  if (ar) params.set('area', ar);
  if (df) params.set('difficulty', df);
  if (md) params.set('mode', md);
  try {
    const data = await AdminAPI.get('admin_questions&' + params.toString());
    const rows = data.questions || [];
    const body = document.getElementById('qBody');
    if (!rows.length) {
      body.innerHTML = '<tr><td colspan="6" class="muted">Nenhuma questão encontrada.</td></tr>';
      return;
    }
    body.innerHTML = rows.map(x => {
      const status = x.status || (x.published ? 'published' : 'draft');
      const modes = (x.modes || []).join(', ');
      const title = x.title || x.prompt || x.id;
      return `<tr>
        <td><b>${AdminAPI.esc(title)}</b><div class="muted tiny">${AdminAPI.esc((x.prompt||'').slice(0,90))}</div></td>
        <td>${AdminAPI.esc(x.area||'')}</td>
        <td>${AdminAPI.esc(x.difficulty||'')}</td>
        <td><span class="chip status-${AdminAPI.esc(status)}">${AdminAPI.esc(status)}</span></td>
        <td class="tiny">${AdminAPI.esc(modes)}</td>
        <td class="actions">
          <a class="link" href="question-form.php?id=${encodeURIComponent(x.id)}">Editar</a>
          <button type="button" class="link" data-dup="${AdminAPI.esc(x.id)}">Duplicar</button>
          <button type="button" class="link danger" data-del="${AdminAPI.esc(x.id)}">Excluir</button>
        </td>
      </tr>`;
    }).join('');
    body.querySelectorAll('[data-del]').forEach(btn => btn.onclick = async () => {
      if (!confirm('Excluir esta questão permanentemente?')) return;
      try {
        await AdminAPI.post('admin_question_delete', { id: btn.dataset.del });
        AdminAPI.flash('Questão excluída.', 'success');
        loadQuestions();
      } catch (e) { AdminAPI.flash(e.message, 'error'); }
    });
    body.querySelectorAll('[data-dup]').forEach(btn => btn.onclick = async () => {
      try {
        await AdminAPI.post('admin_question_duplicate', { id: btn.dataset.dup });
        AdminAPI.flash('Cópia criada como rascunho.', 'success');
        loadQuestions();
      } catch (e) { AdminAPI.flash(e.message, 'error'); }
    });
  } catch (e) {
    AdminAPI.flash(e.message, 'error');
  }
}
document.getElementById('btnFilter').onclick = loadQuestions;
document.getElementById('qSearch').addEventListener('keydown', e => { if (e.key === 'Enter') loadQuestions(); });
document.addEventListener('DOMContentLoaded', loadQuestions);
</script>
<?php require __DIR__ . '/_layout_end.php'; ?>
