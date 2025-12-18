<?php
/** @var mysqli $conn */
require_once 'includes/header.php';
$filter_poverkh = isset($_GET['poverkh']) ? (int)$_GET['poverkh'] : -1;
$where_clause = '';
$params = [];
$types = '';

if ($filter_poverkh != -1) {
    $where_clause = " WHERE Z.Poverkh = ?";
    $params[] = $filter_poverkh;
    $types = 'i';
}

$sql = "SELECT Z.Kod_Zalu, Z.Nazva_Zalu, Z.Ploscha, Z.Poverkh, COUNT(E.Kod_Eksponata) AS Kilkist_Eksponativ
        FROM ZALY Z
        LEFT JOIN EKSPONATY E ON Z.Kod_Zalu = E.Kod_Zalu
        " . $where_clause . "
        GROUP BY Z.Kod_Zalu, Z.Nazva_Zalu, Z.Ploscha, Z.Poverkh 
        ORDER BY Z.Kod_Zalu ASC";

$stmt = $conn->prepare($sql);
if ($types) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$poverkh_query = "SELECT DISTINCT Poverkh FROM ZALY ORDER BY Poverkh";
$poverkh_stmt = $conn->prepare($poverkh_query);
$poverkh_stmt->execute();
$poverkh_result = $poverkh_stmt->get_result();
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

        .filter-bar select {
            padding: 8px 12px;
            border-radius: 4px;
            border: 1px solid #A0A0A0;
            font-size: 1em;
            color: #384F49;
        }
        .zaly-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
            margin-top: 20px;
        }

        .zal-card {
            background-color: #FFFFFF;
            border: 1px solid #EAEAEA;
            padding: 0;
            border-radius: 8px;
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.12);
            transition: box-shadow 0.3s, transform 0.3s;
            overflow: hidden;
        }

        .zal-card:hover {
            box-shadow: 0 12px 25px rgba(0, 0, 0, 0.18);
            transform: translateY(-5px);
        }
        .zal-card-header {
            background-color: #384F49;
            color: white;
            padding: 15px 25px;
        }

        .zal-card h3 {
            font-family: 'Playfair Display', serif;
            color: white;
            margin: 0;
            font-size: 1.8em;
            line-height: 1.2;
        }

        .zal-card-body {
            padding: 20px 25px;
        }

        .zal-card p {
            margin: 10px 0;
            color: #5C7474;
            font-size: 1em;
            display: flex;
            justify-content: space-between;
            border-bottom: 1px dashed #EAEAEA;
            padding-bottom: 5px;
        }
        .zal-card .detail-value {
            color: #384F49;
            font-weight: 700;
        }

        .eksp-count {
            background-color: #B6A78C;
            color: white;
            padding: 5px 10px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 1.1em;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
        }

        .zal-card a {
            color: #B6A78C;
            text-decoration: none;
            font-weight: bold;
        }

        .zal-card a:hover {
            text-decoration: underline;
        }
    </style>

    <h2>✨ Зали Музею ✨</h2>
    <p>Дослідіть карту музею. Ви можете відфільтрувати зали за поверхом та переглянути їхні ключові характеристики.</p>

    <div class="filter-bar">
        <label for="poverkh-select">Фільтр за поверхом:</label>
        <form method="GET" action="/museum/zaly.php">
            <select name="poverkh" id="poverkh-select" onchange="this.form.submit()">
                <option value="-1" <?php echo ($filter_poverkh == -1) ? 'selected' : ''; ?>>Усі зали</option>
                <?php while($poverkh = $poverkh_result->fetch_assoc()): ?>
                    <?php
                    $display_name = ($poverkh['Poverkh'] == 0) ? '0 (Фондосховище)' : $poverkh['Poverkh'] . ' Поверх';
                    ?>
                    <option value="<?php echo $poverkh['Poverkh']; ?>"
                            <?php echo ($poverkh['Poverkh'] == $filter_poverkh) ? 'selected' : ''; ?>>
                        <?php echo $display_name; ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </form>
    </div>
<?php $poverkh_stmt->close(); ?>

    <div class="zaly-grid">
        <?php if ($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
                <div class="zal-card">
                    <div class="zal-card-header">
                        <h3><?php echo htmlspecialchars($row['Nazva_Zalu']); ?></h3>
                    </div>

                    <div class="zal-card-body">
                        <p>
                            <span>Поверх:</span>
                            <span class="detail-value">
                            <?php echo ($row['Poverkh'] == 0) ? 'Фондосховище' : htmlspecialchars($row['Poverkh']); ?>
                        </span>
                        </p>
                        <p>
                            <span>Площа:</span>
                            <span class="detail-value">
                            <?php echo number_format($row['Ploscha'], 2, '.', ' '); ?> м²
                        </span>
                        </p>
                        <p>
                            <span>Експонатів:</span>
                            <span class="eksp-count">
                            <?php echo htmlspecialchars($row['Kilkist_Eksponativ']); ?>
                        </span>
                        </p>

                        <p style="text-align: right; margin-top: 20px; border-bottom: none;">
                            <a href="/museum/eksponaty.php?zal_id=<?php echo $row['Kod_Zalu']; ?>">
                                Переглянути експонати »
                            </a>
                        </p>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p>Залів, що відповідають фільтру, не знайдено.</p>
        <?php endif; ?>
    </div>

<?php
$stmt->close();
$conn->close();
require_once 'includes/footer.php';
?>