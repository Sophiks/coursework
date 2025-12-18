<?php
/** @var mysqli $conn */
require_once 'includes/header.php';

$sql = "SELECT Kod_Vystavky, Nazva_Vystavky, Data_Pochatku, Data_Zakinchennya FROM VYSTAVKY ORDER BY Data_Pochatku DESC";
$stmt = $conn->prepare($sql);
$stmt->execute();
$result = $stmt->get_result();

$current_time = time();
$current = [];
$upcoming = [];
$past = [];

while ($row = $result->fetch_assoc()) {
    $start_time = strtotime($row['Data_Pochatku']);
    $end_time = $row['Data_Zakinchennya'] ? strtotime($row['Data_Zakinchennya']) : time() + 100000;

    if ($current_time >= $start_time && $current_time <= $end_time) {
        $current[] = $row;
    } elseif ($current_time < $start_time) {
        $upcoming[] = $row;
    } else {
        $past[] = $row;
    }
}
$stmt->close();
?>

    <style>
        main {
            padding: 30px 5%;
            min-height: 70vh;
            max-width: 1300px;
            margin: 0 auto;

            background-image: url('./img/museum_hero.jpg?v=2');
            background-size: cover;
            background-attachment: fixed;
            background-position: center top;

            box-shadow: inset 0 0 0 2000px rgba(255, 255, 255, 0.8);
        }

        .vystavka-section {
            background-color: rgba(255, 255, 255, 0.95);
        }

        .vystavka-card {
            background-color: white;
        }

        h2 {
            font-family: 'Playfair Display', serif;
            color: #384F49;
            border-bottom: 2px solid #B6A78C;
            padding-bottom: 10px;
            margin-bottom: 30px;
        }

        .vystavky-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 40px;
            margin-top: 30px;
        }

        .vystavka-section {
            flex: 1 1 45%;
            min-width: 350px;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .section-header {
            font-family: 'Playfair Display', serif;
            font-size: 1.6em;
            font-weight: 700;
            color: #384F49;
            background-color: transparent;
            padding: 10px 0;
            margin-bottom: 25px;
            border-bottom: 3px solid #EAEAEA;
            box-shadow: none;
            text-align: left;
        }

        .vystavka-card {
            background-color: white;
            border: 1px solid #EAEAEA;
            padding: 15px 20px;
            margin-bottom: 15px;
            border-radius: 4px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
            transition: box-shadow 0.3s, border-left 0.3s;
            position: relative;
        }

        .vystavka-card:hover {
            border-left: 4px solid #B6A78C;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }

        .card-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.3em;
            color: #384F49;
            margin-bottom: 5px;
        }

        .card-dates {
            color: #5C7474;
            font-size: 0.9em;
            margin-top: 5px;
        }

        .vystavka-card::before {
            content: '';
            position: absolute;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            left: -15px;
            top: 22px;
            z-index: 10;
        }

        .current .vystavka-card::before { background-color: #4CAF50;  }
        .upcoming .vystavka-card::before { background-color: #FFC107;  }
        .past .vystavka-card::before { background-color: #A0A0A0; }

        .no-data-message {
            padding: 15px;
            border: 1px dashed #B6A78C;
            background-color: #FFFFF7;
            color: #5C7474;
            border-radius: 4px;
            margin-top: 15px;
        }
    </style>

    <h2>Каталог Виставок</h2>

    <div class="vystavky-grid">

        <div class="vystavka-section current">
            <div class="section-header">Поточні Виставки (<?php echo count($current); ?>)</div>
            <?php if (!empty($current)): ?>
                <?php foreach ($current as $item): ?>
                    <div class="vystavka-card">
                        <div class="card-title"><?php echo htmlspecialchars($item['Nazva_Vystavky']); ?></div>
                        <div class="card-dates">
                            Триває: з <?php echo htmlspecialchars($item['Data_Pochatku']); ?> по <?php echo htmlspecialchars(isset($item['Data_Zakinchennya']) ? $item['Data_Zakinchennya'] : 'не визначено'); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-data-message">Наразі активних виставок немає.</div>
            <?php endif; ?>
        </div>

        <div class="vystavka-section upcoming">
            <div class="section-header">Заплановані Виставки (<?php echo count($upcoming); ?>)</div>
            <?php if (!empty($upcoming)): ?>
                <?php foreach ($upcoming as $item): ?>
                    <div class="vystavka-card">
                        <div class="card-title"><?php echo htmlspecialchars($item['Nazva_Vystavky']); ?></div>
                        <div class="card-dates">
                            Планується: з <?php echo htmlspecialchars($item['Data_Pochatku']); ?> по <?php echo htmlspecialchars(isset($item['Data_Zakinchennya']) ? $item['Data_Zakinchennya'] : 'не визначено'); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-data-message">Нових виставок наразі не анонсовано.</div>
            <?php endif; ?>
        </div>

        <div class="vystavka-section past">
            <div class="section-header">Архів Минулих Виставок (<?php echo count($past); ?>)</div>
            <?php if (!empty($past)): ?>
                <?php foreach ($past as $item): ?>
                    <div class="vystavka-card">
                        <div class="card-title"><?php echo htmlspecialchars($item['Nazva_Vystavky']); ?></div>
                        <div class="card-dates">
                            Відбулася: <?php echo htmlspecialchars($item['Data_Pochatku']); ?> — <?php echo htmlspecialchars($item['Data_Zakinchennya']); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-data-message">Архів порожній.</div>
            <?php endif; ?>
        </div>

    </div>

<?php
$conn->close();
require_once 'includes/footer.php';
?>