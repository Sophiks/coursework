<?php
/** @var mysqli $conn */
require_once 'includes/header.php';

function get_file_version(string $file_path): int {
    $full_path = realpath(__DIR__ . '/../' . $file_path);
    if ($full_path !== false && file_exists($full_path)) {
        return filemtime($full_path);
    }
    return time();
}

$cart = $_SESSION['cart'] ?? [];
$display_items = [];
$total_sum = 0;

if (!empty($cart)) {
    $ids = array_keys($cart);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $sql = "SELECT Kod_Eksponata, Nazva, Vartist, Photo_Path 
            FROM EKSPONATY 
            WHERE Kod_Eksponata IN ($placeholders)";

    $stmt = $conn->prepare($sql);
    $types = str_repeat('i', count($ids));
    $stmt->bind_param($types, ...$ids);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $id = $row['Kod_Eksponata'];
        $qty = $cart[$id];
        $subtotal = $row['Vartist'] * $qty;
        $total_sum += $subtotal;

        $display_items[] = [
                'id' => $id,
                'name' => $row['Nazva'],
                'price' => $row['Vartist'],
                'photo' => $row['Photo_Path'],
                'qty' => $qty,
                'subtotal' => $subtotal
        ];
    }
    $stmt->close();
}
?>

    <style>
        .cart-container {
            background-color: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 5px 25px rgba(0, 0, 0, 0.08);
            margin-bottom: 50px;
        }

        .cart-title {
            font-family: 'Playfair Display', serif;
            color: #384F49;
            border-bottom: 2px solid #B6A78C;
            padding-bottom: 15px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .cart-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }

        .cart-table th {
            text-align: left;
            padding: 15px;
            background-color: #F8F8F8;
            color: #5C7474;
            text-transform: uppercase;
            font-size: 0.85em;
            letter-spacing: 1px;
            border-bottom: 2px solid #EAEAEA;
        }

        .cart-table td {
            padding: 20px 15px;
            border-bottom: 1px solid #F0F0F0;
            vertical-align: middle;
        }

        .item-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .item-photo {
            width: 60px;
            height: 60px;
            background-size: cover;
            background-position: center;
            border-radius: 4px;
            border: 1px solid #EAEAEA;
        }

        .qty-input {
            width: 60px;
            padding: 8px;
            border: 1px solid #B6A78C;
            border-radius: 4px;
            text-align: center;
            background-color: #f9f9f9;
        }

        .subtotal-text {
            font-weight: 700;
            color: #384F49;
        }

        .remove-link {
            color: #C62828;
            text-decoration: none;
            font-weight: bold;
            font-size: 0.9em;
            transition: color 0.3s;
            background: none;
            border: none;
            cursor: pointer;
        }

        .remove-link:hover {
            color: #ff0000;
        }

        .cart-footer {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding-top: 20px;
            border-top: 2px solid #F0F0F0;
        }

        .total-box {
            text-align: right;
        }

        .total-label {
            color: #5C7474;
            font-size: 1.1em;
        }

        .total-amount {
            font-size: 2em;
            font-family: 'Playfair Display', serif;
            color: #384F49;
            font-weight: 700;
            margin: 10px 0;
        }

        .btns-group {
            display: flex;
            gap: 15px;
        }

        .btn {
            padding: 12px 25px;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 700;
            transition: all 0.3s;
            cursor: pointer;
            border: 2px solid transparent;
            display: inline-block;
        }

        .btn-secondary {
            background-color: transparent;
            border-color: #B6A78C;
            color: #384F49;
        }

        .btn-secondary:hover {
            background-color: #B6A78C;
            color: white;
        }

        .btn-primary {
            background-color: #384F49;
            color: white;
        }

        .btn-primary:hover {
            background-color: #5C7474;
        }

        .btn-danger {
            background-color: #C62828;
            color: white;
            font-size: 0.9em;
        }

        .empty-cart-msg {
            text-align: center;
            padding: 50px 0;
        }
    </style>

    <div class="cart-container">
        <h2 class="cart-title">🛒 Кошик експонатів</h2>

        <?php if (empty($display_items)): ?>
            <div class="empty-cart-msg">
                <p style="font-size: 1.2em; color: #5C7474; margin-bottom: 25px;">Ваш кошик наразі порожній.</p>
                <a href="/museum/eksponaty.php" class="btn btn-primary">Повернутися до каталогу</a>
            </div>
        <?php else: ?>

            <form action="/museum/cart_handler.php" method="POST" id="cart-form">
                <input type="hidden" name="action" value="update">

                <table class="cart-table">
                    <thead>
                    <tr>
                        <th>Експонат</th>
                        <th>Ціна</th>
                        <th>Кількість</th>
                        <th>Сума</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($display_items as $item): ?>
                        <tr>
                            <td>
                                <div class="item-info">
                                    <?php
                                    $photo_base = $item['photo'];
                                    if ($photo_base) {
                                        $v = get_file_version($photo_base);
                                        $img_url = '/museum' . $photo_base . '?v=' . $v;
                                        $style = "background-image: url('$img_url');";
                                    } else {
                                        $style = "background-color: #EEE;";
                                    }
                                    ?>
                                    <div class="item-photo" style="<?php echo $style; ?>"></div>
                                    <div>
                                        <div style="font-weight: 700; color: #384F49;"><?php echo htmlspecialchars($item['name']); ?></div>
                                        <div style="font-size: 0.8em; color: #AAA;">ID: <?php echo $item['id']; ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo number_format($item['price'], 2, '.', ' '); ?> грн</td>
                            <td>
                                <input type="number" name="quantities[<?php echo $item['id']; ?>]"
                                       value="<?php echo $item['qty']; ?>" min="1" max="10" class="qty-input" readonly>
                            </td>
                            <td class="subtotal-text"><?php echo number_format($item['subtotal'], 2, '.', ' '); ?> грн</td>
                            <td>
                                <form action="/museum/cart_handler.php" method="POST" style="margin:0; padding:0;">
                                    <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                    <input type="hidden" name="action" value="remove">
                                    <button type="submit" class="remove-link">
                                        Видалити
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="cart-footer">
                    <div class="btns-group">
                        <a href="/museum/eksponaty.php" class="btn btn-secondary">Додати ще експонати</a>
                    </div>

                    <div class="total-box">
                        <div class="total-label">Загальна вартість:</div>
                        <div class="total-amount"><?php echo number_format($total_sum, 2, '.', ' '); ?> грн</div>

                        <div style="margin-top: 20px; display: flex; gap: 10px; justify-content: flex-end;">
                            <button type="submit" name="action" value="clear" class="btn btn-danger"
                                    onclick="return confirm('Ви впевнені, що хочете очистити весь кошик?')">
                                Очистити кошик
                            </button>
                            <a href="#" class="btn btn-primary" onclick="alert('Замовлення прийнято в обробку. Наш адміністратор зв\'яжеться з вами!')">
                                Оформити замовлення
                            </a>

                        </div>
                    </div>
                </div>
            </form>

        <?php endif; ?>
    </div>

<?php
$conn->close();
require_once 'includes/footer.php';
?>