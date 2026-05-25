/* ============================================================
   DIAL SYSTEM — app.js
   Phase 2: wired to PHP API for save and prev value loading
   ============================================================ */

const state = {
  pressure: 0,
  friction: 0,
  energy:   0,
  prev: { pressure: null, friction: null, energy: null },
  mobileCardIndex: 0,
  saving: false,
};

const DIALS      = ['pressure', 'friction', 'energy'];
const CANVAS_IDS = { pressure: 'dialPressure', friction: 'dialFriction', energy: 'dialEnergy' };
const VAL_IDS    = { pressure: 'valPressure',  friction: 'valFriction',  energy: 'valEnergy'  };
const PREV_IDS   = { pressure: 'prevPressure', friction: 'prevFriction', energy: 'prevEnergy' };

// --- INIT --------------------------------------------------
document.addEventListener('DOMContentLoaded', () => {
  loadPrevValues();
  loadDraft();
  renderAll();
  restoreDraftButtons();
  updateTimestamp();
  setInterval(updateTimestamp, 30000);
  bindLevelButtons();
  bindSaveButtons();
  initMobileNav();
  initSwipe();
  updateMobileView();
});

// --- RENDER ------------------------------------------------
function renderAll() {
  DIALS.forEach(dial => {
    DialRenderer.drawDial(CANVAS_IDS[dial], dial, state[dial]);
    document.getElementById(VAL_IDS[dial]).textContent = state[dial];
  });
  renderPrevValues();
}

function renderPrevValues() {
  DIALS.forEach(dial => {
    const el = document.getElementById(PREV_IDS[dial]);
    el.textContent = state.prev[dial] !== null ? state.prev[dial] : '—';
  });
}

// --- LOAD PREV VALUES FROM API ----------------------------
async function loadPrevValues() {
  try {
    const res   = await fetch('/dials/api/get_entries.php?mode=last');
    if (!res.ok) return;
    const entry = await res.json();
    if (entry) {
      state.prev.pressure = entry.pressure;
      state.prev.friction = entry.friction;
      state.prev.energy   = entry.energy;
      renderPrevValues();
    }
  } catch (e) {
    console.warn('Could not load previous entry:', e);
  }
}

// --- LOCALSTORAGE DRAFT PERSISTENCE ------------------------
const DRAFT_KEY = 'dials_draft';

function saveDraft() {
  localStorage.setItem(DRAFT_KEY, JSON.stringify({
    pressure: state.pressure,
    friction: state.friction,
    energy:   state.energy,
  }));
}

function loadDraft() {
  try {
    const raw = localStorage.getItem(DRAFT_KEY);
    if (!raw) return;
    const draft = JSON.parse(raw);
    DIALS.forEach(dial => {
      if (draft[dial] !== undefined) state[dial] = draft[dial];
    });
  } catch (e) {
    // malformed draft — ignore
  }
}

function clearDraft() {
  localStorage.removeItem(DRAFT_KEY);
}

function restoreDraftButtons() {
  DIALS.forEach(dial => {
    const val = state[dial];
    document.querySelectorAll(`.level-btn[data-dial="${dial}"]`).forEach(btn => {
      btn.classList.toggle('active', parseInt(btn.dataset.value, 10) === val);
    });
  });
}

// --- LEVEL BUTTONS -----------------------------------------
function bindLevelButtons() {
  document.querySelectorAll('.level-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      const dial  = btn.dataset.dial;
      const value = parseInt(btn.dataset.value, 10);
      state[dial] = value;
      btn.closest('.dial-card').querySelectorAll('.level-btn')
        .forEach(b => b.classList.toggle('active', b === btn));
      DialRenderer.drawDial(CANVAS_IDS[dial], dial, value);
      document.getElementById(VAL_IDS[dial]).textContent = value;
      saveDraft();
    });
  });
}

// --- SAVE --------------------------------------------------
function bindSaveButtons() {
  ['saveBtnDesktop', 'saveBtnMobile'].forEach(id => {
    const btn = document.getElementById(id);
    if (btn) btn.addEventListener('click', saveEntry);
  });
}

