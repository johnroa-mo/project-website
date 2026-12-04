<?php
require_once __DIR__ . '/../includes/functions.php';
require_role(['Administrator','Pharmacist']);
$pageTitle = 'Add Medicine';
$pdo = db();

if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_verify($_POST['csrf'] ?? null);
    $data = [
      'code'    => trim($_POST['medicine_code'] ?? '') ?: 'MED-' . strtoupper(bin2hex(random_bytes(3))),
      'name'    => trim($_POST['medicine_name'] ?? ''),
      'generic' => trim($_POST['generic_name'] ?? '') ?: null,
      'brand'   => trim($_POST['brand_name'] ?? '') ?: null,
      'cat'     => (int)($_POST['category_id'] ?? 0) ?: null,
      'dosage'  => trim($_POST['dosage'] ?? '') ?: null,
      'strength'=> trim($_POST['strength'] ?? '') ?: null,
      'form'    => trim($_POST['medicine_form'] ?? '') ?: null,
      'mfr'     => trim($_POST['manufacturer'] ?? '') ?: null,
      'sup'     => (int)($_POST['supplier_id'] ?? 0) ?: null,
      'barcode' => trim($_POST['barcode'] ?? '') ?: null,
      'buy'     => (float)($_POST['purchase_price'] ?? 0),
      'sell'    => (float)($_POST['selling_price'] ?? 0),
      'min'     => max(0,(int)($_POST['min_stock_level'] ?? 10)),
      'loc'     => trim($_POST['storage_location'] ?? '') ?: null,
      'desc'    => trim($_POST['description'] ?? '') ?: null,
    ];
    if ($data['name']==='') { flash('error','Medicine name is required.'); redirect(base_url('medicines/add.php')); }

    $st = $pdo->prepare("INSERT INTO medicines (medicine_code,medicine_name,generic_name,brand_name,category_id,dosage,strength,medicine_form,manufacturer,supplier_id,barcode,purchase_price,selling_price,min_stock_level,storage_location,description) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $st->execute(array_values($data));
    $id = (int)$pdo->lastInsertId();
    log_activity('create_medicine','medicine',$id, $data['name']);
    flash('success','Medicine added.');
    redirect(base_url('medicines/view.php?id='.$id));
}

$cats = $pdo->query("SELECT id,category_name FROM categories ORDER BY category_name")->fetchAll();
$sups = $pdo->query("SELECT id,supplier_name FROM suppliers WHERE is_active=1 ORDER BY supplier_name")->fetchAll();

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>
<div class="lg:pl-64 min-h-screen">
<header class="h-16 bg-white border-b flex items-center px-4 lg:px-6"><h1 class="text-lg font-semibold">Add Medicine</h1></header>
<main class="p-4 lg:p-6">
<form method="post" class="bg-white rounded-xl border p-6 grid grid-cols-1 md:grid-cols-2 gap-4 max-w-4xl">
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <div><label class="text-sm">Medicine Code</label><input name="medicine_code" class="mt-1 w-full border rounded-lg px-3 py-2" placeholder="auto if blank"></div>
  <div><label class="text-sm">Medicine Name *</label><input name="medicine_name" required class="mt-1 w-full border rounded-lg px-3 py-2"></div>
  <div><label class="text-sm">Generic Name</label><input name="generic_name" class="mt-1 w-full border rounded-lg px-3 py-2"></div>
  <div><label class="text-sm">Brand Name</label><input name="brand_name" class="mt-1 w-full border rounded-lg px-3 py-2"></div>
  <div><label class="text-sm">Category</label>
    <select name="category_id" class="mt-1 w-full border rounded-lg px-3 py-2"><option value="0">—</option>
      <?php foreach($cats as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['category_name']) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div><label class="text-sm">Supplier</label>
    <select name="supplier_id" class="mt-1 w-full border rounded-lg px-3 py-2"><option value="0">—</option>
      <?php foreach($sups as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['supplier_name']) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div><label class="text-sm">Dosage</label><input name="dosage" class="mt-1 w-full border rounded-lg px-3 py-2" placeholder="e.g. 500mg"></div>
  <div><label class="text-sm">Strength</label><input name="strength" class="mt-1 w-full border rounded-lg px-3 py-2"></div>
  <div><label class="text-sm">Form</label>
    <select name="medicine_form" class="mt-1 w-full border rounded-lg px-3 py-2">
      <?php foreach(['Tablet','Capsule','Syrup','Injection','Ointment','Drops','Inhaler','Other'] as $f): ?>
        <option><?= $f ?></option><?php endforeach; ?>
    </select>
  </div>
  <div><label class="text-sm">Manufacturer</label><input name="manufacturer" class="mt-1 w-full border rounded-lg px-3 py-2"></div>
  <div><label class="text-sm">Barcode</label><input name="barcode" class="mt-1 w-full border rounded-lg px-3 py-2"></div>
  <div><label class="text-sm">Min Stock Level</label><input type="number" name="min_stock_level" value="10" min="0" class="mt-1 w-full border rounded-lg px-3 py-2"></div>
  <div><label class="text-sm">Purchase Price</label><input type="number" step="0.01" name="purchase_price" value="0" class="mt-1 w-full border rounded-lg px-3 py-2"></div>
  <div><label class="text-sm">Selling Price</label><input type="number" step="0.01" name="selling_price" value="0" class="mt-1 w-full border rounded-lg px-3 py-2"></div>
  <div class="md:col-span-2"><label class="text-sm">Storage Location</label><input name="storage_location" class="mt-1 w-full border rounded-lg px-3 py-2"></div>
  <div class="md:col-span-2"><label class="text-sm">Description</label><textarea name="description" rows="3" class="mt-1 w-full border rounded-lg px-3 py-2"></textarea></div>
  <div class="md:col-span-2 flex gap-2">
    <button class="bg-brand-700 text-white px-4 py-2 rounded-lg">Save Medicine</button>
    <a href="<?= base_url('medicines/index.php') ?>" class="px-4 py-2 rounded-lg border">Cancel</a>
  </div>
</form>
</main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>