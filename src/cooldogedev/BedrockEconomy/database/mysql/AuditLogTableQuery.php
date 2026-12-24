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

namespace cooldogedev\BedrockEconomy\database\mysql;

use cooldogedev\BedrockEconomy\database\helper\TableHolder;
use cooldogedev\libSQL\query\MySQLQuery;
use mysqli;

final class AuditLogTableQuery extends MySQLQuery
{
    use TableHolder;

    public function onRun(mysqli $connection): void
    {
        $this->executeSql($connection, "CREATE TABLE IF NOT EXISTS " . $this->table . " (id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, action VARCHAR(16) NOT NULL, status VARCHAR(16) NOT NULL, actor_xuid VARCHAR(32) NOT NULL, actor_username VARCHAR(64) NOT NULL, target_xuid VARCHAR(32) NOT NULL, target_username VARCHAR(64) NOT NULL, recipient_xuid VARCHAR(32) NOT NULL, recipient_username VARCHAR(64) NOT NULL, amount BIGINT NOT NULL, decimals TINYINT NOT NULL, created_at BIGINT NOT NULL, KEY idx_actor_created (actor_username, id), KEY idx_target_created (target_username, id), KEY idx_recipient_created (recipient_username, id))");
    }
}
