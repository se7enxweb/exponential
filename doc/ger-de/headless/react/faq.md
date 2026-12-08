# FAQ für Entwicklung und Betrieb

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Kurze Antworten auf die Fragen, die am häufigsten aufkommen, wenn ein Team `react_media` betreibt oder erweitert. Jede
Antwort verweist auf die Seite mit den Einzelheiten.

## Betrieb

**Fällt die Site aus, wenn Node.js stoppt?**
Nein. Die Front (die nginx-Route von vcc, das Velocity-Modul `node` oder das nginx-Snippet) liefert für jede Anfrage,
die der Dienst nicht beantworten kann, das PHP-Design media: abgelehnte Verbindung, Zeitüberschreitung, jeder 5xx oder
eine Ablehnung. Siehe [Zustand und Überwachung](zustand-und-ueberwachung.md).

**Welche Node.js-Version?**
22 oder neuer; die CI testet 22 und 24, und vcc bevorzugt 24, dann 22. Der gebaute Dienst braucht kein
`node_modules`.

**Muss ich nach einer Änderung an `site.config.json` neu starten?**
Nein. Die Datei wird neu gelesen, wenn sich ihr Änderungszeitpunkt ändert. Ein neuer Build (`ssr/dist`) und eine
geänderte Umgebungsvariable brauchen dagegen einen Neustart.

**Wo liegt der Seitencache?**
Im Prozess des Dienstes und auf der Festplatte in `EXP_SSR_CACHE_DIR` (standardmäßig `var/react-ssr-cache` der
Installation), beim Start gelesen. Such- und Fehlerseiten bleiben nur im Speicher.

**Wie leere ich ihn?**
`curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'` auf jedem Knoten. Seiten werden markiert und neu gerendert;
bis dahin wird die alte Kopie ausgeliefert.

**Leeren `exp:velocity deploy` oder `ezcache.php` die SSR-Caches?**
Nein. Sie leeren die Caches des Kernels. Leeren Sie danach den Dienst, oder lassen Sie es den Webhook des Kernels bei
der nächsten Veröffentlichung erledigen.

## Warum PHP, warum React

**Woran erkenne ich, wer geantwortet hat?**
`X-Exp-Render: react-ssr` oder `php-fallback` in der Antwort; auf dem Knoten `X-Exp-SSR-Reason` vom Dienst. Siehe
[Warum antwortete PHP?](warum-php-antwortete.md).

**Warum kommt eine Seite mit `?utm_source=...` von PHP?**
Der Dienst lehnt jeden Query-String ab (Grund `query`), außer auf der Suchseite, die ihn wie media ignoriert.

**Warum kommen seitenweise Adressen wie `/(offset)/12` von PHP?**
View-Parameter gehören PHP (Grund `view parameters`), außer auf der Suchseite.

**Warum sehen angemeldete Redakteure dieselbe Seite wie Besucher?**
Seiten werden aus anonymen Lesezugriffen gerendert und dürfen geteilt werden; ein angemeldeter Besucher bekommt
dasselbe HTML mit `private, no-store`, und der Editor-Chunk ergänzt im Browser die Inline-Bearbeitung.

## Sicherheit

**Kann der Dienst Inhalte ändern?**
Nein. Er rendert nur `GET` und `HEAD`; jedes Formular sendet an den Kernel. Der Inline-Editor läuft im Browser mit der
eigenen Sitzung des Redakteurs und dem Formular-Token der Sitzung.

**Brauche ich einen öffentlichen Leseschlüssel?**
Meist nicht. Mit API-Antwortcache und Webhook bleibt der Dienst deutlich unter der anonymen Grenze. Ein Schlüssel gibt
ihm eine eigene Grenze, umgeht aber den Antwortcache. Siehe
[Der öffentliche Leseschlüssel](oeffentlicher-leseschluessel.md).

**Warum antwortet das Speichern im Inline-Editor mit 405?**
Der Request Shield erlaubt `POST` dort erst, wenn die Site eine Regel ergänzt. Siehe
[Der Request Shield und der SSR-Dienst](request-shield-zusammenspiel.md).

## Updates

**Ein Composer- oder xne-Update hat die Site ohne React hinterlassen. Warum?**
Updates bringen die Quellen der Erweiterung, nicht `ssr/dist`. Der Upgrade-Schritt `expReactUpgradeStepSsrBundle`
legt das festgelegte Release-Paket während `./console exp:upgrade --apply` zurück, das xne ausführt. Ein eigener Build
wird nie ersetzt.

**Der Upgrade-Schritt erscheint nicht in `exp:upgrade`. Warum?**
Erweiterungsschritte kommen aus der `upgrade.ini` aktiver Erweiterungen. Ist `sevenx_themes_react` nur in einem
Siteaccess eingeschaltet (`ActiveAccessExtensions[]`), liest die Konsole seine Einstellungen nicht. Aktivieren Sie die
Erweiterung in `ActiveExtensions[]`.

**Kann ein Dienst mehrere Siteaccesses (Sprachen) bedienen?**
Ein Dienst rendert einen Siteaccess (`EXP_SSR_SITEACCESS`) unter einem Präfix. Betreiben Sie einen Dienst je
Siteaccess, jeweils mit eigenem Port, Präfix und Cache-Verzeichnis, und teilen Sie Valkey mit je einem eigenen
`EXP_SSR_VALKEY_PREFIX`.

## Entwicklung

**Wo fange ich an, einen Seitentyp zu portieren?**
[Einen Seitentyp portieren: die Methode](portieren-ueberblick.md), dann das Paritäts-Gate.

**Wie erreichen die Tests den Code?**
Sie importieren den Build (`dist/*.js`), deshalb baut `npm test` zuerst. Halten Sie Logik rein in `lib.ts`.

## Siehe auch

- [Fehlersuche: Symptome und Lösungen](fehlersuche.md)
- [Referenz: Umgebungsvariablen](referenz-umgebungsvariablen.md)
- [Referenz: Konsolenbefehle](referenz-konsolenbefehle.md)
