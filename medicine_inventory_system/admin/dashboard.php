<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$pageTitle = 'Dashboard';
$pdo = db();

$stats = [
  'medicines'  => (int)$pdo->query("SELECT COUNT(*) FROM medicines WHERE is_active=1")->fetchColumn(),
  'categories' => (int)$pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn(),
  'suppliers'  => (int)$pdo->query("SELECT COUNT(*) FROM suppliers WHERE is_active=1")->fetchColumn(),
];
$stats['total_stock'] = (int)$pdo->query("SELECT COALESCE(SUM(quantity_available),0) FROM medicine_batches WHERE status='active' AND expiry_date>=CURDATE()")->fetchColumn();

$lowStmt = $pdo->query("
  SELECT m.id, m.medicine_name, COALESCE(SUM(b.quantity_available),0) AS qty, m.min_stock_level
  FROM medicines m
  LEFT JOIN medicine_batches b ON b.medicine_id=m.id AND b.status='active' AND b.expiry_date>=CURDATE()
  WHERE m.is_active=1
  GROUP BY m.id
  HAVING qty <= m.min_stock_level
");
$lowRows = $lowStmt->fetchAll();
$stats['low_stock'] = count($lowRows);
$stats['out_of_stock'] = count(array_filter($lowRows, fn($r) => (int)$r['qty'] === 0));

$stats['expired']     = (int)$pdo->query("SELECT COUNT(*) FROM medicine_batches WHERE expiry_date < CURDATE() AND quantity_available>0")->fetchColumn();
$stats['near_expiry'] = (int)$pdo->query("SELECT COUNT(*) FROM medicine_batches WHERE expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 90 DAY) AND quantity_available>0")->fetchColumn();
$stats['today_in']    = (int)$pdo->query("SELECT COUNT(*) FROM stock_in WHERE received_date = CURDATE()")->fetchColumn();
$stats['today_out']   = (int)$pdo->query("SELECT COUNT(*) FROM stock_out WHERE released_date = CURDATE()")->fetchColumn();

// Charts
$catData = $pdo->query("
  SELECT c.category_name, COALESCE(SUM(b.quantity_available),0) AS total
  FROM categories c
  LEFT JOIN medicines m ON m.category_id=c.id
  LEFT JOIN medicine_batches b ON b.medicine_id=m.id AND b.status='active'
  GROUP BY c.id ORDER BY total DESC
")->fetchAll();

$months = [];
for ($i = 5; $i >= 0; $i--) $months[] = date('Y-m', strtotime("-$i months"));
$inSeries = []; $outSeries = [];
foreach ($months as $m) {
    $st = $pdo->prepare("SELECT COALESCE(SUM(quantity),0) FROM inventory_transactions WHERE transaction_type='stock_in' AND DATE_FORMAT(created_at,'%Y-%m')=?");
    $st->execute([$m]); $inSeries[] = (int)$st->fetchColumn();
    $st = $pdo->prepare("SELECT COALESCE(SUM(quantity),0) FROM inventory_transactions WHERE transaction_type='stock_out' AND DATE_FORMAT(created_at,'%Y-%m')=?");
    $st->execute([$m]); $outSeries[] = (int)$st->fetchColumn();
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>

<div class="lg:pl-64 min-h-screen">
<header class="h-16 bg-white border-b border-slate-200 flex items-center px-4 lg:px-6 gap-3 sticky top-0 z-10">
  <button id="menuBtn" class="lg:hidden p-2 rounded-lg hover:bg-slate-100">
    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
  </button>
  <h1 class="text-lg font-semibold">Dashboard</h1>
</header>
<main class="p-4 lg:p-6 space-y-6">

<div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">
  <?php
  $cards = [
    ['Total Medicines',  $stats['medicines'],  '💊', 'bg-blue-50 text-blue-700'],
    ['Available Stock',  number_format($stats['total_stock']), '📦', 'bg-indigo-50 text-indigo-700'],
    ['Low Stock',        $stats['low_stock'],  '⚠️', 'bg-yellow-50 text-yellow-700'],
    ['Out of Stock',     $stats['out_of_stock'],'🚫','bg-red-50 text-red-700'],
    ['Expired',          $stats['expired'],    '⏰', 'bg-rose-50 text-rose-700'],
  ];
  foreach ($cards as [$l,$v,$i,$c]): ?>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
      <div class="flex items-center justify-between">
        <span class="text-sm text-slate-500"><?= e($l) ?></span>
        <span class="w-8 h-8 rounded-lg flex items-center justify-center <?= $c ?>"><?= $i ?></span>
      </div>
      <div class="mt-2 text-2xl font-bold"><?= e((string)$v) ?></div>
    </div>
  <?php endforeach; ?>
</div>

<div class="grid grid-cols-2 md:grid-cols-4 gap-4">
  <div class="bg-white rounded-xl border p-4"><div class="text-sm text-slate-500">Categories</div><div class="text-xl font-bold mt-1"><?= $stats['categories'] ?></div></div>
  <div class="bg-white rounded-xl border p-4"><div class="text-sm text-slate-500">Suppliers</div><div class="text-xl font-bold mt-1"><?= $stats['suppliers'] ?></div></div>
  <div class="bg-white rounded-xl border p-4"><div class="text-sm text-slate-500">Near Expiry (90d)</div><div class="text-xl font-bold mt-1 text-orange-600"><?= $stats['near_expiry'] ?></div></div>
  <div class="bg-white rounded-xl border p-4"><div class="text-sm text-slate-500">Today In / Out</div><div class="text-xl font-bold mt-1"><?= $stats['today_in'] ?> / <?= $stats['today_out'] ?></div></div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
  <div class="bg-white rounded-xl border p-4">
    <h3 class="font-semibold mb-3">Monthly Stock Activity</h3>
    <canvas id="activityChart" height="240"></canvas>
  </div>
  <div class="bg-white rounded-xl border p-4">
    <h3 class="font-semibold mb-3">Inventory by Category</h3>
    <canvas id="catChart" height="240"></canvas>
  </div>
</div>

<div class="bg-white rounded-xl border">
  <div class="p-4 border-b flex items-center justify-between">
    <h3 class="font-semibold">Low Stock Overview</h3>
    <a href="<?= base_url('inventory/low_stock.php') ?>" class="text-sm text-brand-700 hover:underline">View all →</a>
  </div>
  <div class="overflow-x-auto">
    <table class="w-full text-sm">
      <thead class="bg-slate-50 text-slate-500"><tr>
        <th class="text-left px-4 py-2">Medicine</th><th class="text-right px-4 py-2">Stock</th><th class="text-right px-4 py-2">Min</th>
      </tr></thead>
      <tbody>
      <?php if (!$lowRows): ?><tr><td colspan="3" class="text-center p-6 text-slate-400">All medicines above minimum stock.</td></tr><?php endif; ?>
      <?php foreach (array_slice($lowRows,0,8) as $r): ?>
        <tr class="border-t">
          <td class="px-4 py-2"><?= e($r['medicine_name']) ?></td>
          <td class="px-4 py-2 text-right font-medium <?= (int)$r['qty']===0?'text-red-600':'text-yellow-700' ?>"><?= (int)$r['qty'] ?></td>
          <td class="px-4 py-2 text-right text-slate-500"><?= (int)$r['min_stock_level'] ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

</main>
</div>

<script>
const activityChart = new Chart(document.getElementById('activityChart'), {
  type:'bar',
  data:{ labels: <?= json_encode(array_map(fn($m)=>date('M Y', strtotime($m.'-01')), $months)) ?>,
    datasets:[
      { label:'Stock-In', data: <?= json_encode($inSeries) ?>, backgroundColor:'#2563eb', borderRadius:6 },
      { label:'Stock-Out', data: <?= json_encode($outSeries) ?>, backgroundColor:'#f59e0b', borderRadius:6 },
    ]},
  options:{ responsive:true, plugins:{ legend:{ position:'bottom' } }, scales:{ y:{ beginAtZero:true } } }
});
const catChart = new Chart(document.getElementById('catChart'), {
  type:'doughnut',
  data:{ labels: <?= json_encode(array_column($catData,'category_name')) ?>,
    datasets:[{ data: <?= json_encode(array_map('intval', array_column($catData,'total'))) ?>,
      backgroundColor:['#2563eb','#60a5fa','#818cf8','#a78bfa','#f472b6','#fbbf24','#34d399','#f87171'] }] },
  options:{ responsive:true, plugins:{ legend:{ position:'bottom' } } }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>