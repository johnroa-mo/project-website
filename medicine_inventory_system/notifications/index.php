<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$pdo = db(); $pageTitle = 'Notifications';

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['mark_all'])) {
    csrf_verify($_POST['csrf'] ?? null);
    $pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id=? OR user_id IS NULL")->execute([current_user()['id']]);
    redirect(base_url('notifications/index.php'));
}

$rows = $pdo->prepare("SELECT * FROM notifications WHERE user_id=? OR user_id IS NULL ORDER BY is_read ASC, id DESC LIMIT 100");
$rows->execute([current_user()['id']]); $rows = $rows->fetchAll();

include __DIR__ . '/../includes/header.php'; include __DIR__ . '/../includes/sidebar.php';
?>
<div class="lg:pl-64 min-h-screen">
<header class="h-16 bg-white border-b flex items-center px-4 lg:px-6 gap-3">
  <button id="menuBtn" class="lg:hidden p-2 rounded-lg hover:bg-slate-100"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg></button>
  <h1 class="text-lg font-semibold">Notifications</h1>
  <form method="post" class="ml-auto"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="mark_all" value="1"><button class="text-sm text-brand-700 hover:underline">Mark all read</button></form>
</header>
<main class="p-4 lg:p-6">
<div class="bg-white rounded-xl border divide-y">
  <?php if (!$rows): ?><div class="p-6 text-center text-slate-400">No notifications.</div><?php endif; ?>
  <?php foreach ($rows as $n): ?>
    <div class="p-4 <?= $n['is_read']?'':'bg-brand-50' ?>">
      <div class="flex items-start gap-3">
        <span class="text-xl">
          <?= match($n['type']) {
            'stock_in'=>'⬇️', 'stock_out'=>'⬆️',
            default=>'🔔'
          } ?>
        </span>
        <div class="flex-1">
          <div class="font-medium"><?= e($n['title']) ?></div>
          <div class="text-sm text-slate-600"><?= e($n['message']) ?></div>
          <div class="text-xs text-slate-400 mt-1"><?= e($n['created_at']) ?></div>
        </div>
        <?php if ($n['link']): ?><a href="<?= e($n['link']) ?>" class="text-sm text-brand-700 hover:underline">View</a><?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>
</main>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>