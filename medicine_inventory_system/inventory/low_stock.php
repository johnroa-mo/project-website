<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$pdo = db(); $pageTitle = 'Low Stock';
$rows = $pdo->query("
  SELECT m.id,m.medicine_code,m.medicine_name,m.min_stock_level,
    COALESCE((SELECT SUM(quantity_available) FROM medicine_batches WHERE medicine_id=m.id AND status='active' AND expiry_date>=CURDATE()),0) AS stock
  FROM medicines m WHERE m.is_active=1
  HAVING stock <= m.min_stock_level
  ORDER BY stock ASC
")->fetchAll();
include __DIR__ . '/../includes/header.php'; include __DIR__ . '/../includes/sidebar.php';
?>
<div class="lg:pl-64 min-h-screen">
<header class="h-16 bg-white border-b flex items-center px-4 lg:px-6"><h1 class="text-lg font-semibold">Low / Out of Stock</h1></header>
<main class="p-4 lg:p-6">
<div class="bg-white rounded-xl border overflow-x-auto">
<table class="w-full text-sm">
  <thead class="bg-slate-50 text-slate-500"><tr>
    <th class="text-left px-3 py-2">Code</th><th class="text-left px-3 py-2">Medicine</th>
    <th class="text-right px-3 py-2">Stock</th><th class="text-right px-3 py-2">Min</th>
    <th class="text-left px-3 py-2">Status</th>
  </tr></thead>
  <tbody>
  <?php if (!$rows): ?><tr><td colspan="5" class="text-center p-6 text-slate-400">All stocks are healthy.</td></tr><?php endif; ?>
  <?php foreach ($rows as $r): ?>
    <tr class="border-t">
      <td class="px-3 py-2 font-mono"><?= e($r['medicine_code']) ?></td>
      <td class="px-3 py-2"><a href="<?= base_url('medicines/view.php?id='.$r['id']) ?>" class="text-brand-700 hover:underline"><?= e($r['medicine_name']) ?></a></td>
      <td class="px-3 py-2 text-right font-medium"><?= (int)$r['stock'] ?></td>
      <td class="px-3 py-2 text-right"><?= (int)$r['min_stock_level'] ?></td>
      <td class="px-3 py-2"><?= (int)$r['stock']===0?'<span class="text-xs px-2 py-0.5 rounded-full bg-red-100 text-red-700">OUT OF STOCK</span>':'<span class="text-xs px-2 py-0.5 rounded-full bg-yellow-100 text-yellow-700">LOW</span>' ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
</main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>