<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$pdo = db(); $pageTitle = 'Suppliers';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    require_role(['Administrator','Pharmacist']);
    csrf_verify($_POST['csrf'] ?? null);
    $action = $_POST['action'] ?? '';
    if ($action === 'create' || $action === 'update') {
        $vals = [trim($_POST['supplier_name']), trim($_POST['contact_person'])?:null,
                 trim($_POST['phone'])?:null, trim($_POST['email'])?:null,
                 trim($_POST['address'])?:null, trim($_POST['company_info'])?:null];
        if ($action === 'create') {
            $pdo->prepare("INSERT INTO suppliers (supplier_name,contact_person,phone,email,address,company_info) VALUES (?,?,?,?,?,?)")->execute($vals);
            flash('success','Supplier added.');
        } else {
            $vals[] = (int)$_POST['id'];
            $pdo->prepare("UPDATE suppliers SET supplier_name=?,contact_person=?,phone=?,email=?,address=?,company_info=? WHERE id=?")->execute($vals);
            flash('success','Supplier updated.');
        }
    } elseif ($action === 'delete') {
        require_role(['Administrator']);
        $pdo->prepare("UPDATE suppliers SET is_active=0 WHERE id=?")->execute([(int)$_POST['id']]);
        flash('success','Supplier archived.');
    }
    redirect(base_url('suppliers/index.php'));
}

$q = trim($_GET['q'] ?? '');
$st = $pdo->prepare("SELECT * FROM suppliers WHERE is_active=1 AND (supplier_name LIKE ? OR contact_person LIKE ? OR phone LIKE ?) ORDER BY supplier_name");
$p = "%$q%"; $st->execute([$p,$p,$p]); $rows = $st->fetchAll();
include __DIR__ . '/../includes/header.php'; include __DIR__ . '/../includes/sidebar.php';
?>
<div class="lg:pl-64 min-h-screen">
<header class="h-16 bg-white border-b flex items-center px-4 lg:px-6 gap-3">
  <button id="menuBtn" class="lg:hidden p-2 rounded-lg hover:bg-slate-100"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg></button>
  <h1 class="text-lg font-semibold">Suppliers</h1>
  <?php if (is_staff()): ?>
    <button onclick="document.getElementById('newForm').classList.toggle('hidden')" class="ml-auto bg-brand-700 text-white px-3 py-2 rounded-lg text-sm">+ Add Supplier</button>
  <?php endif; ?>
</header>
<main class="p-4 lg:p-6 space-y-4">

<?php if (is_staff()): ?>
<form id="newForm" method="post" class="hidden bg-white rounded-xl border p-5 grid grid-cols-1 md:grid-cols-3 gap-3">
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <input type="hidden" name="action" value="create">
  <div><label class="text-sm">Name *</label><input name="supplier_name" required class="mt-1 w-full border rounded-lg px-3 py-2"></div>
  <div><label class="text-sm">Contact Person</label><input name="contact_person" class="mt-1 w-full border rounded-lg px-3 py-2"></div>
  <div><label class="text-sm">Phone</label><input name="phone" class="mt-1 w-full border rounded-lg px-3 py-2"></div>
  <div><label class="text-sm">Email</label><input type="email" name="email" class="mt-1 w-full border rounded-lg px-3 py-2"></div>
  <div class="md:col-span-2"><label class="text-sm">Address</label><input name="address" class="mt-1 w-full border rounded-lg px-3 py-2"></div>
  <div class="md:col-span-3"><label class="text-sm">Company Info</label><textarea name="company_info" rows="2" class="mt-1 w-full border rounded-lg px-3 py-2"></textarea></div>
  <div class="md:col-span-3"><button class="bg-brand-700 text-white px-4 py-2 rounded-lg">Save</button></div>
</form>
<?php endif; ?>

<form class="bg-white rounded-xl border p-3 flex gap-2">
  <input name="q" value="<?= e($q) ?>" placeholder="Search suppliers…" class="flex-1 px-3 py-2 border rounded-lg">
  <button class="bg-brand-700 text-white px-4 rounded-lg">Search</button>
</form>

<div class="bg-white rounded-xl border overflow-x-auto">
<table class="w-full text-sm">
  <thead class="bg-slate-50 text-slate-500"><tr>
    <th class="text-left px-3 py-2">Name</th><th class="text-left px-3 py-2">Contact</th>
    <th class="text-left px-3 py-2">Phone</th><th class="text-left px-3 py-2">Email</th>
    <th class="text-right px-3 py-2">Actions</th>
  </tr></thead>
  <tbody>
  <?php if (!$rows): ?><tr><td colspan="5" class="text-center p-6 text-slate-400">No suppliers.</td></tr><?php endif; ?>
  <?php foreach ($rows as $r): ?>
    <tr class="border-t">
      <td class="px-3 py-2"><?= e($r['supplier_name']) ?></td>
      <td class="px-3 py-2"><?= e($r['contact_person'] ?? '—') ?></td>
      <td class="px-3 py-2"><?= e($r['phone'] ?? '—') ?></td>
      <td class="px-3 py-2"><?= e($r['email'] ?? '—') ?></td>
      <td class="px-3 py-2 text-right">
        <?php if (is_admin()): ?>
        <form method="post" class="inline" onsubmit="event.preventDefault();confirmDel(this);">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <button class="text-red-600 hover:underline">Delete</button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
</main>
</div>
<script>
function confirmDel(f){ Swal.fire({title:'Archive supplier?',icon:'warning',showCancelButton:true,confirmButtonColor:'#dc2626'}).then(r=>{if(r.isConfirmed)f.submit();});}
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>