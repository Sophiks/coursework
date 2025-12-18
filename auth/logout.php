<?php
require_once '../includes/db_connect.php';
require_once '../includes/functions.php';
startSession();
$_SESSION = array();
session_destroy();
header("location: /museum/index.php");
exit;
?>