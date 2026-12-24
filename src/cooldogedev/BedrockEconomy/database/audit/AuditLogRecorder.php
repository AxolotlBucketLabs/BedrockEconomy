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

namespace cooldogedev\BedrockEconomy\database\audit;

use cooldogedev\BedrockEconomy\BedrockEconomy;
use cooldogedev\BedrockEconomy\database\constant\UpdateMode;
use cooldogedev\BedrockEconomy\database\transaction\BaseTransaction;
use cooldogedev\BedrockEconomy\database\transaction\TransferTransaction;
use cooldogedev\BedrockEconomy\database\transaction\UpdateTransaction;
use cooldogedev\libSQL\exception\SQLException;
use LogicException;

final class AuditLogRecorder
{
    public static function record(BedrockEconomy $plugin, BaseTransaction $transaction, string $status): void
    {
        if (!AuditLogManager::isReady()) {
            return;
        }

        if ($transaction instanceof TransferTransaction) {
            $action = "transfer";
            $actor = $transaction->source;
            $target = $transaction->source;
            $recipient = $transaction->target;
        } elseif ($transaction instanceof UpdateTransaction) {
            $action = match ($transaction->mode) {
                UpdateMode::ADD => "add",
                UpdateMode::SUBTRACT => "subtract",
                UpdateMode::SET => "set",
                default => throw new LogicException("Invalid update mode " . $transaction->mode),
            };
            $actor = $transaction->actor ?? ["xuid" => "", "username" => "API"];
            $target = ["xuid" => $transaction->xuid, "username" => $transaction->username];
            $recipient = ["xuid" => "", "username" => ""];
        } else {
            return;
        }

        AuditLogManager::INSERT(
            action: $action,
            status: $status,
            actorXuid: $actor["xuid"],
            actorUsername: $actor["username"],
            targetXuid: $target["xuid"],
            targetUsername: $target["username"],
            recipientXuid: $recipient["xuid"],
            recipientUsername: $recipient["username"],
            amount: $transaction->amount,
            decimals: $transaction->decimals,
            createdAt: time(),
        )->execute(
            onFail: static function (SQLException $exception) use ($plugin): void {
                $plugin->getLogger()->warning("Failed to write an economy audit record: " . $exception->getMessage());
            },
        );
    }
}
