<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DOM-based XSS</title>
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

        /* Демонстрационные секции */
        .demo-section {
            margin: 40px 0;
            padding: 30px;
            border: 2px solid #e0e0e0;
            background-color: #fafafa;
        }

        .demo-section h2 {
            font-size: 28px;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #000000;
            color: #000000;
        }

        .demo-section p {
            font-size: 16px;
            margin-bottom: 15px;
            color: #333333;
        }

        .output-box {
            background-color: #ffffff;
            border: 2px solid #000000;
            padding: 20px;
            margin: 20px 0;
            min-height: 80px;
            font-family: monospace;
            font-size: 14px;
            line-height: 1.8;
            word-wrap: break-word;
        }

        .demo-input-section {
            margin: 20px 0;
        }

        .demo-input-section label {
            display: block;
            font-weight: bold;
            margin-bottom: 10px;
            font-size: 16px;
        }

        .demo-input-section input {
            width: 100%;
            max-width: 600px;
            padding: 12px;
            font-size: 16px;
            border: 2px solid #cccccc;
            margin-bottom: 15px;
            outline: none;
        }

        .demo-input-section input:focus {
            border-color: #000000;
        }

        .demo-input-section button {
            background-color: #000000;
            color: #ffffff;
            border: none;
            padding: 12px 30px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .demo-input-section button:hover {
            background-color: #333333;
        }

        /* Сетка демонстраций */
        .demos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
            gap: 30px;
            margin: 30px 0;
        }

        /* Код примеры */
        .code-example {
            background-color: #2d2d2d;
            color: #f8f8f2;
            padding: 20px;
            border-radius: 5px;
            margin: 15px 0;
            overflow-x: auto;
        }

        .code-example code {
            font-family: 'Courier New', monospace;
            font-size: 14px;
            line-height: 1.6;
        }

        .code-comment {
            color: #6a9955;
        }

        .code-danger {
            color: #f92672;
        }

        .code-safe {
            color: #a6e22e;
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

            .demos-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Верхняя секция -->
        <div class="header-section">
            <img src="picture/14.jpg" alt="DOM XSS" class="header-image">
            <div class="header-text">
                <h1>Лабораторная работа 1</h1>
                <p>Модуль изучения DOM XSS</p>
            </div>
        </div>

        <!-- Демонстрация 1: Cookie через innerHTML -->
        <div class="demo-section">
            <h2>Демонстрация 1: Вывод Cookie через innerHTML</h2>
            <p>Cookies загружаются и отображаются через опасное свойство innerHTML. Это позволяет выполнить внедренный код из cookie.</p>
            <div id="cookieOutput" class="output-box"></div>
            
            <div class="code-example">
                <code>
<span class="code-comment">// УЯЗВИМЫЙ КОД:</span><br>
document.getElementById('cookieOutput').innerHTML = <br>
&nbsp;&nbsp;&nbsp;&nbsp;"Ваши cookies: " + <span class="code-danger">document.cookie</span>;<br>
<br>
<span class="code-comment">// БЕЗОПАСНЫЙ КОД:</span><br>
document.getElementById('cookieOutput').<span class="code-safe">textContent</span> = <br>
&nbsp;&nbsp;&nbsp;&nbsp;"Ваши cookies: " + document.cookie;
                </code>
            </div>
        </div>

        <!-- Демонстрация 2: URL Hash -->
        <div class="demo-section">
            <h2>Демонстрация 2: Обработка URL Hash</h2>
            <p>Попробуйте добавить к URL хэш: <code>#&lt;img src=x onerror=alert('DOM XSS через hash')&gt;</code></p>
            <div id="hashOutput" class="output-box"></div>
            
            <div class="code-example">
                <code>
<span class="code-comment">// УЯЗВИМЫЙ КОД:</span><br>
document.getElementById('hashOutput').<span class="code-danger">innerHTML</span> = <br>
&nbsp;&nbsp;&nbsp;&nbsp;window.location.hash.substring(1);<br>
<br>
<span class="code-comment">// БЕЗОПАСНЫЙ КОД:</span><br>
document.getElementById('hashOutput').<span class="code-safe">textContent</span> = <br>
&nbsp;&nbsp;&nbsp;&nbsp;window.location.hash.substring(1);
                </code>
            </div>
        </div>

        <!-- Сетка демонстраций 3-4 -->
        <div class="demos-grid">
            <!-- Демонстрация 3: Пользовательский ввод -->
            <div class="demo-section">
                <h2>Демонстрация 3: Пользовательский ввод</h2>
                <p>Введите текст и посмотрите, как он обрабатывается:</p>
                <div class="demo-input-section">
                    <label for="userInput">Ваш текст:</label>
                    <input type="text" id="userInput" placeholder="<svg onload=alert('XSS')>">
                    <button onclick="displayUserInput()">Показать</button>
                </div>
                <div id="userOutput" class="output-box">
                    <em>Введите текст и нажмите "Показать"</em>
                </div>
            </div>

            <!-- Демонстрация 4: URL параметры -->
            <div class="demo-section">
                <h2>Демонстрация 4: URL параметры</h2>
                <p>Добавьте параметр: <code>?name=&lt;img src=x onerror=alert('XSS')&gt;</code></p>
                <div id="paramOutput" class="output-box"></div>
            </div>
        </div>

        <!-- Демонстрация 5: document.write -->
        <div class="demo-section">
            <h2>Демонстрация 5: document.write() с пользовательскими данными</h2>
            <p>Метод document.write() также уязвим к DOM XSS при работе с непроверенными данными.</p>
            <div class="demo-input-section">
                <label for="writeInput">Введите текст для document.write:</label>
                <input type="text" id="writeInput" placeholder="<script>alert('document.write XSS')</script>">
                <button onclick="testDocumentWrite()">Выполнить document.write</button>
            </div>
            <div id="writeOutput" class="output-box">
                <em>Результат появится здесь</em>
            </div>
            
            <div class="code-example">
                <code>
<span class="code-comment">// УЯЗВИМЫЙ КОД:</span><br>
<span class="code-danger">document.write</span>(userInput);<br>
<br>
<span class="code-comment">// БЕЗОПАСНАЯ АЛЬТЕРНАТИВА:</span><br>
const div = document.createElement('div');<br>
div.<span class="code-safe">textContent</span> = userInput;<br>
document.body.appendChild(div);
                </code>
            </div>
        </div>

        <!-- Демонстрация 6: eval() -->
        <div class="demo-section">
            <h2>Демонстрация 6: eval() - Крайне опасная функция</h2>
            <p>Функция eval() выполняет строку как JavaScript код. Никогда не используйте её с пользовательскими данными!</p>
            <div class="demo-input-section">
                <label for="evalInput">Введите JavaScript код:</label>
                <input type="text" id="evalInput" placeholder="alert('eval XSS')">
                <button onclick="testEval()">Выполнить eval()</button>
            </div>
            <div id="evalOutput" class="output-box">
                <em>Результат eval() появится здесь</em>
            </div>
            
            <div class="code-example">
                <code>
<span class="code-comment">// ОПАСНО! НИКОГДА НЕ ИСПОЛЬЗУЙТЕ:</span><br>
<span class="code-danger">eval</span>(userInput);<br>
<br>
<span class="code-comment">// БЕЗОПАСНАЯ АЛЬТЕРНАТИВА:</span><br>
<span class="code-safe">JSON.parse</span>(userInput); <span class="code-comment">// Только для JSON</span><br>
<span class="code-comment">// Или используйте специализированные парсеры</span>
                </code>
            </div>
        </div>

        <!-- Демонстрация 7: setAttribute -->
        <div class="demo-section">
            <h2>Демонстрация 7: setAttribute() и атрибуты событий</h2>
            <p>Установка атрибутов событий через setAttribute может привести к XSS.</p>
            <div class="demo-input-section">
                <label for="attrInput">Введите значение атрибута:</label>
                <input type="text" id="attrInput" placeholder="javascript:alert('XSS')">
                <button onclick="testSetAttribute()">Установить атрибут</button>
            </div>
            <div id="attrOutput" class="output-box">
                <em>Кликните на созданный элемент после установки атрибута</em>
            </div>
            
            <div class="code-example">
                <code>
<span class="code-comment">// УЯЗВИМЫЙ КОД:</span><br>
element.<span class="code-danger">setAttribute</span>('onclick', userInput);<br>
<br>
<span class="code-comment">// БЕЗОПАСНЫЙ КОД:</span><br>
element.<span class="code-safe">addEventListener</span>('click', function() {<br>
&nbsp;&nbsp;&nbsp;&nbsp;<span class="code-comment">// Контролируемая функция</span><br>
});
                </code>
            </div>
        </div>

        <!-- Демонстрация 8: location.href -->
        <div class="demo-section">
            <h2>Демонстрация 8: Манипуляция location.href</h2>
            <p>Изменение location.href с данными пользователя может привести к XSS через javascript: протокол.</p>
            <div class="demo-input-section">
                <label for="locationInput">Введите URL:</label>
                <input type="text" id="locationInput" placeholder="javascript:alert('location XSS')">
                <button onclick="testLocation()">Применить (осторожно!)</button>
            </div>
            <div id="locationOutput" class="output-box">
                <em>Будьте осторожны! Это может перенаправить страницу</em>
            </div>
            
            <div class="code-example">
                <code>
<span class="code-comment">// УЯЗВИМЫЙ КОД:</span><br>
<span class="code-danger">window.location.href</span> = userInput;<br>
<br>
<span class="code-comment">// БЕЗОПАСНЫЙ КОД:</span><br>
if (userInput.startsWith('http://') || userInput.startsWith('https://')) {<br>
&nbsp;&nbsp;&nbsp;&nbsp;window.location.href = userInput;<br>
}
                </code>
            </div>
        </div>

        <!-- Навигация -->
        <div class="nav-links">
            <a href="index.php">← Назад к каталогу</a>
            <a href="comments.php">← Stored XSS</a>
            <a href="../index.html">Главная страница</a>
        </div>
    </div>

    <script>
        // Демонстрация 1: Cookie через innerHTML
        // УЯЗВИМОСТЬ: использование innerHTML с непроверенными данными
        document.getElementById('cookieOutput').innerHTML = 
            "<strong>Ваши cookies:</strong><br><br>" + document.cookie;

        // Демонстрация 2: URL Hash
        // УЯЗВИМОСТЬ: обработка URL hash через innerHTML
        if (window.location.hash) {
            document.getElementById('hashOutput').innerHTML = 
                "<strong>Содержимое хэша:</strong><br><br>" + window.location.hash.substring(1);
        } else {
            document.getElementById('hashOutput').innerHTML = 
                "<em>В URL нет хэша. Добавьте #ваш_текст к адресу страницы.</em>";
        }

        // Демонстрация 3: Пользовательский ввод
        function displayUserInput() {
            var input = document.getElementById('userInput').value;
            // УЯЗВИМОСТЬ: использование innerHTML с пользовательским вводом
            document.getElementById('userOutput').innerHTML = 
                "<strong>Вы ввели:</strong><br><br>" + input;
        }

        // Демонстрация 4: URL параметры
        // УЯЗВИМОСТЬ: обработка URL параметров через innerHTML
        var urlParams = new URLSearchParams(window.location.search);
        var nameParam = urlParams.get('name');
        if (nameParam) {
            document.getElementById('paramOutput').innerHTML = 
                "<strong>Привет, </strong>" + nameParam + "!";
        } else {
            document.getElementById('paramOutput').innerHTML = 
                "<em>Добавьте параметр ?name=ваше_имя к URL</em>";
        }

        // Демонстрация 5: document.write
        function testDocumentWrite() {
            var input = document.getElementById('writeInput').value;
            var outputDiv = document.getElementById('writeOutput');
            
            // Очищаем предыдущий результат
            outputDiv.innerHTML = '';
            
            // Создаем iframe для демонстрации document.write без нарушения текущей страницы
            var iframe = document.createElement('iframe');
            iframe.style.width = '100%';
            iframe.style.height = '100px';
            iframe.style.border = '1px solid #ccc';
            outputDiv.appendChild(iframe);
            
            var iframeDoc = iframe.contentDocument || iframe.contentWindow.document;
            iframeDoc.open();
            // УЯЗВИМОСТЬ: document.write с пользовательским вводом
            iframeDoc.write('<div style="padding: 10px;">' + input + '</div>');
            iframeDoc.close();
        }

        // Демонстрация 6: eval()
        function testEval() {
            var input = document.getElementById('evalInput').value;
            var output = document.getElementById('evalOutput');
            
            try {
                // УЯЗВИМОСТЬ: eval() с пользовательским вводом
                var result = eval(input);
                output.innerHTML = '<strong>Результат eval():</strong> ' + (result !== undefined ? result : '(выполнено)');
            } catch(e) {
                output.innerHTML = '<strong style="color: red;">Ошибка:</strong> ' + e.message;
            }
        }

        // Демонстрация 7: setAttribute
        function testSetAttribute() {
            var input = document.getElementById('attrInput').value;
            var output = document.getElementById('attrOutput');
            
            output.innerHTML = '';
            
            // Создаем кнопку
            var button = document.createElement('button');
            button.textContent = 'Кликни меня (созданный элемент)';
            button.style.padding = '10px 20px';
            button.style.margin = '10px 0';
            button.style.cursor = 'pointer';
            
            // УЯЗВИМОСТЬ: setAttribute с пользовательским вводом
            button.setAttribute('onclick', input);
            
            output.appendChild(button);
            
            var info = document.createElement('p');
            info.innerHTML = '<em>Атрибут onclick установлен в: <code>' + input + '</code></em>';
            output.appendChild(info);
        }

        // Демонстрация 8: location.href
        function testLocation() {
            var input = document.getElementById('locationInput').value;
            
            if (confirm('Это может перенаправить или выполнить код. Продолжить?')) {
                try {
                    // УЯЗВИМОСТЬ: присвоение location.href без валидации
                    window.location.href = input;
                } catch(e) {
                    document.getElementById('locationOutput').innerHTML = 
                        '<strong style="color: red;">Ошибка:</strong> ' + e.message;
                }
            }
        }

        // Дополнительная демонстрация: вывод информации о странице
        console.log('=== DOM XSS Демонстрация ===');
        console.log('URL:', window.location.href);
        console.log('Hash:', window.location.hash);
        console.log('Search:', window.location.search);
        console.log('Cookies:', document.cookie);
    </script>
</body>
</html>
