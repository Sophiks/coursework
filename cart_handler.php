<?php
ini_set('display_errors', 0);
error_reporting(E_ALL);
session_start();
/** @var mysqli $conn */
require_once 'includes/db_connect.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$action = $_POST['action'] ?? '';
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
$redirect = $_POST['redirect_to'] ?? 'cart.php';

if ($action === 'add' && $id > 0) {
    $stmt = $conn->prepare("SELECT Vartist FROM EKSPONATY WHERE Kod_Eksponata = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0) {
        if (isset($_SESSION['cart'][$id])) {
            $_SESSION['cart'][$id] += $quantity;
        } else {
            $_SESSION['cart'][$id] = $quantity;
        }
    }
    $stmt->close();

} elseif ($action === 'remove' && $id > 0) {
    unset($_SESSION['cart'][$id]);

} elseif ($action === 'update') {
    if (isset($_POST['quantities']) && is_array($_POST['quantities'])) {
        foreach ($_POST['quantities'] as $item_id => $new_qty) {
            $item_id = (int)$item_id;
            $new_qty = (int)$new_qty;
            if ($new_qty > 0) {
                $_SESSION['cart'][$item_id] = $new_qty;
            } else {
                unset($_SESSION['cart'][$item_id]);
            }
        }
    }

} elseif ($action === 'clear') {
    $_SESSION['cart'] = [];
}

header("Location: " . $redirect);
exit();