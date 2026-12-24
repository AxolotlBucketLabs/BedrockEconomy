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
use cooldogedev\BedrockEconomy\database\constant\UpdateMode;
use cooldogedev\BedrockEconomy\database\exception\RecordNotFoundException;
use cooldogedev\BedrockEconomy\database\exception\InsufficientFundsException;
use cooldogedev\BedrockEconomy\database\helper\AccountHolder;
use cooldogedev\BedrockEconomy\database\helper\TableHolder;
use cooldogedev\libSQL\query\SQLiteQuery;
use InvalidArgumentException;
use SQLite3;

final class UpdateQuery extends SQLiteQuery
{
    use AccountHolder;
    use TableHolder;

    public function __construct(private readonly int $mode, private readonly int $amount, private readonly int $decimals) {}

    /**
     * @throws RecordNotFoundException
     * @throws InsufficientFundsException
     */
    public function onRun(SQLite3 $connection): void
    {
        $amount = CurrencyAmount::toDatabaseString($this->amount, $this->decimals);
        $this->executeSql($connection, "BEGIN TRANSACTION");

        // check if account exists
        $checkQuery = $this->prepareStatement($connection, "SELECT * FROM " . $this->table . " WHERE xuid = ? OR username = ?");
        $this->bindParameter($connection, $checkQuery, 1, $this->xuid);
        $this->bindParameter($connection, $checkQuery, 2, $this->username);

        $checkResult = $this->executeStatement($connection, $checkQuery);

        if ($checkResult->fetchArray(SQLITE3_ASSOC) === false) {
            $this->executeSql($connection, "ROLLBACK");
            throw new RecordNotFoundException(
                _message: "Account not found for xuid " . $this->xuid . " or username " . $this->username
            );
        }

        $updateQuery = match ($this->mode) {
            UpdateMode::ADD => "UPDATE " . $this->table . " SET amount = amount + ? WHERE xuid = ? OR username = ?",
            UpdateMode::SUBTRACT => "UPDATE " . $this->table . " SET amount = amount - ? WHERE (xuid = ? OR username = ?) AND amount >= ?",
            UpdateMode::SET => "UPDATE " . $this->table . " SET amount = ? WHERE xuid = ? OR username = ?",

            default => throw new InvalidArgumentException("Invalid mode " . $this->mode)
        };

        // update account
        $updateQuery = $this->prepareStatement($connection, $updateQuery);
        $this->bindParameter($connection, $updateQuery, 1, $amount);
        $this->bindParameter($connection, $updateQuery, 2, $this->xuid);
        $this->bindParameter($connection, $updateQuery, 3, $this->username);

        if ($this->mode === UpdateMode::SUBTRACT) {
            $this->bindParameter($connection, $updateQuery, 4, $amount);
        }

        $updateResult = $this->executeStatement($connection, $updateQuery);

        if ($connection->changes() <= 0 && $this->mode === UpdateMode::SUBTRACT) {
            $this->executeSql($connection, "ROLLBACK");
            throw new InsufficientFundsException(
                _message: "Insufficient funds for xuid " . $this->xuid . " or username " . $this->username
            );
        }

        if ($connection->changes() <= 0) {
            $this->executeSql($connection, "ROLLBACK");
            throw new RecordNotFoundException(
                _message: "Account not found for xuid " . $this->xuid . " or username " . $this->username
            );
        }

        $this->executeSql($connection, "COMMIT");

        $checkResult->finalize();
        $updateResult->finalize();

        $checkQuery->close();
        $updateQuery->close();

        $this->setResult($connection->changes() > 0);
    }
}
