<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$pdo = db();
$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare("SELECT m.*, c.category_name, s.supplier_name FROM medicines m LEFT JOIN categories c ON c.id=m.category_id LEFT JOIN suppliers s ON s.id=m.supplier_id WHERE m.id=?");
$st->execute([$id]); $m = $st->fetch();
if (!$m) { flash('error','Not found.'); redirect(base_url('medicines/index.php')); }
$pageTitle = 'Medicine: '.$m['medicine_name'];

$batches = $pdo->prepare("SELECT * FROM medicine_batches WHERE medicine_id=? ORDER BY expiry_date ASC");
$batches->execute([$id]); $batches = $batches->fetchAll();
$total = 0; foreach ($batches as $b) if ($b['status']==='active' && $b['expiry_date']>=date('Y-m-d')) $total += (int)$b['quantity_available'];

include __DIR__ . '/../includes/header.php'; include __DIR__ . '/../includes/sidebar.php';
?>
<div class="lg:pl-64 min-h-screen">
<header class="h-16 bg-white border-b flex items-center px-4 lg:px-6 gap-3">
  <h1 class="text-lg font-semibold"><?= e($m['medicine_name']) ?></h1>
  <?php if (is_staff()): ?>
    <a href="<?= base_url('medicines/edit.php?id='.$id) ?>" class="ml-auto bg-brand-700 text-white px-3 py-2 rounded-lg text-sm">Edit</a>
  <?php endif; ?>
</header>
<main class="p-4 lg:p-6 space-y-6">
<div class="grid md:grid-cols-3 gap-4">
  <div class="md:col-span-2 bg-white rounded-xl border p-5">
    <h3 class="font-semibold mb-3">Medicine Information</h3>
    <dl class="grid grid-cols-2 gap-3 text-sm">
      <div><dt class="text-slate-500">Code</dt><dd class="font-mono"><?= e($m['medicine_code']) ?></dd></div>
      <div><dt class="text-slate-500">Category</dt><dd><?= e($m['category_name'] ?? '—') ?></dd></div>
      <div><dt class="text-slate-500">Generic</dt><dd><?= e($m['generic_name'] ?? '—') ?></dd></div>
      <div><dt class="text-slate-500">Brand</dt><dd><?= e($m['brand_name'] ?? '—') ?></dd></div>
      <div><dt class="text-slate-500">Form</dt><dd><?= e($m['medicine_form'] ?? '—') ?></dd></div>
      <div><dt class="text-slate-500">Dosage/Strength</dt><dd><?= e(($m['dosage']??'—').' / '.($m['strength']??'—')) ?></dd></div>
      <div><dt class="text-slate-500">Manufacturer</dt><dd><?= e($m['manufacturer'] ?? '—') ?></dd></div>
      <div><dt class="text-slate-500">Supplier</dt><dd><?= e($m['supplier_name'] ?? '—') ?></dd></div>
      <div><dt class="text-slate-500">Purchase / Sell</dt><dd>₱<?= number_format((float)$m['purchase_price'],2) ?> / ₱<?= number_format((float)$m['selling_price'],2) ?></dd></div>
      <div><dt class="text-slate-500">Min Stock</dt><dd><?= (int)$m['min_stock_level'] ?></dd></div>
      <div class="col-span-2"><dt class="text-slate-500">Storage</dt><dd><?= e($m['storage_location'] ?? '—') ?></dd></div>
      <div class="col-span-2"><dt class="text-slate-500">Description</dt><dd><?= e($m['description'] ?? '—') ?></dd></div>
    </dl>
  </div>
  <div class="bg-gradient-to-br from-brand-600 to-brand-800 text-white rounded-xl p-5">
    <div class="text-sm opacity-80">Total Available</div>
    <div class="text-4xl font-bold mt-1"><?= $total ?></div>
    <div class="text-sm opacity-80 mt-2">Min: <?= (int)$m['min_stock_level'] ?></div>
    <div class="mt-4 text-sm opacity-90"><?= count($batches) ?> batch(es)</div>
  </div>
</div>

<div class="bg-white rounded-xl border overflow-x-auto">
  <div class="p-4 border-b font-semibold">Batches</div>
  <table class="w-full text-sm">
    <thead class="bg-slate-50 text-slate-500"><tr>
      <th class="text-left px-3 py-2">Batch</th><th class="text-left px-3 py-2">Expiry</th>
      <th class="text-right px-3 py-2">Received</th><th class="text-right px-3 py-2">Available</th>
      <th class="text-left px-3 py-2">Status</th>
    </tr></thead>
    <tbody>
    <?php if (!$batches): ?><tr><td colspan="5" class="text-center p-6 text-slate-400">No batches yet. Use Stock In.</td></tr><?php endif; ?>
    <?php foreach ($batches as $b): $exp = strtotime($b['expiry_date']) < time(); ?>
      <tr class="border-t">
        <td class="px-3 py-2 font-mono"><?= e($b['batch_number']) ?></td>
        <td class="px-3 py-2 <?= $exp?'text-red-600 font-medium':'' ?>"><?= e($b['expiry_date']) ?></td>
        <td class="px-3 py-2 text-right"><?= (int)$b['quantity_received'] ?></td>
        <td class="px-3 py-2 text-right"><?= (int)$b['quantity_available'] ?></td>
        <td class="px-3 py-2">
          <span class="text-xs px-2 py-0.5 rounded-full <?php
            echo match($b['status']) {
              'active'=>'bg-green-100 text-green-700',
              'depleted'=>'bg-slate-100 text-slate-600',
              'expired'=>'bg-red-100 text-red-700',
              'disposed'=>'bg-orange-100 text-orange-700',
              default=>'bg-slate-100'
            }; ?>"><?= e($b['status']) ?></span>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
</main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>