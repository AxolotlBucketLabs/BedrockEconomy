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

namespace cooldogedev\BedrockEconomy\database\mysql;

use cooldogedev\BedrockEconomy\currency\CurrencyAmount;
use cooldogedev\BedrockEconomy\database\exception\RecordNotFoundException;
use cooldogedev\BedrockEconomy\database\exception\InsufficientFundsException;
use cooldogedev\BedrockEconomy\database\helper\AccountHolder;
use cooldogedev\BedrockEconomy\database\helper\ReferenceHolder;
use cooldogedev\BedrockEconomy\database\helper\TableHolder;
use cooldogedev\libSQL\query\MySQLQuery;
use mysqli;

final class TransferQuery extends MySQLQuery
{
    use AccountHolder;
    use ReferenceHolder;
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
    public function onRun(mysqli $connection): void
    {
        $amount = CurrencyAmount::toDatabaseString($this->amount, $this->decimals);
        $connection->begin_transaction();

        // check if the source account exists
        $sourceQuery = $this->prepareStatement($connection, "SELECT * FROM " . $this->table . " WHERE xuid = ? OR username = ?");
        $this->bindParameters($connection, $sourceQuery, "ss", $this->getRef($this->xuid), $this->getRef($this->username));
        $this->executeStatement($sourceQuery);

        $sourceResult = $this->getStatementResult($sourceQuery);

        if ($sourceResult->num_rows === 0) {
            $connection->rollback();
            throw new RecordNotFoundException(
                _message: "Account not found for xuid " . $this->xuid . " or username " . $this->username
            );
        }

        // check if the target account exists
        $targetQuery = $this->prepareStatement($connection, "SELECT * FROM " . $this->table . " WHERE xuid = ? OR username = ?");
        $this->bindParameters($connection, $targetQuery, "ss", $this->getRef($this->targetXuid), $this->getRef($this->targetUsername));
        $this->executeStatement($targetQuery);

        $targetResult = $this->getStatementResult($targetQuery);

        if ($targetResult->num_rows === 0) {
            $connection->rollback();
            throw new RecordNotFoundException(
                _message: "Account not found for xuid " . $this->targetXuid . " or username " . $this->targetUsername
            );
        }

        // subtract the money from the source account
        $sourceUpdateQuery = $this->prepareStatement($connection, "UPDATE " . $this->table . " SET amount = amount - ? WHERE (xuid = ? OR username = ?) AND amount >= ?");
        $this->bindParameters($connection, $sourceUpdateQuery, "ssss", $amount, $this->getRef($this->xuid), $this->getRef($this->username), $amount);
        $this->executeStatement($sourceUpdateQuery);

        if ($sourceUpdateQuery->affected_rows === 0) {
            $connection->rollback();
            throw new InsufficientFundsException(
                _message: "Insufficient funds for xuid " . $this->xuid . " or username " . $this->username
            );
        }

        // add the money to the target account
        $targetUpdateQuery = $this->prepareStatement($connection, "UPDATE " . $this->table . " SET amount = amount + ? WHERE xuid = ? OR username = ?");
        $this->bindParameters($connection, $targetUpdateQuery, "sss", $amount, $this->getRef($this->targetXuid), $this->getRef($this->targetUsername));
        $this->executeStatement($targetUpdateQuery);

        if ($targetUpdateQuery->affected_rows === 0) {
            $connection->rollback();
            throw new RecordNotFoundException(
                _message: "Account not found for xuid " . $this->targetXuid . " or username " . $this->targetUsername
            );
        }

        $sourceUpdated = $sourceUpdateQuery->affected_rows > 0;
        $connection->commit();

        $targetResult->free();
        $sourceResult->free();

        $targetQuery->close();
        $sourceQuery->close();
        $targetUpdateQuery->close();
        $sourceUpdateQuery->close();

        $this->setResult($sourceUpdated);
    }
}
