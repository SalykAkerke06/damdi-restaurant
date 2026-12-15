<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

$host = getenv('MYSQLHOST');
$port = getenv('MYSQLPORT') ?: '3306';
$db   = getenv('MYSQLDATABASE');
$user = getenv('MYSQLUSER');
$pass = getenv('MYSQLPASSWORD');

if (!$host || !$db || !$user) {
    exit('<h3 style="font-family:sans-serif;color:red;">Қате: Railway айнымалылары бос тұр!</h3>'
       . '<p>MYSQLHOST: ' . var_export($host, true) . '</p>'
       . '<p>MYSQLDATABASE: ' . var_export($db, true) . '</p>'
       . '<p>MYSQLUSER: ' . var_export($user, true) . '</p>'
       . '<p>Railway-де <b>damdi-restaurant → Variables</b> бөліміне кіріп, осы айнымалыларды <b>MySQL</b>-ден қайта қосыңыз.</p>');
}

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
} catch (PDOException $e) {
    exit('<h3 style="font-family:sans-serif;color:red;">MySQL қосылу қатесі:</h3><pre>' . htmlspecialchars($e->getMessage()) . '</pre>');
}

$sql = <<<'SQL'
CREATE TABLE IF NOT EXISTS `cities` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(60) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `cities` (`id`, `name`) VALUES
(5, 'Ақтау'), (1, 'Алматы'), (2, 'Астана'), (4, 'Қарағанды'), (3, 'Шымкент');

CREATE TABLE IF NOT EXISTS `restaurants` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `city_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `cuisine` varchar(40) NOT NULL,
  `description` text NOT NULL,
  `address` varchar(200) NOT NULL,
  `lat` decimal(9,6) NOT NULL,
  `lng` decimal(9,6) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `price_level` tinyint(3) UNSIGNED NOT NULL DEFAULT 2,
  `open_time` time NOT NULL,
  `close_time` time NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `youtube_url` varchar(255) DEFAULT NULL,
  `instagram_url` varchar(255) DEFAULT NULL,
  `tiktok_url` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_city` (`city_id`),
  KEY `idx_cuisine` (`cuisine`),
  CONSTRAINT `fk_rest_city` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `restaurants` (`id`, `city_id`, `name`, `cuisine`, `description`, `address`, `lat`, `lng`, `phone`, `price_level`, `open_time`, `close_time`, `image`) VALUES
