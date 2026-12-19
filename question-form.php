<?php
declare(strict_types=1);
require_once __DIR__ . '/_auth.php';
$adminUser = admin_require_login();
$id = isset($_GET['id']) ? (string)$_GET['id'] : '';
$pageTitle = $id !== '' ? 'Editar questão' : 'Nova questão';
$active = $id !== '' ? 'questions' : 'new';
require __DIR__ . '/_layout.php';
?>
<section class="panel form-panel">
  <form id="qForm" autocomplete="off">
    <input type="hidden" id="qId" value="<?= admin_h($id) ?>">
    <div class="form-grid">
      <label>Título<input id="qTitle" maxlength="120" placeholder="Resumo curto da questão"></label>
      <label>Área
        <select id="qArea">
          <option>Tecnologia</option>
          <option>Conhecimentos gerais</option>
          <option>Matemática</option>
          <option>Saúde e bem-estar</option>
        </select>
      </label>
      <label>Categoria<input id="qCategory" maxlength="80" placeholder="Ex.: Programação"></label>
      <label>Subcategoria<input id="qSubcategory" maxlength="80"></label>
      <label>Dificuldade
        <select id="qDiff">
          <option value="facil">Fácil</option>
          <option value="medio">Médio</option>
          <option value="dificil">Difícil</option>
        </select>
      </label>
      <label>Perfil de exame
        <select id="qProfile">
          <option value="enem">ENEM</option>
          <option value="concursos">Concursos</option>
          <option value="conhecimento_avancado">Conhecimento avançado</option>
        </select>
      </label>
      <label>Status atual
        <select id="qStatus">
          <option value="draft">Rascunho</option>
          <option value="pending">Pendente</option>
          <option value="approved">Aprovada</option>
          <option value="published">Publicada</option>
          <option value="rejected">Rejeitada</option>
        </select>
      </label>
    </div>
    <label>Enunciado<textarea id="qPrompt" rows="4" required placeholder="Texto da pergunta"></textarea></label>
    <div class="form-grid">
      <label>Alternativa A<input id="qA" required></label>
      <label>Alternativa B<input id="qB" required></label>
      <label>Alternativa C<input id="qC"></label>
      <label>Alternativa D<input id="qD"></label>
      <label>Resposta correta
        <select id="qAnswer">
          <option>A</option><option>B</option><option>C</option><option>D</option>
        </select>
      </label>
    </div>
    <label>Explicação educativa<textarea id="qExplanation" rows="3" required placeholder="Por que a resposta está correta"></textarea></label>
    <label>Fonte / referência<input id="qSource" maxlength="300"></label>
    <fieldset class="modes">
      <legend>Modos de jogo compatíveis</legend>
      <label class="check"><input type="checkbox" name="mode" value="roguelike" checked> Roguelike</label>
      <label class="check"><input type="checkbox" name="mode" value="investigation" checked> Investigação</label>
      <label class="check"><input type="checkbox" name="mode" value="escape-room" checked> Escape Room</label>
    </fieldset>
    <div class="form-actions">
      <button class="btn" type="button" id="btnDraft">Salvar rascunho</button>
      <button class="btn primary" type="button" id="btnPublish">Salvar e publicar</button>
      <a class="btn ghost" href="questions.php">Voltar à lista</a>
    </div>
    <p class="muted tiny" id="saveHint">Rascunho não aparece nos jogos. Só questões <b>publicadas</b> entram nos modos de jogo.</p>
  </form>
