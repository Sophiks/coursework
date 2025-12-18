<?php
/** @var mysqli $conn */
require_once '../includes/db_connect.php';
require_once '../includes/functions.php';
startSession();
checkAdminAccess();

$table = isset($_GET['table']) ? $_GET['table'] : die("❌ Таблиця не вказана.");
$action = isset($_GET['action']) ? $_GET['action'] : 'add';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$edit_data = [];
$form_status_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['form_submit'])) {

    $mode = $_POST['mode']; // 'add' or 'edit'
    $pk_id = isset($_POST['pk_id']) ? (int)$_POST['pk_id'] : 0;

    $fields = []; $types = ''; $values = [];
    $pk_name = '';

    // --- ЛОГІКА ОБРОБКИ ПОЛІВ ТАБЛИЦЬ ---
    if ($table == 'KATEGORII') {
        $pk_name = 'Kod_Kategorii';
        $fields[] = 'Nazva_Kategorii'; $values[] = $_POST['Nazva_Kategorii']; $types .= 's';
    } elseif ($table == 'ZALY') {
        $pk_name = 'Kod_Zalu';
        $fields[] = 'Nazva_Zalu'; $values[] = $_POST['Nazva_Zalu']; $types .= 's';
        $fields[] = 'Ploscha'; $values[] = (float)$_POST['Ploscha']; $types .= 'd';
        $fields[] = 'Poverkh'; $values[] = (int)$_POST['Poverkh']; $types .= 'i';
    } elseif ($table == 'AVTORY') {
        $pk_name = 'Kod_Avtora';
        $fields[] = 'PIB_Avtora'; $values[] = $_POST['PIB_Avtora']; $types .= 's';
        $fields[] = 'Roki_Zhyttya'; $values[] = $_POST['Roki_Zhyttya']; $types .= 's';
        $fields[] = 'Krayina'; $values[] = $_POST['Krayina']; $types .= 's';
        $fields[] = 'Photo_Path'; $values[] = $_POST['Photo_Path']; $types .= 's';
    } elseif ($table == 'VYSTAVKY') {
        $pk_name = 'Kod_Vystavky';
        $fields[] = 'Nazva_Vystavky'; $values[] = $_POST['Nazva_Vystavky']; $types .= 's';
        $fields[] = 'Data_Pochatku'; $values[] = $_POST['Data_Pochatku']; $types .= 's';
        $fields[] = 'Data_Zakinchennya'; $values[] = $_POST['Data_Zakinchennya']; $types .= 's';
    } elseif ($table == 'EKSPONATY') {
        $pk_name = 'Kod_Eksponata';
        $fields[] = 'Nazva'; $values[] = $_POST['Nazva']; $types .= 's';
        $fields[] = 'Data_Stvorennya'; $values[] = $_POST['Data_Stvorennya']; $types .= 's';
        $fields[] = 'Opys'; $values[] = $_POST['Opys']; $types .= 's';
        $fields[] = 'Vartist'; $values[] = (float)$_POST['Vartist']; $types .= 'd'; // ЦІНА ТОВАРУ
        $fields[] = 'Kod_Kategorii'; $values[] = (int)$_POST['Kod_Kategorii']; $types .= 'i';
        $fields[] = 'Kod_Avtora'; $values[] = (int)$_POST['Kod_Avtora']; $types .= 'i';
        $fields[] = 'Kod_Zalu'; $values[] = (int)$_POST['Kod_Zalu']; $types .= 'i';
        $fields[] = 'Photo_Path'; $values[] = $_POST['Photo_Path']; $types .= 's';
    }

    if (!empty($fields)) {
        try {
            if ($mode == 'add') {
                $placeholders = implode(', ', array_fill(0, count($fields), '?'));
                $sql = "INSERT INTO " . $table . " (" . implode(', ', $fields) . ") VALUES (" . $placeholders . ")";
            } elseif ($mode == 'edit' && $pk_id > 0) {
                $set_clause = implode(' = ?, ', $fields) . ' = ?';
                $sql = "UPDATE " . $table . " SET " . $set_clause . " WHERE " . $pk_name . " = ?";
                $types .= 'i';
                $values[] = $pk_id;
            }

            if (isset($sql) && $stmt = $conn->prepare($sql)) {
                $stmt->bind_param($types, ...$values);
                $stmt->execute();
                $form_status_message = "✅ Запис успішно " . ($mode == 'add' ? 'додано' : 'оновлено') . "!";
                header("location: dashboard.php?msg=" . urlencode($form_status_message));
                exit;
            } else {
                $form_status_message = "❌ Помилка: Не вдалося підготувати запит.";
            }
        } catch (mysqli_sql_exception $e) {
            $form_status_message = "❌ Помилка БД: " . htmlspecialchars($e->getMessage());
        }
    }
}

