<?php $u = current_user(); $current = basename($_SERVER['PHP_SELF']); ?>
<aside id="sidebar" class="fixed inset-y-0 left-0 z-30 w-64 bg-white border-r border-slate-200 transform -translate-x-full lg:translate-x-0 transition-transform duration-200 flex flex-col">
  <div class="h-16 flex items-center gap-2 px-5 border-b border-slate-200 bg-brand-700 text-white">
    <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>
    <span class="font-semibold">MedInv</span>
  </div>
  <nav class="flex-1 overflow-y-auto p-3 space-y-1 text-sm">
    <a href="<?= base_url('admin/dashboard.php') ?>" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-brand-50 <?= $current==='dashboard.php'?'active':'text-slate-700' ?>">
      <span>📊</span> Dashboard
    </a>
    <p class="pt-3 pb-1 px-3 text-xs uppercase text-slate-400 font-semibold">Inventory</p>
    <a href="<?= base_url('medicines/index.php') ?>" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-brand-50 <?= in_array($current,['index.php']) && strpos($_SERVER['PHP_SELF'],'/medicines/')!==false ?'active':'text-slate-700' ?>">
      <span>💊</span> Medicines
    </a>
    <a href="<?= base_url('inventory/batches.php') ?>" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-brand-50 <?= $current==='batches.php'?'active':'text-slate-700' ?>">
      <span>📦</span> Batches
    </a>
    <?php if (is_staff()): ?>
    <a href="<?= base_url('inventory/stock_in.php') ?>" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-brand-50 <?= $current==='stock_in.php'?'active':'text-slate-700' ?>">
      <span>⬇️</span> Stock In
    </a>
    <a href="<?= base_url('inventory/stock_out.php') ?>" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-brand-50 <?= $current==='stock_out.php'?'active':'text-slate-700' ?>">
      <span>⬆️</span> Stock Out
    </a>
    <?php endif; ?>
    <a href="<?= base_url('inventory/low_stock.php') ?>" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-brand-50 <?= $current==='low_stock.php'?'active':'text-slate-700' ?>">
      <span>⚠️</span> Low Stock
    </a>
    <a href="<?= base_url('inventory/expiration.php') ?>" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-brand-50 <?= $current==='expiration.php'?'active':'text-slate-700' ?>">
      <span>⏰</span> Expiration
    </a>

    <p class="pt-3 pb-1 px-3 text-xs uppercase text-slate-400 font-semibold">Management</p>
    <a href="<?= base_url('suppliers/index.php') ?>" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-brand-50 <?= $current==='index.php' && strpos($_SERVER['PHP_SELF'],'/suppliers/')!==false ?'active':'text-slate-700' ?>">
      <span>🏢</span> Suppliers
    </a>
    <a href="<?= base_url('reports/index.php') ?>" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-brand-50 <?= $current==='index.php' && strpos($_SERVER['PHP_SELF'],'/reports/')!==false ?'active':'text-slate-700' ?>">
      <span>📄</span> Reports
    </a>
    <a href="<?= base_url('notifications/index.php') ?>" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-brand-50 <?= $current==='index.php' && strpos($_SERVER['PHP_SELF'],'/notifications/')!==false ?'active':'text-slate-700' ?>">
      <span>🔔</span> Notifications
      <?php if ($notifCount): ?><span class="ml-auto bg-red-500 text-white text-xs px-2 py-0.5 rounded-full"><?= $notifCount ?></span><?php endif; ?>
    </a>

    <?php if (is_admin()): ?>
    <p class="pt-3 pb-1 px-3 text-xs uppercase text-slate-400 font-semibold">Administration</p>
    <a href="<?= base_url('admin/users.php') ?>" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-brand-50 <?= $current==='users.php'?'active':'text-slate-700' ?>">
      <span>👥</span> Users
    </a>
    <a href="<?= base_url('admin/settings.php') ?>" class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-brand-50 <?= $current==='settings.php'?'active':'text-slate-700' ?>">
      <span>⚙️</span> Settings
    </a>
    <?php endif; ?>
  </nav>
  <div class="border-t border-slate-200 p-3 text-xs text-slate-500">
    <div class="font-medium text-slate-700 truncate"><?= e($u['full_name'] ?? '') ?></div>
    <div class="truncate"><?= e($u['role_name'] ?? '') ?></div>
    <a href="<?= base_url('logout.php') ?>" class="mt-2 inline-block text-red-600 hover:underline">Sign out</a>
  </div>
</aside>
<div id="overlay" class="fixed inset-0 bg-black/40 z-20 hidden lg:hidden"></div>