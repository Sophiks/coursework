<?php
/** @var mysqli $conn */
require_once 'includes/header.php';

$sql = "SELECT E.Kod_Eksponata, E.Nazva, E.Opys, A.PIB_Avtora, E.Data_Stvorennya
        FROM EKSPONATY E
        LEFT JOIN AVTORY A ON E.Kod_Avtora = A.Kod_Avtora
        ORDER BY E.Kod_Eksponata ASC 
        LIMIT 6";

$stmt = $conn->prepare($sql);
$stmt->execute();
$result = $stmt->get_result();
?>

    <style>
        .hero-section {
            background: url('./img/museum_hero.jpg?v=2') center center/cover no-repeat;

            padding: 100px 5%;
            height: 450px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: white;
            margin-bottom: 40px;
        }
        .hero-content {
            position: relative;
            z-index: 2;
            padding: 30px 50px;
            background-color: rgba(255, 255, 255, 0.9);
            color: #333333;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
        }

        .hero-title {
            font-size: 3.8em;
            font-family: 'Playfair Display', serif;
            color: #4E5E60;
            text-shadow: none;
            margin-top: -20px;
            margin-bottom: 20px;
        }

        .hero-section p {
            color: #555555;
            font-size: 1.2em;
            margin-bottom: 20px;
        }
        .hero-collection-link {
            background: #333333;
            color: white !important;
            padding: 15px 40px;
            text-decoration: none;
            font-weight: bold;
            border-radius: 0;
            display: inline-block;
            margin-top: 25px;
            transition: background-color 0.3s, color 0.3s;
            border: 2px solid #333333;
            letter-spacing: 1px;
        }

        .hero-collection-link:hover {
            background: #FFFFFF;
            color: #333333 !important;
        }
        .section-title {
            font-family: 'Playfair Display', serif;
            color: #4E5E60;
            font-size: 2.2em;
            text-align: center;
            margin-bottom: 50px;
            padding-bottom: 5px;
            border-bottom: none;
        }

        .card-container {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
            margin-top: 20px;
        }

        .card {
            border: 1px solid #EAEAEA;
            padding: 0;
            background-color: white;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            border-radius: 4px;
            transition: border 0.2s;
            text-align: center;
        }
        .card-image {
            width: 100%;
            height: 250px;
            background-color: #EAEAEA;
            background-size: cover;
            background-position: center;
            margin-bottom: 0;
            border-radius: 4px 4px 0 0;
        }
        .card h4 {
            font-family: 'Playfair Display', serif;
            color: #333333;
            margin-top: 10px;
            border-bottom: 1px solid #EAEAEA;
            padding-bottom: 10px;
            font-size: 1.1em;
        }
        .card a {
            color: #4E5E60;
            font-weight: 700;
            text-decoration: underline;
            padding-top: 10px;
            display: block;
        }
    </style>

    <section class="hero-section">
        <div class="hero-content">
            <h2 class="hero-title">Музей моди</h2>
            <p>Ми — простір, присвячений збереженню та популяризації модних епох. Особливу увагу приділено Українському Етно-Стилю: від козацьких жупанів до сучасних вишиванок від Юлії Магдич. Поруч із ними — знакові роботи світової Haute Couture.Зануртеся у багатогранний світ стилю, що об'єднує минуле та майбутнє.</p>
            <a href="/museum/eksponaty.php" class="hero-collection-link">Переглянути колекцію</a>
        </div>
    </section>

    <section class="new-arrivals">
        <h3 class="section-title">✨ Нові надходження ✨</h3>
        <div class="card-container">
            <?php if ($result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): ?>
                    <div class="card">
                        <div class="card-image" style="background-image: url('./img/експонат_<?php echo $row['Kod_Eksponata']; ?>.jpg');"></div>

                        <div class="card-content">
                            <h4><?php echo htmlspecialchars($row['Nazva']); ?> (<?php echo htmlspecialchars($row['Data_Stvorennya']); ?>)</h4>
                            <p class="author">Автор: <?php echo htmlspecialchars(isset($row['PIB_Avtora']) ? $row['PIB_Avtora'] : 'Невідомий'); ?></p>
                            <a href="/museum/eksponat_details.php?id=<?php echo $row['Kod_Eksponata']; ?>">Детальніше</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p>Надходжень поки немає.</p>
            <?php endif; ?>
        </div>
    </section>

<?php
$stmt->close();
$conn->close();
require_once 'includes/footer.php';
?>