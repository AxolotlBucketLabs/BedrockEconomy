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
use SQLite3;

final class AuditLogTableQuery extends SQLiteQuery
{
    use TableHolder;

    public function onRun(SQLite3 $connection): void
    {
        $this->executeSql($connection, "CREATE TABLE IF NOT EXISTS " . $this->table . " (id INTEGER PRIMARY KEY AUTOINCREMENT, action VARCHAR(16) NOT NULL, status VARCHAR(16) NOT NULL, actor_xuid VARCHAR(32) NOT NULL, actor_username VARCHAR(64) COLLATE NOCASE NOT NULL, target_xuid VARCHAR(32) NOT NULL, target_username VARCHAR(64) COLLATE NOCASE NOT NULL, recipient_xuid VARCHAR(32) NOT NULL, recipient_username VARCHAR(64) COLLATE NOCASE NOT NULL, amount INTEGER NOT NULL, decimals INTEGER NOT NULL, created_at INTEGER NOT NULL)");
        $this->executeSql($connection, "CREATE INDEX IF NOT EXISTS " . $this->table . "_actor_created ON " . $this->table . " (actor_username, id)");
        $this->executeSql($connection, "CREATE INDEX IF NOT EXISTS " . $this->table . "_target_created ON " . $this->table . " (target_username, id)");
        $this->executeSql($connection, "CREATE INDEX IF NOT EXISTS " . $this->table . "_recipient_created ON " . $this->table . " (recipient_username, id)");
    }
}
