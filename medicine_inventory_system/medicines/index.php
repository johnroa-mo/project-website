<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$pageTitle = 'Medicines';
$pdo = db();

// Handle delete
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['delete_id'])) {
    require_role(['Administrator']);
    csrf_verify($_POST['csrf'] ?? null);
    $id = (int)$_POST['delete_id'];
    $st = $pdo->prepare("UPDATE medicines SET is_active=0 WHERE id=?");
    $st->execute([$id]);
    log_activity('delete_medicine','medicine',$id);
    flash('success','Medicine archived.');
    redirect(base_url('medicines/index.php'));
}

$q = trim($_GET['q'] ?? '');
$cat = (int)($_GET['category'] ?? 0);
$sort = $_GET['sort'] ?? 'name';
$page = max(1, (int)($_GET['page'] ?? 1));
$per = 15;

$allowedSort = ['name'=>'m.medicine_name ASC','newest'=>'m.id DESC','stock'=>'total_stock DESC'];
$orderBy = $allowedSort[$sort] ?? $allowedSort['name'];

$where = "m.is_active=1";
$params = [];
if ($q !== '') { $where .= " AND (m.medicine_name LIKE ? OR m.generic_name LIKE ? OR m.medicine_code LIKE ?)"; $p = "%$q%"; $params = [$p,$p,$p]; }
if ($cat)     { $where .= " AND m.category_id = ?"; $params[] = $cat; }

$count = $pdo->prepare("SELECT COUNT(*) FROM medicines m WHERE $where");
$count->execute($params);
$total = (int)$count->fetchColumn();
$pages = max(1, (int)ceil($total/$per));
$offset = ($page-1)*$per;

$sql = "
  SELECT m.*, c.category_name,
    COALESCE((SELECT SUM(quantity_available) FROM medicine_batches WHERE medicine_id=m.id AND status='active' AND expiry_date>=CURDATE()),0) AS total_stock
  FROM medicines m LEFT JOIN categories c ON c.id=m.category_id
  WHERE $where ORDER BY $orderBy LIMIT $per OFFSET $offset
";
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$meds = $stmt->fetchAll();
$cats = $pdo->query("SELECT * FROM categories ORDER BY category_name")->fetchAll();

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>
<div class="lg:pl-64 min-h-screen">
<header class="h-16 bg-white border-b border-slate-200 flex items-center px-4 lg:px-6 gap-3 sticky top-0 z-10">
  <button id="menuBtn" class="lg:hidden p-2 rounded-lg hover:bg-slate-100"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg></button>
  <h1 class="text-lg font-semibold">Medicines</h1>
  <?php if (is_staff()): ?>
  <a href="<?= base_url('medicines/add.php') ?>" class="ml-auto bg-brand-700 hover:bg-brand-800 text-white px-3 py-2 rounded-lg text-sm">+ Add Medicine</a>
  <?php endif; ?>
</header>

<main class="p-4 lg:p-6 space-y-4">
<form class="bg-white rounded-xl border p-3 flex flex-wrap gap-2 items-center">
  <input name="q" value="<?= e($q) ?>" placeholder="Search name, generic, code…" class="flex-1 min-w-[200px] px-3 py-2 border rounded-lg">
  <select name="category" class="px-3 py-2 border rounded-lg">
    <option value="0">All Categories</option>
    <?php foreach ($cats as $c): ?>
      <option value="<?= (int)$c['id'] ?>" <?= $cat===$c['id']?'selected':'' ?>><?= e($c['category_name']) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="sort" class="px-3 py-2 border rounded-lg">
    <option value="name" <?= $sort==='name'?'selected':'' ?>>Name A→Z</option>
    <option value="newest" <?= $sort==='newest'?'selected':'' ?>>Newest</option>
    <option value="stock" <?= $sort==='stock'?'selected':'' ?>>Stock High→Low</option>
  </select>
  <button class="bg-brand-700 text-white px-4 py-2 rounded-lg">Filter</button>
  <a href="<?= base_url('medicines/index.php') ?>" class="px-3 py-2 rounded-lg border">Reset</a>
</form>

<div class="bg-white rounded-xl border overflow-x-auto">
<table class="w-full text-sm">
  <thead class="bg-slate-50 text-slate-500">
    <tr>
      <th class="text-left px-3 py-2">Code</th>
      <th class="text-left px-3 py-2">Medicine</th>
      <th class="text-left px-3 py-2">Category</th>
      <th class="text-left px-3 py-2">Form</th>
      <th class="text-right px-3 py-2">Stock</th>
      <th class="text-right px-3 py-2">Price</th>
      <th class="text-right px-3 py-2">Actions</th>
    </tr>
  </thead>
  <tbody>
  <?php if (!$meds): ?><tr><td colspan="7" class="text-center p-6 text-slate-400">No medicines found.</td></tr><?php endif; ?>
  <?php foreach ($meds as $m): $low = $m['total_stock'] <= $m['min_stock_level']; ?>
    <tr class="border-t hover:bg-slate-50">
      <td class="px-3 py-2 font-mono text-xs"><?= e($m['medicine_code']) ?></td>
      <td class="px-3 py-2">
        <div class="font-medium"><?= e($m['medicine_name']) ?></div>
        <div class="text-xs text-slate-500"><?= e($m['generic_name'] ?? '') ?></div>
      </td>
      <td class="px-3 py-2"><?= e($m['category_name'] ?? '—') ?></td>
      <td class="px-3 py-2"><?= e($m['medicine_form'] ?? '—') ?></td>
      <td class="px-3 py-2 text-right font-medium <?= $m['total_stock']==0?'text-red-600':($low?'text-yellow-700':'') ?>"><?= (int)$m['total_stock'] ?></td>
      <td class="px-3 py-2 text-right">₱<?= number_format((float)$m['selling_price'],2) ?></td>
      <td class="px-3 py-2 text-right whitespace-nowrap">
        <a href="<?= base_url('medicines/view.php?id='.$m['id']) ?>" class="text-brand-700 hover:underline">View</a>
        <?php if (is_staff()): ?>
          | <a href="<?= base_url('medicines/edit.php?id='.$m['id']) ?>" class="text-blue-700 hover:underline">Edit</a>
        <?php endif; ?>
        <?php if (is_admin()): ?>
          | <a href="#" onclick="event.preventDefault();submitDelete(<?= (int)$m['id'] ?>);" class="text-red-600 hover:underline">Delete</a>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<div class="flex items-center justify-between text-sm">
  <span class="text-slate-500">Showing <?= count($meds) ?> of <?= $total ?></span>
  <div class="flex gap-1">
    <?php for ($i=1;$i<=$pages;$i++): ?>
      <a href="?<?= http_build_query(['q'=>$q,'category'=>$cat,'sort'=>$sort,'page'=>$i]) ?>"
         class="px-3 py-1.5 rounded-lg border <?= $i===$page?'bg-brand-700 text-white border-brand-700':'bg-white' ?>"><?= $i ?></a>
    <?php endfor; ?>
  </div>
</div>

<form id="delForm" method="post" class="hidden">
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <input type="hidden" name="delete_id" id="delId">
</form>
<script>
function submitDelete(id) {
  Swal.fire({ title:'Archive medicine?', text:'It will no longer appear in inventory.', icon:'warning',
    showCancelButton:true, confirmButtonText:'Yes, archive', confirmButtonColor:'#dc2626' })
    .then(r => { if (r.isConfirmed) { document.getElementById('delId').value = id; document.getElementById('delForm').submit(); }});
}
</script>
</main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>