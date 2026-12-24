<?php

/**
 * MIT License
 *
 * Copyright (c) 2021-2024 cooldogedev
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

use cooldogedev\BedrockEconomy\currency\CurrencyAmount;
use cooldogedev\BedrockEconomy\database\exception\RecordNotFoundException;
use cooldogedev\BedrockEconomy\database\exception\InsufficientFundsException;
use cooldogedev\BedrockEconomy\database\helper\AccountHolder;
use cooldogedev\BedrockEconomy\database\helper\TableHolder;
use cooldogedev\libSQL\query\SQLiteQuery;
use SQLite3;

final class TransferQuery extends SQLiteQuery
{
    use AccountHolder;
    use TableHolder;

    public function __construct(
        private readonly int $amount,
        private readonly int $decimals,

        private readonly string $targetUsername,
        private readonly string $targetXuid,
    ) {}

    /**
     * @throws RecordNotFoundException
     * @throws InsufficientFundsException
     */
    public function onRun(SQLite3 $connection): void
    {
        $amount = CurrencyAmount::toDatabaseString($this->amount, $this->decimals);
        $this->executeSql($connection, "BEGIN TRANSACTION");

        // check if the source account exists
        $sourceQuery = $this->prepareStatement($connection, "SELECT * FROM " . $this->table . " WHERE xuid = ? OR username = ?");
        $this->bindParameter($connection, $sourceQuery, 1, $this->xuid);
        $this->bindParameter($connection, $sourceQuery, 2, $this->username);

        $sourceResult = $this->executeStatement($connection, $sourceQuery);

        if ($sourceResult->fetchArray(SQLITE3_ASSOC) === false) {
            $this->executeSql($connection, "ROLLBACK");
            throw new RecordNotFoundException(
                _message: "Account not found for xuid " . $this->xuid . " or username " . $this->username
            );
        }

        // check if the target account exists
        $targetQuery = $this->prepareStatement($connection, "SELECT * FROM " . $this->table . " WHERE xuid = ? OR username = ?");
        $this->bindParameter($connection, $targetQuery, 1, $this->targetXuid);
        $this->bindParameter($connection, $targetQuery, 2, $this->targetUsername);

        $targetResult = $this->executeStatement($connection, $targetQuery);

        if ($targetResult->fetchArray(SQLITE3_ASSOC) === false) {
            $this->executeSql($connection, "ROLLBACK");
            throw new RecordNotFoundException(
                _message: "Account not found for xuid " . $this->targetXuid . " or username " . $this->targetUsername
            );
        }

        // subtract the money from the source account
        $sourceUpdateQuery = $this->prepareStatement($connection, "UPDATE " . $this->table . " SET amount = amount - ? WHERE (xuid = ? OR username = ?) AND amount >= ?");
        $this->bindParameter($connection, $sourceUpdateQuery, 1, $amount);
        $this->bindParameter($connection, $sourceUpdateQuery, 2, $this->xuid);
        $this->bindParameter($connection, $sourceUpdateQuery, 3, $this->username);
        $this->bindParameter($connection, $sourceUpdateQuery, 4, $amount);

        $sourceUpdateResult = $this->executeStatement($connection, $sourceUpdateQuery);

        if ($connection->changes() <= 0) {
            $this->executeSql($connection, "ROLLBACK");
            throw new InsufficientFundsException(
                _message: "Insufficient funds for xuid " . $this->xuid . " or username " . $this->username
            );
        }

        // add the money to the target account
        $targetUpdateQuery = $this->prepareStatement($connection, "UPDATE " . $this->table . " SET amount = amount + ? WHERE xuid = ? OR username = ?");
        $this->bindParameter($connection, $targetUpdateQuery, 1, $amount);
        $this->bindParameter($connection, $targetUpdateQuery, 2, $this->targetXuid);
        $this->bindParameter($connection, $targetUpdateQuery, 3, $this->targetUsername);

        $targetUpdateResult = $this->executeStatement($connection, $targetUpdateQuery);

        if ($connection->changes() <= 0) {
            $this->executeSql($connection, "ROLLBACK");
            throw new RecordNotFoundException(
                _message: "Account not found for xuid " . $this->targetXuid . " or username " . $this->targetUsername
            );
        }

        $this->executeSql($connection, "COMMIT");

        $targetResult->finalize();
        $sourceResult->finalize();
        $targetUpdateResult->finalize();
        $sourceUpdateResult->finalize();

        $sourceQuery->close();
        $targetQuery->close();
        $sourceUpdateQuery->close();
        $targetUpdateQuery->close();

        $this->setResult($connection->changes() > 0);
    }
}
