<?php
require_once __DIR__ . '/../includes/functions.php';
require_role(['Administrator','Pharmacist']);
$pdo = db();
$pageTitle = 'Stock-In';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_verify($_POST['csrf'] ?? null);
    $mid     = (int)($_POST['medicine_id'] ?? 0);
    $batchNo = trim($_POST['batch_number'] ?? '');
    $qty     = (int)($_POST['quantity'] ?? 0);
    $price   = (float)($_POST['purchase_price'] ?? 0);
    $supId   = (int)($_POST['supplier_id'] ?? 0) ?: null;
    $exp     = $_POST['expiration_date'] ?? '';
    $mfg     = $_POST['mfg_date'] ?? null ?: null;
    $rcv     = $_POST['received_date'] ?? date('Y-m-d');
    $remarks = trim($_POST['remarks'] ?? '') ?: null;

    if (!$mid || $qty <= 0 || !$batchNo || !$exp) {
        flash('error','Please fill required fields (medicine, batch, quantity, expiry).');
        redirect(base_url('inventory/stock_in.php'));
    }
    if (strtotime($exp) <= time()) {
        flash('error','Expiration date must be in the future.'); redirect(base_url('inventory/stock_in.php'));
    }

    try {
        $pdo->beginTransaction();
        // Find or create batch
        $st = $pdo->prepare("SELECT * FROM medicine_batches WHERE medicine_id=? AND batch_number=? FOR UPDATE");
        $st->execute([$mid, $batchNo]); $batch = $st->fetch();
        if ($batch) {
            $pdo->prepare("UPDATE medicine_batches SET quantity_received=quantity_received+?, quantity_available=quantity_available+?, expiry_date=?, status='active' WHERE id=?")
                ->execute([$qty, $qty, $exp, $batch['id']]);
            $batchId = (int)$batch['id'];
        } else {
            $pdo->prepare("INSERT INTO medicine_batches (medicine_id,batch_number,supplier_id,quantity_received,quantity_available,purchase_price,mfg_date,expiry_date,received_date) VALUES (?,?,?,?,?,?,?,?,?)")
                ->execute([$mid,$batchNo,$supId,$qty,$qty,$price,$mfg,$exp,$rcv]);
            $batchId = (int)$pdo->lastInsertId();
        }

        // Stock-in header
        $code = generate_code('SI');
        $pdo->prepare("INSERT INTO stock_in (transaction_code,supplier_id,received_by,received_date,remarks,total_cost) VALUES (?,?,?,?,?,?)")
            ->execute([$code,$supId,current_user()['id'],$rcv,$remarks,$qty*$price]);
        $siId = (int)$pdo->lastInsertId();

        $pdo->prepare("INSERT INTO stock_in_items (stock_in_id,medicine_id,batch_id,quantity,purchase_price,expiration_date) VALUES (?,?,?,?,?,?)")
            ->execute([$siId,$mid,$batchId,$qty,$price,$exp]);

        $pdo->prepare("INSERT INTO inventory_transactions (medicine_id,batch_id,transaction_type,quantity,reference_id,reference_type,notes,performed_by) VALUES (?,?,'stock_in',?,?,?,?,?)")
            ->execute([$mid,$batchId,$qty,$siId,'stock_in',$remarks,current_user()['id']]);

        $pdo->commit();
        log_activity('stock_in','stock_in',$siId,$code);
        notify(null,'stock_in','New Stock-In',"$qty units received. Batch $batchNo.",base_url('inventory/batches.php'));
        flash('success',"Stock-in recorded: $code ($qty units).");
    } catch (Throwable $e) {
        $pdo->rollBack();
        flash('error','Stock-in failed: '.$e->getMessage());
    }
    redirect(base_url('inventory/stock_in.php'));
}

$meds = $pdo->query("SELECT id, medicine_code, medicine_name FROM medicines WHERE is_active=1 ORDER BY medicine_name")->fetchAll();
$sups = $pdo->query("SELECT id, supplier_name FROM suppliers WHERE is_active=1")->fetchAll();

