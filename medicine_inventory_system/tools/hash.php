<?php
// tools/hash.php — run once at http://localhost/medicine_inventory_system/tools/hash.php
require_once __DIR__ . '/../config/database.php';
$passwords = [
  'admin@medinv.com'      => 'Admin@123',
  'pharmacist@medinv.com' => 'Staff@123',
  'viewer@medinv.com'     => 'Viewer@123',
];
foreach ($passwords as $email => $pw) {
    $hash = password_hash($pw, PASSWORD_BCRYPT);
    db()->prepare("UPDATE users SET password_hash=? WHERE email=?")->execute([$hash,$email]);
    echo "Updated: $email → $pw<br>";
}
echo "<br><strong>Done. Delete tools/hash.php now.</strong>";