<?php
require '../../_base.php';

session_start();

/* Destroy session */
$_SESSION = [];
session_destroy();

/* Delete remember-me cookies */
setcookie('user_id', '', time() - 3600, '/');
setcookie('role', '', time() - 3600, '/');
setcookie('email', '', time() - 3600, '/');

/* Redirect */
redirect('/Apparel4U/index.php');
exit;
