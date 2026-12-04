<?php
require_once __DIR__ . '/includes/functions.php';
if (current_user()) redirect(base_url('admin/dashboard.php'));

$errors = [];
$success = false;
$form = ['full_name'=>'','email'=>'','username'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify($_POST['csrf'] ?? null);
    $form['full_name'] = trim($_POST['full_name'] ?? '');
    $form['email']     = trim($_POST['email'] ?? '');
    $form['username']  = trim($_POST['username'] ?? '');
    $pw                = $_POST['password'] ?? '';
    $pw2               = $_POST['password_confirm'] ?? '';

    // Validation
    if ($form['full_name'] === '')                          $errors[] = 'Full name is required.';
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL))  $errors[] = 'A valid email is required.';
    if (!preg_match('/^[a-zA-Z0-9_.]{3,30}$/', $form['username'])) $errors[] = 'Username: 3–30 characters (letters, numbers, _ and . only).';
    if (strlen($pw) < 6)                                    $errors[] = 'Password must be at least 6 characters.';
    if ($pw !== $pw2)                                       $errors[] = 'Passwords do not match.';

    if (!$errors) {
        $pdo = db();
        // Uniqueness
        $st = $pdo->prepare("SELECT id FROM users WHERE email=? OR username=? LIMIT 1");
        $st->execute([$form['email'], $form['username']]);
        if ($st->fetch()) {
            $errors[] = 'Email or username already taken.';
        } else {
            // Always create as Viewer (role_id = 3). Admin can upgrade later.
            $roleId = (int)$pdo->query("SELECT id FROM roles WHERE role_name='Viewer'")->fetchColumn();
            if (!$roleId) $roleId = 3;
            $hash = password_hash($pw, PASSWORD_BCRYPT);
            $st = $pdo->prepare("INSERT INTO users (full_name,email,username,password_hash,role_id) VALUES (?,?,?,?,?)");
            $st->execute([$form['full_name'],$form['email'],$form['username'],$hash,$roleId]);
            $uid = (int)$pdo->lastInsertId();
            $pdo->prepare("INSERT INTO activity_logs (user_id,action,entity,entity_id,description,ip_address) VALUES (?,?,?,?,?,?)")
                ->execute([$uid,'self_register','user',$uid,'Self-registration (Viewer)',$uid,$_SERVER['REMOTE_ADDR'] ?? null]);
            $success = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Register • Medicine Inventory System</title>
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = { theme: { extend: { colors: {
  brand: { 50:'#eff6ff',100:'#dbeafe',200:'#bfdbfe',300:'#93c5fd',400:'#60a5fa',
           500:'#3b82f6',600:'#2563eb',700:'#1d4ed8',800:'#1e40af',900:'#1e3a8a' }
}}}}
</script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="min-h-screen bg-gradient-to-br from-brand-700 to-brand-900 flex items-center justify-center p-4">
<div class="w-full max-w-md bg-white rounded-2xl shadow-xl p-8">
  <div class="text-center mb-6">
    <div class="w-14 h-14 mx-auto rounded-full bg-brand-100 text-brand-700 flex items-center justify-center text-2xl">💊</div>
    <h1 class="mt-3 text-2xl font-bold text-slate-800">Create Account</h1>
    <p class="text-sm text-slate-500">New accounts are created as <strong>Viewer</strong> role</p>
  </div>

  <?php if ($errors): ?>
    <div class="mb-4 p-3 rounded-lg bg-red-50 text-red-700 text-sm">
      <ul class="list-disc pl-4 space-y-1">
        <?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="post" class="space-y-3">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <div>
      <label class="text-sm font-medium text-slate-700">Full Name</label>
      <input name="full_name" required value="<?= e($form['full_name']) ?>"
             class="mt-1 w-full rounded-lg border-slate-300 border px-3 py-2.5 focus:ring-2 focus:ring-brand-500 outline-none">
    </div>
    <div>
      <label class="text-sm font-medium text-slate-700">Email</label>
      <input type="email" name="email" required value="<?= e($form['email']) ?>"
             class="mt-1 w-full rounded-lg border-slate-300 border px-3 py-2.5 focus:ring-2 focus:ring-brand-500 outline-none">
    </div>
    <div>
      <label class="text-sm font-medium text-slate-700">Username</label>
      <input name="username" required value="<?= e($form['username']) ?>"
             class="mt-1 w-full rounded-lg border-slate-300 border px-3 py-2.5 focus:ring-2 focus:ring-brand-500 outline-none">
    </div>
    <div>
      <label class="text-sm font-medium text-slate-700">Password</label>
      <input type="password" name="password" required minlength="6"
             class="mt-1 w-full rounded-lg border-slate-300 border px-3 py-2.5 focus:ring-2 focus:ring-brand-500 outline-none">
    </div>
    <div>
      <label class="text-sm font-medium text-slate-700">Confirm Password</label>
      <input type="password" name="password_confirm" required minlength="6"
             class="mt-1 w-full rounded-lg border-slate-300 border px-3 py-2.5 focus:ring-2 focus:ring-brand-500 outline-none">
    </div>
    <button class="w-full bg-brand-700 hover:bg-brand-800 text-white font-medium py-2.5 rounded-lg mt-2">Register</button>
  </form>

  <p class="mt-4 text-sm text-slate-500 text-center">
    Already have an account?
    <a href="<?= base_url('login.php') ?>" class="text-brand-700 font-medium hover:underline">Sign in</a>
  </p>
</div>

<?php if ($success): ?>
<script>
Swal.fire({
  icon:'success',
  title:'Account created!',
  text:'You can now sign in with your credentials.',
  confirmButtonColor:'#1d4ed8',
  confirmButtonText:'Go to Login'
}).then(() => window.location = <?= json_encode(base_url('login.php')) ?>);
</script>
<?php endif; ?>
</body>
</html>