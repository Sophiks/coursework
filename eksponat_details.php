<?php
/** @var mysqli $conn */
require_once 'includes/header.php';

/**.
 * @param string $file_path
 * @return int
 */
function get_file_version(string $file_path): int {
    $full_path = realpath(__DIR__ . '/../' . $file_path);

    if ($full_path !== false && file_exists($full_path)) {
        return filemtime($full_path);
    }
    return time();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$details = null;
$vystavky_data = [];

if ($id > 0) {
    $sql_details = "SELECT 
                        E.Kod_Eksponata, E.Nazva, E.Opys, E.Vartist, E.Data_Stvorennya, E.Photo_Path,
                        K.Nazva_Kategorii, 
                        A.PIB_Avtora, 
                        Z.Nazva_Zalu
                    FROM EKSPONATY E
                    JOIN KATEGORII K ON E.Kod_Kategorii = K.Kod_Kategorii
                    LEFT JOIN AVTORY A ON E.Kod_Avtora = A.Kod_Avtora
                    JOIN ZALY Z ON E.Kod_Zalu = Z.Kod_Zalu
                    WHERE E.Kod_Eksponata = ?";

    $stmt_details = $conn->prepare($sql_details);
    $stmt_details->bind_param("i", $id);
    $stmt_details->execute();
    $result_details = $stmt_details->get_result();
    $details = $result_details->fetch_assoc();
    $stmt_details->close();

    if ($details) {
        $sql_vystavky = "SELECT 
                            V.Nazva_Vystavky, V.Data_Pochatku, V.Data_Zakinchennya
                        FROM ROZMISHCHENNYA R
                        JOIN VYSTAVKY V ON R.Kod_Vystavky = V.Kod_Vystavky
                        WHERE R.Kod_Eksponata = ?
                        ORDER BY V.Data_Pochatku DESC";
        $stmt_vystavky = $conn->prepare($sql_vystavky);
        $stmt_vystavky->bind_param("i", $id);
        $stmt_vystavky->execute();
        $result_vystavky = $stmt_vystavky->get_result();
        $vystavky_data = $result_vystavky->fetch_all(MYSQLI_ASSOC);
        $stmt_vystavky->close();
    }
}
?>

    <style>
        h2 {
            font-family: 'Playfair Display', serif;
            color: #384F49;
            border-bottom: 2px solid #B6A78C;
            padding-bottom: 10px;
            margin-bottom: 30px;
        }

        h3 {
            font-family: 'Playfair Display', serif;
            color: #384F49;
            border-bottom: 1px solid #EAEAEA;
            padding-bottom: 5px;
            margin-top: 40px;
            margin-bottom: 15px;
        }
        .eksp-gallery {
            display: flex;
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            border-top: 5px solid #B6A78C;
            margin-bottom: 40px;
        }
        .gallery-image-block {
            width: 45%;
            min-height: 450px;
            background-color: #F8F8F8;
            background-size: cover;
            background-position: center;
            position: relative;
        }
        .gallery-content-block {
            width: 55%;
            padding: 30px;
            text-align: left;
        }

        .meta-group {
            margin-bottom: 20px;
            padding: 10px;
            border: 1px solid #EAEAEA;
            border-left: 3px solid #5C7474;
            border-radius: 4px;
        }

        .meta-group div {
            margin-bottom: 8px;
        }

        .meta-label {
            font-weight: 700;
            color: #5C7474;
            display: inline-block;
            min-width: 120px;
        }

        .meta-value {
            color: #384F49;
            font-weight: 600;
        }

        .opys-block {
            margin-top: 30px;
            border-top: 1px solid #EAEAEA;
            padding-top: 20px;
        }
        .vystavky-table {
            width: 100%;
            border-collapse: collapse;
            background-color: white;
        }

        .vystavky-table th {
            background-color: #F8F8F8;
            color: #5C7474;
            padding: 12px;
            border-bottom: 2px solid #EAEAEA;
            text-align: left;
        }

        .vystavky-table td {
            padding: 10px;
            border-bottom: 1px dashed #EAEAEA;
        }

        .back-button {
            background-color: #B6A78C;
            color: white;
            text-decoration: none;
            padding: 10px 18px;
            border-radius: 20px;
            display: inline-block;
            margin-bottom: 20px;
            font-weight: 700;
            border: 2px solid #B6A78C;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .back-button:hover {
            background-color: transparent;
            color: #384F49;
        }

        /* Стилі для секції покупки */
        .buy-section {
            margin-top: 25px;
            padding: 20px;
            background-color: #F9F9F9;
            border-radius: 8px;
            border: 1px solid #EAEAEA;
            border-left: 5px solid #384F49;
        }

        .buy-btn {
            background-color: #384F49;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 4px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
            font-size: 1.1em;
        }

        .buy-btn:hover {
            background-color: #5C7474;
            transform: scale(1.02);
        }

        .qty-input {
            padding: 10px;
            width: 60px;
            border: 1px solid #CCC;
            border-radius: 4px;
            margin-right: 10px;
            font-size: 1em;
        }
    </style>

<?php if ($details): ?>

    <a href="/museum/eksponaty.php" class="back-button">
        Повернутися до Каталогу
    </a>

    <h2>Експонат: <?php echo htmlspecialchars($details['Nazva']); ?></h2>

    <div class="eksp-gallery">

        <?php
        $photo_path_base = $details['Photo_Path'];

        $image_style = "background-color: #EAEAEA;";
        $has_photo = false;

        if ($photo_path_base) {
            $version = get_file_version($photo_path_base);
            $photo_path_display = $photo_path_base . '?v=' . $version;
            $image_style = "background-image: url('/museum" . htmlspecialchars($photo_path_display) . "');";
            $has_photo = true;
        }
        ?>

        <div class="gallery-image-block" style="<?php echo $image_style; ?>">
            <?php if (!$has_photo): ?>
                <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); color: #A0A0A0; font-size: 1.5em;">
                    Фото відсутнє
                </div>
            <?php endif; ?>
        </div>

        <div class="gallery-content-block">
            <h3>Основні характеристики</h3>

            <div class="meta-group">
                <div>
                    <span class="meta-label">Категорія:</span>
                    <span class="meta-value"><?php echo htmlspecialchars($details['Nazva_Kategorii']); ?></span>
                </div>
                <div>
                    <span class="meta-label">Автор / Джерело:</span>
                    <span class="meta-value"><?php echo htmlspecialchars(isset($details['PIB_Avtora']) ? $details['PIB_Avtora'] : 'Невідомий'); ?></span>
                </div>
                <div>
                    <span class="meta-label">Рік / Період:</span>
                    <span class="meta-value"><?php echo htmlspecialchars($details['Data_Stvorennya']); ?></span>
                </div>
            </div>

            <div class="meta-group">
                <div>
                    <span class="meta-label">Місцезнаходження:</span>
                    <span class="meta-value"><?php echo htmlspecialchars($details['Nazva_Zalu']); ?></span>
                </div>
                <div>
                    <span class="meta-label">Оціночна вартість:</span>
                    <span class="meta-value" style="color: #384F49; font-size: 1.2em;">
                        <?php echo number_format($details['Vartist'], 2, '.', ' '); ?> грн
                    </span>
                </div>
            </div>

            <div class="buy-section">
                <form method="POST" action="/museum/cart_handler.php">
                    <input type="hidden" name="id" value="<?php echo $details['Kod_Eksponata']; ?>">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="redirect_to" value="/museum/cart.php">

                    <p style="margin: 0 0 15px 0; font-weight: bold; color: #5C7474;">Придбати цей експонат у колекцію:</p>

                    <div style="display: flex; align-items: center;">
                        <input type="number" name="quantity" class="qty-input" value="1" min="1">
                        <button type="submit" class="buy-btn">
                            🛒 Додати в кошик
                        </button>
                    </div>
                </form>
            </div>

            <div class="opys-block">
                <h3>Детальний опис</h3>
                <p><?php echo nl2br(htmlspecialchars(isset($details['Opys']) ? $details['Opys'] : 'Опис відсутній.')); ?></p>
            </div>

        </div>
    </div>

    <h3>Історія участі у виставках (<?php echo count($vystavky_data); ?>)</h3>

    <?php if (!empty($vystavky_data)): ?>
        <table class="vystavky-table">
            <thead>
            <tr>
                <th>Назва Виставки</th>
                <th>Дата Початку</th>
                <th>Дата Закінчення</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($vystavky_data as $vystavka): ?>
                <tr>
                    <td><?php echo htmlspecialchars($vystavka['Nazva_Vystavky']); ?></td>
                    <td><?php echo htmlspecialchars($vystavka['Data_Pochatku']); ?></td>
                    <td><?php echo htmlspecialchars(isset($vystavka['Data_Zakinchennya']) ? $vystavka['Data_Zakinchennya'] : 'Триває'); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>Цей експонат ще не брав участі в тематичних виставках.</p>
    <?php endif; ?>

<?php else: ?>
    <h2>Експонат не знайдено.</h2>
    <p>Перевірте коректність посилання.</p>
<?php endif; ?>

<?php
$conn->close();
require_once 'includes/footer.php';
?>