<?php
/** @var mysqli $conn */
require_once '../includes/db_connect.php';
require_once '../includes/functions.php';
startSession();
checkAdminAccess();

$message = '';
$current_table = isset($_GET['table']) ? $_GET['table'] : '';
$action = isset($_GET['action']) ? $_GET['action'] : '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($action == 'delete' && $id > 0 && !empty($current_table)) {
    $valid_tables = ['EKSPONATY', 'AVTORY', 'VYSTAVKY', 'KATEGORII', 'ZALY'];
    if (in_array($current_table, $valid_tables)) {

        $pk_field = '';
        if ($current_table == 'EKSPONATY') $pk_field = 'Kod_Eksponata';
        elseif ($current_table == 'AVTORY') $pk_field = 'Kod_Avtora';
        elseif ($current_table == 'VYSTAVKY') $pk_field = 'Kod_Vystavky';
        elseif ($current_table == 'KATEGORII') $pk_field = 'Kod_Kategorii';
        elseif ($current_table == 'ZALY') $pk_field = 'Kod_Zalu';

        try {
            $sql = "DELETE FROM " . $current_table . " WHERE " . $pk_field . " = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);

            if ($stmt->execute()) {
                $message = "✅ Запис з ID $id успішно видалено з таблиці " . $current_table . ".";
            } else {
                $message = "❌ Помилка видалення: " . $conn->error;
            }
            $stmt->close();
        } catch (mysqli_sql_exception $e) {
            $message = "❌ Помилка БД: Елемент використовується в іншій таблиці (FK-обмеження).";
        }
    }
    header("location: dashboard.php?msg=" . urlencode($message));
    exit;
}
if (isset($_GET['msg'])) $message = htmlspecialchars($_GET['msg']);

$counts = [];
$tables_list = [
        'ЕКСПОНАТИ' => 'EKSPONATY', 'ВИСТАВКИ' => 'VYSTAVKY', 'АВТОРИ' => 'AVTORY',
        'КАТЕГОРІЇ' => 'KATEGORII', 'ЗАЛИ' => 'ZALY'
];

foreach ($tables_list as $name => $db_table) {
    if ($result = $conn->query("SELECT COUNT(*) as total FROM " . $db_table)) {
        $row = $result->fetch_assoc();
        $counts[$name] = $row['total'];
        $result->free();
    } else {
        $counts[$name] = '0';
    }
}
$res_eksponaty = $conn->query("SELECT E.Kod_Eksponata, E.Nazva, K.Nazva_Kategorii, A.PIB_Avtora, E.Vartist FROM EKSPONATY E JOIN KATEGORII K ON E.Kod_Kategorii = K.Kod_Kategorii LEFT JOIN AVTORY A ON E.Kod_Avtora = A.Kod_Avtora ORDER BY E.Kod_Eksponata DESC");
$res_avtory = $conn->query("SELECT Kod_Avtora, PIB_Avtora, Roki_Zhyttya, Krayina FROM AVTORY ORDER BY Kod_Avtora DESC");
$res_vystavky = $conn->query("SELECT Kod_Vystavky, Nazva_Vystavky, Data_Pochatku, Data_Zakinchennya FROM VYSTAVKY ORDER BY Kod_Vystavky DESC");
$res_kategorii = $conn->query("SELECT Kod_Kategorii, Nazva_Kategorii FROM KATEGORII ORDER BY Kod_Kategorii DESC");
$res_zaly = $conn->query("SELECT Kod_Zalu, Nazva_Zalu, Ploscha, Poverkh FROM ZALY ORDER BY Kod_Zalu DESC");

function renderActions($table, $id) {
    $edit_url = "crud_form.php?table=" . $table . "&action=edit&id=" . $id;
    $delete_url = "dashboard.php?table=" . $table . "&action=delete&id=" . $id;

    return '
        <a href="' . $edit_url . '" class="btn-action edit">Редагувати</a>
        <a href="' . $delete_url . '" 
           onclick="return confirm(\'Видалити запис ID ' . $id . ' з таблиці ' . $table . '?\')" 
           class="btn-action delete">Видалити</a>
    ';
}

