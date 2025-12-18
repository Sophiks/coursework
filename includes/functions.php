<?php
require_once 'db_connect.php';
function startSession() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
}
function isAdmin() {
    startSession();
    return isset($_SESSION["loggedin"]) && $_SESSION["role"] === 'admin';
}
function checkAdminAccess() {
    if (!isAdmin()) {
        header("location: ../auth/login.php");
        exit;
    }
}
?>