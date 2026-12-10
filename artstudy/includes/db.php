<?php

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = $GLOBALS['config']['db'];
        $dsn = "pgsql:host={$c['host']};port={$c['port']};dbname={$c['name']}";
        try {
            $pdo = new PDO($dsn, $c['user'], $c['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            // Часовой пояс сессии = часовой пояс приложения, чтобы CURRENT_DATE совпадал с датой в PHP
            $pdo->exec("SET TIME ZONE '" . str_replace("'", '', $GLOBALS['config']['timezone']) . "'");
        } catch (PDOException $e) {
            http_response_code(500);
            exit('<!doctype html><meta charset="utf-8"><body style="font-family:sans-serif;padding:3rem">'
                . '<h2>Нет подключения к базе данных</h2>'
                . '<p>Проверьте <code>config/config.php</code> и убедитесь, что скрипты из папки <code>database/</code> выполнены.</p>'
                . '<p style="color:#888">' . htmlspecialchars($e->getMessage()) . '</p></body>');
        }
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function rows(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function row(string $sql, array $params = []): ?array
{
    $r = q($sql, $params)->fetch();
    return $r === false ? null : $r;
}

function scalar(string $sql, array $params = [])
{
    $r = q($sql, $params)->fetch(PDO::FETCH_NUM);
    return $r === false ? null : $r[0];
}

function recount_groups(): void
{
    db()->exec('UPDATE "Group" g SET count_students = (SELECT COUNT(*) FROM Student s WHERE s.id_group = g.id_group)');
}