(1, 1, 'Дәмді Дастархан', 'Қазақ асханасы', 'Қазақтың дәстүрлі дастарханы: қолмен жайылған бешбармақ, қазы-қарта және мейірімді қонақжайлылық. Отбасылық мерекелерге арналған кең залдар бар.', 'Достық даңғылы, 120', 43.235200, 76.956100, '+7 727 111-22-01', 2, '10:00:00', '23:00:00', 'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=1400&q=85'),
(2, 1, 'Trattoria Алатау', 'Итальян', 'Алатау етегіндегі жайлы итальяндық трактория: тас пеште піскен пицца және күн сайын жаңа дайындалатын паста.', 'Фурманов көшесі, 85', 43.247800, 76.945800, '+7 727 111-22-02', 2, '11:00:00', '23:00:00', 'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?auto=format&fit=crop&w=1400&q=85'),
(3, 1, 'Сакура Сад', 'Жапон', 'Жапон асханасының заманауи интерпретациясы. Суши-бар алдында отырып, аспазшының қолынан роллдар мен рамэн дәмін татыңыз.', 'Әл-Фараби даңғылы, 77/7', 43.218200, 76.928500, '+7 727 111-22-03', 3, '12:00:00', '23:00:00', 'https://images.unsplash.com/photo-1579871494447-9811cf80d66c?auto=format&fit=crop&w=1400&q=85'),
(4, 1, 'Тбилиси Дворик', 'Грузин', 'Грузин ауласының жылулығы: хинкали, хачапури және мангалда пісірілген шашлық. Жазда терраса ашық.', 'Тимирязев көшесі, 42', 43.227000, 76.915000, '+7 727 111-22-04', 2, '11:00:00', '23:30:00', 'https://images.unsplash.com/photo-1544148103-0773bf10d330?auto=format&fit=crop&w=1400&q=85'),
(5, 1, 'Панорама 360', 'Еуропалық', 'Қаланың панорамалық көрінісі бар еуропалық мейрамхана. Романтикалық кештер мен ерекше кездесулерге таптырмас орын.', 'Көктөбе баурайы, 1', 43.229700, 76.973600, '+7 727 111-22-05', 3, '12:00:00', '23:00:00', 'https://images.unsplash.com/photo-1514933651103-005eec06c04b?auto=format&fit=crop&w=1400&q=85'),
(6, 2, 'Бәйтерек Дастарханы', 'Қазақ асханасы', 'Астананың қақ ортасындағы қазақ асханасының заманауи мейрамханасы: ұлттық ою-өрнекпен безендірілген интерьер.', 'Тәуелсіздік даңғылы, 34', 51.128200, 71.430400, '+7 7172 22-33-01', 3, '11:00:00', '23:00:00', 'https://images.unsplash.com/photo-1559339352-11d035aa65de?auto=format&fit=crop&w=1400&q=85'),
(7, 2, 'Roma Astana', 'Итальян', 'Римнің шағын көшесін еске салатын мейрамхана: қолдан жасалған паста және итальяндық десерттер.', 'Қабанбай батыр даңғылы, 15', 51.124500, 71.425000, '+7 7172 22-33-02', 2, '11:00:00', '23:00:00', 'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?auto=format&fit=crop&w=1400&q=85'),
(8, 2, 'Босфор', 'Түрік', 'Түрік асханасының дәмдері: кебабтар, пиде және жаңа піскен баклава. Жұмыс күндері 12:00–15:00 бизнес-ланч.', 'Достық көшесі, 5', 51.131100, 71.409000, '+7 7172 22-33-03', 2, '10:00:00', '23:00:00', 'https://images.unsplash.com/photo-1514933651103-005eec06c04b?auto=format&fit=crop&w=1400&q=85'),
(9, 3, 'Шымкент Қазаны', 'Қазақ асханасы', 'Шымкенттің дәстүрлі дәмі: қазанда пісірілген тағамдар мен жаңа піскен нан. Отбасымен барып отыруға ыңғайлы.', 'Тәуке хан даңғылы, 61', 42.315800, 69.596000, '+7 7252 33-44-01', 1, '10:00:00', '23:00:00', 'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=1400&q=85'),
(10, 3, 'Фуджи', 'Жапон', 'Жапон асханасы Шымкентте: жаңа роллдар, жылы сеттер және балаларға арналған мәзір.', 'Қабанбай батыр көшесі, 26', 42.320000, 69.590500, '+7 7252 33-44-02', 2, '11:00:00', '23:00:00', 'https://images.unsplash.com/photo-1579871494447-9811cf80d66c?auto=format&fit=crop&w=1400&q=85'),
(11, 4, 'Сарыарқа Дәмхана', 'Қазақ асханасы', 'Қарағандыдағы жайлы дәмхана: үйдегідей дәм, қолжетімді баға, тез қызмет көрсету.', 'Бұқар жырау даңғылы, 47', 49.806000, 73.085000, '+7 7212 44-55-01', 1, '10:00:00', '22:00:00', 'https://images.unsplash.com/photo-1544148103-0773bf10d330?auto=format&fit=crop&w=1400&q=85'),
(12, 5, 'Каспий Терраса', 'Еуропалық', 'Каспий жағасындағы терраса: күнделікті ұсталатын балық пен теңіз өнімдері, күн батарда керемет көрініс.', '8-шағын аудан, 2', 43.651500, 51.167000, '+7 7292 55-66-01', 3, '12:00:00', '23:00:00', 'https://images.unsplash.com/photo-1514933651103-005eec06c04b?auto=format&fit=crop&w=1400&q=85');

