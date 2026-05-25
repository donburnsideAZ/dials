/* ============================================================
   DIAL SYSTEM — trends.js
   Phase 3: History & Trends — data loading + chart rendering
   Uses plain SVG for the trend chart (no external deps).
   ============================================================ */

const COLORS = {
  pressure: '#4a9eff',
  friction:  '#e67e22',
  energy:    '#2ecc71',
};

// ── INIT ──────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  loadToday();
  loadWeekly();
  loadTrend();
});

// ── FORMAT HELPERS ────────────────────────────────────────────
function fmtTime(isoStr) {
  const d = new Date(isoStr);
  return d.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
}

function fmtVal(v) {
  return parseFloat(v).toFixed(1).replace(/\.0$/, '');
}

// ── TODAY TIMELINE ────────────────────────────────────────────
async function loadToday() {
  const el = document.getElementById('todayContent');
  try {
    const res     = await fetch('/dials/api/get_entries.php?mode=today');
    const entries = await res.json();

    if (!entries || entries.length === 0) {
      el.innerHTML = '<p class="today-empty">No entries yet today. Go log something.</p>';
      return;
    }

    const rows = entries.map(e => {
      const note = e.note
        ? `<div class="entry-note">${escHtml(e.note)}</div>`
        : '';
      return `
        <div class="timeline-entry">
          <span class="entry-time">${fmtTime(e.logged_at)}</span>
          <div class="entry-body">
            <div class="entry-dials">
              ${dialBadge('pressure', e.pressure)}
              ${dialBadge('friction', e.friction)}
              ${dialBadge('energy',   e.energy)}
            </div>
            ${note}
          </div>
        </div>`;
    }).join('');

    el.innerHTML = `<div class="timeline">${rows}</div>`;
  } catch (err) {
    el.innerHTML = '<p class="today-empty">Could not load today\'s entries.</p>';
    console.error(err);
  }
}

function dialBadge(dim, val) {
  const color = COLORS[dim];
  const label = dim.slice(0, 3).toUpperCase();
  return `
    <div class="entry-dial-badge">
      <span class="badge-label" style="color:${color}">${label}</span>
      <span class="badge-value" style="color:${color}">${val}</span><span class="badge-denom">/3</span>
    </div>`;
}

