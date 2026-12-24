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
 * FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT.
 *
 * @auto-license
 */

declare(strict_types=1);

namespace cooldogedev\BedrockEconomy;

use cooldogedev\BedrockEconomy\database\cache\CacheEntry;
use cooldogedev\BedrockEconomy\database\cache\GlobalCache;
use cooldogedev\BedrockEconomy\database\transaction\TransferTransaction;
use cooldogedev\BedrockEconomy\database\transaction\UpdateTransaction;
use cooldogedev\BedrockEconomy\event\transaction\TransactionSuccessEvent;
use Ifera\ScoreHud\event\PlayerTagsUpdateEvent;
use Ifera\ScoreHud\event\TagsResolveEvent;
use Ifera\ScoreHud\scoreboard\ScoreTag;
use pocketmine\event\Listener;
use pocketmine\player\Player;

final class ScoreHudIntegration implements Listener
{
    public function __construct(private readonly BedrockEconomy $plugin) {}

    public function onTagsResolve(TagsResolveEvent $event): void
    {
        $entry = GlobalCache::ONLINE()->get($event->getPlayer()->getName());
        if ($entry === null) {
            return;
        }

        foreach ($this->createTags($entry) as $tag) {
            if ($tag->getName() === $event->getTag()->getName()) {
                $event->getTag()->setValue($tag->getValue());
                return;
            }
        }
    }

    public function onTransactionSuccess(TransactionSuccessEvent $event): void
    {
        $usernames = match (true) {
            $event->transaction instanceof TransferTransaction => [
                $event->transaction->source["username"],
                $event->transaction->target["username"],
            ],
            $event->transaction instanceof UpdateTransaction => [$event->transaction->username],
            default => [],
        };

        foreach ($usernames as $username) {
            $player = $this->plugin->getServer()->getPlayerExact($username);
            $entry = GlobalCache::ONLINE()->get($username);
            if ($player === null || $entry === null) {
                continue;
            }

            (new PlayerTagsUpdateEvent($player, $this->createTags($entry)))->call();
        }
    }

    /** @return list<ScoreTag> */
    private function createTags(CacheEntry $entry): array
    {
        return [
            new ScoreTag("bedrockeconomy.amount", (string)$entry->amount),
            new ScoreTag("bedrockeconomy.decimals", (string)$entry->decimals),
            new ScoreTag("bedrockeconomy.position", (string)$entry->position),
            new ScoreTag("bedrockeconomy.balance", $this->plugin->getCurrency()->formatter->format($entry->amount, $entry->decimals)),
        ];
    }
}
