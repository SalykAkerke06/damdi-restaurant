<?php
// ============ Дерекқор баптаулары ============
// Railway хостингінде ENV айнымалыларын автоматты түрде оқиды,
// ал өз компьютеріңізде (XAMPP) әдепкі localhost мәндерін қолданады.
define('DB_HOST', getenv('MYSQLHOST') ?: 'localhost');
define('DB_PORT', getenv('MYSQLPORT') ?: '3306');
define('DB_NAME', getenv('MYSQLDATABASE') ?: 'damdi_restaurant');
define('DB_USER', getenv('MYSQLUSER') ?: 'root');
define('DB_PASS', getenv('MYSQLPASSWORD') !== false ? getenv('MYSQLPASSWORD') : '');
define('SITE_NAME', 'Дәмді');

// Жоба қай қалтада тұрса да (XAMPP ішкі папкасы немесе Railway түбірлік домені) BASE_URL автоматты анықталады
$docRoot = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
$appRoot = str_replace('\\', '/', dirname(__DIR__));
$baseUrl = ($docRoot !== '' && strpos($appRoot, $docRoot) === 0) ? substr($appRoot, strlen($docRoot)) : '';
define('BASE_URL', rtrim($baseUrl, '/'));

// PDO арқылы қосылу (бір рет қана ашылады)
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $pdo = new PDO(
                $dsn,
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            exit('Дерекқорға қосылу мүмкін болмады. Дерекқор баптауларын тексеріңіз.');
        }
    }
    return $pdo;
}