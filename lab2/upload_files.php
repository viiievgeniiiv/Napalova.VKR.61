<?php
$uploadMessage = '';
$uploadSuccess = false;
$uploadDetails = '';

// Проверяем и создаём папку site_lab2, если её нет
$targetDir = __DIR__ . "/site_lab2/";
if (!is_dir($targetDir)) {
    if (!mkdir($targetDir, 0777, true)) {
        $uploadMessage = "Ошибка: не удалось создать папку site_lab2. Проверьте права доступа.";
    } else {
        // Дополнительно устанавливаем права после создания
        @chmod($targetDir, 0777);
    }
} else {
    // Если папка существует, убедимся что у неё правильные права
    @chmod($targetDir, 0777);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['site_file'])) {
    // Подробная диагностика
    $uploadDetails = "Отладочная информация:<br>";
    $uploadDetails .= "- Папка назначения: " . $targetDir . "<br>";
    $uploadDetails .= "- Папка существует: " . (is_dir($targetDir) ? "Да" : "Нет") . "<br>";
    $uploadDetails .= "- Папка доступна для записи: " . (is_writable($targetDir) ? "Да" : "Нет") . "<br>";
    
    if ($_FILES['site_file']['error'] === UPLOAD_ERR_OK) {
        $fileName = basename($_FILES['site_file']['name']);
        $targetFile = $targetDir . $fileName;
        
        $uploadDetails .= "- Имя файла: " . htmlspecialchars($fileName) . "<br>";
        $uploadDetails .= "- Размер: " . number_format($_FILES['site_file']['size'] / 1024, 2) . " KB<br>";
        $uploadDetails .= "- Временный файл: " . $_FILES['site_file']['tmp_name'] . "<br>";
        $uploadDetails .= "- Временный файл существует: " . (file_exists($_FILES['site_file']['tmp_name']) ? "Да" : "Нет") . "<br>";
        
        // Проверка типа файла
        $allowedExtensions = ['php', 'html', 'css', 'js', 'md', 'txt'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        
        if (in_array($fileExtension, $allowedExtensions)) {
            $uploadDetails .= "- Тип файла: разрешён (." . $fileExtension . ")<br>";
            
            // Проверяем, существует ли папка назначения
            if (!is_dir($targetDir)) {
                $uploadMessage = "Ошибка: папка site_lab2 не существует.";
                $uploadDetails .= "- <strong>ОШИБКА:</strong> Папка не существует<br>";
            } elseif (!is_writable($targetDir)) {
                $uploadMessage = "Ошибка: нет прав на запись в папку site_lab2.";
                $uploadDetails .= "- <strong>ОШИБКА:</strong> Нет прав на запись<br>";
            } else {
                // Попытка 1: Стандартный move_uploaded_file
                if (move_uploaded_file($_FILES['site_file']['tmp_name'], $targetFile)) {
                    // Устанавливаем права на загруженный файл
                    @chmod($targetFile, 0666);
                    
                    $uploadMessage = "✅ Файл " . htmlspecialchars($fileName) . " успешно загружен!";
                    $uploadSuccess = true;
                    $uploadDetails .= "- <strong>УСПЕШНО:</strong> Файл перемещён в " . htmlspecialchars($targetFile) . "<br>";
                    
                    // Проверяем, что файл действительно создан
                    if (file_exists($targetFile)) {
                        $uploadDetails .= "- Файл создан: Да (размер: " . filesize($targetFile) . " байт)<br>";
                    } else {
                        $uploadDetails .= "- <strong>ВНИМАНИЕ:</strong> Файл не найден после загрузки<br>";
                    }
                } else {
                    // Попытка 2: Альтернативный метод через copy + unlink
                    $uploadDetails .= "- <strong>ПОПЫТКА 1 НЕ УДАЛАСЬ:</strong> move_uploaded_file не сработал<br>";
                    
                    $error = error_get_last();
                    if ($error) {
                        $uploadDetails .= "- Ошибка PHP: " . htmlspecialchars($error['message']) . "<br>";
                    }
                    
                    // Дополнительная диагностика
                    $uploadDetails .= "- Проверка прав на папку: " . substr(sprintf('%o', fileperms($targetDir)), -4) . "<br>";
                    $uploadDetails .= "- Владелец папки: " . (function_exists('posix_getpwuid') ? posix_getpwuid(fileowner($targetDir))['name'] : fileowner($targetDir)) . "<br>";
                    $uploadDetails .= "- Текущий пользователь PHP: " . (function_exists('posix_getpwuid') ? posix_getpwuid(posix_geteuid())['name'] : posix_geteuid()) . "<br>";
                    
                    $uploadDetails .= "- <strong>ПОПЫТКА 2:</strong> Использование copy() + unlink()<br>";
                    
                    if (copy($_FILES['site_file']['tmp_name'], $targetFile)) {
                        @chmod($targetFile, 0666);
                        @unlink($_FILES['site_file']['tmp_name']);
                        
                        $uploadMessage = "✅ Файл " . htmlspecialchars($fileName) . " успешно загружен (альтернативный метод)!";
                        $uploadSuccess = true;
                        $uploadDetails .= "- <strong>УСПЕШНО:</strong> Файл скопирован альтернативным методом<br>";
                        
                        if (file_exists($targetFile)) {
                            $uploadDetails .= "- Файл создан: Да (размер: " . filesize($targetFile) . " байт)<br>";
                        }
                    } else {
                        // Попытка 3: Низкоуровневый метод через file_get_contents + file_put_contents
                        $uploadDetails .= "- <strong>ПОПЫТКА 2 НЕ УДАЛАСЬ:</strong> copy() не сработал<br>";
                        $uploadDetails .= "- <strong>ПОПЫТКА 3:</strong> Использование file_get_contents() + file_put_contents()<br>";
                        
                        $fileContent = file_get_contents($_FILES['site_file']['tmp_name']);
                        if ($fileContent !== false && file_put_contents($targetFile, $fileContent) !== false) {
                            @chmod($targetFile, 0666);
                            
                            $uploadMessage = "✅ Файл " . htmlspecialchars($fileName) . " успешно загружен (низкоуровневый метод)!";
                            $uploadSuccess = true;
                            $uploadDetails .= "- <strong>УСПЕШНО:</strong> Файл сохранён низкоуровневым методом<br>";
                            
                            if (file_exists($targetFile)) {
                                $uploadDetails .= "- Файл создан: Да (размер: " . filesize($targetFile) . " байт)<br>";
                            }
                        } else {
                            $uploadMessage = "❌ Ошибка при загрузке файла. Проблема с правами владельца папки.";
                            $uploadDetails .= "- <strong>ОШИБКА:</strong> Все три метода загрузки не сработали<br>";
                            $uploadDetails .= "- <strong>ПРИЧИНА:</strong> Владелец папки (evgen) отличается от пользователя PHP (www-data)<br>";
                            $uploadDetails .= "- <strong>РЕШЕНИЕ 1:</strong> Выполните: sudo chown -R www-data:www-data " . $targetDir . "<br>";
                            $uploadDetails .= "- <strong>РЕШЕНИЕ 2:</strong> Выполните: sudo chmod 777 " . $targetDir . "<br>";
                        }
                    }
                }
            }
        } else {
            $uploadMessage = "❌ Недопустимый тип файла (." . htmlspecialchars($fileExtension) . "). Разрешены: .php, .html, .css, .js, .md, .txt";
            $uploadDetails .= "- <strong>ОШИБКА:</strong> Тип файла не разрешён<br>";
        }
    } else {
        // Расшифровка кода ошибки
        $errorMessages = [
            UPLOAD_ERR_INI_SIZE => "Файл превышает максимальный размер (upload_max_filesize в php.ini)",
            UPLOAD_ERR_FORM_SIZE => "Файл превышает максимальный размер, указанный в форме",
            UPLOAD_ERR_PARTIAL => "Файл был загружен частично",
            UPLOAD_ERR_NO_FILE => "Файл не был загружен",
            UPLOAD_ERR_NO_TMP_DIR => "Отсутствует временная папка",
            UPLOAD_ERR_CANT_WRITE => "Не удалось записать файл на диск",
            UPLOAD_ERR_EXTENSION => "Загрузка остановлена PHP расширением"
        ];
        
        $errorCode = $_FILES['site_file']['error'];
        $uploadMessage = "❌ Ошибка загрузки файла: " . ($errorMessages[$errorCode] ?? "Неизвестная ошибка (код: $errorCode)");
        $uploadDetails .= "- <strong>ОШИБКА:</strong> Код ошибки загрузки: " . $errorCode . "<br>";
    }
}

// Получаем список уже загруженных файлов
$uploadedFiles = [];
if (is_dir($targetDir)) {
    $files = scandir($targetDir);
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..' && is_file($targetDir . $file)) {
            $uploadedFiles[] = [
                'name' => $file,
                'size' => filesize($targetDir . $file),
                'time' => filemtime($targetDir . $file)
            ];
        }
    }
    // Сортируем по времени (новые сверху)
    usort($uploadedFiles, function($a, $b) {
        return $b['time'] - $a['time'];
    });
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Загрузка файлов - Лабораторная 2</title>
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
            font-size: 20px;
            color: #cccccc;
            font-weight: 300;
            line-height: 1.4;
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

        /* Секция загрузки */
        .upload-section {
            background-color: #3a3a3a;
            border: 2px solid #555555;
            padding: 40px;
            margin-bottom: 40px;
        }

        .upload-section h2 {
            font-size: 28px;
            margin-bottom: 25px;
            color: #ffffff;
            text-align: center;
        }

        .upload-form {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 20px;
        }

        .file-input-wrapper {
            position: relative;
            width: 100%;
            max-width: 600px;
        }

        input[type="file"] {
            width: 100%;
            padding: 15px;
            font-size: 16px;
            border: 2px solid #666666;
            background-color: #2d2d2d;
            color: #ffffff;
            cursor: pointer;
        }

        input[type="file"]::-webkit-file-upload-button {
            background-color: #555555;
            color: #ffffff;
            padding: 10px 20px;
            border: none;
            cursor: pointer;
            font-weight: bold;
        }

        input[type="file"]::-webkit-file-upload-button:hover {
            background-color: #666666;
        }

        .submit-button {
            background-color: #ffffff;
            color: #1a1a1a;
            font-size: 18px;
            font-weight: bold;
            padding: 15px 50px;
            border: none;
            cursor: pointer;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
        }

        .submit-button:hover {
            background-color: #e0e0e0;
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(255, 255, 255, 0.3);
        }

        /* Сообщение */
        .message {
            text-align: center;
            padding: 20px;
            margin-bottom: 30px;
            font-size: 18px;
            font-weight: bold;
            border-radius: 5px;
        }

        .message-success {
            background-color: #28a745;
            color: #ffffff;
        }

        .message-error {
            background-color: #dc3545;
            color: #ffffff;
        }

        /* Секция загруженных файлов */
        .uploaded-files-section {
            background-color: #3a3a3a;
            border: 2px solid #555555;
            padding: 40px;
            margin-bottom: 40px;
        }

        .uploaded-files-section table tr:hover {
            background-color: #444444 !important;
        }

        .debug-info {
            margin-bottom: 30px;
        }

        /* Секция анализа */
        .analysis-section {
            text-align: center;
            padding-top: 40px;
            border-top: 3px solid #444444;
        }

        .analysis-section p {
            font-size: 20px;
            color: #dddddd;
            margin-bottom: 30px;
        }

        .button-analysis {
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
        }

        .button-analysis:hover {
            background-color: #e0e0e0;
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(255, 255, 255, 0.3);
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
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Верхняя секция -->
        <div class="header-section">
            <img src="picture/3.jpg" alt="Upload Files" class="header-image">
            <div class="header-text">
                <h1>Лабораторная работа 2</h1>
                <p>Загрузка исправленных файлов уязвимого сайта для динамического анализа пользовательского кода</p>
            </div>
        </div>

        <!-- Информационный блок -->
        <div class="info-section">
            <p>Для перехода к динамическому анализу загрузите исправленные файлы сайта</p>
            <details style="margin-top: 20px; text-align: left; max-width: 800px; margin-left: auto; margin-right: auto;">
                <summary style="cursor: pointer; padding: 10px; background-color: #3a3a3a; text-align: center; font-weight: bold; color: #fff;">
                    ⚙️ Настройки сервера и ограничения загрузки
                </summary>
                <div style="padding: 20px; background-color: #2d2d2d; margin-top: 10px; font-size: 14px;">
                    <p><strong>Максимальный размер файла (upload_max_filesize):</strong> <?= ini_get('upload_max_filesize') ?></p>
                    <p><strong>Максимальный размер POST (post_max_size):</strong> <?= ini_get('post_max_size') ?></p>
                    <p><strong>Максимальное время выполнения (max_execution_time):</strong> <?= ini_get('max_execution_time') ?> сек</p>
                    <p><strong>Путь временных файлов:</strong> <?= ini_get('upload_tmp_dir') ?: sys_get_temp_dir() ?></p>
                    <p><strong>Папка назначения:</strong> <?= htmlspecialchars($targetDir) ?></p>
                    <p><strong>Папка существует:</strong> <?= is_dir($targetDir) ? '✅ Да' : '❌ Нет' ?></p>
                    <p><strong>Папка доступна для записи:</strong> <?= is_writable($targetDir) ? '✅ Да' : '❌ Нет' ?></p>
                    <?php if (is_dir($targetDir)): ?>
                    <p><strong>Права доступа на папку:</strong> <?= substr(sprintf('%o', fileperms($targetDir)), -4) ?></p>
                    <p><strong>Владелец папки:</strong> <?= function_exists('posix_getpwuid') ? posix_getpwuid(fileowner($targetDir))['name'] : fileowner($targetDir) ?></p>
                    <?php endif; ?>
                    <p><strong>Текущий пользователь PHP:</strong> <?= function_exists('posix_getpwuid') ? posix_getpwuid(posix_geteuid())['name'] : posix_geteuid() ?></p>
                    <p style="margin-top: 15px; padding: 10px; background-color: #3a3a3a; border-left: 4px solid #ff9800;">
                        <strong>💡 Совет:</strong> Если загрузка не работает, выполните в терминале:<br>
                        <code style="color: #ffcc00; display: block; margin-top: 5px;">chmod 777 <?= htmlspecialchars($targetDir) ?></code>
                    </p>
                </div>
            </details>
        </div>

        <!-- Сообщение о загрузке -->
        <?php if (!empty($uploadMessage)): ?>
            <div class="message <?= $uploadSuccess ? 'message-success' : 'message-error' ?>">
                <?= $uploadMessage ?>
            </div>
            <?php if (!empty($uploadDetails) && !$uploadSuccess): ?>
                <div class="debug-info">
                    <details>
                        <summary style="cursor: pointer; padding: 10px; background-color: #444; margin-bottom: 10px;">
                            🔍 Показать техническую информацию
                        </summary>
                        <div style="padding: 15px; background-color: #333; font-family: monospace; font-size: 13px;">
                            <?= $uploadDetails ?>
                        </div>
                    </details>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Секция загрузки -->
        <div class="upload-section">
            <h2>Загрузка исправленного файла</h2>
            
            <!-- Инструкция -->
            <div style="background-color: #2d2d2d; padding: 20px; margin-bottom: 30px; border-left: 4px solid #ffffff;">
                <h3 style="color: #fff; font-size: 18px; margin-bottom: 10px;">📝 Инструкция по загрузке:</h3>
                <ol style="color: #ccc; line-height: 2; margin-left: 20px;">
                    <li>Скачайте файлы из раздела "Получение файлов уязвимого сайта"</li>
                    <li>Откройте файлы локально и исправьте уязвимости</li>
                    <li>Загрузите каждый исправленный файл по отдельности</li>
                    <li>После загрузки всех файлов перейдите к динамическому анализу</li>
                </ol>
            </div>
            
            <form action="upload_files.php" method="post" enctype="multipart/form-data" class="upload-form" id="uploadForm">
                <div class="file-input-wrapper">
                    <input type="file" name="site_file" id="fileInput" required accept=".php,.html,.css,.js,.md,.txt" onchange="showFileName()">
                </div>
                <div id="fileName" style="color: #fff; margin: 10px 0; min-height: 20px;"></div>
                <button type="submit" class="submit-button" id="submitBtn">
                    <span id="btnText">⬆ Загрузить файл</span>
                </button>
            </form>
            <p style="color: #999; font-size: 14px; margin-top: 20px; text-align: center;">
                Поддерживаемые форматы: .php, .html, .css, .js, .md, .txt
            </p>
        </div>

        <!-- Список загруженных файлов -->
        <?php if (!empty($uploadedFiles)): ?>
        <div class="uploaded-files-section">
            <h2 style="font-size: 28px; margin-bottom: 25px; color: #ffffff; text-align: center; border-bottom: 2px solid #555; padding-bottom: 15px;">
                📁 Загруженные файлы в site_lab2
            </h2>
            <table style="width: 100%; border-collapse: collapse; background-color: #3a3a3a;">
                <thead>
                    <tr style="background-color: #2d2d2d;">
                        <th style="padding: 15px; text-align: left; border: 2px solid #555; color: #fff;">Имя файла</th>
                        <th style="padding: 15px; text-align: center; border: 2px solid #555; color: #fff;">Размер</th>
                        <th style="padding: 15px; text-align: center; border: 2px solid #555; color: #fff;">Дата загрузки</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($uploadedFiles as $file): ?>
                    <tr style="transition: background-color 0.2s;">
                        <td style="padding: 12px; border: 1px solid #555; color: #fff;">
                            <code style="color: #ffcc00;"><?= htmlspecialchars($file['name']) ?></code>
                        </td>
                        <td style="padding: 12px; border: 1px solid #555; text-align: center; color: #ccc;">
                            <?= number_format($file['size'] / 1024, 2) ?> KB
                        </td>
                        <td style="padding: 12px; border: 1px solid #555; text-align: center; color: #ccc;">
                            <?= date('d.m.Y H:i:s', $file['time']) ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p style="color: #999; font-size: 14px; margin-top: 15px; text-align: center;">
                Всего загружено файлов: <?= count($uploadedFiles) ?>
            </p>
        </div>
        <?php else: ?>
        <div style="text-align: center; padding: 30px; background-color: #3a3a3a; border: 2px dashed #555; margin-bottom: 40px;">
            <p style="color: #999; font-size: 18px;">
                📂 Папка site_lab2 пуста. Загрузите исправленные файлы для тестирования.
            </p>
        </div>
        <?php endif; ?>

        <!-- Секция анализа -->
        <div class="analysis-section">
            <p>После загрузки файлов приступим к динамическому анализу</p>
            <a href="dynamic_analysis.php" class="button-analysis">Динамический анализ</a>
        </div>

        <!-- Навигация -->
        <div class="nav-links">
            <a href="index.php">← Назад к лабораторной работе</a>
            <a href="get_files.php">📥 Скачать файлы</a>
            <a href="static_analysis.php">Статический анализ</a>
            <a href="fix_permissions.php" style="background-color: #ff9800; color: #1a1a1a;">🔧 Исправить права доступа</a>
            <a href="../index.html">Главная страница</a>
        </div>
    </div>

    <script>
        // Показать имя выбранного файла
        function showFileName() {
            const input = document.getElementById('fileInput');
            const fileNameDiv = document.getElementById('fileName');
            
            if (input.files.length > 0) {
                const file = input.files[0];
                const sizeKB = (file.size / 1024).toFixed(2);
                fileNameDiv.innerHTML = `📄 Выбран файл: <strong>${file.name}</strong> (${sizeKB} KB)`;
            } else {
                fileNameDiv.innerHTML = '';
            }
        }

        // Показать индикатор загрузки при отправке формы
        document.getElementById('uploadForm').addEventListener('submit', function() {
            const submitBtn = document.getElementById('submitBtn');
            const btnText = document.getElementById('btnText');
            
            submitBtn.disabled = true;
            submitBtn.style.opacity = '0.6';
            submitBtn.style.cursor = 'not-allowed';
            btnText.innerHTML = '⏳ Загрузка файла...';
        });

        // Автоматически прокрутить к сообщению об успехе/ошибке
        <?php if (!empty($uploadMessage)): ?>
        window.addEventListener('load', function() {
            const message = document.querySelector('.message');
            if (message) {
                message.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
        <?php endif; ?>
    </script>
</body>
</html>
