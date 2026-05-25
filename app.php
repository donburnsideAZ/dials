<?php
// ============================================================
// Dial System — app.php
// Main log entry screen. Requires authentication.
// ============================================================

require_once __DIR__ . '/config.php';
require_auth();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <meta name="theme-color" content="#ffffff">
  <title>Dial System</title>
  <link rel="stylesheet" href="/dials/assets/style.css">
  <link rel="manifest" href="/dials/manifest.json">
  <link rel="apple-touch-icon" href="/dials/assets/icons/icon-192.png">
</head>
<body>
  <div id="app">

    <header class="app-header">
      <span class="app-title">LOG ENTRY</span>
      <div class="header-right">
        <div class="mobile-nav" id="mobileNav">
          <button class="nav-arrow" id="navPrev" aria-label="Previous dial">&#8592;</button>
          <button class="nav-arrow" id="navNext" aria-label="Next dial">&#8594;</button>
        </div>
        <a href="/dials/logout.php" class="logout-link" title="Sign out">&#x2192; out</a>
      </div>
    </header>

    <main class="cards-container" id="cardsContainer">

      <!-- PRESSURE -->
      <div class="dial-card" data-dial="pressure" data-index="0">
        <div class="card-header">
          <span class="card-label pressure-color">PRESSURE</span>
          <span class="card-prev pressure-color-muted" id="prevPressure">—</span>
        </div>
        <div class="level-buttons">
          <button class="level-btn active" data-dial="pressure" data-value="0">Nom</button>
          <button class="level-btn" data-dial="pressure" data-value="1">Low</button>
          <button class="level-btn" data-dial="pressure" data-value="2">Med</button>
          <button class="level-btn" data-dial="pressure" data-value="3">High</button>
        </div>
        <div class="dial-display">
          <canvas class="dial-canvas" id="dialPressure" width="220" height="120"></canvas>
        </div>
        <div class="value-display">
          <span class="value-number pressure-color" id="valPressure">0</span>
          <span class="value-denom">/3</span>
        </div>
      </div>

      <!-- FRICTION -->
      <div class="dial-card" data-dial="friction" data-index="1">
        <div class="card-header">
          <span class="card-label friction-color">FRICTION</span>
          <span class="card-prev friction-color-muted" id="prevFriction">—</span>
        </div>
        <div class="level-buttons">
          <button class="level-btn active" data-dial="friction" data-value="0">Nom</button>
          <button class="level-btn" data-dial="friction" data-value="1">Low</button>
          <button class="level-btn" data-dial="friction" data-value="2">Med</button>
          <button class="level-btn" data-dial="friction" data-value="3">High</button>
        </div>
        <div class="dial-display">
          <canvas class="dial-canvas" id="dialFriction" width="220" height="120"></canvas>
        </div>
        <div class="value-display">
          <span class="value-number friction-color" id="valFriction">0</span>
          <span class="value-denom">/3</span>
        </div>
      </div>

      <!-- ENERGY -->
      <div class="dial-card" data-dial="energy" data-index="2">
        <div class="card-header">
          <span class="card-label energy-color">ENERGY</span>
          <span class="card-prev energy-color-muted" id="prevEnergy">—</span>
        </div>
        <div class="level-buttons">
          <button class="level-btn active" data-dial="energy" data-value="0">Nom</button>
          <button class="level-btn" data-dial="energy" data-value="1">Low</button>
          <button class="level-btn" data-dial="energy" data-value="2">Med</button>
          <button class="level-btn" data-dial="energy" data-value="3">High</button>
        </div>
        <div class="dial-display">
          <canvas class="dial-canvas" id="dialEnergy" width="220" height="120"></canvas>
        </div>
        <div class="value-display">
          <span class="value-number energy-color" id="valEnergy">0</span>
          <span class="value-denom">/3</span>
        </div>
        <!-- Note + Save on last card (mobile) -->
        <div class="note-section mobile-last-only">
          <textarea class="note-input" id="noteInputMobile" placeholder="What's going on right now…" rows="2"></textarea>
          <button class="save-btn" id="saveBtnMobile">Save Entry</button>
        </div>
      </div>

    </main>

    <!-- Dot indicators (mobile) -->
    <div class="dot-indicators" id="dotIndicators">
      <span class="dot active" data-index="0"></span>
      <span class="dot" data-index="1"></span>
      <span class="dot" data-index="2"></span>
    </div>

    <!-- Desktop bottom bar -->
    <footer class="bottom-bar desktop-only" id="bottomBar">
      <div class="note-section">
        <label class="note-label">Note (optional)</label>
        <textarea class="note-input" id="noteInputDesktop" placeholder="What's going on right now…" rows="2"></textarea>
      </div>
      <div class="bottom-actions">
        <span class="timestamp" id="timestamp"></span>
        <button class="save-btn" id="saveBtnDesktop">Save Entry</button>
        <a href="/dials/trends.php" class="trends-link">View Trends →</a>
      </div>
    </footer>

    <div class="toast" id="toast"></div>

  </div>

  <script src="/dials/assets/dials.js"></script>
  <script src="/dials/assets/app.js"></script>
</body>
</html>
