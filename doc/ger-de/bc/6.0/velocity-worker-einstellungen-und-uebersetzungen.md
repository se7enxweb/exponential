# Upgrade auf 6.0.15: Einstellungen und Übersetzungen, die Velocity-Worker behalten

Ein persistenter Worker von Exponential Velocity bedient Tausende von Anfragen. Exponential 6.0.15 lässt ihn zwei Dinge
über diese Anfragen hinweg behalten, statt sie bei jeder neu zu laden: die Einstellungsdateien jedes Siteaccess (die
INI-Objekte) und die Übersetzungen, die aus den Cachedateien der Übersetzungen gelesen werden. Diese Seite sagt, was sich
für eine bestehende Installation ändert, wie beides korrekt bleibt und wie Sie beides abschalten.

## Kurz gesagt

- **Nichts zu tun.** Beides ist standardmäßig an und ändert nichts unter PHP-FPM, wo ein Prozess eine Anfrage bedient.
- **Einstellungsdateien** (`settings/kernelservices.ini [ContainerSettings] WorkerScope=auto`): Ein Velocity-Worker
  behält die Einstellungsdateien eines Siteaccess jetzt auch dann, wenn der INI-Cache Dateizeiten prüft
  (`EZP_INI_FILEMTIME_CHECK`, der Standard). Die Dateien, aus denen sie gelesen wurden, werden höchstens einmal alle
  `WorkerScopeCheckInterval` Sekunden (2) erneut angesehen: Eine bearbeitete oder entfernte Einstellungsdatei leert den
  Speicher des Workers. Vorher behielt ein Worker sie nur mit `EZP_INI_FILEMTIME_CHECK` false und lud andernfalls jede
  Einstellungsdatei bei jeder Anfrage neu.
- **Übersetzungen** (`settings/site.ini [RegionalSettings] TranslationWorkerCache=enabled`): Ein Kontext, der aus einer
  Cachedatei der Übersetzungen gelesen wurde, wird vom Worker behalten und erneut ausgegeben, solange diese Datei
  unverändert ist.
- **Direkt gelesene Einstellungsdateien** (`{ezini( ..., <file>, <path> )}` in einem Template, die
  `site.ini.append.php` eines anderen Siteaccess) und **die Einstellungen eines anderen Siteaccess**
  (`eZSiteAccess::getIni()`, vom Sprachumschalter verwendet) werden ebenfalls mit den Einstellungen des Workers behalten,
  statt bei jedem Aufruf neu gelesen zu werden.
- Gemessen auf Testinstallationen, dieselbe Seite immer wieder in einem Worker-Prozess ausgeliefert:

  | Was, je Anfrage nach der ersten                           | Vorher                     | Nachher                 |
  |-----------------------------------------------------------|----------------------------|-------------------------|
  | geladene Einstellungsdateien (slash-Demo, Englisch)       | 21 Dateien, etwa 8 ms      | 1 Datei, etwa 0,3 ms    |
  | geladene Einstellungsdateien (ein deutscher Media-Siteaccess) | 26 Dateien, 10 bis 20 ms | 6 Dateien, 4 bis 5 ms |
  | gelesene Cachedateien der Übersetzungen (derselbe Siteaccess) | 7 Dateien, 7 bis 14 ms | 0 Dateien, etwa 1 ms  |

  Gemessen so, wie Exponential Velocity Anfragen bedient: Zwischen zwei Anfragen wird jede statische Klassenvariable auf
  ihren Wert aus dem Warm-up zurückgesetzt (`Q_WebServer_Snapshot::restoreStatics()`), und nur die globalen Variablen,
  die Velocity behält, überdauern.

  Unter Last wachsen die Einsparungen mit der Latenz des Dateisystems; ein ausgelasteter Server maß vorher 128 ms für
  das Laden der Einstellungen und 75 ms für das Laden des Übersetzers für eine Seite.

## Einstellungsdateien: WorkerScope

`settings/kernelservices.ini`, Abschnitt `[ContainerSettings]`:

| WorkerScope | Die Einstellungsdateien eines Siteaccess werden |
|---|---|
| `auto` (Standard) | behalten wie mit `enabled`, wenn `EZP_INI_FILEMTIME_CHECK` false ist; andernfalls in einem Velocity-Worker behalten wie mit `checked`; unter PHP-FPM nicht behalten |
| `enabled` | behalten bis zum nächsten Kompilieren der Kernel-Dienste, Leeren des INI-Caches (`ezcache.php --clear-tag=ini`), Deploy (`exp:velocity deploy`) oder Neustart |
| `checked` | behalten wie mit `enabled`, und ihre Dateien werden höchstens einmal alle `WorkerScopeCheckInterval` Sekunden erneut angesehen |
| `disabled` | nie behalten |

`WorkerScopeCheckInterval=2` (Sekunden; 0 sieht bei jeder Anfrage nach).

Wie es korrekt bleibt:

- Der Speicher gehört zu einer Generation der kompilierten Kernel-Dienste. Ein Kompilieren, ein Leeren des INI-Caches
  und ein Deploy (auch der, den ein Upgrade ausführt) beginnen eine neue Generation, und die nächste Anfrage jedes
  Workers leert seinen Speicher.
- Mit `checked` kennt jedes behaltene INI-Objekt die Dateien, aus denen es gelesen wurde (`eZINI::$InputFiles`,
  einschließlich der Dateien und Verzeichnisse seiner `[Include ...]`-Zeilen), und wann (`eZINI::$LoadedAt`). Eine Datei,
  die weg ist oder zu oder nach diesem Zeitpunkt geändert wurde, leert den ganzen Speicher, mit allem, was aus den
  Einstellungen abgeleitet wurde (`expKernelServiceScope::memo()`, zum Beispiel die Verzeichnisse der Übersetzungen).
