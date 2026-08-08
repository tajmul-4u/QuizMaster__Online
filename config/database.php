<?php
/**
 * config/database.php
 * -------------------
 * PDO connection to the MySQL database.
 *
 * The db() function returns one shared PDO instance so every page
 * reuses the same connection instead of opening a new one each time.
 */

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'quizMaster');
define('DB_USER', 'root');
define('DB_PASS', 'root123');
define('DB_CHARSET', 'utf8mb4');

/**
 * Returns one shared PDO instance.
 *
 * @return PDO
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_NAME,
            DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log('Database connection failed: ' . $e->getMessage());
            die('Sorry, the site cannot connect to the database right now. '
                . 'Please try again later or contact the administrator.');
        }
    }

    return $pdo;
}
