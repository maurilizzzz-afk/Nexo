const API = 'api/index.php?action=';
let csrf = '', user = null, questions = [], mode = 'roguelike', authMode = 'login';
let currentQuestion = null, runState = { hp: 3, room: 0, score: 0 };

const $ = s => document.querySelector(s);
const $$ = s => [...document.querySelectorAll(s)];

async function api(action, data = null, method = 'GET') {
  const opt = { method, headers: { 'Accept': 'application/json' } };
  if (data !== null) {
    opt.headers['Content-Type'] = 'application/json';
    opt.headers['X-CSRF-Token'] = csrf;
    opt.body = JSON.stringify(data);
  }
  const r = await fetch(API + action, opt);
  const j = await r.json();
  if (!j.ok) throw new Error(j.error?.message || 'Ocorreu um erro.');
  return j;
}

function notice(msg, type = 'info') {
  const n = $('#notice');
  n.textContent = msg;
  n.className = 'notice ' + type;
  n.classList.remove('hidden');
  setTimeout(() => n.classList.add('hidden'), 4500);
}

function go(view) {
  $$('.view').forEach(v => v.classList.add('hidden'));
  $('#view-' + view)?.classList.remove('hidden');
  $$('.nav-item').forEach(b => b.classList.toggle('active', b.dataset.view === view));
  const titles = {
    inicio: 'Seu próximo conhecimento começa aqui.',
    jogar: 'Escolha como quer aprender.',
    ligas: 'Conhecimento também é conquista.',
    desempenho: 'Acompanhe sua evolução.',
    biblioteca: 'Seu conhecimento, sempre à mão.',
    perfil: 'Seu espaço no Nexo.',
    admin: 'Gerencie o conhecimento da plataforma.'
  };
  $('#pageTitle').textContent = titles[view] || 'Nexo';
  if (view === 'ligas') loadRanking();
  if (view === 'desempenho' || view === 'biblioteca' || view === 'perfil') loadDashboard();
  if (view === 'admin') loadAdmin();
  // reveal texts when view changes
  requestAnimationFrame(() => revealTexts());
}

function updateUser() {
  if (user) {
    $('#userMini').innerHTML = `<div class="avatar">${esc(user.username[0].toUpperCase())}</div><div><b>${esc(user.username)}</b><small>${user.role === 'admin' ? 'Administrador' : 'Jogador'} · nível ${user.level || 1}</small></div>`;
    $('#authButton').textContent = 'Sair da conta';
    $('#levelPill').textContent = `Nível ${user.level || 1} · ${user.xp || 0} XP`;
    $('#adminNav').classList.toggle('hidden', user.role !== 'admin');
  } else {
    $('#userMini').innerHTML = '<div class="avatar">?</div><div><b>Visitante</b><small>Entre para salvar seu progresso</small></div>';
    $('#authButton').textContent = 'Entrar / Criar conta';
    $('#levelPill').textContent = 'Nível 1 · 0 XP';
    $('#adminNav').classList.add('hidden');
  }
}

