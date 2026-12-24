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

namespace cooldogedev\BedrockEconomy\command;

use cooldogedev\BedrockEconomy\command\constant\PermissionList;
use cooldogedev\BedrockEconomy\database\audit\AuditLogManager;
use cooldogedev\BedrockEconomy\language\KnownMessages;
use cooldogedev\BedrockEconomy\language\LanguageManager;
use cooldogedev\BedrockEconomy\language\TranslationKeys;
use cooldogedev\libSQL\exception\SQLException;
use CortexPE\Commando\args\IntegerArgument;
use CortexPE\Commando\args\RawStringArgument;
use Generator;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use SOFe\AwaitGenerator\Await;
use function array_slice;
use function count;
use function gmdate;
use function max;
use function min;
use function strtolower;

final class AuditLogCommand extends EconomyCommand
{
    private const ARGUMENT_PLAYER = "player";
    private const ARGUMENT_PAGE = "page";
    private const PAGE_SIZE = 10;

    protected function prepare(): void
    {
        $this->setPermission(PermissionList::COMMAND_AUDIT_LOG_PERMISSION);
        $this->registerArgument(0, new RawStringArgument(AuditLogCommand::ARGUMENT_PLAYER, true));
        $this->registerArgument(1, new IntegerArgument(AuditLogCommand::ARGUMENT_PAGE, true));
    }

    /** @param array{player?: string, page?: int} $args */
    public function onRun(CommandSender $sender, string $aliasUsed, array $args): void
    {
        if (!$this->getOwningPlugin()->isReady() || !AuditLogManager::isReady()) {
            $sender->sendMessage(LanguageManager::getString(KnownMessages::ERROR_DATABASE));
            return;
        }

        $player = $args[AuditLogCommand::ARGUMENT_PLAYER] ?? null;
        if ($player === null) {
            if (!$sender instanceof Player) {
                $sender->sendMessage($this->getUsage());
                return;
            }
            $player = $sender->getName();
        } else {
            $onlinePlayer = $this->getOwningPlugin()->getServer()->getPlayerExact($player);
            if ($onlinePlayer !== null) {
                $player = $onlinePlayer->getName();
            }
        }

        if (strtolower($player) !== strtolower($sender->getName()) && !$sender->hasPermission(PermissionList::COMMAND_AUDIT_LOG_OTHER_PERMISSION)) {
            $sender->sendMessage(LanguageManager::getString(KnownMessages::ERROR_PERMISSION));
            return;
        }

        $page = min(max($args[AuditLogCommand::ARGUMENT_PAGE] ?? 1, 1), 1_000_000_000);
        $offset = ($page - 1) * AuditLogCommand::PAGE_SIZE;

        Await::f2c(
            function () use ($sender, $player, $page, $offset): Generator {
                try {
                    $query = AuditLogManager::FETCH($player, AuditLogCommand::PAGE_SIZE + 1, $offset);
                    $records = yield from Await::promise(
                        static fn ($resolve, $reject) => $query->execute($resolve, $reject),
                    );
                    /** @var list<array{id: int, action: string, status: string, actor_username: string, target_username: string, recipient_username: string, amount: int, decimals: int, created_at: int}> $records */
                    if (count($records) === 0) {
                        $sender->sendMessage(LanguageManager::getString(KnownMessages::AUDIT_NO_RECORDS));
                        return;
                    }

                    $hasMore = count($records) > AuditLogCommand::PAGE_SIZE;
                    $records = array_slice($records, 0, AuditLogCommand::PAGE_SIZE);
                    $sender->sendMessage(LanguageManager::getString(KnownMessages::AUDIT_HEADER, [
                        TranslationKeys::PLAYER => $player,
                        TranslationKeys::PAGE => $page,
                    ]));
                    foreach ($records as $record) {
                        $target = $record["action"] === "transfer" ? $record["recipient_username"] : $record["target_username"];
                        $sender->sendMessage(LanguageManager::getString(KnownMessages::AUDIT_ENTRY, [
                            TranslationKeys::TIME => gmdate("Y-m-d H:i:s", $record["created_at"]) . " UTC",
                            TranslationKeys::ACTION => LanguageManager::getString(match ($record["action"]) {
                                "transfer" => KnownMessages::AUDIT_ACTION_TRANSFER,
                                "add" => KnownMessages::AUDIT_ACTION_ADD,
                                "subtract" => KnownMessages::AUDIT_ACTION_SUBTRACT,
                                "set" => KnownMessages::AUDIT_ACTION_SET,
                                default => $record["action"],
                            }),
                            TranslationKeys::ACTOR => $record["actor_username"],
                            TranslationKeys::PLAYER => $target,
                            TranslationKeys::RECIPIENT => "",
                            TranslationKeys::AMOUNT => $this->getOwningPlugin()->getCurrency()->formatter->format($record["amount"], $record["decimals"]),
                            TranslationKeys::STATUS => LanguageManager::getString($record["status"] === "success" ? KnownMessages::AUDIT_STATUS_SUCCESS : KnownMessages::AUDIT_STATUS_FAILURE),
                        ]));
                    }
                    if ($hasMore) {
                        $sender->sendMessage(LanguageManager::getString(KnownMessages::AUDIT_MORE, [
                            TranslationKeys::PLAYER => $player,
                            TranslationKeys::PAGE => $page + 1,
                        ]));
                    }
                } catch (SQLException $exception) {
                    $sender->sendMessage(LanguageManager::getString(KnownMessages::ERROR_DATABASE));
                    $this->getOwningPlugin()->getLogger()->logException($exception);
                }
            },
        );
    }
}
