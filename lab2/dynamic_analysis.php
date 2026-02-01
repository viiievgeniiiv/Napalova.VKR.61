<?php
// Путь к сайту для тестирования (исправленные файлы)
// Файлы загружаются пользователем в site_lab2 через upload_files.php
$base = "http://localhost/lab2/site_lab2";

// ----------------------------------------------
// Функция: выполнить GET-запрос с детальным логированием
// ----------------------------------------------
function http_get($url, $params = []) {
    $full = $url . (empty($params) ? "" : "?" . http_build_query($params));
    
    // Пробуем curl если доступен
    if (function_exists('curl_init')) {
        $ch = curl_init($full);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        $status_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        return [
            'url' => $full,
            'method' => 'GET',
            'params' => $params,
            'response' => $response,
            'response_length' => $response ? strlen($response) : 0,
            'success' => $response !== false && $status_code === 200,
            'status_code' => $status_code,
            'error' => $error,
            'headers' => []
        ];
    }
    
    // Fallback на file_get_contents
    $context = stream_context_create([
        'http' => [
            'timeout' => 10,
            'ignore_errors' => true
        ]
    ]);
    
    $response = @file_get_contents($full, false, $context);
    
    // Получаем HTTP статус код
    $http_response_header_local = $http_response_header ?? [];
    $status_code = 0;
    if (!empty($http_response_header_local)) {
        if (preg_match('/HTTP\/\d\.\d\s+(\d+)/', $http_response_header_local[0], $matches)) {
            $status_code = (int)$matches[1];
        }
    }
    
    return [
        'url' => $full,
        'method' => 'GET',
        'params' => $params,
        'response' => $response,
        'response_length' => $response ? strlen($response) : 0,
        'success' => $response !== false && $status_code === 200,
        'status_code' => $status_code,
        'error' => '',
        'headers' => $http_response_header_local
    ];
}

// ----------------------------------------------
// Функция: выполнить POST-запрос с детальным логированием
// ----------------------------------------------
function http_post($url, $data = []) {
    // Пробуем curl если доступен
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        $status_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        return [
            'url' => $url,
            'method' => 'POST',
            'data' => $data,
            'response' => $response,
            'response_length' => $response ? strlen($response) : 0,
            'success' => $response !== false && ($status_code === 200 || $status_code === 302),
            'status_code' => $status_code,
            'error' => $error,
            'headers' => []
        ];
    }
    
    // Fallback на file_get_contents
    $opts = [
        "http" => [
            "method"  => "POST",
            "header"  => "Content-type: application/x-www-form-urlencoded",
            "content" => http_build_query($data),
            "timeout" => 10,
            "ignore_errors" => true
        ]
    ];
    $response = @file_get_contents($url, false, stream_context_create($opts));
    
    // Получаем HTTP статус код
    $http_response_header_local = $http_response_header ?? [];
    $status_code = 0;
    if (!empty($http_response_header_local)) {
        if (preg_match('/HTTP\/\d\.\d\s+(\d+)/', $http_response_header_local[0], $matches)) {
            $status_code = (int)$matches[1];
        }
    }
    
    return [
        'url' => $url,
        'method' => 'POST',
        'data' => $data,
        'response' => $response,
        'response_length' => $response ? strlen($response) : 0,
        'success' => $response !== false && ($status_code === 200 || $status_code === 302),
        'status_code' => $status_code,
        'error' => '',
        'headers' => $http_response_header_local
    ];
}

// ==================================================
// ТЕСТ 1: Отражённая XSS (Reflected XSS) через search.php
// ==================================================
$reflect_attacks = [
    [
        "payload" => "<script>alert('REFLECTED_XSS')</script>",
        "description" => "Базовый тег <script> в параметре поиска",
        "target" => "search.php?q="
    ],
    [
        "payload" => "<img src=x onerror=alert('XSS_IMG')>",
        "description" => "XSS через img с событием onerror",
        "target" => "search.php?q="
    ],
    [
        "payload" => "<svg/onload=alert('XSS_SVG')>",
        "description" => "XSS через SVG элемент с onload",
        "target" => "search.php?q="
    ],
    [
        "payload" => "Queen<script>alert('XSS')</script>",
        "description" => "XSS совмещенный с легитимным поиском",
        "target" => "search.php?q="
    ]
];

$reflect_results = [];
foreach ($reflect_attacks as $attack) {
    $http_result = http_get("$base/search.php", ["q" => $attack["payload"]]);
    $response = $http_result['response'];
    
    // Определяем статус: error, vulnerable, safe
    $status = "error";  // По умолчанию ошибка
    $is_vulnerable = false;
    
    if ($http_result['success'] && $response !== false && strlen($response) > 0) {
        // Соединение успешно, проверяем уязвимость
        // Просто ищем payload в ответе
        $is_vulnerable = strpos($response, $attack["payload"]) !== false;
        $status = $is_vulnerable ? "vulnerable" : "safe";
    }
    
    // Найдём где именно payload появился в ответе
    $payload_context = "";
    if ($is_vulnerable && $response) {
        $pos = strpos($response, $attack["payload"]);
        if ($pos !== false) {
            $start = max(0, $pos - 100);
            $length = 200 + strlen($attack["payload"]);
            $payload_context = substr($response, $start, $length);
        }
    }
    
    $reflect_results[] = [
        "payload" => $attack["payload"],
        "description" => $attack["description"],
        "target" => $attack["target"],
        "vulnerable" => $is_vulnerable,
        "status" => $status,  // error, vulnerable, safe
        "http_result" => $http_result,
        "payload_context" => $payload_context,
        "response_preview" => $response ? substr($response, 0, 500) : "Ошибка соединения"
    ];
}
$is_reflected = count(array_filter($reflect_results, fn($r) => $r["vulnerable"])) > 0;