$page = max(1,(int)($_GET['page']??1)); $per = 15; $off = ($page-1)*$per;
$total = (int)$pdo->query("SELECT COUNT(*) FROM stock_in")->fetchColumn();
$list = $pdo->query("SELECT si.*, u.full_name AS rcv, s.supplier_name FROM stock_in si LEFT JOIN users u ON u.id=si.received_by LEFT JOIN suppliers s ON s.id=si.supplier_id ORDER BY si.id DESC LIMIT $per OFFSET $off")->fetchAll();
$pages = max(1,(int)ceil($total/$per));

include __DIR__ . '/../includes/header.php'; include __DIR__ . '/../includes/sidebar.php';
?>
<div class="lg:pl-64 min-h-screen">
<header class="h-16 bg-white border-b flex items-center px-4 lg:px-6 gap-3">
  <button id="menuBtn" class="lg:hidden p-2 rounded-lg hover:bg-slate-100"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg></button>
  <h1 class="text-lg font-semibold">Stock-In</h1>
</header>
<main class="p-4 lg:p-6 space-y-6">

<div class="bg-white rounded-xl border p-5">
  <h3 class="font-semibold mb-3">Record Stock-In</h3>
  <form method="post" class="grid grid-cols-1 md:grid-cols-3 gap-3">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <div class="md:col-span-2"><label class="text-sm">Medicine *</label>
      <select name="medicine_id" required class="mt-1 w-full border rounded-lg px-3 py-2">
        <option value="">— Select —</option>
        <?php foreach ($meds as $m): ?><option value="<?= (int)$m['id'] ?>"><?= e($m['medicine_code'].' — '.$m['medicine_name']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div><label class="text-sm">Supplier</label>
      <select name="supplier_id" class="mt-1 w-full border rounded-lg px-3 py-2"><option value="">—</option>
        <?php foreach ($sups as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['supplier_name']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div><label class="text-sm">Batch Number *</label><input name="batch_number" required class="mt-1 w-full border rounded-lg px-3 py-2"></div>
    <div><label class="text-sm">Quantity *</label><input type="number" min="1" name="quantity" required class="mt-1 w-full border rounded-lg px-3 py-2"></div>
    <div><label class="text-sm">Purchase Price</label><input type="number" step="0.01" min="0" name="purchase_price" value="0" class="mt-1 w-full border rounded-lg px-3 py-2"></div>
    <div><label class="text-sm">Manufacturing Date</label><input type="date" name="mfg_date" class="mt-1 w-full border rounded-lg px-3 py-2"></div>
    <div><label class="text-sm">Expiration Date *</label><input type="date" name="expiration_date" required class="mt-1 w-full border rounded-lg px-3 py-2"></div>
    <div><label class="text-sm">Received Date</label><input type="date" name="received_date" value="<?= date('Y-m-d') ?>" class="mt-1 w-full border rounded-lg px-3 py-2"></div>
    <div class="md:col-span-3"><label class="text-sm">Remarks</label><input name="remarks" class="mt-1 w-full border rounded-lg px-3 py-2"></div>
    <div class="md:col-span-3"><button class="bg-brand-700 text-white px-4 py-2 rounded-lg">Record Stock-In</button></div>
  </form>
</div>

<div class="bg-white rounded-xl border overflow-x-auto">
  <div class="p-4 border-b font-semibold">Recent Stock-In Transactions</div>
  <table class="w-full text-sm">
    <thead class="bg-slate-50 text-slate-500"><tr>
      <th class="text-left px-3 py-2">Code</th><th class="text-left px-3 py-2">Supplier</th>
      <th class="text-left px-3 py-2">Date</th><th class="text-right px-3 py-2">Cost</th>
      <th class="text-left px-3 py-2">By</th>
    </tr></thead>
    <tbody>
    <?php if (!$list): ?><tr><td colspan="5" class="text-center p-6 text-slate-400">No stock-in transactions yet.</td></tr><?php endif; ?>
    <?php foreach ($list as $r): ?>
      <tr class="border-t">
        <td class="px-3 py-2 font-mono"><?= e($r['transaction_code']) ?></td>
        <td class="px-3 py-2"><?= e($r['supplier_name'] ?? '—') ?></td>
        <td class="px-3 py-2"><?= e($r['received_date']) ?></td>
        <td class="px-3 py-2 text-right">₱<?= number_format((float)$r['total_cost'],2) ?></td>
        <td class="px-3 py-2"><?= e($r['rcv']) ?></td>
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