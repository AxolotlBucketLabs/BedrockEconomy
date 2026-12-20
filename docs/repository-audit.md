# BedrockEconomy repository audit

Reviewed on 2026-12-20 against `cooldogepm/BedrockEconomy` branch `pm5` at `d2413682c965c02e6980e6e285004aa3a5f62743`. The local checkout is branch `main`, based on `505587411bccfa233ba847c009a9355a1291c5aa`. This audit did not change GitHub issues or pull requests.

The GitHub snapshot contained 105 issues: 9 open and 96 closed. It contained 33 pull requests: 5 open, 23 merged, and 5 closed without merge.

## Open issues

| Issue | Review and local disposition |
| --- | --- |
| [#146](https://github.com/cooldogepm/BedrockEconomy/issues/146) | The join crash calls `SimpleCommandMap::getCommand()` with an integer from Commando's old command-data iteration. Local Commando commit `fb981850203314ad36861ef690a8b7060572778d` switches to Axolotl-PM packet events and resolves commands by their string names. The later local commit `2805b27f6f9ec7f850b5b5ecf4b571c931b8766c` handles associative packet target arrays. BedrockEconomy now requires Commando `^3.3.2`. BES did not reproduce the crash on Axolotl-PM 5.53.0. |
| [#145](https://github.com/cooldogepm/BedrockEconomy/issues/145) | This contains the same Commando stack trace as #146. It is covered by the same local dependency changes. |
| [#142](https://github.com/cooldogepm/BedrockEconomy/issues/142) | The attached 5.37.1 crash log also contains the same Commando integer-key failure. The current build and Golem simulation use Axolotl-PM 5.53.0. The exact old server revision was not run. |
| [#137](https://github.com/cooldogepm/BedrockEconomy/issues/137) | The report concerns MySQL account creation on Pterodactyl but has no text log or reproducible configuration. The local libSQL checkout includes MySQL parameter-binding fixes. Runtime MySQL validation was unavailable because no MySQL server was listening on port 3306, so this report remains unverified. |
| [#135](https://github.com/cooldogepm/BedrockEconomy/issues/135) | The report does not identify which of ScoreHud's four tags fail. On the final PHAR, BES observed `PlayerTagsUpdateEvent` and the scoreboard balance changed after `/setbalance`, `/addbalance`, and `/removebalance`. The reported failure did not reproduce in those scenarios. |
| [#133](https://github.com/cooldogepm/BedrockEconomy/issues/133) | The crash is caused by the old MySQL config key `schema`. Local startup migrates it to `database` and saves the corrected config. MySQL runtime was unavailable, so only the migration path and source were checked. |
| [#132](https://github.com/cooldogepm/BedrockEconomy/issues/132) | Non-Xbox account support remains unimplemented. The current account model uses XUIDs. Safe support needs an identity and migration design because usernames can be renamed or reused and unauthenticated accounts can impersonate one another. This is a product-level change. |
| [#88](https://github.com/cooldogepm/BedrockEconomy/issues/88) | Currency exchange remains unimplemented. The project supports one configured currency and has no exchange-rate, rounding, fee, or conversion policy. Adding it without those decisions would create ambiguous balance behavior. |
| [#75](https://github.com/cooldogepm/BedrockEconomy/issues/75) | The legacy `getPlayerBalance` API remains available and deprecated because current plugin code and existing consumers may rely on it. New code should use the asynchronous or callback APIs and check operation results. |

## Closed issues

The IDs below cover all 96 closed issues in the snapshot. Reports were checked against the current source, dependency changes, and the final runtime scenarios. No issue was reopened or changed on GitHub.

| Area | Reviewed issues | Disposition |
| --- | --- | --- |
| Runtime and compatibility | [#141](https://github.com/cooldogepm/BedrockEconomy/issues/141), [#124](https://github.com/cooldogepm/BedrockEconomy/issues/124), [#119](https://github.com/cooldogepm/BedrockEconomy/issues/119), [#117](https://github.com/cooldogepm/BedrockEconomy/issues/117), [#116](https://github.com/cooldogepm/BedrockEconomy/issues/116), [#110](https://github.com/cooldogepm/BedrockEconomy/issues/110), [#108](https://github.com/cooldogepm/BedrockEconomy/issues/108), [#105](https://github.com/cooldogepm/BedrockEconomy/issues/105), [#100](https://github.com/cooldogepm/BedrockEconomy/issues/100), [#98](https://github.com/cooldogepm/BedrockEconomy/issues/98), [#97](https://github.com/cooldogepm/BedrockEconomy/issues/97), [#96](https://github.com/cooldogepm/BedrockEconomy/issues/96), [#93](https://github.com/cooldogepm/BedrockEconomy/issues/93), [#91](https://github.com/cooldogepm/BedrockEconomy/issues/91), [#90](https://github.com/cooldogepm/BedrockEconomy/issues/90), [#87](https://github.com/cooldogepm/BedrockEconomy/issues/87), [#86](https://github.com/cooldogepm/BedrockEconomy/issues/86), [#82](https://github.com/cooldogepm/BedrockEconomy/issues/82), [#79](https://github.com/cooldogepm/BedrockEconomy/issues/79), [#64](https://github.com/cooldogepm/BedrockEconomy/issues/64), [#55](https://github.com/cooldogepm/BedrockEconomy/issues/55), [#26](https://github.com/cooldogepm/BedrockEconomy/issues/26), [#24](https://github.com/cooldogepm/BedrockEconomy/issues/24), [#9](https://github.com/cooldogepm/BedrockEconomy/issues/9), [#7](https://github.com/cooldogepm/BedrockEconomy/issues/7), [#4](https://github.com/cooldogepm/BedrockEconomy/issues/4), [#1](https://github.com/cooldogepm/BedrockEconomy/issues/1) | These are older compatibility, startup, or crash reports. The current code builds for Axolotl-PM 5.53.0. The Commando join crash is addressed in the local virion. No separate current reproduction was supplied for the remaining closed reports. |
| Transactions, databases, and API | [#125](https://github.com/cooldogepm/BedrockEconomy/issues/125), [#120](https://github.com/cooldogepm/BedrockEconomy/issues/120), [#114](https://github.com/cooldogepm/BedrockEconomy/issues/114), [#113](https://github.com/cooldogepm/BedrockEconomy/issues/113), [#74](https://github.com/cooldogepm/BedrockEconomy/issues/74), [#83](https://github.com/cooldogepm/BedrockEconomy/issues/83), [#81](https://github.com/cooldogepm/BedrockEconomy/issues/81), [#111](https://github.com/cooldogepm/BedrockEconomy/issues/111), [#101](https://github.com/cooldogepm/BedrockEconomy/issues/101), [#95](https://github.com/cooldogepm/BedrockEconomy/issues/95), [#85](https://github.com/cooldogepm/BedrockEconomy/issues/85), [#6](https://github.com/cooldogepm/BedrockEconomy/issues/6), [#5](https://github.com/cooldogepm/BedrockEconomy/issues/5), [#103](https://github.com/cooldogepm/BedrockEconomy/issues/103), [#102](https://github.com/cooldogepm/BedrockEconomy/issues/102), [#123](https://github.com/cooldogepm/BedrockEconomy/issues/123), [#115](https://github.com/cooldogepm/BedrockEconomy/issues/115), [#15](https://github.com/cooldogepm/BedrockEconomy/issues/15), [#40](https://github.com/cooldogepm/BedrockEconomy/issues/40), [#41](https://github.com/cooldogepm/BedrockEconomy/issues/41), [#43](https://github.com/cooldogepm/BedrockEconomy/issues/43) | Decimal subtraction and the insufficient-funds guard were checked in source and through BES. Offline transfers also passed. The API continues to use integer amounts plus decimals rather than floats. The historical MySQL report #43 could not be exercised at runtime in this environment. |
| ScoreHud | [#128](https://github.com/cooldogepm/BedrockEconomy/issues/128), [#99](https://github.com/cooldogepm/BedrockEconomy/issues/99), [#72](https://github.com/cooldogepm/BedrockEconomy/issues/72), [#70](https://github.com/cooldogepm/BedrockEconomy/issues/70), [#69](https://github.com/cooldogepm/BedrockEconomy/issues/69), [#68](https://github.com/cooldogepm/BedrockEconomy/issues/68), [#67](https://github.com/cooldogepm/BedrockEconomy/issues/67), [#54](https://github.com/cooldogepm/BedrockEconomy/issues/54), [#36](https://github.com/cooldogepm/BedrockEconomy/issues/36) | The built-in integration is present. BES verified scoreboard updates after balance changes with ScoreHud 8.0.3. |
| Localization, configuration, and docs | [#126](https://github.com/cooldogepm/BedrockEconomy/issues/126), [#106](https://github.com/cooldogepm/BedrockEconomy/issues/106), [#92](https://github.com/cooldogepm/BedrockEconomy/issues/92), [#66](https://github.com/cooldogepm/BedrockEconomy/issues/66), [#65](https://github.com/cooldogepm/BedrockEconomy/issues/65), [#62](https://github.com/cooldogepm/BedrockEconomy/issues/62), [#39](https://github.com/cooldogepm/BedrockEconomy/issues/39), [#13](https://github.com/cooldogepm/BedrockEconomy/issues/13), [#12](https://github.com/cooldogepm/BedrockEconomy/issues/12), [#11](https://github.com/cooldogepm/BedrockEconomy/issues/11), [#10](https://github.com/cooldogepm/BedrockEconomy/issues/10), [#2](https://github.com/cooldogepm/BedrockEconomy/issues/2), [#118](https://github.com/cooldogepm/BedrockEconomy/issues/118) | The plugin keeps 14 locales. Locale loading now merges embedded defaults into older saved files so added messages and commands remain available after upgrades. |
| Features and proposals | [#89](https://github.com/cooldogepm/BedrockEconomy/issues/89), [#80](https://github.com/cooldogepm/BedrockEconomy/issues/80), [#78](https://github.com/cooldogepm/BedrockEconomy/issues/78), [#76](https://github.com/cooldogepm/BedrockEconomy/issues/76), [#73](https://github.com/cooldogepm/BedrockEconomy/issues/73), [#58](https://github.com/cooldogepm/BedrockEconomy/issues/58), [#53](https://github.com/cooldogepm/BedrockEconomy/issues/53), [#51](https://github.com/cooldogepm/BedrockEconomy/issues/51), [#50](https://github.com/cooldogepm/BedrockEconomy/issues/50), [#46](https://github.com/cooldogepm/BedrockEconomy/issues/46), [#38](https://github.com/cooldogepm/BedrockEconomy/issues/38), [#35](https://github.com/cooldogepm/BedrockEconomy/issues/35), [#19](https://github.com/cooldogepm/BedrockEconomy/issues/19), [#18](https://github.com/cooldogepm/BedrockEconomy/issues/18), [#17](https://github.com/cooldogepm/BedrockEconomy/issues/17), [#16](https://github.com/cooldogepm/BedrockEconomy/issues/16), [#14](https://github.com/cooldogepm/BedrockEconomy/issues/14) | #89 is addressed by the new actor-aware audit log. The cache, leaderboard, and transaction events are already present. Multi-currency, multi-world balances, per-player language selection, and form or floating-text interfaces remain separate product features. |
| Invalid, duplicate, or incomplete reports | [#134](https://github.com/cooldogepm/BedrockEconomy/issues/134), [#131](https://github.com/cooldogepm/BedrockEconomy/issues/131), [#130](https://github.com/cooldogepm/BedrockEconomy/issues/130), [#127](https://github.com/cooldogepm/BedrockEconomy/issues/127), [#122](https://github.com/cooldogepm/BedrockEconomy/issues/122), [#52](https://github.com/cooldogepm/BedrockEconomy/issues/52), [#33](https://github.com/cooldogepm/BedrockEconomy/issues/33), [#32](https://github.com/cooldogepm/BedrockEconomy/issues/32), [#34](https://github.com/cooldogepm/BedrockEconomy/issues/34) | These reports are empty, duplicates, questions, or lack a reproducible code defect. No additional code change was justified. |

## Pull requests

| Pull request | State | Review and disposition |
| --- | --- | --- |
| [#144](https://github.com/cooldogepm/BedrockEconomy/pull/144) | Open | Replaced Pharynx and Ubuntu 20.04 with an Ubuntu 24.04 DevTools `@latest` workflow that runs PHPStan `max` and uploads the PHAR. |
| [#143](https://github.com/cooldogepm/BedrockEconomy/pull/143) | Open | Its PM API 5.36 floor is superseded by the local 5.53.0 target and manifest. |
| [#140](https://github.com/cooldogepm/BedrockEconomy/pull/140) | Open | Russian and Ukrainian are present in the 14 locale set. |
| [#139](https://github.com/cooldogepm/BedrockEconomy/pull/139) | Open | Correct MySQL binding is in the local libSQL history, including commit `b8c8947`. MySQL runtime testing remains unavailable. |
| [#138](https://github.com/cooldogepm/BedrockEconomy/pull/138) | Open | Turkish is already present in the 14 locale set. |
| [#136](https://github.com/cooldogepm/BedrockEconomy/pull/136) | Merged | Vietnamese localization is present. |
| [#112](https://github.com/cooldogepm/BedrockEconomy/pull/112) | Closed unmerged | The current command base implements Commando's permission method. No patch from this PR is needed. |
| [#109](https://github.com/cooldogepm/BedrockEconomy/pull/109) | Merged | The v4 architecture is the current baseline. |
| [#107](https://github.com/cooldogepm/BedrockEconomy/pull/107) | Merged | Virion v3 is used by the current local build. |
| [#94](https://github.com/cooldogepm/BedrockEconomy/pull/94) | Merged | Turkish localization is present. |
| [#84](https://github.com/cooldogepm/BedrockEconomy/pull/84) | Merged | Chinese error translation is present. |
| [#77](https://github.com/cooldogepm/BedrockEconomy/pull/77) | Merged | French localization is present. |
| [#71](https://github.com/cooldogepm/BedrockEconomy/pull/71) | Merged | Vietnamese updates are present. |
| [#63](https://github.com/cooldogepm/BedrockEconomy/pull/63) | Merged | The Spanish revision is present. |
| [#60](https://github.com/cooldogepm/BedrockEconomy/pull/60) | Closed unmerged | Superseded by the merged Spanish updates. |
| [#59](https://github.com/cooldogepm/BedrockEconomy/pull/59) | Merged | Spanish localization is present. |
| [#57](https://github.com/cooldogepm/BedrockEconomy/pull/57) | Merged | Russian localization is present. |
| [#56](https://github.com/cooldogepm/BedrockEconomy/pull/56) | Closed unmerged | Superseded by the merged Russian translation. |
| [#49](https://github.com/cooldogepm/BedrockEconomy/pull/49) | Merged | Language configuration is present. |
| [#48](https://github.com/cooldogepm/BedrockEconomy/pull/48) | Merged | Japanese localization is present. |
| [#47](https://github.com/cooldogepm/BedrockEconomy/pull/47) | Merged | Swiss German localization is present. |
| [#45](https://github.com/cooldogepm/BedrockEconomy/pull/45) | Merged | Indonesian localization is present. |
| [#44](https://github.com/cooldogepm/BedrockEconomy/pull/44) | Closed unmerged | Superseded by the merged Swiss German translation. |
| [#42](https://github.com/cooldogepm/BedrockEconomy/pull/42) | Merged | Its README meme is not relevant to the current operator documentation. |
| [#37](https://github.com/cooldogepm/BedrockEconomy/pull/37) | Merged | Translation corrections are present in the current locales. |
| [#31](https://github.com/cooldogepm/BedrockEconomy/pull/31) | Merged | Vietnamese updates are present. |
| [#30](https://github.com/cooldogepm/BedrockEconomy/pull/30) | Merged | The updated Chinese translation is present. |
| [#29](https://github.com/cooldogepm/BedrockEconomy/pull/29) | Closed unmerged | The proposed revert did not merge. Chinese locales remain present. |
| [#28](https://github.com/cooldogepm/BedrockEconomy/pull/28) | Merged | Chinese localization is present. |
| [#27](https://github.com/cooldogepm/BedrockEconomy/pull/27) | Merged | Vietnamese localization is present. |
| [#20](https://github.com/cooldogepm/BedrockEconomy/pull/20) | Merged | German localization is present. |
| [#8](https://github.com/cooldogepm/BedrockEconomy/pull/8) | Merged | The old workflow disabled PHPStan and syntax checks. The new DevTools workflow runs PHPStan `max` and validates the build. |
| [#3](https://github.com/cooldogepm/BedrockEconomy/pull/3) | Merged | The class import correction is in the current baseline. |

## Local implementation and verification

- The audit log stores successful and failed transfer, add, subtract, and set transaction events. It records the actor, affected account, amount, and UTC timestamp. Public API calls without an actor are marked `API`. It does not record commands rejected before a transaction event is created, and it does not store a failure reason.
- `/auditlog [player] [page]` shows 10 records per page. Other-player lookup requires `bedrockeconomy.command.auditlog.other`, which defaults to operators. The log currently has no retention limit.
- Existing locale files receive missing embedded defaults. This restores new command definitions on servers that already have saved language files.
- The current DevTools release is 4.2.0 at commit `b5331500e965ece802a81a066045340b625ac41b`. The Axolotl-PM latest release checked for this audit is 5.53.0.
- The local virions are Commando `3.3.2` at `fb981850203314ad36861ef690a8b7060572778d` plus `2805b27f6f9ec7f850b5b5ecf4b571c931b8766c`, AxolotlBucketLabs/await-generator `3.6.4` at `4835afeda894ff9b0d8147f18740c46f49dbd639`, and libSQL `0.2.11` at `b2c5b8737a1944acd0be17c56e88c1f29c75ebb9`. These dependency commits are local and not yet available from GitHub. The DevTools workflow pins them, so the hosted workflow cannot resolve them until those dependency commits are pushed.
- The repository retains its MIT license. Bundled dependencies retain their own license notices.

PHPStan `max` passed with no errors. All 86 PHP source files passed `php -l`. All 17 plugin manifest, workflow, and locale YAML files parsed. The 14 locales passed key and placeholder parity checks. The new command strings were reviewed in context in every locale. The DevTools 4.2.0 build and PHAR inspection passed with no diagnostics.

The new locale strings were written without machine translation. No independent native-speaker review was available.

BES exercised all seven commands with success, permission denial, missing or invalid arguments, and observable results where applicable. It also exercised an offline transfer, an insufficient-funds failure, audit-log pagination, and ScoreHud updates. The plugin has no forms. Golem simulation does not test a real Xbox login or client network handshake. MySQL runtime behavior remains unverified because no local server was available.

## Local commits

- `e62693b` preserves embedded locale defaults for existing saved language files.
- `497a63a` adds actor-aware economy audit records and the `/auditlog` command.
- `875cde1` migrates the build workflow to DevTools `@latest` and PHPStan `max`.
