<?php
/** @var mysqli $conn */
require_once 'includes/header.php';

/**
 * * @param string $file_path
 * @return int
 */
function get_file_version(string $file_path): int {
    $full_path = realpath(__DIR__ . '/../' . $file_path);

    if ($full_path !== false && file_exists($full_path)) {
        return filemtime($full_path);
    }
    return time();
}

$filter_category_id = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
$where_clause = '';
$params = [];
$types = '';

if ($filter_category_id > 0) {
    $where_clause = " WHERE E.Kod_Kategorii = ?";
    $params[] = $filter_category_id;
    $types = 'i';
}

$sql = "SELECT 
            E.Kod_Eksponata, E.Nazva, E.Data_Stvorennya, E.Opys, E.Vartist, E.Photo_Path,
            K.Nazva_Kategorii, A.PIB_Avtora
        FROM EKSPONATY E
        JOIN KATEGORII K ON E.Kod_Kategorii = K.Kod_Kategorii
        LEFT JOIN AVTORY A ON E.Kod_Avtora = A.Kod_Avtora
        " . $where_clause . "
        ORDER BY E.Nazva ASC";

$stmt = $conn->prepare($sql);

if ($types) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$categories_query = "SELECT Kod_Kategorii, Nazva_Kategorii FROM KATEGORII ORDER BY Nazva_Kategorii";
$categories_stmt = $conn->prepare($categories_query);
$categories_stmt->execute();
$categories_result = $categories_stmt->get_result();
?>

    <style>
        h2 {
            font-family: 'Playfair Display', serif;
            color: #384F49;
            border-bottom: 2px solid #B6A78C;
            padding-bottom: 10px;
            margin-bottom: 25px;
        }
        .filter-bar {
            background-color: #FDFDFD;
            padding: 15px;
            border: 1px solid #EAEAEA;
            border-radius: 4px;
            margin-bottom: 30px;
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .filter-bar select {
            padding: 8px 12px;
            border-radius: 4px;
            border: 1px solid #A0A0A0;
            font-size: 1em;
            color: #384F49;
        }
        .eksp-list {
            display: grid;
            gap: 20px;
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }

        .eksp-item {
            display: flex;
            border-bottom: 1px solid #EAEAEA;
            padding-bottom: 20px;
            padding-top: 10px;
            transition: background-color 0.3s;
        }

        .eksp-item:last-child {
            border-bottom: none;
            padding-bottom: 10px;
        }

        .eksp-item:hover {
            background-color: #F9F9F9;
        }
        .item-image {
            width: 120px;
            height: 120px;
            min-width: 120px;
            margin-right: 20px;
            background-color: #EAEAEA;
            background-size: cover;
            background-position: center;
            border: 1px solid #D0D0D0;
            border-radius: 4px;
        }

        .item-content {
            flex-grow: 1;
        }

        .item-content h3 {
            font-family: 'Playfair Display', serif;
            color: #384F49;
            margin-top: 0;
            font-size: 1.5em;
            margin-bottom: 5px;
        }

        .item-meta {
            color: #5C7474;
            font-size: 0.9em;
            margin-bottom: 10px;
        }

        .item-meta span {
            margin-right: 15px;
            font-weight: 500;
        }

        .item-link {
            color: #B6A78C;
            text-decoration: none;
            font-weight: bold;
            display: inline-block;
            margin-top: 10px;
        }

        .item-link:hover {
            text-decoration: underline;
        }

        .placeholder-text {
            display: block;
            width: 100%;
            height: 100%;
            background-color: #F0F0F0;
            color: #A0A0A0;
            text-align: center;
            line-height: 120px;
            font-style: italic;
            border-radius: 4px;
        }

    </style>

    <h2>Каталог Експонатів</h2>
    <p>Перегляньте детальний список експонатів у нашій колекції.</p>

    <div class="filter-bar">
        <label for="category-select" style="font-weight: 700; color: #384F49;">Фільтр за категорією:</label>
        <form method="GET" action="/museum/eksponaty.php">
            <select name="category_id" id="category-select" onchange="this.form.submit()">
                <option value="0">Усі категорії</option>
                <?php while($cat = $categories_result->fetch_assoc()): ?>
                    <option value="<?php echo $cat['Kod_Kategorii']; ?>"
                            <?php echo ($cat['Kod_Kategorii'] == $filter_category_id) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat['Nazva_Kategorii']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
            <?php $categories_stmt->close(); ?>
        </form>
    </div>

    <div class="eksp-list">
        <?php if ($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()):
                $photo_path_db = $row['Photo_Path'];
                $eksponat_id = $row['Kod_Eksponata'];

                if (empty($photo_path_db)) {
                    $photo_path_base = '/img/експонат_' . $eksponat_id . '.jpg';
                } else {
                    $photo_path_base = $photo_path_db;
                }

                $version = get_file_version($photo_path_base);
                $photo_path_display = $photo_path_base . '?v=' . $version;

                $image_style = "background-image: url('/museum" . htmlspecialchars($photo_path_display) . "');";
                ?>
                <div class="eksp-item">

                    <div class="item-image" style="<?php echo $image_style; ?>">
                        <?php
                        if (empty($photo_path_db)): ?>
                            <span class="placeholder-text">Фото немає</span>
                        <?php endif; ?>
                    </div>

                    <div class="item-content">
                        <h3><?php echo htmlspecialchars($row['Nazva']); ?></h3>

                        <div class="item-meta">
                            <span>Категорія: **<?php echo htmlspecialchars($row['Nazva_Kategorii']); ?>**</span>
                            <span>Автор: <?php echo htmlspecialchars(isset($row['PIB_Avtora']) ? $row['PIB_Avtora'] : 'Невідомий'); ?></span>
                            <span>Рік: <?php echo htmlspecialchars($row['Data_Stvorennya']); ?></span>
                        </div>

                        <p><?php echo mb_substr(htmlspecialchars($row['Opys']), 0, 150) . '...'; ?></p>

                        <a href="/museum/eksponat_details.php?id=<?php echo $eksponat_id; ?>" class="item-link">
                            Детальний перегляд »
                        </a>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p>Експонатів, що відповідають фільтру, не знайдено.</p>
        <?php endif; ?>
    </div>

<?php
$stmt->close();
$conn->close();
require_once 'includes/footer.php';
?>