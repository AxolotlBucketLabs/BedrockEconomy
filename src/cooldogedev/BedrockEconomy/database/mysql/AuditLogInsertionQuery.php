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

use cooldogedev\BedrockEconomy\database\helper\ReferenceHolder;
use cooldogedev\BedrockEconomy\database\helper\TableHolder;
use cooldogedev\libSQL\query\MySQLQuery;
use mysqli;

final class AuditLogInsertionQuery extends MySQLQuery
{
    use ReferenceHolder;
    use TableHolder;

    public function __construct(
        private readonly string $action,
        private readonly string $status,
        private readonly string $actorXuid,
        private readonly string $actorUsername,
        private readonly string $targetXuid,
        private readonly string $targetUsername,
        private readonly string $recipientXuid,
        private readonly string $recipientUsername,
        private readonly int $amount,
        private readonly int $decimals,
        private readonly int $createdAt,
    ) {}

    public function onRun(mysqli $connection): void
    {
        $statement = $this->prepareStatement($connection, "INSERT INTO " . $this->table . " (action, status, actor_xuid, actor_username, target_xuid, target_username, recipient_xuid, recipient_username, amount, decimals, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $this->bindParameters(
            $connection,
            $statement,
            "ssssssssiii",
            $this->getRef($this->action),
            $this->getRef($this->status),
            $this->getRef($this->actorXuid),
            $this->getRef($this->actorUsername),
            $this->getRef($this->targetXuid),
            $this->getRef($this->targetUsername),
            $this->getRef($this->recipientXuid),
            $this->getRef($this->recipientUsername),
            $this->getRef($this->amount),
            $this->getRef($this->decimals),
            $this->getRef($this->createdAt),
        );
        $this->executeStatement($statement);
        $statement->close();
    }
}
