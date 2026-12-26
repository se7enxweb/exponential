# Klassen-Overrides aus Erweiterungen: Kernel-, Composer- und Erweiterungsklassen

Diese Seite ist für Entwickler und Administratoren, die das Verhalten einer Klasse ändern müssen, ohne die Datei zu
bearbeiten, die sie mitbringt: eine Kernel-Klasse, eine Klasse einer von Composer in `vendor/` installierten
Bibliothek oder eine Klasse einer anderen Erweiterung. Sie erklärt zuerst, wie Exponential seine Klassen findet, dann
wie ein Override funktioniert, welche Kopie gewinnt, wenn es mehrere gibt, und wie Sie das Ergebnis prüfen.

Ein Override braucht keine Deklaration. Sie legen eine Kopie der Klasse mit demselben Namen in eine Ihrer aktiven
Erweiterungen, und der Autoload-Scan findet sie. Keine Änderung an einer `composer.json`, keine Einstellungsdatei, kein
Manifest.

Englische Fassung: [Class overrides from extensions](../../../eng-us/features/6.0/autoload-overrides.md).

## Inhalt

1. [Wie Exponential eine Klasse findet](#1-wie-exponential-eine-klasse-findet)
2. [Einen Override anlegen](#2-einen-override-anlegen)
3. [Was als Override zählt](#3-was-als-override-zählt)
4. [Welche Kopie gewinnt](#4-welche-kopie-gewinnt)
5. [Die Zustandsdatei und geänderte Dateien](#5-die-zustandsdatei-und-geänderte-dateien)
6. [Prüfen: der Doktor](#6-prüfen-der-doktor)
7. [Velocity, das Engine-Archiv und OPcache](#7-velocity-das-engine-archiv-und-opcache)
8. [Abschalten](#8-abschalten)

## 1. Wie Exponential eine Klasse findet

PHP fragt die registrierten Autoloader der Reihe nach, wenn es eine Klasse noch nicht kennt. Exponential hat diese
Dateien:

| Datei | Erzeugt von | Enthält |
|-------|-------------|---------|
| `autoload/ezp_kernel.php` | `php bin/php/ezpgenerateautoloads.php -k` | jede Klasse aus `kernel/` und `lib/` |
| `var/autoload/ezp_extension.php` | `php bin/php/ezpgenerateautoloads.php -e` | die Klassen der Erweiterungen, außer Namen, die der Kernel schon hat |
| `var/autoload/ezp_override.php` | `php bin/php/ezpgenerateautoloads.php -o` | die Overrides: Klassenname => die Datei in einer Erweiterung, die sie ersetzt |
| `var/autoload/ezp_override_state.php` | derselbe Lauf mit `-o` | was der Override-Scan gefunden hat (Abschnitt 5) |
| `vendor/composer/autoload_*.php` | Composer | die Klassen der Bibliotheken in `vendor/` |

Wenn `index.php`, ein Skript oder Velocity startet, richtet `autoload.php` die Lader ein. Die Warteschlange ist dann:

```
1. expOverrideAutoloader::load        das Override-Array; nur wenn es Overrides gibt und sie eingeschaltet sind
2. Composers ClassLoader              die Bibliotheken in vendor/ (Class-Map, PSR-4, PSR-0)
3. expAutoloadRenamedClassViews       alte Namen umbenannter Klassen
4. ezpAutoloader::autoload            das Kernel-Array, das Erweiterungs-Array (und noch einmal das Override-Array)
5. ezcBase::autoload                  Zeta-Komponenten, wo eingeschaltet
```

Der erste Lader, der die Klasse kennt, lädt sie. Composer stellt sich vor die Lader, die vor ihm registriert wurden;
ohne Schritt 1 könnte eine Klasse, die Composer kennt, also nie ersetzt werden. Der Override-Lader steht vor Composer
und antwortet nur für die Klassen im Override-Array. Für jede andere Klasse kehrt er nach einem Array-Zugriff zurück.

Eine Installation ohne Overrides hat keinen Schritt 1: Der Lader wird nur registriert, wenn
`var/autoload/ezp_override.php` mindestens eine Klasse nennt.

## 2. Einen Override anlegen

1. Kopieren Sie die Klasse in eine aktive Erweiterung, in einen beliebigen Ordner, den der Scan liest (üblich ist
   `classes/`), mit demselben Klassennamen und Namensraum. Zum Beispiel, um `Smarty\Compiler\Template` der
   Smarty-Bibliothek zu ersetzen:

   ```
   extension/acme_fixes/classes/overrides/Template.php
   ```

   ```php
   <?php
   namespace Smarty\Compiler;

   class Template
   {
       // der Code der Bibliothek, mit Ihrer Änderung
   }
   ```

2. Stellen Sie sicher, dass die Erweiterung aktiv ist (`ActiveExtensions[]` oder `ActiveAccessExtensions[]` eines
   Siteaccess).

3. Erzeugen Sie das Override-Array, oder deployen Sie, was das für Sie erledigt:

   ```bash
   php bin/php/ezpgenerateautoloads.php -o
   ./console exp:velocity deploy --allow-root-user
   ```

   Der Scan meldet jeden Override: `Class Smarty\Compiler\Template in file extension/acme_fixes/... will override the
   Composer class file: vendor/smarty/smarty/src/Compiler/Template.php (smarty/smarty v5.x)`.

4. Prüfen Sie ihn:

   ```bash
   ./console exp:autoload:overrides list
   ./console exp:autoload:overrides explain 'Smarty\Compiler\Template'
   ```

Damit Overrides geladen werden, muss `EZP_AUTOLOAD_ALLOW_KERNEL_OVERRIDE` in `config.php` `true` sein (Abschnitt 8).

**Im Admin-Bereich:** Setup, RAD-Werkzeuge, Kernel-Override-Assistent (`setup/kerneloverride`) legt eine vollständige
Override-Erweiterung an. Er findet Kernel-Klassen und Composer-Klassen: die Klassen aus Composers Class-Map über einen
Teil ihres Namens oder Pfads, und jede andere Composer-Klasse über ihren genauen Namen mit Namensraum (dieselbe
PSR-4- und PSR-0-Suche wie der Scan). Eine Kernel-Klasse landet in `kernel_override/<Datei>`, eine Composer-Klasse in
`vendor_override/` mit ihrem Pfad unter `vendor/`, nie im eigenen `vendor/` der Erweiterung. Die Seite zeigt den
Bericht des Doktors (Abschnitt 6) für die Installation. Setup, Systeminformationen nennt die Zahl der Overrides und
der übersprungenen Kopien.

## 3. Was als Override zählt

Der Scan liest **nur aktive Erweiterungen**: die globalen `ActiveExtensions` (mit den erforderlichen Erweiterungen und
den globalen `ActiveAccessExtensions`) und die `ActiveAccessExtensions` jedes Siteaccess. Die Kopie einer Klasse in
einer Erweiterung, die niemand verwendet, ersetzt nie etwas. Lassen sich die aktiven Erweiterungen nicht aus den
Einstellungen lesen, schreibt der Scan gar keinen Override und sagt das; er greift nie auf alle Erweiterungsordner
zurück.

Eine Klasse, die in einer aktiven Erweiterung deklariert ist, ist ein Override, wenn:

- **ihr Name im Kernel-Array steht**: Sie ersetzt die Klasse des Kernels. Wie vor 6.0.15.
- **Composer sie kennt**: Sie ersetzt die Klasse der Bibliothek. Der Scan sucht die Klasse so, wie Composer es täte,
  in Composers erzeugten Maps, die er nur liest: zuerst die Class-Map, dann die PSR-4-Präfixe vom längsten zum
  kürzesten (jedes Verzeichnis eines Präfixes der Reihe nach, die erste vorhandene Datei), dann PSR-0. Mit einer
  autoritativen Class-Map (`composer dump-autoload --classmap-authoritative`) zählt nur die Class-Map.
- **eine andere aktive Erweiterung sie ebenfalls deklariert**: Erweiterung über Erweiterung (Abschnitt 4).

Nie ein Override:

- **Alles im eigenen `vendor/` einer Erweiterung.** Das sind mit der Erweiterung gebündelte Bibliotheken, oft
  dieselben Pakete wie im `vendor/` der Wurzel. Sie bleiben, wie bisher, im Erweiterungs-Array.
- **Eine Klasse, die Composer aus derselben Erweiterung lädt.** Eine von Composer installierte Erweiterung mit eigenem
  `autoload`-Abschnitt überschreibt sich nicht selbst.
- **Eine Klasse in einem Vendor-Namensraum, für die Composer keine Datei hat** (`Acme\NewThing` neben der
  `Acme\`-Bibliothek). Sie ist eine neue Klasse und bleibt im Erweiterungs-Array.
- **Eine bedingte Deklaration einer Composer- oder Erweiterungsklasse**
  (`if ( !class_exists( 'X' ) ) { class X {} }`), etwa ein Polyfill. Bei einer Kernel-Klasse zählt, wie bisher, jede
  Deklaration.

Ein Override aus den `ActiveAccessExtensions` eines Siteaccess gilt für jeden Siteaccess: Die Arrays gelten global für
die Installation.

## 4. Welche Kopie gewinnt

Tragen mehrere aktive Erweiterungen dieselbe Klasse, **gewinnt die zuerst registrierte Kopie**. Zwei Kopien sind kein
Fehler. Die späteren Kopien werden übersprungen, der Generator gibt einen Hinweis aus, der den Gewinner, jede
übersprungene Kopie und die entscheidende Regel nennt, und die Zustandsdatei behält die Liste.

"Zuerst registriert" ist genau festgelegt:

1. Die globalen aktiven Erweiterungen in der Reihenfolge, in der `eZExtension::activeExtensions()` sie zur Laufzeit
   liefert: die erforderlichen Erweiterungen, dann `ActiveExtensions` so, wie es in `site.ini` steht (mit dem üblichen
   Zusammenführen der Overrides), dann die globalen `ActiveAccessExtensions`. Mit `ExtensionOrdering=enabled` die nach
   den Abhängigkeiten in `extension.xml` sortierte Reihenfolge, genau wie zur Laufzeit.
2. Dann die `ActiveAccessExtensions` jedes Siteaccess in der Reihenfolge von
   `[SiteAccessSettings] AvailableSiteAccessList`, jede Liste so, wie sie geschrieben ist. Eine schon gesehene
   Erweiterung behält ihren früheren Platz.
3. Innerhalb einer Erweiterung, von zwei Dateien, die dieselbe Klasse deklarieren, der in Byte-Reihenfolge kleinere
   Pfad.

Dieselbe Reihenfolge gilt für Kernel-, Composer- und Erweiterungsklassen. Für eine Klasse, die zwei Erweiterungen
deklarieren und die weder der Kernel noch Composer hat, geht das Erweiterungs-Array die Erweiterungen in derselben
Reihenfolge durch und nennt den Gewinner, sodass das Override-Array ihn nicht wiederholt. Das Erweiterungs-Array
verwendet diese Reihenfolge auch für jede andere Klasse: zuerst die aktiven Erweiterungen, dann die
Siteaccess-Erweiterungen, dann die inaktiven nach Namen.

Umordnen, Aktivieren oder Deaktivieren einer Erweiterung kann den Gewinner ändern. Der Scan gibt dann einen Hinweis
aus, und der Doktor zeigt ihn bis zur nächsten Erzeugung.

## 5. Die Zustandsdatei und geänderte Dateien

Jeder Lauf mit `-o` schreibt `var/autoload/ezp_override_state.php` neben das Override-Array. Sie ist erzeugt:
Bearbeiten Sie sie nicht. Pro Override enthält sie:

- die Art (`kernel`, `vendor` oder `extension`), die gewinnende Datei und ihre Erweiterung;
- die Datei, die er ersetzt, deren SHA-1 und ihr Paket mit Version (`se7enxweb/exponential` für `kernel/` und
  `lib/`, das Paket aus `vendor/composer/installed.json` für eine Bibliothek, die Erweiterung und die Version aus
  ihrer `extension.xml` für eine Erweiterungsklasse);
- die übersprungenen Kopien, jede mit der Regel, die sie übersprungen hat;
- den Hash des Override-Arrays und was sich seit dem vorigen Lauf geändert hat (ersetzte Dateien, Gewinner).

Hat sich eine Datei, die ein Override ersetzt, seit der letzten Erzeugung geändert, nach einem Bibliotheks-Update oder
einem Kernel-Upgrade, gibt der Generator eine **Warnung** aus: die Klasse, die Override-Datei und die alte und neue
Version. Prüfen Sie Ihren Override: Er wurde gegen die alte Datei geschrieben. Eine Warnung hält weder den Generator
noch das Deployment noch den Doktor an.

## 6. Prüfen: der Doktor

```bash
./console exp:autoload:overrides check            # jede Prüfung; Exit-Status 1 nur bei FAIL
./console exp:autoload:overrides check --quick    # ohne den Scan der inaktiven Erweiterungen
./console exp:autoload:overrides list             # die Overrides und die übersprungenen Kopien
./console exp:autoload:overrides explain eZINI    # welcher Lader für eine Klasse antwortet, und warum
```

`check` gibt eine Zeile pro Befund aus: `INFO`, `NOTICE`, `WARNING`, `PASS` oder `FAIL`.

| Prüfung | Stufe |
|---------|-------|
| jeder Override: Klasse, Datei, Erweiterung, ersetzte Datei, Paket und Version | INFO |
| übersprungene Kopien, mit der Regel; ein Gewinner, der sich bei der letzten Erzeugung geändert hat | NOTICE |
| eine ersetzte Datei, deren Prüfsumme sich geändert hat; ein Override-Array, das nicht zu seiner Zustandsdatei passt oder keine hat | WARNING |
| Overrides in inaktiven Erweiterungen, die der Scan nicht mehr nimmt (nach einem Upgrade von einem früheren 6.0) | INFO |
| eine Override-Datei im Engine-Archiv `dist/engine.phar` | FAIL |
| ein Kernel-Klassenname in Composers Class-Map (Composer würde ihn vor dem Kernel und jedem Override laden) | FAIL |
| der Override-Lader ist nicht der erste Autoloader | FAIL |
| eine überschriebene Klasse, die `opcache.preload` deklariert | FAIL |
| Zeilen in `.autoloadignore`, die einen nicht vorhandenen Pfad nennen | NOTICE |

`./console exp:velocity deploy` erzeugt das Override-Array nach den anderen Autoload-Arrays und führt `check --quick`
aus: Ein FAIL hält das Deployment an, eine Warnung wird ausgegeben und das Deployment läuft weiter. Ist
`EZP_AUTOLOAD_ALLOW_KERNEL_OVERRIDE` aus, werden beide Schritte übersprungen.

## 7. Velocity, das Engine-Archiv und OPcache

- **Velocity** lädt das Override-Array einmal, beim Warm-up im Elternprozess, wie jedes Autoload-Array, und jeder
  Worker erbt es. Nach einer Änderung starten Sie Velocity neu; `exp:velocity deploy` erledigt das. Der Doktor gibt den
  Hash des Arrays aus, und `expOverrideAutoloader::hash()` liefert den Hash, den ein laufender Prozess geladen hat.
  Das Warm-up von Exponential meldet `var/autoload/ezp_override.php` bei Velocity an: Wird die Datei nach dem Warm-up
  neu geschrieben, ohne dass der Server neu startet, schreibt Velocity alle zehn Sekunden höchstens einmal pro neuem
  Inhalt `warm-up stale: ...` in sein Protokoll, bis er neu gestartet wird.
- **Das Engine-Archiv** (`EXP_ENGINE_PHAR`) enthält nur `kernel/`, `lib/` und `autoload/`. Overrides liegen in
  Erweiterungen und werden immer von der Platte geladen, sie funktionieren also auch mit dem Archiv. Eine Kernel-Klasse,
  die ein Override ersetzt, wird nie aus dem Archiv gelesen.
- **`opcache.preload`**: Eine vorab geladene Klasse lässt sich in diesem Prozess nie ersetzen. Erzeugen Sie eine
  Preload-Liste nach den Overrides, aus den fertigen Arrays; der Doktor meldet eine überschriebene Klasse, die vorab
  geladen wird.

## 8. Abschalten

`EZP_AUTOLOAD_ALLOW_KERNEL_OVERRIDE` in `config.php` ist der eine Schalter, für Kernel-, Composer- und
Erweiterungs-Overrides gleichermaßen. `true` lädt die Overrides; `false` oder nicht definiert lädt keinen, und die
Warteschlange ist genau die von vor 6.0.15. Ein leeres Override-Array ist der normale Zustand einer Installation ohne
Overrides.

Um einen Override zu entfernen, nehmen Sie die Kopie aus der Erweiterung oder deaktivieren Sie die Erweiterung, und
erzeugen Sie neu (`php bin/php/ezpgenerateautoloads.php -o`, oder deployen Sie).

Siehe auch: [Erweiterungen in mehr als einem Ordner](zusaetzliche-extension-verzeichnisse.md),
[Setup > Extensions: Ladereihenfolge](ladereihenfolge-der-extensions.md),
[Exponential erweitern](../../EXTENDING.md),
[was sich für bestehende Installationen ändert](../../bc/6.0/klassen-overrides-aus-erweiterungen.md).
