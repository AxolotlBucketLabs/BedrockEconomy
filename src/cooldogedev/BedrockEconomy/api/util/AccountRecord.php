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

namespace cooldogedev\BedrockEconomy\api\util;

use UnexpectedValueException;
use function ctype_digit;
use function is_array;
use function is_float;
use function is_int;
use function is_string;
use function number_format;
use function preg_match;
use function str_pad;

final class AccountRecord
{
    /** @return array{xuid: string, username: string, amount: int, decimals: int, position: int} */
    public static function normalize(mixed $record, ?int $defaultPosition = null): array
    {
        if (!is_array($record)) {
            throw new UnexpectedValueException("The database returned an invalid account row");
        }
        $xuid = $record["xuid"] ?? null;
        $username = $record["username"] ?? null;
        $amount = $record["amount"] ?? null;
        $position = $record["position"] ?? $defaultPosition;

        if (!is_string($xuid) || !is_string($username)) {
            throw new UnexpectedValueException("The database returned an invalid account identity");
        }
        if (!is_int($position) && !(is_string($position) && ctype_digit($position))) {
            throw new UnexpectedValueException("The database returned an invalid account position");
        }

        ["amount" => $whole, "decimals" => $fraction] = self::normalizeBalance($amount);
        return [
            "xuid" => $xuid,
            "username" => $username,
            "amount" => $whole,
            "decimals" => $fraction,
            "position" => (int)$position,
        ];
    }

    /**
     * @return list<array{xuid: string, username: string, amount: int, decimals: int, position: int}>
     */
    public static function normalizeList(mixed $records, ?int $firstPosition = null): array
    {
        if (!is_array($records)) {
            throw new UnexpectedValueException("The database returned an invalid account list");
        }

        $normalized = [];
        $index = 0;
        foreach ($records as $record) {
            $position = $firstPosition === null ? null : $firstPosition + $index;
            $normalized[] = self::normalize($record, $position);
            ++$index;
        }
        return $normalized;
    }

    /** @return array{amount: int, decimals: int} */
    public static function normalizeBalance(mixed $amount): array
    {
        if (is_int($amount)) {
            return ["amount" => $amount, "decimals" => 0];
        }

        if (is_float($amount)) {
            $amount = number_format($amount, 2, ".", "");
        }

        if (!is_string($amount) || preg_match('/^-?\d+(?:\.\d{1,2})?$/D', $amount) !== 1) {
            throw new UnexpectedValueException("The database returned an invalid balance");
        }

        $parts = explode(".", $amount, 2);
        $whole = (int)$parts[0];
        $fraction = (int)str_pad($parts[1] ?? "0", 2, "0");
        return ["amount" => $whole, "decimals" => $fraction];
    }
}
