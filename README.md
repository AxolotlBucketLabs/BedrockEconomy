# BedrockEconomy

BedrockEconomy is an economy plugin for Axolotl-PM with asynchronous SQLite and MySQL storage, a balance API, and built-in ScoreHud tags.

[![CI](https://github.com/cooldogepm/BedrockEconomy/actions/workflows/build.yml/badge.svg?branch=pm5)](https://github.com/cooldogepm/BedrockEconomy/actions/workflows/build.yml)
[![Axolotl-PM 5.53.0](https://img.shields.io/badge/Axolotl--PM-5.53.0-2ea44f)](https://github.com/axolotl-pm/PocketMine-MP/releases/tag/5.53.0)
[![PHPStan max](https://img.shields.io/badge/PHPStan-max-2ea44f)](https://phpstan.org/)
[![DevTools latest](https://img.shields.io/badge/build-DevTools%20%40latest-6f42c1)](https://github.com/AxolotlBucketLabs/DevTools/releases/latest)
[![MIT License](https://img.shields.io/badge/license-MIT-blue)](LICENSE)

## Requirements

- Axolotl-PM. The project is checked against release 5.53.0.
- PHP 8.4 with the extensions required by Axolotl-PM, including `mysqli`, `sqlite3`, `igbinary`, and `yaml`.
- DevTools for building the plugin PHAR.

## Commands

| Command | Description | Permission |
| --- | --- | --- |
| `/balance [player]` | Show a balance | `bedrockeconomy.command.balance` |
| `/auditlog [player] [page]` | Show a player's economy audit log | `bedrockeconomy.command.auditlog` |
| `/pay <player> <amount>` | Send money to another player | `bedrockeconomy.command.pay` |
| `/rich [page]` | Show the balance leaderboard | `bedrockeconomy.command.rich` |
| `/addbalance <player> <amount>` | Add money to a player's balance | `bedrockeconomy.command.addbalance` |
| `/removebalance <player> <amount>` | Subtract money from a player's balance | `bedrockeconomy.command.removebalance` |
| `/setbalance <player> <amount>` | Set a player's balance | `bedrockeconomy.command.setbalance` |

The three balance administration commands are available to operators by default. Player commands are available to everyone by default. Amounts accept up to two fractional digits when `currency.decimals` is enabled.

`/auditlog` shows your own records by default. Viewing another player's records requires `bedrockeconomy.command.auditlog.other` (operator by default). Records include successful and failed economy transaction events, the action, actor, affected accounts, amount, and UTC timestamp. Calls through the public API without an actor identity are marked as `API`.

## Configuration

The plugin saves its configuration to `plugin_data/BedrockEconomy/config.yml`. It supports SQLite and MySQL. SQLite is selected by default.

```yaml
currency:
  name: United States Dollar
  code: USD
  symbol: $
  formatter: compact
  default:
    amount: 0
    decimals: 0
  decimals: false

database:
  provider: sqlite
  threads: 1
  sqlite:
    path: players.db
```

Set `database.provider` to `mysql` and fill in `database.mysql` to use MySQL. `cache.invalidation` controls periodic cache refreshes. Set it to `0` to disable refreshes. Upgrading the config version preserves the existing settings.

## ScoreHud

ScoreHud support is built into BedrockEconomy. Install ScoreHud to use these player tags:

| Tag | Value |
| --- | --- |
| `{bedrockeconomy.balance}` | Formatted balance |
| `{bedrockeconomy.amount}` | Whole amount |
| `{bedrockeconomy.decimals}` | Fractional cents, from `0` to `99` |
| `{bedrockeconomy.position}` | Balance leaderboard position |

The balance tags update after successful economy transactions.

## API

The asynchronous API separates the whole amount from cents. For example, `amount: 1` and `decimals: 5` represent `1.05`.

```php
use cooldogedev\BedrockEconomy\api\BedrockEconomyAPI;
use SOFe\AwaitGenerator\Await;

Await::f2c(function () use ($xuid, $username): Generator {
    $balance = yield from BedrockEconomyAPI::ASYNC()->get($xuid, $username);
    echo $balance["amount"] . "." . str_pad((string)$balance["decimals"], 2, "0", STR_PAD_LEFT);
});
```

Use `BedrockEconomyAPI::CLOSURE()` when a callback-based API fits better. Database failures and missing accounts are reported through the API's exception and callback types.

The `add`, `subtract`, and `set` methods accept an optional final actor argument with `xuid` and `username` fields. Supply it when an API caller should appear by name in the audit log. Omitting it records the actor as `API`. The `pay` command records the paying player as the actor.

## Languages

The plugin includes `de-CH`, `en-US`, `es-ES`, `fr-FR`, `id-ID`, `ja-JP`, `ko-KR`, `pt-BR`, `ru-RU`, `tr-TR`, `uk-UA`, `vi-VN`, `zh-CN`, and `zh-TW`. Set `language` in `config.yml` to one of these codes.

## Build and validate

`devtools.yml` lists the required virions. DevTools expects their roots in a flat local directory. For this workspace, prepare that directory and then build and inspect the PHAR:

```powershell
New-Item -ItemType Directory -Force .devtools-virions | Out-Null
Copy-Item -Recurse -Force ..\..\virions\Commando .devtools-virions\Commando
Copy-Item -Recurse -Force ..\..\virions\BedrockEconomyLibSQL .devtools-virions\libSQL
Copy-Item -Recurse -Force ..\..\virions\await-generator\await-generator .devtools-virions\await-generator
php -d phar.readonly=0 ..\DevTools\bin\devtools.php build --project=. --type=plugin --virions=.devtools-virions --out=build --overwrite
php ..\DevTools\bin\devtools.php inspect --project=. --artifact=build\BedrockEconomy.phar
```

The project uses PHPStan level `max`. Its commands are exercised with BedrockEngineeringSuite during local validation.

## License

BedrockEconomy is released under the [MIT License](LICENSE). Bundled virions retain their own license notices.
