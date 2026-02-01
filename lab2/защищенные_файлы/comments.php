<?php
require "db.php";

$stmt = $pdo->query("SELECT * FROM comments ORDER BY id DESC");
$comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Комментарии - Stored XSS</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Arial', sans-serif;
            background-color: #f5f5f5;
            color: #000000;
            padding: 40px;
            line-height: 1.6;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            background-color: #ffffff;
            padding: 50px;
            box-shadow: 0 0 30px rgba(0, 0, 0, 0.1);
        }

        /* Верхняя секция с изображением и заголовком */
        .header-section {
            display: flex;
            align-items: center;
            gap: 40px;
            margin-bottom: 50px;
            padding-bottom: 30px;
            border-bottom: 2px solid #e0e0e0;
        }

        .header-image {
            width: 400px;
            height: auto;
            object-fit: cover;
            border: 2px solid #000000;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
        }

        .header-text {
            flex: 1;
        }

        .header-text h1 {
            font-size: 52px;
            font-weight: bold;
            margin-bottom: 15px;
            letter-spacing: -1px;
        }

        .header-text p {
            font-size: 24px;
            color: #666666;
            font-weight: 300;
        }

        /* Заголовок секции */
        .section-title {
            text-align: center;
            font-size: 36px;
            font-weight: bold;
            margin-bottom: 40px;
            color: #000000;
        }

        /* Форма добавления комментария */
        .form-section {
            background-color: #f9f9f9;
            padding: 30px;
            border: 2px solid #e0e0e0;
            margin-bottom: 50px;
        }

        .form-section h2 {
            font-size: 24px;
            margin-bottom: 20px;
            color: #000000;
        }

        form label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
            font-size: 16px;
        }

        form input,
        form textarea {
            width: 100%;
            padding: 12px;
            font-size: 16px;
            border: 2px solid #cccccc;
            margin-bottom: 20px;
            font-family: 'Arial', sans-serif;
            outline: none;
        }

        form input:focus,
        form textarea:focus {
            border-color: #000000;
        }

        form textarea {
            min-height: 120px;
            resize: vertical;
        }

        form button {
            background-color: #000000;
            color: #ffffff;
            border: none;
            padding: 15px 40px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        form button:hover {
            background-color: #333333;
        }

        /* Секция комментариев */
        .comments-section {
            margin-bottom: 50px;
        }

        .comments-section h2 {
            font-size: 32px;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e0e0e0;
        }

        .comment {
            background-color: #ffffff;
            border: 2px solid #e0e0e0;
            padding: 25px;
            margin-bottom: 20px;
            transition: border-color 0.3s, box-shadow 0.3s;
        }

        .comment:hover {
            border-color: #000000;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }

        .comment-author {
            font-weight: bold;
            font-size: 18px;
            color: #000000;
            margin-bottom: 10px;
        }

        .comment-text {
            font-size: 16px;
            color: #333333;
            line-height: 1.6;
        }

        .no-comments {
            text-align: center;
            padding: 60px 20px;
            color: #666666;
            font-size: 18px;
        }

        /* Навигация */
        .nav-links {
            margin-top: 50px;
            padding-top: 30px;
            border-top: 2px solid #e0e0e0;
            display: flex;
            gap: 30px;
            flex-wrap: wrap;
        }

        .nav-links a {
            color: #000000;
            text-decoration: none;
            font-size: 18px;
            font-weight: bold;
            padding: 12px 25px;
            border: 2px solid #000000;
            transition: all 0.3s;
        }

        .nav-links a:hover {
            background-color: #000000;
            color: #ffffff;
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
                max-width: 400px;
            }

            .header-text h1 {
                font-size: 36px;
            }

            .header-text p {
                font-size: 18px;
            }

            .section-title {
                font-size: 28px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Верхняя секция -->
        <div class="header-section">
            <img src="picture/12.gif" alt="Animation" class="header-image">
            <div class="header-text">
                <h1>Лабораторная работа 1</h1>
                <p>Модуль изучения хранимых XSS</p>
            </div>
        </div>

        <!-- Заголовок секции -->
        <h2 class="section-title">Обсуждение приобретённой продукции</h2>

        <!-- Форма добавления комментария -->
        <div class="form-section">
            <h2>Добавить комментарий</h2>
            <form action="add_comment.php" method="POST">
                <label for="username">Имя:</label>
                <input type="text" id="username" name="username" required placeholder="Введите ваше имя">

                <label for="comment">Комментарий:</label>
                <textarea id="comment" name="comment" required placeholder="Напишите ваш комментарий..."></textarea>

                <button type="submit">Опубликовать комментарий</button>
            </form>
        </div>

        <!-- Секция комментариев -->
        <div class="comments-section">
            <h2>Все комментарии (<?= count($comments) ?>)</h2>

            <?php if (count($comments) > 0): ?>
                <?php foreach ($comments as $c): ?>
                    <div class="comment">
                        <div class="comment-author"><?= htmlspecialchars($c['username'], ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="comment-text"><?= htmlspecialchars($c['comment'], ENT_QUOTES, 'UTF-8') ?></div>
                        <!-- ✅ ЗАЩИЩЕНО: Используется htmlspecialchars() для предотвращения Stored XSS -->
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-comments">
                    Комментариев пока нет. Будьте первым!
                </div>
            <?php endif; ?>
        </div>

        <!-- Навигация -->
        <div class="nav-links">
            <a href="index.php">← Назад к каталогу</a>
            <a href="dom.php">DOM-based XSS →</a>
            <a href="../index.html">Главная страница</a>
        </div>
    </div>
</body>
</html>

