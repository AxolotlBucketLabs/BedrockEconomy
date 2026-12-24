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

namespace cooldogedev\BedrockEconomy;

use cooldogedev\BedrockEconomy\api\BedrockEconomyAPI;
use cooldogedev\BedrockEconomy\api\util\ClosureContext;
use cooldogedev\BedrockEconomy\command\admin\AddBalanceCommand;
use cooldogedev\BedrockEconomy\command\admin\RemoveBalanceCommand;
use cooldogedev\BedrockEconomy\command\admin\SetBalanceCommand;
use cooldogedev\BedrockEconomy\command\AuditLogCommand;
use cooldogedev\BedrockEconomy\command\BalanceCommand;
use cooldogedev\BedrockEconomy\command\PayCommand;
use cooldogedev\BedrockEconomy\command\RichCommand;
use cooldogedev\BedrockEconomy\currency\Currency;
use cooldogedev\BedrockEconomy\currency\CurrencyManager;
use cooldogedev\BedrockEconomy\database\audit\AuditLogManager;
use cooldogedev\BedrockEconomy\database\cache\GlobalCache;
use cooldogedev\BedrockEconomy\database\migration\MigrationRegistry;
use cooldogedev\BedrockEconomy\database\QueryManager;
use cooldogedev\BedrockEconomy\language\LanguageManager;
use cooldogedev\libSQL\ConnectionPool;
use cooldogedev\libSQL\exception\SQLException;
use CortexPE\Commando\PacketHooker;
use JsonException;
use pocketmine\plugin\PluginBase;
use pocketmine\promise\Promise;
use pocketmine\promise\PromiseResolver;
use pocketmine\scheduler\ClosureTask;
use pocketmine\utils\SingletonTrait;
use pocketmine\utils\TextFormat;
use RuntimeException;
use function array_key_exists;
use function class_alias;
use function count;
use function is_array;

final class BedrockEconomy extends PluginBase
{
    use SingletonTrait;

    private Currency $currency;
    private CurrencyManager $currencyManager;

    /**
     * @var array{string, string}
     */
    private array $migrationInfo;

    private bool $ready = false;
    /** @var Promise<null> */
    private Promise $auditLogReadyPromise;

    protected function onLoad(): void
    {
        foreach ($this->getResources() as $resource) {
            $this->saveResource($resource->getFilename());
        }

        $oldVersion = $this->getStringConfig("config-version");
        $oldProvider = $this->getNestedStringConfig("database.provider");

        if (!$this->checkConfig()) {
            throw new RuntimeException("Failed to generate a new config");
        }

        $mysqlConfiguration = $this->getConfig()->getNested("database.mysql");
        if (is_array($mysqlConfiguration) && array_key_exists("schema", $mysqlConfiguration)) {
            if (!array_key_exists("database", $mysqlConfiguration)) {
                $mysqlConfiguration["database"] = $mysqlConfiguration["schema"];
            }
            unset($mysqlConfiguration["schema"]);
            $this->getConfig()->setNested("database.mysql", $mysqlConfiguration);
            $this->getConfig()->save();
        }

        BedrockEconomy::setInstance($this);
        BedrockEconomyAPI::init();
        LanguageManager::init($this, $this->getNullableStringConfig("language"));
        MigrationRegistry::init();

        class_alias(ClosureContext::class, "cooldogedev\\BedrockEconomy\\libs\\cooldogedev\\libSQL\\context\\ClosureContext");
        class_alias(ClosureContext::class, "cooldogedev\\BedrockEconomy\\api\\legacy\\ClosureContext");

        $this->migrationInfo = [$oldVersion, $oldProvider];
    }

