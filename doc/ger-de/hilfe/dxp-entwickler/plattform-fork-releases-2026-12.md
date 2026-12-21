---
title: "Die Releases der Plattform-Forks vom 15. bis 20. Dezember 2026"
audience: dxp-developer, developer
category: dxp-development
order: 9
summary: Jedes Release der se7enxweb-Forks von Plattformpaketen und Bibliotheken vom 15. bis 20. Dezember 2026 (230 Releases), nach Plattformgeneration: die Linie Exponential 6 (DXP v3.0, Nexus 6), die Fork-Linien Ibexa 4.x und 5.x, die Generationen eZ Platform 2.5 und 3.x und die Bibliotheks-Forks.
keywords: Forks, se7enxweb, Plattformpakete, Releases, Dezember 2026, Linie Exponential 6, Ibexa 4.x, Ibexa 5.x, eZ Platform 2.5, eZ Platform 3.x, Bibliotheks-Forks, replace
type: help
---
# Die Releases der Plattform-Forks vom 15. bis 20. Dezember 2026

Diese Seite richtet sich an Entwickler, die wissen müssen, welches Release eines Forks ihre Plattformlinie nutzt.
Vom 15. bis 20. Dezember 2026 hat 7x die Forks der Plattformpakete für jede Plattformgeneration veröffentlicht,
sodass jede Linie von Exponential Platform DXP, Nexus und Legacy nur 7x-Pakete installiert. Jeder Fork ersetzt
sein Upstream-Paket in seiner eigenen Version
([Die se7enxweb-Forks und `replace`](die-se7enxweb-forks-und-replace.md)). Die Linien, die diese Forks bilden,
stehen unter [Die DXP-Linien auf 7x-Paketen](dxp-linien-auf-7x-paketen.md).

## Bibliotheks-Forks (PHP 8.6/8.7, Sicherheit)

