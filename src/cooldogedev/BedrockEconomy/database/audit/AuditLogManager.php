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

namespace cooldogedev\BedrockEconomy\database\audit;

use cooldogedev\BedrockEconomy\database\helper\TableHolder;
use cooldogedev\BedrockEconomy\database\mysql\AuditLogInsertionQuery as MySQLAuditLogInsertionQuery;
use cooldogedev\BedrockEconomy\database\mysql\AuditLogRetrieveQuery as MySQLAuditLogRetrieveQuery;
use cooldogedev\BedrockEconomy\database\mysql\AuditLogTableQuery as MySQLAuditLogTableQuery;
use cooldogedev\BedrockEconomy\database\sqlite\AuditLogInsertionQuery as SQLiteAuditLogInsertionQuery;
use cooldogedev\BedrockEconomy\database\sqlite\AuditLogRetrieveQuery as SQLiteAuditLogRetrieveQuery;
use cooldogedev\BedrockEconomy\database\sqlite\AuditLogTableQuery as SQLiteAuditLogTableQuery;
use cooldogedev\libSQL\query\SQLQuery;

final class AuditLogManager
{
    use TableHolder;

    private static bool $isMySQL;
    private static bool $ready = false;

    public static function init(string $currencyCode, bool $isMySQL): void
    {
        $manager = new self();
        $manager->setTable($currencyCode . "_audit_log");
        self::$tableName = $manager->table;
        self::$isMySQL = $isMySQL;
        self::$ready = false;
    }

    private static string $tableName;

    public static function setReady(bool $ready): void
    {
        self::$ready = $ready;
    }

    public static function isReady(): bool
    {
        return self::$ready;
    }

    public static function TABLE(): SQLQuery
    {
        $query = self::$isMySQL ? new MySQLAuditLogTableQuery() : new SQLiteAuditLogTableQuery();
        $query->setTable(self::$tableName);
        return $query;
    }

    public static function INSERT(
        string $action,
        string $status,
        string $actorXuid,
        string $actorUsername,
        string $targetXuid,
        string $targetUsername,
        string $recipientXuid,
        string $recipientUsername,
        int $amount,
        int $decimals,
        int $createdAt,
    ): SQLQuery {
        $query = self::$isMySQL
            ? new MySQLAuditLogInsertionQuery($action, $status, $actorXuid, $actorUsername, $targetXuid, $targetUsername, $recipientXuid, $recipientUsername, $amount, $decimals, $createdAt)
            : new SQLiteAuditLogInsertionQuery($action, $status, $actorXuid, $actorUsername, $targetXuid, $targetUsername, $recipientXuid, $recipientUsername, $amount, $decimals, $createdAt);
        $query->setTable(self::$tableName);
        return $query;
    }

    public static function FETCH(string $username, int $limit, int $offset): SQLQuery
    {
        $query = self::$isMySQL
            ? new MySQLAuditLogRetrieveQuery($username, $limit, $offset)
            : new SQLiteAuditLogRetrieveQuery($username, $limit, $offset);
        $query->setTable(self::$tableName);
        return $query;
    }
}
