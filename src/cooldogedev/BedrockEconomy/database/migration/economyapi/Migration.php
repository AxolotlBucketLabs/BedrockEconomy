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

namespace cooldogedev\BedrockEconomy\database\migration\economyapi;

use cooldogedev\BedrockEconomy\api\BedrockEconomyAPI;
use cooldogedev\BedrockEconomy\api\util\AccountRecord;
use cooldogedev\BedrockEconomy\database\constant\MigrationVersion;
use cooldogedev\BedrockEconomy\database\exception\RecordAlreadyExistsException;
use cooldogedev\BedrockEconomy\database\migration\BaseMigration;
use cooldogedev\libSQL\exception\SQLException;
use Generator;
use pocketmine\promise\Promise;
use pocketmine\promise\PromiseResolver;
use SOFe\AwaitGenerator\Await;
use UnexpectedValueException;
use function call_user_func;
use function is_array;
use function is_callable;
use function is_string;

final class Migration extends BaseMigration
{
    public static function getName(): string
    {
        return "EconomyAPI";
    }

    public static function getMin(): string
    {
        return MigrationVersion::VERSION_ANY;
    }

    public static function getMax(): string
    {
        return MigrationVersion::VERSION_ANY;
    }

    /** @return Promise<null>|null */
    public function run(string $mode): ?Promise
    {
        $economyAPI = $this->plugin->getServer()->getPluginManager()->getPlugin("EconomyAPI");
        if ($economyAPI === null) {
            return null;
        }
        if (!is_callable([$economyAPI, "getAllMoney"])) {
            $this->logger->warning("EconomyAPI does not provide getAllMoney(); migration was skipped");
            return null;
        }

        $balances = call_user_func([$economyAPI, "getAllMoney"]);
        if (!is_array($balances)) {
            $this->logger->warning("EconomyAPI returned an invalid balance list; migration was skipped");
            return null;
        }

        /** @var PromiseResolver<null> $resolver */
        $resolver = new PromiseResolver();
        Await::f2c(function () use ($balances, $resolver): Generator {
            try {
                foreach ($balances as $username => $money) {
                    if (!is_string($username)) {
                        $this->logger->warning("Skipped EconomyAPI balance with an invalid username");
                        continue;
                    }
                    try {
                        $balance = AccountRecord::normalizeBalance($money);
                    } catch (UnexpectedValueException) {
                        $this->logger->warning("Skipped invalid EconomyAPI balance for player " . $username);
                        continue;
                    }

                    try {
                        yield from BedrockEconomyAPI::ASYNC()->insert($username, $username, $balance["amount"], $balance["decimals"]);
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
        return $resolver->getPromise();
    }
}