| Paket | Release | Datum | Hinweise |
|---|---|---|---|
| `se7enxweb/friendsofsymfony-jsrouting-bundle` | [v1.6.6](https://github.com/se7enxweb/FOSJsRoutingBundle/releases/tag/v1.6.6) | 2026-12-20 | installable again on 7x Synergy 3.4 |
| `se7enxweb/graphql-php` | [v0.13.13](https://github.com/se7enxweb/graphql-php/releases/tag/v0.13.13) | 2026-12-18 | denial-of-service fixes, named se7enxweb/graphql-php |
| `se7enxweb/graphql-php` | [v0.13.14](https://github.com/se7enxweb/graphql-php/releases/tag/v0.13.14) | 2026-12-20 | also replaces ibexa/graphql-php |
| `se7enxweb/graphql-php` | [v14.11.12](https://github.com/se7enxweb/graphql-php/releases/tag/v14.11.12) | 2026-12-19 | the 14.x line with the December 2026 denial-of-service fixes |
| `se7enxweb/htmlpurifier` | [v4.19.2](https://github.com/se7enxweb/htmlpurifier/releases/tag/v4.19.2) | 2026-12-19 | PHP 8.6 and 8.7 |
| `se7enxweb/jms-translation-bundle` | [v2.6.2.1](https://github.com/se7enxweb/JMSTranslationBundle/releases/tag/v2.6.2.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/jwt` | [4.3.1](https://github.com/se7enxweb/jwt/releases/tag/4.3.1) | 2026-12-18 | security fixes of lcobucci/jwt 5.6.1/5.6.2 for PHP 7.4 to 8.5 |
| `se7enxweb/polyfill-php82` | [v1.0.3.1](https://github.com/se7enxweb/polyfill-php82/releases/tag/v1.0.3.1) | 2026-12-19 | 7x 4.6 line on 7x packages |
| `se7enxweb/psr-http-message-bridge` | [v1.2.1](https://github.com/se7enxweb/psr-http-message-bridge/releases/tag/v1.2.1) | 2026-12-20 |  |
| `se7enxweb/psr-http-message-bridge` | [v2.3.2](https://github.com/se7enxweb/psr-http-message-bridge/releases/tag/v2.3.2) | 2026-12-18 | fixes CVE-2026-149647 and CVE-2026-149648 on the 2.3 line |
| `se7enxweb/query-translator` | [1.1.0.1](https://github.com/se7enxweb/query-translator/releases/tag/1.1.0.1) | 2026-12-20 |  |
| `se7enxweb/recaptcha` | [v1.4.19](https://github.com/se7enxweb/recaptcha/releases/tag/v1.4.19) | 2026-12-18 | the reCAPTCHA script always loads over https |
| `se7enxweb/twig` | [v3.11.6](https://github.com/se7enxweb/Twig/releases/tag/v3.11.6) | 2026-12-18 | PHP 8.5 and 8.6 compatibility |
| `se7enxweb/twig` | [v3.19.3](https://github.com/se7enxweb/Twig/releases/tag/v3.19.3) | 2026-12-18 | PHP 8.5 and 8.6 compatibility |
| `se7enxweb/twig` | [v2.16.7](https://github.com/se7enxweb/Twig/releases/tag/v2.16.7) | 2026-12-21 | die Korrekturen von Twig 3.32.1 (CVE-2026-156285 bis CVE-2026-156288) |
| `se7enxweb/twig` | [v3.11.7](https://github.com/se7enxweb/Twig/releases/tag/v3.11.7) | 2026-12-21 | die Korrekturen von Twig 3.32.1 (CVE-2026-156285 bis CVE-2026-156288) |
| `se7enxweb/twig` | [v3.19.4](https://github.com/se7enxweb/Twig/releases/tag/v3.19.4) | 2026-12-21 | die Korrekturen von Twig 3.32.1 (CVE-2026-156285 bis CVE-2026-156288) |

## Plattform-Forks: die Linie Exponential 6 (DXP v3.0 / Nexus 6)

| Paket | Release | Datum | Hinweise |
|---|---|---|---|
| `se7enxweb/admin-ui` | [v6.0.0.1](https://github.com/se7enxweb/admin-ui/releases/tag/v6.0.0.1) | 2026-12-19 |  |
| `se7enxweb/admin-ui-assets` | [v6.0.0.1](https://github.com/se7enxweb/admin-ui-assets/releases/tag/v6.0.0.1) | 2026-12-19 |  |
| `se7enxweb/birthday-bundle` | [5.0.0](https://github.com/se7enxweb/NetgenBirthdayBundle/releases/tag/5.0.0) | 2026-12-19 | Exponential 6 line |
| `se7enxweb/content-forms` | [v6.0.0.1](https://github.com/se7enxweb/content-forms/releases/tag/v6.0.0.1) | 2026-12-19 |  |
| `se7enxweb/content-type-list-bundle` | [5.0.0](https://github.com/se7enxweb/NetgenContentTypeListBundle/releases/tag/5.0.0) | 2026-12-19 | Exponential 6 line |
| `se7enxweb/core-persistence` | [v6.0.0.1](https://github.com/se7enxweb/core-persistence/releases/tag/v6.0.0.1) | 2026-12-19 |  |
| `se7enxweb/core-search` | [v6.0.0.1](https://github.com/se7enxweb/core-search/releases/tag/v6.0.0.1) | 2026-12-19 |  |
| `se7enxweb/cron` | [v6.0.0.1](https://github.com/se7enxweb/cron/releases/tag/v6.0.0.1) | 2026-12-19 |  |
| `se7enxweb/design-engine` | [v6.0.0.1](https://github.com/se7enxweb/design-engine/releases/tag/v6.0.0.1) | 2026-12-19 |  |
| `se7enxweb/design-system-twig` | [v6.0.0.1](https://github.com/se7enxweb/design-system-twig/releases/tag/v6.0.0.1) | 2026-12-19 |  |
| `se7enxweb/doctrine-migrations` | [v6.0.0.1](https://github.com/se7enxweb/doctrine-migrations/releases/tag/v6.0.0.1) | 2026-12-19 |  |
| `se7enxweb/doctrine-schema` | [v6.0.0.1](https://github.com/se7enxweb/doctrine-schema/releases/tag/v6.0.0.1) | 2026-12-19 |  |
| `se7enxweb/enhanced-selection-bundle` | [7.0.0](https://github.com/se7enxweb/NetgenEnhancedSelectionBundle/releases/tag/7.0.0) | 2026-12-19 | Exponential 6 line |
| `se7enxweb/ez-core-extra-bundle` | [v6.0.0](https://github.com/se7enxweb/EzCoreExtraBundle/releases/tag/v6.0.0) | 2026-12-19 | Exponential 6 line |
| `se7enxweb/ezplatform-xmltext-fieldtype` | [v6.0.0](https://github.com/se7enxweb/ezplatform-xmltext-fieldtype/releases/tag/v6.0.0) | 2026-12-19 | Exponential 6 line |
| `se7enxweb/ezplatformsearch` | [2.0.0](https://github.com/se7enxweb/ezplatformsearch/releases/tag/2.0.0) | 2026-12-20 | the 2.x line for the Exponential Platform 6.x stack |
| `se7enxweb/fieldtype-matrix` | [v6.0.0.1](https://github.com/se7enxweb/fieldtype-matrix/releases/tag/v6.0.0.1) | 2026-12-19 |  |
| `se7enxweb/fieldtype-query` | [v6.0.0.1](https://github.com/se7enxweb/fieldtype-query/releases/tag/v6.0.0.1) | 2026-12-19 |  |
| `se7enxweb/fieldtype-richtext` | [v6.0.0.1](https://github.com/se7enxweb/fieldtype-richtext/releases/tag/v6.0.0.1) | 2026-12-19 |  |
| `se7enxweb/graphql` | [v6.0.0.1](https://github.com/se7enxweb/graphql/releases/tag/v6.0.0.1) | 2026-12-19 |  |
| `se7enxweb/hideuntildate` | [v1.0.1](https://github.com/se7enxweb/hideuntildate/releases/tag/v1.0.1) | 2026-12-19 | Exponential 6 line |
| `se7enxweb/http-cache` | [v6.0.0.1](https://github.com/se7enxweb/http-cache/releases/tag/v6.0.0.1) | 2026-12-19 |  |
| `se7enxweb/i18n` | [v6.0.0.1](https://github.com/se7enxweb/i18n/releases/tag/v6.0.0.1) | 2026-12-19 |  |
| `se7enxweb/ibexa-admin-ui-extra` | [3.0.0](https://github.com/se7enxweb/ibexa-admin-ui-extra/releases/tag/3.0.0) | 2026-12-19 | Exponential 6 line |
| `se7enxweb/ibexa-fieldtype-enhanced-link` | [3.0.0](https://github.com/se7enxweb/ibexa-fieldtype-enhanced-link/releases/tag/3.0.0) | 2026-12-19 | Exponential 6 line |
| `se7enxweb/ibexa-forms-bundle` | [6.0.0](https://github.com/se7enxweb/ibexa-forms-bundle/releases/tag/6.0.0) | 2026-12-19 | Exponential 6 line |
| `se7enxweb/ibexa-migration-bundle2` | [4.0.0](https://github.com/se7enxweb/ibexa-migration-bundle/releases/tag/4.0.0) | 2026-12-19 | Exponential 6 line |
| `se7enxweb/ibexa-scheduled-visibility` | [3.0.0](https://github.com/se7enxweb/ibexa-scheduled-visibility/releases/tag/3.0.0) | 2026-12-19 | Exponential 6 line |
| `se7enxweb/ibexa-search-extra` | [5.0.0](https://github.com/se7enxweb/ibexa-search-extra/releases/tag/5.0.0) | 2026-12-19 | Exponential 6 line |
| `se7enxweb/ibexa-site-api` | [8.0.0](https://github.com/se7enxweb/ibexa-site-api/releases/tag/8.0.0) | 2026-12-19 | Exponential 6 line |
| `se7enxweb/information-collection-bundle` | [v5.0.0](https://github.com/se7enxweb/NetgenInformationCollectionBundle/releases/tag/v5.0.0) | 2026-12-19 | Exponential 6 line |
| `se7enxweb/messenger` | [v6.0.0.1](https://github.com/se7enxweb/messenger/releases/tag/v6.0.0.1) | 2026-12-19 |  |
| `se7enxweb/notifications` | [v6.0.0.1](https://github.com/se7enxweb/notifications/releases/tag/v6.0.0.1) | 2026-12-19 |  |
| `se7enxweb/open-graph-bundle` | [5.0.0](https://github.com/se7enxweb/NetgenOpenGraphBundle/releases/tag/5.0.0) | 2026-12-19 | Exponential 6 line |
| `se7enxweb/post-install` | [v6.0.0.1](https://github.com/se7enxweb/post-install/releases/tag/v6.0.0.1) | 2026-12-19 |  |
| `se7enxweb/post-install` | [v6.0.0.2](https://github.com/se7enxweb/post-install/releases/tag/v6.0.0.2) | 2026-12-19 |  |
| `se7enxweb/post-install` | [v6.0.0.3](https://github.com/se7enxweb/post-install/releases/tag/v6.0.0.3) | 2026-12-19 | replaced names read as strings |
| `se7enxweb/rest` | [v6.0.0.1](https://github.com/se7enxweb/rest/releases/tag/v6.0.0.1) | 2026-12-19 |  |
| `se7enxweb/richtext-datatype-bundle` | [v6.0.0](https://github.com/se7enxweb/NetgenRichTextDataTypeBundle/releases/tag/v6.0.0) | 2026-12-19 | Exponential 6 line |
| `se7enxweb/search` | [v6.0.0.1](https://github.com/se7enxweb/search/releases/tag/v6.0.0.1) | 2026-12-19 |  |
| `se7enxweb/site-bundle` | [v6.0.0](https://github.com/se7enxweb/site-bundle/releases/tag/v6.0.0) | 2026-12-19 | Exponential 6 line |
| `se7enxweb/site-installer-bundle` | [5.0.0](https://github.com/se7enxweb/site-installer-bundle/releases/tag/5.0.0) | 2026-12-19 | Exponential 6 line |
| `se7enxweb/siteaccess-routes-bundle` | [5.0.0](https://github.com/se7enxweb/NetgenSiteAccessRoutesBundle/releases/tag/5.0.0) | 2026-12-19 | Exponential 6 line |
| `se7enxweb/solr` | [v6.0.0.1](https://github.com/se7enxweb/solr/releases/tag/v6.0.0.1) | 2026-12-19 |  |
| `se7enxweb/standard-design` | [v6.0.0.1](https://github.com/se7enxweb/standard-design/releases/tag/v6.0.0.1) | 2026-12-19 |  |
| `se7enxweb/system-info` | [v6.0.0.1](https://github.com/se7enxweb/system-info/releases/tag/v6.0.0.1) | 2026-12-19 |  |
| `se7enxweb/tagsbundle` | [v7.0.0](https://github.com/se7enxweb/TagsBundle/releases/tag/v7.0.0) | 2026-12-19 | Exponential 6 line |
| `se7enxweb/toolbar` | [3.0.0](https://github.com/se7enxweb/netgen-toolbar/releases/tag/3.0.0) | 2026-12-19 | Exponential 6 line |
| `se7enxweb/translations` | [v6.0.0.1](https://github.com/se7enxweb/translations/releases/tag/v6.0.0.1) | 2026-12-19 |  |
| `se7enxweb/twig-components` | [v6.0.0.1](https://github.com/se7enxweb/twig-components/releases/tag/v6.0.0.1) | 2026-12-19 |  |
| `se7enxweb/user` | [v6.0.0.1](https://github.com/se7enxweb/user/releases/tag/v6.0.0.1) | 2026-12-19 |  |

## Plattform-Forks: die Fork-Linie Ibexa 4.x (DXP 4.6 / Nexus 1.2)

| Paket | Release | Datum | Hinweise |
|---|---|---|---|
| `se7enxweb/admin-ui` | [v4.6.33.1](https://github.com/se7enxweb/admin-ui/releases/tag/v4.6.33.1) | 2026-12-19 | 7x 4.6 line on 7x packages |
| `se7enxweb/admin-ui-assets` | [v4.6.33.1](https://github.com/se7enxweb/admin-ui-assets/releases/tag/v4.6.33.1) | 2026-12-19 | 7x 4.6 line on 7x packages |
| `se7enxweb/behat` | [v4.6.33.1](https://github.com/se7enxweb/behat/releases/tag/v4.6.33.1) | 2026-12-19 | 7x 4.6 line on 7x packages |
| `se7enxweb/birthday-bundle` | [3.0.2.1](https://github.com/se7enxweb/NetgenBirthdayBundle/releases/tag/3.0.2.1) | 2026-12-20 | the Ibexa 4.x line as se7enxweb/birthday-bundle |
| `se7enxweb/content-forms` | [v4.6.33.1](https://github.com/se7enxweb/content-forms/releases/tag/v4.6.33.1) | 2026-12-19 | 7x 4.6 line on 7x packages |
| `se7enxweb/content-type-list-bundle` | [3.0.2.1](https://github.com/se7enxweb/NetgenContentTypeListBundle/releases/tag/3.0.2.1) | 2026-12-20 | the Ibexa 4.x line as se7enxweb/content-type-list-bundle |
| `se7enxweb/core-persistence` | [v4.6.33.1](https://github.com/se7enxweb/core-persistence/releases/tag/v4.6.33.1) | 2026-12-19 | 7x 4.6 line on 7x packages |
| `se7enxweb/core-search` | [v4.6.33.1](https://github.com/se7enxweb/core-search/releases/tag/v4.6.33.1) | 2026-12-19 | 7x 4.6 line on 7x packages |
| `se7enxweb/cron` | [v4.6.33.1](https://github.com/se7enxweb/cron/releases/tag/v4.6.33.1) | 2026-12-19 | 7x 4.6 line on 7x packages |
| `se7enxweb/design-engine` | [v4.6.33.1](https://github.com/se7enxweb/design-engine/releases/tag/v4.6.33.1) | 2026-12-19 | 7x 4.6 line on 7x packages |
| `se7enxweb/doctrine-migrations` | [v4.6.33.1](https://github.com/se7enxweb/doctrine-migrations/releases/tag/v4.6.33.1) | 2026-12-19 | 7x 4.6 line on 7x packages |
| `se7enxweb/doctrine-schema` | [v4.6.33.1](https://github.com/se7enxweb/doctrine-schema/releases/tag/v4.6.33.1) | 2026-12-19 | 7x 4.6 line on 7x packages |
| `se7enxweb/enhanced-selection-bundle` | [5.3.3.1](https://github.com/se7enxweb/NetgenEnhancedSelectionBundle/releases/tag/5.3.3.1) | 2026-12-20 | the Ibexa 4.x line as se7enxweb/enhanced-selection-bundle |
| `se7enxweb/ezplatform-xmltext-fieldtype` | [v4.0.0](https://github.com/se7enxweb/ezplatform-xmltext-fieldtype/releases/tag/v4.0.0) | 2026-12-20 | XmlText field type for Exponential Platform 4.6 |
| `se7enxweb/fieldtype-matrix` | [v4.6.33.1](https://github.com/se7enxweb/fieldtype-matrix/releases/tag/v4.6.33.1) | 2026-12-19 | 7x 4.6 line on 7x packages |
| `se7enxweb/fieldtype-query` | [v4.6.33.1](https://github.com/se7enxweb/fieldtype-query/releases/tag/v4.6.33.1) | 2026-12-19 | 7x 4.6 line on 7x packages |
| `se7enxweb/fieldtype-richtext` | [v4.6.33.1](https://github.com/se7enxweb/fieldtype-richtext/releases/tag/v4.6.33.1) | 2026-12-19 | 7x 4.6 line on 7x packages |
| `se7enxweb/graphql` | [v4.6.33.1](https://github.com/se7enxweb/graphql/releases/tag/v4.6.33.1) | 2026-12-19 | 7x 4.6 line on 7x packages |
| `se7enxweb/http-cache` | [v4.6.33.1](https://github.com/se7enxweb/http-cache/releases/tag/v4.6.33.1) | 2026-12-19 | 7x 4.6 line on 7x packages |
| `se7enxweb/i18n` | [v4.6.33.1](https://github.com/se7enxweb/i18n/releases/tag/v4.6.33.1) | 2026-12-19 | 7x 4.6 line on 7x packages |
| `se7enxweb/ibexa-admin-ui-extra` | [1.6.0.1](https://github.com/se7enxweb/ibexa-admin-ui-extra/releases/tag/1.6.0.1) | 2026-12-20 | the Ibexa 4.x line as se7enxweb/ibexa-admin-ui-extra |
| `se7enxweb/ibexa-fieldtype-enhanced-link` | [1.2.0.1](https://github.com/se7enxweb/ibexa-fieldtype-enhanced-link/releases/tag/1.2.0.1) | 2026-12-20 | the Ibexa 4.x line as se7enxweb/ibexa-fieldtype-enhanced-link |
| `se7enxweb/ibexa-forms-bundle` | [4.0.1.1](https://github.com/se7enxweb/ibexa-forms-bundle/releases/tag/4.0.1.1) | 2026-12-20 | the Ibexa 4.x line as se7enxweb/ibexa-forms-bundle |
| `se7enxweb/ibexa-scheduled-visibility` | [1.0.2.1](https://github.com/se7enxweb/ibexa-scheduled-visibility/releases/tag/1.0.2.1) | 2026-12-20 | the Ibexa 4.x line as se7enxweb/ibexa-scheduled-visibility |
| `se7enxweb/ibexa-site-api` | [6.3.2.1](https://github.com/se7enxweb/ibexa-site-api/releases/tag/6.3.2.1) | 2026-12-20 | the Ibexa 4.x line as se7enxweb/ibexa-site-api |
| `se7enxweb/ibexa-xmltext-fieldtype` | [3.0.0.1](https://github.com/se7enxweb/ibexa-xmltext-fieldtype/releases/tag/3.0.0.1) | 2026-12-20 | the Ibexa 4.x line as se7enxweb/ibexa-xmltext-fieldtype |
| `se7enxweb/metadata-bundle` | [v4.0.1](https://github.com/se7enxweb/metadata-bundle/releases/tag/v4.0.1) | 2026-12-20 | the Ibexa 4.x line as se7enxweb/metadata-bundle |
| `se7enxweb/notifications` | [v4.6.33.1](https://github.com/se7enxweb/notifications/releases/tag/v4.6.33.1) | 2026-12-19 | 7x 4.6 line on 7x packages |
| `se7enxweb/open-graph-bundle` | [3.0.1.1](https://github.com/se7enxweb/NetgenOpenGraphBundle/releases/tag/3.0.1.1) | 2026-12-20 | the Ibexa 4.x line as se7enxweb/open-graph-bundle |
| `se7enxweb/open-graph-bundle` | [3.1.2.1](https://github.com/se7enxweb/NetgenOpenGraphBundle/releases/tag/3.1.2.1) | 2026-12-20 | the Ibexa 4.x line as se7enxweb/open-graph-bundle |
| `se7enxweb/phpstan` | [v4.6.33.1](https://github.com/se7enxweb/phpstan/releases/tag/v4.6.33.1) | 2026-12-19 | 7x 4.6 line on 7x packages |
| `se7enxweb/post-install` | [v4.6.33.1](https://github.com/se7enxweb/post-install/releases/tag/v4.6.33.1) | 2026-12-19 | 7x 4.6 line on 7x packages |
| `se7enxweb/rector` | [v4.6.33.1](https://github.com/se7enxweb/rector/releases/tag/v4.6.33.1) | 2026-12-19 | 7x 4.6 line on 7x packages |
| `se7enxweb/rest` | [v4.6.33.1](https://github.com/se7enxweb/rest/releases/tag/v4.6.33.1) | 2026-12-19 | 7x 4.6 line on 7x packages |
| `se7enxweb/search` | [v4.6.33.1](https://github.com/se7enxweb/search/releases/tag/v4.6.33.1) | 2026-12-19 | 7x 4.6 line on 7x packages |
| `se7enxweb/site-bundle` | [v3.3.8](https://github.com/se7enxweb/site-bundle/releases/tag/v3.3.8) | 2026-12-20 | the git profiler works without a .git directory; 7x Exponential Platform 4.6 packages |
| `se7enxweb/site-bundle` | [v3.3.9](https://github.com/se7enxweb/site-bundle/releases/tag/v3.3.9) | 2026-12-20 | requires the 7x forks of the Netgen bundles |
| `se7enxweb/site-installer-bundle` | [3.1.2.1](https://github.com/se7enxweb/site-installer-bundle/releases/tag/3.1.2.1) | 2026-12-20 | the Ibexa 4.x line as se7enxweb/site-installer-bundle |
| `se7enxweb/site-installer-bundle` | [3.1.2.2](https://github.com/se7enxweb/site-installer-bundle/releases/tag/3.1.2.2) | 2026-12-20 |  |
| `se7enxweb/siteaccess-routes-bundle` | [3.0.0.1](https://github.com/se7enxweb/NetgenSiteAccessRoutesBundle/releases/tag/3.0.0.1) | 2026-12-20 | the Ibexa 4.x line as se7enxweb/siteaccess-routes-bundle |
| `se7enxweb/solr` | [v4.6.33.1](https://github.com/se7enxweb/solr/releases/tag/v4.6.33.1) | 2026-12-19 | 7x 4.6 line on 7x packages |
| `se7enxweb/standard-design` | [v4.6.33.1](https://github.com/se7enxweb/standard-design/releases/tag/v4.6.33.1) | 2026-12-19 | 7x 4.6 line on 7x packages |
| `se7enxweb/system-info` | [v4.6.33.1](https://github.com/se7enxweb/system-info/releases/tag/v4.6.33.1) | 2026-12-19 | 7x 4.6 line on 7x packages |
| `se7enxweb/templated-uri-bundle` | [v3.3.2.3](https://github.com/se7enxweb/templated-uri-bundle/releases/tag/v3.3.2.3) | 2026-12-19 | 7x 4.6 line on 7x packages |
| `se7enxweb/templated-uri-router` | [v3.3.0.1](https://github.com/se7enxweb/templated-uri-router/releases/tag/v3.3.0.1) | 2026-12-19 | 7x 4.6 line on 7x packages |
| `se7enxweb/test-core` | [v4.6.33.1](https://github.com/se7enxweb/test-core/releases/tag/v4.6.33.1) | 2026-12-19 | 7x 4.6 line on 7x packages |
| `se7enxweb/test-rest` | [v4.6.33.1](https://github.com/se7enxweb/test-rest/releases/tag/v4.6.33.1) | 2026-12-19 | 7x 4.6 line on 7x packages |
| `se7enxweb/toolbar` | [1.1.0.1](https://github.com/se7enxweb/netgen-toolbar/releases/tag/1.1.0.1) | 2026-12-20 | the Ibexa 4.x line as se7enxweb/toolbar |
| `se7enxweb/twig-components` | [v4.6.33.1](https://github.com/se7enxweb/twig-components/releases/tag/v4.6.33.1) | 2026-12-19 | 7x 4.6 line on 7x packages |
| `se7enxweb/user` | [v4.6.33.1](https://github.com/se7enxweb/user/releases/tag/v4.6.33.1) | 2026-12-19 | 7x 4.6 line on 7x packages |

## Plattform-Forks: die Fork-Linie Ibexa 5.x (DXP 5.x / Nexus 1.3)

| Paket | Release | Datum | Hinweise |
|---|---|---|---|
| `se7enxweb/admin-ui` | [v5.0.11.1](https://github.com/se7enxweb/admin-ui/releases/tag/v5.0.11.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/admin-ui-assets` | [v5.0.11.1](https://github.com/se7enxweb/admin-ui-assets/releases/tag/v5.0.11.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/admin-ui-assets` | [v5.0.11.2](https://github.com/se7enxweb/admin-ui-assets/releases/tag/v5.0.11.2) | 2026-12-20 | the built vendor assets |
| `se7enxweb/behat` | [v5.0.11.1](https://github.com/se7enxweb/behat/releases/tag/v5.0.11.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/birthday-bundle` | [4.0.0.1](https://github.com/se7enxweb/NetgenBirthdayBundle/releases/tag/4.0.0.1) | 2026-12-20 | the Ibexa 5.x line as se7enxweb/birthday-bundle |
| `se7enxweb/code-style` | [v2.3.1.1](https://github.com/se7enxweb/code-style/releases/tag/v2.3.1.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/content-forms` | [v5.0.11.1](https://github.com/se7enxweb/content-forms/releases/tag/v5.0.11.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/content-type-list-bundle` | [4.0.0.1](https://github.com/se7enxweb/NetgenContentTypeListBundle/releases/tag/4.0.0.1) | 2026-12-20 | the Ibexa 5.x line as se7enxweb/content-type-list-bundle |
| `se7enxweb/core-persistence` | [v5.0.11.1](https://github.com/se7enxweb/core-persistence/releases/tag/v5.0.11.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/core-search` | [v5.0.11.1](https://github.com/se7enxweb/core-search/releases/tag/v5.0.11.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/cron` | [v5.0.11.1](https://github.com/se7enxweb/cron/releases/tag/v5.0.11.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/design-engine` | [v5.0.11.1](https://github.com/se7enxweb/design-engine/releases/tag/v5.0.11.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/doctrine-migrations` | [v5.0.11.1](https://github.com/se7enxweb/doctrine-migrations/releases/tag/v5.0.11.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/doctrine-schema` | [v5.0.11.1](https://github.com/se7enxweb/doctrine-schema/releases/tag/v5.0.11.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/enhanced-selection-bundle` | [6.0.1.1](https://github.com/se7enxweb/NetgenEnhancedSelectionBundle/releases/tag/6.0.1.1) | 2026-12-20 | the Ibexa 5.x line as se7enxweb/enhanced-selection-bundle |
| `se7enxweb/fieldtype-matrix` | [v5.0.11.1](https://github.com/se7enxweb/fieldtype-matrix/releases/tag/v5.0.11.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/fieldtype-query` | [v5.0.11.1](https://github.com/se7enxweb/fieldtype-query/releases/tag/v5.0.11.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/fieldtype-richtext` | [v5.0.11.1](https://github.com/se7enxweb/fieldtype-richtext/releases/tag/v5.0.11.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/graphql` | [v5.0.11.1](https://github.com/se7enxweb/graphql/releases/tag/v5.0.11.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/http-cache` | [v5.0.11.1](https://github.com/se7enxweb/http-cache/releases/tag/v5.0.11.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/i18n` | [v5.0.11.1](https://github.com/se7enxweb/i18n/releases/tag/v5.0.11.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/ibexa-admin-ui-extra` | [2.0.1.1](https://github.com/se7enxweb/ibexa-admin-ui-extra/releases/tag/2.0.1.1) | 2026-12-20 | the Ibexa 5.x line as se7enxweb/ibexa-admin-ui-extra |
| `se7enxweb/ibexa-fieldtype-enhanced-link` | [2.0.0.1](https://github.com/se7enxweb/ibexa-fieldtype-enhanced-link/releases/tag/2.0.0.1) | 2026-12-20 | the Ibexa 5.x line as se7enxweb/ibexa-fieldtype-enhanced-link |
| `se7enxweb/ibexa-forms-bundle` | [5.0.1.1](https://github.com/se7enxweb/ibexa-forms-bundle/releases/tag/5.0.1.1) | 2026-12-20 | the Ibexa 5.x line as se7enxweb/ibexa-forms-bundle |
| `se7enxweb/ibexa-scheduled-visibility` | [2.0.2.1](https://github.com/se7enxweb/ibexa-scheduled-visibility/releases/tag/2.0.2.1) | 2026-12-20 | the Ibexa 5.x line as se7enxweb/ibexa-scheduled-visibility |
| `se7enxweb/ibexa-search-extra` | [4.0.1.1](https://github.com/se7enxweb/ibexa-search-extra/releases/tag/4.0.1.1) | 2026-12-20 | the Ibexa 5.x line as se7enxweb/ibexa-search-extra |
| `se7enxweb/ibexa-site-api` | [7.0.4.1](https://github.com/se7enxweb/ibexa-site-api/releases/tag/7.0.4.1) | 2026-12-20 | the Ibexa 5.x line as se7enxweb/ibexa-site-api |
| `se7enxweb/information-collection-bundle` | [4.0.0.1](https://github.com/se7enxweb/NetgenInformationCollectionBundle/releases/tag/4.0.0.1) | 2026-12-20 | the Ibexa 5.x line as se7enxweb/information-collection-bundle |
| `se7enxweb/messenger` | [v5.0.11.1](https://github.com/se7enxweb/messenger/releases/tag/v5.0.11.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/notifications` | [v5.0.11.1](https://github.com/se7enxweb/notifications/releases/tag/v5.0.11.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/open-graph-bundle` | [4.0.1.1](https://github.com/se7enxweb/NetgenOpenGraphBundle/releases/tag/4.0.1.1) | 2026-12-20 | the Ibexa 5.x line as se7enxweb/open-graph-bundle |
| `se7enxweb/phpstan` | [v5.0.11.1](https://github.com/se7enxweb/phpstan/releases/tag/v5.0.11.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/post-install` | [v5.0.11.1](https://github.com/se7enxweb/post-install/releases/tag/v5.0.11.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/rector` | [v5.0.11.1](https://github.com/se7enxweb/rector/releases/tag/v5.0.11.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/rest` | [v5.0.11.0](https://github.com/se7enxweb/rest/releases/tag/v5.0.11.0) | 2026-12-18 |  |
| `se7enxweb/rest` | [v5.0.11.1](https://github.com/se7enxweb/rest/releases/tag/v5.0.11.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/search` | [v5.0.11.1](https://github.com/se7enxweb/search/releases/tag/v5.0.11.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/site-bundle` | [v5.0.6](https://github.com/se7enxweb/site-bundle/releases/tag/v5.0.6) | 2026-12-19 | works with the current Platform core and Exponential Layouts 2.0 |
| `se7enxweb/site-bundle` | [v5.0.7](https://github.com/se7enxweb/site-bundle/releases/tag/v5.0.7) | 2026-12-19 | the git profiler works without a .git directory |
| `se7enxweb/site-bundle` | [v5.0.8](https://github.com/se7enxweb/site-bundle/releases/tag/v5.0.8) | 2026-12-20 | requires the 7x forks of the Netgen bundles |
| `se7enxweb/site-bundle` | [v5.1.0](https://github.com/se7enxweb/site-bundle/releases/tag/v5.1.0) | 2026-12-18 | merged with netgen/site-bundle 4.0.2, PHP 8.4+ |
| `se7enxweb/site-bundle` | [v5.1.1](https://github.com/se7enxweb/site-bundle/releases/tag/v5.1.1) | 2026-12-19 | the git profiler works without a .git directory |
| `se7enxweb/site-bundle` | [v5.1.2](https://github.com/se7enxweb/site-bundle/releases/tag/v5.1.2) | 2026-12-20 | requires the 7x forks of the Netgen bundles |
| `se7enxweb/site-installer-bundle` | [4.0.0.1](https://github.com/se7enxweb/site-installer-bundle/releases/tag/4.0.0.1) | 2026-12-20 | the Ibexa 5.x line as se7enxweb/site-installer-bundle |
| `se7enxweb/site-installer-bundle` | [4.0.0.2](https://github.com/se7enxweb/site-installer-bundle/releases/tag/4.0.0.2) | 2026-12-20 |  |
| `se7enxweb/siteaccess-routes-bundle` | [4.0.0.1](https://github.com/se7enxweb/NetgenSiteAccessRoutesBundle/releases/tag/4.0.0.1) | 2026-12-20 | the Ibexa 5.x line as se7enxweb/siteaccess-routes-bundle |
| `se7enxweb/solr` | [v5.0.11.1](https://github.com/se7enxweb/solr/releases/tag/v5.0.11.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/standard-design` | [v5.0.11.1](https://github.com/se7enxweb/standard-design/releases/tag/v5.0.11.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/system-info` | [v5.0.11.1](https://github.com/se7enxweb/system-info/releases/tag/v5.0.11.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/templated-uri-bundle` | [v4.0.1.1](https://github.com/se7enxweb/templated-uri-bundle/releases/tag/v4.0.1.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/templated-uri-router` | [v5.0.0.1](https://github.com/se7enxweb/templated-uri-router/releases/tag/v5.0.0.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/test-core` | [v5.0.11.1](https://github.com/se7enxweb/test-core/releases/tag/v5.0.11.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/test-rest` | [v5.0.11.1](https://github.com/se7enxweb/test-rest/releases/tag/v5.0.11.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/toolbar` | [2.0.1.1](https://github.com/se7enxweb/netgen-toolbar/releases/tag/2.0.1.1) | 2026-12-20 | the Ibexa 5.x line as se7enxweb/toolbar |
| `se7enxweb/twig-components` | [v5.0.11.1](https://github.com/se7enxweb/twig-components/releases/tag/v5.0.11.1) | 2026-12-19 | 7x 5.x line on 7x packages |
| `se7enxweb/user` | [v5.0.11.1](https://github.com/se7enxweb/user/releases/tag/v5.0.11.1) | 2026-12-19 | 7x 5.x line on 7x packages |

## Plattform-Forks: die Generation eZ Platform 2.5 (DXP 2.5 / Nexus 1.0)

| Paket | Release | Datum | Hinweise |
|---|---|---|---|
| `se7enxweb/admin-ui-bundle` | [v2.9.25](https://github.com/se7enxweb/NetgenAdminUIBundle/releases/tag/v2.9.25) | 2026-12-20 |  |
| `se7enxweb/behat-screenshot-image-driver-cloudinary` | [v1.1.5.1](https://github.com/se7enxweb/behat-screenshot-image-driver-cloudinary/releases/tag/v1.1.5.1) | 2026-12-20 |  |
| `se7enxweb/behatbundle` | [v7.0.13.1](https://github.com/se7enxweb/BehatBundle/releases/tag/v7.0.13.1) | 2026-12-20 |  |
| `se7enxweb/behatbundle` | [v7.0.13.2](https://github.com/se7enxweb/BehatBundle/releases/tag/v7.0.13.2) | 2026-12-20 |  |
| `se7enxweb/birthday-bundle` | [1.3.1.1](https://github.com/se7enxweb/NetgenBirthdayBundle/releases/tag/1.3.1.1) | 2026-12-20 | the eZ Platform 1.x/2.x line as se7enxweb/birthday-bundle |
| `se7enxweb/cjw-exponential-platform-nexus` | [1.0.0.17](https://github.com/se7enxweb/cjw-exponential-platform-nexus/releases/tag/1.0.0.17) | 2026-12-20 | installs with security blocking on |
| `se7enxweb/content-type-list-bundle` | [1.3.1.1](https://github.com/se7enxweb/NetgenContentTypeListBundle/releases/tag/1.3.1.1) | 2026-12-20 | the eZ Platform 1.x/2.x line as se7enxweb/content-type-list-bundle |
| `se7enxweb/cron-cron` | [1.4.3](https://github.com/se7enxweb/cron-cron/releases/tag/1.4.3) | 2026-12-20 |  |
| `se7enxweb/doctrine-cache-bundle` | [1.4.1](https://github.com/se7enxweb/doctrine-cache-bundle/releases/tag/1.4.1) | 2026-12-20 |  |
| `se7enxweb/doctrine-dbal-schema` | [v1.0.13](https://github.com/se7enxweb/doctrine-dbal-schema/releases/tag/v1.0.13) | 2026-12-20 |  |
| `se7enxweb/doctrine-orm` | [2.7.6](https://github.com/se7enxweb/doctrine-orm/releases/tag/2.7.6) | 2026-12-20 |  |
| `se7enxweb/exponential-platform-legacy` | [1.0.0.3](https://github.com/se7enxweb/exponential-platform-legacy-starter/releases/tag/1.0.0.3) | 2026-12-20 | on DXP 1.4.0.0 and Legacy Bridge 5.0.15 |
| `se7enxweb/ez-forms-bundle` | [2.0.3.1](https://github.com/se7enxweb/NetgenEzFormsBundle/releases/tag/2.0.3.1) | 2026-12-20 | the eZ Platform 1.x/2.x line as se7enxweb/ez-forms-bundle |
| `se7enxweb/ezplatform-graphql` | [v2.3.21](https://github.com/se7enxweb/ezplatform-graphql/releases/tag/v2.3.21) | 2026-12-20 | 7x GraphQL library and 7x Synergy |
| `se7enxweb/ezplatform-matrix-fieldtype` | [v1.0.14](https://github.com/se7enxweb/ezplatform-matrix-fieldtype/releases/tag/v1.0.14) | 2026-12-20 |  |
| `se7enxweb/ezplatform-richtext` | [v1.1.17](https://github.com/se7enxweb/ezplatform-richtext/releases/tag/v1.1.17) | 2026-12-20 |  |
| `se7enxweb/ezplatform-search-extra` | [1.16.0.1](https://github.com/se7enxweb/ezplatform-search-extra/releases/tag/1.16.0.1) | 2026-12-20 |  |
| `se7enxweb/ezplatform-site-api` | [2.7.2.1](https://github.com/se7enxweb/ezplatform-site-api/releases/tag/2.7.2.1) | 2026-12-20 |  |
| `se7enxweb/ezplatform-solr-search-engine` | [v1.7.15](https://github.com/se7enxweb/ezplatform-solr-search-engine/releases/tag/v1.7.15) | 2026-12-20 |  |
| `se7enxweb/ezplatformsearch` | [1.2.5](https://github.com/se7enxweb/ezplatformsearch/releases/tag/1.2.5) | 2026-12-19 | published as se7enxweb/ezplatformsearch |
| `se7enxweb/ezpublish-kernel` | [v7.5.43](https://github.com/se7enxweb/ezpublish-kernel/releases/tag/v7.5.43) | 2026-12-18 | the installer creates the schema on MySQL and MariaDB under PHP 8 |
| `se7enxweb/ezpublish-kernel` | [v7.5.44](https://github.com/se7enxweb/ezpublish-kernel/releases/tag/v7.5.44) | 2026-12-20 | 7x Synergy 3.4 and templated URI bundle; PHPUnit 8/9-ready test classes |
| `se7enxweb/friendsofsymfony-http-cache-bundle` | [1.3.17](https://github.com/se7enxweb/friendsofsymfony-http-cache-bundle/releases/tag/1.3.17) | 2026-12-20 |  |
| `se7enxweb/lexik-translation-bundle` | [v4.0.15](https://github.com/se7enxweb/lexik-translation-bundle/releases/tag/v4.0.15) | 2026-12-20 |  |
| `se7enxweb/lexik-translation-bundle` | [v4.0.16](https://github.com/se7enxweb/lexik-translation-bundle/releases/tag/v4.0.16) | 2026-12-20 |  |
| `se7enxweb/metadata-bundle` | [2.0.1.1](https://github.com/se7enxweb/metadata-bundle/releases/tag/2.0.1.1) | 2026-12-20 | the eZ Platform 2.x line as se7enxweb/metadata-bundle |
| `se7enxweb/open-graph-bundle` | [1.3.2.1](https://github.com/se7enxweb/NetgenOpenGraphBundle/releases/tag/1.3.2.1) | 2026-12-20 | the eZ Platform 1.x/2.x line as se7enxweb/open-graph-bundle |
| `se7enxweb/prime` | [2.9.0.1](https://github.com/se7enxweb/prime/releases/tag/2.9.0.1) | 2026-12-20 | 7x Prime 2.9.0.1 — PHP 7.4 to 8.6 Support |
| `se7enxweb/primer` | [v1.5.0.4](https://github.com/se7enxweb/primer/releases/tag/v1.5.0.4) | 2026-12-20 | 7x Primer v1.5.0.4 — PHP 7.4 to 8.6 Support |
| `se7enxweb/proxy-manager-lts` | [v1.0.19.1](https://github.com/se7enxweb/proxy-manager-lts/releases/tag/v1.0.19.1) | 2026-12-20 |  |
| `se7enxweb/remote-media-bundle` | [v2.0.6](https://github.com/se7enxweb/NetgenRemoteMediaBundle/releases/tag/v2.0.6) | 2026-12-20 |  |
| `se7enxweb/richtext-datatype-bundle` | [1.1.1.1](https://github.com/se7enxweb/NetgenRichTextDataTypeBundle/releases/tag/1.1.1.1) | 2026-12-20 | the Exponential legacy (eZ Platform 1.x/2.x era) line as se7enxweb/richtext-datatype-bundle |
| `se7enxweb/site-bundle` | [v1.7.6](https://github.com/se7enxweb/site-bundle/releases/tag/v1.7.6) | 2026-12-16 |  |
| `se7enxweb/site-bundle` | [v1.7.7](https://github.com/se7enxweb/site-bundle/releases/tag/v1.7.7) | 2026-12-20 |  |
| `se7enxweb/site-bundle` | [2.1.5.4](https://github.com/se7enxweb/site-bundle/releases/tag/2.1.5.4) | 2026-12-19 | the git profiler works without a .git directory |
| `se7enxweb/site-bundle` | [2.1.5.5](https://github.com/se7enxweb/site-bundle/releases/tag/2.1.5.5) | 2026-12-20 | requires the 7x forks of the Netgen bundles |
| `se7enxweb/site-generator-bundle` | [1.5.1.1](https://github.com/se7enxweb/site-generator-bundle/releases/tag/1.5.1.1) | 2026-12-20 |  |
| `se7enxweb/site-installer-bundle` | [1.3.0.1](https://github.com/se7enxweb/site-installer-bundle/releases/tag/1.3.0.1) | 2026-12-20 |  |
| `se7enxweb/site-installer-bundle` | [2.1.2.1](https://github.com/se7enxweb/site-installer-bundle/releases/tag/2.1.2.1) | 2026-12-20 |  |
| `se7enxweb/siteaccess-routes-bundle` | [1.1.0.1](https://github.com/se7enxweb/NetgenSiteAccessRoutesBundle/releases/tag/1.1.0.1) | 2026-12-20 | the eZ Platform 1.x/2.x line as se7enxweb/siteaccess-routes-bundle |
| `se7enxweb/symfony-cmf-routing` | [2.2.1](https://github.com/se7enxweb/symfony-cmf-routing/releases/tag/2.2.1) | 2026-12-20 |  |

## Plattform-Forks: die Generation eZ Platform 3.x (DXP 3.3 / Nexus 1.1)

| Paket | Release | Datum | Hinweise |
|---|---|---|---|
| `se7enxweb/birthday-bundle` | [2.0.0.1](https://github.com/se7enxweb/NetgenBirthdayBundle/releases/tag/2.0.0.1) | 2026-12-20 | the eZ Platform 3 line as se7enxweb/birthday-bundle |
| `se7enxweb/content-type-list-bundle` | [2.1.0.1](https://github.com/se7enxweb/NetgenContentTypeListBundle/releases/tag/2.1.0.1) | 2026-12-20 | the eZ Platform 3 line as se7enxweb/content-type-list-bundle |
| `se7enxweb/enhanced-selection-bundle` | [3.4.1.1](https://github.com/se7enxweb/NetgenEnhancedSelectionBundle/releases/tag/3.4.1.1) | 2026-12-20 | the eZ Platform 1.x/2.x line as se7enxweb/enhanced-selection-bundle |
| `se7enxweb/enhanced-selection-bundle` | [4.2.0.1](https://github.com/se7enxweb/NetgenEnhancedSelectionBundle/releases/tag/4.2.0.1) | 2026-12-20 | the eZ Platform 3 line as se7enxweb/enhanced-selection-bundle |
| `se7enxweb/ez-core-extra-bundle` | [v3.0.3](https://github.com/se7enxweb/EzCoreExtraBundle/releases/tag/v3.0.3) | 2026-12-20 |  |
| `se7enxweb/ez-forms-bundle` | [3.0.2.1](https://github.com/se7enxweb/NetgenEzFormsBundle/releases/tag/3.0.2.1) | 2026-12-20 | the eZ Platform 3 line as se7enxweb/ez-forms-bundle |
| `se7enxweb/ezplatform-kernel` | [v1.3.48](https://github.com/se7enxweb/ezplatform-kernel/releases/tag/v1.3.48) | 2026-12-18 | ezcontentobject_attribute.id is auto-incremented again on MySQL, MariaDB and PostgreSQL |
| `se7enxweb/ezplatform-site-api` | [3.7.1.1](https://github.com/se7enxweb/ezplatform-site-api/releases/tag/3.7.1.1) | 2026-12-20 |  |
| `se7enxweb/open-graph-bundle` | [2.0.0.1](https://github.com/se7enxweb/NetgenOpenGraphBundle/releases/tag/2.0.0.1) | 2026-12-20 | the eZ Platform 3 line as se7enxweb/open-graph-bundle |
| `se7enxweb/richtext-datatype-bundle` | [v3.0.0](https://github.com/se7enxweb/NetgenRichTextDataTypeBundle/releases/tag/v3.0.0) | 2026-12-20 |  |
| `se7enxweb/site-bundle` | [3.0.7](https://github.com/se7enxweb/site-bundle/releases/tag/3.0.7) | 2026-12-19 | the git profiler works without a .git directory |
| `se7enxweb/site-bundle` | [3.0.8](https://github.com/se7enxweb/site-bundle/releases/tag/3.0.8) | 2026-12-20 | requires the 7x forks of the Netgen bundles |
| `se7enxweb/site-bundle` | [v3.2.1.1](https://github.com/se7enxweb/site-bundle/releases/tag/v3.2.1.1) | 2026-12-19 | the git profiler works without a .git directory |
| `se7enxweb/site-bundle` | [v3.2.1.2](https://github.com/se7enxweb/site-bundle/releases/tag/v3.2.1.2) | 2026-12-20 | requires the 7x forks of the Netgen bundles |
| `se7enxweb/siteaccess-routes-bundle` | [2.0.0.1](https://github.com/se7enxweb/NetgenSiteAccessRoutesBundle/releases/tag/2.0.0.1) | 2026-12-20 | the eZ Platform 3 line as se7enxweb/siteaccess-routes-bundle |
| `se7enxweb/tagsbundle` | [v3.4.17](https://github.com/se7enxweb/TagsBundle/releases/tag/v3.4.17) | 2026-12-20 |  |
| `se7enxweb/templated-uri-bundle` | [v3.3.2.4](https://github.com/se7enxweb/templated-uri-bundle/releases/tag/v3.3.2.4) | 2026-12-20 |  |
| `se7enxweb/templated-uri-router` | [v3.3.0.2](https://github.com/se7enxweb/templated-uri-router/releases/tag/v3.3.0.2) | 2026-12-20 |  |

## Verwandte Seiten

- [Paketzuordnung der Plattform](../../spezifikationen/6.0/platform-paketzuordnung.md)
- [Die DXP-Linien auf 7x-Paketen](dxp-linien-auf-7x-paketen.md)
- [7x Synergy](7x-synergy.md)
- [Freie Dokumentation](../freie-dokumentation.md): Diese Seite darf unter der GNU FDL 1.3 frei kopiert, übersetzt und verbessert werden.
