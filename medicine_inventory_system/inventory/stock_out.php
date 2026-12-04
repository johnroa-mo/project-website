<?php
require_once __DIR__ . '/../includes/functions.php';
require_role(['Administrator','Pharmacist']);
$pdo = db();
$pageTitle = 'Stock-Out';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_verify($_POST['csrf'] ?? null);
    $mid  = (int)($_POST['medicine_id'] ?? 0);
    $qty  = (int)($_POST['quantity'] ?? 0);
    $date = $_POST['released_date'] ?? date('Y-m-d');
    $purpose = trim($_POST['purpose'] ?? '') ?: null;
    $remarks = trim($_POST['remarks'] ?? '') ?: null;

    if (!$mid || $qty <= 0) { flash('error','Medicine and quantity required.'); redirect(base_url('inventory/stock_out.php')); }

    try {
        $pdo->beginTransaction();
        // Check medicine exists
        $st = $pdo->prepare("SELECT medicine_name FROM medicines WHERE id=? AND is_active=1"); $st->execute([$mid]);
        $medName = $st->fetchColumn();
        if (!$medName) throw new Exception('Medicine not found.');

        // FEFO: available, non-expired, active batches, earliest expiry first
        $st = $pdo->prepare("
          SELECT id, quantity_available, batch_number, expiry_date
          FROM medicine_batches
          WHERE medicine_id=? AND status='active' AND quantity_available>0 AND expiry_date>=CURDATE()
          ORDER BY expiry_date ASC, id ASC
          FOR UPDATE
        ");
        $st->execute([$mid]);
        $batches = $st->fetchAll();

        $totalAvailable = array_sum(array_column($batches,'quantity_available'));
        if ($totalAvailable < $qty) throw new Exception("Insufficient stock. Available: $totalAvailable");

        // Header
        $code = generate_code('SO');
        $pdo->prepare("INSERT INTO stock_out (transaction_code,released_by,released_date,purpose,remarks) VALUES (?,?,?,?,?)")
            ->execute([$code,current_user()['id'],$date,$purpose,$remarks]);
        $soId = (int)$pdo->lastInsertId();

        $remaining = $qty;
        foreach ($batches as $b) {
            if ($remaining <= 0) break;
            $take = min($remaining, (int)$b['quantity_available']);
            $pdo->prepare("UPDATE medicine_batches SET quantity_available = quantity_available - ? WHERE id=?")
                ->execute([$take, $b['id']]);
            $pdo->prepare("INSERT INTO stock_out_items (stock_out_id,medicine_id,batch_id,quantity) VALUES (?,?,?,?)")
                ->execute([$soId,$mid,$b['id'],$take]);
            $pdo->prepare("INSERT INTO inventory_transactions (medicine_id,batch_id,transaction_type,quantity,reference_id,reference_type,notes,performed_by) VALUES (?,?,'stock_out',?,?,?,?,?)")
                ->execute([$mid,$b['id'],$take,$soId,'stock_out',$purpose,current_user()['id']]);
            // mark depleted if zero
            $pdo->prepare("UPDATE medicine_batches SET status=IF(quantity_available<=0,'depleted',status) WHERE id=?")->execute([$b['id']]);
            $remaining -= $take;
        }
        $pdo->commit();
        log_activity('stock_out','stock_out',$soId,$code);
        notify(null,'stock_out','New Stock-Out',"$qty units released. $code", base_url('inventory/batches.php'));
        flash('success',"Stock-out recorded: $code ($qty units)");
    } catch (Throwable $e) {
        $pdo->rollBack();
        flash('error','Stock-out failed: '.$e->getMessage());
    }
    redirect(base_url('inventory/stock_out.php'));
}