function esc(s) {
  return String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

function showAuth() {
  if (user) {
    api('logout', {}, 'POST').then(() => {
      user = null;
      updateUser();
      notice('Você saiu da conta.');
      go('inicio');
    }).catch(e => notice(e.message, 'error'));
    return;
  }
  $('#authModal').classList.remove('hidden');
}

function setAuth(m) {
  authMode = m;
  $$('.auth-tabs button').forEach(b => b.classList.toggle('active', b.dataset.auth === m));
  $('#registerFields')?.classList.toggle('hidden', m !== 'register');
  if ($('#authTitle')) $('#authTitle').textContent = m === 'login' ? 'Entre na sua conta' : 'Crie sua conta';
  if ($('#submitAuth')) $('#submitAuth').textContent = m === 'login' ? 'Entrar' : 'Criar conta';
}

async function submitAuth() {
  try {
    const data = authMode === 'login'
      ? { login: $('#authLogin').value, password: $('#authPassword').value }
      : { name: $('#regName').value, email: $('#authLogin').value, password: $('#authPassword').value };
    const r = await api(authMode, data, 'POST');
    user = r.user;
    if (r.csrf) csrf = r.csrf;
    $('#authModal').classList.add('hidden');
    updateUser();
    notice(authMode === 'login' ? 'Login realizado!' : 'Conta criada com sucesso!', 'success');
    loadDashboard();
  } catch (e) {
    notice(e.message, 'error');
  }
}

function chooseMode(m) {
  mode = m;
  $$('[data-pick]').forEach(b => b.classList.toggle('selected', b.dataset.pick === m));
}

function filteredQuestions() {
  const area = $('#area')?.value || 'Todas';
  const diff = $('#difficulty')?.value || 'medio';
  return questions.filter(q => {
    if (!q.published && q.published !== undefined) return false;
    if (area !== 'Todas' && q.area !== area) return false;
    if (q.difficulty && q.difficulty !== diff) return false;
    return true;
  });
}

async function startGame() {
  const pool = filteredQuestions();
  if (!pool.length) {
    notice('Nenhuma questão disponível para esses filtros.', 'error');
    return;
  }
  runState = { hp: 3, room: 0, score: 0 };
  $('#gameStage').classList.remove('hidden');
  renderQuestion(pool[Math.floor(Math.random() * pool.length)]);
}

/* ========== PROGRESS VISUALS ========== */
function buildProgressVisual(stage) {
  const s = Math.min(stage, 4); // 0-4 = 5 stages
  if (mode === 'investigation') return buildInvestigationBoard(s);
  if (mode === 'roguelike') return buildTower(s);
  return buildEscape(s);
}

function buildInvestigationBoard(stage) {
  const notes = [
    { text: 'Pista inicial?', cls: 'yellow', x: 18, y: 22, rot: -3 },
    { text: 'Testemunha\n23h', cls: 'pink', x: 55, y: 18, rot: 2 },
    { text: 'Local: sala B', cls: 'blue', x: 30, y: 55, rot: -1 },
    { text: 'Motivo?\nVerificar', cls: 'green', x: 65, y: 50, rot: 4 },
    { text: 'Conexão\nconfirmada', cls: 'yellow', x: 42, y: 35, rot: -2 }
  ];
  const strings = [
    { x1: 22, y1: 30, x2: 58, y2: 28 },
    { x1: 58, y1: 35, x2: 35, y2: 58 },
    { x1: 35, y1: 62, x2: 68, y2: 55 },
    { x1: 48, y1: 42, x2: 68, y2: 55 }
  ];
  let html = '<div class="progress-visual"><div class="inv-board">';
  // strings first (behind)
  for (let i = 0; i < Math.min(stage, strings.length); i++) {
    const st = strings[i];
    const dx = st.x2 - st.x1, dy = st.y2 - st.y1;
    const len = Math.sqrt(dx * dx + dy * dy);
    const ang = Math.atan2(dy, dx) * 180 / Math.PI;
    html += `<div class="red-string" style="left:${st.x1}%;top:${st.y1}%;width:${len}%;transform:rotate(${ang}deg)"></div>`;
  }
  // post-its
  for (let i = 0; i <= stage && i < notes.length; i++) {
    const n = notes[i];
    html += `<div class="postit ${n.cls}" style="left:${n.x}%;top:${n.y}%;--rot:${n.rot}deg"><div class="pin"></div>${n.text.replace('\n', '<br>')}</div>`;
  }
  // photo appears from stage 2
  if (stage >= 2) {
    html += `<div class="inv-photo" style="left:72%;top:22%;--rot:5deg">📷</div>`;
  }
  if (stage >= 3) {
    html += `<div class="inv-photo" style="left:8%;top:60%;--rot:-4deg">🗂</div>`;
  }
  html += '</div></div>';
  return html;
}

function buildTower(stage) {
  const floors = 5;
  let html = '<div class="progress-visual"><div class="tower-visual"><div class="tower-stars"></div><div class="tower"><div class="tower-base"></div>';
  for (let i = 0; i < floors; i++) {
    const cls = i < stage ? 'active' : (i === stage ? 'active current' : '');
    html += `<div class="tower-floor ${cls}"></div>`;
  }
  html += '</div></div></div>';
  return html;
}

function buildEscape(stage) {
  const clues = [
    { emoji: '🔑', x: 15, y: 20 },
    { emoji: '📜', x: 75, y: 25 },
    { emoji: '🔓', x: 20, y: 65 },
    { emoji: '💡', x: 70, y: 60 }
  ];
  let html = '<div class="progress-visual"><div class="escape-visual">';
  html += '<div class="escape-room-frame">';
  html += `<div class="escape-door ${stage >= 4 ? 'open' : ''}"><div class="knob"></div></div>`;
  html += `<div class="escape-light ${stage >= 4 ? 'on' : ''}"></div>`;
  for (let i = 0; i < Math.min(stage + 1, clues.length); i++) {
    const c = clues[i];
    html += `<div class="escape-clue visible" style="left:${c.x}%;top:${c.y}%">${c.emoji}</div>`;
  }
  html += '<div class="lock-icons">';
  for (let i = 0; i < 3; i++) {
    html += i < stage ? '🔓' : '🔒';
  }
  html += '</div></div></div></div>';
  return html;
}

function renderQuestion(q) {
  currentQuestion = q;
  const title = mode === 'roguelike' ? 'TORRE DE DESAFIOS' : mode === 'investigation' ? 'ARQUIVO DE INVESTIGAÇÃO' : 'ESCAPE ROOM';
  const stage = Math.min(runState.room, 4);
  const visual = buildProgressVisual(stage);

  let intro = '';
  if (mode === 'roguelike') {
    intro = `<div class="game-hud"><span>♥ ${runState.hp} vidas</span><span>✦ ${runState.score} pts</span><span>Andar ${runState.room + 1}</span></div>
      ${visual}
      <div class="story-box">Um guardião bloqueia seu caminho. Responda corretamente para avançar!</div>`;
  } else if (mode === 'investigation') {
    intro = `${visual}
      <div class="story-box"><b>Dossiê ${String(runState.room + 1).padStart(2, '0')} — Evidência em análise</b>
      <p>Examine a informação e selecione a conclusão sustentada pelos dados.</p>
      <div class="evidence">${esc(q.source || 'Registro do arquivo')}<br><strong>${esc(q.prompt)}</strong></div></div>`;
  } else {
    intro = `${visual}
      <div class="story-box"><b>Sala ${runState.room + 1}: O mecanismo</b>
      <p>Uma fechadura exige que você resolva o desafio. Cada resposta correta libera parte do código.</p>
      <div class="lock-visual">${'▣ '.repeat(Math.min(runState.room, 3))}${'? '.repeat(Math.max(0, 3 - runState.room))}</div></div>`;
  }

  const opts = Object.entries(q.options || {}).map(([k, v]) =>
    `<button class="answer-option" data-answer="${k}"><b>${k}</b><span>${esc(v)}</span></button>`
  ).join('');

  $('#gameStage').innerHTML = `
    <div class="game-top">
      <div><span class="eyebrow">${title}</span>
      <h2>${mode === 'roguelike' ? 'O desafio à frente' : mode === 'investigation' ? 'Analise as evidências' : 'Resolva o enigma'}</h2></div>
      <button class="btn btn-ghost" id="quitGame">Encerrar</button>
    </div>
    ${intro}
    <div class="question-box">
      <div class="question-meta"><span>${esc(q.area)}</span>
      <span>${q.difficulty === 'facil' ? 'Fácil' : q.difficulty === 'medio' ? 'Médio' : 'Difícil'}</span></div>
      <h3>${esc(q.prompt)}</h3>
      <div class="answer-list">${opts}</div>
    </div>
    <div id="feedback"></div>`;

  $$('.answer-option').forEach(b => b.addEventListener('click', () => answer(b.dataset.answer)));
  $('#quitGame').onclick = () => {
    $('#gameStage').classList.add('hidden');
    notice('Partida encerrada.');
  };
}

async function answer(letter) {
  $$('.answer-option').forEach(b => b.disabled = true);
  try {
    const r = await api('play', {
      question_id: currentQuestion.id,
      answer: letter,
      mode,
      difficulty: $('#difficulty').value,
      practice: $('#practice').checked
    }, 'POST');
    user = r.user;
    updateUser();
    if (r.correct) {
      runState.score += r.points;
      runState.room++;
    } else if (mode === 'roguelike') {
      runState.hp--;
    }

    let feedback = `<div class="feedback ${r.correct ? 'good' : 'bad'}">
      <b>${r.correct ? 'Resposta correta!' : 'Não foi dessa vez.'}</b>
      <p>${esc(r.explanation)}</p>
      <small>Resposta correta: ${esc(r.correct_answer)} · +${r.xp} XP · ${r.points} pontos</small>
      <button class="btn btn-primary btn-magnetic" id="nextQuestion">${mode === 'escape' && runState.room >= 3 ? 'Concluir sala' : 'Continuar →'}</button>
    </div>`;
    $('#feedback').innerHTML = feedback;
    initMagneticButtons($('#feedback'));

    $('#nextQuestion').onclick = () => {
      if (mode === 'escape' && runState.room >= 3) {
        $('#gameStage').innerHTML = `<div class="feedback good">
          <h2>Sala concluída!</h2>
          <p>Você resolveu os desafios e escapou. O conhecimento é a melhor chave.</p>
          ${buildProgressVisual(4)}
          <button class="btn btn-primary btn-magnetic" onclick="go('jogar');document.querySelector('#gameStage').classList.add('hidden')">Nova aventura</button>
        </div>`;
        initMagneticButtons($('#gameStage'));
        return;
      }
      if (mode === 'roguelike' && runState.hp <= 0) {
        $('#gameStage').innerHTML = `<div class="feedback bad">
          <h2>Fim da expedição</h2>
          <p>Suas vidas acabaram. Revise a Biblioteca e tente novamente.</p>
          <button class="btn btn-primary btn-magnetic" onclick="go('jogar');document.querySelector('#gameStage').classList.add('hidden')">Tentar novamente</button>
        </div>`;
        initMagneticButtons($('#gameStage'));
        return;
      }
      let pool = filteredQuestions().filter(q => q.id !== currentQuestion.id);
      if (!pool.length) pool = filteredQuestions();
      renderQuestion(pool[Math.floor(Math.random() * pool.length)]);
    };
  } catch (e) {
    notice(e.message, 'error');
    $$('.answer-option').forEach(b => b.disabled = false);
  }
}

async function loadDashboard() {
  if (!user) {
    $('#performance').textContent = 'Entre na sua conta para acompanhar suas estatísticas.';
    $('#library').innerHTML = '';
    $('#profile').textContent = 'Entre na sua conta para visualizar seu perfil.';
    $('#homeStats').innerHTML = ['Partidas', 'Acertos', 'Pontos', 'Biblioteca'].map(k =>
      `<div class="stat-card"><small>${k}</small><b>—</b></div>`).join('');
    return;
  }
  try {
    const d = await api('dashboard');
    const s = d.stats || {};
    $('#homeStats').innerHTML = [
      ['Partidas', s.matches || 0],
      ['Acertos', s.correct || 0],
      ['Pontos', s.points || 0],
      ['Biblioteca', s.library || 0]
    ].map(([k, v]) => `<div class="stat-card"><small>${k}</small><b>${v}</b></div>`).join('');

    $('#performance').innerHTML = `<div class="stats-grid">
      <div class="stat-card"><small>Partidas</small><b>${s.matches || 0}</b></div>
      <div class="stat-card"><small>Acertos</small><b>${s.correct || 0}</b></div>
      <div class="stat-card"><small>Taxa</small><b>${s.rate || 0}%</b></div>
      <div class="stat-card"><small>Pontos</small><b>${s.points || 0}</b></div>
    </div>`;

    const lib = d.library || [];
    $('#library').innerHTML = lib.length
      ? lib.map(x => `<div class="library-card"><small>${esc(x.area)} · ${esc(x.difficulty)}</small><h4>${esc(x.prompt)}</h4><p>${esc(x.explanation)}</p></div>`).join('')
      : '<p class="muted">Nenhuma explicação salva ainda. Jogue para preencher a biblioteca.</p>';

    $('#profile').innerHTML = `<div class="profile-head">
      <div class="avatar large">${esc(user.username[0].toUpperCase())}</div>
      <div><h2>${esc(user.username)}</h2><p class="muted">Nível ${user.level || 1} · ${user.xp || 0} XP</p></div>
    </div>
    <div class="stats-grid">
      <div class="stat-card"><small>Partidas</small><b>${s.matches || 0}</b></div>
      <div class="stat-card"><small>Acertos</small><b>${s.correct || 0}</b></div>
      <div class="stat-card"><small>Pontos</small><b>${s.points || 0}</b></div>
      <div class="stat-card"><small>Biblioteca</small><b>${s.library || 0}</b></div>
    </div>`;
  } catch (e) {
    notice(e.message, 'error');
  }
}

async function loadRanking() {
  try {
    const r = await api('ranking');
    const list = r.ranking || [];
    $('#rankingList').innerHTML = list.length
      ? list.map((x, i) => `<div class="rank-row">
          <span class="rank-pos">${i + 1}</span>
          <span>${esc(x.username)}</span>
          <span class="rank-level">Nível ${x.level}</span>
          <strong>${x.points} pts</strong>
        </div>`).join('')
      : 'Ainda não há jogadores no ranking.';
  } catch (e) {
    $('#rankingList').textContent = e.message;
  }
}

async function loadAdmin() {
  if (user?.role !== 'admin') return;
  try {
    const [s, q] = await Promise.all([api('admin_stats'), api('admin_questions')]);
    $('#adminStats').innerHTML = Object.entries({
      'Usuários': s.stats.users,
      'Partidas': s.stats.matches,
      'Questões': s.stats.questions,
      'Publicadas': s.stats.published,
      'Pendentes': s.stats.pending
    }).map(([k, v]) => `<div class="stat-card"><small>${k}</small><b>${v}</b></div>`).join('');
    $('#adminQuestions').innerHTML = q.questions.map(x =>
      `<div class="list-row"><span>${esc(x.area)} · ${esc(x.prompt)}</span>
       <span>${x.published ? 'Publicada' : 'Rascunho'}</span>
       <button class="mini-delete" data-del="${x.id}">Excluir</button></div>`
    ).join('');
    $$('[data-del]').forEach(b => b.onclick = async () => {
      if (confirm('Excluir esta questão?')) {
        await api('admin_question_delete', { id: b.dataset.del }, 'POST');
        loadAdmin();
      }
    });
  } catch (e) {
    notice(e.message, 'error');
  }
}

async function saveQuestion() {
  try {
    const q = {
      area: $('#aqArea').value,
      difficulty: $('#aqDiff').value,
      prompt: $('#aqPrompt').value,
      options: { A: $('#aqA').value, B: $('#aqB').value, C: $('#aqC').value, D: $('#aqD').value },
      answer: $('#aqAnswer').value,
      source: $('#aqSource').value,
      explanation: $('#aqExplanation').value,
      published: $('#aqPublished').checked
    };
    await api('admin_question_save', { question: q }, 'POST');
    notice('Questão salva.', 'success');
    ['aqPrompt', 'aqA', 'aqB', 'aqC', 'aqD', 'aqSource', 'aqExplanation'].forEach(id => $('#' + id).value = '');
    loadAdmin();
  } catch (e) {
    notice(e.message, 'error');
  }
}

/* ========== EFFECTS ========== */

/* Smooth scroll with inertia */
(function initSmoothScroll() {
  let current = 0, target = 0, ease = 0.08;
  let raf = null;
  const main = document.querySelector('.main');
  if (!main) return;

  function lerp(a, b, n) { return (1 - n) * a + n * b; }

  function update() {
    current = lerp(current, target, ease);
    if (Math.abs(target - current) > 0.5) {
      window.scrollTo(0, current);
      raf = requestAnimationFrame(update);
    } else {
      window.scrollTo(0, target);
      raf = null;
    }
  }

  window.addEventListener('wheel', e => {
    e.preventDefault();
    target += e.deltaY;
    target = Math.max(0, Math.min(target, document.body.scrollHeight - window.innerHeight));
    if (!raf) raf = requestAnimationFrame(update);
  }, { passive: false });

  // sync on direct jumps
  window.addEventListener('scroll', () => {
    if (!raf) {
      current = window.scrollY;
      target = window.scrollY;
    }
  }, { passive: true });
})();

/* Text reveal by mask */
function revealTexts() {
  $$('.reveal-text').forEach(el => {
    if (el.classList.contains('revealed')) return;
    const rect = el.getBoundingClientRect();
    if (rect.top < window.innerHeight - 40) {
      el.classList.add('revealed');
    }
  });
}
window.addEventListener('scroll', revealTexts, { passive: true });

/* Cursor spotlight on "Três formas de aprender" section */
function initSpotlight() {
  const section = document.querySelector('.spotlight-section');
  if (!section) return;
  section.addEventListener('mousemove', e => {
    const rect = section.getBoundingClientRect();
    section.style.setProperty('--spot-x', (e.clientX - rect.left) + 'px');
    section.style.setProperty('--spot-y', (e.clientY - rect.top) + 'px');
  });
}

/* Tilt cards */
function initTiltCards() {
  $$('.game-card').forEach(card => {
    card.addEventListener('mousemove', e => {
      const rect = card.getBoundingClientRect();
      const x = e.clientX - rect.left;
      const y = e.clientY - rect.top;
      const cx = rect.width / 2;
      const cy = rect.height / 2;
      const rotateX = ((y - cy) / cy) * -8;
      const rotateY = ((x - cx) / cx) * 8;
      card.style.transform = `perspective(800px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) scale3d(1.02,1.02,1.02)`;
      card.style.setProperty('--mx', x + 'px');
      card.style.setProperty('--my', y + 'px');
    });
    card.addEventListener('mouseleave', () => {
      card.style.transform = 'perspective(800px) rotateX(0) rotateY(0) scale3d(1,1,1)';
    });
  });
}

/* Magnetic buttons */
function initMagneticButtons(root = document) {
  root.querySelectorAll('.btn-magnetic, .btn-primary').forEach(btn => {
    if (btn._magnetic) return;
    btn._magnetic = true;
    btn.classList.add('btn-magnetic');
    btn.addEventListener('mousemove', e => {
      const rect = btn.getBoundingClientRect();
      const x = e.clientX - rect.left - rect.width / 2;
      const y = e.clientY - rect.top - rect.height / 2;
      btn.style.transform = `translate(${x * 0.25}px, ${y * 0.25}px)`;
    });
    btn.addEventListener('mouseleave', () => {
      btn.style.transform = 'translate(0, 0)';
    });
  });
}

/* Particle effect on hero art – particles flee from mouse */
function initParticles() {
  const container = document.querySelector('.hero-art');
  if (!container) return;

  const canvas = document.createElement('canvas');
  canvas.className = 'particle-canvas';
  container.appendChild(canvas);
  const ctx = canvas.getContext('2d');
  let w, h, particles = [], mouse = { x: -999, y: -999 };

  function resize() {
    w = canvas.width = container.offsetWidth;
    h = canvas.height = container.offsetHeight;
  }
  resize();
  window.addEventListener('resize', resize);

  for (let i = 0; i < 40; i++) {
    particles.push({
      x: Math.random() * w,
      y: Math.random() * h,
      vx: (Math.random() - 0.5) * 0.4,
      vy: (Math.random() - 0.5) * 0.4,
      r: Math.random() * 2 + 1,
      color: Math.random() > 0.5 ? 'rgba(101,224,188,0.6)' : 'rgba(128,169,255,0.5)'
    });
  }

  container.addEventListener('mousemove', e => {
    const rect = container.getBoundingClientRect();
    mouse.x = e.clientX - rect.left;
    mouse.y = e.clientY - rect.top;
  });
  container.addEventListener('mouseleave', () => {
    mouse.x = -999;
    mouse.y = -999;
  });

  function tick() {
    ctx.clearRect(0, 0, w, h);
    particles.forEach(p => {
      const dx = p.x - mouse.x;
      const dy = p.y - mouse.y;
      const dist = Math.sqrt(dx * dx + dy * dy);
      if (dist < 80) {
        const force = (80 - dist) / 80;
        p.vx += (dx / dist) * force * 1.5;
        p.vy += (dy / dist) * force * 1.5;
      }
      p.vx *= 0.95;
      p.vy *= 0.95;
      p.x += p.vx + (Math.random() - 0.5) * 0.1;
      p.y += p.vy + (Math.random() - 0.5) * 0.1;

      if (p.x < 0) p.x = w;
      if (p.x > w) p.x = 0;
      if (p.y < 0) p.y = h;
      if (p.y > h) p.y = 0;

      ctx.beginPath();
      ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
      ctx.fillStyle = p.color;
      ctx.fill();
    });
    requestAnimationFrame(tick);
  }
  tick();
}

async function init() {
  try {
    const r = await api('init');
    csrf = r.csrf;
    user = r.user;
    questions = r.questions || [];
    updateUser();
    if (user) loadDashboard();
  } catch (e) {
    notice('Não foi possível iniciar. Verifique a configuração PHP.', 'error');
  }

  // effects
  initSpotlight();
  initTiltCards();
  initMagneticButtons();
  initParticles();
  revealTexts();

  // wrap hero title for reveal
  const heroH2 = document.querySelector('.hero h2');
  if (heroH2 && !heroH2.classList.contains('reveal-text')) {
    const html = heroH2.innerHTML;
    heroH2.classList.add('reveal-text');
    heroH2.innerHTML = `<span>${html}</span>`;
    setTimeout(() => heroH2.classList.add('revealed'), 200);
  }
}

// Event listeners
$('#nav').addEventListener('click', e => {
  const b = e.target.closest('[data-view]');
  if (b) go(b.dataset.view);
});
$$('[data-go]').forEach(b => b.onclick = () => go(b.dataset.go));
$$('[data-mode]').forEach(b => b.onclick = () => { go('jogar'); chooseMode(b.dataset.mode); });
$$('[data-pick]').forEach(b => b.onclick = () => chooseMode(b.dataset.pick));
$('#authButton').onclick = showAuth;
$('#closeModal').onclick = () => $('#authModal').classList.add('hidden');
$$('[data-auth]').forEach(b => b.onclick = () => setAuth(b.dataset.auth));
$('#submitAuth').onclick = submitAuth;
$('#startGame').onclick = startGame;
$('#saveQuestion').onclick = saveQuestion;
$('#menuBtn').onclick = () => $('.sidebar').classList.toggle('open');

init();
