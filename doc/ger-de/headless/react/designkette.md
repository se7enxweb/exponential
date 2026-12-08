# Die Designkette: react_media, media und der Rückfall
> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Warum das Design `react_media` keine Templates hat, wie die Designliste eines Siteaccess media zum Rückfall für jede
Datei und jede Seite macht und welche Einstellungen zum Siteaccess und welche zur Erweiterung gehören.

## Die Designliste

```ini
# settings/siteaccess/<name>/site.ini.append.php
[DesignSettings]
SiteDesign=react_media
AdditionalSiteDesignList[]
AdditionalSiteDesignList[]=media
AdditionalSiteDesignList[]=ezwebin
AdditionalSiteDesignList[]=standard
AdditionalSiteDesignList[]=base
```

Die Erweiterung meldet ihren Design-Ordner an:

```ini
# extension/sevenx_themes_react/settings/design.ini.append.php
[ExtensionSettings]
DesignExtensions[]=sevenx_themes_react
```

`design/react_media/` ist absichtlich leer. Jedes Template, Stylesheet, Bild und jede Schrift, die der Kernel für den
Siteaccess sucht, fällt auf `media` durch. Das bringt dreierlei:

- **PHP media ist immer da.** Eine abgelehnte Seite, ein `POST`, `X-Exp-SSR: off` und ein gestoppter Node-Dienst
  stellen alle mit dem PHP-Design media auf demselben Siteaccess und unter derselben URL dar.
- **Ein Satz Stylesheets.** Die React-Seiten binden die gepackten Stylesheets von media ein; nichts wird kopiert.
- **Ein Satz Overrides.** `view.resolve` nennt das Override, das media verwenden würde (`override.ini` des
  Siteaccess), und React wählt die Komponente, die dafür steht.

## Einstellungen des Siteaccess

Die eigenen Dateien eines Siteaccess haben Vorrang vor denen einer Erweiterung, daher gehört die Designliste nach
`settings/siteaccess/<name>/` der Installation (in `doc/siteaccess/react/` der Erweiterung liegt eine fertige Datei).
`settings/siteaccess/react/` der Erweiterung enthält die Einstellungen der media-Site für einen Siteaccess namens
`react`:

| Datei | Inhalt |
|---|---|
| `site.ini.append.php` | `PathPrefix=fit-healthy`; `TranslationExtensions[]` media, dann react (die Fußzeile, die React nennt) |
| `menu.ini.append.php`, `override.ini.append.php`, `ezjscore.ini.append.php` | Menüs, Overrides und Packer-Einstellungen von media |
| `rest.ini.append.php` | `[ApiOperationSettings] EnabledSetList[]=view` (Fehlerseiten über `view.resolve`) |

Die Suchseite braucht für diesen Siteaccess zusätzlich `EnabledSetList[]=search`; siehe
[GraphQL und die Funktionsbereiche einschalten](funktionsbereiche-einschalten.md).

## Die Erweiterung aktivieren

Entweder global:

```ini
# settings/override/site.ini.append.php
[ExtensionSettings]
ActiveExtensions[]=sevenx_themes_react
```

oder nur für den Siteaccess (`ActiveAccessExtensions[]=sevenx_themes_react` in seiner `site.ini.append.php`). Mit
der globalen Aktivierung sieht auch die Konsole den Upgrade-Schritt der Erweiterung; siehe
[Der Upgrade-Schritt](upgrade-schritt-ssr-paket.md).

## Nach einer Änderung

Leeren Sie zuerst den INI-Cache, dann die Template-Caches:

```bash
php bin/php/ezcache.php --clear-tag=ini --allow-root-user
php bin/php/ezcache.php --clear-id=template,template-override,design_base --allow-root-user
```

## Administration und Vorschau

Die Administration bleibt PHP (admin4l). `react_media` ist nur ein öffentliches Design; Vorschau und Versionsansicht
der Administration stellen mit den PHP-Designs ihres Siteaccess dar.

## Siehe auch

- [Einen Siteaccess zwischen media und react_media umschalten](siteaccess-umschalten.md)
- [Ablehnen und Rückfall auf PHP](ablehnen-und-rueckfall.md)
- [view.resolve im SSR-Dienst](ansicht-aufloesen-in-react.md)
- [Templates und Design](../../anleitungen/templates-und-design.md)
