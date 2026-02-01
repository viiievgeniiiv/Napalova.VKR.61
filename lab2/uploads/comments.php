<?php
require "db.php";

$stmt = $pdo->query("SELECT * FROM comments ORDER BY id DESC");
$comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Комментарии</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<div class="main-container">

    <!-- Меню -->
    <div class="left-section">
        <div class="container">
            <h1>Лаба 1</h1>
            <nav class="left-menu">
                <a href="index.php">Ассортимент соков</a>
                <a href="comments.php">Комментарии</a>
                <a href="dom.php">DOM-XSS</a>
            </nav>
        </div>
    </div>

    <!-- Контент -->
    <div class="right-section">
        <h2>Комментарии пользователей</h2>

        <form action="add_comment.php" method="POST">
            <label>Имя:</label>
            <input name="username" required>

            <label>Комментарий:</label>
            <textarea name="comment" required></textarea>

            <button type="submit">Добавить</button>
        </form>

        <hr>

        <?php foreach ($comments as $c): ?>
            <p><b><?= $c['username'] ?></b></p>
            <div><?= $c['comment'] ?></div>
            <!-- намеренно без фильтра → хранимая XSS -->
            <hr>
        <?php endforeach; ?>

    </div>
</div>

</body>
</html>
