<?php

namespace App;

use PDO;
use PDOStatement;

final class DB
{
    private static ?PDO $pdo = null;

    public static function connect(array $c): PDO
    {
        return self::$pdo = new PDO(
            sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], $c['port'], $c['name']),
            $c['user'],
            $c['pass'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '" . date('P') . "'",
            ]
        );
    }

    public static function pdo(): PDO
    {
        return self::$pdo ?? self::connect(Config::get('db'));
    }

    public static function run(string $sql, array $params = []): PDOStatement
    {
        $statement = self::pdo()->prepare($sql);
        $statement->execute($params);
        return $statement;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    public static function one(string $sql, array $params = []): ?array
    {
        return self::run($sql, $params)->fetch() ?: null;
    }

    public static function value(string $sql, array $params = []): mixed
    {
        return self::run($sql, $params)->fetchColumn();
    }

    // Table and column names below always come from code, never from the request.

    public static function insert(string $table, array $data): int
    {
        $columns = array_keys($data);
        self::run(
            sprintf('INSERT INTO `%s` (`%s`) VALUES (:%s)', $table, implode('`, `', $columns), implode(', :', $columns)),
            $data
        );
        return (int) self::pdo()->lastInsertId();
    }

    public static function update(string $table, int $id, array $data): void
    {
        $set = implode(', ', array_map(static fn($c) => "`$c` = :$c", array_keys($data)));
        self::run("UPDATE `$table` SET $set WHERE id = :_id", $data + ['_id' => $id]);
    }

    public static function delete(string $table, int $id): void
    {
        self::run("DELETE FROM `$table` WHERE id = ?", [$id]);
    }
}
