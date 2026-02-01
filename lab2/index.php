<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Лабораторная работа 2 - Предотвращение XSS</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Arial', sans-serif;
            background-color: #1a1a1a;
            color: #ffffff;
            padding: 40px;
            line-height: 1.6;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            background-color: #2d2d2d;
            padding: 60px;
            box-shadow: 0 0 40px rgba(0, 0, 0, 0.5);
        }

        /* Верхняя секция с тремя элементами */
        .header-section {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 40px;
            margin-bottom: 60px;
            padding-bottom: 40px;
            border-bottom: 3px solid #444444;
        }

        .header-image {
            width: 300px;
            height: auto;
            object-fit: cover;
            border: 3px solid #ffffff;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
        }

        .header-text {
            flex: 1;
            text-align: center;
        }

        .header-text h1 {
            font-size: 56px;
            font-weight: bold;
            margin-bottom: 20px;
            letter-spacing: -1px;
            color: #ffffff;
            text-transform: uppercase;
        }

        .header-text p {
            font-size: 22px;
            color: #cccccc;
            font-weight: 300;
        }

        /* Информационный блок */
        .info-section {
            text-align: center;
            margin-bottom: 40px;
        }

        .info-section p {
            font-size: 20px;
            color: #dddddd;
            margin-bottom: 30px;
        }

        /* Кнопки */
        .button-primary {
            display: inline-block;
            background-color: #ffffff;
            color: #1a1a1a;
            font-size: 20px;
            font-weight: bold;
            padding: 20px 50px;
            border: none;
            cursor: pointer;
            text-decoration: none;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 10px rgba(255, 255, 255, 0.2);
        }

        .button-primary:hover {
            background-color: #e0e0e0;
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(255, 255, 255, 0.3);
        }

        /* Секция модулей */
        .modules-section {
            margin-top: 60px;
            padding-top: 40px;
            border-top: 3px solid #444444;
        }

        .modules-section p {
            font-size: 20px;
            color: #dddddd;
            text-align: center;
            margin-bottom: 40px;
        }

        .modules-buttons {
            display: flex;
            justify-content: center;
            gap: 40px;
            flex-wrap: wrap;
        }

        .button-module {
            background-color: #444444;
            color: #ffffff;
            font-size: 20px;
            font-weight: bold;
            padding: 25px 50px;
            border: 3px solid #ffffff;
            cursor: pointer;
            text-decoration: none;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
            display: inline-block;
            min-width: 300px;
            text-align: center;
        }

        .button-module:hover {
            background-color: #ffffff;
            color: #1a1a1a;
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(255, 255, 255, 0.3);
        }

        /* Навигация */
        .nav-links {
            margin-top: 60px;
            padding-top: 30px;
            border-top: 3px solid #444444;
            display: flex;
            justify-content: center;
            gap: 30px;
            flex-wrap: wrap;
        }

        .nav-links a {
            color: #ffffff;
            text-decoration: none;
            font-size: 18px;
            font-weight: bold;
            padding: 12px 25px;
            border: 2px solid #ffffff;
            transition: all 0.3s;
        }

        .nav-links a:hover {
            background-color: #ffffff;
            color: #1a1a1a;
        }

        /* Адаптивность */
        @media (max-width: 1024px) {
            .header-section {
                flex-direction: column;
                text-align: center;
            }

            .header-image {
                width: 250px;
            }

            .header-text h1 {
                font-size: 42px;
            }

            .header-text p {
                font-size: 18px;
            }
        }

        @media (max-width: 768px) {
            body {
                padding: 20px;
            }

            .container {
                padding: 40px 30px;
            }

            .header-text h1 {
                font-size: 32px;
            }

            .modules-buttons {
                flex-direction: column;
                align-items: center;
            }

            .button-module {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Верхняя секция -->
        <div class="header-section">
            <img src="picture/5.jpg" alt="Lab 2" class="header-image">
            <div class="header-text">
                <h1>Лабораторная работа 2</h1>
                <p>Предотвращение реализации атак межсайтового скриптинга</p>
            </div>
            <img src="picture/6.jpg" alt="Lab 2" class="header-image">
        </div>

        <!-- Информационный блок -->
        <div class="info-section">
            <p>Для выполнения Лабораторной работы Вам необходимо получить файлы уязвимого сайта и изучить их</p>
            <a href="get_files.php" class="button-primary">Получение файлов уязвимого сайта</a>
        </div>

        <!-- Секция модулей -->
        <div class="modules-section">
            <p>После получения и изучения файлов уязвимого сайта исправьте их. Выполненную работу проверьте в следующих модулях:</p>
            
            <div class="modules-buttons">
                <a href="static_analysis.php" class="button-module">Статический анализ</a>
                <a href="upload_files.php" class="button-module">Динамический анализ</a>
            </div>
        </div>

        <!-- Навигация -->
        <div class="nav-links">
            <a href="../index.html">← Назад на главную</a>
            <a href="lab2.html">Теория</a>
        </div>
    </div>
</body>
</html>
