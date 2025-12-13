<?php

// 1. Start Session Globally
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Connect to Database (PDO)
$_db = new PDO('mysql:dbname=apparel4u;host=localhost', 'root', '', [
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION 
]);
?>