<?php require_once __DIR__.'/includes/functions.php';
redirect(current_user() ? base_url('admin/dashboard.php') : base_url('login.php'));