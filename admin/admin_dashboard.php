<?php
// ============================================================================
// admin_dashboard.php - BorneoKraf Admin Dashboard & Live Analytics Overview
// ============================================================================

// // Guard: Enforce active Admin session, load $pdo, and prepare CSRF token
require_once __DIR__ . '/admin_guard.php';
$admin = require_admin($pdo);

// // Query: Load categories for category filter dropdown
$categories = $pdo->query('
    SELECT category_id, category_name
    FROM categories
    ORDER BY category_name ASC
')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Dashboard — BorneoKraf</title>
  <link rel="stylesheet" href="css/style.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
  <!-- // Top Banner -->
  <div class="announcement" role="region" aria-label="Announcement">
    <p class="announcement-content">
      <span class="announcement-symbol" aria-hidden="true">&#10022;</span>
      BORNEOKRAF ADMIN WORKSPACE &middot; LIVE STOREFRONT ANALYTICS &amp; INVENTORY
      <span class="announcement-symbol" aria-hidden="true">&#10022;</span>
    </p>
  </div>

  <!-- // Header & Main Admin Navigation (Admin Pages Only) -->
  <header class="site-header">
    <div class="header-inner">
      <a class="brand" href="admin_dashboard.php">
        <span class="brand-mark" aria-hidden="true">B<span>&middot;</span></span>
        <span class="brand-name">Borneo<span>Kraf</span></span>
      </a>

      <nav class="primary-nav" aria-label="Admin navigation">
        <a class="nav-link active" href="admin_dashboard.php">Dashboard</a>
        <a class="nav-link" href="admin_products.php">Products &amp; Stock</a>
        <a class="nav-link" href="admin_orders.php">Orders</a>
        <a class="nav-link" href="admin_users.php">Members</a>
        <a class="nav-link" href="logout.php">Log Out</a>
      </nav>

      <div class="header-actions">
        <span class="header-note">ADMIN <span>&bull; <?= e_admin($admin['full_name']) ?></span></span>
      </div>
    </div>
  </header>

  <main class="section-wrap admin-main">
    <!-- // Page Heading & Sub-navigation -->
    <div class="admin-header-bar">
      <div class="admin-title-group">
        <p class="eyebrow eyebrow-dark"><span class="eyebrow-line"></span>ADMINISTRATION &amp; INSIGHTS</p>
        <h1>Storefront <em>Analytics</em></h1>
        <p class="admin-subtitle">Signed in as <?= e_admin($admin['full_name']) ?> (<?= e_admin($admin['email']) ?>)</p>
      </div>

      <nav class="admin-nav-pills" aria-label="Quick admin navigation">
        <a class="admin-nav-link is-active" href="admin_dashboard.php">Dashboard</a>
        <a class="admin-nav-link" href="admin_products.php">Products &amp; Stock</a>
        <a class="admin-nav-link" href="admin_orders.php">Orders</a>
        <a class="admin-nav-link" href="admin_users.php">Members</a>
      </nav>
    </div>

    <!-- // Analytics Filter Form (Date Range, Category, Order Status) -->
    <form id="analytics-filter-form" class="admin-panel admin-filter-panel">
      <label class="admin-field">
        <span>Start Date</span>
        <input type="date" id="filter-start-date" name="start_date">
      </label>

      <label class="admin-field">
        <span>End Date</span>
        <input type="date" id="filter-end-date" name="end_date">
      </label>

      <label class="admin-field">
        <span>Category</span>
        <select id="filter-category" name="category_id">
          <option value="">All Categories</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= (int) $cat['category_id'] ?>">
              <?= e_admin($cat['category_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>

      <label class="admin-field">
        <span>Order Status</span>
        <select id="filter-order-status" name="order_status">
          <option value="">Active / Paid Orders</option>
          <option value="pending_payment">Pending Payment</option>
          <option value="confirmed">Confirmed</option>
          <option value="processing">Processing</option>
          <option value="completed">Completed</option>
          <option value="cancelled">Cancelled</option>
          <option value="failed">Failed</option>
        </select>
      </label>

      <div class="admin-actions">
        <button type="submit" class="button button-dark">Apply Filters</button>
        <button type="button" id="reset-filters-btn" class="button button-light">Reset</button>
      </div>
    </form>

    <!-- // Live Status Indicator -->
    <div class="admin-status-line">
      <p id="dashboard-status" role="status" aria-live="polite" style="margin:0;">Loading live analytics...</p>
      <span>Threshold: Low stock &le; 10 units</span>
    </div>

    <!-- // KPI Summary Cards -->
    <section class="admin-kpi-grid" aria-label="Key metrics">
      <div class="admin-kpi-card"><div class="admin-kpi-label">Total Sales (RM)</div><div class="admin-kpi-value" id="kpi-total-sales">0.00</div></div>
      <div class="admin-kpi-card"><div class="admin-kpi-label">Transactions</div><div class="admin-kpi-value" id="kpi-total-transactions">0</div></div>
      <div class="admin-kpi-card"><div class="admin-kpi-label">Avg. Order (RM)</div><div class="admin-kpi-value" id="kpi-avg-order">0.00</div></div>
      <div class="admin-kpi-card"><div class="admin-kpi-label">Members</div><div class="admin-kpi-value" id="kpi-total-members">0</div></div>
      <div class="admin-kpi-card"><div class="admin-kpi-label">Products</div><div class="admin-kpi-value" id="kpi-total-products">0</div></div>
      <div class="admin-kpi-card"><div class="admin-kpi-label">Low Stock (&le; 10)</div><div class="admin-kpi-value" id="kpi-low-stock">0</div></div>
    </section>

    <!-- // Chart.js Visualizations (3 Charts) -->
    <section class="admin-charts-grid" aria-label="Analytics charts">
      <div class="admin-panel admin-chart-card"><h2>Sales Over Time (RM)</h2><canvas id="chart-sales-over-time"></canvas></div>
      <div class="admin-panel admin-chart-card"><h2>Sales by Category (RM)</h2><canvas id="chart-sales-by-category"></canvas></div>
      <div class="admin-panel admin-chart-card"><h2>Orders by Status</h2><canvas id="chart-orders-by-status"></canvas></div>
    </section>

    <!-- // Low-Stock Products Table -->
    <section class="admin-panel" aria-label="Low stock products">
      <h2>Low-Stock Products (&le; 10 units)</h2>
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr>
              <th>Product</th>
              <th>Category</th>
              <th>Price (RM)</th>
              <th>Stock</th>
              <th>Availability</th>
            </tr>
          </thead>
          <tbody id="low-stock-tbody">
            <tr><td colspan="5">Loading...</td></tr>
          </tbody>
        </table>
      </div>
    </section>
  </main>

  <!-- // Footer -->
  <footer class="site-footer">
    <a class="brand footer-brand" href="admin_dashboard.php">
      <span class="brand-mark" aria-hidden="true">B</span></span>
      <span class="brand-name">Borneo<span>Kraf</span></span>
    </a>
    <p>Handcrafted heritage from Borneo, curated for everyday living.</p>
    <span>BorneoKraf Admin Dashboard</span>
  </footer>

  <script>
    // // Encapsulate dashboard state, Chart.js instances, and AJAX Fetch logic
    (function () {
      const form = document.getElementById('analytics-filter-form');
      const resetBtn = document.getElementById('reset-filters-btn');
      const statusEl = document.getElementById('dashboard-status');
      const lowStockTbody = document.getElementById('low-stock-tbody');

      // // Keep chart references so re-renders destroy old instances cleanly
      let salesOverTimeChart = null;
      let salesByCategoryChart = null;
      let ordersByStatusChart = null;

      // // Check current theme mode on <html>
      function isDarkMode() {
        return document.documentElement.getAttribute('data-theme') === 'dark';
      }

      // // Return theme-matched colors for Chart.js canvases
      function getChartPalette() {
        const dark = isDarkMode();
        return {
          ink: dark ? '#f4f0e6' : '#282e25',
          muted: dark ? '#c7c9bd' : '#77786e',
          grid: dark ? 'rgba(244, 240, 230, 0.12)' : 'rgba(40, 46, 37, 0.08)',
          green: dark ? '#7ea384' : '#344638',
          greenFill: dark ? 'rgba(126, 163, 132, 0.22)' : 'rgba(52, 70, 56, 0.16)',
          rust: dark ? '#cf8e6c' : '#a65d3e',
          rustFill: dark ? 'rgba(207, 142, 108, 0.72)' : 'rgba(166, 93, 62, 0.78)',
          gold: '#d9bf94',
          goldFill: 'rgba(217, 191, 148, 0.72)'
        };
      }

      // // Helper to recreate Chart.js instance with consistent typography and axes
      function createOrUpdateChart(existingChart, canvasId, config) {
        if (existingChart) existingChart.destroy();
        const ctx = document.getElementById(canvasId).getContext('2d');
        const palette = getChartPalette();

        config.options = Object.assign({
          responsive: true,
          plugins: {
            legend: { labels: { color: palette.ink, font: { family: "'DM Sans', Arial, sans-serif", size: 11 } } }
          },
          scales: {
            x: { ticks: { color: palette.muted, font: { family: "'DM Sans', Arial, sans-serif", size: 10 } }, grid: { color: palette.grid } },
            y: { ticks: { color: palette.muted, font: { family: "'DM Sans', Arial, sans-serif", size: 10 } }, grid: { color: palette.grid } }
          }
        }, config.options || {});

        return new Chart(ctx, config);
      }

      // // Safely render low-stock table rows without HTML injection
      function renderLowStockRows(items) {
        lowStockTbody.innerHTML = '';
        if (!Array.isArray(items) || items.length === 0) {
          const tr = document.createElement('tr');
          const td = document.createElement('td');
          td.colSpan = 5;
          td.textContent = 'No low-stock products for the current filter.';
          tr.appendChild(td);
          lowStockTbody.appendChild(tr);
          return;
        }

        items.forEach((item) => {
          const tr = document.createElement('tr');
          const stockNum = Number(item.stock);

          const nameTd = document.createElement('td');
          nameTd.textContent = item.product_name;

          const catTd = document.createElement('td');
          catTd.textContent = item.category_name;

          const priceTd = document.createElement('td');
          priceTd.textContent = Number(item.price).toFixed(2);

          const stockTd = document.createElement('td');
          const pill = document.createElement('span');
          pill.className = 'stock-pill' + (stockNum <= 3 ? ' is-critical' : '');
          pill.textContent = String(stockNum);
          stockTd.appendChild(pill);

          const availTd = document.createElement('td');
          availTd.textContent = item.availability;

          tr.append(nameTd, catTd, priceTd, stockTd, availTd);
          lowStockTbody.appendChild(tr);
        });
      }

      // // AJAX Fetch: Request JSON from api/admin_analytics.php and update DOM without reload
      async function loadDashboardAnalytics() {
        const params = new URLSearchParams();
        const startDate = document.getElementById('filter-start-date').value;
        const endDate = document.getElementById('filter-end-date').value;
        const categoryId = document.getElementById('filter-category').value;
        const orderStatus = document.getElementById('filter-order-status').value;

        if (startDate) params.set('start_date', startDate);
        if (endDate) params.set('end_date', endDate);
        if (categoryId) params.set('category_id', categoryId);
        if (orderStatus) params.set('order_status', orderStatus);

        statusEl.textContent = 'Updating live metrics...';

        try {
          const qs = params.toString();
          const response = await fetch('api/admin_analytics.php' + (qs ? '?' + qs : ''), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
          });
          const data = await response.json();

          if (!response.ok || !data.ok) {
            throw new Error(data.error || 'Unable to load analytics.');
          }

          // // Update KPI cards
          document.getElementById('kpi-total-sales').textContent = data.kpis.total_sales;
          document.getElementById('kpi-total-transactions').textContent = data.kpis.total_transactions;
          document.getElementById('kpi-avg-order').textContent = data.kpis.average_order_value;
          document.getElementById('kpi-total-members').textContent = data.kpis.total_members;
          document.getElementById('kpi-total-products').textContent = data.kpis.total_products;
          document.getElementById('kpi-low-stock').textContent = data.kpis.low_stock_count;

          const palette = getChartPalette();

          // // Chart 1: Sales Over Time
          const overTimeLabels = data.charts.sales_over_time.map((r) => r.sale_date);
          const overTimeValues = data.charts.sales_over_time.map((r) => Number(r.daily_sales));
          salesOverTimeChart = createOrUpdateChart(salesOverTimeChart, 'chart-sales-over-time', {
            type: 'line',
            data: {
              labels: overTimeLabels.length ? overTimeLabels : ['No Data'],
              datasets: [{
                label: 'Sales (RM)',
                data: overTimeValues.length ? overTimeValues : [0],
                borderColor: palette.green,
                backgroundColor: palette.greenFill,
                fill: true,
                borderWidth: 2,
                tension: 0.25
              }]
            }
          });

          // // Chart 2: Sales by Category
          const catLabels = data.charts.sales_by_category.map((r) => r.category_name);
          const catValues = data.charts.sales_by_category.map((r) => Number(r.category_sales));
          salesByCategoryChart = createOrUpdateChart(salesByCategoryChart, 'chart-sales-by-category', {
            type: 'bar',
            data: {
              labels: catLabels,
              datasets: [{
                label: 'Sales (RM)',
                data: catValues,
                backgroundColor: palette.rustFill,
                borderColor: palette.rust,
                borderWidth: 1
              }]
            }
          });

          // // Chart 3: Orders by Status
          const statusLabels = data.charts.orders_by_status.map((r) => r.order_status);
          const statusValues = data.charts.orders_by_status.map((r) => Number(r.status_count));
          ordersByStatusChart = createOrUpdateChart(ordersByStatusChart, 'chart-orders-by-status', {
            type: 'bar',
            data: {
              labels: statusLabels.length ? statusLabels : ['No Orders'],
              datasets: [{
                label: 'Orders',
                data: statusValues.length ? statusValues : [0],
                backgroundColor: palette.goldFill,
                borderColor: palette.gold,
                borderWidth: 1
              }]
            }
          });

          // // Update low-stock table and status text
          renderLowStockRows(data.low_stock_products);
          statusEl.textContent = 'Live analytics updated without page reload.';
        } catch (err) {
          statusEl.textContent = err.message || 'Error loading dashboard analytics.';
        }
      }

      // // Apply filters on submit
      form.addEventListener('submit', (e) => {
        e.preventDefault();
        loadDashboardAnalytics();
      });

      // // Reset filters on click
      resetBtn.addEventListener('click', () => {
        form.reset();
        loadDashboardAnalytics();
      });

      // // Initial load on page ready
      loadDashboardAnalytics();
    })();
  </script>
</body>
</html>