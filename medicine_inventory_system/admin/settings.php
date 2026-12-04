<?php
require_once __DIR__ . '/../includes/functions.php';
require_role(['Administrator']);
$pdo = db(); $pageTitle = 'Settings';
$cats = $pdo->query("SELECT * FROM categories ORDER BY category_name")->fetchAll();

if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_verify($_POST['csrf'] ?? null);
    if (($_POST['action'] ?? '') === 'add_cat') {
        $n = trim($_POST['category_name'] ?? '');
        if ($n) {
            try { $pdo->prepare("INSERT INTO categories (category_name,description) VALUES (?,?)")->execute([$n, trim($_POST['description'] ?? '')?:null]); flash('success','Category added.'); }
            catch (Throwable $e) { flash('error','Category exists.'); }
        }
    } elseif (($_POST['action'] ?? '') === 'del_cat') {
        $pdo->prepare("DELETE FROM categories WHERE id=?")->execute([(int)$_POST['id']]);
        flash('success','Category removed.');
    }
    redirect(base_url('admin/settings.php'));
}
include __DIR__ . '/../includes/header.php'; include __DIR__ . '/../includes/sidebar.php';
?>
<div class="lg:pl-64 min-h-screen">
<header class="h-16 bg-white border-b flex items-center px-4 lg:px-6"><h1 class="text-lg font-semibold">Settings</h1></header>
<main class="p-4 lg:p-6 grid md:grid-cols-2 gap-6">
<div class="bg-white rounded-xl border p-5">
  <h3 class="font-semibold mb-3">Medicine Categories</h3>
  <form method="post" class="flex gap-2 mb-4">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="add_cat">
    <input name="category_name" required placeholder="Category name" class="flex-1 px-3 py-2 border rounded-lg">
    <button class="bg-brand-700 text-white px-3 rounded-lg">Add</button>
  </form>
  <ul class="divide-y">
    <?php foreach ($cats as $c): ?>
      <li class="py-2 flex items-center justify-between">
        <span><?= e($c['category_name']) ?></span>
        <form method="post" onsubmit="return confirm('Delete category?');">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
          <input type="hidden" name="action" value="del_cat">
          <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
          <button class="text-red-600 text-sm hover:underline">Delete</button>
        </form>
      </li>
    <?php endforeach; ?>
  </ul>
</div>

<div class="bg-white rounded-xl border p-5">
  <h3 class="font-semibold mb-3">System Information</h3>
  <dl class="text-sm space-y-2">
    <div class="flex justify-between"><dt class="text-slate-500">PHP Version</dt><dd><?= PHP_VERSION ?></dd></div>
    <div class="flex justify-between"><dt class="text-slate-500">Database</dt><dd><?= DB_NAME ?></dd></div>
    <div class="flex justify-between"><dt class="text-slate-500">Logged in as</dt><dd><?= e(current_user()['full_name']) ?> (<?= e(current_user()['role_name']) ?>)</dd></div>
  </dl>
</div>
</main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>