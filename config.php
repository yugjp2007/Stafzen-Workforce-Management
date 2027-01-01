
<?php




define(
    'DB_HOST',
    getenv('STAFZEN_DB_HOST') ?: 'localhost'
);

define(
    'DB_NAME',
    getenv('STAFZEN_DB_NAME') ?: 'stafzen_db'
);

define(
    'DB_USER',
    getenv('STAFZEN_DB_USER') ?: 'root'
);

define(
    'DB_PASS',
    getenv('STAFZEN_DB_PASS') !== false
        ? getenv('STAFZEN_DB_PASS')
        : 'yug@2007'
);

define(
    'ADMIN_SIGNUP_CODE',
    getenv('STAFZEN_ADMIN_CODE')
        ?: 'stafzen@admin'
);


// ============================================
// TIMEZONE CONFIGURATION
// ============================================

date_default_timezone_set('Asia/Kolkata');


// ============================================
// SESSION CONFIGURATION
// ============================================

if (session_status() === PHP_SESSION_NONE) {

    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== 'off'
    ]);

    session_start();
}


// ============================================
// DATABASE CONNECTION
// ============================================

try {

    $pdo = new PDO(
        'mysql:host=' . DB_HOST
        . ';dbname=' . DB_NAME
        . ';charset=utf8mb4',

        DB_USER,
        DB_PASS,

        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,

            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

} catch (PDOException $e) {

    // Log database connection error.

    error_log(
        'STAFZEN database connection error: '
        . $e->getMessage()
    );

    // Return HTTP 500 response.

    http_response_code(500);

    exit(
        'Database connection failed. '
        . 'Check config.php and confirm that MySQL '
        . 'is running and the database exists.'
    );
}

?>
