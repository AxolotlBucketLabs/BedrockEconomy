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

namespace cooldogedev\BedrockEconomy\command\argument;

use CortexPE\Commando\args\RawStringArgument;
use pocketmine\command\CommandSender;
use pocketmine\network\mcpe\protocol\AvailableCommandsPacket;
use function preg_match;

final class AmountArgument extends RawStringArgument
{
    public function __construct(string $name, private readonly bool $decimalsEnabled)
    {
        parent::__construct($name);
    }

    public function getNetworkType(): int
    {
        return $this->decimalsEnabled ? AvailableCommandsPacket::ARG_TYPE_FLOAT : AvailableCommandsPacket::ARG_TYPE_INT;
    }

    public function getTypeName(): string
    {
        return $this->decimalsEnabled ? "amount" : "int";
    }

    public function canParse(string $testString, CommandSender $sender): bool
    {
        return (bool)preg_match($this->decimalsEnabled ? '/^-?\d+(?:\.\d+)?$/D' : '/^-?\d+$/D', $testString);
    }
}
