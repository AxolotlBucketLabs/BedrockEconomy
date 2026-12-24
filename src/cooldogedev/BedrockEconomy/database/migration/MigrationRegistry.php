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

namespace cooldogedev\BedrockEconomy\database\migration;

use cooldogedev\BedrockEconomy\database\constant\MigrationVersion;
use cooldogedev\BedrockEconomy\database\migration\economyapi\Migration as EconomyAPI;
use cooldogedev\BedrockEconomy\database\migration\v2_1_2\Migration as v2_1_2;
use cooldogedev\BedrockEconomy\BedrockEconomy;
use cooldogedev\BedrockEconomy\database\migration\v4_0_3\Migration as v_4_0_3;
use LogicException;

final class MigrationRegistry
{
    /** @var list<class-string<BaseMigration>> */
    private static array $migrations = [];

    public static function init(): void
    {
        MigrationRegistry::register(EconomyAPI::class);
        MigrationRegistry::register(v2_1_2::class);
        MigrationRegistry::register(v_4_0_3::class);
    }

    /**
     * @return array<class-string<BaseMigration>>
     */
    public static function get(string $version): array
    {
        $migrations = [];

        foreach (MigrationRegistry::$migrations as $migration) {
            [$min, $max] = match ($migration) {
                EconomyAPI::class => [EconomyAPI::getMin(), EconomyAPI::getMax()],
                v2_1_2::class => [v2_1_2::getMin(), v2_1_2::getMax()],
                v_4_0_3::class => [v_4_0_3::getMin(), v_4_0_3::getMax()],
                default => throw new LogicException("Unknown migration class " . $migration),
            };

            if ($min !== MigrationVersion::VERSION_ANY && !version_compare($version, $min, ">=")) {
                continue;
            }

            if ($max !== MigrationVersion::VERSION_ANY && !version_compare($version, $max, "<=")) {
                continue;
            }

            $migrations[] = $migration;
        }

        return $migrations;
    }

    public static function create(string $migration, BedrockEconomy $plugin): BaseMigration
    {
        return match ($migration) {
            EconomyAPI::class => new EconomyAPI($plugin),
            v2_1_2::class => new v2_1_2($plugin),
            v_4_0_3::class => new v_4_0_3($plugin),
            default => throw new LogicException("Unknown migration class " . $migration),
        };
    }

    /** @param class-string<BaseMigration> $migration */
    private static function register(string $migration): void
    {
        MigrationRegistry::$migrations[] = $migration;
    }
}
