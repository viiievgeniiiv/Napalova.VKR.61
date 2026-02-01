<?php
$q = $_GET['q'] ?? '';
$filter = $_GET['filter'] ?? '';
$artist = $_GET['artist'] ?? '';
$year = $_GET['year'] ?? '';

// Определяем какой параметр использовать
$searchQuery = '';
$searchType = '';
if (!empty($q)) {
    $searchQuery = $q;
    $searchType = 'основному поиску';
} elseif (!empty($filter)) {
    $searchQuery = $filter;
    $searchType = 'фильтру';
} elseif (!empty($artist)) {
    $searchQuery = $artist;
    $searchType = 'исполнителю';
} elseif (!empty($year)) {
    $searchQuery = $year;
    $searchType = 'году';
}

// Массив продуктов
$products = array(
    array('name' => 'Фрэнк Синатра коллекция хитов', 'image' => '1.png', 'price' => '5 700', 'keywords' => array('синатра', 'frank', 'sinatra', 'хиты', 'коллекция', 'фрэнк')),
    array('name' => 'Лютневая музыка XVI XVII веков', 'image' => '2.png', 'price' => '6 800', 'keywords' => array('лютня', 'лютневая', 'классика', 'старинная', 'музыка', 'xvi', 'xvii')),
    array('name' => 'Операция Ы. Александр Зацепин. Оригинальная музыка к фильму', 'image' => '3.png', 'price' => '2 600', 'keywords' => array('операция', 'зацепин', 'фильм', 'саундтрек', 'александр', 'ы')),
    array('name' => 'Виниловая пластинка Michael Jackson', 'image' => '4.png', 'price' => '3 500', 'keywords' => array('michael', 'jackson', 'джексон', 'майкл', 'поп', 'thriller')),
    array('name' => 'Golden Christmas Classic', 'image' => '5.png', 'price' => '5 100', 'keywords' => array('christmas', 'golden', 'рождество', 'классика', 'новый', 'год')),
    array('name' => 'Виниловая пластинка Queen Greatest Hits', 'image' => '6.png', 'price' => '4 500', 'keywords' => array('queen', 'квин', 'greatest', 'hits', 'рок', 'фредди')),
    array('name' => 'Саундтрек к фильму Твоё имя', 'image' => '7.png', 'price' => '2 800', 'keywords' => array('твоё', 'имя', 'аниме', 'саундтрек', 'радвански', 'your', 'name'))
);

// Функция поиска
function searchProducts($query, $products) {
    if (empty($query)) return array();
    
    $results = array();
    $query_lower = strtolower($query);
    
    foreach ($products as $product) {
        if (stripos($product['name'], $query) !== false) {
            $results[] = $product;
            continue;
        }
        
        foreach ($product['keywords'] as $keyword) {
            if (stripos($keyword, $query_lower) !== false) {
                $results[] = $product;
                break;
            }
        }
    }
    
    return $results;
}

$foundProducts = searchProducts($searchQuery, $products);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Результаты поиска</title>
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

        h1 {
            font-size: 42px;
            font-weight: bold;
            margin-bottom: 30px;
            letter-spacing: -1px;
        }

        .search-info {
            background-color: #f9f9f9;
            border-left: 4px solid #000000;
            padding: 20px;
            margin-bottom: 40px;
            font-size: 18px;
        }

        .search-query {
            display: block;
            background-color: #ffffff;
            padding: 15px;
            margin-top: 10px;
            border: 2px solid #e0e0e0;
            word-wrap: break-word;
        }

        .results-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 40px;
            margin-top: 30px;
        }

        .product-card {
            background-color: #ffffff;
            border: 2px solid #e0e0e0;
            padding: 25px;
            text-align: center;
            transition: transform 0.3s, box-shadow 0.3s;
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

        .no-results {
            text-align: center;
            padding: 60px 20px;
            color: #666666;
            font-size: 20px;
        }

        .back-button {
            display: inline-block;
            margin-top: 40px;
            padding: 15px 35px;
            background-color: #000000;
            color: #ffffff;
            text-decoration: none;
            font-size: 18px;
            font-weight: bold;
            border: 2px solid #000000;
            transition: all 0.3s;
        }

        .back-button:hover {
            background-color: #ffffff;
            color: #000000;
        }

        @media (max-width: 768px) {
            body {
                padding: 20px;
            }

            .container {
                padding: 30px 20px;
            }

            h1 {
                font-size: 32px;
            }

            .results-grid {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
                gap: 25px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Результаты поиска</h1>

        <div class="search-info">
            <p><strong>Вы искали по <?= htmlspecialchars($searchType, ENT_QUOTES, 'UTF-8') ?>:</strong></p>
            <div class="search-query"><?= htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8') ?></div>
            <!-- ✅ ЗАЩИЩЕНО: Используется htmlspecialchars() для предотвращения Reflected XSS -->
        </div>

        <?php if (count($foundProducts) > 0): ?>
            <p style="font-size: 18px; margin-bottom: 20px;">
                Найдено продуктов: <strong><?= count($foundProducts) ?></strong>
            </p>
            
            <div class="results-grid">
                <?php foreach ($foundProducts as $product): ?>
                    <div class="product-card">
                        <img src="picture/<?= htmlspecialchars($product['image'], ENT_QUOTES, 'UTF-8') ?>" alt="">
                        <h3><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <p class="price"><?= htmlspecialchars($product['price'], ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-results">
                <p>По вашему запросу ничего не найдено.</p>
                <p style="margin-top: 20px; font-size: 16px;">Попробуйте изменить запрос или вернуться к каталогу.</p>
            </div>
        <?php endif; ?>

        <a href="index.php" class="back-button">← Назад к каталогу</a>
    </div>
</body>
</html>