require_once '../includes/header.php';
?>
    <style>
        .dashboard-header {
            background-color: #384F49;
            color: white;
            padding: 40px 0;
            margin: -30px -5% 40px -5%;
            text-align: center;
        }

        .dashboard-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 2.5em;
            margin: 0;
        }

        .admin-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 20px;
            margin-bottom: 50px;
        }

        .stat-card {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
            padding: 15px;
            text-align: center;
            border-top: 4px solid #B6A78C;
        }

        .stat-count {
            font-size: 2em;
            font-weight: 700;
            color: #B6A78C;
            display: block;
            margin: 5px 0;
        }
        .crud-section {
            background-color: #FFFFFF;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 40px;
            border-top: 1px solid #EAEAEA;
            grid-column: span 5;
        }

        .crud-section h3 {
            font-family: 'Playfair Display', serif;
            color: #384F49;
            font-size: 1.8em;
            border-bottom: 2px solid #EAEAEA;
            padding-bottom: 10px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .btn-action.add {
            background-color: #B6A78C;
            color: white;
            padding: 8px 15px;
            margin-left: 10px;
            font-weight: 700;
            transition: background-color 0.2s;
        }

        .btn-action.add:hover { background-color: #384F49; }
        .btn-action.delete { color: #C62828; text-decoration: underline; background: none; padding: 0; }
        .btn-action.edit { color: #5C7474; text-decoration: underline; background: none; padding: 0; margin-right: 5px; }


        .crud-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        .crud-table th, .crud-table td {
            border: 1px solid #EAEAEA;
            padding: 10px;
            text-align: left;
        }
        .crud-table th { background-color: #F0F0F0; color: #5C7474; }
        .message-success { padding: 10px; margin-bottom: 20px; background-color: #E6FFE6; border: 1px solid #00C853; color: #004D40; border-radius: 4px; }
    </style>

    <div class="dashboard-header">
        <h1>Панель Керування Музеєм</h1>
        <p>Керування даними експонатів, виставок, авторів та категорій.</p>
    </div>

<?php if ($message): ?>
    <div class="message-success"><?php echo $message; ?></div>
<?php endif; ?>

    <div class="admin-grid">
        <?php foreach ($tables_list as $title => $db_table): ?>
            <div class="stat-card">
                <p><?php echo $title; ?></p>
                <span class="stat-count"><?php echo htmlspecialchars($counts[$title]); ?></span>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="crud-section">
        <h3>
            ЕКСПОНАТИ (EKSPONATY)
            <a href="crud_form.php?table=EKSPONATY&action=add" class="btn-action add">➕ Додати</a>
        </h3>

        <table class="crud-table">
            <thead>
            <tr><th>ID</th><th>Назва</th><th>Категорія</th><th>Автор</th><th>Вартість</th><th>Дії</th></tr>
            </thead>
            <tbody>
            <?php while ($row = $res_eksponaty->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['Kod_Eksponata']; ?></td>
                    <td><?php echo htmlspecialchars($row['Nazva']); ?></td>
                    <td><?php echo htmlspecialchars($row['Nazva_Kategorii']); ?></td>
                    <td><?php echo htmlspecialchars(isset($row['PIB_Avtora']) ? $row['PIB_Avtora'] : '—'); ?></td>
                    <td><?php echo number_format($row['Vartist'], 0, '', ' '); ?> грн</td>
                    <td>
                        <?php echo renderActions('EKSPONATY', $row['Kod_Eksponata']); ?>
                    </td>
                </tr>
            <?php endwhile; $res_eksponaty->free(); ?>
            </tbody>
        </table>
    </div>

    <div class="crud-section">
        <h3>
            АВТОРИ (AVTORY)
            <a href="crud_form.php?table=AVTORY&action=add" class="btn-action add">➕ Додати</a>
        </h3>
        <table class="crud-table">
            <thead>
            <tr><th>ID</th><th>ПІБ</th><th>Роки Життя</th><th>Країна</th><th>Дії</th></tr>
            </thead>
            <tbody>
            <?php while ($row = $res_avtory->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['Kod_Avtora']; ?></td>
                    <td><?php echo htmlspecialchars($row['PIB_Avtora']); ?></td>
                    <td><?php echo htmlspecialchars(isset($row['Roki_Zhyttya']) ? $row['Roki_Zhyttya'] : '—'); ?></td>
                    <td><?php echo htmlspecialchars(isset($row['Krayina']) ? $row['Krayina'] : '—'); ?></td>
                    <td>
                        <?php echo renderActions('AVTORY', $row['Kod_Avtora']); ?>
                    </td>
                </tr>
            <?php endwhile; $res_avtory->free(); ?>
            </tbody>
        </table>
    </div>

    <div class="crud-section">
        <h3>
            ВИСТАВКИ (VYSTAVKY)
            <a href="crud_form.php?table=VYSTAVKY&action=add" class="btn-action add">➕ Додати</a>
        </h3>
        <table class="crud-table">
            <thead>
            <tr><th>ID</th><th>Назва</th><th>Початок</th><th>Закінчення</th><th>Дії</th></tr>
            </thead>
            <tbody>
            <?php while ($row = $res_vystavky->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['Kod_Vystavky']; ?></td>
                    <td><?php echo htmlspecialchars($row['Nazva_Vystavky']); ?></td>
                    <td><?php echo htmlspecialchars($row['Data_Pochatku']); ?></td>
                    <td><?php echo htmlspecialchars(isset($row['Data_Zakinchennya']) ? $row['Data_Zakinchennya'] : '—'); ?></td>
                    <td>
                        <?php echo renderActions('VYSTAVKY', $row['Kod_Vystavky']); ?>
                    </td>
                </tr>
            <?php endwhile; $res_vystavky->free(); ?>
            </tbody>
        </table>
    </div>

    <div class="crud-section">
        <h3>
            КАТЕГОРІЇ (KATEGORII)
            <a href="crud_form.php?table=KATEGORII&action=add" class="btn-action add">➕ Додати</a>
        </h3>
        <table class="crud-table">
            <thead>
            <tr><th>ID</th><th>Назва Категорії</th><th>Дії</th></tr>
            </thead>
            <tbody>
            <?php while ($row = $res_kategorii->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['Kod_Kategorii']; ?></td>
                    <td><?php echo htmlspecialchars($row['Nazva_Kategorii']); ?></td>
                    <td>
                        <?php echo renderActions('KATEGORII', $row['Kod_Kategorii']); ?>
                    </td>
                </tr>
            <?php endwhile; $res_kategorii->free(); ?>
            </tbody>
        </table>
    </div>

    <div class="crud-section">
        <h3>
            ЗАЛИ (ZALY)
            <a href="crud_form.php?table=ZALY&action=add" class="btn-action add">➕ Додати</a>
        </h3>
        <table class="crud-table">
            <thead>
            <tr><th>ID</th><th>Назва Залу</th><th>Площа</th><th>Поверх</th><th>Дії</th></tr>
            </thead>
            <tbody>
            <?php while ($row = $res_zaly->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['Kod_Zalu']; ?></td>
                    <td><?php echo htmlspecialchars($row['Nazva_Zalu']); ?></td>
                    <td><?php echo number_format($row['Ploscha'], 2, '', ' '); ?> м²</td>
                    <td><?php echo htmlspecialchars($row['Poverkh']); ?></td>
                    <td>
                        <?php echo renderActions('ZALY', $row['Kod_Zalu']); ?>
                    </td>
                </tr>
            <?php endwhile; $res_zaly->free(); ?>
            </tbody>
        </table>
    </div>

<?php
$conn->close();
require_once '../includes/footer.php';
?>