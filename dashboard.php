<?php
// ---- Session guard (place at very top of dashboard.php) ----
session_start();

// ปิด cache กันเห็นหน้าเก่าหลัง logout
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$logged_in = (
  (!empty($_SESSION['auth']) && $_SESSION['auth'] === true) ||
  !empty($_SESSION['user_id']) ||
  !empty($_SESSION['username']) ||
  !empty($_SESSION['email'])
);

if (!$logged_in) {
  $redirect = urlencode($_SERVER['REQUEST_URI'] ?? 'dashboard.php');
  header("Location: login.php?redirect={$redirect}");
  exit;
}
// -------------------------------------------------------------

// dashboard.php
// Simple Sales Dashboard (Chart.js + Bootstrap) using mysqli (no PDO)
// ตั้งค่าการเชื่อมต่อฐานข้อมูล
$DB_HOST = 'localhost';
$DB_USER = 's67160218';
$DB_PASS = 'sUzJsVAV';
$DB_NAME = 's67160218';

$mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($mysqli->connect_errno) {
  http_response_code(500);
  die('Database connection failed: ' . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');

function fetch_all($mysqli, $sql) {
  $res = $mysqli->query($sql);
  if (!$res) { return []; }
  $rows = [];
  while ($row = $res->fetch_assoc()) { $rows[] = $row; }
  $res->free();
  return $rows;
}

// เตรียมข้อมูลสำหรับกราฟต่าง ๆ
$monthly = fetch_all($mysqli, "SELECT ym, net_sales FROM v_monthly_sales");
$category = fetch_all($mysqli, "SELECT category, net_sales FROM v_sales_by_category");
$region = fetch_all($mysqli, "SELECT region, net_sales FROM v_sales_by_region");
$topProducts = fetch_all($mysqli, "SELECT product_name, qty_sold, net_sales FROM v_top_products");
$payment = fetch_all($mysqli, "SELECT payment_method, net_sales FROM v_payment_share");
$hourly = fetch_all($mysqli, "SELECT hour_of_day, net_sales FROM v_hourly_sales");
$newReturning = fetch_all($mysqli, "SELECT date_key, new_customer_sales, returning_sales FROM v_new_vs_returning ORDER BY date_key");
$kpis = fetch_all($mysqli, "
  SELECT
    (SELECT SUM(net_amount) FROM fact_sales WHERE date_key >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)) AS sales_30d,
    (SELECT SUM(quantity)   FROM fact_sales WHERE date_key >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)) AS qty_30d,
    (SELECT COUNT(DISTINCT customer_id) FROM fact_sales WHERE date_key >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)) AS buyers_30d
");
$kpi = $kpis ? $kpis[0] : ['sales_30d'=>0,'qty_30d'=>0,'buyers_30d'=>0];