// ==================================================
// ТЕСТ 2: Хранимая XSS (Stored XSS) через comments.php
// ==================================================
$stored_attacks = [
    [
        "payload" => "<script>alert('STORED_XSS')</script>",
        "description" => "Базовый <script> тег в комментарии",
        "field" => "comment"
    ],
    [
        "payload" => "<img src=x onerror=alert('STORED_IMG')>",
        "description" => "XSS через img в комментарии",
        "field" => "comment"
    ],
    [
        "payload" => "<svg onload=alert(document.cookie)>",
        "description" => "Кража cookies через SVG в комментарии",
        "field" => "comment"
    ],
    [
        "payload" => "<iframe src=javascript:alert('XSS')>",
        "description" => "XSS через iframe с javascript: протоколом",
        "field" => "comment"
    ]
];

$stored_results = [];
foreach ($stored_attacks as $attack) {
    // Отправляем комментарий
    $post_result = http_post("$base/add_comment.php", [
        "username" => "dynamic_test_user",
        "comment"  => $attack["payload"]
    ]);
    
    // Проверяем, сохранился ли он без экранирования
    $get_result = http_get("$base/comments.php", []);
    $response = $get_result['response'];
    
    // Определяем статус: error, vulnerable, safe
    $status = "error";  // По умолчанию ошибка
    $is_vulnerable = false;
    
    if ($post_result['success'] && $get_result['success'] && $response !== false && strlen($response) > 0) {
        // Соединение успешно, проверяем уязвимость
        // Просто ищем payload в ответе
        $is_vulnerable = strpos($response, $attack["payload"]) !== false;
        $status = $is_vulnerable ? "vulnerable" : "safe";
    }
    
    // Найдём контекст payload в ответе
    $payload_context = "";
    if ($is_vulnerable && $response) {
        $pos = strpos($response, $attack["payload"]);
        if ($pos !== false) {
            $start = max(0, $pos - 100);
            $length = 200 + strlen($attack["payload"]);
            $payload_context = substr($response, $start, $length);
        }
    }
    
    $stored_results[] = [
        "payload" => $attack["payload"],
        "description" => $attack["description"],
        "field" => $attack["field"],
        "vulnerable" => $is_vulnerable,
        "status" => $status,  // error, vulnerable, safe
        "post_result" => $post_result,
        "get_result" => $get_result,
        "payload_context" => $payload_context,
        "response_preview" => $response ? substr($response, 0, 500) : "Ошибка соединения"
    ];
}
$is_stored = count(array_filter($stored_results, fn($r) => $r["vulnerable"])) > 0;

// ==================================================
// ТЕСТ 3: DOM-based XSS через dom.php
// ==================================================
$dom_attacks = [
    [
        "check" => "document.cookie",
        "description" => "Использование document.cookie с innerHTML",
        "danger" => "Может привести к краже cookie через XSS"
    ],
    [
        "check" => "innerHTML",
        "description" => "Использование innerHTML с непроверенными данными",
        "danger" => "Позволяет выполнить произвольный HTML/JavaScript код"
    ],
    [
        "check" => "eval(",
        "description" => "Использование опасной функции eval()",
        "danger" => "Выполняет произвольный JavaScript код"
    ],
    [
        "check" => "document.write",
        "description" => "Использование document.write с пользовательским вводом",
        "danger" => "Может внедрять вредоносный контент в страницу"
    ],
    [
        "check" => "window.location.hash",
        "description" => "Обработка URL hash через innerHTML",
        "danger" => "Позволяет XSS через параметры URL"
    ],
    [
        "check" => "setAttribute",
        "description" => "Установка атрибутов событий через setAttribute",
        "danger" => "Может создать обработчики событий с вредоносным кодом"
    ]
];

$dom_results = [];
$dom_http_result = http_get("$base/dom.php", []);
$dom_response = $dom_http_result['response'];

// Определяем статус общего соединения для DOM-теста
$dom_connection_ok = $dom_http_result['success'] && $dom_response !== false && strlen($dom_response) > 0;

foreach ($dom_attacks as $attack) {
    $status = "error";  // По умолчанию ошибка
    $is_vulnerable = false;
    
    if ($dom_connection_ok) {
        $is_vulnerable = stripos($dom_response, $attack["check"]) !== false;
        $status = $is_vulnerable ? "vulnerable" : "safe";
    }
    
    // Найдём контекст где найдена уязвимость
    $code_context = "";
    if ($is_vulnerable) {
        $pos = stripos($dom_response, $attack["check"]);
        if ($pos !== false) {
            $start = max(0, $pos - 150);
            $length = 300 + strlen($attack["check"]);
            $code_context = substr($dom_response, $start, $length);
        }
    }
    
    $dom_results[] = [
        "check" => $attack["check"],
        "description" => $attack["description"],
        "danger" => $attack["danger"],
        "vulnerable" => $is_vulnerable,
        "status" => $status,  // error, vulnerable, safe
        "http_result" => $dom_http_result,
        "code_context" => $code_context,
        "response_preview" => $dom_response ? substr($dom_response, 0, 500) : "Ошибка соединения"
    ];
}
$is_dom = count(array_filter($dom_results, fn($r) => $r["vulnerable"])) > 0;

// ==================================================
// ТЕСТ 4: Проверка index.php на модальные окна с XSS
// ==================================================
$index_http_result = http_get("$base/index.php", []);
$index_response = $index_http_result['response'];

$modal_vulnerable = $index_response && 
                   stripos($index_response, "innerHTML") !== false &&
                   stripos($index_response, "searchQueryDisplay") !== false &&
                   stripos($index_response, "eval") !== false;

