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

namespace cooldogedev\BedrockEconomy\language;

use cooldogedev\BedrockEconomy\BedrockEconomy;
use pocketmine\utils\TextFormat;
use RuntimeException;
use function array_replace_recursive;
use function file_get_contents;
use function is_array;
use function is_string;
use function str_replace;

final class LanguageManager
{
    private const DEFAULT_LANGUAGE = "en-US";
    private const SUPPORTED_LANGUAGES = [
        "de-CH",
        "en-US",
        "es-ES",
        "fr-FR",
        "id-ID",
        "ja-JP",
        "ko-KR",
        "pt-BR",
        "ru-RU",
        "tr-TR",
        "uk-UA",
        "vi-VN",
        "zh-CN",
        "zh-TW",
    ];

    private static string $language;
    /** @var array<string, mixed> */
    private static array $translations;

    public static function init(BedrockEconomy $plugin, ?string $language): void
    {
        $languagesFolder = $plugin->getDataFolder() . "languages";
        @mkdir($languagesFolder);

        foreach (LanguageManager::SUPPORTED_LANGUAGES as $languageCode) {
            $plugin->saveResource("languages" . DIRECTORY_SEPARATOR . $languageCode . ".yml");
        }

        if (!$language || !in_array($language, LanguageManager::SUPPORTED_LANGUAGES)) {
            $language = LanguageManager::DEFAULT_LANGUAGE;
        }

        LanguageManager::$language = $language;
        $embeddedContent = file_get_contents($plugin->getResourcePath("languages" . DIRECTORY_SEPARATOR . $language . ".yml"));
        if (!is_string($embeddedContent)) {
            throw new RuntimeException("Could not read embedded language file for " . $language);
        }
        $embeddedTranslations = yaml_parse($embeddedContent);
        $userTranslations = yaml_parse_file(
            $languagesFolder . DIRECTORY_SEPARATOR . $language . ".yml"
        );
        if (!is_array($embeddedTranslations) || !is_array($userTranslations)) {
            throw new RuntimeException("Could not load language file for " . $language);
        }
        $translations = array_replace_recursive($embeddedTranslations, $userTranslations);
        $normalizedTranslations = [];
        foreach ($translations as $key => $value) {
            if (is_string($key)) {
                $normalizedTranslations[$key] = $value;
            }
        }
        LanguageManager::$translations = $normalizedTranslations;
    }

    /** @param array<string, string|int|float> $variables */
    public static function getString(string $translation, array $variables = []): string
    {
        $value = LanguageManager::$translations[$translation] ?? null;
        if (!is_string($value)) {
            return "Translation not found: " . $translation;
        }
        return TextFormat::colorize(LanguageManager::translate($value, $variables));
    }

    /** @return array<string, mixed> */
    public static function getArray(string $translation): array
    {
        $value = LanguageManager::$translations[$translation] ?? null;
        if (!is_array($value)) {
            return [];
        }
        $result = [];
        foreach ($value as $key => $entry) {
            if (is_string($key)) {
                $result[$key] = $entry;
            }
        }
        return $result;
    }

    public static function getLanguage(): string
    {
        return LanguageManager::$language;
    }

    /** @param array<string, string|int|float> $variables */
    private static function translate(string $translation, array $variables = []): string
    {
        $search = [];
        $replace = [];
        foreach ($variables as $key => $value) {
            $search[] = $key;
            $replace[] = (string)$value;
        }
        return str_replace($search, $replace, $translation);
    }
}