</section>
<script>
function collectQuestion(statusOverride) {
  const modes = [...document.querySelectorAll('input[name=mode]:checked')].map(c => c.value);
  if (!modes.length) {
    throw new Error('Marque ao menos um modo de jogo.');
  }
  const prompt = document.getElementById('qPrompt').value.trim();
  const explanation = document.getElementById('qExplanation').value.trim();
  const a = document.getElementById('qA').value.trim();
  const b = document.getElementById('qB').value.trim();
  const c = document.getElementById('qC').value.trim();
  const d = document.getElementById('qD').value.trim();
  const answer = document.getElementById('qAnswer').value;
  if (!prompt) throw new Error('Preencha o enunciado.');
  if (!explanation) throw new Error('Preencha a explicação educativa.');
  if (!a || !b) throw new Error('Preencha pelo menos as alternativas A e B.');
  const opts = { A: a, B: b };
  if (c) opts.C = c;
  if (d) opts.D = d;
  if (!opts[answer]) throw new Error('A resposta correta precisa ser uma alternativa preenchida.');

  const status = statusOverride || document.getElementById('qStatus').value;
  return {
    id: document.getElementById('qId').value || undefined,
    title: document.getElementById('qTitle').value.trim(),
    area: document.getElementById('qArea').value,
    category: document.getElementById('qCategory').value.trim(),
    subcategory: document.getElementById('qSubcategory').value.trim(),
    difficulty: document.getElementById('qDiff').value,
    exam_profile: document.getElementById('qProfile').value,
    status: status,
    published: status === 'published',
    prompt,
    options: opts,
    answer,
    explanation,
    source: document.getElementById('qSource').value.trim(),
    modes,
  };
}

async function saveQuestion(statusOverride) {
  try {
    const question = collectQuestion(statusOverride);
    document.getElementById('qStatus').value = question.status;
    const res = await AdminAPI.post('admin_question_save', { question });
    const st = res.question?.status || question.status;
    AdminAPI.flash(
      st === 'published'
        ? 'Questão publicada! Já pode aparecer nos jogos.'
        : 'Questão salva como ' + st + '.',
      'success'
    );
    if (!document.getElementById('qId').value && res.question?.id) {
      document.getElementById('qId').value = res.question.id;
      history.replaceState(null, '', 'question-form.php?id=' + encodeURIComponent(res.question.id));
    }
    if (res.question?.status) {
      document.getElementById('qStatus').value = res.question.status;
    }
  } catch (e) {
    AdminAPI.flash(e.message || 'Falha ao salvar.', 'error');
  }
}

document.addEventListener('DOMContentLoaded', async () => {
  document.getElementById('btnDraft').onclick = () => saveQuestion('draft');
  document.getElementById('btnPublish').onclick = () => saveQuestion('published');
  document.getElementById('qForm').onsubmit = (ev) => {
    ev.preventDefault();
    saveQuestion(document.getElementById('qStatus').value);
  };

  const id = document.getElementById('qId').value;
  if (!id) return;
  try {
    const data = await AdminAPI.get('admin_question_get&id=' + encodeURIComponent(id));
    const q = data.question;
    document.getElementById('qTitle').value = q.title || '';
    document.getElementById('qArea').value = q.area || 'Tecnologia';
    document.getElementById('qCategory').value = q.category || '';
    document.getElementById('qSubcategory').value = q.subcategory || '';
    document.getElementById('qDiff').value = q.difficulty || 'facil';
    document.getElementById('qProfile').value = q.exam_profile || 'conhecimento_avancado';
    document.getElementById('qStatus').value = q.status || (q.published ? 'published' : 'draft');
    document.getElementById('qPrompt').value = q.prompt || '';
    document.getElementById('qA').value = (q.options && q.options.A) || '';
    document.getElementById('qB').value = (q.options && q.options.B) || '';
    document.getElementById('qC').value = (q.options && q.options.C) || '';
    document.getElementById('qD').value = (q.options && q.options.D) || '';
    document.getElementById('qAnswer').value = q.answer || 'A';
    document.getElementById('qExplanation').value = q.explanation || '';
    document.getElementById('qSource').value = q.source || '';
    const modes = q.modes || ['roguelike', 'investigation', 'escape-room'];
    document.querySelectorAll('input[name=mode]').forEach(c => { c.checked = modes.includes(c.value); });
  } catch (e) {
    AdminAPI.flash(e.message, 'error');
  }
});
</script>
<?php require __DIR__ . '/_layout_end.php'; ?>