function escHtml(str) {
  return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// ── WEEKLY SUMMARY ────────────────────────────────────────────
async function loadWeekly() {
  const el = document.getElementById('weeklyContent');
  try {
    const res  = await fetch('/dials/api/get_weekly.php');
    const data = await res.json();

    const tw = data.this_week;
    const lw = data.last_week;

    if (!tw && !lw) {
      el.innerHTML = '<p class="weekly-no-data">Not enough data yet — log entries for at least a few days.</p>';
      return;
    }

    el.innerHTML = `
      <div class="weekly-grid">
        ${weekCol('THIS WEEK', tw)}
        ${weekCol('LAST WEEK', lw, tw)}
      </div>`;
  } catch (err) {
    el.innerHTML = '<p class="weekly-no-data">Could not load weekly data.</p>';
    console.error(err);
  }
}

function weekCol(label, data, compareData) {
  if (!data) {
    return `
      <div class="weekly-col">
        <div class="weekly-col-label">${label}</div>
        <p class="weekly-no-data">No entries</p>
      </div>`;
  }

  const dims = ['pressure', 'friction', 'energy'];
  const rows = dims.map(dim => {
    const val    = data[dim];
    let   change = '';
    if (compareData && compareData[dim] != null) {
      const diff = val - compareData[dim];
      if (Math.abs(diff) >= 0.05) {
        const dir     = diff > 0 ? 'up' : 'down';
        const arrow   = diff > 0 ? '↑' : '↓';
        const cls     = dim === 'energy' ? `energy-change ${dir}` : `weekly-change ${dir}`;
        change = `<span class="${cls}">${arrow} ${Math.abs(diff).toFixed(1)}</span>`;
      } else {
        change = `<span class="weekly-change same">—</span>`;
      }
    }

    return `
      <div class="weekly-row">
        <span class="weekly-dim-label" style="color:${COLORS[dim]}">${dim.toUpperCase()}</span>
        <span>
          <span class="weekly-value" style="color:${COLORS[dim]}">${fmtVal(val)}</span><span class="weekly-denom">/3</span>
          ${change}
        </span>
      </div>`;
  }).join('');

  const entryLabel = data.entry_count === 1 ? '1 entry' : `${data.entry_count} entries`;

  return `
    <div class="weekly-col">
      <div class="weekly-col-label">${label} <span style="color:var(--text-muted);font-weight:400">(${entryLabel})</span></div>
      ${rows}
    </div>`;
}

// ── 30-DAY TREND CHART (SVG) ──────────────────────────────────
async function loadTrend() {
  try {
    const res  = await fetch('/dials/api/get_entries.php?mode=recent&days=30');
    const data = await res.json();

    if (!data || data.length < 2) {
      document.getElementById('trendEmpty').style.display = 'block';
      document.getElementById('trendChart').style.display = 'none';
      document.getElementById('correlationEmpty').style.display = 'block';
      document.getElementById('correlationChart').style.display = 'none';
      return;
    }

    drawTrendChart(data);
    drawCorrelationChart(data);
  } catch (err) {
    console.error(err);
  }
}

// ── SVG LINE CHART ────────────────────────────────────────────
function drawTrendChart(data) {
  const canvas = document.getElementById('trendChart');
  const W = canvas.offsetWidth || 680;
  const H = 220;
  const PAD = { top: 16, right: 20, bottom: 36, left: 32 };

  const innerW = W - PAD.left - PAD.right;
  const innerH = H - PAD.top - PAD.bottom;

  const n = data.length;
  const xScale = i => PAD.left + (i / (n - 1)) * innerW;
  const yScale = v => PAD.top + innerH - (v / 3) * innerH;

  // Y grid lines at 0, 1, 2, 3
  let gridLines = '';
  let yLabels   = '';
  for (let y = 0; y <= 3; y++) {
    const gy = yScale(y);
    gridLines += `<line x1="${PAD.left}" y1="${gy}" x2="${PAD.left + innerW}" y2="${gy}" stroke="#e0e0e0" stroke-width="1"/>`;
    yLabels   += `<text x="${PAD.left - 6}" y="${gy}" text-anchor="end" dominant-baseline="middle" fill="#888" font-size="10">${y}</text>`;
  }

  // X axis labels — show first, middle, last
  let xLabels = '';
  const labelIdxs = [0, Math.floor((n - 1) / 2), n - 1];
  labelIdxs.forEach(i => {
    const d    = new Date(data[i].day + 'T00:00:00');
    const lbl  = d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
    const x    = xScale(i);
    xLabels   += `<text x="${x}" y="${H - 6}" text-anchor="middle" fill="#888" font-size="10">${lbl}</text>`;
  });

  // Line paths for each dimension
  function makePath(key) {
    const points = data.map((d, i) => `${i === 0 ? 'M' : 'L'} ${xScale(i).toFixed(1)},${yScale(+d[key]).toFixed(1)}`).join(' ');
    return `<path d="${points}" fill="none" stroke="${COLORS[key]}" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>`;
  }

  // Dots on data points
  function makeDots(key) {
    return data.map((d, i) =>
      `<circle cx="${xScale(i).toFixed(1)}" cy="${yScale(+d[key]).toFixed(1)}" r="3" fill="${COLORS[key]}" stroke="#fff" stroke-width="1.5"/>`
    ).join('');
  }

  const svg = `
    <svg viewBox="0 0 ${W} ${H}" xmlns="http://www.w3.org/2000/svg" style="display:block;width:100%;height:${H}px">
      ${gridLines}
      ${yLabels}
      ${xLabels}
      ${makePath('avg_pressure')}
      ${makePath('avg_friction')}
      ${makePath('avg_energy')}
      ${makeDots('avg_pressure')}
      ${makeDots('avg_friction')}
      ${makeDots('avg_energy')}
    </svg>`;

  canvas.outerHTML = svg;
}

// ── CORRELATION CHART (overlapping lines by date) ─────────────
function drawCorrelationChart(data) {
  const canvas = document.getElementById('correlationChart');
  const W = canvas.offsetWidth || 680;
  const H = 220;
  const PAD = { top: 16, right: 20, bottom: 36, left: 32 };

  const innerW = W - PAD.left - PAD.right;
  const innerH = H - PAD.top - PAD.bottom;

  const n = data.length;
  const xScale = i => PAD.left + (i / (n - 1)) * innerW;
  const yScale = v => PAD.top + innerH - (v / 3) * innerH;

  // Grid
  let gridLines = '';
  let yLabels   = '';
  for (let y = 0; y <= 3; y++) {
    const gy = yScale(y);
    gridLines += `<line x1="${PAD.left}" y1="${gy}" x2="${PAD.left + innerW}" y2="${gy}" stroke="#e0e0e0" stroke-width="1"/>`;
    yLabels   += `<text x="${PAD.left - 6}" y="${gy}" text-anchor="end" dominant-baseline="middle" fill="#888" font-size="10">${y}</text>`;
  }

  // X labels
  let xLabels = '';
  const labelIdxs = [0, Math.floor((n - 1) / 2), n - 1];
  labelIdxs.forEach(i => {
    const d   = new Date(data[i].day + 'T00:00:00');
    const lbl = d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
    xLabels  += `<text x="${xScale(i).toFixed(1)}" y="${H - 6}" text-anchor="middle" fill="#888" font-size="10">${lbl}</text>`;
  });

  // Area fills for visual separation
  function makeArea(key) {
    const pts  = data.map((d, i) => `${xScale(i).toFixed(1)},${yScale(+d[key]).toFixed(1)}`).join(' ');
    const last = xScale(n - 1).toFixed(1);
    const base = (PAD.top + innerH).toFixed(1);
    const first= xScale(0).toFixed(1);
    const color= COLORS[key];
    const hex  = color;
    return `<polygon points="${pts} ${last},${base} ${first},${base}" fill="${hex}" fill-opacity="0.07"/>`;
  }

  function makeLine(key) {
    const pts = data.map((d, i) => `${i === 0 ? 'M' : 'L'} ${xScale(i).toFixed(1)},${yScale(+d[key]).toFixed(1)}`).join(' ');
    return `<path d="${pts}" fill="none" stroke="${COLORS[key]}" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" stroke-dasharray="${key === 'avg_friction' ? '5,3' : key === 'avg_energy' ? '2,3' : 'none'}"/>`;
  }

  const svg = `
    <svg viewBox="0 0 ${W} ${H}" xmlns="http://www.w3.org/2000/svg" style="display:block;width:100%;height:${H}px">
      ${gridLines}
      ${yLabels}
      ${xLabels}
      ${makeArea('avg_pressure')}
      ${makeArea('avg_friction')}
      ${makeArea('avg_energy')}
      ${makeLine('avg_pressure')}
      ${makeLine('avg_friction')}
      ${makeLine('avg_energy')}
    </svg>`;

  canvas.outerHTML = svg;
}
