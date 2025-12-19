<?php
require '../../_base.php';

/*
 | Secure Logout
 | - Unset all session variables
 | - Destroy session
 | - Regenerate session ID
*/

$_SESSION = [];

if (session_id() !== '') {
    session_destroy();
}

session_regenerate_id(true);

// Redirect to homepage
redirect('/Apparel4U/index.php');
exit;