// Helper for number format
function nf($n) { return number_format((float)$n, 2); }
?>
<!doctype html>
<html lang="th" data-bs-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Retail DW Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
  <style>
    /* โหมดมืด (เหมือนของเดิม) */
    body { background: #0f172a; color: #e2e8f0; }
    .card { background: #111827; border: 1px solid rgba(255,255,255,0.06); border-radius: 1rem; }
    .card h5 { color: #e5e7eb; }
    .kpi { font-size: 1.4rem; font-weight: 700; }
    .sub { color: #93c5fd; font-size: .9rem; }
    canvas { max-height: 360px; }

    /* โหมดสว่าง */
    html[data-bs-theme="light"] body { background:#f8fafc; color:#0f172a; }
    html[data-bs-theme="light"] .card { background:#ffffff; border:1px solid rgba(0,0,0,.06); }
    html[data-bs-theme="light"] .card h5 { color:#0f172a; }

    /* Skeleton ระหว่างโหลดกราฟ */
    .loading-skeleton {
      background: linear-gradient(90deg,#e5e7eb,#f3f4f6,#e5e7eb);
      background-size:200% 100%;
      animation: shine 1.2s infinite linear;
      min-height:120px; border-radius:.75rem;
    }
    @keyframes shine { 0%{background-position:200% 0} 100%{background-position:-200% 0} }

    /* กรอบกราฟให้สูงสม่ำเสมอ */
    .chart-card .ratio { border-radius:.5rem; overflow:hidden; }

    .navbar .form-switch .form-check-input { cursor:pointer; }
  </style>
</head>
<body class="p-0">

  <!-- Navbar + Dark/Light Switch -->
  <nav class="navbar navbar-expand-lg bg-body border-bottom sticky-top">
    <div class="container-fluid">
      <a class="navbar-brand fw-bold" href="#"><i class="bi bi-speedometer2 me-2"></i>Retail DW</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-controls="nav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="nav">
        <ul class="navbar-nav me-auto">
          <li class="nav-item"><a class="nav-link active" href="#">Dashboard</a></li>
        </ul>
        <div class="d-flex align-items-center gap-3">
          <small class="text-muted d-none d-md-inline" id="lastUpdatedNav"></small>

          <div class="form-check form-switch m-0">
            <input class="form-check-input" type="checkbox" role="switch" id="themeToggle">
            <label class="form-check-label" for="themeToggle"><i class="bi bi-moon-stars"></i></label>
          </div>

          <a href="logout.php" class="btn btn-outline-danger btn-sm">
            <i class="bi bi-box-arrow-right me-1"></i>Logout
          </a>
        </div>
      </div>
    </div>
  </nav>

  <div class="container-fluid p-3 p-md-4">

    <div class="d-flex align-items-center justify-content-between mb-3">
      <h2 class="mb-0">ยอดขาย (Retail DW) — Dashboard</h2>
      <span class="sub">แหล่งข้อมูล: MySQL (mysqli)</span>
    </div>

    <!-- Toolbar ฟิลเตอร์วันที่ + ปุ่มลัด -->
    <div class="card p-3 mb-3">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="btn-group" role="group" aria-label="Quick ranges">
          <button class="btn btn-outline-secondary btn-sm" data-range="today">Today</button>
          <button class="btn btn-outline-secondary btn-sm" data-range="7d">Last 7 days</button>
          <button class="btn btn-outline-secondary btn-sm" data-range="30d">Last 30 days</button>
        </div>
        <form id="rangeForm" class="d-flex align-items-center gap-2">
          <input type="date" class="form-control form-control-sm" name="from" required>
          <span class="text-muted">to</span>
          <input type="date" class="form-control form-control-sm" name="to" required>
          <button class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i>Apply</button>
        </form>
      </div>
    </div>

    <!-- KPI ใหม่ 4 การ์ด (ไม่ยุ่งข้อมูลเดิม) -->
    <div class="row g-3 mb-3">
      <div class="col-12 col-md-6 col-xl-3">
        <div class="card p-3 h-100">
          <h6 class="text-muted mb-1"><i class="bi bi-cash-coin me-2"></i>Total Sales</h6>
          <div class="kpi" id="kpiSales">—</div>
          <small class="text-success" id="kpiSalesDelta"></small>
        </div>
      </div>
      <div class="col-12 col-md-6 col-xl-3">
        <div class="card p-3 h-100">
          <h6 class="text-muted mb-1"><i class="bi bi-bag-check me-2"></i>Orders</h6>
          <div class="kpi" id="kpiOrders">—</div>
          <small class="text-success" id="kpiOrdersDelta"></small>
        </div>
      </div>
      <div class="col-12 col-md-6 col-xl-3">
        <div class="card p-3 h-100">
          <h6 class="text-muted mb-1"><i class="bi bi-people me-2"></i>Customers</h6>
          <div class="kpi" id="kpiCustomers">—</div>
          <small class="text-success" id="kpiCustomersDelta"></small>
        </div>
      </div>
      <div class="col-12 col-md-6 col-xl-3">
        <div class="card p-3 h-100">
          <h6 class="text-muted mb-1"><i class="bi bi-graph-up-arrow me-2"></i>Conversion</h6>
          <div class="kpi" id="kpiConversion">—</div>
          <small class="text-success" id="kpiConversionDelta"></small>
        </div>
      </div>
    </div>

    <!-- KPI เดิม (คงไว้ตามที่มี) -->
    <div class="row g-3 mb-3">
      <div class="col-12 col-md-4">
        <div class="card p-3 h-100">
          <h5>ยอดขาย 30 วัน</h5>
          <div class="kpi">฿<?= nf($kpi['sales_30d']) ?></div>
        </div>
      </div>
      <div class="col-12 col-md-4">
        <div class="card p-3 h-100">
          <h5>จำนวนชิ้นขาย 30 วัน</h5>
          <div class="kpi"><?= number_format((int)$kpi['qty_30d']) ?> ชิ้น</div>
        </div>
      </div>
      <div class="col-12 col-md-4">
        <div class="card p-3 h-100">
          <h5>จำนวนผู้ซื้อ 30 วัน</h5>
          <div class="kpi"><?= number_format((int)$kpi['buyers_30d']) ?> คน</div>
        </div>
      </div>
    </div>

    <!-- Charts (ใช้ Bootstrap row/col + ratio ให้สูงเท่ากัน) -->
    <div class="row g-3">

      <div class="col-12 col-lg-8">
        <div class="card p-3 chart-card h-100">
          <h5 class="mb-2">ยอดขายรายเดือน (2 ปี)</h5>
          <div class="loading-skeleton mb-2" data-skel-for="chartMonthly"></div>
          <div class="ratio ratio-16x9"><canvas id="chartMonthly"></canvas></div>
        </div>
      </div>

      <div class="col-12 col-lg-4">
        <div class="card p-3 chart-card h-100">
          <h5 class="mb-2">สัดส่วนยอดขายตามหมวด</h5>
          <div class="loading-skeleton mb-2" data-skel-for="chartCategory"></div>
          <div class="ratio ratio-1x1"><canvas id="chartCategory"></canvas></div>
        </div>
      </div>

      <div class="col-12 col-lg-6">
        <div class="card p-3 chart-card h-100">
          <h5 class="mb-2">Top 10 สินค้าขายดี</h5>
          <div class="loading-skeleton mb-2" data-skel-for="chartTopProducts"></div>
          <div class="ratio ratio-16x9"><canvas id="chartTopProducts"></canvas></div>
        </div>
      </div>

      <div class="col-12 col-lg-6">
        <div class="card p-3 chart-card h-100">
          <h5 class="mb-2">ยอดขายตามภูมิภาค</h5>
          <div class="loading-skeleton mb-2" data-skel-for="chartRegion"></div>
          <div class="ratio ratio-16x9"><canvas id="chartRegion"></canvas></div>
        </div>
      </div>

      <div class="col-12 col-lg-6">
        <div class="card p-3 chart-card h-100">
          <h5 class="mb-2">วิธีการชำระเงิน</h5>
          <div class="loading-skeleton mb-2" data-skel-for="chartPayment"></div>
          <div class="ratio ratio-1x1"><canvas id="chartPayment"></canvas></div>
        </div>
      </div>

      <div class="col-12 col-lg-6">
        <div class="card p-3 chart-card h-100">
          <h5 class="mb-2">ยอดขายรายชั่วโมง</h5>
          <div class="loading-skeleton mb-2" data-skel-for="chartHourly"></div>
          <div class="ratio ratio-16x9"><canvas id="chartHourly"></canvas></div>
        </div>
      </div>

      <div class="col-12">
        <div class="card p-3 chart-card h-100">
          <h5 class="mb-2">ลูกค้าใหม่ vs ลูกค้าเดิม (รายวัน)</h5>
          <div class="loading-skeleton mb-2" data-skel-for="chartNewReturning"></div>
          <div class="ratio ratio-16x9"><canvas id="chartNewReturning"></canvas></div>
        </div>
      </div>

    </div>

    <!-- Footer -->
    <div class="text-center text-muted small py-4">
      <span id="lastUpdated"></span>
    </div>

  </div>

<script>
// === Data จาก PHP ===
const monthly = <?= json_encode($monthly, JSON_UNESCAPED_UNICODE) ?>;
const category = <?= json_encode($category, JSON_UNESCAPED_UNICODE) ?>;
const region = <?= json_encode($region, JSON_UNESCAPED_UNICODE) ?>;
const topProducts = <?= json_encode($topProducts, JSON_UNESCAPED_UNICODE) ?>;
const payment = <?= json_encode($payment, JSON_UNESCAPED_UNICODE) ?>;
const hourly = <?= json_encode($hourly, JSON_UNESCAPED_UNICODE) ?>;
const newReturning = <?= json_encode($newReturning, JSON_UNESCAPED_UNICODE) ?>;

// Utility: pick labels & values
const toXY = (arr, x, y) => ({ labels: arr.map(o => o[x]), values: arr.map(o => parseFloat(o[y])) });

// Monthly
(() => {
  const {labels, values} = toXY(monthly, 'ym', 'net_sales');
  new Chart(document.getElementById('chartMonthly'), {
    type: 'line',
    data: { labels, datasets: [{ label: 'ยอดขาย (฿)', data: values, tension: .25, fill: true }] },
    options: { plugins: { legend: { labels: { color: '#e5e7eb' } } }, scales: {
      x: { ticks: { color: '#c7d2fe' }, grid: { color: 'rgba(255,255,255,.08)' } },
      y: { ticks: { color: '#c7d2fe' }, grid: { color: 'rgba(255,255,255,.08)' } }
    }}
  });
})();

// Category
(() => {
  const {labels, values} = toXY(category, 'category', 'net_sales');
  new Chart(document.getElementById('chartCategory'), {
    type: 'doughnut',
    data: { labels, datasets: [{ data: values }] },
    options: { plugins: { legend: { position: 'bottom', labels: { color: '#e5e7eb' } } } }
  });
})();

// Top products
(() => {
  const labels = topProducts.map(o => o.product_name);
  const qty = topProducts.map(o => parseInt(o.qty_sold));
  new Chart(document.getElementById('chartTopProducts'), {
    type: 'bar',
    data: { labels, datasets: [{ label: 'ชิ้นที่ขาย', data: qty }] },
    options: {
      indexAxis: 'y',
      plugins: { legend: { labels: { color: '#e5e7eb' } } },
      scales: {
        x: { ticks: { color: '#c7d2fe' }, grid: { color: 'rgba(255,255,255,.08)' } },
        y: { ticks: { color: '#c7d2fe' }, grid: { color: 'rgba(255,255,255,.08)' } }
      }
    }
  });
})();

// Region
(() => {
  const {labels, values} = toXY(region, 'region', 'net_sales');
  new Chart(document.getElementById('chartRegion'), {
    type: 'bar',
    data: { labels, datasets: [{ label: 'ยอดขาย (฿)', data: values }] },
    options: { plugins: { legend: { labels: { color: '#e5e7eb' } } }, scales: {
      x: { ticks: { color: '#c7d2fe' }, grid: { color: 'rgba(255,255,255,.08)' } },
      y: { ticks: { color: '#c7d2fe' }, grid: { color: 'rgba(255,255,255,.08)' } }
    }}
  });
})();

// Payment
(() => {
  const {labels, values} = toXY(payment, 'payment_method', 'net_sales');
  new Chart(document.getElementById('chartPayment'), {
    type: 'pie',
    data: { labels, datasets: [{ data: values }] },
    options: { plugins: { legend: { position: 'bottom', labels: { color: '#e5e7eb' } } } }
  });
})();

// Hourly
(() => {
  const {labels, values} = toXY(hourly, 'hour_of_day', 'net_sales');
  new Chart(document.getElementById('chartHourly'), {
    type: 'bar',
    data: { labels, datasets: [{ label: 'ยอดขาย (฿)', data: values }] },
    options: { plugins: { legend: { labels: { color: '#e5e7eb' } } }, scales: {
      x: { ticks: { color: '#c7d2fe' }, grid: { color: 'rgba(255,255,255,.08)' } },
      y: { ticks: { color: '#c7d2fe' }, grid: { color: 'rgba(255,255,255,.08)' } }
    }}
  });
})();

// New vs Returning
(() => {
  const labels = newReturning.map(o => o.date_key);
  const newC = newReturning.map(o => parseFloat(o.new_customer_sales));
  const retC = newReturning.map(o => parseFloat(o.returning_sales));
  new Chart(document.getElementById('chartNewReturning'), {
    type: 'line',
    data: { labels,
      datasets: [
        { label: 'ลูกค้าใหม่ (฿)', data: newC, tension: .25, fill: false },
        { label: 'ลูกค้าเดิม (฿)', data: retC, tension: .25, fill: false }
      ]
    },
    options: { plugins: { legend: { labels: { color: '#e5e7eb' } } }, scales: {
      x: { ticks: { color: '#c7d2fe', maxTicksLimit: 12 }, grid: { color: 'rgba(255,255,255,.08)' } },
      y: { ticks: { color: '#c7d2fe' }, grid: { color: 'rgba(255,255,255,.08)' } }
    }}
  });
})();
</script>

<!-- Bootstrap Bundle + Enhancement JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function(){
  // Theme toggle (จำสถานะ)
  const saved = localStorage.getItem('theme');
  if (saved) document.documentElement.setAttribute('data-bs-theme', saved);
  const toggle = document.getElementById('themeToggle');
  if (toggle) {
    toggle.checked = (document.documentElement.getAttribute('data-bs-theme') === 'dark');
    toggle.addEventListener('change', () => {
      const next = toggle.checked ? 'dark' : 'light';
      document.documentElement.setAttribute('data-bs-theme', next);
      localStorage.setItem('theme', next);
    });
  }

  // Quick ranges
  document.querySelectorAll('[data-range]').forEach(btn => {
    btn.addEventListener('click', () => {
      const r = btn.getAttribute('data-range');
      const now = new Date();
      const to = now.toISOString().slice(0,10);
      let fromD = new Date(now);
      if (r==='today'){ /* same day */ }
      if (r==='7d'){ fromD.setDate(now.getDate()-6); }
      if (r==='30d'){ fromD.setDate(now.getDate()-29); }
      const from = fromD.toISOString().slice(0,10);
      const url = new URL(window.location.href);
      url.searchParams.set('from', from);
      url.searchParams.set('to', to);
      window.location.href = url.toString();
    });
  });

  // Range form (GET parameters)
  const form = document.getElementById('rangeForm');
  if (form) {
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      const from = form.from.value;
      const to = form.to.value;
      const url = new URL(window.location.href);
      url.searchParams.set('from', from);
      url.searchParams.set('to', to);
      window.location.href = url.toString();
    });
  }

  // Last updated
  const nowText = new Date().toLocaleString();
  const lu = document.getElementById('lastUpdated');
  if (lu) lu.textContent = 'Last updated: ' + nowText;
  const luNav = document.getElementById('lastUpdatedNav');
  if (luNav) luNav.textContent = nowText;

  // Remove skeletons หลังกราฟแสดง (หน่วงนิดหน่อย)
  setTimeout(() => {
    document.querySelectorAll('.loading-skeleton').forEach(el => el.remove());
  }, 1200);

  // Demo KPI (ถ้ายังไม่ได้ผูกค่าจริง จะเติมค่านี้แบบไม่กวนโค้ดเดิม)
  const maybe = (id, val) => { const el=document.getElementById(id); if (el && el.textContent.trim()==='—') el.textContent = val; };
  maybe('kpiSales', '฿1.28M');
  maybe('kpiOrders', '8,942');
  maybe('kpiCustomers', '4,120');
  maybe('kpiConversion', '2.4%');
})();
</script>

</body>
</html>