    protected function onEnable(): void
    {
        new ConnectionPool($this, $this->getDatabaseConfiguration());
        $this->currency = new Currency(
            name: $this->getNestedStringConfig("currency.name"),
            code: $this->getNestedStringConfig("currency.code"),
            symbol: $this->getNestedStringConfig("currency.symbol"),
            format: $this->getNestedStringConfig("currency.formatter"),
            defaultAmount: $this->getNestedIntConfig("currency.default.amount"),
            defaultDecimals: $this->getNestedIntConfig("currency.default.decimals"),
            decimals: $this->getNestedBoolConfig("currency.decimals")
        );
        $this->currencyManager = new CurrencyManager($this->currency);

        GlobalCache::init();
        QueryManager::init($this->currency->code, $this->getConfig()->getNested("database.provider") === "mysql");
        $isMySQL = $this->getConfig()->getNested("database.provider") === "mysql";
        AuditLogManager::init($this->currency->code, $isMySQL);
        /** @var PromiseResolver<null> $auditLogResolver */
        $auditLogResolver = new PromiseResolver();
        $this->auditLogReadyPromise = $auditLogResolver->getPromise();
        AuditLogManager::TABLE()->execute(
            onSuccess: static function () use ($auditLogResolver): void {
                AuditLogManager::setReady(true);
                $auditLogResolver->resolve(null);
            },
            onFail: function (SQLException $exception) use ($auditLogResolver): void {
                AuditLogManager::setReady(false);
                $this->getLogger()->warning("Failed to initialize the economy audit log: " . $exception->getMessage());
                $auditLogResolver->resolve(null);
            },
        );
        QueryManager::TABLE()->execute();

        $this->getScheduler()->scheduleDelayedTask(
            task: new ClosureTask(
                function (): void {
                    [$oldVersion, $oldProvider] = $this->migrationInfo;
                    $promises = [$this->auditLogReadyPromise];

                    foreach (MigrationRegistry::get($oldVersion) as $migrationClass) {
                        $migration = MigrationRegistry::create($migrationClass, $this);
                        $promise = $migration->run($oldProvider);
                        if ($promise !== null) {
                            $promises[] = $promise;
                        }
                    }

                    Promise::all($promises)->onCompletion(
                        function (array $_results): void {
                            $this->ready = true;
                        },
                        function (): void {
                            $this->ready = true;
                        }
                    );
                }
            ),
            delay: 0
        );

        $this->getServer()->getPluginManager()->registerEvents(new EventListener($this), $this);
        $scoreHud = $this->getServer()->getPluginManager()->getPlugin("ScoreHud");
        if ($scoreHud !== null) {
            $this->getServer()->getPluginManager()->registerEvents(new ScoreHudIntegration($this), $this);
        }
        $this->registerCommands();

        $cacheInvalidation = $this->getNestedIntConfig("cache.invalidation");
        if ($cacheInvalidation === 0) {
            return;
        }

        $this->getScheduler()->scheduleRepeatingTask(
            task: new ClosureTask(function (): void {
                if (!$this->ready) {
                    return;
                }

                GlobalCache::invalidate();
            }),
            period: $cacheInvalidation * 20
        );
    }

    private function checkConfig(): bool
    {
        if ($this->getDescription()->getVersion() === $this->getConfig()->get("config-version")) {
            return true;
        }

        $this->getLogger()->info("Updating the config version while preserving existing settings.");

        try {
            $this->getConfig()->set("config-version", $this->getDescription()->getVersion());
            $this->getConfig()->save();
        } catch (JsonException $e) {
            $this->getLogger()->critical("An error occurred while attempting to generate the new config, " . $e->getMessage());
            return false;
        }

        return true;
    }

    private function registerCommands(): void
    {
        if (!PacketHooker::isRegistered()) {
            PacketHooker::register($this);
        }

        $commands = [];

        $commandsData = LanguageManager::getArray("commands");

        foreach ($commandsData as $key => $commandData) {
            if (!is_array($commandData)) {
                continue;
            }

            $name = $commandData["name"] ?? null;
            $description = $commandData["description"] ?? null;
            $usage = $commandData["usage"] ?? null;
            $aliases = $commandData["aliases"] ?? null;
            if (!is_string($name) || !is_string($description) || !is_string($usage) || !is_array($aliases)) {
                $this->getLogger()->warning("Skipping command configuration with invalid fields for " . $key);
                continue;
            }

            $validatedAliases = [];
            foreach ($aliases as $alias) {
                if (!is_string($alias)) {
                    $this->getLogger()->warning("Skipping command configuration with invalid aliases for " . $key);
                    continue 2;
                }
                $validatedAliases[] = $alias;
            }

            $command = match ($key) {
                "balance" => new BalanceCommand($this, $name, $description, $validatedAliases),
                "audit-log" => new AuditLogCommand($this, $name, $description, $validatedAliases),
                "pay" => new PayCommand($this, $name, $description, $validatedAliases),
                "rich" => new RichCommand($this, $name, $description, $validatedAliases),
                "add-balance" => new AddBalanceCommand($this, $name, $description, $validatedAliases),
                "remove-balance" => new RemoveBalanceCommand($this, $name, $description, $validatedAliases),
                "set-balance" => new SetBalanceCommand($this, $name, $description, $validatedAliases),
                default => null,
            };
            if ($command === null) {
                continue;
            }
            $command->setUsage(TextFormat::colorize($usage));

            $commands[] = $command;
        }

        $this->getServer()->getCommandMap()->registerAll("bedrockeconomy", $commands);
    }

