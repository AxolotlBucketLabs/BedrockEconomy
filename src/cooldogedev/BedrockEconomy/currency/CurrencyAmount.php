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

namespace cooldogedev\BedrockEconomy\currency;

use cooldogedev\BedrockEconomy\database\constant\Limits;
use function ctype_digit;
use function preg_match;
use function sprintf;
use function strlen;
use function substr;
use function str_pad;
use function ltrim;

final class CurrencyAmount
{
    /**
     * @return array{amount: int, decimals: int}|"too-large"|null
     */
    public static function parse(string|int $input, bool $decimalsEnabled): array|string|null
    {
        $value = (string)$input;
        if (preg_match('/^(\d+)(?:\.(\d+))?$/D', $value, $matches) !== 1) {
            return null;
        }

        $fraction = $matches[2] ?? "";
        if ((!$decimalsEnabled && $fraction !== "") || strlen($fraction) > 2) {
            return null;
        }

        $wholeDigits = ltrim($matches[1], "0");
        $wholeDigits = $wholeDigits === "" ? "0" : $wholeDigits;
        $maximum = (string)Limits::INT63_MAX;
        if (strlen($wholeDigits) > strlen($maximum) || (strlen($wholeDigits) === strlen($maximum) && strcmp($wholeDigits, $maximum) > 0)) {
            return "too-large";
        }

        $amount = (int)$wholeDigits;
        $cents = $fraction === "" ? 0 : (int)str_pad($fraction, 2, "0");
        if ($amount === Limits::INT63_MAX && $cents > 0) {
            return "too-large";
        }

        return ["amount" => $amount, "decimals" => $cents];
    }

    public static function toDatabaseString(int $amount, int $decimals): string
    {
        if ($amount < 0 || $decimals < 0 || $decimals > 99) {
            throw new \InvalidArgumentException("Currency amounts must be non-negative and cents must be between 0 and 99");
        }

        return sprintf("%d.%02d", $amount, $decimals);
    }
}
