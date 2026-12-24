<?php

/**
 * MIT License
 *
 * Copyright (c) 2026 AxolotlBucketLabs
 *
 * Permission is hereby granted, free of charge, to any person obtaining a copy
 * of this software and associated documentation files (the "Software"), to deal
 * in the Software without restriction, including without limitation the rights
 * to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
 * copies of the Software, and to permit persons to whom the Software is
 * furnished to do so, subject to the following conditions:
 *
 * The above copyright notice and this permission notice shall be included in all
 * copies or substantial portions of the Software.
 *
 * THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
 * IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
 * FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
 * AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
 * LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
 * OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
 * SOFTWARE.
 *
 * @auto-license
 */

declare(strict_types=1);

namespace cooldogedev\BedrockEconomy\database\sqlite;

use cooldogedev\BedrockEconomy\database\helper\TableHolder;
use cooldogedev\libSQL\query\SQLiteQuery;
use LogicException;
use SQLite3;
use const SQLITE3_ASSOC;
use const SQLITE3_INTEGER;
use const SQLITE3_TEXT;
use function ctype_digit;
use function is_int;
use function is_string;

final class AuditLogRetrieveQuery extends SQLiteQuery
{
    use TableHolder;

    public function __construct(private readonly string $username, private readonly int $limit, private readonly int $offset) {}

    public function onRun(SQLite3 $connection): void
    {
        $statement = $this->prepareStatement($connection, "SELECT id, action, status, actor_username, target_username, recipient_username, amount, decimals, created_at FROM " . $this->table . " WHERE actor_username = ? OR target_username = ? OR recipient_username = ? ORDER BY id DESC LIMIT ? OFFSET ?");
        $this->bindParameter($connection, $statement, 1, $this->username, SQLITE3_TEXT);
        $this->bindParameter($connection, $statement, 2, $this->username, SQLITE3_TEXT);
        $this->bindParameter($connection, $statement, 3, $this->username, SQLITE3_TEXT);
        $this->bindParameter($connection, $statement, 4, $this->limit, SQLITE3_INTEGER);
        $this->bindParameter($connection, $statement, 5, $this->offset, SQLITE3_INTEGER);

        $result = $this->executeStatement($connection, $statement);
        $rows = [];
        while (($row = $result->fetchArray(SQLITE3_ASSOC)) !== false) {
            $rows[] = [
                "id" => self::getIntegerColumn($row, "id"),
                "action" => self::getStringColumn($row, "action"),
                "status" => self::getStringColumn($row, "status"),
                "actor_username" => self::getStringColumn($row, "actor_username"),
                "target_username" => self::getStringColumn($row, "target_username"),
                "recipient_username" => self::getStringColumn($row, "recipient_username"),
                "amount" => self::getIntegerColumn($row, "amount"),
                "decimals" => self::getIntegerColumn($row, "decimals"),
                "created_at" => self::getIntegerColumn($row, "created_at"),
            ];
        }
        $this->setResult($rows);
        $result->finalize();
        $statement->close();
    }

    /** @param array<string, mixed> $row */
    private static function getIntegerColumn(array $row, string $name): int
    {
        $value = $row[$name] ?? null;
        if (is_int($value)) {
            return $value;
        }
        if (is_string($value) && ctype_digit($value)) {
            return (int) $value;
        }
        throw new LogicException("Invalid integer value in audit log column " . $name);
    }

    /** @param array<string, mixed> $row */
    private static function getStringColumn(array $row, string $name): string
    {
        $value = $row[$name] ?? null;
        if (!is_string($value)) {
            throw new LogicException("Invalid string value in audit log column " . $name);
        }
        return $value;
    }
}