    private function getStringConfig(string $key): string
    {
        $value = $this->getConfig()->get($key);
        if (!is_string($value)) {
            throw new RuntimeException("Configuration value '$key' must be a string");
        }
        return $value;
    }

    private function getNullableStringConfig(string $key): ?string
    {
        $value = $this->getConfig()->get($key);
        if ($value !== null && !is_string($value)) {
            throw new RuntimeException("Configuration value '$key' must be a string");
        }
        return $value;
    }

    private function getNestedStringConfig(string $key): string
    {
        $value = $this->getConfig()->getNested($key);
        if (!is_string($value)) {
            throw new RuntimeException("Configuration value '$key' must be a string");
        }
        return $value;
    }

    private function getNestedIntConfig(string $key): int
    {
        $value = $this->getConfig()->getNested($key);
        if (!is_int($value)) {
            throw new RuntimeException("Configuration value '$key' must be an integer");
        }
        return $value;
    }

    private function getNestedBoolConfig(string $key): bool
    {
        $value = $this->getConfig()->getNested($key);
        if (!is_bool($value)) {
            throw new RuntimeException("Configuration value '$key' must be a boolean");
        }
        return $value;
    }

    /**
     * @return array{
     *     provider: "mysql"|"sqlite",
     *     threads: int,
     *     mysql?: array{host: string, username: string, password: string, database: string, port: int},
     *     sqlite?: array{path: string}
     * }
     */
    private function getDatabaseConfiguration(): array
    {
        $configuration = $this->getConfig()->get("database");
        if (!is_array($configuration)) {
            throw new RuntimeException("Configuration value 'database' must be a map");
        }

        $provider = $configuration["provider"] ?? null;
        $threads = $configuration["threads"] ?? null;
        if (($provider !== "mysql" && $provider !== "sqlite") || !is_int($threads) || $threads < 1) {
            throw new RuntimeException("Database provider and thread count are invalid");
        }

        if ($provider === "mysql") {
            $mysql = $configuration["mysql"] ?? null;
            if (!is_array($mysql)) {
                throw new RuntimeException("MySQL configuration is missing");
            }
            $host = $mysql["host"] ?? null;
            $username = $mysql["username"] ?? null;
            $password = $mysql["password"] ?? null;
            $database = $mysql["database"] ?? null;
            $port = $mysql["port"] ?? null;
            if (!is_string($host) || !is_string($username) || !is_string($password) || !is_string($database) || !is_int($port)) {
                throw new RuntimeException("MySQL connection settings are invalid");
            }

            return [
                "provider" => $provider,
                "threads" => $threads,
                "mysql" => ["host" => $host, "username" => $username, "password" => $password, "database" => $database, "port" => $port]
            ];
        }

        $sqlite = $configuration["sqlite"] ?? null;
        $path = is_array($sqlite) ? ($sqlite["path"] ?? null) : null;
        if (!is_string($path)) {
            throw new RuntimeException("SQLite database path is invalid");
        }

        return ["provider" => $provider, "threads" => $threads, "sqlite" => ["path" => $path]];
    }

    public function getCurrency(): Currency
    {
        return $this->currency;
    }

    public function getCurrencyManager(): CurrencyManager
    {
        return $this->currencyManager;
    }

    public function isReady(): bool
    {
        return $this->ready;
    }
}
