<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DOM-based XSS - ЗАЩИЩЕННАЯ ВЕРСИЯ</title>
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

        .protection-badge {
            background-color: #4caf50;
            color: white;
            padding: 5px 15px;
            border-radius: 3px;
            font-size: 14px;
            font-weight: bold;
            display: inline-block;
            margin-left: 10px;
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
                <h1>Лабораторная работа 1 <span class="protection-badge">✅ ЗАЩИЩЕНО</span></h1>
                <p>Модуль изучения DOM XSS - Защищенная версия</p>
            </div>
        </div>

        <!-- Демонстрация 1: Cookie через innerHTML -->
        <div class="demo-section">
            <h2>Демонстрация 1: Вывод Cookie через textContent <span class="protection-badge">✅ ЗАЩИЩЕНО</span></h2>
            <p>Cookies загружаются и отображаются через безопасное свойство textContent.</p>
            <div id="cookieOutput" class="output-box"></div>
            
            <div class="code-example">
                <code>
<span class="code-comment">// ✅ ЗАЩИЩЕННЫЙ КОД:</span><br>
document.getElementById('cookieOutput').<span class="code-safe">textContent</span> = <br>
&nbsp;&nbsp;&nbsp;&nbsp;"Ваши cookies: " + document.cookie;<br>
<br>
<span class="code-comment">// textContent автоматически экранирует HTML</span>
                </code>
            </div>
        </div>

        <!-- Демонстрация 2: URL Hash -->
        <div class="demo-section">
            <h2>Демонстрация 2: Обработка URL Hash <span class="protection-badge">✅ ЗАЩИЩЕНО</span></h2>
            <p>Попробуйте добавить к URL хэш - он будет безопасно отображен как текст</p>
            <div id="hashOutput" class="output-box"></div>
            
            <div class="code-example">
                <code>
<span class="code-comment">// ✅ ЗАЩИЩЕННЫЙ КОД:</span><br>
document.getElementById('hashOutput').<span class="code-safe">textContent</span> = <br>
&nbsp;&nbsp;&nbsp;&nbsp;window.location.hash.substring(1);
                </code>
            </div>
        </div>

        <!-- Сетка демонстраций 3-4 -->
        <div class="demos-grid">
            <!-- Демонстрация 3: Пользовательский ввод -->
            <div class="demo-section">
                <h2>Демонстрация 3: Пользовательский ввод <span class="protection-badge">✅ ЗАЩИЩЕНО</span></h2>
                <p>Введите текст - он будет безопасно отображен:</p>
                <div class="demo-input-section">
                    <label for="userInput">Ваш текст:</label>
                    <input type="text" id="userInput" placeholder="Попробуйте XSS...">
                    <button onclick="displayUserInput()">Показать</button>
                </div>
                <div id="userOutput" class="output-box">
                    <em>Введите текст и нажмите "Показать"</em>
                </div>
            </div>

            <!-- Демонстрация 4: URL параметры -->
            <div class="demo-section">
                <h2>Демонстрация 4: URL параметры <span class="protection-badge">✅ ЗАЩИЩЕНО</span></h2>
                <p>URL параметры безопасно обрабатываются через textContent</p>
                <div id="paramOutput" class="output-box"></div>
            </div>
        </div>

        <!-- Демонстрация 5: document.write -->
        <div class="demo-section">
            <h2>Демонстрация 5: Безопасное создание элементов <span class="protection-badge">✅ ЗАЩИЩЕНО</span></h2>
            <p>Вместо опасного document.write используется безопасное создание элементов.</p>
            <div class="demo-input-section">
                <label for="writeInput">Введите текст:</label>
                <input type="text" id="writeInput" placeholder="Попробуйте XSS...">
                <button onclick="testDocumentWrite()">Создать элемент</button>
            </div>
            <div id="writeOutput" class="output-box">
                <em>Результат появится здесь</em>
            </div>
            
            <div class="code-example">
                <code>
<span class="code-comment">// ✅ ЗАЩИЩЕННЫЙ КОД:</span><br>
const div = document.createElement('div');<br>
div.<span class="code-safe">textContent</span> = userInput;<br>
document.body.appendChild(div);
                </code>
            </div>
        </div>

        <!-- Демонстрация 6: eval() -->
        <div class="demo-section">
            <h2>Демонстрация 6: eval() отключен <span class="protection-badge">✅ ЗАЩИЩЕНО</span></h2>
            <p>Функция eval() полностью заблокирована в защищенной версии.</p>
            <div class="demo-input-section">
                <label for="evalInput">Введите код:</label>
                <input type="text" id="evalInput" placeholder="alert('XSS')">
                <button onclick="testEval()">Попытка выполнить</button>
            </div>
            <div id="evalOutput" class="output-box">
                <em>eval() заблокирован</em>
            </div>
            
            <div class="code-example">
                <code>
<span class="code-comment">// ✅ ЗАЩИЩЕННЫЙ КОД:</span><br>
<span class="code-comment">// eval() полностью отключен</span><br>
output.<span class="code-safe">textContent</span> = <br>
&nbsp;&nbsp;&nbsp;&nbsp;'ЗАБЛОКИРОВАНО: eval() отключен в защищенной версии';
                </code>
            </div>
        </div>

        <!-- Демонстрация 7: setAttribute -->
        <div class="demo-section">
            <h2>Демонстрация 7: addEventListener вместо setAttribute <span class="protection-badge">✅ ЗАЩИЩЕНО</span></h2>
            <p>Используется безопасный addEventListener вместо опасного setAttribute.</p>
            <div class="demo-input-section">
                <label for="attrInput">Введите значение:</label>
                <input type="text" id="attrInput" placeholder="javascript:alert('XSS')">
                <button onclick="testSetAttribute()">Создать кнопку</button>
            </div>
            <div id="attrOutput" class="output-box">
                <em>Будет создана кнопка с безопасным обработчиком</em>
            </div>
            
            <div class="code-example">
                <code>
<span class="code-comment">// ✅ ЗАЩИЩЕННЫЙ КОД:</span><br>
button.<span class="code-safe">addEventListener</span>('click', function() {<br>
&nbsp;&nbsp;&nbsp;&nbsp;alert('Безопасный обработчик событий');<br>
});
                </code>
            </div>
        </div>

        <!-- Демонстрация 8: location.href -->
        <div class="demo-section">
            <h2>Демонстрация 8: Валидация location.href <span class="protection-badge">✅ ЗАЩИЩЕНО</span></h2>
            <p>URL проверяется перед присвоением location.href - разрешены только http:// и https://</p>
            <div class="demo-input-section">
                <label for="locationInput">Введите URL:</label>
                <input type="text" id="locationInput" placeholder="javascript:alert('XSS')">
                <button onclick="testLocation()">Применить</button>
            </div>
            <div id="locationOutput" class="output-box">
                <em>Будет проверен протокол URL</em>
            </div>
            
            <div class="code-example">
                <code>
<span class="code-comment">// ✅ ЗАЩИЩЕННЫЙ КОД:</span><br>
<span class="code-safe">if (input.startsWith('http://') || input.startsWith('https://')) {</span><br>
&nbsp;&nbsp;&nbsp;&nbsp;window.location.href = input;<br>
} else {<br>
&nbsp;&nbsp;&nbsp;&nbsp;alert('ЗАБЛОКИРОВАНО: Разрешены только http:// и https://');<br>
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
        // ✅ Демонстрация 1: Cookie через textContent (ЗАЩИЩЕНО)
        document.getElementById('cookieOutput').textContent = 
            "Ваши cookies: " + document.cookie;

        // ✅ Демонстрация 2: URL Hash через textContent (ЗАЩИЩЕНО)
        if (window.location.hash) {
            document.getElementById('hashOutput').textContent = 
                "Содержимое хэша: " + window.location.hash.substring(1);
        } else {
            document.getElementById('hashOutput').textContent = 
                "В URL нет хэша. Добавьте #ваш_текст к адресу страницы.";
        }

        // ✅ Демонстрация 3: Пользовательский ввод через textContent (ЗАЩИЩЕНО)
        function displayUserInput() {
            var input = document.getElementById('userInput').value;
            var output = document.getElementById('userOutput');
            
            // Очищаем и создаем безопасный вывод
            output.innerHTML = '<strong>Вы ввели:</strong><br><br>';
            var textNode = document.createTextNode(input);
            output.appendChild(textNode);
        }

        // ✅ Демонстрация 4: URL параметры через textContent (ЗАЩИЩЕНО)
        var urlParams = new URLSearchParams(window.location.search);
        var nameParam = urlParams.get('name');
        if (nameParam) {
            var paramDiv = document.getElementById('paramOutput');
            paramDiv.innerHTML = '<strong>Привет, </strong>';
            var nameText = document.createTextNode(nameParam);
            paramDiv.appendChild(nameText);
            paramDiv.appendChild(document.createTextNode('!'));
        } else {
            document.getElementById('paramOutput').textContent = 
                "Добавьте параметр ?name=ваше_имя к URL";
        }

        // ✅ Демонстрация 5: Безопасное создание элементов (ЗАЩИЩЕНО)
        function testDocumentWrite() {
            var input = document.getElementById('writeInput').value;
            var outputDiv = document.getElementById('writeOutput');
            
            // Очищаем предыдущий результат
            outputDiv.innerHTML = '';
            
            // Безопасное создание элемента
            var safeDiv = document.createElement('div');
            safeDiv.style.padding = '10px';
            safeDiv.style.backgroundColor = '#e8f5e9';
            safeDiv.style.border = '1px solid #4caf50';
            safeDiv.style.marginTop = '10px';
            safeDiv.textContent = input;
            
            outputDiv.appendChild(safeDiv);
            
            var info = document.createElement('p');
            info.innerHTML = '<em style="color: green;">✅ Элемент создан безопасно через createElement + textContent</em>';
            outputDiv.appendChild(info);
        }

        // ✅ Демонстрация 6: eval() отключен (ЗАЩИЩЕНО)
        function testEval() {
            var output = document.getElementById('evalOutput');
            output.textContent = '🚫 ЗАБЛОКИРОВАНО: eval() отключен в защищенной версии для предотвращения выполнения произвольного кода';
            output.style.color = 'red';
            output.style.fontWeight = 'bold';
        }

        // ✅ Демонстрация 7: addEventListener вместо setAttribute (ЗАЩИЩЕНО)
        function testSetAttribute() {
            var input = document.getElementById('attrInput').value;
            var output = document.getElementById('attrOutput');
            
            output.innerHTML = '';
            
            // Создаем кнопку с безопасным обработчиком
            var button = document.createElement('button');
            button.textContent = 'Кликни меня (безопасный обработчик)';
            button.style.padding = '10px 20px';
            button.style.margin = '10px 0';
            button.style.cursor = 'pointer';
            button.style.backgroundColor = '#4caf50';
            button.style.color = 'white';
            button.style.border = 'none';
            button.style.borderRadius = '3px';
            
            // ✅ Безопасный способ: addEventListener
            button.addEventListener('click', function() {
                alert('✅ Безопасный обработчик событий! Пользовательский ввод игнорируется.');
            });
            
            output.appendChild(button);
            
            var info = document.createElement('p');
            info.innerHTML = '<em style="color: green;">✅ Использован addEventListener. Ваш ввод: <code>' + 
                input.replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</code> был проигнорирован</em>';
            output.appendChild(info);
        }

        // ✅ Демонстрация 8: Валидация location.href (ЗАЩИЩЕНО)
        function testLocation() {
            var input = document.getElementById('locationInput').value;
            var output = document.getElementById('locationOutput');
            
            // ✅ Валидация URL: разрешены только http:// и https://
            if (input.startsWith('http://') || input.startsWith('https://')) {
                if (confirm('Перейти на: ' + input + '?')) {
                    window.location.href = input;
                }
            } else {
                output.textContent = '🚫 ЗАБЛОКИРОВАНО: Разрешены только URL начинающиеся с http:// или https://. Ваш ввод: ' + input;
                output.style.color = 'red';
                output.style.fontWeight = 'bold';
            }
        }

        // Вывод информации в консоль
        console.log('=== DOM XSS Защищенная версия ===');
        console.log('✅ Все уязвимости исправлены');
        console.log('✅ innerHTML заменен на textContent');
        console.log('✅ eval() отключен');
        console.log('✅ setAttribute заменен на addEventListener');
        console.log('✅ location.href валидируется');
    </script>
</body>
</html>

