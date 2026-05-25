/* ============================================================
   DIAL SYSTEM — dials.js

   Coordinate strategy: translate to pivot, scale(1,-1) to flip Y up.
   Arc runs from Math.PI (left) to 0 (right) clockwise in Y-up space.
   value 0 = needle at Math.PI (far left)
   value 3 = needle at 0 (far right)
   Active fill: Math.PI → needle angle (left edge to current position)
   ============================================================ */

const DIAL_COLORS = {
  pressure: '#4a9eff',
  friction: '#e67e22',
  energy:   '#2ecc71',
};

// value 0 → Math.PI (left), value 3 → 0 (right)
// In Y-up space, clockwise arc from Math.PI toward 0 sweeps left→right across top
function valueToAngle(value) {
  // Math.PI at value 0, decreasing to 0 at value 3
  return Math.PI * (1 - value / 3);
}

function drawDial(canvasId, dialName, value) {
  const canvas = document.getElementById(canvasId);
  if (!canvas) return;

  const ctx = canvas.getContext('2d');
  const W = canvas.width;
  const H = canvas.height;
  const cx = W / 2;
  const cy = H - 12;
  const radius = cy - 8;

  const color = DIAL_COLORS[dialName];
  const trackColor = hexToRgba(color, 0.13);
  const angle = valueToAngle(value);

  ctx.clearRect(0, 0, W, H);

  ctx.save();
  ctx.translate(cx, cy);
  ctx.scale(1, -1);

  // Track arc — full 180° from left(π) to right(0), clockwise in Y-up
  ctx.beginPath();
  ctx.arc(0, 0, radius, Math.PI, 0, false);
  ctx.strokeStyle = trackColor;
  ctx.lineWidth = 10;
  ctx.lineCap = 'round';
  ctx.stroke();

  // Active arc — from left(π) to current angle
  // For value>0: angle < Math.PI, so this draws a partial fill from left
  if (value > 0) {
    ctx.beginPath();
    ctx.arc(0, 0, radius, Math.PI, angle, true);
    ctx.strokeStyle = color;
    ctx.lineWidth = 10;
    ctx.lineCap = 'round';
    ctx.stroke();
  }

  // Needle
  const nx = Math.cos(angle) * (radius - 4);
  const ny = Math.sin(angle) * (radius - 4);
  ctx.beginPath();
  ctx.moveTo(0, 0);
  ctx.lineTo(nx, ny);
  ctx.strokeStyle = '#aaaaaa';
  ctx.lineWidth = 2;
  ctx.lineCap = 'round';
  ctx.stroke();

  // Pivot dot
  ctx.beginPath();
  ctx.arc(0, 0, 5, 0, Math.PI * 2);
  ctx.fillStyle = '#cccccc';
  ctx.fill();

  // Tip dot on arc
  const tx = Math.cos(angle) * radius;
  const ty = Math.sin(angle) * radius;
  ctx.beginPath();
  ctx.arc(tx, ty, 7, 0, Math.PI * 2);
  ctx.fillStyle = color;
  ctx.strokeStyle = '#ffffff';
  ctx.lineWidth = 2.5;
  ctx.fill();
  ctx.stroke();

  ctx.restore();
}

function hexToRgba(hex, alpha) {
  const r = parseInt(hex.slice(1, 3), 16);
  const g = parseInt(hex.slice(3, 5), 16);
  const b = parseInt(hex.slice(5, 7), 16);
  return `rgba(${r},${g},${b},${alpha})`;
}

window.DialRenderer = { drawDial };
