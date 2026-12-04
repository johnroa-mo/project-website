<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$pdo = db(); $pageTitle = 'Reports';
$type = $_GET['type'] ?? 'inventory';
$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');

$reports = [
  'inventory'   => 'Complete Inventory',
  'stocks'      => 'Available Stocks',
  'low_stock'   => 'Low Stock',
  'out_stock'   => 'Out of Stock',
  'expired'     => 'Expired Batches',
  'near_expiry' => 'Near-Expiration',
  'stock_in'    => 'Stock-In History',
  'stock_out'   => 'Stock-Out History',
  'suppliers'   => 'Suppliers',
];
$rows = []; $headers = [];

switch ($type) {
  case 'inventory':
    $headers = ['Code','Name','Generic','Category','Form','Price','Stock','Min'];
    $rows = $pdo->query("SELECT m.medicine_code,m.medicine_name,m.generic_name,c.category_name,m.medicine_form,m.selling_price,
      COALESCE((SELECT SUM(quantity_available) FROM medicine_batches WHERE medicine_id=m.id AND status='active' AND expiry_date>=CURDATE()),0) AS stock,
      m.min_stock_level FROM medicines m LEFT JOIN categories c ON c.id=m.category_id WHERE m.is_active=1 ORDER BY m.medicine_name")->fetchAll(PDO::FETCH_NUM);
    break;
  case 'stocks':
    $headers = ['Code','Name','Batch','Expiry','Available'];
    $rows = $pdo->query("SELECT m.medicine_code,m.medicine_name,b.batch_number,b.expiry_date,b.quantity_available FROM medicine_batches b JOIN medicines m ON m.id=b.medicine_id WHERE b.status='active' AND b.expiry_date>=CURDATE() AND b.quantity_available>0 ORDER BY m.medicine_name,b.expiry_date")->fetchAll(PDO::FETCH_NUM);
    break;
  case 'low_stock':
  case 'out_stock':
    $headers = ['Code','Name','Stock','Min'];
    $sql = "SELECT m.medicine_code,m.medicine_name,
      COALESCE((SELECT SUM(quantity_available) FROM medicine_batches WHERE medicine_id=m.id AND status='active' AND expiry_date>=CURDATE()),0) AS stock,
      m.min_stock_level FROM medicines m WHERE m.is_active=1
      HAVING ".($type==='out_stock'?'stock = 0':'stock <= m.min_stock_level')." ORDER BY stock";
    $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_NUM);
    break;
  case 'expired':
    $headers = ['Code','Name','Batch','Expired On','Qty'];
    $rows = $pdo->query("SELECT m.medicine_code,m.medicine_name,b.batch_number,b.expiry_date,b.quantity_available FROM medicine_batches b JOIN medicines m ON m.id=b.medicine_id WHERE b.expiry_date<CURDATE() AND b.quantity_available>0")->fetchAll(PDO::FETCH_NUM);
    break;
  case 'near_expiry':
    $headers = ['Code','Name','Batch','Expires','Days Left','Qty'];
    $rows = $pdo->query("SELECT m.medicine_code,m.medicine_name,b.batch_number,b.expiry_date,DATEDIFF(b.expiry_date,CURDATE()) d,b.quantity_available FROM medicine_batches b JOIN medicines m ON m.id=b.medicine_id WHERE b.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 90 DAY) AND b.quantity_available>0 ORDER BY b.expiry_date")->fetchAll(PDO::FETCH_NUM);
    break;
  case 'stock_in':
    $headers = ['Code','Date','Supplier','By','Total Cost'];
    $st = $pdo->prepare("SELECT si.transaction_code,si.received_date,s.supplier_name,u.full_name,si.total_cost FROM stock_in si LEFT JOIN suppliers s ON s.id=si.supplier_id LEFT JOIN users u ON u.id=si.received_by WHERE si.received_date BETWEEN ? AND ? ORDER BY si.id DESC");
    $st->execute([$from,$to]); $rows = $st->fetchAll(PDO::FETCH_NUM); break;
  case 'stock_out':
    $headers = ['Code','Date','Purpose','By'];
    $st = $pdo->prepare("SELECT so.transaction_code,so.released_date,so.purpose,u.full_name FROM stock_out so LEFT JOIN users u ON u.id=so.released_by WHERE so.released_date BETWEEN ? AND ? ORDER BY so.id DESC");
    $st->execute([$from,$to]); $rows = $st->fetchAll(PDO::FETCH_NUM); break;
  case 'suppliers':
    $headers = ['Name','Contact','Phone','Email','Address'];
    $rows = $pdo->query("SELECT supplier_name,contact_person,phone,email,address FROM suppliers WHERE is_active=1 ORDER BY supplier_name")->fetchAll(PDO::FETCH_NUM); break;
}

// CSV export
if (isset($_GET['export']) && $_GET['export']==='csv') {
  header('Content-Type: text/csv');
  header('Content-Disposition: attachment; filename="'.$type.'_'.date('Ymd').'.csv"');
  $out = fopen('php://output','w');
  fputcsv($out, $headers);
  foreach ($rows as $r) fputcsv($out, $r);
  exit;
}

include __DIR__ . '/../includes/header.php'; include __DIR__ . '/../includes/sidebar.php';
?>
<div class="lg:pl-64 min-h-screen">
<header class="h-16 bg-white border-b flex items-center px-4 lg:px-6 gap-3 print:hidden">
  <button id="menuBtn" class="lg:hidden p-2 rounded-lg hover:bg-slate-100"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg></button>
  <h1 class="text-lg font-semibold">Reports</h1>
</header>
<main class="p-4 lg:p-6 space-y-4 print:p-0">
<form class="bg-white rounded-xl border p-3 flex flex-wrap gap-2 items-center print:hidden">
  <select name="type" class="px-3 py-2 border rounded-lg">
    <?php foreach ($reports as $k=>$v): ?>
      <option value="<?= $k ?>" <?= $type===$k?'selected':'' ?>><?= $v ?></option>
    <?php endforeach; ?>
  </select>
  <input type="date" name="from" value="<?= e($from) ?>" class="px-3 py-2 border rounded-lg">
  <input type="date" name="to" value="<?= e($to) ?>" class="px-3 py-2 border rounded-lg">
  <button class="bg-brand-700 text-white px-4 py-2 rounded-lg">Generate</button>
  <a href="?<?= http_build_query(array_merge($_GET,['export'=>'csv'])) ?>" class="px-3 py-2 border rounded-lg">Export CSV</a>
  <button type="button" onclick="window.print()" class="px-3 py-2 border rounded-lg">🖨️ Print / PDF</button>
</form>

<div class="bg-white rounded-xl border p-6 print:border-0">
  <div class="mb-4">
    <h2 class="text-xl font-bold"><?= e($reports[$type] ?? 'Report') ?></h2>
    <p class="text-sm text-slate-500">Generated: <?= date('F d, Y H:i') ?> • Records: <?= count($rows) ?></p>
  </div>
  <table class="w-full text-sm border-collapse">
    <thead class="bg-slate-100"><tr>
      <?php foreach ($headers as $h): ?><th class="text-left px-3 py-2 border"><?= e($h) ?></th><?php endforeach; ?>
    </tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="<?= count($headers) ?>" class="text-center p-6 text-slate-400">No data.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): ?>
      <tr class="border-t">
        <?php foreach ($r as $v): ?><td class="px-3 py-2 border"><?= e((string)$v) ?></td><?php endforeach; ?>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
</main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>