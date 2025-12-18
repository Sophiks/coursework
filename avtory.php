<?php
/** @var mysqli $conn */
require_once 'includes/header.php';

$filter_period = isset($_GET['period']) ? trim($_GET['period']) : '';
$where_clause = '';
$params = [];
$types = '';

if (!empty($filter_period)) {
    $where_clause = " WHERE A.Roki_Zhyttya LIKE ?";
    $params[] = '%' . $filter_period . '%';
    $types = 's';
}

$sql = "SELECT A.Kod_Avtora, A.PIB_Avtora, A.Roki_Zhyttya, A.Krayina, A.Photo_Path, COUNT(E.Kod_Eksponata) AS Kilkist_Robit
        FROM AVTORY A
        LEFT JOIN EKSPONATY E ON A.Kod_Avtora = E.Kod_Avtora
        " . $where_clause . "
        GROUP BY A.Kod_Avtora, A.PIB_Avtora, A.Roki_Zhyttya, A.Krayina, A.Photo_Path
        ORDER BY A.PIB_Avtora ASC";

$stmt = $conn->prepare($sql);

if ($types) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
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
            margin-bottom: 25px;
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .filter-bar label {
            font-weight: 700;
            color: #384F49;
        }

        .filter-bar input[type="text"] {
            padding: 8px 12px;
            border-radius: 4px;
            border: 1px solid #A0A0A0;
            font-size: 1em;
            color: #384F49;
            width: 250px;
        }

        .filter-bar input[type="submit"] {
            background-color: #384F49;
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        .avtory-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 25px;
            margin-top: 25px;
        }

        .avtor-card {
            background-color: white;
            border: 1px solid #EAEAEA;
            padding: 0;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            overflow: hidden;
            text-align: center;
            transition: box-shadow 0.3s, transform 0.3s;
        }

        .avtor-card:hover {
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
            transform: translateY(-3px);
            border-color: #B6A78C;
        }

        .avtor-card-photo {
            width: 100%;
            height: 220px;
            background-size: cover;
            background-position: center top;
            background-color: #F7F7F7;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 10px;
            box-sizing: border-box;
            border-bottom: 3px solid #B6A78C;
        }

        .photo-placeholder-text {
            color: #A0A0A0;
            font-style: italic;
            font-size: 0.9em;
            text-align: center;
            padding: 10px;
            border: 1px dashed #D0D0D0;
            border-radius: 4px;
            background-color: white;
        }

        .avtor-card-body {
            padding: 15px;
        }

        .avtor-card h3 {
            font-family: 'Playfair Display', serif;
            color: #384F49;
            margin-top: 0;
            font-size: 1.6em;
            margin-bottom: 5px;
        }

        .avtor-card .meta-info {
            color: #5C7474;
            font-size: 0.95em;
            margin-bottom: 10px;
            border-bottom: 1px dashed #EAEAEA;
            padding-bottom: 10px;
        }

        .avtor-card .robit-count {
            background-color: #EAEAEA;
            color: #384F49;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: bold;
            display: inline-block;
            margin-top: 10px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .avtor-card a {
            color: #B6A78C;
            text-decoration: none;
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }
    </style>

    <h2>🖋️ Видатні Майстри</h2>
    <p>Відкрийте для себе творців, роботи яких складають ядро нашого Музею. Ми зберігаємо спадщину як персональних дизайнерів (кутюр'є, модельєрів), так і легендарних Модних Домів (таких як Dior, Chanel, Versace). Ви можете фільтрувати авторів за Країною, переглянути їхні Роки життя/заснування та оцінити їхній вплив на колекцію. Ці люди — архітектори стилю минулого та сучасності.</p>

    <div class="filter-bar">
        <label for="period-search">Фільтр за періодом:</label>
        <form method="GET" action="/museum/avtory.php" style="display: flex; gap: 10px; align-items: center;">
            <input type="text" name="period" id="period-search" placeholder="Наприклад, 'XIX ст.'" value="<?php echo htmlspecialchars($filter_period); ?>" style="width: 250px;">
            <input type="submit" value="Шукати">
            <?php if (!empty($filter_period)): ?>
                <a href="/museum/avtory.php" style="text-decoration: none; color: #C62828; font-weight: 700;">Скинути</a>
            <?php endif; ?>
        </form>
    </div>


    <div class="avtory-grid">
        <?php if ($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
                <?php
                $photo_path = $row['Photo_Path'];
                $background_style = $photo_path
                        ? "background-image: url('/museum" . htmlspecialchars($photo_path) . "');"
                        : "background-image: none;";
                ?>
                <div class="avtor-card">

                    <div class="avtor-card-photo" style="<?php echo $background_style; ?>">
                        <?php if (!$photo_path): ?>
                            <span class="photo-placeholder-text">Фото автора відсутнє</span>
                        <?php endif; ?>
                    </div>

                    <div class="avtor-card-body">
                        <h3><?php echo htmlspecialchars($row['PIB_Avtora']); ?></h3>

                        <div class="meta-info">
                            <?php echo htmlspecialchars($row['Krayina']); ?> |
                            <?php echo htmlspecialchars(isset($row['Roki_Zhyttya']) ? $row['Roki_Zhyttya'] : 'Період невідомий'); ?>
                        </div>

                        <span class="robit-count">
                        Робіт у фонді: <?php echo htmlspecialchars($row['Kilkist_Robit']); ?>
                    </span>

                        <a href="/museum/eksponaty.php?avtor_id=<?php echo $row['Kod_Avtora']; ?>">
                            Переглянути роботи »
                        </a>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p>На жаль, авторів, що відповідають фільтру '<?php echo htmlspecialchars($filter_period); ?>', не знайдено.</p>
        <?php endif; ?>
    </div>

<?php
$stmt->close();
$conn->close();
require_once 'includes/footer.php';
?>