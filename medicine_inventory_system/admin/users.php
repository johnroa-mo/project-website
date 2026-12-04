<?php
require_once __DIR__ . '/../includes/functions.php';
require_role(['Administrator']);
$pdo = db(); $pageTitle = 'Users';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_verify($_POST['csrf'] ?? null);
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $fn  = trim($_POST['full_name'] ?? '');
        $em  = trim($_POST['email'] ?? '');
        $un  = trim($_POST['username'] ?? '');
        $pw  = $_POST['password'] ?? '';
        $rid = (int)($_POST['role_id'] ?? 0);
        if ($fn && $em && $un && strlen($pw)>=6 && $rid) {
            try {
                $hash = password_hash($pw, PASSWORD_BCRYPT);
                $pdo->prepare("INSERT INTO users (full_name,email,username,password_hash,role_id) VALUES (?,?,?,?,?)")
                    ->execute([$fn,$em,$un,$hash,$rid]);
                log_activity('create_user','user',(int)$pdo->lastInsertId(), $un);
                flash('success','User created.');
            } catch (Throwable $e) { flash('error','Error: '.$e->getMessage()); }
        } else flash('error','All fields required (password ≥ 6 chars).');
    } elseif ($action === 'toggle') {
        $pdo->prepare("UPDATE users SET is_active = 1-is_active WHERE id=? AND id<>?")->execute([(int)$_POST['id'], current_user()['id']]);
        flash('success','User status updated.');
    } elseif ($action === 'reset') {
        $pw = $_POST['password'] ?? '';
        if (strlen($pw)>=6) {
            $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([password_hash($pw, PASSWORD_BCRYPT),(int)$_POST['id']]);
            flash('success','Password reset.');
        } else flash('error','Password too short.');
    }
    redirect(base_url('admin/users.php'));
}

$users = $pdo->query("SELECT u.*, r.role_name FROM users u JOIN roles r ON r.id=u.role_id ORDER BY u.id")->fetchAll();
$roles = $pdo->query("SELECT * FROM roles ORDER BY id")->fetchAll();

include __DIR__ . '/../includes/header.php'; include __DIR__ . '/../includes/sidebar.php';
?>
<div class="lg:pl-64 min-h-screen">
<header class="h-16 bg-white border-b flex items-center px-4 lg:px-6 gap-3">
  <button id="menuBtn" class="lg:hidden p-2 rounded-lg hover:bg-slate-100"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg></button>
  <h1 class="text-lg font-semibold">Users</h1>
  <button onclick="document.getElementById('nuForm').classList.toggle('hidden')" class="ml-auto bg-brand-700 text-white px-3 py-2 rounded-lg text-sm">+ New User</button>
</header>
<main class="p-4 lg:p-6 space-y-4">

<form id="nuForm" method="post" class="hidden bg-white rounded-xl border p-5 grid grid-cols-1 md:grid-cols-3 gap-3">
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="create">
  <div><label class="text-sm">Full Name</label><input name="full_name" required class="mt-1 w-full border rounded-lg px-3 py-2"></div>
  <div><label class="text-sm">Email</label><input type="email" name="email" required class="mt-1 w-full border rounded-lg px-3 py-2"></div>
  <div><label class="text-sm">Username</label><input name="username" required class="mt-1 w-full border rounded-lg px-3 py-2"></div>
  <div><label class="text-sm">Password</label><input type="password" name="password" minlength="6" required class="mt-1 w-full border rounded-lg px-3 py-2"></div>
  <div><label class="text-sm">Role</label>
    <select name="role_id" required class="mt-1 w-full border rounded-lg px-3 py-2">
      <?php foreach ($roles as $r): ?><option value="<?= $r['id'] ?>"><?= e($r['role_name']) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="md:col-span-3"><button class="bg-brand-700 text-white px-4 py-2 rounded-lg">Create</button></div>
</form>

<div class="bg-white rounded-xl border overflow-x-auto">
<table class="w-full text-sm">
  <thead class="bg-slate-50 text-slate-500"><tr>
    <th class="text-left px-3 py-2">Name</th><th class="text-left px-3 py-2">Email / Username</th>
    <th class="text-left px-3 py-2">Role</th><th class="text-left px-3 py-2">Status</th>
    <th class="text-right px-3 py-2">Actions</th>
  </tr></thead>
  <tbody>
  <?php foreach ($users as $u): ?>
    <tr class="border-t">
      <td class="px-3 py-2"><?= e($u['full_name']) ?></td>
      <td class="px-3 py-2"><?= e($u['email']) ?><div class="text-xs text-slate-500"><?= e($u['username']) ?></div></td>
      <td class="px-3 py-2"><?= e($u['role_name']) ?></td>
      <td class="px-3 py-2"><?= $u['is_active']?'<span class="text-xs px-2 py-0.5 rounded-full bg-green-100 text-green-700">ACTIVE</span>':'<span class="text-xs px-2 py-0.5 rounded-full bg-slate-200">INACTIVE</span>' ?></td>
      <td class="px-3 py-2 text-right">
        <?php if ((int)$u['id'] !== (int)current_user()['id']): ?>
        <form method="post" class="inline">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="toggle">
          <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
          <button class="text-brand-700 hover:underline"><?= $u['is_active']?'Deactivate':'Activate' ?></button>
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
<?php include __DIR__ . '/../includes/footer.php'; ?>