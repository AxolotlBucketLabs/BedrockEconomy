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

namespace cooldogedev\BedrockEconomy\api\type;

use Closure;
use cooldogedev\BedrockEconomy\api\BedrockEconomyAPI;
use cooldogedev\BedrockEconomy\api\util\AccountRecord;
use cooldogedev\BedrockEconomy\database\cache\GlobalCache;
use cooldogedev\libSQL\exception\SQLException;
use Generator;
use UnexpectedValueException;
use SOFe\AwaitGenerator\Await;

final class AsyncAPI extends BaseAPI
{
    public function getName(): string
    {
        return "Async";
    }

    public function getVersion(): string
    {
        return "0.0.1";
    }

    /**
     * @param list<string> $list
     * @return Generator<mixed, mixed, mixed, list<array{xuid: string, username: string, amount: int, decimals: int, position: int}>>
     */
    public function bulk(array $list): Generator
    {
        $result = yield from Await::promise(
            static fn (Closure $resolve, Closure $reject) => BedrockEconomyAPI::CLOSURE()->bulk($list, $resolve, static fn (SQLException $error) => $reject($error))
        );
        return AccountRecord::normalizeList($result);
    }

    /** @return Generator<mixed, mixed, mixed, bool> */
    public function insert(string $xuid, string $username, int $balance, int $decimals): Generator
    {
        $result = yield from Await::promise(
            static fn (Closure $resolve, Closure $reject) => BedrockEconomyAPI::CLOSURE()->insert($xuid, $username, $balance, $decimals, $resolve, static fn (SQLException $error) => $reject($error))
        );
        return self::normalizeSuccess($result);
    }

    /** @return Generator<mixed, mixed, mixed, bool> */
    public function migrate(string $xuid, string $username, string $newXuid, string $newUsername): Generator
    {
        $result = yield from Await::promise(
            static fn (Closure $resolve, Closure $reject) => BedrockEconomyAPI::CLOSURE()->migrate($xuid, $username, $newXuid, $newUsername, $resolve, static fn (SQLException $error) => $reject($error))
        );
        return self::normalizeSuccess($result);
    }

    /**
     * WARNING: This method should only be used if you know what you are doing.
     * DO NOT use it for anything other than visual purposes such as leaderboards.
     * It is used internally by the plugin to update the cache.
     * It is recommended to use {@link GlobalCache::ONLINE()} instead.
     * @internal
     */
    /**
     * @return Generator<mixed, mixed, mixed, array{xuid: string, username: string, amount: int, decimals: int, position: int}>
     */
    public function get(string $xuid, string $username): Generator
    {
        $result = yield from Await::promise(
            static fn (Closure $resolve, Closure $reject) => BedrockEconomyAPI::CLOSURE()->get($xuid, $username, $resolve, static fn (SQLException $error) => $reject($error))
        );
        return AccountRecord::normalize($result);
    }

    /**
     * @return Generator<mixed, mixed, mixed, list<array{xuid: string, username: string, amount: int, decimals: int, position: int}>>
     */
    public function top(int $limit, int $offset, bool $ascending): Generator
    {
        $result = yield from Await::promise(
            static fn (Closure $resolve, Closure $reject) => BedrockEconomyAPI::CLOSURE()->top($limit, $offset, $ascending, $resolve, static fn (SQLException $error) => $reject($error))
        );
        return AccountRecord::normalizeList($result);
    }

    /**
     * @param array{xuid: string, username: string} $source
     * @param array{xuid: string, username: string} $target
     * @return Generator<mixed, mixed, mixed, bool>
     */
    public function transfer(array $source, array $target, int $amount, int $decimals): Generator
    {
        $result = yield from Await::promise(
            static fn (Closure $resolve, Closure $reject) => BedrockEconomyAPI::CLOSURE()->transfer($source, $target, $amount, $decimals, $resolve, static fn (SQLException $error) => $reject($error))
        );
        return self::normalizeSuccess($result);
    }

    /** @return Generator<mixed, mixed, mixed, bool> */
    /** @param array{xuid: string, username: string}|null $actor */
    public function add(string $xuid, string $username, int $amount, int $decimals, ?array $actor = null): Generator
    {
        $result = yield from Await::promise(
            static fn (Closure $resolve, Closure $reject) => BedrockEconomyAPI::CLOSURE()->add($xuid, $username, $amount, $decimals, $resolve, static fn (SQLException $error) => $reject($error), $actor)
        );
        return self::normalizeSuccess($result);
    }

    /** @return Generator<mixed, mixed, mixed, bool> */
    /** @param array{xuid: string, username: string}|null $actor */
    public function subtract(string $xuid, string $username, int $amount, int $decimals, ?array $actor = null): Generator
    {
        $result = yield from Await::promise(
            static fn (Closure $resolve, Closure $reject) => BedrockEconomyAPI::CLOSURE()->subtract($xuid, $username, $amount, $decimals, $resolve, static fn (SQLException $error) => $reject($error), $actor)
        );
        return self::normalizeSuccess($result);
    }

    /** @return Generator<mixed, mixed, mixed, bool> */
    /** @param array{xuid: string, username: string}|null $actor */
    public function set(string $xuid, string $username, int $amount, int $decimals, ?array $actor = null): Generator
    {
        $result = yield from Await::promise(
            static fn (Closure $resolve, Closure $reject) => BedrockEconomyAPI::CLOSURE()->set($xuid, $username, $amount, $decimals, $resolve, static fn (SQLException $error) => $reject($error), $actor)
        );
        return self::normalizeSuccess($result);
    }

    private static function normalizeSuccess(mixed $result): bool
    {
        if (!is_bool($result)) {
            throw new UnexpectedValueException("The database returned an invalid operation result");
        }
        return $result;
    }
}
