# Klassen-Overrides aus Erweiterungen: was sich für bestehende Installationen ändert (6.0.15)

Der Override-Scan des Kernels (`php bin/php/ezpgenerateautoloads.php -o`) ist zu Overrides für die ganze Installation
gewachsen. Die Anleitung ist [Klassen-Overrides aus Erweiterungen](../../funktionen/6.0/klassen-overrides-aus-erweiterungen.md).
Für eine Installation ohne Override ändert sich nichts: Die erzeugten Arrays sind dieselben, und die Reihenfolge der
Autoloader ist dieselbe.

Englische Fassung: [Autoload overrides: what changed for existing installations](../../../eng-us/bc/6.0/autoload-overrides.md).

## Was sich geändert hat

1. **Der Override-Scan liest nur aktive Erweiterungen.** Vorher las er jeden Ordner unter den Erweiterungswurzeln,
   aktiv oder nicht. Eine Kopie einer Kernel-Klasse in einer inaktiven Erweiterung ist kein Override mehr. Wenn Sie
   sich auf eine verlassen haben, tragen Sie die Erweiterung in `ActiveExtensions` ein (oder in die
   `ActiveAccessExtensions` eines Siteaccess). `./console exp:autoload:overrides check` listet die Overrides, die
   inaktive Erweiterungen noch enthalten.
2. **Wenn die aktiven Erweiterungen nicht gelesen werden können, wird kein Override geschrieben**, mit einer Warnung,
   statt jeden Ordner zu lesen.
3. **Die Reihenfolge ist festgelegt.** Von zwei Kopien einer Klasse gewinnt die zuerst registrierte: die globalen
   aktiven Erweiterungen, dann die `ActiveAccessExtensions` jedes Siteaccess in der Reihenfolge von
   `AvailableSiteAccessList`, dann innerhalb einer Erweiterung der niedrigere Pfad. Das Erweiterungs-Array (`-e`)
   verwendet dieselbe Reihenfolge vor den inaktiven Erweiterungen. Zwei Kopien sind ein Hinweis, nie ein Fehler.
4. **Composer-Klassen und Klassen anderer Erweiterungen können überschrieben werden**, unter dem bestehenden Schalter
   `EZP_AUTOLOAD_ALLOW_KERNEL_OVERRIDE`. Klassen im eigenen `vendor/` einer Erweiterung sind nie Overrides.
5. **Ein neuer Loader, `expOverrideAutoloader`, wird vor Composer registriert**, wenn der Schalter an ist und das
   Override-Array eine Klasse nennt. Ohne Overrides wird er nicht registriert.
6. **`var/autoload/ezp_override_state.php`** wird neben das Override-Array geschrieben, mit der Prüfsumme jeder Datei,
   die ein Override ersetzt. Eine geänderte Datei ist eine Warnung im Generator, in `exp:velocity deploy` und im
   Doktor; sie blockiert nie.
7. **`exp:velocity deploy`** erzeugt das Override-Array (nach dem Kernel-Array von `--kernel`) und führt
   `./console exp:autoload:overrides check --quick` aus. Ein FAIL hält das Deployment an. Beide Schritte entfallen,
   wenn `EZP_AUTOLOAD_ALLOW_KERNEL_OVERRIDE` aus ist.

## Was zu tun ist

- Führen Sie nach dem Update einmal `./console exp:autoload:overrides check` aus. Ein Override-Array, das eine frühere
  Version geschrieben hat, hat keine Zustandsdatei; erzeugen Sie es mit `php bin/php/ezpgenerateautoloads.php -o` neu
  (oder deployen Sie).
- Sonst nichts: keine Einstellung, keine Änderung an einer `composer.json`.