async function saveEntry() {
  if (state.saving) return;
  state.saving = true;

  const isMobile = window.innerWidth < 700;
  const noteEl   = document.getElementById(isMobile ? 'noteInputMobile' : 'noteInputDesktop');
  const note     = noteEl?.value.trim() || '';

  const payload = {
    pressure:  state.pressure,
    friction:  state.friction,
    energy:    state.energy,
    note:      note || null,
    logged_at: new Date().toISOString(),
  };

  // Optimistic UI — update corners immediately, reset dials
  DIALS.forEach(dial => { state.prev[dial] = state[dial]; });
  resetDials();
  if (noteEl) noteEl.value = '';

  try {
    const res = await fetch('/dials/api/save_entry.php', {
      method:  'POST',
      headers: { 'Content-Type': 'application/json' },
      body:    JSON.stringify(payload),
    });
    if (!res.ok) throw new Error('HTTP ' + res.status);
    clearDraft();
    showToast('Entry saved');
  } catch (e) {
    console.error('Save failed:', e);
    showToast('Save failed — check connection', true);
    DIALS.forEach(dial => { state.prev[dial] = null; });
    renderPrevValues();
  } finally {
    state.saving = false;
  }
}

function resetDials() {
  DIALS.forEach(dial => { state[dial] = 0; });
  document.querySelectorAll('.level-btn').forEach(btn => {
    btn.classList.toggle('active', btn.dataset.value === '0');
  });
  renderAll();
}

// --- TIMESTAMP ---------------------------------------------
function updateTimestamp() {
  const el = document.getElementById('timestamp');
  if (!el) return;
  const now     = new Date();
  const dateStr = now.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' });
  const timeStr = now.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
  el.textContent = dateStr + ' · ' + timeStr;
}

// --- TOAST -------------------------------------------------
function showToast(msg, isError) {
  const toast = document.getElementById('toast');
  toast.textContent = msg;
  toast.style.background = isError ? '#c0392b' : '#333333';
  toast.classList.add('show');
  setTimeout(() => toast.classList.remove('show'), 2200);
}

// --- MOBILE NAVIGATION ------------------------------------
function initMobileNav() {
  document.getElementById('navPrev')?.addEventListener('click', () => navigateMobile(-1));
  document.getElementById('navNext')?.addEventListener('click', () => navigateMobile(1));
  document.querySelectorAll('.dot').forEach(dot => {
    dot.addEventListener('click', () => goToCard(parseInt(dot.dataset.index, 10)));
  });
}

function navigateMobile(dir) {
  const next = state.mobileCardIndex + dir;
  if (next >= 0 && next < 3) goToCard(next);
}

function goToCard(index) {
  state.mobileCardIndex = index;
  updateMobileView();
}

function updateMobileView() {
  if (window.innerWidth >= 700) return;
  document.querySelectorAll('.dial-card').forEach((card, i) => {
    card.classList.remove('active', 'prev');
    if (i === state.mobileCardIndex)    card.classList.add('active');
    else if (i < state.mobileCardIndex) card.classList.add('prev');
  });
  document.querySelectorAll('.dot').forEach((dot, i) => {
    dot.classList.toggle('active', i === state.mobileCardIndex);
  });
  const prev = document.getElementById('navPrev');
  const next = document.getElementById('navNext');
  if (prev) prev.disabled = state.mobileCardIndex === 0;
  if (next) next.disabled = state.mobileCardIndex === 2;
}

window.addEventListener('resize', updateMobileView);

// --- SWIPE ------------------------------------------------
function initSwipe() {
  const container = document.getElementById('cardsContainer');
  let startX = null;
  container.addEventListener('touchstart', e => { startX = e.touches[0].clientX; }, { passive: true });
  container.addEventListener('touchend',   e => {
    if (startX === null) return;
    const dx = e.changedTouches[0].clientX - startX;
    if (Math.abs(dx) > 40) navigateMobile(dx < 0 ? 1 : -1);
    startX = null;
  }, { passive: true });
}
