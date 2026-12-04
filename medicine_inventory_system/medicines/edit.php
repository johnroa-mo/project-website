<?php
require_once __DIR__ . '/../includes/functions.php';
require_role(['Administrator','Pharmacist']);
$pdo = db();
$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare("SELECT * FROM medicines WHERE id=?"); $st->execute([$id]);
$m = $st->fetch(); if (!$m) { flash('error','Medicine not found.'); redirect(base_url('medicines/index.php')); }
$pageTitle = 'Edit Medicine';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_verify($_POST['csrf'] ?? null);
    $st = $pdo->prepare("UPDATE medicines SET medicine_name=?, generic_name=?, brand_name=?, category_id=?, dosage=?, strength=?, medicine_form=?, manufacturer=?, supplier_id=?, barcode=?, purchase_price=?, selling_price=?, min_stock_level=?, storage_location=?, description=? WHERE id=?");
    $st->execute([
      trim($_POST['medicine_name']), trim($_POST['generic_name'])?:null, trim($_POST['brand_name'])?:null,
      (int)$_POST['category_id']?:null, trim($_POST['dosage'])?:null, trim($_POST['strength'])?:null,
      trim($_POST['medicine_form'])?:null, trim($_POST['manufacturer'])?:null,
      (int)$_POST['supplier_id']?:null, trim($_POST['barcode'])?:null,
      (float)$_POST['purchase_price'], (float)$_POST['selling_price'], (int)$_POST['min_stock_level'],
      trim($_POST['storage_location'])?:null, trim($_POST['description'])?:null, $id
    ]);
    log_activity('update_medicine','medicine',$id);
    flash('success','Medicine updated.'); redirect(base_url('medicines/view.php?id='.$id));
}
$cats = $pdo->query("SELECT id,category_name FROM categories ORDER BY category_name")->fetchAll();
$sups = $pdo->query("SELECT id,supplier_name FROM suppliers WHERE is_active=1")->fetchAll();
include __DIR__ . '/../includes/header.php'; include __DIR__ . '/../includes/sidebar.php';
?>
<div class="lg:pl-64 min-h-screen">
<header class="h-16 bg-white border-b flex items-center px-4 lg:px-6"><h1 class="text-lg font-semibold">Edit Medicine</h1></header>
<main class="p-4 lg:p-6">
<form method="post" class="bg-white rounded-xl border p-6 grid grid-cols-1 md:grid-cols-2 gap-4 max-w-4xl">
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <div><label class="text-sm">Code</label><input disabled value="<?= e($m['medicine_code']) ?>" class="mt-1 w-full border rounded-lg px-3 py-2 bg-slate-50"></div>
  <div><label class="text-sm">Name *</label><input name="medicine_name" value="<?= e($m['medicine_name']) ?>" required class="mt-1 w-full border rounded-lg px-3 py-2"></div>
  <div><label class="text-sm">Generic</label><input name="generic_name" value="<?= e($m['generic_name']) ?>" class="mt-1 w-full border rounded-lg px-3 py-2"></div>
  <div><label class="text-sm">Brand</label><input name="brand_name" value="<?= e($m['brand_name']) ?>" class="mt-1 w-full border rounded-lg px-3 py-2"></div>
  <div><label class="text-sm">Category</label>
    <select name="category_id" class="mt-1 w-full border rounded-lg px-3 py-2"><option value="0">—</option>
      <?php foreach($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $m['category_id']==$c['id']?'selected':'' ?>><?= e($c['category_name']) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div><label class="text-sm">Supplier</label>
    <select name="supplier_id" class="mt-1 w-full border rounded-lg px-3 py-2"><option value="0">—</option>
      <?php foreach($sups as $s): ?><option value="<?= $s['id'] ?>" <?= $m['supplier_id']==$s['id']?'selected':'' ?>><?= e($s['supplier_name']) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div><label class="text-sm">Dosage</label><input name="dosage" value="<?= e($m['dosage']) ?>" class="mt-1 w-full border rounded-lg px-3 py-2"></div>
  <div><label class="text-sm">Strength</label><input name="strength" value="<?= e($m['strength']) ?>" class="mt-1 w-full border rounded-lg px-3 py-2"></div>
  <div><label class="text-sm">Form</label><input name="medicine_form" value="<?= e($m['medicine_form']) ?>" class="mt-1 w-full border rounded-lg px-3 py-2"></div>
  <div><label class="text-sm">Manufacturer</label><input name="manufacturer" value="<?= e($m['manufacturer']) ?>" class="mt-1 w-full border rounded-lg px-3 py-2"></div>
  <div><label class="text-sm">Barcode</label><input name="barcode" value="<?= e($m['barcode']) ?>" class="mt-1 w-full border rounded-lg px-3 py-2"></div>
  <div><label class="text-sm">Min Stock</label><input type="number" name="min_stock_level" value="<?= (int)$m['min_stock_level'] ?>" class="mt-1 w-full border rounded-lg px-3 py-2"></div>
  <div><label class="text-sm">Purchase Price</label><input type="number" step="0.01" name="purchase_price" value="<?= $m['purchase_price'] ?>" class="mt-1 w-full border rounded-lg px-3 py-2"></div>
  <div><label class="text-sm">Selling Price</label><input type="number" step="0.01" name="selling_price" value="<?= $m['selling_price'] ?>" class="mt-1 w-full border rounded-lg px-3 py-2"></div>
  <div class="md:col-span-2"><label class="text-sm">Location</label><input name="storage_location" value="<?= e($m['storage_location']) ?>" class="mt-1 w-full border rounded-lg px-3 py-2"></div>
  <div class="md:col-span-2"><label class="text-sm">Description</label><textarea name="description" rows="3" class="mt-1 w-full border rounded-lg px-3 py-2"><?= e($m['description']) ?></textarea></div>
  <div class="md:col-span-2 flex gap-2">
    <button class="bg-brand-700 text-white px-4 py-2 rounded-lg">Save Changes</button>
    <a href="<?= base_url('medicines/view.php?id='.$id) ?>" class="px-4 py-2 rounded-lg border">Cancel</a>
  </div>
</form>
</main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>