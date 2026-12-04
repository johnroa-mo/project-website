<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) redirect(base_url('admin/dashboard.php'));

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf'] ?? null);
    $id = trim($_POST['identity'] ?? '');
    $pw = $_POST['password'] ?? '';
    if ($id === '' || $pw === '') $error = 'Please enter your credentials.';
    elseif (attempt_login($id, $pw)) redirect(base_url('admin/dashboard.php'));
    else $error = 'Invalid credentials or inactive account.';
}
$title = 'Login';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login • Medicine Inventory System</title>
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = { theme: { extend: { colors: {
  brand: { 50:'#eff6ff',100:'#dbeafe',200:'#bfdbfe',300:'#93c5fd',400:'#60a5fa',
           500:'#3b82f6',600:'#2563eb',700:'#1d4ed8',800:'#1e40af',900:'#1e3a8a' }
}}}}
</script>
</head>
<body class="min-h-screen bg-gradient-to-br from-brand-700 to-brand-900 flex items-center justify-center p-4">
<div class="w-full max-w-md bg-white rounded-2xl shadow-xl p-8">
  <div class="text-center mb-6">
    <div class="w-14 h-14 mx-auto rounded-full bg-brand-100 text-brand-700 flex items-center justify-center text-2xl">💊</div>
    <h1 class="mt-3 text-2xl font-bold text-slate-800">Medicine Inventory</h1>
    <p class="text-sm text-slate-500">Sign in to continue</p>
  </div>

  <?php if ($error): ?>
    <div class="mb-4 p-3 rounded-lg bg-red-50 text-red-700 text-sm"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="post" class="space-y-4">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <div>
      <label class="text-sm font-medium text-slate-700">Email or Username</label>
      <input name="identity" required class="mt-1 w-full rounded-lg border-slate-300 border px-3 py-2.5 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 outline-none">
    </div>
    <div>
      <label class="text-sm font-medium text-slate-700">Password</label>
      <input type="password" name="password" required class="mt-1 w-full rounded-lg border-slate-300 border px-3 py-2.5 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 outline-none">
    </div>
    <button class="w-full bg-brand-700 hover:bg-brand-800 text-white font-medium py-2.5 rounded-lg">Sign in</button>
  </form>

  <!-- NEW: Register section -->
  <div class="mt-6 flex items-center gap-3">
    <div class="flex-1 h-px bg-slate-200"></div>
    <span class="text-xs text-slate-400">OR</span>
    <div class="flex-1 h-px bg-slate-200"></div>
  </div>

  <a href="<?= base_url('register.php') ?>"
     class="mt-4 flex items-center justify-center gap-2 w-full border-2 border-brand-700 text-brand-700 hover:bg-brand-50 font-medium py-2.5 rounded-lg transition">
    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
    </svg>
    Create an Account
  </a>

  <p class="mt-4 text-xs text-slate-400 text-center">Default: admin@medinv.com / Admin@123</p>
</div>
</body></html>