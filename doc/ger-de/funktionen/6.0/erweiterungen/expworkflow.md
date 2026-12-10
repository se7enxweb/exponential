# expworkflow: der Workflow-Designer

Diese Seite ist für Administratoren, die redaktionelle Workflows wollen (Prüfung, Freigabe, Übersetzungsprüfung,
zeitgesteuerte Freigaben), und für Entwickler, die darauf aufbauen. `expworkflow` beschreibt einen Workflow als Daten:
Stufen, die Übergänge zwischen ihnen und die Aktionen, die bei einem Übergang laufen. Eine Definition wird in einem
Durchgang geprüft, bevor sie gespeichert wird, jeder Befund nennt die Stufe oder den Übergang, zu dem er gehört, und
die Definition wird über Klasse, Sektion, Teilbaum oder Operation an Inhalte gebunden. Sie wird im Repository des
Kernels ausgeliefert, wie `ezjscore` und `ezoe`, und ist aus, bis sie aktiviert wird. Hinzugekommen in 6.0.15
(2026-12-10). Die vollständige Referenz sind `extension/expworkflow/README.md`, `INSTALL.md`, `USAGE.md` und
`doc/index.md` der Erweiterung (auf Englisch).

## Was sie tut

| Teil | Was |
|---|---|
| Definitionen | Ein JSON-Objekt je Workflow, vor dem Speichern geprüft; Entwürfe, veröffentlichte Versionen, Duplikate, Archiv |
| Bindungen | Über Klasse, Sektion, Teilbaum oder Operation, in dieser Reihenfolge der Genauigkeit |
| Gates | Das Veröffentlichungs-Gate (`content/publish/before`), wahlweise das Änderungs-Gate (Löschen, Verschieben, Verbergen, Ort entfernen) und das Konto-Gate (Registrierung, Aktivierung) |
| Aktionen | `notify`, `hide`, `unhide`, `webhook`, `approval_mail` als expqueue-Jobs; `expai.draft`, `expai.translation.check` und `newsletter.send`, wenn diese Erweiterungen aktiv sind |
| Timer, Rückrufe | Zeitgesteuerte Übergänge, signierte Rückrufe externer Systeme, signierte Freigabelinks in Mails; ausgehende Zustellungen hinter einem Schalter, standardmäßig aus |
| admin4 | Die Liste der Definitionen und der Editor (eine mit AntV X6 gezeichnete Fläche), die Veröffentlichungsübersicht, das Redaktions-Dashboard, Webhooks und ein Reiter **Workflow** in der Inhaltsansicht |
| Kommandozeile | `install-schema`, `install-gate`, `start`, `fire`, `show`, `cancel`, `import`, `import-definition`, `migrate` in `extension/expworkflow/bin/php/` |

## Einschalten

1. `[ExtensionSettings] ActiveExtensions[]=expworkflow` in `settings/override/site.ini.append.php`. Aktionen, Timer
   und die Überwachung von Jobs brauchen `expqueue`; ohne sie arbeitet nur das Veröffentlichungs-Gate.
2. Die Tabellen einmal je Siteaccess anlegen: `php extension/expworkflow/bin/php/install-schema.php -s <siteaccess>`
   (MySQL und MariaDB, PostgreSQL, SQLite, Oracle, MongoDB; `--check` meldet, was fehlt).
3. Das Veröffentlichungs-Gate einsetzen: `php extension/expworkflow/bin/php/install-gate.php -s <siteaccess>`.
4. Die Richtlinien `expworkflow/design` (der Designer), `expworkflow/transition`, `expworkflow/start` und
   `expworkflow/cancel` (eingeschränkt nach Workflow, Übergang, Klasse, Sektion und Teilbaum) vergeben, dazu
   `ezjscore/call` für die Funktionsliste `expworkflow`.
5. `php bin/php/ezpgenerateautoloads.php -e` und die Caches leeren.

Für eine Installation ändert sich nichts, bis diese Schritte erledigt sind; keine Einstellung des Kernels und keine
vorhandene Tabelle wird berührt. Das Zurücknehmen beschreibt `INSTALL.md` der Erweiterung: zuerst die angehaltenen
Instanzen abbrechen, dann die Gate-Ereignisse entfernen.

## Verwandte Seiten

- [Erweiterungen, Themes und Pakete](README.md)
