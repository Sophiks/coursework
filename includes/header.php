<?php
require_once 'db_connect.php';
require_once 'functions.php';
startSession();
$current_page = basename($_SERVER['PHP_SELF']);
$nav_items = [
        'Головна' => 'index.php',
        'Зали' => 'zaly.php',
        'Автори' => 'avtory.php',
        'Експонати' => 'eksponaty.php',
        'Виставки' => 'vystavky.php'
];

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$cart_item_count = array_sum($_SESSION['cart']);

?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Музей Моди</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Roboto', sans-serif;
            background-color: #FFFFFF;
            color: #333333;
            margin: 0;
            padding: 0;
            line-height: 1.6;
        }

        main {
            padding: 30px 5%;
            min-height: 70vh;
            max-width: 1300px;
            margin: 0 auto;
        }

        header {
            background-color: #FFFFFF;
            border-bottom: 2px solid #B6A78C;
            color: #384F49;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            position: relative;
            z-index: 100;
        }
        .header-container {
            max-width: 1300px;
            margin: 0 auto;
            padding: 15px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        header h1 {
            font-family: 'Playfair Display', serif;
            margin: 0;
            font-size: 2.2em;
            letter-spacing: 1px;
            color: #384F49;
        }

        nav {
            display: flex;
            gap: 25px;
            position: relative;
            z-index: 110;
        }

        nav a {
            color: #5C7474;
            text-decoration: none;
            font-weight: 500;
            padding: 8px 0;
            border-bottom: 2px solid transparent;
            transition: all 0.3s;
            font-size: 1.05em;
        }

        nav a:hover {
            color: #384F49;
            border-bottom: 2px solid #B6A78C;
        }
        nav a.active {
            color: #384F49;
            font-weight: 700;
            border-bottom: 3px solid #B6A78C;
        }
        .auth-area {
            display: flex;
            align-items: center;
            gap: 15px;
            position: relative;
            z-index: 110;
        }

        .welcome {
            color: #5C7474;
            font-style: italic;
            font-size: 0.95em;
        }

        .auth-btn, .admin-link {
            padding: 8px 15px;
            border-radius: 4px;
            text-decoration: none;
            font-weight: bold;
            transition: background-color 0.3s;
            white-space: nowrap;
        }
        .auth-btn.login {
            color: #384F49;
        }

        .auth-btn.login:hover {
            background-color: #384F49;
            color: white;
        }

        .auth-btn.logout {
            background-color: #C62828;
            color: white;
        }

        .admin-link {
            background-color: #384F49;
            color: white !important;
        }

        h2 {
            font-family: 'Playfair Display', serif;
            color: #384F49;
            border-bottom: 2px solid #EAEAEA;
            padding-bottom: 10px;
            margin-bottom: 25px;
        }

        footer {
            background-color: #F8F8FF;
            color: #555555;
            padding: 15px 5%;
            margin-top: 40px;
            text-align: center;
            border-top: 1px solid #EAEAEA;
        }

        /* Стиль для кошика (можна додати в окремий CSS) */
        .cart-link {
            color: #B6A78C;
            font-weight: 700 !important;
        }
        .cart-link:hover {
            color: #384F49;
            border-bottom: 2px solid #B6A78C;
        }
    </style>
</head>
<body>
<header>
    <div class="header-container">
        <h1>Музей Моди</h1>
        <nav>
            <?php foreach ($nav_items as $title => $file_name): ?>
                <?php
                $active_class = (basename($_SERVER['PHP_SELF']) == $file_name) ? 'active' : '';
                ?>
                <a href="/museum/<?php echo $file_name; ?>" class="<?php echo $active_class; ?>">
                    <?php echo $title; ?>
                </a>
            <?php endforeach; ?>

            <a href="/museum/cart.php" class="cart-link <?php echo (basename($_SERVER['PHP_SELF']) == 'cart.php') ? 'active' : ''; ?>">
                🛒 Кошик (<?php echo $cart_item_count; ?>)
            </a>
        </nav>
        <div class="auth-area">
            <?php if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true): ?>
                <span class="welcome"> <?php echo htmlspecialchars($_SESSION["login"]); ?></span>

                <?php if (isAdmin()): ?>
                    <a href="/museum/admin/dashboard.php" class="admin-link">Панель Адміна</a>
                <?php endif; ?>

                <a href="/museum/auth/logout.php" class="auth-btn logout">Вийти</a>
            <?php else: ?>
                <a href="/museum/auth/login.php" class="auth-btn login">Увійти</a>
            <?php endif; ?>
        </div>
    </div>
</header>
<main>