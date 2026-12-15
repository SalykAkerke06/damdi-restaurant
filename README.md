# 🍽️ Дәмді — мейрамханаға үстел брондау жүйесі

Қазақстан қалаларындағы (Алматы, Астана, Шымкент, Қарағанды, Ақтау) мейрамханаларды табуға, мәзірін көруге, картадан орнын білуге және онлайн үстел брондауға арналған веб-қосымша.
**Технологиялар:** PHP 7.4+ (PDO), MySQL/MariaDB, HTML5, CSS3, JavaScript, Leaflet (OpenStreetMap картасы).

> Барлық мейрамхана атаулары, мекенжайлар мен баға — оқу мақсатындағы демонстрациялық деректер.

## 🎯 Жобаның мақсаты
Қонақтың мейрамхана таңдап, қолайлы күн мен уақытқа бос үстелді бірнеше минутта брондауы; мейрамхана әкімшісінің брондарды, мәзірді және үстелдерді бір жерден басқаруы.

## ✨ Мүмкіндіктер
| Рөл | Мүмкіндіктер |
|---|---|
| Қонақ | Мейрамханаларды іздеу, сүзу (қала, асхана түрі, баға, күн, қонақ саны), сұрыптау, беттерге бөлу; мәзір, карта, пікірлерді көру |
| Пайдаланушы | Тіркелу/кіру/шығу; үстел брондау (бос үстелді жүйе өзі тандайды); брондарды көру, өзгерту, бас тарту, жою; пікір мен баға қалдыру; профиль, аватар жүктеу, құпиясөз ауыстыру |
| Әкімші | Шолу панелі (статистика, 7 күндік график); мейрамханалар, мәзір, үстелдер CRUD; брондарды сүзу және мәртебесін өзгерту; пайдаланушы рөлдерін басқару |

## 📄 Беттер тізімі
| Файл | Мақсаты |
|---|---|
| `index.php` | Басты бет: іздеу формасы, қалалар, үздік мейрамханалар |
| `restaurants.php` | Мейрамханалар тізімі: іздеу, сүзгі, сұрыптау, пагинация |
| `restaurant.php` | Мейрамхана беті: сипаттама, мәзір, карта, пікірлер, брондау формасы |
| `register.php`, `login.php`, `logout.php` | Тіркелу, кіру, шығу |
| `my_reservations.php`, `edit_reservation.php` | Менің брондарым, бронды өзгерту |
| `profile.php` | Профиль, аватар, құпиясөз |
| `admin/index.php` | Әкімші шолуы |
| `admin/restaurants.php`, `admin/restaurant_form.php` | Мейрамханалар CRUD (сурет жүктеумен) |
| `admin/menu.php`, `admin/tables.php` | Мәзір (тағам суретін жүктеу) және үстелдер CRUD |
| `admin/reservations.php`, `admin/users.php` | Брондарды және пайдаланушыларды басқару |

## 🗂️ Жоба құрылымы
```
damdi-restaurant/
├── admin/            # әкімші беттері
├── assets/           # css, js, images
├── config/database.php   # PDO қосылымы
├── includes/         # header, footer, functions, card, admin_nav
├── uploads/          # жүктелген суреттер (.htaccess-пен қорғалған)
├── database.sql      # кестелер + демо-деректер
└── *.php             # қоғамдық беттер
```

## 🧩 ER-диаграмма
```mermaid
erDiagram
    USERS ||--o{ RESERVATIONS : "жасайды"
    USERS ||--o{ REVIEWS : "жазады"
    CITIES ||--o{ RESTAURANTS : "орналасқан"
    RESTAURANTS ||--o{ DINING_TABLES : "бар"
    RESTAURANTS ||--o{ MENU_ITEMS : "ұсынады"
    RESTAURANTS ||--o{ RESERVATIONS : "қабылдайды"
    RESTAURANTS ||--o{ REVIEWS : "алады"
    DINING_TABLES ||--o{ RESERVATIONS : "брондалады"

    USERS { int id PK
            string name
            string email UK
            string phone
            string password_hash
            enum role "user|admin"
            string avatar }
    CITIES { int id PK
             string name UK }
    RESTAURANTS { int id PK
                  int city_id FK
                  string name
                  string cuisine
                  text description
                  string address
                  decimal lat
                  decimal lng
                  string phone
                  tinyint price_level
                  time open_time
                  time close_time
                  string image }
    DINING_TABLES { int id PK
                    int restaurant_id FK
                    string label
                    tinyint seats }
    MENU_ITEMS { int id PK
                 int restaurant_id FK
                 enum category
                 string name
                 string description
                 int price }
    RESERVATIONS { int id PK
                   int user_id FK
                   int restaurant_id FK
                   int table_id FK
                   date reservation_date
                   time reservation_time
                   tinyint guests
                   string comment
                   enum status "pending|confirmed|cancelled|completed" }
    REVIEWS { int id PK
              int user_id FK
              int restaurant_id FK
              tinyint rating
              string comment }
```

