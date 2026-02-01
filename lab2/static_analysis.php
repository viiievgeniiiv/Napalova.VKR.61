<?php
// ===== ФУНКЦИЯ ДЛЯ ПОДСВЕТКИ УЯЗВИМОСТЕЙ ===== //
function highlightVulnerabilities($code, $highlights) {
    if (empty($highlights)) {
        return htmlspecialchars($code);
    }
    
    // Сортируем подсветки по позиции (с конца к началу, чтобы не нарушать смещения)
    usort($highlights, function($a, $b) {
        return $b['start'] - $a['start'];
    });
    
    // Вставляем span-теги для каждой уязвимости
    foreach ($highlights as $highlight) {
        $before = substr($code, 0, $highlight['start']);
        $vulnerable = substr($code, $highlight['start'], $highlight['length']);
        $after = substr($code, $highlight['start'] + $highlight['length']);
        
        $code = $before . 
                '<<<VULN_START_' . $highlight['level'] . '>>>' . 
                $vulnerable . 
                '<<<VULN_END>>>' . 
                $after;
    }
    
    // Применяем htmlspecialchars ко всему коду
    $code = htmlspecialchars($code);
    
    // Заменяем маркеры на реальные HTML-теги
    $code = preg_replace('/&lt;&lt;&lt;VULN_START_(critical|medium|low)&gt;&gt;&gt;/', '<span class="vuln-$1">', $code);
    $code = str_replace('&lt;&lt;&lt;VULN_END&gt;&gt;&gt;', '</span>', $code);
    
    return $code;
}

// ===== ФУНКЦИЯ ДЛЯ АНАЛИЗА КОДА ===== //
function analyzeCode($code) {
    $issues = [
        'critical' => [],
        'medium' => [],
        'low' => []
    ];
    
    $highlights = []; // Массив для хранения позиций уязвимостей

    // ===== КРИТИЧЕСКИЕ УЯЗВИМОСТИ ===== //
    $critical_patterns = [
        '/<script[^>]*>/i' => 'Прямой <script> — критическая XSS.',
        '/setcookie\s*\(.*<script/i' => 'Cookie содержит <script> — DOM-XSS.',
        '/innerHTML\s*=/i' => 'Использование innerHTML — DOM-XSS.',
        '/document\.cookie/i' => 'Использование document.cookie — DOM-XSS.',
        '/document\.write/i' => 'Использование document.write — DOM-XSS.',
        '/<\?=\s*\$_GET/i' => 'Вывод GET-параметров без фильтрации — отражённая XSS.',
        '/<\?=\s*\$c\[/i' => 'Вывод комментариев из БД без фильтрации — хранимая XSS.'
    ];

    // ===== СРЕДНИЕ УЯЗВИМОСТИ ===== //
    $medium_patterns = [
        '/echo\s*\$_(GET|POST|REQUEST)/i' => 'Вывод пользовательских данных без фильтрации.',
        '/\$_POST\s*\[/i' => 'Использование $_POST без фильтрации.',
        '/\$_GET\s*\[/i' => 'Использование $_GET без фильтрации.',
        '/\$_REQUEST\s*\[/i' => 'Использование $_REQUEST без фильтрации.'
    ];

    // ===== НИЗКИЕ УЯЗВИМОСТИ ===== //
    $low_patterns = [
        '/<\?=\s*\$[a-zA-Z_][a-zA-Z0-9_]*\s*\?>/i' => 'Вывод переменных без htmlspecialchars.',
        '/\?>\s*<\?php/i' => 'Повторное открытие PHP-тега — потенциальная ошибка структуры.'
    ];

    // ===== ПРОВЕРКА ===== //
    foreach ($critical_patterns as $pattern => $message) {
        if (preg_match_all($pattern, $code, $matches, PREG_OFFSET_CAPTURE)) {
            $issues['critical'][] = $message;
            foreach ($matches[0] as $match) {
                $highlights[] = [
                    'start' => $match[1],
                    'length' => strlen($match[0]),
                    'level' => 'critical'
                ];
            }
        }
    }
    foreach ($medium_patterns as $pattern => $message) {
        if (preg_match_all($pattern, $code, $matches, PREG_OFFSET_CAPTURE)) {
            $issues['medium'][] = $message;
            foreach ($matches[0] as $match) {
                $highlights[] = [
                    'start' => $match[1],
                    'length' => strlen($match[0]),
                    'level' => 'medium'
                ];
            }
        }
    }
    foreach ($low_patterns as $pattern => $message) {
        if (preg_match_all($pattern, $code, $matches, PREG_OFFSET_CAPTURE)) {
            $issues['low'][] = $message;
            foreach ($matches[0] as $match) {
                $highlights[] = [
                    'start' => $match[1],
                    'length' => strlen($match[0]),
                    'level' => 'low'
                ];
            }
        }
    }

    // ===== ОЦЕНКА ЗАЩИЩЁННОСТИ ===== //
    if (empty($issues['critical']) && empty($issues['medium']) && empty($issues['low'])) {
        $rating = "Высокая. Уязвимостей не обнаружено.";
    } elseif (!empty($issues['critical'])) {
        $rating = "Низкая. Обнаружены критические уязвимости!";
    } else {
        $rating = "Средняя. Обнаружены уязвимости средней и низкой степени опасности.";
    }

    return [$issues, $rating, $highlights];
}

