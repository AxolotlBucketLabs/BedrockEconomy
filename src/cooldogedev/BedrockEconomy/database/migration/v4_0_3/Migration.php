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

namespace cooldogedev\BedrockEconomy\database\migration\v4_0_3;

use cooldogedev\BedrockEconomy\api\BedrockEconomyAPI;
use cooldogedev\BedrockEconomy\api\util\AccountRecord;
use cooldogedev\BedrockEconomy\BedrockEconomy;
use cooldogedev\BedrockEconomy\database\exception\RecordAlreadyExistsException;
use cooldogedev\BedrockEconomy\database\migration\BaseMigration;
use cooldogedev\BedrockEconomy\database\QueryManager;
use cooldogedev\libSQL\exception\SQLException;
use Generator;
use pocketmine\promise\Promise;
use pocketmine\promise\PromiseResolver;
use SOFe\AwaitGenerator\Await;
use UnexpectedValueException;
use function is_array;
use function is_string;

final class Migration extends BaseMigration
{
    public static function getName(): string
    {
        return "<=4.0.3";
    }

    public static function getMin(): string
    {
        return "4.0.0";
    }

    public static function getMax(): string
    {
        return "4.0.3";
    }

    /** @return Promise<null> */
    public function run(string $mode): Promise
    {
        /** @var PromiseResolver<null> $resolver */
        $resolver = new PromiseResolver();

        $query = $mode === "mysql" ? new MySQLHandler() : new SQLiteHandler();
        $query->setTable(BedrockEconomy::getInstance()->getCurrency()->code);
        $query->execute(
            onSuccess: function (array $result) use ($resolver): void {
                QueryManager::TABLE()->execute(
                    onSuccess: function () use ($resolver, $result): void {
                        Await::f2c(function () use ($resolver, $result): Generator {
                            try {
                                foreach ($result as $record) {
                                    if (!is_array($record)) {
                                        $this->logger->warning("Skipped invalid legacy account data");
                                        continue;
                                    }
                                    $xuid = $record["xuid"] ?? null;
                                    $username = $record["username"] ?? null;
                                    if (!is_string($xuid) || !is_string($username)) {
                                        $this->logger->warning("Skipped legacy account data with an invalid identity");
                                        continue;
                                    }
                                    try {
                                        $balance = AccountRecord::normalizeBalance($record["amount"] ?? null);
                                    } catch (UnexpectedValueException) {
                                        $this->logger->warning("Skipped invalid legacy balance for player " . $username);
                                        continue;
                                    }

                                    try {
                                        yield from BedrockEconomyAPI::ASYNC()->insert(
                                            xuid: $xuid,
                                            username: $username,
                                            balance: $balance["amount"],
                                            decimals: $balance["decimals"],
                                        );
                                        $this->logger->debug("Migrated data for player " . $username);
                                    } catch (RecordAlreadyExistsException) {
                                        $this->logger->warning("Attempted to migrate data for player " . $username . " but they already exist");
                                    } catch (SQLException) {
                                        $this->logger->warning("Failed to migrate data for player " . $username);
                                    }
                                }
                            } finally {
                                $resolver->resolve(null);
                            }
                        });
                    },
                    onFail: function (SQLException $exception) use ($resolver): void {
                        $this->logger->logException($exception);
                        $resolver->resolve(null);
                    },
                );
            },
            onFail: function (SQLException $exception) use ($resolver): void {
                $this->logger->logException($exception);
                $resolver->resolve(null);
            },
        );
        return $resolver->getPromise();
    }
}