CREATE TABLE IF NOT EXISTS `dining_tables` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `restaurant_id` int(10) UNSIGNED NOT NULL,
  `label` varchar(30) NOT NULL,
  `seats` tinyint(3) UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_table_rest` (`restaurant_id`),
  CONSTRAINT `fk_table_rest` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `dining_tables` (`id`, `restaurant_id`, `label`, `seats`) VALUES
(1,1,'Үстел №1',2),(2,1,'Үстел №2',2),(3,1,'Үстел №3',2),(4,1,'Үстел №4',4),(5,1,'Үстел №5',4),(6,1,'Үстел №6',4),(7,1,'Үстел №7',6),(8,1,'Үстел №8',8),
(9,2,'Үстел №1',2),(10,2,'Үстел №2',2),(11,2,'Үстел №3',2),(12,2,'Үстел №4',4),(13,2,'Үстел №5',4),(14,2,'Үстел №6',4),(15,2,'Үстел №7',6),(16,2,'Үстел №8',8),
(17,3,'Үстел №1',2),(18,3,'Үстел №2',2),(19,3,'Үстел №3',2),(20,3,'Үстел №4',4),(21,3,'Үстел №5',4),(22,3,'Үстел №6',4),(23,3,'Үстел №7',6),(24,3,'Үстел №8',8),
(25,4,'Үстел №1',2),(26,4,'Үстел №2',2),(27,4,'Үстел №3',2),(28,4,'Үстел №4',4),(29,4,'Үстел №5',4),(30,4,'Үстел №6',4),(31,4,'Үстел №7',6),(32,4,'Үстел №8',8),
(33,5,'Үстел №1',2),(34,5,'Үстел №2',2),(35,5,'Үстел №3',2),(36,5,'Үстел №4',4),(37,5,'Үстел №5',4),(38,5,'Үстел №6',4),(39,5,'Үстел №7',6),(40,5,'Үстел №8',8),
(41,6,'Үстел №1',2),(42,6,'Үстел №2',2),(43,6,'Үстел №3',2),(44,6,'Үстел №4',4),(45,6,'Үстел №5',4),(46,6,'Үстел №6',4),(47,6,'Үстел №7',6),(48,6,'Үстел №8',8),
(49,7,'Үстел №1',2),(50,7,'Үстел №2',2),(51,7,'Үстел №3',2),(52,7,'Үстел №4',4),(53,7,'Үстел №5',4),(54,7,'Үстел №6',4),(55,7,'Үстел №7',6),(56,7,'Үстел №8',8),
(57,8,'Үстел №1',2),(58,8,'Үстел №2',2),(59,8,'Үстел №3',2),(60,8,'Үстел №4',4),(61,8,'Үстел №5',4),(62,8,'Үстел №6',4),(63,8,'Үстел №7',6),(64,8,'Үстел №8',8),
(65,9,'Үстел №1',2),(66,9,'Үстел №2',2),(67,9,'Үстел №3',2),(68,9,'Үстел №4',4),(69,9,'Үстел №5',4),(70,9,'Үстел №6',4),(71,9,'Үстел №7',6),(72,9,'Үстел №8',8),
(73,10,'Үстел №1',2),(74,10,'Үстел №2',2),(75,10,'Үстел №3',2),(76,10,'Үстел №4',4),(77,10,'Үстел №5',4),(78,10,'Үстел №6',4),(79,10,'Үстел №7',6),(80,10,'Үстел №8',8),
(81,11,'Үстел №1',2),(82,11,'Үстел №2',2),(83,11,'Үстел №3',2),(84,11,'Үстел №4',4),(85,11,'Үстел №5',4),(86,11,'Үстел №6',4),(87,11,'Үстел №7',6),(88,11,'Үстел №8',8),
(89,12,'Үстел №1',2),(90,12,'Үстел №2',2),(91,12,'Үстел №3',2),(92,12,'Үстел №4',4),(93,12,'Үстел №5',4),(94,12,'Үстел №6',4),(95,12,'Үстел №7',6),(96,12,'Үстел №8',8);

CREATE TABLE IF NOT EXISTS `menu_items` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `restaurant_id` int(10) UNSIGNED NOT NULL,
  `category` enum('starters','mains','desserts','drinks') NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` varchar(200) NOT NULL DEFAULT '',
  `price` int(10) UNSIGNED NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_menu_rest` (`restaurant_id`),
  CONSTRAINT `fk_menu_rest` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `menu_items` (`id`, `restaurant_id`, `category`, `name`, `description`, `price`, `image`) VALUES
(1, 1, 'starters', 'Қазы-қарта тарелкасы', 'Үй қазысы, қарта, жал-жая, жаңа піскен нан', 3200, NULL),
(2, 1, 'starters', 'Ащы салат', 'Қызанақ, пияз, болгар бұрышы, жеңіл тұздық', 1800, NULL),
(3, 1, 'starters', 'Бауырсақ қаймақпен', 'Қыздырылған бауырсақ, қаймақ, бал', 1200, NULL),
(4, 1, 'mains', 'Бешбармақ', 'Жылқы еті, қолдан жасалған қамыр, пияз сорпасы', 4200, NULL),
(5, 1, 'mains', 'Қуырдақ', 'Қой бауыры мен жүрегі, картоп, пияз', 3600, NULL),
(6, 1, 'mains', 'Үй лағманы', 'Қолмен созылған кеспе, сиыр еті, көкөністер', 2600, NULL),
(7, 1, 'mains', 'Қазан-кәуап', 'Қазанда пісірілген қой еті, картоп, дәмдеуіштер', 3900, NULL),
(8, 1, 'desserts', 'Шәкәрім чак-чагы', 'Балмен қапталған қамыр, жаңғақ', 1500, NULL),
(9, 1, 'desserts', 'Жент', 'Тары, құрт, кеуіп қақталған жеміс', 1400, NULL),
(10, 1, 'drinks', 'Қымыз', 'Табиғи биенің сүті, 0,3 л', 1100, NULL),
(11, 1, 'drinks', 'Шұбат', 'Түйе сүтінен жасалған, 0,3 л', 1100, NULL),
(12, 1, 'drinks', 'Қара шай «Дастархан»', 'Қайнатылған шай, сүтпен бірге', 700, NULL),
(13, 2, 'starters', 'Брускетта', 'Қызанақ, базилик, зәйтүн майы, шабдалы нан', 2200, NULL),
(14, 2, 'starters', 'Капрезе', 'Моцарелла, қызанақ, песто, бальзамик', 2900, NULL),
(15, 2, 'starters', 'Карпаччо', 'Сиыр етінің жұқа тілімдері, пармезан, руккола', 3800, NULL),
(16, 2, 'mains', 'Паста Карбонара', 'Гуанчиале, жұмыртқа сарысы, пекорино', 3900, NULL),
(17, 2, 'mains', 'Лазанья', 'Болоньезе, бешамель, пармезан', 4100, NULL),
(18, 2, 'mains', 'Пицца Маргарита', 'Тас пеште піскен, моцарелла, базилик', 3500, NULL),
(19, 2, 'mains', 'Ризотто саңырауқұлақпен', 'Арборио күріші, ақ шарап, трюфель майы', 4300, NULL),
(20, 2, 'desserts', 'Тирамису', 'Маскарпоне, эспрессо, какао', 2200, NULL),
(21, 2, 'desserts', 'Панна котта', 'Ванильді крем, жидек соусы', 2000, NULL),
(22, 2, 'drinks', 'Эспрессо', 'Қос порция', 800, NULL),
(23, 2, 'drinks', 'Лимонад «Базилик»', 'Лимон, базилик, газдалған су', 1300, NULL),
(24, 2, 'drinks', 'Минералды су', 'Газдалған не газсыз, 0,5 л', 600, NULL),
(25, 3, 'starters', 'Мисо сорпасы', 'Тофу, вакамэ, жасыл пияз', 1500, NULL),
(26, 3, 'starters', 'Эдамаме', 'Теңіз тұзымен буланған соя бұршағы', 1400, NULL),
(27, 3, 'starters', 'Гёдза', 'Қуырылған тұшпара, 6 дана', 2400, NULL),
(28, 3, 'mains', 'Филадельфия роллы', 'Лосось, сыр, қияр, 8 дана', 4600, NULL),
(29, 3, 'mains', 'Калифорния роллы', 'Краб, авокадо, масаго, 8 дана', 3900, NULL),
(30, 3, 'mains', 'Рамэн «Шоё»', 'Соя сорпасы, шошқа еті, жұмыртқа', 3800, NULL),
(31, 3, 'mains', 'Креветка темпурасы', 'Қытырлақ креветка, тентсую тұздығы', 4400, NULL),
(32, 3, 'desserts', 'Моти', 'Күріш қамыры, балмұздақ, 3 дана', 1800, NULL),
(33, 3, 'desserts', 'Матча чизкейк', 'Жасыл шай, сүзбе, бисквит', 2300, NULL),
(34, 3, 'drinks', 'Жасмин шайы', 'Қайнатылған шай, 0,5 л', 900, NULL),
(35, 3, 'drinks', 'Матча латте', 'Сүтпен матча', 1500, NULL),
(36, 3, 'drinks', 'Юдзу лимонады', 'Цитрус, газдалған су, мұз', 1400, NULL),
(37, 4, 'starters', 'Пхали', 'Шпинат пен жаңғақ пастасы, ұсақталған анар', 2200, NULL),
(38, 4, 'starters', 'Лобио', 'Қызыл үрмебұршақ, кинза, жаңғақ', 1900, NULL),
(39, 4, 'starters', 'Сулугуни', 'Қуырылған ірімшік, ұнтақталған жасыл шөп', 2100, NULL),
(40, 4, 'mains', 'Хачапури аджарский', 'Ірімшік, жұмыртқа, сары май', 3200, NULL),
(41, 4, 'mains', 'Хинкали', 'Қой еті мен сиыр етінен, 5 дана', 3000, NULL),
(42, 4, 'mains', 'Қой етінен шашлық', 'Мангалда пісірілген, соус «ткемали»', 4800, NULL),
(43, 4, 'mains', 'Чахохбили', 'Тауық еті, қызанақ, дәмдеуіштер', 3900, NULL),
(44, 4, 'desserts', 'Чурчхела', 'Жаңғақ пен жүзім шырыны', 1400, NULL),
(45, 4, 'desserts', 'Пахлава', 'Бал мен жаңғақ', 1600, NULL),
(46, 4, 'drinks', 'Лимонад «Тархун»', 'Тархун, лимон, газдалған су', 1000, NULL),
(47, 4, 'drinks', 'Боржоми', 'Минералды су, 0,5 л', 900, NULL),
(48, 4, 'drinks', 'Кофе по-турецки', 'Ыстық құмда дайындалған', 800, NULL),
(49, 5, 'starters', 'Цезарь салаты', 'Тауық еті, ромэн, пармезан, крутон', 2800, NULL),
(50, 5, 'starters', 'Сиыр еті тартары', 'Каперс, тұздалған қияр, сарысы', 4200, NULL),
(51, 5, 'starters', 'Асқабақ крем-сорпасы', 'Кедр жаңғағы, қаймақ', 2300, NULL),
(52, 5, 'mains', 'Рибай стейкі', 'Мраморлы сиыр еті, көкөніс гарнирі', 9800, NULL),
(53, 5, 'mains', 'Гриль лососі', 'Қызыл шарап соусы, спаржа', 6900, NULL),
(54, 5, 'mains', 'Үйректің төс еті', 'Жеміс соусы, картоп пюресі', 7200, NULL),
(55, 5, 'mains', 'Теңіз өнімдерімен паста', 'Асшаян, мидия, кальмар', 5200, NULL),
(56, 5, 'desserts', 'Чизкейк', 'Нью-Йорк стилі, жидек', 2400, NULL),
(57, 5, 'desserts', 'Крем-брюле', 'Ванильді крем, карамель қыртысы', 2300, NULL),
(58, 5, 'drinks', 'Жаңа сығылған шырын', 'Алма, сәбіз немесе апельсин', 1500, NULL),
(59, 5, 'drinks', 'Үй лимонады', 'Жидек, лимон, жалбыз', 1400, NULL),
(60, 5, 'drinks', 'Капучино', 'Қос порция эспрессо', 1000, NULL);

CREATE TABLE IF NOT EXISTS `users` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(60) NOT NULL,
  `email` varchar(120) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `avatar` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `users` (`id`, `name`, `email`, `phone`, `password_hash`, `role`) VALUES
(1, 'Әкімші', 'admin@damdi.kz', '+7 700 000 00 01', '$2y$12$JcJX8kqhi9YtsgNlUUK1l.Up/oiVj.Ww2cuZun3Pg2q/sQ8DTKG1K', 'admin'),
(2, 'Айдос Серіков', 'user@damdi.kz', '+7 701 111 22 33', '$2y$10$NESOM.kpU5IE56/SnEJBReP2/oRsQIbF2n5y57FX.2CgsHS8lgKIO', 'user'),
(3, 'Әйгерім Нұрлан', 'aigerim@damdi.kz', '+7 702 222 33 44', '$2y$10$NESOM.kpU5IE56/SnEJBReP2/oRsQIbF2n5y57FX.2CgsHS8lgKIO', 'user'),
(4, 'Данияр Мұратов', 'daniyar@damdi.kz', '+7 705 333 44 55', '$2y$10$NESOM.kpU5IE56/SnEJBReP2/oRsQIbF2n5y57FX.2CgsHS8lgKIO', 'user');

CREATE TABLE IF NOT EXISTS `reservations` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int(10) UNSIGNED NOT NULL,
  `restaurant_id` int(10) UNSIGNED NOT NULL,
  `table_id` int(10) UNSIGNED NOT NULL,
  `reservation_date` date NOT NULL,
  `reservation_time` time NOT NULL,
  `guests` tinyint(3) UNSIGNED NOT NULL,
  `comment` varchar(255) DEFAULT NULL,
  `preorder_details` text DEFAULT NULL,
  `status` enum('pending','confirmed','cancelled','completed') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_date` (`reservation_date`),
  KEY `idx_status` (`status`),
  KEY `fk_res_user` (`user_id`),
  KEY `fk_res_rest` (`restaurant_id`),
  KEY `fk_res_table` (`table_id`),
  CONSTRAINT `fk_res_rest` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_res_table` FOREIGN KEY (`table_id`) REFERENCES `dining_tables` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_res_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `reviews` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int(10) UNSIGNED NOT NULL,
  `restaurant_id` int(10) UNSIGNED NOT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL,
  `comment` varchar(500) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_rest` (`user_id`,`restaurant_id`),
  KEY `fk_rev_rest` (`restaurant_id`),
  CONSTRAINT `fk_rev_rest` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rev_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `reviews` (`id`, `user_id`, `restaurant_id`, `rating`, `comment`) VALUES
(1, 2, 1, 4, 'Жақсы, бірақ кешкісін шу көбірек.'),
(2, 3, 1, 5, 'Тағамдары өте дәмді, қызмет көрсету жоғары деңгейде.'),
(3, 4, 1, 5, 'Отбасымызбен бардық, балаларға да ұнады.'),
(4, 4, 2, 4, 'Тағамдары өте дәмді, қызмет көрсету жоғары деңгейде.'),
(5, 2, 2, 5, 'Әсіресе негізгі тағамдар ұнады. Күту уақыты қысқа болды.');
SQL;

foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $stmt) {
    $pdo->exec($stmt);
}

echo '<h2 style="font-family:sans-serif;color:green;">✅ Дерекқор кестелері сәтті орнатылды!</h2>';
echo '<p><a href="index.php">Басты бетке өту →</a></p>';