## 🚀 Орнату (жергілікті, XAMPP)
1. Жобаны `htdocs/damdi-restaurant` қалтасына салыңыз.
2. phpMyAdmin → жаңа дерекқор `damdi_restaurant` (`utf8mb4_unicode_ci`) → **Import** → `database.sql`.
3. Қажет болса `config/database.php` ішінде DB_USER / DB_PASS өзгертіңіз.
4. Ашыңыз: `http://localhost/damdi-restaurant/`

**Демо аккаунттар:** `admin@damdi.kz` / `Admin123!` (әкімші) · `user@damdi.kz` / `User12345` (пайдаланушы)

## 👑 Әкімшіге кіру
- Адрес: `http://localhost/damdi-restaurant/login.php`
- Email: `admin@damdi.kz`
- Құпиясөз: `Admin123!`
- Кіргеннен кейін жоғарғы мәзірден **Әкімші** → **Мейрамханалар** бөліміне өтіңіз.
- Тікелей әкімші панелі: `http://localhost/damdi-restaurant/admin/`

## 🖼️ Фото және әлеуметтік желілер
- Әкімші → Мейрамханалар → Өзгерту: мейрамхананың негізгі фотосын жүктеңіз; YouTube, Instagram және TikTok сілтемелерін енгізіңіз.
- Әкімші → Мәзір: әр тағамға JPG/PNG/WEBP фотосын жүктеңіз (2 МБ дейін).
- YouTube сілтемесі видеоны мейрамхана бетінде ойнатуға мүмкіндік береді. Instagram/TikTok сілтемелері тиісті парақшаны ашады.
- Сілтемесіз болгоноор бастапқы фотолар Unsplash арқылы көрсетіледі; интернет қосылымы керек. Өз фотоларыңызды жүктеу ұсынылады.

## 🚕 Такси
- «Менің брондарым» бөліміндегі **Такси шақыру** батырмасы Yandex Go сайтына өтеді. Автоматты такси тапсырысы жасалмайды.

## 🗄️ Бұрыннан орнатылған дерекқорды жаңарту
Жаңа нұсқадағы фотосурет пен әлеуметтік желі бағандарын қосу үшін phpMyAdmin-де `damdi_restaurant` дерекқорын таңдап, `upgrade_media_social.sql` файлын бір рет импорттаңыз. Егер бұрын `upgrade_experience.sql` орындалмаса, оны да орындаңыз.

## 🌐 Хостингке орналастыру (InfinityFree)
1. Аккаунт ашып, хостинг жасаңыз → **MySQL Databases** бөлімінде дерекқор құрыңыз (хост, атау, пайдаланушы, құпиясөз беріледі).
2. phpMyAdmin арқылы `database.sql` импорттаңыз.
3. `config/database.php` ішіндегі `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` мәндерін хостингтікімен ауыстырыңыз.
4. File Manager / FTP арқылы барлық файлды `htdocs` қалтасына жүктеңіз (`uploads/` қалтасы жазуға ашық болуы керек).
5. Сайт сілтемесін ашып, кіру, брондау және админ бөлімін тексеріңіз.

## 🔒 Қауіпсіздік
- **SQL инъекция:** барлық сұраныс `PDO` дайындалған сұраныстарымен (prepared statements); сұрыптау тек ақ тізім арқылы.
- **XSS:** барлық шығыс `htmlspecialchars()` (`e()` функциясы) арқылы.
- **CSRF:** барлық POST формада жасырын токен, серверде `hash_equals` тексереді.
- **Құпиясөз:** `password_hash()` / `password_verify()`, кіргенде `session_regenerate_id()`.
- **Рөлдер:** `require_login()` және `require_admin()` жабық беттерді қорғайды; пайдаланушы тек өз брондарын өзгерте алады.
- **Файл жүктеу:** көлемі (≤ 2 МБ), `getimagesize()` арқылы шын сурет екені, рұқсат етілген форматтар (JPG/PNG/WEBP), кездейсоқ атау; `uploads/.htaccess` PHP орындауға тыйым салады.

## 📅 Апталар бойынша орындалуы
| Апта | Нәтиже |
|---|---|
| 8 | README, беттер тізімі, ER-диаграмма (осы файл) |
| 9 | Адаптивті интерфейс: `assets/css/style.css`, `assets/js/main.js` |
| 10 | `include` (header/footer), `$_GET`/`$_POST`, серверлік валидация |
| 11 | MySQL + PDO, тіркелу, кіру, шығу, сессиялар |
| 12 | CRUD: брондар, мейрамханалар, мәзір, үстелдер, пікірлер |
| 13 | Іздеу, сүзгілер, сұрыптау, пагинация (`restaurants.php`, әкімші кестелері) |
| 14 | Рөлдер (user/admin), пікірлер, профиль, файл жүктеу, қауіпсіздік |
| 15 | Тестілеу, хостинг, қорғау |