$meds = $pdo->query("
  SELECT m.id, m.medicine_code, m.medicine_name,
    COALESCE((SELECT SUM(quantity_available) FROM medicine_batches b
      WHERE b.medicine_id=m.id AND b.status='active' AND b.expiry_date>=CURDATE()),0) AS stock
  FROM medicines m WHERE m.is_active=1 ORDER BY m.medicine_name
")->fetchAll();

$page = max(1,(int)($_GET['page']??1)); $per = 15; $off = ($page-1)*$per;
$total = (int)$pdo->query("SELECT COUNT(*) FROM stock_out")->fetchColumn();
$list = $pdo->query("SELECT so.*, u.full_name AS rel FROM stock_out so LEFT JOIN users u ON u.id=so.released_by ORDER BY so.id DESC LIMIT $per OFFSET $off")->fetchAll();
$pages = max(1,(int)ceil($total/$per));

include __DIR__ . '/../includes/header.php'; include __DIR__ . '/../includes/sidebar.php';
?>
<div class="lg:pl-64 min-h-screen">
<header class="h-16 bg-white border-b flex items-center px-4 lg:px-6 gap-3">
  <button id="menuBtn" class="lg:hidden p-2 rounded-lg hover:bg-slate-100"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg></button>
  <h1 class="text-lg font-semibold">Stock-Out (FEFO)</h1>
</header>
<main class="p-4 lg:p-6 space-y-6">

<div class="bg-yellow-50 border border-yellow-200 rounded-lg p-3 text-sm text-yellow-800">
  ⚡ First Expiry First Out: the system auto-selects batches by earliest expiry. Expired batches are excluded.
</div>

<div class="bg-white rounded-xl border p-5">
  <h3 class="font-semibold mb-3">Record Stock-Out</h3>
  <form method="post" class="grid grid-cols-1 md:grid-cols-3 gap-3">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <div class="md:col-span-2"><label class="text-sm">Medicine *</label>
      <select name="medicine_id" required class="mt-1 w-full border rounded-lg px-3 py-2">
        <option value="">— Select —</option>
        <?php foreach ($meds as $m): ?>
          <option value="<?= (int)$m['id'] ?>" <?= (int)$m['stock']===0?'disabled':'' ?>>
            <?= e($m['medicine_code'].' — '.$m['medicine_name'].' (Stock: '.$m['stock'].')') ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div><label class="text-sm">Quantity *</label><input type="number" min="1" name="quantity" required class="mt-1 w-full border rounded-lg px-3 py-2"></div>
    <div><label class="text-sm">Released Date</label><input type="date" name="released_date" value="<?= date('Y-m-d') ?>" class="mt-1 w-full border rounded-lg px-3 py-2"></div>
    <div class="md:col-span-2"><label class="text-sm">Purpose</label><input name="purpose" class="mt-1 w-full border rounded-lg px-3 py-2" placeholder="e.g. Prescription #1234"></div>
    <div class="md:col-span-3"><label class="text-sm">Remarks</label><input name="remarks" class="mt-1 w-full border rounded-lg px-3 py-2"></div>
    <div class="md:col-span-3"><button class="bg-brand-700 text-white px-4 py-2 rounded-lg">Record Stock-Out</button></div>
  </form>
</div>

<div class="bg-white rounded-xl border overflow-x-auto">
  <div class="p-4 border-b font-semibold">Recent Stock-Out</div>
  <table class="w-full text-sm">
    <thead class="bg-slate-50 text-slate-500"><tr>
      <th class="text-left px-3 py-2">Code</th><th class="text-left px-3 py-2">Date</th>
      <th class="text-left px-3 py-2">Purpose</th><th class="text-left px-3 py-2">By</th>
    </tr></thead>
    <tbody>
    <?php if (!$list): ?><tr><td colspan="4" class="text-center p-6 text-slate-400">No stock-out transactions yet.</td></tr><?php endif; ?>
    <?php foreach ($list as $r): ?>
      <tr class="border-t">
        <td class="px-3 py-2 font-mono"><?= e($r['transaction_code']) ?></td>
        <td class="px-3 py-2"><?= e($r['released_date']) ?></td>
        <td class="px-3 py-2"><?= e($r['purpose'] ?? '—') ?></td>
        <td class="px-3 py-2"><?= e($r['rel']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<div class="flex justify-end gap-1">
  <?php for($i=1;$i<=$pages;$i++): ?>
    <a href="?page=<?= $i ?>" class="px-3 py-1.5 rounded-lg border <?= $i===$page?'bg-brand-700 text-white border-brand-700':'bg-white' ?>"><?= $i ?></a>
  <?php endfor; ?>
</div>
</main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>