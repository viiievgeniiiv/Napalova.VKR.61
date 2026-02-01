<?php
/**
 * Скрипт для исправления прав доступа на папку site_lab2
 * 
 * Запустите этот скрипт из командной строки:
 * php fix_permissions.php
 * 
 * Или откройте в браузере:
 * http://your-domain/lab2/fix_permissions.php
 */

$isCli = php_sapi_name() === 'cli';

// HTML header для браузера
if (!$isCli) {
    echo '<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Исправление прав доступа</title>
    <style>
        body {
            font-family: monospace;
            background-color: #1a1a1a;
            color: #ffffff;
            padding: 40px;
            line-height: 1.8;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background-color: #2d2d2d;
            padding: 40px;
            box-shadow: 0 0 40px rgba(0, 0, 0, 0.5);
        }
        .header {
            text-align: center;
            border-bottom: 3px solid #444;
            padding-bottom: 20px;
            margin-bottom: 30px;
            font-size: 24px;
            font-weight: bold;
        }
        .success { color: #28a745; }
        .error { color: #dc3545; }
        .warning { color: #ff9800; }
        .info { color: #17a2b8; }
        .step { margin: 20px 0; padding: 15px; background-color: #3a3a3a; border-left: 4px solid #fff; }
        .button {
            display: inline-block;
            background-color: #28a745;
            color: white;
            padding: 15px 30px;
            text-decoration: none;
            font-weight: bold;
            border-radius: 5px;
            margin-top: 20px;
            transition: all 0.3s;
        }
        .button:hover {
            background-color: #218838;
            transform: translateY(-2px);
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 3px solid #444;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            🔧 ИСПРАВЛЕНИЕ ПРАВ ДОСТУПА ДЛЯ ЗАГРУЗКИ ФАЙЛОВ
        </div>
';
}

echo $isCli ? "═══════════════════════════════════════════════════════════════\n" : "";
echo $isCli ? "  ИСПРАВЛЕНИЕ ПРАВ ДОСТУПА ДЛЯ ЗАГРУЗКИ ФАЙЛОВ\n" : "";
echo $isCli ? "═══════════════════════════════════════════════════════════════\n\n" : "";

$targetDir = __DIR__ . "/site_lab2/";

function output($text, $class = '') {
    global $isCli;
    if ($isCli) {
        echo $text . "\n";
    } else {
        $classAttr = $class ? " class='$class'" : '';
        echo "<div$classAttr>" . htmlspecialchars($text) . "</div>";
    }
}

function outputStep($title) {
    global $isCli;
    if ($isCli) {
        echo "\n───────────────────────────────────────────────────────────────\n";
        echo $title . "\n";
        echo "───────────────────────────────────────────────────────────────\n\n";
    } else {
        echo "<div class='step'><strong>$title</strong></div>";
    }
}

output("Папка для проверки: $targetDir");
output("");

// Проверяем существование папки
if (!is_dir($targetDir)) {
    output("❌ Папка не существует. Создаём...", "error");
    if (mkdir($targetDir, 0777, true)) {
        output("✅ Папка успешно создана", "success");
    } else {
        output("❌ ОШИБКА: Не удалось создать папку", "error");
        output("   Выполните вручную: mkdir -m 777 $targetDir", "warning");
        exit(1);
    }
} else {
    output("✅ Папка существует", "success");
}

// Проверяем и пытаемся изменить владельца
output("");
$owner = fileowner($targetDir);
$ownerName = function_exists('posix_getpwuid') ? posix_getpwuid($owner)['name'] : $owner;
$currentUid = function_exists('posix_geteuid') ? posix_geteuid() : 'unknown';
$currentUser = function_exists('posix_getpwuid') && is_numeric($currentUid) ? posix_getpwuid($currentUid)['name'] : $currentUid;

output("Текущий владелец: $ownerName", "info");
output("Пользователь PHP: $currentUser", "info");

// Пытаемся изменить владельца на пользователя веб-сервера
if ($ownerName !== $currentUser) {
    output("");
    output("⚠️ ВНИМАНИЕ: Владелец папки отличается от пользователя PHP", "warning");
    output("Попытка изменить владельца на $currentUser...", "info");
    
    // Пытаемся изменить владельца (требует sudo или root прав)
    if (@chown($targetDir, $currentUser)) {
        output("✅ Владелец успешно изменён", "success");
    } else {
        output("❌ Не удалось изменить владельца (нужны права администратора)", "warning");
        output("   Выполните вручную: sudo chown -R $currentUser:$currentUser $targetDir", "warning");
    }
}

// Устанавливаем права 777
output("");
output("Установка прав доступа 777...", "info");
if (chmod($targetDir, 0777)) {
    output("✅ Права успешно установлены", "success");
} else {
    output("❌ ОШИБКА: Не удалось установить права", "error");
    output("   Выполните вручную: chmod 777 $targetDir", "warning");
    exit(1);
}

// Проверяем текущие права
$perms = substr(sprintf('%o', fileperms($targetDir)), -4);
output("");
output("Текущие права доступа: $perms", "info");

// Проверяем возможность записи
if (is_writable($targetDir)) {
    output("✅ Папка доступна для записи", "success");
} else {
    output("❌ Папка НЕ доступна для записи", "error");
    output("   Возможные причины:", "warning");
    output("   - SELinux блокирует доступ");
    output("   - Папка монтирована в режиме read-only");
    output("   - Проблемы с владельцем папки");
}

// Тест записи файла
outputStep("ТЕСТ ЗАПИСИ ФАЙЛА");

$testFile = $targetDir . "test_permissions.txt";
$testContent = "Test file created at " . date('Y-m-d H:i:s');

if (file_put_contents($testFile, $testContent)) {
    output("✅ Тестовый файл успешно создан: $testFile", "success");
    
    // Проверяем размер
    if (file_exists($testFile)) {
        $size = filesize($testFile);
        output("✅ Файл существует (размер: $size байт)", "success");
        
        // Читаем содержимое
        $content = file_get_contents($testFile);
        if ($content === $testContent) {
            output("✅ Содержимое файла корректно", "success");
        }
        
        // Удаляем тестовый файл
        if (unlink($testFile)) {
            output("✅ Тестовый файл успешно удалён", "success");
        }
    }
} else {
    output("❌ ОШИБКА: Не удалось создать тестовый файл", "error");
    output("   Проблема с правами доступа сохраняется", "error");
    exit(1);
}

if ($isCli) {
    echo "\n═══════════════════════════════════════════════════════════════\n";
    echo "  РЕЗУЛЬТАТ: ВСЁ РАБОТАЕТ КОРРЕКТНО! ✅\n";
    echo "═══════════════════════════════════════════════════════════════\n\n";
    echo "Теперь попробуйте загрузить файл через upload_files.php\n\n";
} else {
    echo '<div class="footer">';
    echo '<div class="success" style="font-size: 20px; font-weight: bold; margin-bottom: 20px;">✅ РЕЗУЛЬТАТ: ВСЁ РАБОТАЕТ КОРРЕКТНО!</div>';
    echo '<p>Теперь попробуйте загрузить файл через страницу загрузки</p>';
    echo '<a href="upload_files.php" class="button">← Вернуться к загрузке файлов</a>';
    echo '</div>';
    echo '</div></body></html>';
}
?>

