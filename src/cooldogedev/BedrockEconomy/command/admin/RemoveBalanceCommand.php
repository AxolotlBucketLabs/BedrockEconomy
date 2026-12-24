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

namespace cooldogedev\BedrockEconomy\command\admin;

use cooldogedev\BedrockEconomy\command\EconomyCommand;
use cooldogedev\BedrockEconomy\api\BedrockEconomyAPI;
use cooldogedev\BedrockEconomy\command\argument\AmountArgument;
use cooldogedev\BedrockEconomy\command\constant\PermissionList;
use cooldogedev\BedrockEconomy\currency\CurrencyFormatter;
use cooldogedev\BedrockEconomy\currency\CurrencyAmount;
use cooldogedev\BedrockEconomy\database\exception\InsufficientFundsException;
use cooldogedev\BedrockEconomy\database\exception\RecordNotFoundException;
use cooldogedev\BedrockEconomy\language\KnownMessages;
use cooldogedev\BedrockEconomy\language\LanguageManager;
use cooldogedev\BedrockEconomy\language\TranslationKeys;
use cooldogedev\libSQL\exception\SQLException;
use CortexPE\Commando\args\RawStringArgument;
use Generator;
use pocketmine\command\CommandSender;
use SOFe\AwaitGenerator\Await;

final class RemoveBalanceCommand extends EconomyCommand
{
    private const ARGUMENT_PLAYER = "player";
    private const ARGUMENT_AMOUNT = "amount";

    protected function prepare(): void
    {
        $this->setPermission(PermissionList::COMMAND_REMOVE_BALANCE_PERMISSION);

        $this->registerArgument(0, new RawStringArgument(RemoveBalanceCommand::ARGUMENT_PLAYER));

        if ($this->getOwningPlugin()->getCurrency()->decimals) {
            $this->registerArgument(1, new AmountArgument(RemoveBalanceCommand::ARGUMENT_AMOUNT, true));
        } else {
            $this->registerArgument(1, new AmountArgument(RemoveBalanceCommand::ARGUMENT_AMOUNT, false));
        }
    }

    /** @param array{player: string, amount: string} $args */
    public function onRun(CommandSender $sender, string $aliasUsed, array $args): void
    {
        if (!$this->getOwningPlugin()->isReady()) {
            return;
        }

        $player = $args[RemoveBalanceCommand::ARGUMENT_PLAYER];
        $amountInput = $args[RemoveBalanceCommand::ARGUMENT_AMOUNT];

        $playerExact = $this->getOwningPlugin()->getServer()->getPlayerExact($player);

        if ($playerExact !== null) {
            $player = $playerExact->getName();
        }

        if (str_starts_with($amountInput, "-")) {
            $sender->sendMessage(LanguageManager::getString(KnownMessages::ERROR_AMOUNT_SMALL));
            return;
        }

        $parsedAmount = CurrencyAmount::parse($amountInput, $this->getOwningPlugin()->getCurrency()->decimals);
        if ($parsedAmount === "too-large") {
            $sender->sendMessage(LanguageManager::getString(KnownMessages::ERROR_AMOUNT_LARGE));
            return;
        }
        if ($parsedAmount === null) {
            $sender->sendMessage(LanguageManager::getString(KnownMessages::ERROR_AMOUNT_INVALID));
            return;
        }
        ["amount" => $balance, "decimals" => $decimals] = $parsedAmount;
        if ($balance === 0 && $decimals === 0) {
            $sender->sendMessage(LanguageManager::getString(KnownMessages::ERROR_AMOUNT_SMALL));
            return;
        }

        Await::f2c(
            function () use ($sender, $player, $balance, $decimals): Generator {
                try {
                    yield from BedrockEconomyAPI::ASYNC()->subtract($player, $player, $balance, $decimals, ["xuid" => "", "username" => $sender->getName()]);
                    $sender->sendMessage(LanguageManager::getString(KnownMessages::BALANCE_REMOVE, [
                        TranslationKeys::PLAYER => $player,
                        TranslationKeys::AMOUNT => $this->getOwningPlugin()->getCurrency()->formatter->format($balance, $decimals),
                    ]));
                } catch (RecordNotFoundException) {
                    $sender->sendMessage(LanguageManager::getString(KnownMessages::ERROR_ACCOUNT_NONEXISTENT));
                } catch (InsufficientFundsException) {
                    $sender->sendMessage(LanguageManager::getString(KnownMessages::ERROR_ACCOUNT_INSUFFICIENT));
                } catch (SQLException $exception) {
                    $sender->sendMessage(LanguageManager::getString(KnownMessages::ERROR_DATABASE));
                    $this->getOwningPlugin()->getLogger()->logException($exception);
                }
            }
        );
    }
}
