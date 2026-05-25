<?php
// ============================================================
// Dial System — trends.php
// Phase 3: History & Trends screen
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
  <title>Dial System — Trends</title>
  <link rel="stylesheet" href="/dials/assets/style.css">
  <link rel="stylesheet" href="/dials/assets/trends.css">
  <link rel="manifest" href="/dials/manifest.json">
</head>
<body>
  <div id="app">

    <header class="app-header">
      <div class="header-left">
        <a href="/dials/app.php" class="back-link">&#8592; Log Entry</a>
        <span class="app-title">TRENDS</span>
      </div>
      <div class="header-right">
        <a href="/dials/logout.php" class="logout-link" title="Sign out">&#x2192; out</a>
      </div>
    </header>

    <main class="trends-main">

      <!-- ── TODAY ─────────────────────────────────────── -->
      <section class="trends-section">
        <h2 class="section-title">Today</h2>
        <div id="todayContent">
          <div class="loading-row">Loading…</div>
        </div>
      </section>

      <!-- ── WEEKLY SUMMARY ─────────────────────────────── -->
      <section class="trends-section">
        <h2 class="section-title">This Week vs Last Week</h2>
        <div id="weeklyContent">
          <div class="loading-row">Loading…</div>
        </div>
      </section>

      <!-- ── 30-DAY CHART ───────────────────────────────── -->
      <section class="trends-section">
        <div class="section-title-row">
          <h2 class="section-title">30-Day Averages</h2>
          <div class="legend">
            <span class="legend-dot" style="background:var(--blue)"></span><span>Pressure</span>
            <span class="legend-dot" style="background:var(--orange)"></span><span>Friction</span>
            <span class="legend-dot" style="background:var(--green)"></span><span>Energy</span>
          </div>
        </div>
        <div class="chart-wrap">
          <canvas id="trendChart"></canvas>
          <div id="trendEmpty" class="chart-empty" style="display:none">Not enough data yet — keep logging!</div>
        </div>
      </section>

      <!-- ── CORRELATION ───────────────────────────────── -->
      <section class="trends-section">
        <div class="section-title-row">
          <h2 class="section-title">Correlation</h2>
          <div class="legend">
            <span class="legend-dot" style="background:var(--blue)"></span><span>Pressure</span>
            <span class="legend-dot" style="background:var(--orange)"></span><span>Friction</span>
            <span class="legend-dot" style="background:var(--green)"></span><span>Energy</span>
          </div>
        </div>
        <div class="chart-wrap">
          <canvas id="correlationChart"></canvas>
          <div id="correlationEmpty" class="chart-empty" style="display:none">Not enough data yet — keep logging!</div>
        </div>
        <p class="chart-note">How Pressure, Friction, and Energy track against each other over time. Each point is one day's average.</p>
      </section>

    </main>

    <footer class="trends-footer">
      <a href="/dials/export.php" class="export-link">Download CSV ↓</a>
    </footer>

  </div><!-- #app -->

  <script src="/dials/assets/trends.js"></script>
</body>
</html>