- Jeder Siteaccess, und jeder Zustand der Override-Verzeichnisse, hat einen eigenen Speicher; ein Worker, der viele Hosts
  und Siteaccesses bedient, gibt nie die Einstellungen eines Siteaccess an einen anderen.
- Der Speicher liegt in `$GLOBALS['expKernelServicesWorker']`, der einen globalen Variable, die Velocity für den Kernel
  behält. Jede Anfrage bekommt Kopien, daher bleibt eine zur Laufzeit geänderte Einstellung (`setVariable()`) in ihrer
  Anfrage; ein `save()` leert den Speicher.
- Von einem Aufrufer eingeschleuste Einstellungen (`ezpKernelWeb` `injected-settings`) schalten den Speicher für diese
  Anfrage ab.

## Direkt gelesene Einstellungsdateien und die Einstellungen anderer Siteaccesses

- `eZINI::instance( $file, $path, null, null, null, true )` (ein direktes Lesen einer Datei, das `{ezini()}` ausführt,
  wenn es einen Pfad bekommt) wird im Einstellungsspeicher des Workers behalten, solange einer angehängt ist, unter der
  Generation, und jeder Aufrufer bekommt eine Kopie. Die Dateiprüfung von `checked` deckt auch diese Objekte ab. Ohne
  angehängten Speicher (PHP-FPM, die Kommandozeile, `WorkerScope=disabled`, eine Anfrage mit eingeschleusten
  Einstellungen) baut jeder Aufruf sein eigenes Objekt, wie bisher.
- `eZSiteAccess::getIni( $siteAccess, $file )` für einen anderen Siteaccess als den aktuellen baut die Einstellungen
  dieses Siteaccess (seine `site.ini`, seine Erweiterungen) einmal je Einstellungszustand und behält sie im Memo des
  Workers (`expKernelServiceScope::memo()`, mit dem Einstellungszustand und den Override-Verzeichnissen des aktuellen
  Siteaccess als Schlüssel); jeder Aufrufer bekommt eine Kopie.

## Übersetzungen: TranslationWorkerCache

`settings/site.ini`, Abschnitt `[RegionalSettings]`: `TranslationWorkerCache=enabled` (oder `disabled`).

Wie es korrekt bleibt:

- Die Einträge liegen im Speicher des Workers (`expKernelServiceScope::$translations`, in
  `$GLOBALS['expKernelServicesWorker']`), dem einen Ort, den Velocity zwischen Anfragen nicht zurücksetzt: Es setzt jede
  statische Klassenvariable auf ihren Wert aus dem Warm-up zurück, daher wäre ein Speicher in einer statischen Variable
  bei jeder Anfrage leer.
- Ein Eintrag ist der Pfad einer Cachedatei der Übersetzungen, mit der Änderungszeit, der Statusänderungszeit, der Größe
  und dem Inode dieser Datei zum Zeitpunkt des Lesens. Er wird nur ausgegeben, solange die Datei noch alle vier Werte
  hat, geprüft (ein `stat()`, nachdem der Stat-Cache geleert wurde) jedes Mal, wenn der Übersetzer nach diesem Kontext
  fragt. Eine neu gebaute oder entfernte Cachedatei (`ezcache.php --clear-tag=translation`, ein Deploy, ein anderer
  Prozess, der sie neu baut) wird sofort neu gelesen.
- Der Pfad nennt das Cacheverzeichnis der Website, die Quellen der Übersetzungen (Repository, Erweiterungen,
  Ausweichsprachen) und die Locale, daher teilen sich Websites und Siteaccesses mit anderen Übersetzungen nie einen
  Eintrag.
- Der Übersetzer fragt weiterhin zuerst, ob der Cache gültig ist (die Ablaufzeit des Übersetzungscaches und, mit
  `TranslationCheckMTime`, die Zeiten der `.ts`-Dateien), genau wie bisher.
- `eZTSTranslator::expireCache()` vergisst den Speicher seines Prozesses. Höchstens 4000 Dateien werden je Worker
  behalten.
- Nicht mit dem Cluster-Dateihandler (DFS): Die Cachedateien werden wie bisher über den Cluster gelesen.

## Warum es sicher war, sie zu behalten

Das Warm-up von Velocity und sein globales Aufräumen gibt es, weil Zustand, der aus einer Anfrage behalten wurde, in eine
andere durchsickerte (ein kompiliertes Template der Administration, mit dem öffentlichen Design gebaut, doppelt
registrierte Event-Listener). Keiner der beiden Speicher hier behält etwas aus einer Anfrage: Einstellungen und
Übersetzungen sind der Inhalt von Dateien, mit allem als Schlüssel, was die Datei auswählt, und vor der Verwendung gegen
die Datei geprüft.

## Dateien

- `kernel/classes/expkernelservices.php` (`workerScopeMode()`, `persistentWorker()`, `checkWorkerStore()`)
- `kernel/classes/expkernelservicescope.php` (`$iniCheckedAt`)
- `lib/ezutils/classes/ezini.php` (`$InputFiles`, `$LoadedAt`, `storedFilesChanged()`)
- `lib/ezi18n/classes/eztranslationcache.php` (die Übersetzungen im Speicher des Workers), `lib/ezi18n/classes/eztstranslator.php`
- `lib/ezutils/classes/ezini.php` (`instance()`: direkte Lesezugriffe im Speicher), `kernel/classes/ezsiteaccess.php`
  (`getIni()`, `buildIni()`)
- `settings/kernelservices.ini`, `settings/site.ini`
- Test: `tests/tests/kernel/classes/expVelocityWorkerSettingsTest.php` (ohne Datenbank)
