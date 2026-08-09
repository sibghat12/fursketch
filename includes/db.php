<?php
/**
 * Fursketch — database layer (PDO).
 * Works with MySQL (your live host) and SQLite (handy for local testing).
 */

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        if (defined('DB_DRIVER') && DB_DRIVER === 'sqlite') {
            $path = DB_SQLITE_PATH;
            if (!is_dir(dirname($path))) {
                @mkdir(dirname($path), 0775, true);
            }
            $pdo = new PDO('sqlite:' . $path, null, null, $options);
            $pdo->exec('PRAGMA foreign_keys = ON');
        } else {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        }
    } catch (PDOException $e) {
        if (defined('DEBUG') && DEBUG) {
            die('<pre style="font:14px monospace;padding:24px">Database connection failed:' . "\n"
                . htmlspecialchars($e->getMessage()) . "\n\n"
                . 'Check your settings in config/config.php</pre>');
        }
        http_response_code(500);
        die('The site is temporarily unavailable. Please try again shortly.');
    }

    return $pdo;
}

/** Run a query with bound params and return the statement. */
function q(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/** First row, or null. */
function one(string $sql, array $params = []): ?array
{
    $row = q($sql, $params)->fetch();
    return $row === false ? null : $row;
}

/** All rows. */
function all(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

/** Single scalar value from the first column of the first row. */
function scalar(string $sql, array $params = [])
{
    $v = q($sql, $params)->fetchColumn();
    return $v === false ? null : $v;
}

/** Insert an associative array into a table, return the new id. */
function insert(string $table, array $data): int
{
    $cols  = array_keys($data);
    $marks = array_fill(0, count($cols), '?');
    $sql   = 'INSERT INTO ' . $table . ' (' . implode(',', $cols) . ') VALUES (' . implode(',', $marks) . ')';
    q($sql, array_values($data));
    return (int) db()->lastInsertId();
}

/** Update rows matching a where clause. */
function update(string $table, array $data, string $where, array $whereParams = []): int
{
    $sets = [];
    foreach (array_keys($data) as $col) {
        $sets[] = $col . ' = ?';
    }
    $sql = 'UPDATE ' . $table . ' SET ' . implode(', ', $sets) . ' WHERE ' . $where;
    return q($sql, array_merge(array_values($data), $whereParams))->rowCount();
}