// ===== ЛОГИКА ЗАГРУЗКИ ФАЙЛА ===== //
$analysisResult = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {

    if ($_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $code = file_get_contents($_FILES['file']['tmp_name']);
        [$issues, $rating, $highlights] = analyzeCode($code);
        
        // Определяем язык по расширению файла
        $filename = $_FILES['file']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $langMap = [
            'php' => 'php',
            'html' => 'markup',
            'css' => 'css',
            'js' => 'javascript'
        ];
        $language = isset($langMap[$ext]) ? $langMap[$ext] : 'markup';

        // Применяем подсветку уязвимостей на стороне сервера
        $highlightedCode = highlightVulnerabilities($code, $highlights);

        $analysisResult = [
            'code' => $highlightedCode,
            'issues' => $issues,
            'rating' => $rating,
            'language' => $language,
            'filename' => $filename
        ];

    } else {
        $analysisResult = ["error" => "Ошибка загрузки файла."];
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Статический анализ - Лабораторная 2</title>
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

        /* Форма загрузки */
        .upload-section {
            background-color: #3a3a3a;
            border: 2px solid #555555;
            padding: 40px;
            margin-bottom: 50px;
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

        /* Результаты анализа */
        .results-section {
            background-color: #3a3a3a;
            border: 3px solid #555555;
            padding: 40px;
            margin-bottom: 50px;
        }

        .results-section h2 {
            font-size: 32px;
            margin-bottom: 30px;
            color: #ffffff;
            border-bottom: 2px solid #666666;
            padding-bottom: 15px;
        }

        .rating-box {
            background-color: #2d2d2d;
            border-left: 5px solid #ffffff;
            padding: 20px;
            margin-bottom: 30px;
            font-size: 20px;
            font-weight: bold;
        }

        .issues-section {
            margin-bottom: 30px;
        }

        .issues-section h3 {
            font-size: 24px;
            margin-bottom: 15px;
            padding: 10px;
            background-color: #2d2d2d;
        }

        .issues-critical h3 {
            color: #ff3333;
            border-left: 5px solid #ff3333;
        }

        .issues-medium h3 {
            color: #ff9900;
            border-left: 5px solid #ff9900;
        }

        .issues-low h3 {
            color: #ffcc00;
            border-left: 5px solid #ffcc00;
        }

        .issues-section ul {
            list-style: none;
            padding-left: 20px;
        }

        .issues-section li {
            padding: 10px;
            margin-bottom: 5px;
            background-color: #2d2d2d;
            border-left: 3px solid #666666;
        }

        .code-section {
            margin-top: 30px;
        }

        .code-section h3 {
            font-size: 24px;
            margin-bottom: 15px;
            color: #ffffff;
        }

        pre {
            max-height: 500px;
            margin: 0;
            background: #1a1a1a;
            color: #f8f8f2;
            padding: 20px;
            overflow: auto;
            font-family: 'Consolas', 'Monaco', 'Courier New', monospace;
            border: 2px solid #555555;
        }

        code {
            font-size: 14px;
            line-height: 1.8;
            font-family: 'Consolas', 'Monaco', 'Courier New', monospace;
        }

        /* Стили для подсветки уязвимостей */
        .vuln-critical {
            background-color: rgba(255, 50, 50, 0.6) !important;
            border-bottom: 2px solid #ff3333;
            padding: 2px 4px;
            border-radius: 3px;
            box-shadow: 0 0 8px rgba(255, 0, 0, 0.5);
            font-weight: bold;
        }

        .vuln-medium {
            background-color: rgba(255, 165, 0, 0.6) !important;
            border-bottom: 2px solid #ff9900;
            padding: 2px 4px;
            border-radius: 3px;
            box-shadow: 0 0 8px rgba(255, 165, 0, 0.5);
            font-weight: bold;
        }

        .vuln-low {
            background-color: rgba(255, 220, 0, 0.6) !important;
            border-bottom: 2px solid #ffcc00;
            padding: 2px 4px;
            border-radius: 3px;
            box-shadow: 0 0 8px rgba(255, 220, 0, 0.5);
            font-weight: bold;
        }

        .error-message {
            background-color: #ff3333;
            color: #ffffff;
            padding: 20px;
            text-align: center;
            font-size: 18px;
            font-weight: bold;
        }

        /* Легенда цветов */
        .color-legend {
            background-color: #2d2d2d;
            border: 2px solid #555555;
            padding: 20px;
            margin-bottom: 20px;
        }

        .color-legend h4 {
            font-size: 20px;
            margin-bottom: 15px;
            color: #ffffff;
        }

        .legend-items {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 15px;
            font-size: 16px;
        }

        .legend-box {
            width: 40px;
            height: 25px;
            border: 2px solid #666666;
            border-radius: 3px;
            flex-shrink: 0;
        }

        .legend-critical {
            background-color: rgba(255, 50, 50, 0.6);
            box-shadow: 0 0 8px rgba(255, 0, 0, 0.5);
        }

        .legend-medium {
            background-color: rgba(255, 165, 0, 0.6);
            box-shadow: 0 0 8px rgba(255, 165, 0, 0.5);
        }

        .legend-low {
            background-color: rgba(255, 220, 0, 0.6);
            box-shadow: 0 0 8px rgba(255, 220, 0, 0.5);
        }

        .legend-label {
            color: #dddddd;
            line-height: 1.4;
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

            .legend-item {
                font-size: 14px;
            }

            .legend-box {
                width: 35px;
                height: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Верхняя секция -->
        <div class="header-section">
            <img src="picture/4.jpg" alt="Static Analysis" class="header-image">
            <div class="header-text">
                <h1>Лабораторная работа 2</h1>
                <p>Статический анализ пользовательского кода</p>
            </div>
        </div>

        <!-- Информационный блок -->
        <div class="info-section">
            <p>Для статического анализа загрузите исправленные файлы и проверьте верность внесённых изменений</p>
        </div>

        <!-- Форма загрузки -->
        <div class="upload-section">
            <h2>Загрузка файла для анализа</h2>
            <form action="static_analysis.php" method="post" enctype="multipart/form-data" class="upload-form">
                <div class="file-input-wrapper">
                    <input type="file" name="file" required accept=".php,.html,.css,.js">
                </div>
                <button type="submit" class="submit-button">Анализировать код</button>
            </form>
        </div>

        <!-- Результаты анализа -->
        <?php if ($analysisResult): ?>
            <div class="results-section">
                <h2>Результаты анализа<?php if(isset($analysisResult['filename'])): ?> файла: <?= htmlspecialchars($analysisResult['filename']) ?><?php endif; ?></h2>

                <?php if (isset($analysisResult['error'])): ?>
                    <div class="error-message"><?= htmlspecialchars($analysisResult['error']) ?></div>
                <?php else: ?>

                    <div class="rating-box">
                        <strong>Оценка защищённости:</strong> <?= htmlspecialchars($analysisResult['rating']) ?>
                    </div>

                    <?php if (!empty($analysisResult['issues']['critical'])): ?>
                        <div class="issues-section issues-critical">
                            <h3>🔴 Критические уязвимости</h3>
                            <ul>
                                <?php foreach ($analysisResult['issues']['critical'] as $issue): ?>
                                    <li><?= htmlspecialchars($issue) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($analysisResult['issues']['medium'])): ?>
                        <div class="issues-section issues-medium">
                            <h3>🟠 Средние уязвимости</h3>
                            <ul>
                                <?php foreach ($analysisResult['issues']['medium'] as $issue): ?>
                                    <li><?= htmlspecialchars($issue) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($analysisResult['issues']['low'])): ?>
                        <div class="issues-section issues-low">
                            <h3>🟡 Низкие уязвимости</h3>
                            <ul>
                                <?php foreach ($analysisResult['issues']['low'] as $issue): ?>
                                    <li><?= htmlspecialchars($issue) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <div class="code-section">
                        <h3>Анализируемый код с подсветкой уязвимостей:</h3>
                        
                        <!-- Легенда цветов -->
                        <div class="color-legend">
                            <h4>Обозначения в коде:</h4>
                            <div class="legend-items">
                                <div class="legend-item">
                                    <span class="legend-box legend-critical"></span>
                                    <span class="legend-label"><strong>Красный</strong> — Критические уязвимости (требуют немедленного исправления)</span>
                                </div>
                                <div class="legend-item">
                                    <span class="legend-box legend-medium"></span>
                                    <span class="legend-label"><strong>Оранжевый</strong> — Средние уязвимости (сами по себе не приводят к реализации уязвимости, но могут быть использованы в совокупности с другими уязвимостями)</span>
                                </div>
                                <div class="legend-item">
                                    <span class="legend-box legend-low"></span>
                                    <span class="legend-label"><strong>Желтый</strong> — Низкие уязвимости (ситаксические ошибки кода)</span>
                                </div>
                            </div>
                        </div>

                        <pre><code><?= $analysisResult['code'] ?></code></pre>
                    </div>

                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Навигация -->
        <div class="nav-links">
            <a href="index.php">← Назад к лабораторной работе</a>
            <a href="dynamic_analysis.php">Динамический анализ →</a>
            <a href="../index.html">Главная страница</a>
        </div>
    </div>
</body>
</html>
