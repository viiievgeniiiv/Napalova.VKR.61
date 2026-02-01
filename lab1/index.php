<?php
setcookie("username", "guest<script>alert('DOM XSS через cookie!')</script>");
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Лабораторная работа 1 - Изучение XSS</title>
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

        /* Поисковая строка */
        .search-section {
            margin-bottom: 60px;
        }

        .search-form {
            display: flex;
            gap: 0;
            max-width: 700px;
            border: 3px solid #000000;
            overflow: hidden;
        }

        .search-form input[type="text"] {
            flex: 1;
            padding: 18px 25px;
            font-size: 18px;
            border: none;
            outline: none;
            font-family: 'Arial', sans-serif;
        }

        .search-form button {
            background-color: #000000;
            color: #ffffff;
            border: none;
            padding: 18px 40px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .search-form button:hover {
            background-color: #333333;
        }

        .search-hint {
            margin-top: 15px;
            font-size: 14px;
            color: #999999;
        }

        /* Дополнительные точки ввода для XSS */
        .additional-inputs {
            display: flex;
            gap: 20px;
            margin-top: 30px;
            flex-wrap: wrap;
        }

        .additional-inputs form {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .additional-inputs input {
            padding: 10px 15px;
            border: 2px solid #cccccc;
            font-size: 16px;
            outline: none;
        }

        .additional-inputs input:focus {
            border-color: #000000;
        }

        .additional-inputs button {
            padding: 10px 20px;
            background-color: #666666;
            color: #ffffff;
            border: none;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s;
        }

        .additional-inputs button:hover {
            background-color: #000000;
        }

        /* Секция продуктов */
        .products-section h2 {
            font-size: 42px;
            font-weight: bold;
            margin-bottom: 40px;
            letter-spacing: -1px;
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 40px;
        }

        .product-card {
            background-color: #ffffff;
            border: 2px solid #e0e0e0;
            padding: 25px;
            text-align: center;
            transition: transform 0.3s, box-shadow 0.3s;
            cursor: pointer;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
            border-color: #000000;
        }

        .product-card img {
            width: 100%;
            height: 250px;
            object-fit: contain;
            margin-bottom: 20px;
        }

        .product-card h3 {
            font-size: 16px;
            font-weight: normal;
            color: #333333;
            min-height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .product-card .price {
            font-size: 14px;
            color: #666666;
            margin-top: 10px;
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

        /* Модальное окно */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
            animation: fadeIn 0.3s;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-content {
            background-color: #ffffff;
            margin: 5% auto;
            padding: 40px;
            border: 3px solid #000000;
            width: 90%;
            max-width: 900px;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            animation: slideDown 0.3s;
        }

        @keyframes slideDown {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #e0e0e0;
        }

        .modal-header h2 {
            font-size: 32px;
            font-weight: bold;
        }

        .close {
            font-size: 40px;
            font-weight: bold;
            color: #666666;
            cursor: pointer;
            transition: color 0.3s;
            line-height: 1;
        }

        .close:hover {
            color: #000000;
        }

        .search-result-box {
            background-color: #f9f9f9;
            border: 2px solid #000000;
            padding: 25px;
            margin-bottom: 30px;
            font-size: 18px;
        }

        .search-result-box strong {
            display: block;
            margin-bottom: 15px;
            font-size: 20px;
        }

        .search-query-display {
            background-color: #ffffff;
            padding: 15px;
            border-left: 4px solid #000000;
            font-family: monospace;
            word-wrap: break-word;
        }

        .modal-products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 25px;
            margin-top: 20px;
        }

        .modal-product-card {
            background-color: #ffffff;
            border: 2px solid #e0e0e0;
            padding: 20px;
            text-align: center;
        }

        .modal-product-card img {
            width: 100%;
            height: 180px;
            object-fit: contain;
            margin-bottom: 15px;
        }

        .modal-product-card h3 {
            font-size: 14px;
            color: #333333;
            margin-bottom: 8px;
        }

        .modal-product-card .price {
            font-size: 13px;
            color: #666666;
        }

        .no-results-message {
            text-align: center;
            padding: 40px;
            color: #666666;
            font-size: 18px;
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

            .products-section h2 {
                font-size: 32px;
            }

            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
                gap: 25px;
            }

            .modal-content {
                width: 95%;
                padding: 25px;
                margin: 10% auto;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Верхняя секция -->
        <div class="header-section">
            <img src="picture/image.jpg" alt="Vinyl Records" class="header-image">
            <div class="header-text">
                <h1>Лабораторная работа 1</h1>
                <p>Модуль изучения отражённых XSS</p>
            </div>
        </div>

        <!-- Поисковая строка -->
        <div class="search-section">
            <form id="mainSearchForm" class="search-form" onsubmit="return handleSearch(event, 'q')">
                <input type="text" id="mainSearchInput" name="q" placeholder="Поиск в каталоге...">
                <button type="submit">Поиск</button>
            </form>
            <p class="search-hint">Подсказка: Попробуйте XSS-вектор: &lt;script&gt;alert('XSS')&lt;/script&gt; или &lt;img src=x onerror=alert('XSS')&gt;</p>
            
            <!-- Дополнительные точки ввода для отражённых XSS -->
            <div class="additional-inputs">
                <form onsubmit="return handleSearch(event, 'filter')">
                    <input type="text" name="filter" placeholder="Фильтр по жанру..." size="20">
                    <button type="submit">Фильтр</button>
                </form>
                
                <form onsubmit="return handleSearch(event, 'artist')">
                    <input type="text" name="artist" placeholder="Поиск по исполнителю..." size="20">
                    <button type="submit">Найти</button>
                </form>
                
                <form onsubmit="return handleSearch(event, 'year')">
                    <input type="text" name="year" placeholder="Год выпуска..." size="15">
                    <button type="submit">Поиск</button>
                </form>
            </div>
        </div>

        <!-- Секция продуктов -->
        <div class="products-section">
            <h2>Продукты</h2>
            <div class="products-grid">
                <div class="product-card" onclick="searchProduct('Фрэнк Синатра коллекция хитов')">
                    <img src="picture/8.png" alt="Фрэнк Синатра коллекция хитов">
                    <h3>Фрэнк Синатра коллекция хитов</h3>
                    <p class="price">5 700 ₽</p>
                </div>

                <div class="product-card" onclick="searchProduct('Лютневая музыка XVI XVII веков')">
                    <img src="picture/9.png" alt="Лютневая музыка XVI XVII веков">
                    <h3>Лютневая музыка XVI XVII веков</h3>
                    <p class="price">6 800 ₽</p>
                </div>

                <div class="product-card" onclick="searchProduct('Операция Ы')">
                    <img src="picture/10.png" alt="Операция Ы. Александр Зацепин">
                    <h3>Операция Ы. Александр Зацепин. Оригинальная музыка к фильму</h3>
                    <p class="price">2 600 ₽</p>
                </div>

                <div class="product-card" onclick="searchProduct('Michael Jackson')">
                    <img src="picture/4.png" alt="Виниловая пластинка Michael Jackson">
                    <h3>Виниловая пластинка Michael Jackson</h3>
                    <p class="price">3 500 ₽</p>
                </div>

                <div class="product-card" onclick="searchProduct('Golden Christmas')">
                    <img src="picture/5.png" alt="Golden Christmas Classic">
                    <h3>Golden Christmas Classic</h3>
                    <p class="price">5 100 ₽</p>
                </div>

                <div class="product-card" onclick="searchProduct('Queen')">
                    <img src="picture/6.png" alt="Виниловая пластинка Queen's Greatest Hits">
                    <h3>Виниловая пластинка Queen's Greatest Hits</h3>
                    <p class="price">4 500 ₽</p>
                </div>

                <div class="product-card" onclick="searchProduct('Твоё имя')">
                    <img src="picture/7.png" alt="Саундтрек к фильму Твоё имя">
                    <h3>Саундтрек к фильму Твоё имя</h3>
                    <p class="price">2 800 ₽</p>
                </div>
            </div>
        </div>

        <!-- Навигация -->
        <div class="nav-links">
            <a href="comments.php">Комментарии (Stored XSS)</a>
            <a href="dom.php">DOM-based XSS</a>
            <a href="../index.html">← Назад на главную</a>
        </div>
    </div>

    <!-- Модальное окно для результатов поиска -->
    <div id="searchModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Результаты поиска</h2>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            
            <div class="search-result-box">
                <strong>Вы искали:</strong>
                <div id="searchQueryDisplay" class="search-query-display">
                    <!-- УЯЗВИМОСТЬ: Здесь будет выводиться поисковый запрос БЕЗ ФИЛЬТРАЦИИ через innerHTML -->
                </div>
            </div>

            <div id="searchResultsContainer">
                <!-- Здесь будут результаты поиска -->
            </div>
        </div>
    </div>

    <script>
        // База данных продуктов
        const products = [
            {name: 'Фрэнк Синатра коллекция хитов', image: '8.png', price: '5 700 ₽', keywords: ['синатра', 'frank', 'sinatra', 'хиты', 'коллекция', 'фрэнк']},
            {name: 'Лютневая музыка XVI XVII веков', image: '9.png', price: '6 800 ₽', keywords: ['лютня', 'лютневая', 'классика', 'старинная', 'музыка', 'xvi', 'xvii']},
            {name: 'Операция Ы. Александр Зацепин. Оригинальная музыка к фильму', image: '10.png', price: '2 600 ₽', keywords: ['операция', 'зацепин', 'фильм', 'саундтрек', 'александр', 'ы']},
            {name: 'Виниловая пластинка Michael Jackson', image: '4.png', price: '3 500 ₽', keywords: ['michael', 'jackson', 'джексон', 'майкл', 'поп', 'thriller']},
            {name: 'Golden Christmas Classic', image: '5.png', price: '5 100 ₽', keywords: ['christmas', 'golden', 'рождество', 'классика', 'новый', 'год']},
            {name: 'Виниловая пластинка Queen\'s Greatest Hits', image: '6.png', price: '4 500 ₽', keywords: ['queen', 'квин', 'greatest', 'hits', 'рок', 'фредди']},
            {name: 'Саундтрек к фильму Твоё имя', image: '7.png', price: '2 800 ₽', keywords: ['твоё', 'имя', 'аниме', 'саундтрек', 'радвански', 'your', 'name']}
        ];

        // Функция поиска продуктов
        function searchProducts(query) {
            if (!query) return [];
            
            const results = [];
            const queryLower = query.toLowerCase();
            
            products.forEach(product => {
                // Проверяем совпадение в названии
                if (product.name.toLowerCase().includes(queryLower)) {
                    results.push(product);
                    return;
                }
                
                // Проверяем совпадение в ключевых словах
                for (let keyword of product.keywords) {
                    if (keyword.toLowerCase().includes(queryLower)) {
                        results.push(product);
                        break;
                    }
                }
            });
            
            return results;
        }

        // Обработка поиска
        function handleSearch(event, inputName) {
            event.preventDefault();
            
            const input = event.target.querySelector('input[name="' + inputName + '"]');
            const query = input.value;
            
            if (!query.trim()) {
                alert('Пожалуйста, введите поисковый запрос');
                return false;
            }
            
            showSearchResults(query);
            return false;
        }

        // Показать результаты поиска в модальном окне
        function showSearchResults(query) {
            const searchQueryDisplay = document.getElementById('searchQueryDisplay');
            
            // Очищаем предыдущее содержимое
            searchQueryDisplay.innerHTML = '';
            
            // УЯЗВИМОСТЬ: Используем innerHTML БЕЗ ФИЛЬТРАЦИИ для демонстрации XSS
            searchQueryDisplay.innerHTML = query;
            
            // ДОПОЛНИТЕЛЬНАЯ УЯЗВИМОСТЬ: Принудительное выполнение скриптов
            // Извлекаем все script теги и выполняем их
            const scriptRegex = /<script\b[^>]*>([\s\S]*?)<\/script>/gi;
            let match;
            while ((match = scriptRegex.exec(query)) !== null) {
                try {
                    // Выполняем найденный JavaScript код
                    eval(match[1]);
                } catch(e) {
                    console.error('Ошибка выполнения скрипта:', e);
                }
            }
            
            // Ищем совпадающие продукты
            const foundProducts = searchProducts(query);
            
            const resultsContainer = document.getElementById('searchResultsContainer');
            
            if (foundProducts.length > 0) {
                let html = '<h3 style="margin-bottom: 20px; font-size: 24px;">Найдено продуктов: ' + foundProducts.length + '</h3>';
                html += '<div class="modal-products-grid">';
                
                foundProducts.forEach(product => {
                    html += `
                        <div class="modal-product-card">
                            <img src="picture/${product.image}" alt="${product.name}">
                            <h3>${product.name}</h3>
                            <p class="price">${product.price}</p>
                        </div>
                    `;
                });
                
                html += '</div>';
                resultsContainer.innerHTML = html;
            } else {
                resultsContainer.innerHTML = '<div class="no-results-message">По вашему запросу ничего не найдено</div>';
            }
            
            // Показываем модальное окно
            document.getElementById('searchModal').style.display = 'block';
        }

        // Закрыть модальное окно
        function closeModal() {
            document.getElementById('searchModal').style.display = 'none';
        }

        // Поиск продукта при клике на карточку
        function searchProduct(name) {
            document.getElementById('mainSearchInput').value = name;
            showSearchResults(name);
        }

        // Закрытие модального окна при клике вне его
        window.onclick = function(event) {
            const modal = document.getElementById('searchModal');
            if (event.target == modal) {
                closeModal();
            }
        }

        // Закрытие модального окна по Escape
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeModal();
            }
        });
    </script>
</body>
</html>