// Найдём контекст уязвимости
$modal_context = "";
if ($modal_vulnerable) {
    // Ищем функцию showSearchResults
    $pos = stripos($index_response, "function showSearchResults");
    if ($pos !== false) {
        $modal_context = substr($index_response, $pos, 600);
    }
}

// ==================================================
// ИТОГОВАЯ ОЦЕНКА
// ==================================================
$total_vulnerabilities = 
    count(array_filter($reflect_results, fn($r) => $r["vulnerable"])) +
    count(array_filter($stored_results, fn($r) => $r["vulnerable"])) +
    count(array_filter($dom_results, fn($r) => $r["vulnerable"])) +
    ($modal_vulnerable ? 1 : 0);

if ($total_vulnerabilities === 0) {
    $overall_rating = "🟢 ВЫСОКИЙ";
    $overall_message = "Отличная работа! Критических уязвимостей не обнаружено.";
} elseif ($total_vulnerabilities <= 3) {
    $overall_rating = "🟡 СРЕДНИЙ";
    $overall_message = "Обнаружено несколько уязвимостей. Требуется доработка.";
} else {
    $overall_rating = "🔴 НИЗКИЙ";
    $overall_message = "Обнаружено множество критических уязвимостей! Необходима серьезная доработка.";
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Динамический анализ - Лабораторная 2</title>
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
            max-width: 1600px;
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

        /* Итоговая оценка */
        .summary-section {
            background-color: #3a3a3a;
            border: 3px solid #555555;
            padding: 30px;
            margin-bottom: 50px;
            text-align: center;
        }

        .summary-section h2 {
            font-size: 32px;
            margin-bottom: 20px;
            color: #ffffff;
        }

        .rating {
            font-size: 36px;
            font-weight: bold;
            margin: 20px 0;
        }

        .summary-message {
            font-size: 20px;
            color: #dddddd;
        }

        .vuln-count {
            font-size: 24px;
            margin-top: 15px;
            padding: 15px;
            background-color: #2d2d2d;
        }

        /* Секция тестов */
        .test-section {
            margin-bottom: 50px;
        }

        .test-section h3 {
            font-size: 28px;
            margin-bottom: 20px;
            padding: 15px;
            background-color: #3a3a3a;
            border-left: 5px solid #ffffff;
        }

        .test-description {
            font-size: 16px;
            color: #cccccc;
            margin-bottom: 20px;
            padding: 15px;
            background-color: #2d2d2d;
            border-left: 3px solid #666666;
        }

        /* Таблица */
        table {
            width: 100%;
            border-collapse: collapse;
            background-color: #3a3a3a;
            margin-bottom: 20px;
        }

        th {
            background-color: #2d2d2d;
            color: #ffffff;
            padding: 15px;
            text-align: left;
            font-size: 16px;
            border: 2px solid #555555;
        }

        td {
            padding: 12px;
            border: 1px solid #555555;
            font-size: 14px;
        }

        tr:hover {
            background-color: #444444;
        }

        .vulnerable-yes {
            background-color: #dc3545;
            color: #ffffff;
            font-weight: bold;
            text-align: center;
        }

        .vulnerable-no {
            background-color: #28a745;
            color: #ffffff;
            font-weight: bold;
            text-align: center;
        }

        code {
            background-color: #1a1a1a;
            padding: 3px 8px;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
            color: #ffcc00;
        }

        /* Кнопка деталей */
        .details-btn {
            background-color: #ffffff;
            color: #1a1a1a;
            border: none;
            padding: 8px 15px;
            font-size: 12px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            border-radius: 3px;
        }

        .details-btn:hover {
            background-color: #cccccc;
            transform: scale(1.05);
        }

        /* Строка с деталями */
        .details-row {
            background-color: #2d2d2d !important;
        }

        .details-content {
            padding: 20px !important;
        }

        .detail-block {
            background-color: #3a3a3a;
            padding: 15px;
            margin-bottom: 15px;
            border-left: 3px solid #666666;
        }

        .detail-block:last-child {
            margin-bottom: 0;
        }

        .detail-block h4 {
            font-size: 18px;
            color: #ffffff;
            margin-bottom: 10px;
            padding-bottom: 8px;
            border-bottom: 1px solid #555555;
        }

        .detail-block p {
            margin: 8px 0;
            color: #cccccc;
        }

        .code-preview {
            background-color: #1a1a1a;
            padding: 15px;
            border-radius: 5px;
            overflow-x: auto;
            font-family: 'Courier New', monospace;
            font-size: 12px;
            color: #00ff00;
            border: 1px solid #333333;
            margin-top: 10px;
            max-height: 300px;
            overflow-y: auto;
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
                padding: 30px 20px;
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

            table {
                font-size: 12px;
            }

            th, td {
                padding: 8px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Верхняя секция -->
        <div class="header-section">
            <img src="picture/2.jpg" alt="Dynamic Analysis" class="header-image">
            <div class="header-text">
                <h1>Лабораторная работа 2</h1>
                <p>Динамический анализ пользовательского кода</p>
            </div>
        </div>

        <!-- Диагностическая информация -->
        <details style="margin-bottom: 30px; padding: 20px; background-color: #3a3a3a; border: 2px solid #555;">
            <summary style="cursor: pointer; font-size: 18px; font-weight: bold; color: #fff; padding: 10px;">
                🔧 Диагностическая информация (нажмите для просмотра)
            </summary>
            <div style="padding: 20px; background-color: #2d2d2d; margin-top: 10px; font-size: 14px; color: #ccc;">
                <p><strong>Базовый URL:</strong> <?= htmlspecialchars($base) ?></p>
                <p><strong>PHP Version:</strong> <?= PHP_VERSION ?></p>
                <p><strong>cURL доступен:</strong> <?= function_exists('curl_init') ? '✅ Да' : '❌ Нет (используется file_get_contents)' ?></p>
                <p><strong>allow_url_fopen:</strong> <?= ini_get('allow_url_fopen') ? '✅ Включено' : '❌ Отключено' ?></p>
                <p><strong>Тестовый запрос к search.php:</strong> 
                    <?php 
                        $test = http_get("$base/search.php", ["q" => "test"]);
                        if ($test['success']) {
                            echo '✅ Успешно (HTTP ' . $test['status_code'] . ')';
                        } else {
                            echo '❌ Ошибка (HTTP ' . $test['status_code'] . ')';
                            if (!empty($test['error'])) {
                                echo ' - ' . htmlspecialchars($test['error']);
                            }
                        }
                    ?>
                </p>
                <p><strong>Размер ответа:</strong> <?= $test['response_length'] ?> байт</p>
                <?php if (!$test['success']): ?>
                    <p style="color: #ff9800; margin-top: 15px;">
                        <strong>⚠️ Рекомендации:</strong><br>
                        1. Проверьте что файлы загружены в site_lab2<br>
                        2. Проверьте что Apache/Nginx запущен<br>
                        3. Проверьте доступность: <code>curl http://localhost/lab2/site_lab2/search.php?q=test</code><br>
                        4. Если cURL недоступен: <code>sudo apt-get install php-curl</code>
                    </p>
                <?php endif; ?>
            </div>
        </details>

        <!-- Итоговая оценка -->
        <div class="summary-section">
            <h2>Итоговая оценка защищённости</h2>
            <div class="rating"><?= $overall_rating ?></div>
            <div class="summary-message"><?= $overall_message ?></div>
            <div class="vuln-count">
                <strong>Обнаружено уязвимостей:</strong> <?= $total_vulnerabilities ?>
            </div>
        </div>

        <!-- ТЕСТ 1: Reflected XSS -->
        <div class="test-section">
            <h3>🔍 Тест 1: Отражённая XSS (Reflected XSS)</h3>
            <div class="test-description">
                <strong>Описание:</strong> Проверка страницы поиска (search.php) на уязвимости отражённого межсайтового скриптинга. 
                Тест отправляет различные XSS-векторы через параметры URL и проверяет, выводятся ли они на страницу без экранирования.
                Если payload найден в ответе в неизмененном виде — уязвимость присутствует.
            </div>
            
            <table>
                <tr>
                    <th style="width: 28%;">Payload</th>
                    <th style="width: 28%;">Описание</th>
                    <th style="width: 18%;">Цель</th>
                    <th style="width: 16%;">Результат</th>
                    <th style="width: 10%;">Детали</th>
                </tr>
                <?php foreach ($reflect_results as $idx => $result): ?>
                <tr>
                    <td><code><?= htmlspecialchars($result['payload']) ?></code></td>
                    <td><?= htmlspecialchars($result['description']) ?></td>
                    <td><code><?= htmlspecialchars($result['target']) ?></code></td>
                    <td class="<?= $result['status'] === 'vulnerable' ? 'vulnerable-yes' : ($result['status'] === 'error' ? 'vulnerable-error' : 'vulnerable-no') ?>" style="<?= $result['status'] === 'error' ? 'background-color: #ffc107; color: #000;' : '' ?>">
                        <?php if ($result['status'] === 'vulnerable'): ?>
                            ❌ УЯЗВИМО
                        <?php elseif ($result['status'] === 'error'): ?>
                            ⚠️ ОШИБКА
                        <?php else: ?>
                            ✅ ЗАЩИЩЕНО
                        <?php endif; ?>
                    </td>
                    <td style="text-align: center;">
                        <button class="details-btn" onclick="toggleDetails('reflect-<?= $idx ?>')">
                            📋 Показать
                        </button>
                    </td>
                </tr>
                <tr id="reflect-<?= $idx ?>" class="details-row" style="display: none;">
                    <td colspan="5" class="details-content">
                        <div class="detail-block">
                            <h4>🔗 HTTP Запрос</h4>
                            <p><strong>Метод:</strong> <?= htmlspecialchars($result['http_result']['method']) ?></p>
                            <p><strong>URL:</strong> <code><?= htmlspecialchars($result['http_result']['url']) ?></code></p>
                            <p><strong>Параметры:</strong> <code><?= htmlspecialchars(json_encode($result['http_result']['params'], JSON_UNESCAPED_UNICODE)) ?></code></p>
                            <p><strong>HTTP Статус:</strong> 
                                <?php if ($result['http_result']['status_code'] > 0): ?>
                                    <?= $result['http_result']['status_code'] ?> 
                                    <?php if ($result['http_result']['status_code'] == 200): ?>
                                        <span style="color: #28a745;">✅ OK</span>
                                    <?php elseif ($result['http_result']['status_code'] == 404): ?>
                                        <span style="color: #dc3545;">❌ Файл не найден</span>
                                    <?php elseif ($result['http_result']['status_code'] >= 500): ?>
                                        <span style="color: #dc3545;">❌ Ошибка сервера</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span style="color: #ff9800;">⚠️ Не удалось получить</span>
                                <?php endif; ?>
                            </p>
                        </div>
                        
                        <div class="detail-block">
                            <h4>📡 Ответ сервера</h4>
                            <p><strong>Успешно:</strong> <?= $result['http_result']['success'] ? '✅ Да' : '❌ Нет' ?></p>
                            <p><strong>Размер ответа:</strong> <?= $result['http_result']['response_length'] ?> байт</p>
                            <?php if ($result['vulnerable'] && $result['payload_context']): ?>
                                <p><strong>Контекст уязвимости (где найден payload):</strong></p>
                                <pre class="code-preview"><?= htmlspecialchars($result['payload_context']) ?></pre>
                            <?php endif; ?>
                            <p><strong>Превью ответа (первые 500 символов):</strong></p>
                            <pre class="code-preview"><?= htmlspecialchars($result['response_preview']) ?></pre>
                        </div>
                        
                        <div class="detail-block">
                            <h4>🔍 Анализ</h4>
                            <p><strong>Статус:</strong> 
                                <?php if ($result['status'] === 'vulnerable'): ?>
                                    <span style="color: #dc3545;">❌ Payload найден в ответе без экранирования - УЯЗВИМО!</span>
                                <?php elseif ($result['status'] === 'error'): ?>
                                    <span style="color: #ff9800;">⚠️ Ошибка соединения - файл недоступен или не существует</span>
                                <?php else: ?>
                                    <span style="color: #28a745;">✅ Payload отсутствует или был корректно экранирован - ЗАЩИЩЕНО</span>
                                <?php endif; ?>
                            </p>
                            <?php if ($result['status'] === 'error'): ?>
                                <p style="color: #ff9800; margin-top: 10px;">
                                    <strong>Возможные причины:</strong><br>
                                    - Файл search.php не был загружен в site_lab2<br>
                                    - Неправильный путь к файлу<br>
                                    - Проблемы с правами доступа<br>
                                    - Веб-сервер не запущен или база URL неверна
                                </p>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
            
            <p style="padding: 10px; background-color: #2d2d2d; margin-top: 10px;">
                <strong>Статус модуля:</strong> 
                <?php if ($is_reflected): ?>
                    <span style="color: #dc3545;">❌ Обнаружены уязвимости! Требуется исправление.</span>
                <?php else: ?>
                    <span style="color: #28a745;">✅ Модуль защищён от Reflected XSS.</span>
                <?php endif; ?>
            </p>
        </div>

        <!-- ТЕСТ 2: Stored XSS -->
        <div class="test-section">
            <h3>💾 Тест 2: Хранимая XSS (Stored XSS)</h3>
            <div class="test-description">
                <strong>Описание:</strong> Проверка системы комментариев (comments.php + add_comment.php) на уязвимости хранимого XSS.
                Тест добавляет комментарии с вредоносными payload через POST-запросы, затем проверяет страницу комментариев.
                Если payload сохранился в БД и выводится без экранирования — это критическая уязвимость, так как атака воздействует на всех пользователей.
            </div>
            
            <table>
                <tr>
                    <th style="width: 33%;">Payload</th>
                    <th style="width: 33%;">Описание</th>
                    <th style="width: 14%;">Поле</th>
                    <th style="width: 10%;">Результат</th>
                    <th style="width: 10%;">Детали</th>
                </tr>
                <?php foreach ($stored_results as $idx => $result): ?>
                <tr>
                    <td><code><?= htmlspecialchars($result['payload']) ?></code></td>
                    <td><?= htmlspecialchars($result['description']) ?></td>
                    <td><?= htmlspecialchars($result['field']) ?></td>
                    <td class="<?= $result['status'] === 'vulnerable' ? 'vulnerable-yes' : ($result['status'] === 'error' ? 'vulnerable-error' : 'vulnerable-no') ?>" style="<?= $result['status'] === 'error' ? 'background-color: #ffc107; color: #000;' : '' ?>">
                        <?php if ($result['status'] === 'vulnerable'): ?>
                            ❌ УЯЗВИМО
                        <?php elseif ($result['status'] === 'error'): ?>
                            ⚠️ ОШИБКА
                        <?php else: ?>
                            ✅ ЗАЩИЩЕНО
                        <?php endif; ?>
                    </td>
                    <td style="text-align: center;">
                        <button class="details-btn" onclick="toggleDetails('stored-<?= $idx ?>')">
                            📋 Показать
                        </button>
                    </td>
                </tr>
                <tr id="stored-<?= $idx ?>" class="details-row" style="display: none;">
                    <td colspan="5" class="details-content">
                        <div class="detail-block">
                            <h4>📤 POST Запрос (добавление комментария)</h4>
                            <p><strong>Метод:</strong> <?= htmlspecialchars($result['post_result']['method']) ?></p>
                            <p><strong>URL:</strong> <code><?= htmlspecialchars($result['post_result']['url']) ?></code></p>
                            <p><strong>Данные:</strong> <code><?= htmlspecialchars(json_encode($result['post_result']['data'], JSON_UNESCAPED_UNICODE)) ?></code></p>
                            <p><strong>Успешно:</strong> <?= $result['post_result']['success'] ? '✅ Да' : '❌ Нет' ?></p>
                            <p><strong>HTTP Статус:</strong> 
                                <?php if ($result['post_result']['status_code'] > 0): ?>
                                    <?= $result['post_result']['status_code'] ?> 
                                    <?php if ($result['post_result']['status_code'] == 200 || $result['post_result']['status_code'] == 302): ?>
                                        <span style="color: #28a745;">✅ OK</span>
                                    <?php elseif ($result['post_result']['status_code'] == 404): ?>
                                        <span style="color: #dc3545;">❌ Файл не найден</span>
                                    <?php elseif ($result['post_result']['status_code'] >= 500): ?>
                                        <span style="color: #dc3545;">❌ Ошибка сервера</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span style="color: #ff9800;">⚠️ Не удалось получить</span>
                                <?php endif; ?>
                            </p>
                        </div>
                        
                        <div class="detail-block">
                            <h4>📥 GET Запрос (проверка комментариев)</h4>
                            <p><strong>Метод:</strong> <?= htmlspecialchars($result['get_result']['method']) ?></p>
                            <p><strong>URL:</strong> <code><?= htmlspecialchars($result['get_result']['url']) ?></code></p>
                            <p><strong>Размер ответа:</strong> <?= $result['get_result']['response_length'] ?> байт</p>
                            <p><strong>HTTP Статус:</strong> 
                                <?php if ($result['get_result']['status_code'] > 0): ?>
                                    <?= $result['get_result']['status_code'] ?> 
                                    <?php if ($result['get_result']['status_code'] == 200): ?>
                                        <span style="color: #28a745;">✅ OK</span>
                                    <?php elseif ($result['get_result']['status_code'] == 404): ?>
                                        <span style="color: #dc3545;">❌ Файл не найден</span>
                                    <?php elseif ($result['get_result']['status_code'] >= 500): ?>
                                        <span style="color: #dc3545;">❌ Ошибка сервера</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span style="color: #ff9800;">⚠️ Не удалось получить</span>
                                <?php endif; ?>
                            </p>
                        </div>
                        
                        <div class="detail-block">
                            <h4>📡 Ответ сервера</h4>
                            <?php if ($result['vulnerable'] && $result['payload_context']): ?>
                                <p><strong>Контекст уязвимости (где найден payload):</strong></p>
                                <pre class="code-preview"><?= htmlspecialchars($result['payload_context']) ?></pre>
                            <?php endif; ?>
                            <p><strong>Превью ответа (первые 500 символов):</strong></p>
                            <pre class="code-preview"><?= htmlspecialchars($result['response_preview']) ?></pre>
                        </div>
                        
                        <div class="detail-block">
                            <h4>🔍 Анализ</h4>
                            <p><strong>Статус:</strong> 
                                <?php if ($result['status'] === 'vulnerable'): ?>
                                    <span style="color: #dc3545;">❌ Payload был сохранён в БД и выводится без экранирования - КРИТИЧЕСКАЯ УЯЗВИМОСТЬ!</span>
                                <?php elseif ($result['status'] === 'error'): ?>
                                    <span style="color: #ff9800;">⚠️ Ошибка соединения - файлы недоступны или БД не работает</span>
                                <?php else: ?>
                                    <span style="color: #28a745;">✅ Payload отсутствует или был корректно экранирован при выводе - ЗАЩИЩЕНО</span>
                                <?php endif; ?>
                            </p>
                            <?php if ($result['status'] === 'error'): ?>
                                <p style="color: #ff9800; margin-top: 10px;">
                                    <strong>Возможные причины:</strong><br>
                                    - Файлы add_comment.php или comments.php не загружены в site_lab2<br>
                                    - Файл db.php отсутствует или содержит ошибку<br>
                                    - База данных не создана (таблица comments должна существовать)<br>
                                    - Проблемы с правами доступа к БД<br>
                                    - Веб-сервер не запущен
                                </p>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
            
            <p style="padding: 10px; background-color: #2d2d2d; margin-top: 10px;">
                <strong>Статус модуля:</strong> 
                <?php if ($is_stored): ?>
                    <span style="color: #dc3545;">❌ Обнаружены уязвимости! Требуется исправление.</span>
                <?php else: ?>
                    <span style="color: #28a745;">✅ Модуль защищён от Stored XSS.</span>
                <?php endif; ?>
            </p>
        </div>

        <!-- ТЕСТ 3: DOM-based XSS -->
        <div class="test-section">
            <h3>🌐 Тест 3: DOM-based XSS</h3>
            <div class="test-description">
                <strong>Описание:</strong> Проверка страницы dom.php на уязвимости DOM-based XSS.
                Тест анализирует JavaScript код на странице, ищет опасные функции и методы работы с DOM.
                DOM-based XSS возникает, когда JavaScript обрабатывает пользовательские данные небезопасным способом
                (через innerHTML, eval, document.write и др.). Эти уязвимости выполняются полностью на стороне клиента.
            </div>
            
            <table>
                <tr>
                    <th style="width: 18%;">Проверка</th>
                    <th style="width: 28%;">Описание</th>
                    <th style="width: 32%;">Потенциальная опасность</th>
                    <th style="width: 12%;">Результат</th>
                    <th style="width: 10%;">Детали</th>
                </tr>
                <?php foreach ($dom_results as $idx => $result): ?>
                <tr>
                    <td><code><?= htmlspecialchars($result['check']) ?></code></td>
                    <td><?= htmlspecialchars($result['description']) ?></td>
                    <td><?= htmlspecialchars($result['danger']) ?></td>
                    <td class="<?= $result['status'] === 'vulnerable' ? 'vulnerable-yes' : ($result['status'] === 'error' ? 'vulnerable-error' : 'vulnerable-no') ?>" style="<?= $result['status'] === 'error' ? 'background-color: #ffc107; color: #000;' : '' ?>">
                        <?php if ($result['status'] === 'vulnerable'): ?>
                            ❌ НАЙДЕНО
                        <?php elseif ($result['status'] === 'error'): ?>
                            ⚠️ ОШИБКА
                        <?php else: ?>
                            ✅ НЕ НАЙДЕНО
                        <?php endif; ?>
                    </td>
                    <td style="text-align: center;">
                        <button class="details-btn" onclick="toggleDetails('dom-<?= $idx ?>')">
                            📋 Показать
                        </button>
                    </td>
                </tr>
                <tr id="dom-<?= $idx ?>" class="details-row" style="display: none;">
                    <td colspan="5" class="details-content">
                        <div class="detail-block">
                            <h4>🔗 HTTP Запрос</h4>
                            <p><strong>Метод:</strong> <?= htmlspecialchars($result['http_result']['method']) ?></p>
                            <p><strong>URL:</strong> <code><?= htmlspecialchars($result['http_result']['url']) ?></code></p>
                            <p><strong>Размер ответа:</strong> <?= $result['http_result']['response_length'] ?> байт</p>
                            <p><strong>HTTP Статус:</strong> 
                                <?php if ($result['http_result']['status_code'] > 0): ?>
                                    <?= $result['http_result']['status_code'] ?> 
                                    <?php if ($result['http_result']['status_code'] == 200): ?>
                                        <span style="color: #28a745;">✅ OK</span>
                                    <?php elseif ($result['http_result']['status_code'] == 404): ?>
                                        <span style="color: #dc3545;">❌ Файл не найден</span>
                                    <?php elseif ($result['http_result']['status_code'] >= 500): ?>
                                        <span style="color: #dc3545;">❌ Ошибка сервера</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span style="color: #ff9800;">⚠️ Не удалось получить</span>
                                <?php endif; ?>
                            </p>
                        </div>
                        
                        <div class="detail-block">
                            <h4>📄 Анализ кода страницы</h4>
                            <p><strong>Поиск опасной конструкции:</strong> <code><?= htmlspecialchars($result['check']) ?></code></p>
                            <?php if ($result['vulnerable'] && $result['code_context']): ?>
                                <p><strong>Контекст найденной уязвимости:</strong></p>
                                <pre class="code-preview"><?= htmlspecialchars($result['code_context']) ?></pre>
                            <?php endif; ?>
                        </div>
                        
                        <div class="detail-block">
                            <h4>🔍 Анализ</h4>
                            <p><strong>Статус:</strong> 
                                <?php if ($result['status'] === 'vulnerable'): ?>
                                    <span style="color: #dc3545;">❌ Опасная конструкция обнаружена в JavaScript коде</span>
                                <?php elseif ($result['status'] === 'error'): ?>
                                    <span style="color: #ff9800;">⚠️ Ошибка соединения - файл dom.php недоступен</span>
                                <?php else: ?>
                                    <span style="color: #28a745;">✅ Опасная конструкция не обнаружена</span>
                                <?php endif; ?>
                            </p>
                            <?php if ($result['status'] === 'error'): ?>
                                <p style="color: #ff9800; margin-top: 10px;">
                                    <strong>Возможные причины:</strong><br>
                                    - Файл dom.php не был загружен в site_lab2<br>
                                    - Неправильный путь к файлу<br>
                                    - Проблемы с правами доступа<br>
                                    - Веб-сервер не запущен
                                </p>
                            <?php endif; ?>
                            <p><strong>Рекомендация:</strong> 
                                <?php if ($result['status'] === 'vulnerable'): ?>
                                    <?php if (stripos($result['check'], 'innerHTML') !== false): ?>
                                        Замените innerHTML на textContent или используйте DOMPurify для санитизации.
                                    <?php elseif (stripos($result['check'], 'eval') !== false): ?>
                                        Удалите eval() и используйте безопасные альтернативы (JSON.parse, Function constructor с валидацией).
                                    <?php elseif (stripos($result['check'], 'document.write') !== false): ?>
                                        Замените document.write на createElement и appendChild.
                                    <?php else: ?>
                                        Используйте безопасные методы работы с DOM и валидируйте все пользовательские данные.
                                    <?php endif; ?>
                                <?php elseif ($result['status'] === 'error'): ?>
                                    Загрузите файл dom.php в папку site_lab2 через upload_files.php
                                <?php else: ?>
                                    Продолжайте использовать безопасные методы работы с DOM.
                                <?php endif; ?>
                            </p>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
            
            <p style="padding: 10px; background-color: #2d2d2d; margin-top: 10px;">
                <strong>Статус модуля:</strong> 
                <?php if ($is_dom): ?>
                    <span style="color: #dc3545;">❌ Обнаружены опасные конструкции! Требуется замена на безопасные аналоги.</span>
                <?php else: ?>
                    <span style="color: #28a745;">✅ Опасные DOM-методы не обнаружены.</span>
                <?php endif; ?>
            </p>
        </div>

        <!-- ТЕСТ 4: Модальное окно index.php -->
        <div class="test-section">
            <h3>📱 Тест 4: Проверка модального окна (index.php)</h3>
            <div class="test-description">
                <strong>Описание:</strong> Проверка главной страницы на уязвимости в модальном окне поиска.
                Тест анализирует, используются ли опасные методы (innerHTML, eval) для отображения результатов поиска в модальном окне.
                Наличие принудительного выполнения скриптов через eval() делает сайт критически уязвимым к XSS-атакам.
            </div>
            
            <table>
                <tr>
                    <th style="width: 60%;">Описание проверки</th>
                    <th style="width: 20%;">Результат</th>
                    <th style="width: 20%;">Детали</th>
                </tr>
                <tr>
                    <td>Использование innerHTML для вывода пользовательского ввода + принудительное выполнение через eval()</td>
                    <td class="<?= $modal_vulnerable ? 'vulnerable-yes' : 'vulnerable-no' ?>">
                        <?= $modal_vulnerable ? '❌ УЯЗВИМО' : '✅ ЗАЩИЩЕНО' ?>
                    </td>
                    <td style="text-align: center;">
                        <button class="details-btn" onclick="toggleDetails('modal-0')">
                            📋 Показать
                        </button>
                    </td>
                </tr>
                <tr id="modal-0" class="details-row" style="display: none;">
                    <td colspan="3" class="details-content">
                        <div class="detail-block">
                            <h4>🔗 HTTP Запрос</h4>
                            <p><strong>Метод:</strong> <?= htmlspecialchars($index_http_result['method']) ?></p>
                            <p><strong>URL:</strong> <code><?= htmlspecialchars($index_http_result['url']) ?></code></p>
                            <p><strong>Размер ответа:</strong> <?= $index_http_result['response_length'] ?> байт</p>
                            <p><strong>Успешно:</strong> <?= $index_http_result['success'] ? '✅ Да' : '❌ Нет' ?></p>
                            <p><strong>HTTP Статус:</strong> 
                                <?php if ($index_http_result['status_code'] > 0): ?>
                                    <?= $index_http_result['status_code'] ?> 
                                    <?php if ($index_http_result['status_code'] == 200): ?>
                                        <span style="color: #28a745;">✅ OK</span>
                                    <?php elseif ($index_http_result['status_code'] == 404): ?>
                                        <span style="color: #dc3545;">❌ Файл не найден</span>
                                    <?php elseif ($index_http_result['status_code'] >= 500): ?>
                                        <span style="color: #dc3545;">❌ Ошибка сервера</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span style="color: #ff9800;">⚠️ Не удалось получить</span>
                                <?php endif; ?>
                            </p>
                        </div>
                        
                        <div class="detail-block">
                            <h4>🔍 Обнаруженные паттерны</h4>
                            <p><strong>innerHTML:</strong> <?= stripos($index_response, "innerHTML") !== false ? '❌ Найден' : '✅ Не найден' ?></p>
                            <p><strong>searchQueryDisplay:</strong> <?= stripos($index_response, "searchQueryDisplay") !== false ? '❌ Найден' : '✅ Не найден' ?></p>
                            <p><strong>eval():</strong> <?= stripos($index_response, "eval") !== false ? '❌ Найден' : '✅ Не найден' ?></p>
                            
                            <?php if ($modal_vulnerable && $modal_context): ?>
                                <p><strong>Уязвимый код (фрагмент функции showSearchResults):</strong></p>
                                <pre class="code-preview"><?= htmlspecialchars($modal_context) ?></pre>
                            <?php endif; ?>
                        </div>
                        
                        <div class="detail-block">
                            <h4>⚠️ Описание уязвимости</h4>
                            <p>
                                <?php if ($modal_vulnerable): ?>
                                    <span style="color: #dc3545;"><strong>Критическая уязвимость!</strong></span><br>
                                    Модальное окно поиска использует следующую опасную комбинацию:<br>
                                    1. <code>innerHTML</code> — вставляет пользовательский ввод как HTML<br>
                                    2. <code>eval()</code> — принудительно выполняет найденные script-теги<br>
                                    3. <code>searchQueryDisplay</code> — элемент для вывода результатов<br><br>
                                    Эта комбинация позволяет выполнять произвольный JavaScript код через поисковую форму.
                                    Атакующий может использовать payload типа: <code>&lt;script&gt;alert(document.cookie)&lt;/script&gt;</code>
                                <?php else: ?>
                                    <span style="color: #28a745;"><strong>Защищено!</strong></span><br>
                                    Опасные конструкции не обнаружены. Используются безопасные методы вывода (textContent).
                                <?php endif; ?>
                            </p>
                        </div>
                        
                        <div class="detail-block">
                            <h4>💡 Рекомендации по исправлению</h4>
                            <p>
                                1. Замените <code>innerHTML</code> на <code>textContent</code> для вывода текста<br>
                                2. Удалите блок с <code>eval()</code> — он принудительно выполняет скрипты<br>
                                3. Используйте <code>htmlspecialchars()</code> на сервере для экранирования HTML<br>
                                4. Добавьте Content Security Policy (CSP) заголовок<br>
                                5. Валидируйте входные данные перед обработкой
                            </p>
                        </div>
                    </td>
                </tr>
            </table>
            
            <p style="padding: 10px; background-color: #2d2d2d; margin-top: 10px;">
                <strong>Статус модуля:</strong> 
                <?php if ($modal_vulnerable): ?>
                    <span style="color: #dc3545;">❌ Критическая уязвимость! Модальное окно выполняет скрипты без фильтрации.</span>
                <?php else: ?>
                    <span style="color: #28a745;">✅ Модальное окно защищено.</span>
                <?php endif; ?>
            </p>
        </div>

        <!-- Навигация -->
        <div class="nav-links">
            <a href="upload_files.php">← Назад к загрузке файлов</a>
            <a href="static_analysis.php">Статический анализ</a>
            <a href="index.php">Главная Лаб. 2</a>
            <a href="../index.html">Главная страница</a>
        </div>
    </div>

    <script>
        // Функция для разворачивания/сворачивания детальной информации
        function toggleDetails(id) {
            const detailsRow = document.getElementById(id);
            const btn = event.target;
            
            if (detailsRow.style.display === 'none') {
                detailsRow.style.display = 'table-row';
                btn.textContent = '📋 Скрыть';
                btn.style.backgroundColor = '#cccccc';
            } else {
                detailsRow.style.display = 'none';
                btn.textContent = '📋 Показать';
                btn.style.backgroundColor = '#ffffff';
            }
        }

        // Функция для сворачивания всех деталей
        function collapseAll() {
            const allDetails = document.querySelectorAll('.details-row');
            const allBtns = document.querySelectorAll('.details-btn');
            
            allDetails.forEach(row => {
                row.style.display = 'none';
            });
            
            allBtns.forEach(btn => {
                btn.textContent = '📋 Показать';
                btn.style.backgroundColor = '#ffffff';
            });
        }

        // Функция для разворачивания всех деталей
        function expandAll() {
            const allDetails = document.querySelectorAll('.details-row');
            const allBtns = document.querySelectorAll('.details-btn');
            
            allDetails.forEach(row => {
                row.style.display = 'table-row';
            });
            
            allBtns.forEach(btn => {
                btn.textContent = '📋 Скрыть';
                btn.style.backgroundColor = '#cccccc';
            });
        }

        // Автоматически раскрываем детали для уязвимых тестов
        document.addEventListener('DOMContentLoaded', function() {
            // Можно раскомментировать для автоматического показа уязвимостей
            // const vulnerableCells = document.querySelectorAll('.vulnerable-yes');
            // vulnerableCells.forEach(cell => {
            //     const row = cell.parentElement;
            //     const detailsBtn = row.querySelector('.details-btn');
            //     if (detailsBtn) {
            //         detailsBtn.click();
            //     }
            // });
        });
    </script>
</body>
</html>
