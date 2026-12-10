# Seitenanker auf einem älteren Kernel

Diese Anleitung ist für Betreiber einer Website, die auf einem Kernel ohne Seitenanker läuft (vor 6.0.15) und sie
jetzt schon will, vor der Aktualisierung. Die Design-Erweiterung der Website trägt eine Kopie der Kernel-Klasse und
die beiden Asset-Dateien; die Kopie erledigt die Arbeit, solange der Kernel es nicht kann, und tritt von selbst
zurück, sobald der Kernel `expPageAnchors` mitbringt.

[Anleitungen](README.md) · Teil von: [Seitenanker](seitenanker.md) · Verwandt:
[Seitenanker testen und Fehler suchen](seitenanker-testen-und-fehlersuche.md),
[Aktualisierung auf 6.0.15: Seitenanker](../bc/6.0/page-anchors.md)

## Kurz gesagt

- Kopieren Sie `kernel/classes/exppageanchors.php` unter einem eigenen Namen (`<ext>PageAnchors`) in `classes/` der
  Design-Erweiterung und fügen Sie eine Methode `backportFilter( $html )` hinzu.
- `backportFilter()` gibt die Seite unverändert zurück, wenn der Kernel `expPageAnchors` hat oder `PageAnchors` nicht
  eingeschaltet ist; sonst ruft es `filter()` auf.
- Registrieren Sie sie in der `site.ini.append.php` **jedes Siteaccess, der sie einschaltet**, nie in der eigenen
  `site.ini` der Erweiterung.
- Kopieren Sie das Stylesheet und das Skript in die Design-Erweiterung und lassen Sie `Stylesheet` und `Script` auf
  sie zeigen.
- Erzeugen Sie die Autoloads der Erweiterungen neu, leeren Sie die INI-Caches, starten Sie Velocity neu.

## Inhalt

