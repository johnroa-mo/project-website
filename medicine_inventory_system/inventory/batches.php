<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$pdo = db(); $pageTitle = 'Batches';
$q = trim($_GET['q'] ?? '');
$filter = $_GET['status'] ?? '';
$sql = "SELECT b.*, m.medicine_name, m.medicine_code FROM medicine_batches b JOIN medicines m ON m.id=b.medicine_id WHERE 1=1";
$params = [];
if ($q !== '') { $sql .= " AND (m.medicine_name LIKE ? OR b.batch_number LIKE ?)"; $params[]="%$q%"; $params[]="%$q%"; }
if ($filter === 'expired') { $sql .= " AND b.expiry_date < CURDATE()"; }
elseif ($filter === 'near')  { $sql .= " AND b.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 90 DAY)"; }
elseif ($filter === 'active'){ $sql .= " AND b.status='active' AND b.expiry_date >= CURDATE()"; }
$sql .= " ORDER BY b.expiry_date ASC LIMIT 200";
$st = $pdo->prepare($sql); $st->execute($params); $rows = $st->fetchAll();
include __DIR__ . '/../includes/header.php'; include __DIR__ . '/../includes/sidebar.php';
?>
<div class="lg:pl-64 min-h-screen">
<header class="h-16 bg-white border-b flex items-center px-4 lg:px-6"><h1 class="text-lg font-semibold">Medicine Batches</h1></header>
<main class="p-4 lg:p-6 space-y-4">
<form class="bg-white rounded-xl border p-3 flex gap-2">
  <input name="q" value="<?= e($q) ?>" placeholder="Search…" class="flex-1 px-3 py-2 border rounded-lg">
  <select name="status" class="px-3 py-2 border rounded-lg">
    <option value="">All</option>
    <option value="active" <?= $filter==='active'?'selected':'' ?>>Active</option>
    <option value="near" <?= $filter==='near'?'selected':'' ?>>Near Expiry</option>
    <option value="expired" <?= $filter==='expired'?'selected':'' ?>>Expired</option>
  </select>
  <button class="bg-brand-700 text-white px-4 rounded-lg">Filter</button>
</form>
<div class="bg-white rounded-xl border overflow-x-auto">
<table class="w-full text-sm">
  <thead class="bg-slate-50 text-slate-500"><tr>
    <th class="text-left px-3 py-2">Medicine</th><th class="text-left px-3 py-2">Batch</th>
    <th class="text-right px-3 py-2">Received</th><th class="text-right px-3 py-2">Available</th>
    <th class="text-left px-3 py-2">Expiry</th><th class="text-left px-3 py-2">Status</th>
  </tr></thead>
  <tbody>
  <?php if (!$rows): ?><tr><td colspan="6" class="text-center p-6 text-slate-400">No batches.</td></tr><?php endif; ?>
  <?php foreach ($rows as $b):
      $expired = strtotime($b['expiry_date']) < time();
      $near = !$expired && strtotime($b['expiry_date']) < strtotime('+90 days'); ?>
    <tr class="border-t">
      <td class="px-3 py-2"><?= e($b['medicine_code'].' — '.$b['medicine_name']) ?></td>
      <td class="px-3 py-2 font-mono"><?= e($b['batch_number']) ?></td>
      <td class="px-3 py-2 text-right"><?= (int)$b['quantity_received'] ?></td>
      <td class="px-3 py-2 text-right"><?= (int)$b['quantity_available'] ?></td>
      <td class="px-3 py-2 <?= $expired?'text-red-600 font-medium':($near?'text-orange-600':'') ?>"><?= e($b['expiry_date']) ?></td>
      <td class="px-3 py-2"><span class="text-xs px-2 py-0.5 rounded-full <?= $expired?'bg-red-100 text-red-700':($near?'bg-orange-100 text-orange-700':'bg-green-100 text-green-700') ?>"><?= $expired?'EXPIRED':($near?'NEAR EXPIRY':'OK') ?></span></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
</main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>