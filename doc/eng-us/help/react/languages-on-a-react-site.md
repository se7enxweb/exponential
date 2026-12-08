---
title: Languages on a React site
audience: editor, website-creator, admin
category: languages
order: 37
summary: Multilingual React sites - one SSR service per language siteaccess, the language in site.config.json, the translated footer line, and which interface texts follow media's English wording.
keywords: languages, multilingual, translation, siteaccess, language, en-US, de-DE, Content-Language, html lang, og:locale, footerNotice, ger, site_ger, exp:react:config, i18n
type: help
---
# Languages on a React site

## For editors

Translate content in the administration as always. Each language of the site is a siteaccess (for example `site` and
its German siteaccess `ger`), and the React design shows each translation in its own siteaccess.

## How a language siteaccess is served

- One SSR service renders **one** siteaccess (`EXP_SSR_SITEACCESS`) under one prefix. A second language needs a
  second service, with its own port and its own `site.config.json` (`EXP_SSR_SITE_CONFIG`).
- `language` in that file sets `<html lang>`, the `Content-Language` header and `og:locale`.
- `exp:react:config --siteaccess=<name>` writes the file from the siteaccess's settings, with the site name, the
  description, the menus and the **footer line translated** for that siteaccess.

```bash
./console exp:react:config --siteaccess=ger --file=/etc/exp-react-ssr/ger.json
```

## Interface texts

The texts inside React's components (button labels such as "Skip to main content", the color mode labels) follow
media's English wording. A siteaccess whose interface must be in another language can stay on the PHP media design
until those texts are translated: switch it with `SiteDesign` ([Switch back to media](switch-back-to-media.md)).

## The sevenx_multisite_react package

The installer puts the public siteaccess `site` and its translation `ger` on `react_media`. The second public site
(`bold`, `bold_ger`) stays on media.

## Related pages

- [Languages](../languages.md)
- [The file site.config.json](site-config-json.md)