// Завантаження даних для редагування
if ($action == 'edit' && $id > 0) {
    $pk_name = ($table == 'KATEGORII') ? 'Kod_Kategorii' :
            (($table == 'ZALY') ? 'Kod_Zalu' :
                    (($table == 'AVTORY') ? 'Kod_Avtora' :
                            (($table == 'VYSTAVKY') ? 'Kod_Vystavky' : 'Kod_Eksponata')));

    $sql = "SELECT * FROM " . $table . " WHERE " . $pk_name . " = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $edit_data = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

function renderFields($table, $data, $conn) {
    $html = '';
    $val = function ($field) use ($data) {
        return htmlspecialchars(isset($data[$field]) ? $data[$field] : '');
    };

    if ($table == 'KATEGORII') {
        $html .= '<label>Назва Категорії:</label><input type="text" name="Nazva_Kategorii" value="' . $val('Nazva_Kategorii') . '" required>';
    } elseif ($table == 'ZALY') {
        $html .= '<label>Назва Залу:</label><input type="text" name="Nazva_Zalu" value="' . $val('Nazva_Zalu') . '" required>
                  <label>Площа (м²):</label><input type="number" name="Ploscha" step="0.01" value="' . $val('Ploscha') . '">
                  <label>Поверх:</label><input type="number" name="Poverkh" value="' . $val('Poverkh') . '">';
    } elseif ($table == 'AVTORY') {
        $html .= '<label>ПІБ Автора/Дизайнера:</label><input type="text" name="PIB_Avtora" value="' . $val('PIB_Avtora') . '" required>
                  <label>Роки Діяльності:</label><input type="text" name="Roki_Zhyttya" value="' . $val('Roki_Zhyttya') . '">
                  <label>Країна:</label><input type="text" name="Krayina" value="' . $val('Krayina') . '">
                  <label>Шлях до Фото:</label><input type="text" name="Photo_Path" value="' . $val('Photo_Path') . '">';
    } elseif ($table == 'VYSTAVKY') {
        $html .= '<label>Назва Виставки:</label><input type="text" name="Nazva_Vystavky" value="' . $val('Nazva_Vystavky') . '" required>
                  <label>Дата Початку:</label><input type="date" name="Data_Pochatku" value="' . $val('Data_Pochatku') . '" required>
                  <label>Дата Закінчення:</label><input type="date" name="Data_Zakinchennya" value="' . $val('Data_Zakinchennya') . '">';
    } elseif ($table == 'EKSPONATY') {
        $html .= '<label>Назва Експоната (Товару):</label><input type="text" name="Nazva" value="' . $val('Nazva') . '" required>';

        // Категорія
        $html .= '<label>Категорія:</label><select name="Kod_Kategorii" required>';
        $res = $conn->query("SELECT * FROM KATEGORII");
        while ($r = $res->fetch_assoc()) {
            $sel = ($r['Kod_Kategorii'] == ($data['Kod_Kategorii'] ?? '')) ? 'selected' : '';
            $html .= "<option value='{$r['Kod_Kategorii']}' $sel>{$r['Nazva_Kategorii']}</option>";
        }
        $html .= '</select>';

        // Автор
        $html .= '<label>Дизайнер/Автор:</label><select name="Kod_Avtora">';
        $html .= '<option value="">(Невідомо)</option>';
        $res = $conn->query("SELECT * FROM AVTORY");
        while ($r = $res->fetch_assoc()) {
            $sel = ($r['Kod_Avtora'] == ($data['Kod_Avtora'] ?? '')) ? 'selected' : '';
            $html .= "<option value='{$r['Kod_Avtora']}' $sel>{$r['PIB_Avtora']}</option>";
        }
        $html .= '</select>';

        // Зал
        $html .= '<label>Зал розміщення:</label><select name="Kod_Zalu" required>';
        $res = $conn->query("SELECT * FROM ZALY");
        while ($r = $res->fetch_assoc()) {
            $sel = ($r['Kod_Zalu'] == ($data['Kod_Zalu'] ?? '')) ? 'selected' : '';
            $html .= "<option value='{$r['Kod_Zalu']}' $sel>{$r['Nazva_Zalu']}</option>";
        }
        $html .= '</select>';

        $html .= '<label>Дата Створення:</label><input type="text" name="Data_Stvorennya" value="' . $val('Data_Stvorennya') . '">
                  <label>Ціна (Вартість), грн:</label><input type="number" name="Vartist" step="0.01" value="' . $val('Vartist') . '" required>
                  <label>Шлях до Фото:</label><input type="text" name="Photo_Path" value="' . $val('Photo_Path') . '">
                  <label>Опис:</label><textarea name="Opys" rows="4">' . $val('Opys') . '</textarea>';
    }
    return $html;
}

require_once '../includes/header.php';
?>

    <style>
        .form-container { max-width: 700px; margin: 30px auto; padding: 40px; background: white; border-radius: 8px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1); border-top: 5px solid #B6A78C; }
        .form-container h2 { font-family: 'Playfair Display', serif; color: #384F49; margin-bottom: 25px; }
        .form-container label { font-weight: 600; display: block; margin-top: 15px; color: #333; margin-bottom: 5px;}
        .form-container input, .form-container select, .form-container textarea { width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; font-family: sans-serif; }
        .btn-submit { background-color: #384F49; color: white; padding: 12px 25px; border: none; border-radius: 4px; cursor: pointer; font-weight: 700; margin-top: 20px; transition: 0.3s; }
        .btn-submit:hover { background-color: #B6A78C; }
        .btn-cancel { background-color: #9A9A9A; color: white; padding: 12px 25px; border-radius: 4px; text-decoration: none; margin-left: 10px; display: inline-block; }
        .message-error { padding: 15px; margin-bottom: 20px; background-color: #FFEEEE; border-left: 5px solid #C62828; color: #C62828; }
    </style>

    <div class="form-container">
        <?php if ($form_status_message): ?>
            <div class="message-error"><?php echo $form_status_message; ?></div>
        <?php endif; ?>

        <h2><?php echo ($action == 'add' ? 'Додати запис' : 'Редагувати запис'); ?> (<?php echo $table; ?>)</h2>

        <form method="POST">
            <input type="hidden" name="form_submit" value="1">
            <input type="hidden" name="mode" value="<?php echo $action; ?>">
            <input type="hidden" name="pk_id" value="<?php echo $id; ?>">

            <?php echo renderFields($table, $edit_data, $conn); ?>

            <div style="margin-top: 20px;">
                <input type="submit" value="Зберегти дані" class="btn-submit">
                <a href="dashboard.php" class="btn-cancel">Скасувати</a>
            </div>
        </form>
    </div>

<?php
$conn->close();
require_once '../includes/footer.php';
?>