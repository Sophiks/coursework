<?php
/** @var mysqli $conn */
require_once '../includes/db_connect.php';
require_once '../includes/functions.php';
startSession();

$login = $password = "";
$login_err = $password_err = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $login = trim($_POST["login"]);
    $password = trim($_POST["password"]);

    $sql = "SELECT Kod_Korystuvacha, Login, Password, Role FROM KORYSTUVACI WHERE Login = ?";

    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("s", $login);

        if ($stmt->execute()) {
            $result = $stmt->get_result();

            if ($result->num_rows == 1) {
                $row = $result->fetch_assoc();

                if (md5($password) == $row['Password']) {
                    $_SESSION["loggedin"] = true;
                    $_SESSION["id"] = $row['Kod_Korystuvacha'];
                    $_SESSION["login"] = $row['Login'];
                    $_SESSION["role"] = $row['Role'];

                    if ($row['Role'] == 'admin') {
                        header("location: /museum/admin/dashboard.php");
                    } else {
                        header("location: /museum/index.php");
                    }
                    exit;
                } else {
                    $password_err = "Невірний пароль.";
                }
            } else {
                $login_err = "Користувача з таким логіном не знайдено.";
            }
        }
        $stmt->close();
    }
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Вхід</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary-color: #384F49;
            --accent-color: #B6A78C;
            --error-color: #C62828;
        }

        body {
            font-family: 'Roboto', sans-serif;
            margin: 0;
            padding: 0;
            line-height: 1.6;

            background: linear-gradient(135deg, #f5f7fa 0%, #e8eaf6 100%);

            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .wrapper {
            max-width: 450px;
            width: 90%;
            padding: 40px;
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            text-align: center;
            border-top: 5px solid #B6A78C;
        }
        .wrapper h2 {
            font-family: 'Playfair Display', serif;
            color: #384F49;
            border-bottom: 2px solid #E0E0E0;
            padding-bottom: 10px;
            margin-bottom: 30px;
            font-size: 2em;
        }

        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 700;
            color: #384F49;
        }

        input[type="text"], input[type="password"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #E0E0E0;
            border-radius: 6px;
            box-sizing: border-box;
            transition: border-color 0.3s;
        }

        input[type="text"]:focus, input[type="password"]:focus {
            border-color: #B6A78C;
            box-shadow: 0 0 5px rgba(182, 167, 140, 0.5);
            outline: none;
        }

        input[type="submit"] {
            width: 100%;
            background-color: #384F49;
            color: white;
            padding: 15px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            font-size: 1.1em;
            transition: background-color 0.3s;
            margin-top: 10px;
        }

        input[type="submit"]:hover {
            background-color: #B6A78C;
            color: #384F49;
        }

        .error {
            color: #C62828;
            font-size: 0.9em;
            margin-top: 5px;
            display: block;
        }
    </style>
</head>
<body>
<div class="wrapper">
    <h2>Вхід до системи Музею</h2>
    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
        <div class="form-group">
            <label>Логін:</label>
            <input type="text" name="login" value="<?php echo htmlspecialchars($login); ?>">
            <span class="error"><?php echo $login_err; ?></span>
        </div>
        <div class="form-group">
            <label>Пароль:</label>
            <input type="password" name="password">
            <span class="error"><?php echo $password_err; ?></span>
        </div>
        <div class="form-group">
            <input type="submit" value="Увійти">
        </div>
    </form>
</div>
</body>
</html>