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

use cooldogedev\BedrockEconomy\database\exception\RecordNotFoundException;
use cooldogedev\BedrockEconomy\database\helper\TableHolder;
use cooldogedev\libSQL\exception\SQLException;
use cooldogedev\libSQL\query\MySQLQuery;
use InvalidArgumentException;
use mysqli;
use function array_is_list;
use function igbinary_serialize;
use function igbinary_unserialize;
use function is_array;
use function is_string;

final class BulkQuery extends MySQLQuery
{
    use TableHolder;

    private readonly string $list;

    /** @param list<string> $list */
    public function __construct(array $list)
    {
        $serialized = igbinary_serialize($list);
        if (!is_string($serialized)) {
            throw new InvalidArgumentException("Could not serialize the account list");
        }
        $this->list = $serialized;
    }

    /**
     * @throws RecordNotFoundException
     */
    public function onRun(mysqli $connection): void
    {
        $list = igbinary_unserialize($this->list);
        if (!is_array($list) || !array_is_list($list)) {
            throw new SQLException(_message: "The stored account list is invalid");
        }
        foreach ($list as $xuid) {
            if (!is_string($xuid)) {
                throw new SQLException(_message: "The stored account list contains an invalid identifier");
            }
        }
        if ($list === []) {
            throw new RecordNotFoundException(_message: "No records were provided for table " . $this->table);
        }
        $params = implode(", ", array_fill(0, count($list), "?"));

        $statement = $this->prepareStatement($connection, "SELECT *, COUNT(*) as position FROM " . $this->table . " WHERE xuid IN (" . $params . ") GROUP BY xuid, username, amount ORDER BY amount");
        $this->bindParameters($connection, $statement, str_repeat("s", count($list)), ...$list);
        $this->executeStatement($statement);

        $result = $this->getStatementResult($statement);

        if ($result->num_rows === 0) {
            throw new RecordNotFoundException(
                _message: "No records found in table " . $this->table,
            );
        }

        $this->setResult($result->fetch_all(MYSQLI_ASSOC));

        $result->free();

        $statement->close();
    }
}
