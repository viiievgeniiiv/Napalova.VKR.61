<?php
// Папка, откуда выдаются файлы (уязвимый сайт из site_lab1)
$directory = __DIR__ . "/site_lab1";

// Если пользователь запрашивает конкретный файл на скачивание
if (isset($_GET['file'])) {
    $file = basename($_GET['file']); // защита от ../
    $path = $directory . "/" . $file;

    if (file_exists($path) && is_file($path)) {
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $file . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    } else {
        echo "Файл не найден.";
        exit;
    }
}

// Получение списка файлов (исключая папки и скрытые файлы)
$allFiles = scandir($directory);
$files = [];
$excludeFiles = []; // Нет файлов для исключения

foreach ($allFiles as $item) {
    $itemPath = $directory . "/" . $item;
    // Исключаем ., .., папки (включая picture), скрытые файлы и .db файлы
    if ($item !== '.' && $item !== '..' && is_file($itemPath) && $item[0] !== '.' && 
        !in_array($item, $excludeFiles) && pathinfo($item, PATHINFO_EXTENSION) !== 'db') {
        $files[] = $item;
    }
}

// Описания файлов
$fileDescriptions = [
    'index.php' => 'Главная страница каталога виниловых пластинок. Содержит форму поиска с уязвимостью Reflected XSS и каталог продуктов. Реализована возможность поиска через модальное окно с выполнением скриптов.',
    'search.php' => 'Страница результатов поиска. Демонстрирует отраженную XSS-уязвимость через параметры URL (q, filter, artist, year). Выводит найденные продукты без экранирования пользовательского ввода.',
    'comments.php' => 'Страница с комментариями пользователей. Содержит хранимую XSS-уязвимость (Stored XSS) - комментарии сохраняются в базе данных comments_1 и выводятся без фильтрации HTML.',
    'dom.php' => 'Демонстрационная страница с 8 типами DOM-based XSS уязвимостей: innerHTML с cookies, URL hash, пользовательский ввод, URL параметры, document.write(), eval(), setAttribute(), location.href.',
    'add_comment.php' => 'Обработчик формы добавления комментариев. Принимает данные из формы и сохраняет их в базу данных comments_1 БЕЗ санитизации, что создает уязвимость Stored XSS.',
    'db.php' => 'Файл подключения к базе данных SQLite. Содержит настройки PDO для работы с БД comments_1. Используется для хранения комментариев пользователей в отдельной таблице.',
    'styles.css' => 'Файл стилей для уязвимого сайта. Определяет внешний вид всех страниц лабораторной работы.',
    'README.md' => 'Документация по лабораторной работе. Содержит описание уязвимостей, примеры XSS-векторов для тестирования и рекомендации по исправлению.'
];
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Получение файлов уязвимого сайта</title>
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
            padding: 50px;
            box-shadow: 0 0 40px rgba(0, 0, 0, 0.5);
        }

        /* Верхняя секция */
        .header-section {
            display: flex;
            align-items: center;
            gap: 40px;
            margin-bottom: 50px;
            padding-bottom: 30px;
            border-bottom: 3px solid #444444;
        }

        .header-image {
            width: 350px;
            height: auto;
            object-fit: cover;
            border: 3px solid #ffffff;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
        }

        .header-text {
            flex: 1;
        }

        .header-text h1 {
            font-size: 48px;
            font-weight: bold;
            margin-bottom: 15px;
            letter-spacing: -1px;
            color: #ffffff;
            text-transform: uppercase;
        }

        .header-text p {
            font-size: 22px;
            color: #cccccc;
            font-weight: 300;
        }

        /* Секция файлов */
        .files-section {
            margin-bottom: 50px;
        }

        .files-section h2 {
            font-size: 36px;
            margin-bottom: 30px;
            color: #ffffff;
            border-bottom: 2px solid #444444;
            padding-bottom: 15px;
        }

        .file-item {
            background-color: #3a3a3a;
            border: 2px solid #555555;
            padding: 25px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }

        .file-item:hover {
            border-color: #ffffff;
            box-shadow: 0 4px 15px rgba(255, 255, 255, 0.1);
        }

        .file-name {
            font-size: 24px;
            font-weight: bold;
            color: #ffffff;
            margin-bottom: 10px;
        }

        .file-name a {
            color: #ffffff;
            text-decoration: none;
            transition: color 0.3s;
        }

        .file-name a:hover {
            color: #cccccc;
        }

        .file-description {
            font-size: 16px;
            color: #cccccc;
            line-height: 1.6;
            margin-bottom: 15px;
        }

        .download-button {
            display: inline-block;
            background-color: #ffffff;
            color: #1a1a1a;
            padding: 10px 25px;
            text-decoration: none;
            font-weight: bold;
            font-size: 14px;
            text-transform: uppercase;
            transition: all 0.3s ease;
        }

        .download-button:hover {
            background-color: #e0e0e0;
            transform: translateY(-2px);
        }

        .no-files {
            text-align: center;
            padding: 60px 20px;
            color: #888888;
            font-size: 20px;
        }

        /* Навигация */
        .nav-links {
            margin-top: 50px;
            padding-top: 30px;
            border-top: 3px solid #444444;
            display: flex;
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
        @media (max-width: 768px) {
            body {
                padding: 20px;
            }

            .container {
                padding: 30px 25px;
            }

            .header-section {
                flex-direction: column;
            }

            .header-image {
                width: 100%;
                max-width: 350px;
            }

            .header-text h1 {
                font-size: 36px;
            }

            .header-text p {
                font-size: 18px;
            }

            .file-name {
                font-size: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Верхняя секция -->
        <div class="header-section">
            <img src="picture/1.jpg" alt="Files" class="header-image">
            <div class="header-text">
                <h1>Лабораторная работа 2</h1>
                <p>Получение файлов уязвимого сайта</p>
            </div>
        </div>

        <!-- Секция файлов -->
        <div class="files-section">
            <h2>Доступные файлы для загрузки</h2>

            <?php if (empty($files)): ?>
                <div class="no-files">
                    <p>Файлы не найдены.</p>
                </div>
            <?php else: ?>
                <?php foreach ($files as $file): ?>
                    <div class="file-item">
                        <div class="file-name">
                            <a href="get_files.php?file=<?= urlencode($file) ?>">
                                📄 <?= htmlspecialchars($file) ?>
                            </a>
                        </div>
                        <?php if (isset($fileDescriptions[$file])): ?>
                            <div class="file-description">
                                <strong>Описание:</strong> <?= htmlspecialchars($fileDescriptions[$file]) ?>
                            </div>
                        <?php else: ?>
                            <div class="file-description">
                                <strong>Описание:</strong> Файл уязвимого веб-приложения.
                            </div>
                        <?php endif; ?>
                        <a href="get_files.php?file=<?= urlencode($file) ?>" class="download-button">
                            ⬇ Скачать файл
                        </a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Навигация -->
        <div class="nav-links">
            <a href="index.php">← Назад к лабораторной работе</a>
            <a href="../index.html">Главная страница</a>
        </div>
    </div>
</body>
</html>