1. [Die Klasse](#die-klasse)
2. [Den Filter registrieren](#den-filter-registrieren)
3. [Das Stylesheet und das Skript](#das-stylesheet-und-das-skript)
4. [Live schalten](#live-schalten)
5. [Nach der Aktualisierung des Kernels](#nach-der-aktualisierung-des-kernels)

## Die Klasse

Kopieren Sie `kernel/classes/exppageanchors.php` eines 6.0.15-Kernels nach
`extension/<ext>/classes/<ext>pageanchors.php` und benennen Sie die Klasse um, für eine Design-Erweiterung namens
`mysite` in `mysitePageAnchors`. Benennen Sie nur die Klasse um: Jedes `self::` darin bleibt. Fügen Sie dann die
Methode hinzu, die der Listener aufruft:

```php
/**
 * The page filter for a kernel without expPageAnchors. Steps aside when the kernel has it.
 *
 * @param string|object $html
 * @return string|object
 */
public static function backportFilter( $html )
{
    if ( class_exists( 'expPageAnchors' ) )
        return $html;   // the kernel does the work
    $ini = eZINI::instance();
    if ( !$ini->hasVariable( 'PageAnchorSettings', 'PageAnchors' )
         || $ini->variable( 'PageAnchorSettings', 'PageAnchors' ) !== 'enabled' )
        return $html;
    return self::filter( $html );
}
```

`filter()` wandelt schon ein Seitenobjekt, das ein früherer Ausgabefilter weitergegeben hat, in Text um, lässt alles,
was keine HTML-Seite ist, in Ruhe und beachtet `ExcludeLayouts` und die Markierung `<!--exp-anchors:off-->`.

Die `settings/site.ini` des alten Kernels hat keinen Block `[PageAnchorSettings]`. Das ist in Ordnung:
`optionsFromIni()` hat für jede Einstellung einen Standardwert, sodass ein Siteaccess nur setzt, was er ändert.

## Den Filter registrieren

In `settings/siteaccess/<siteaccess>/site.ini.append.php` jedes Siteaccess, der Seitenanker einschaltet:

```ini
[Event]
Listeners[]=response/preoutput@mysitePageAnchors::backportFilter

[PageAnchorSettings]
PageAnchors=enabled
OffsetSelectors[]
OffsetSelectors[]=.site-header
Stylesheet=/extension/mysite/design/mysite/stylesheets/exp_anchors.css
Script=/extension/mysite/design/mysite/javascript/exp_anchors.js
```

**Schreiben Sie die Zeile `Listeners[]` nicht in die `settings/site.ini.append.php` der Erweiterung.** Eine
Design-Erweiterung wird oft von mehreren Installationen oder von mehreren Verzeichnisbäumen einer Installation
geteilt. Jede von ihnen liest diese Zeile; eine, die die Klasse nicht hat (ein älterer Baum, der die Datei nicht
bekommen hat oder dessen Autoload-Array sie nicht kennt), scheitert auf jeder Seite. Das ist einmal passiert: Ein
älterer Baum, der die Erweiterung teilte, beantwortete jede Anfrage mit einem Fehler 500. In den Einstellungen des
Siteaccess erreicht die Zeile nur die Siteaccesses, die dafür bereit sind.

## Das Stylesheet und das Skript

Kopieren Sie `design/standard/stylesheets/exp_anchors.css` und `design/standard/javascript/exp_anchors.js` des
6.0.15-Kernels in die Design-Erweiterung (`design/<design>/stylesheets/` und `design/<design>/javascript/`) und setzen
Sie `Stylesheet` und `Script` wie oben auf ihre Pfade ab dem Web-Root. Ergänzen Sie die Versätze und Farben des
Designs in seinem eigenen Stylesheet ([Seitenanker gestalten](../hilfe/designer/theme-design/seitenanker-gestalten.md)).

## Live schalten

1. Erzeugen Sie die Autoloads der Erweiterungen neu: `php bin/php/ezpgenerateautoloads.php -e`. Wo die Autoload-Datei
   mit anderen Bäumen geteilt wird, fügen Sie nur die neue Zeile für `<ext>PageAnchors` hinzu und lassen den Rest, wie
   er ist.
2. Leeren Sie die INI-Caches auf jedem Knoten: `php bin/php/ezcache.php --clear-tag=ini`; einen gemeinsamen INI-Cache
   einmal, sobald alle Knoten die Dateien haben.
3. Starten Sie Velocity auf jedem Knoten neu (`./console exp:velocity restart`): Es behält das Autoload-Array und die
   Einstellungen seines Aufwärmens.
4. Leeren Sie die Seiten-Caches (`--clear-id=content,template-block,exphttpcache`, Velocitys Antwort-Cache, ein
   vorgelagerter Cache).
5. Testen Sie wie in [Seitenanker testen und Fehler suchen](seitenanker-testen-und-fehlersuche.md).

## Nach der Aktualisierung des Kernels

Sobald der Kernel `expPageAnchors` mitbringt, hängt er seinen eigenen Filter an, wenn `PageAnchors=enabled` ist, und
`backportFilter()` der Rückportierung gibt jede Seite unverändert zurück: Die Seite wird einmal gefiltert, vom Kernel.
Die Einstellungen bleiben gültig, wie sie sind. Später, in einem ruhigen Moment:

- entfernen Sie die Zeile `Listeners[]` aus den Siteaccesses;
- entfernen Sie die Klasse und den Autoload-Eintrag und erzeugen Sie die Autoloads neu;
- lassen Sie `Stylesheet` und `Script` wieder auf die Dateien des Kernels zeigen (oder entfernen Sie die Zeilen für
  die Standardwerte), es sei denn, das Design behält seine eigenen Kopien mit Absicht;
- leeren Sie die INI-Caches und starten Sie Velocity neu.

## Verwandte Seiten

- [Seitenanker](seitenanker.md)
- [Aktualisierung auf 6.0.15: Seitenanker](../bc/6.0/page-anchors.md)
- [site.ini [Event]](../beispiele/ini-einstellungen/site/Event.md)
