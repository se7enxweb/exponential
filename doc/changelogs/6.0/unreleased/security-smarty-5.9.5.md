## 2026-12-20: Smarty 5.9.5 or later is required, for four Smarty security advisories

### Security

- Updated: `composer.json` and `composer.json.dist` require `smarty/smarty` `^5.9.5` instead of `^5`. Smarty 5.0 to 5.9.4 is affected by GHSA-9cmp-frq8-fff8 (PHP code injection through `$smarty.const[...]`, up to 5.9.4), GHSA-4qj8-vmh5-pr46 (cache poisoning to code execution through `{nocache}`, up to 5.9.3), GHSA-2475-g8g6-26jq (PHP tag bypass through `{strip}`, up to 5.9.2) and GHSA-gf35-x225-r8rq (security sandbox escape, before 5.9.2). Smarty 5.9.5 fixes all four. An installation updated with Composer picks up 5.9.5 with the next `composer update smarty/smarty`; `composer audit` lists the advisories while an older Smarty is installed.
