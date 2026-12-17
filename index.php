<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Flora — Выбор входа</title>

    <link rel="stylesheet" href="css/style.css">

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@400;500;600&display=swap" rel="stylesheet">

    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #fff8f5;
            font-family: 'DM Sans', sans-serif;
        }

        .role-container {
            width: 90%;
            max-width: 750px;
            text-align: center;
            padding: 40px 20px;
        }

        .role-logo {
            font-family: 'Playfair Display', serif;
            font-size: 55px;
            color: #b76e79;
            margin-bottom: 10px;
        }

        .role-container h1 {
            font-family: 'Playfair Display', serif;
            color: #493b3b;
            font-size: 32px;
        }

        .role-description {
            color: #888;
            margin-bottom: 35px;
        }

        .role-cards {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .role-card {
            background: white;
            padding: 35px 20px;
            border-radius: 18px;
            text-decoration: none;
            color: #493b3b;
            box-shadow: 0 5px 25px rgba(0,0,0,0.06);
            transition: 0.3s;
        }

        .role-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 10px 30px rgba(183,110,121,0.15);
        }

        .role-icon {
            font-size: 45px;
        }

        .role-card h2 {
            color: #b76e79;
            font-family: 'Playfair Display', serif;
        }

        .role-link {
            display: block;
            margin-top: 14px;
            color: #b76e79;
            font-size: 14px;
        }

        .role-card p {
            color: #888;
            font-size: 14px;
            line-height: 1.6;
        }

        .role-button {
            display: inline-block;
            margin-top: 15px;
            padding: 12px 25px;
            background: #b76e79;
            color: white;
            border-radius: 8px;
            text-decoration: none;
        }

        @media (max-width: 550px) {
            .role-cards {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<div class="role-container">

    <div class="role-logo">flora.</div>

    <h1>Добро пожаловать в Flora!</h1>

    <p class="role-description">
        Выберите, как хотите войти на сайт
    </p>

    <div class="role-cards">

        <div class="role-card">

            <div class="role-icon">🌷</div>

            <h2>Я клиент</h2>

            <p>
                Выбирайте цветы, создавайте букеты
                и оформляйте заказы.
            </p>

            <a href="guest/login.php" class="role-button">Войти как клиент →</a>
            <a href="guest/register.php" class="role-link">Зарегистрироваться</a>

        </div>

        <a href="admin/login.php" class="role-card">

            <div class="role-icon">🔐</div>

            <h2>Я администратор</h2>

            <p>
                Управляйте товарами, заказами
                и информацией магазина.
            </p>

            <span class="role-button">
                Войти как администратор →
            </span>

        </a>

    </div>

</div>

</body>
</html>
