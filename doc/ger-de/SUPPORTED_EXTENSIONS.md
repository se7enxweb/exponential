# Unterstützte Erweiterungen

Exponential ist mehr als sein Kernel. Jede Installation bringt eine Reihe von Erweiterungen mit, und viele weitere
sind als Composer-Pakete veröffentlicht. Diese Seite sagt, welche Erweiterungen eine Installation in jeder
Release-Linie standardmäßig hat, was die offiziellen Statuskennzeichnungen eines Pakets bedeuten und welche Pakete der
App Store zeigt und warum.

Englisch: [Supported Extensions](../eng-us/SUPPORTED_EXTENSIONS.md)

## Inhalt

1. [Standardmäßig installiert](#1-standardmäßig-installiert)
2. [Die offiziellen Statuskennzeichnungen](#2-die-offiziellen-statuskennzeichnungen)
3. [Was der App Store zeigt](#3-was-der-app-store-zeigt)
4. [Wie ein Paket in den App Store kommt](#4-wie-ein-paket-in-den-app-store-kommt)
5. [Wo der App Store zu finden ist](#5-wo-der-app-store-zu-finden-ist)

## 1. Standardmäßig installiert

Eine Installation erhält ihre Standarderweiterungen über Composer, in zwei Teilen:

- die eigenen Abhängigkeiten des Kernels: der Abschnitt `require` der `composer.json` von `se7enxweb/exponential`;
- die PHP-Untergrenze: `se7enxweb/exponential-php-floor` ist ein Metapaket mit einer Nebenversionslinie pro
  PHP-Untergrenze. Composer wählt die Linie, die zur PHP-Version der Site passt, und diese Linie ergänzt die
  Erweiterungen, die diese PHP-Version brauchen.

### Exponential 6.0.15 (main, in Entwicklung)

Der Kernel verlangt diese se7enxweb-Pakete (50):

bcgooglesitemaps, bcwebsitestatistics, birthday, enhancedezbinaryfile, enhancedselection2, exp_app_store,
exp_request_shield, exponential-legacy-installer, expui, ezautosave, ezdemo, ezflow, ezgmaplocation, ezie, ezmbpaex,
ezmultiupload, ezoracle, ezpaypal, ezprestapi, ezstarrating, ezupdate, ezurlmultisite, ezwebin, hcaptcha, ngclasslist,
owsimpleoperator, powercontent, recaptcha, sevenx_smarty, sevenx_themes_simple, swark, tron, xrowmetadata und die 17
Komponentenbibliotheken expcomponents-archive, -authentication, -base, -cache, -configuration, -console-tools,
-database, -debug, -event-log, -feed, -image-conversion, -mail, -mvc-tools, -persistent-object, -signal-slot,
-system-information und -webdav.

Bibliotheken von Drittanbietern: smarty/smarty, symfony/yaml und die symfony-Polyfills für PHP 7.3, 8.0 und 8.1.

Eingebaute Funktionen des Kernels brauchen keine Erweiterung und erscheinen nie im App Store: sie sind mit dem Kernel
bereits installiert. Beispiele sind Smarty-Templates (über smarty/smarty, neben der Template-Sprache von Exponential),
das Hilfezentrum, die REST- und GraphQL-Schnittstellen, der Setup-Assistent und die Datenbanktreiber.

sevenx_smarty, die Smarty-Erweiterung, wird ebenfalls standardmäßig installiert und aktiviert (Offiziell unterstützt).
In 6.0.15 fügt sie der Smarty-Funktion nichts hinzu und ersetzt sie nie: Die Engine ist die des Kernels (`lib/smarty`,
die `[SmartySettings]` der `smarty.ini`), und der Autoload-Generator lässt das Verzeichnis der Erweiterung aus
(`.autoloadignore`), sodass keine Klasse doppelt registriert wird. Die Erweiterung bringt die Engine nur in
Installationen, deren Kernel keine eigene Smarty-Funktion hat. Der App Store zeigt sie nie.

Die PHP-Untergrenze ergänzt (das neueste Release jeder Linie, 03.12.2026):

| php-floor-Linie | PHP | ergänzte Pakete |
|---|---|---|
| 1.0 (1.0.9) | 7.4 | bccie, cjw_newsletter, expwt, ezodf, eztags, git_manager, syndication, twig |
| 1.1 (1.1.15) | 8.0 | die Pakete von 1.0 und cjw_themes_jumper, cjw_tmv, exp_adminui, exp_code, exp_enhanced_link, exp_oe_tiptap, expai, expchangeclass, die Pakete von Exponential Layouts (explayouts, -api, -content-browser, -content-browser-core, -content-browser-ui, -core, -relation-list-query, -site-api, -standard, -tags-query, -ui, -ui-api), exponential-editor-assets, exponential-velocity, expquery-translator, expqueue, expsite-api, expsite-app, expsite-core, expsite-data-media, expsite-installer, ezownerchange, sevenx-themes-media, sevenx_authentication_2fa, sevenx_dse, sqliimport, xrowextract (43) |
| 1.2 (1.2.15) | 8.1 bis 8.3 | wie 1.1, ohne twig (42) |
| 1.3 (1.3.16) | ab 8.4 | wie 1.2 (42) |

### Exponential 6.0.14 (das aktuelle Release)

Der Kernel verlangt bccie, bcgooglesitemaps, bcwebsitestatistics, birthday, enhancedezbinaryfile, enhancedselection2,
exponential-legacy-installer, ezautosave, ezdemo, ezflow, ezgmaplocation, ezie, ezmbpaex, ezmultiupload, ezodf,
ezpaypal, ezprestapi, ezprestapiprovider, ezstarrating, ezupdate, ezwebin, ezwt, hcaptcha, owsimpleoperator,
recaptcha, sevenx_themes_simple, swark, xrowextract und xrowmetadata, die genutzten Zeta Components
(zetacomponents/archive, authentication, authentication-database-tiein, base, cache, configuration, console-tools,
database, debug, event-log, feed, image-conversion, mail, mvc-authentication-tiein, mvc-tools, persistent-object,
signal-slot, system-information, webdav) und symfony/polyfill-php73. Ein php-floor-Paket gibt es dort nicht.

Was Ihre eigene Installation hat, zeigt die Bibliothek des App Stores in der Administration, oder
`composer show --direct`.

## 2. Die offiziellen Statuskennzeichnungen

Jedes Exponential-Paket gibt einen von vier offiziellen Status an, gleich an drei Stellen: `composer.json`
(`"extra": {"exponential": {"status": "supported"}}`), `ezinfo.php` (`'Official status' => "Supported"`) und
`extension.xml` (`<status>Supported</status>` in `<metadata>`). Ein abgekündigtes Paket nennt außerdem seinen Ersatz
(`"replaced-by"` in der composer.json, `'Replaced by'` in der ezinfo.php).

| Kennzeichnung | Bedeutung | Im App Store |
|---|---|---|
| **Officially Supported** (offiziell unterstützt) | Von 7x oder der Exponential Foundation als Teil der Plattform gepflegt und für die aktuelle Release-Linie veröffentlicht. | sichtbar |
| **Officially Approved** (offiziell zugelassen) | Für den App Store geprüft und angenommen; von seinem Autor gepflegt. | sichtbar |
| **Official Community Project** (offizielles Community-Projekt) | Auf Packagist und in den Registries veröffentlicht, von der Community gepflegt. | nicht sichtbar (ein Store kann sie im Einzelfall zeigen) |
| **Officially Deprecated** (offiziell abgekündigt) | Nicht mehr empfohlen, meist durch ein anderes Paket ersetzt. | nie sichtbar, auch nicht in Bibliothek oder Updates einer Site |

## 3. Was der App Store zeigt

Der App Store ist dieselbe Erweiterung, exp_app_store, auf drei Oberflächen: appstore.se7enx.com,
appstore.exponential.earth und der Reiter App Store in der Administration jeder Site. Alle drei wenden dieselben
Anzeigeregeln an (`appstore.ini [DisplayRules]`), gleich aus welcher Quelle ein Paket kommt; keine Registry und keine
Packagist-Suche kann einem Besucher ein beliebiges Paket vorlegen. Ein Paket erscheint nur, wenn:

- sein Composer-Typ `exponential-extension` ist (ein Paket des ursprünglichen Typs `ezpublish-legacy-extension` wird
  zuerst mit dem neuen Typ neu veröffentlicht);
- sein offizieller Status Supported oder Approved ist;
- es nicht standardmäßig installiert ist (Abschnitt 1): weder auf der Liste der Release-Linie noch eine Abhängigkeit
  des Kernels oder der PHP-Untergrenze der Installation selbst. Standardmäßig installierte Komponentenbibliotheken
  (zetacomponents, expcomponents) sind immer ausgeblendet;
- es kein Bundle von eZ Platform, Ibexa oder Exponential Platform ist (Symfony-Bundles werden derzeit nicht angeboten);
- es nicht über Name, Muster oder Typ ausgeschlossen ist;
- es auf der vom Eigentümer geprüften Freigabeliste (`ApprovedPackages[]`) steht.

Was eine Site installiert hat, bleibt in ihrer Bibliothek und unter Updates, freigegeben oder nicht; nur ein
abgekündigtes Paket fehlt auch dort. Die Seite Information des App Stores zeigt jede Regel, wie viele Pakete sie
ausblendet und warum ein bestimmtes Paket gezeigt oder ausgeblendet wird. Die vollständige Referenz steht in der
Erweiterung: `extension/exp_app_store/doc/ger-de/DISPLAY_RULES.md`.

## 4. Wie ein Paket in den App Store kommt

1. Veröffentlichen Sie es als Composer-Paket vom Typ `exponential-extension`, mit seinem offiziellen Status in
   composer.json, ezinfo.php und extension.xml.
2. Fragen Sie auf einer Store-Site danach: `market/listing` auf appstore.exponential.earth oder appstore.se7enx.com.
3. Der Store prüft Typ, Status, Code und Tests.
4. Der Eigentümer gibt es frei, und das Paket kommt auf die Freigabeliste. Danach erscheint es auf jeder Oberfläche.

## 5. Wo der App Store zu finden ist

- [appstore.exponential.earth](https://appstore.exponential.earth): Apps von Exponential Partners
- [appstore.se7enx.com](https://appstore.se7enx.com): Apps von 7x Partners
- in Ihrer eigenen Site: der Reiter App Store der Administration (Richtlinie appstore/read)
- die Pakete selbst: [packages.exponential.earth](https://packages.exponential.earth) und
  [Packagist](https://packagist.org/packages/se7enxweb/)
