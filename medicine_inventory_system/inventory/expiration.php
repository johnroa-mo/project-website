<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$pdo = db(); $pageTitle = 'Expiration';

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['dispose_id'])) {
    require_role(['Administrator','Pharmacist']);
    csrf_verify($_POST['csrf'] ?? null);
    $bid = (int)$_POST['dispose_id'];
    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare("SELECT * FROM medicine_batches WHERE id=? AND quantity_available>0 FOR UPDATE"); $st->execute([$bid]);
        $b = $st->fetch();
        if (!$b) throw new Exception('Batch not found.');
        if (strtotime($b['expiry_date']) >= time()) throw new Exception('Batch is not expired.');
        $qty = (int)$b['quantity_available'];
        $pdo->prepare("INSERT INTO expired_medicines (medicine_id,batch_id,quantity_disposed,disposal_date,disposed_by,reason) VALUES (?,?,?,CURDATE(),?,?)")
            ->execute([$b['medicine_id'],$bid,$qty,current_user()['id'],$_POST['reason'] ?? 'Expired']);
        $pdo->prepare("UPDATE medicine_batches SET quantity_available=0, status='disposed' WHERE id=?")->execute([$bid]);
        $pdo->prepare("INSERT INTO inventory_transactions (medicine_id,batch_id,transaction_type,quantity,notes,performed_by) VALUES (?,?,'disposal',?,?,?)")
            ->execute([$b['medicine_id'],$bid,$qty,'Expired disposal',current_user()['id']]);
        $pdo->commit();
        flash('success',"Disposed $qty units.");
    } catch (Throwable $e) { $pdo->rollBack(); flash('error',$e->getMessage()); }
    redirect(base_url('inventory/expiration.php'));
}

$expired = $pdo->query("
  SELECT b.*, m.medicine_name, m.medicine_code FROM medicine_batches b JOIN medicines m ON m.id=b.medicine_id
  WHERE b.expiry_date < CURDATE() AND b.quantity_available > 0 ORDER BY b.expiry_date ASC
")->fetchAll();
$near = $pdo->query("
  SELECT b.*, m.medicine_name, m.medicine_code, DATEDIFF(b.expiry_date, CURDATE()) AS days_left
  FROM medicine_batches b JOIN medicines m ON m.id=b.medicine_id
  WHERE b.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 90 DAY) AND b.quantity_available > 0
  ORDER BY b.expiry_date ASC
")->fetchAll();
include __DIR__ . '/../includes/header.php'; include __DIR__ . '/../includes/sidebar.php';
?>
<div class="lg:pl-64 min-h-screen">
<header class="h-16 bg-white border-b flex items-center px-4 lg:px-6"><h1 class="text-lg font-semibold">Expiration Monitoring</h1></header>
<main class="p-4 lg:p-6 space-y-6">

<div class="bg-white rounded-xl border overflow-x-auto">
  <div class="p-4 border-b font-semibold text-red-700">Expired Batches (<?= count($expired) ?>)</div>
  <table class="w-full text-sm">
    <thead class="bg-red-50 text-red-700"><tr>
      <th class="text-left px-3 py-2">Medicine</th><th class="text-left px-3 py-2">Batch</th>
      <th class="text-left px-3 py-2">Expired On</th><th class="text-right px-3 py-2">Qty</th>
      <th class="text-right px-3 py-2">Action</th>
    </tr></thead>
    <tbody>
    <?php if (!$expired): ?><tr><td colspan="5" class="text-center p-6 text-slate-400">No expired batches.</td></tr><?php endif; ?>
    <?php foreach ($expired as $b): ?>
      <tr class="border-t">
        <td class="px-3 py-2"><?= e($b['medicine_code'].' — '.$b['medicine_name']) ?></td>
        <td class="px-3 py-2 font-mono"><?= e($b['batch_number']) ?></td>
        <td class="px-3 py-2 text-red-600"><?= e($b['expiry_date']) ?></td>
        <td class="px-3 py-2 text-right"><?= (int)$b['quantity_available'] ?></td>
        <td class="px-3 py-2 text-right">
          <?php if (is_staff()): ?>
          <form method="post" onsubmit="event.preventDefault();confirmDispose(this);" class="inline">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="dispose_id" value="<?= (int)$b['id'] ?>">
            <button class="text-red-700 hover:underline">Dispose</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="bg-white rounded-xl border overflow-x-auto">
  <div class="p-4 border-b font-semibold text-orange-700">Expiring within 90 days (<?= count($near) ?>)</div>
  <table class="w-full text-sm">
    <thead class="bg-orange-50 text-orange-700"><tr>
      <th class="text-left px-3 py-2">Medicine</th><th class="text-left px-3 py-2">Batch</th>
      <th class="text-left px-3 py-2">Expires</th><th class="text-right px-3 py-2">Days Left</th>
      <th class="text-right px-3 py-2">Qty</th>
    </tr></thead>
    <tbody>
    <?php if (!$near): ?><tr><td colspan="5" class="text-center p-6 text-slate-400">No near-expiry batches.</td></tr><?php endif; ?>
    <?php foreach ($near as $b): ?>
      <tr class="border-t">
        <td class="px-3 py-2"><?= e($b['medicine_code'].' — '.$b['medicine_name']) ?></td>
        <td class="px-3 py-2 font-mono"><?= e($b['batch_number']) ?></td>
        <td class="px-3 py-2"><?= e($b['expiry_date']) ?></td>
        <td class="px-3 py-2 text-right font-medium <?= $b['days_left']<=30?'text-red-600':'text-orange-600' ?>"><?= (int)$b['days_left'] ?></td>
        <td class="px-3 py-2 text-right"><?= (int)$b['quantity_available'] ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
</main>
</div>
<script>
function confirmDispose(form) {
  Swal.fire({ title:'Dispose this batch?', text:'Stock will be removed permanently.',
    icon:'warning', showCancelButton:true, confirmButtonColor:'#dc2626', confirmButtonText:'Dispose' })
    .then(r => { if (r.isConfirmed) form.submit(); });
}
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>