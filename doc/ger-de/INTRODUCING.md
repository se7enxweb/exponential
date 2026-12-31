# Einführung in Exponential
![Exponential - Powered by SQLite Logo](https://github.com/user-attachments/assets/b16a5e96-7483-4e83-b658-ac4fe92e84b8)
<img width="1200" height="693" alt="MongoDB-exp" src="https://github.com/user-attachments/assets/ef51c832-149e-4742-8b41-6f2c07ea6b6b" />
![Exponential - Project Logo](https://github.com/user-attachments/assets/c2f9e973-0b4f-4e58-ac76-f0308775e3c1)

Diese Seite stellt Exponential vor: was es ist und woher es kommt, was es kann, die Editionen und Distributionen, wie
es aufgebaut ist, die Produkte darum herum und die Community dahinter. Sie ist die ausführliche Fassung der README des
Projekts. Für die erste Stunde mit einer Installation lesen Sie [Erste Schritte](GETTING_STARTED.md); für jede
Einzelheit einer Installation [Exponential 6.0 installieren](INSTALL.md).

## Inhalt

1. [Kurz gefasst](#kurz-gefasst)
2. [Was ist Exponential?](#was-ist-exponential)
3. [Die Geschichte des Projekts](#die-geschichte-des-projekts)
4. [Die wichtigsten Funktionen von Exponential](#die-wichtigsten-funktionen-von-exponential)
5. [Exponential Intelligence (neu!)](#exponential-intelligence-neu)
6. [Exponential Layouts (revolutionär)](#exponential-layouts-revolutionär)
7. [Das Ökosystem](#das-ökosystem)
8. [Die Architektur im Überblick](#die-architektur-im-überblick)
9. [Wie Exponential ausgeliefert wird](#wie-exponential-ausgeliefert-wird)
10. [Voraussetzungen](#voraussetzungen)
11. [Plattformen](#plattformen)
12. [Datenbanken](#datenbanken)
13. [Installation](#installation)
14. [Editionen und Distributionen](#editionen-und-distributionen)
15. [Die Dokumentation von Exponential](#die-dokumentation-von-exponential)
16. [Community](#community)
17. [Lizenz](#lizenz)
18. [Copyright](#copyright)

## Kurz gefasst

- **Was es ist.** Ein quelloffenes Content-Management-System und eine PHP-Anwendungsplattform: CMS, Digital
  Experience Platform und E-Commerce-System in einer Installation, mit einem Inhaltsmodell, das Sie selbst festlegen.
- **Woher es kommt.** Exponential setzt den Legacy-Kernel von eZ Publish fort, dessen Code bis 1999 zurückreicht. 7x
  hat das Projekt 2023 übernommen; seit August 2025 heißt das Produkt Exponential.
- **Wo es läuft.** Linux, macOS und Windows; PHP 8.0 bis 8.6 (7.4 ohne Unterstützung nutzbar); SQLite, PostgreSQL,
  MongoDB, MariaDB, Oracle, MySQL und Microsoft SQL Server; hinter jedem Webserver oder auf seinem eigenen
  Anwendungsserver, Exponential Velocity.
- **Was dazugehört.** Exponential Intelligence (ein Schreibassistent, der nur Entwürfe schreibt), Exponential Layouts
  (ein visueller Seitenbaukasten), ein Audit-Protokoll, der Content Finder, Content Jobs, eine Job-Warteschlange und das
  Hilfezentrum, das Sie gerade lesen.
- **Lizenz.** Freie Software unter der GNU General Public License, Version 2 oder jeder späteren Version
  (GPL-2.0-or-later). Die Dokumentation steht unter der GNU Free Documentation License 1.3 oder später.

## Was ist Exponential?

### Neuerungen in Exponential
Exponential (die Anwendung, um die es geht) wird Benutzern in aller Welt über einen Webserver ausgeliefert. Es läuft
hinter jedem der üblichen Server, und seit 6.0.15 bringt es außerdem einen eigenen mit, **Exponential Velocity**, der
deutlich schneller ist. Siehe [Wie Exponential ausgeliefert wird](#wie-exponential-ausgeliefert-wird) weiter unten.

**Seit 6.0.15 ist der Internet- und Webanwendungsserver Velocity Teil von Exponential.** Die `composer.json` im
Wurzelverzeichnis verlangt `se7enxweb/exponential-velocity` (`~0.0.4.57`); er ist kein bloßer Vorschlag mehr, also hat
ihn jede Installation, auf jedem PHP, auf dem Velocity läuft (8.0 und später, einschließlich des mitgelieferten PHP von
Red Hat Enterprise Linux 9; er kommt über das Metapaket `se7enxweb/exponential-php-floor`, das ihn unter PHP 7.4
weglässt). Das ist ein Wendepunkt für das Projekt: ein Grundstein, ein Schlussstein und eine neue Stufe der
Integration des Anwendungssystems, die schon im Kernprodukt standardmäßig noch mehr Funktionen bietet. Exponential ist
eine vollständig arbeitende Einheit und nicht nur ein Framework: ein Stack für die schnelle Anwendungsentwicklung
(RAD) für Internetanwendungen, der CMS, Digital Experience Platform und E-Commerce-System in einer Installation ist.
Siehe [Velocity ist Teil von Exponential 6.0.15](hilfe/velocity-ist-teil-von-exponential-6-0-15.md).

Mit allen gängigen und verfügbaren PHP-Erweiterungen wie SQLite3 brauchen Benutzer von Exponential 6 keinen eigenen
Datenbankserver mehr.

Unter PHP verlangen wir Composer, um die Software von Exponential zu installieren, und keine weitere Software, um die
Anwendung zu betreiben. Das ist eine bemerkenswerte Verbesserung des Kernels von Exponential.

Die Linie 6.0.15 bringt unter vielem anderen (die vollständige Liste steht im
[Changelog von 6.0.15](../changelogs/6.0/6.0.15.md)):

- **[Exponential Intelligence](#exponential-intelligence-neu)**, einen Schreibassistenten in der
  Administrationsoberfläche, der Entwürfe schreibt, nie von selbst veröffentlicht und mit gehosteten Anbietern in den
  USA oder der EU oder mit einem Modell auf Ihrem eigenen Server arbeitet.
- **[Exponential Layouts](#exponential-layouts-revolutionär)**, einen visuellen Seitenbaukasten: Layouts, Zonen und
  Blöcke, die Redakteure anordnen, und Regeln, die entscheiden, welche Seiten sie erhalten.
- **Ein manipulationssicheres Audit-Protokoll** mit Konsole, Diagrammen, Alarmen, gestreamten und im Hintergrund
  laufenden Exporten und Kanälen von Erweiterungen ([Anleitung zum Audit](bc/6.0/audit.md)).
- **Den Content Finder** (Setup > Content finder): Finden Sie den Inhalt hinter einer ID, einer Remote-ID, einem
  URL-Alias, einer Seitenadresse oder einem Dateipfad und handeln Sie im Rahmen Ihrer Rechte
  ([Funktion](funktionen/6.0/inhalts-finder.md)).
- **Content Jobs und eine Job-Warteschlange**: Große Löschungen, Kopien, Verschiebungen, Paketinstallationen und
  Audit-Exporte laufen im Hintergrund ([Content Jobs](bc/6.0/inhaltsjobs.md)); die Job-Warteschlange `expqueue` führt
  die eingereihten Arbeiten von Erweiterungen aus ([expqueue](funktionen/6.0/erweiterungen/expqueue.md)).
- **Pakete von Anfang bis Ende** unter Setup > Packages: jeder Upload geprüft, Installationen im Hintergrund oder als
  Entwürfe, ein JSON-Paketformat neben dem klassischen ([Anleitung zu Paketen](anleitungen/pakete.md),
  [JSON-Format](bc/6.0/package-json-format.md)).
- **Mehr als 360 Locales**, über 300 davon neu: Inhalte auf Bengalisch, Urdu, Persisch, Vietnamesisch, Swahili,
  Rumänisch, Tibetisch, Jiddisch, Latein und fast jeder anderen Schriftsprache der Welt, mit ihren Datums-, Zahlen- und
  Währungsformaten, für jedes bewohnte Land und Gebiet; die Administration in mehr als 150 Sprachen, alle vollständig
  (die aktuellen Zahlen stehen oben in [Sprachen](sprachen.md)); Sprachen, die von rechts nach links geschrieben
  werden, erhalten `dir="rtl"` in Inhalten und Administration ([Rechts nach links](funktionen/6.0/rechts-nach-links.md)).
- **Keine feste Höchstzahl an Inhaltssprachen** auf dem Hauptzweig (6.0.15): 62 davon können Hauptsprache von Inhalten
  sein, jede weitere ist eine Sprache für Übersetzungen und wird einmal eingeschaltet
  ([mehr als 62 Sprachen](anleitungen/inhaltssprachen.md#13-mehr-als-62-sprachen)).
- **Microsoft SQL Server und Azure SQL** auf einem eigenen Treiber des Kernels (`expSQLServerDB`), mit Einträgen in den
  Installationsprogrammen und einem DFS-Cluster-Backend, getestet mit SQL Server 2017, 2019, 2022 und 2025 und unter
  Windows ([SQL-Server-Treiber](funktionen/6.0/sqlserver-datenbanktreiber.md)).
- **Velocity unter Windows**: Ein portabler Worker-Pool (Velocity 0.0.4.63 und später) betreibt dauerhafte
  PHP-Worker, wo es kein `fork()` gibt, getestet mit Windows Server 2022 und 2025
  ([Exponential unter Windows](hilfe/exponential-unter-windows.md)).
- **MariaDB, MySQL, PostgreSQL, SQLite, Oracle, MongoDB und SQL Server** auf einem Kernel, PHP 8.0 bis 8.6 (PHP 7.4
  ohne Unterstützung nutzbar), und den mitgelieferten Anwendungsserver Exponential Velocity, seit 6.0.15 Teil von
  Exponential (verlangt in `~0.0.4.57`; er läuft auch unter PHP 8.0, beantwortet HEAD über HTTP/2 nur mit seinen
  Headern und lässt beim Beenden seine Verbindungen auslaufen).

### Was Exponential Endanwendern beim Bau von Websites bietet

Exponential ist ein professionelles PHP-Anwendungsframework mit fortgeschrittenen CMS-Funktionen
(Content-Management-System). Als CMS ist sein bemerkenswertestes Merkmal das vollständig anpassbare und erweiterbare
Inhaltsmodell. Es eignet sich auch als Plattform für allgemeine PHP-Entwicklung und erlaubt Ihnen, professionelle
Internetanwendungen schnell zu entwickeln.

Übliche CMS-Funktionen wie Nachrichten, E-Commerce und Foren sind eingebaut und sofort nutzbar. Seine eigenständigen
Bibliotheken lassen sich für plattformübergreifende, sichere und datenbankunabhängige PHP-Projekte verwenden.

Exponential ist unabhängig von Datenbank, Plattform und Browser. Weil es im Browser bedient wird, lässt es sich von
überall nutzen und pflegen, wo Sie Zugang zum Internet haben.

(In Exponential Platform 5.x und Ibexa OSS als `legacy` bezeichnet)

### Exponential heute

Exponential ist ein modernes Content-Management-System, das dort läuft, wo Ihre Organisation ohnehin arbeitet:

- **Linux, macOS und Windows.** Windows ist eine vollwertige Plattform: das offizielle PHP für Windows mit IIS, Apache
  oder Exponential Velocity, auf Windows Server 2022 und 2025 und auf Windows 10 und 11
  ([Exponential unter Windows](hilfe/exponential-unter-windows.md)).
- **Aktuelles PHP**: PHP 8.0 bis 8.6 unterstützt, PHP 7.4 ohne Unterstützung nutzbar
  ([warum 7.4](hilfe/warum-exponential-php-7-4-unterstuetzt.md)).
- **Sieben Datenbanken auf einem Kernel**: SQLite (ganz ohne Server), PostgreSQL 13 bis 19, MongoDB, MariaDB, Oracle,
  MySQL und, neu in 6.0.15, **Microsoft SQL Server 2017 bis 2025 und Azure SQL** ([Datenbanken](#datenbanken)).
- **Clustering mit einem Befehl**: `exp:cluster:enable` macht eine Website zu einem DFS-Cluster, dessen
  Datei-Metadaten in der eigenen Datenbank der Website liegen, mit einem Metadaten-Backend für jede unterstützte
  Engine ([Cluster-Modus](#cluster-modus-auf-jeder-plattform)).
- **Exponential Velocity**, der Anwendungsserver, der mit Exponential ausgeliefert wird, unter Linux, macOS und
  Windows ([Wie Exponential ausgeliefert wird](#wie-exponential-ausgeliefert-wird)).

Noch auf einer alten Datenbank? [Weg von einer alten Datenbank](hilfe/weg-von-einer-alten-datenbank.md) zeigt, warum und
wie Sie eine Website auf eine aktuelle Engine umziehen.

## Die Geschichte des Projekts

Exponential ist das jüngste Kapitel einer Codebasis, die 1999 begann:

| Jahr | Was geschah |
|---|---|
| 1999 - 2002 | eZ Systems startete eZ publish in Norwegen; 1.0 erschien 2000, danach folgte die Linie 2.x. |
| 2002 - 2007 | Die Neuentwicklung, aus der eZ publish 3 wurde, begann am 2. September 2002 mit dem ersten Commit dieses Repositorys; 3.0 brachte die Architektur aus Kernel, Modulen und Templates, die dieser Code bis heute hat. |
| 2007 - 2014 | eZ Publish 4 brachte PHP 5; ab Version 5 lief ein Symfony-Stack neben dem alten Kernel, der von da an Legacy-Kernel hieß. Die letzten Versionen von eZ Systems erschienen 2014. |
| 2015 - 2021 | eZ Platform ersetzte bei eZ Systems (2020 in Ibexa umbenannt) den Legacy-Kernel; dieser lebte in weiteren Versionen von `ezsystems/ezpublish-legacy` und in einem Fork von Netgen weiter. |
| 2023 | se7enxweb, die GitHub-Organisation von 7x, forkte den Legacy-Kernel und übernahm seine Entwicklung. |
| 2024 | 6.0.0 wurde am 1. Januar 2024 stabil, mit einem SQLite-Treiber. |
| 2025 | Unterstützung für PHP 8.4 und 8.5; im August 2025 (6.0.10) wurde das Produkt in Exponential umbenannt. |
| 2026 | MongoDB, Velocity, das Design admin4, das Hilfezentrum, die Exponential Foundation als Inhaberin des Copyrights und die Linie 6.0.15. |

Der alte Produktname erscheint auf dieser Seite nur als Geschichte. Die vollständige Darstellung mit ihren Quellen ist
[Geschichte von Exponential (1999 - 2026)](HISTORY.md); die Branches stehen in [Branch-Geschichte](branch-uebersicht.md).

### Hinweis des Exponential-Projekts: 2025.08.12

„Bitte beachten Sie: Dieses Projekt ist nicht mit der ursprünglichen Software eZ Publish oder ihrem ursprünglichen
Entwickler eZ Systems oder Ibexa verbunden.“

### Der Stand des Exponential-Projekts

**Exponential hat sein Lebensende im Jahr 2021 überstanden und lebt weiter. Die aktuellen Versionen zielen vor allem
darauf, die Anforderungen für aktuelle Versionen der Sprache PHP zu erfüllen, etwa PHP 8.2, 8.3, 8.4, 8.5, 8.6 und
darüber hinaus PHP 9.**

### Wer ist 7x

[7x](https://se7enx.com) ist das nordamerikanische Unternehmen, das 2025 den fortgesetzten allgemeinen Einsatz, die
Unterstützung, die Entwicklung, das Hosting und das Design des quelloffenen Enterprise-Content-Management-Systems
Exponential vorantreibt.

7x unterstützt seit über 24 Jahren Kunden und Projekte mit Exponential-Websites. 2023 übernahm 7x die Leitung des
Projekts und seiner Entwicklung, seiner Unterstützung, seiner Verbreitung und des Wachstums seiner Community.

7x ist ein ernsthaftes Unternehmen, das die gemeinschaftliche Open-Source-Arbeit anführt, um Exponential und seine
verfügbaren Ressourcen für die Community zu verbessern, damit Benutzer die Plattform weiter einsetzen und das Beste an
Webanwendungen, Websites und Headless-Anwendungen in der Cloud liefern können.

Vor 2022 hieß 7x Brookins Consulting und war in den vergangenen 24 Jahren die hörbarste führende Stimme der aktiven
Exponential-Community und ihrer Portale.

## Die wichtigsten Funktionen von Exponential

- Benutzerdefinierte Inhaltsklassen und -objekte
- Versionsverwaltung
- Fortgeschrittene Mehrsprachigkeit
- Eingebaute Suchmaschine
- Trennung von Inhalt und Darstellungsschicht
- Fein abgestuftes, rollenbasiertes Berechtigungssystem
- Freigabe von Inhalten und geplante Veröffentlichung
- Unterstützung mehrerer Websites
- Multimedia-Unterstützung mit automatischer Umwandlung und Skalierung von Bildern
- RSS-Feeds
- ATOM-Feeds
- iTunes-RSS-Feeds
- OPML-Feeds
- Kontaktformulare
- Fortgeschrittene E-Commerce-Shops (eingebaut)
- Flexibles Workflow-Management
- Volle Unterstützung für Unicode
- Erweiterbare Template-Engine
- Eine Headless-CRUD-REST-API
- Eine Datenbank-Abstraktionsschicht für, in der bevorzugten Reihenfolge, SQLite 3 (Voreinstellung), PostgreSQL,
  MongoDB, MariaDB, Oracle und MySQL
- MVC-Architektur
- Unterstützung der neuesten Bild- und Videoformate (webp, webm, png, jpeg usw.)
- Unterstützung hochverfügbarer und skalierbarer Konfigurationen (Cluster aus mehreren Servern)
- Bibliothek zum Verarbeiten und Parsen von XML
- Bibliothek für SOAP-Kommunikation
- Bibliotheken für Lokalisierung und Internationalisierung
- Mehrere weitere wiederverwendbare Bibliotheken
- SDK (Software Development Kit)
  und vollständige Dokumentation
- Ein Schreibassistent für Redakteure, Exponential Intelligence, der nur Entwürfe schreibt (siehe unten)
- Ein visueller Seitenbaukasten, Exponential Layouts, mit Regeln, die Layouts Inhalten zuordnen (siehe unten)
- Ein manipulationssicheres Audit-Protokoll mit Konsole, Alarmen, Exporten und Kanälen für Erweiterungen
- Ein Content Finder, der Inhalte über ID, Remote-ID, URL-Alias, Seitenadresse oder Dateipfad findet
- Content Jobs im Hintergrund und eine Job-Warteschlange für große Vorgänge und eingereihte Arbeit
- Inhaltspakete im klassischen oder einem JSON-Format, beim Upload geprüft, im Hintergrund oder als Entwürfe
  installiert
- Ein eigener Internet- und Webanwendungsserver, Exponential Velocity, seit 6.0.15 Teil von Exponential und mit jeder
  Kopie installiert, neben Apache, Nginx, FrankenPHP und den anderen
- Eine Plugin-API mit Tausenden quelloffener Erweiterungen, darunter:
    - Bewertung und Kommentierung von Inhalten
    - Verwaltung von Landing Pages
    - fortgeschrittene Suchmaschine
    - WYSIWYG-Rich-Text-Editor
    - Bearbeitung von Inhalten direkt auf der Website
    - Geolokalisierung von Inhalten

## Exponential Intelligence (neu!)

**Exponential Intelligence ist ein Schreibassistent, der in die Administrationsoberfläche eingebaut ist.**
Redakteure bitten in natürlicher Sprache um neue Inhalte oder Änderungen („Schreibe drei kurze Artikel über unsere
Frühlingsveranstaltungen unter diesem Ordner“, „Schreibe die Einleitung dieses Artikels neu, kürzer“). Der Assistent
schlägt nach, was er braucht (Klassendefinitionen, den aktuellen Inhalt, den Inhaltsbaum darum herum), und schreibt
**Entwürfe**, als der angemeldete Redakteur und mit dessen eigenen Berechtigungen.

Er ist die Erweiterung [`se7enxweb/expai`](https://github.com/se7enxweb/expai) (Version
[0.0.1.0](https://github.com/se7enxweb/expai/releases/tag/v0.0.1.0)), seit 6.0.15 in `composer.json` verlangt; jede
Installation hat ihn also in `extension/expai`. **Eine neue Installation aktiviert ihn standardmäßig**: Das
Installationsprogramm schaltet ihn für die Administrations-Siteaccesses ein und legt seine Tabellen an. Er sendet
nichts irgendwohin, bis Sie einen Anbieterschlüssel hinterlegen (siehe [So schalten Sie es ein](#so-schalten-sie-es-ein)).

### Was es für Redakteure tut

- **Der Reiter Intelligence** in der vollständigen Ansicht eines Knotens: ein Gespräch pro Benutzer und Knoten, das
  jede Abfrage und jeden Entwurf als Schritt zeigt und die geschriebenen Entwürfe mit Links zum Bearbeiten, Ansehen und
  Verwerfen auflistet.
- **Im Bearbeitungsformular**: „Fill the fields“ aus einer Kurzbeschreibung, Aktionen pro Feld (Write, Rewrite,
  Shorten, Translate, Suggest), Voreinstellungen mit einem Klick (Titel, Zusammenfassung, Meta-Beschreibung,
  Schlüsselwörter), ein Menü **Improve** an jedem Textfeld und Alternativtexte für Bilder aus einem Vision-Modell. Die
  Werte landen zur Prüfung im Formular; die Online-Editoren arbeiten weiter wie gewohnt.
- **Vector**, ein Arbeitsbereich aus Threads: Modi für Umfang, Planung und Schreiben, ein Plan mit Kostenschätzung für
  Massenarbeit, eine gestufte Prüfung jeder Änderung pro Feld, bevor etwas geschrieben wird, parallele Läufe eines
  freigegebenen Plans, Prüfpunkte zum Zurückgehen, live in den Browser gestreamter Fortschritt und **What changed** mit
  Rücknahme für direkt geschriebene Entwürfe.
- **Ketten und Übersetzungsabgleich** über die Job-Warteschlange `expqueue`: schreiben, prüfen, überarbeiten und
  übersetzen in Schritten mit einem menschlichen Prüfpunkt; Übersetzungen werden aktualisiert, nachdem sich die
  Ausgangssprache geändert hat.
- **Ein Dashboard** mit Kosten, Tokens, Anfragen, Entwürfen und Limits, und die Kennzeichnung „Exponential
  Intelligence“ an jeder Version, die er geschrieben hat (Meine Entwürfe, Versionsansichten, Bearbeitungsformulare,
  Freigabeeinträge).

### Anbieter: gehostet, in der EU oder auf Ihrem eigenen Server

- **Anthropic** (Claude), im Livebetrieb erprobt.
- **Jeder OpenAI-kompatible Dienst** über einen Adapter: Melious.ai (Region EU, Open-Weight-Modelle, Preise in EUR,
  umgerechnet mit den Referenzkursen der EZB), Hugging Face, OpenRouter, Mistral und andere.
- **Lokale Open-Weight-Modelle** über Ollama auf der Loopback-Adresse, gestartet, gestoppt und geladen aus der
  Administration über ein Hilfsprogramm, das root gehört; die Daten verlassen den Server nie.

Nur Modelle, die einen Live-**Test** des Tool-Callings bestanden haben (oder per Konfiguration als vertrauenswürdig
gelten), dürfen Entwürfe schreiben.

### Sicherheit

- **Nur Entwürfe.** Er veröffentlicht nie von selbst. „Send for approval“ führt den normalen Veröffentlichungsvorgang
  als der Redakteur aus, sodass ein Freigabe-Workflow die Version für die freigebende Person zurückhält.
- **Berechtigungen.** Jede Abfrage und jeder Entwurf läuft mit den Inhaltsberechtigungen des Redakteurs; die
  Funktionen des Assistenten sind eigene Richtlinien (`expai/write`, `expai/vector`, ...), die in einer neuen
  Installation nur die Rolle Administrator hat.
- **Audit.** Jede Anfrage, jeder Entwurf und jede Zustandsänderung ist ein Ereignis des Audit-Kanals `ai` (Aktionen und
  Metadaten, nie ein Prompt, eine Antwort oder ein Schlüssel), mit eigenem Bereich und Links in der Audit-Konsole.
- **Datenrichtlinie.** Jeder Anbieter nennt seine Region (`us`, `eu`, `local`) und Aufbewahrung; Regeln pro Bereich und
  Inhaltsklasse entscheiden, welche Inhalte wohin dürfen, und jede Anfrage hält fest, wohin sie ging. **EI: Summary**
  ist eine druckbare Seite für Datenschutzbeauftragte.
- **Kosten, die Sie deckeln können.** Ein Nutzungsprotokoll mit den geschätzten Kosten jeder Anfrage, Limits pro
  Benutzer, Tag, Monat, Website und Anbieter, und Budgets für eingereihte Arbeit.
- **Ein Schalter.** `[AISettings] Enabled` schaltet ihn überall auf einmal oder pro Siteaccess ab, und ein Veto-Hook
  kann eine Anfrage mit Begründung ablehnen.

### So schalten Sie es ein

**In einer neuen Installation** ist er für die Administrations-Siteaccesses (admin, editor und adminui) bereits
aktiv, seine Tabellen existieren, und die Rolle Administrator hat alle seine Richtlinien. Zwei Dinge bleiben Ihnen:

1. Tragen Sie den Anbieterschlüssel in `settings/override/expai.ini.append.php` ein (`[AISettings] Enabled=true`,
   `ApiKey=...`), nie in eine eingecheckte Datei. Ohne Schlüssel bleibt er untätig und sendet nichts.
2. Fügen Sie die Cronjob-Teile `expqueue` und `expai` hinzu (`php runcronjobs.php -q -s <admin siteaccess> expqueue`,
   jede Minute; `... expai`, alle fünf Minuten), und geben Sie Redakteuren die Richtlinie `expai/write` (und
   `ezjscore/call`), wenn sie ihn nutzen sollen.

Öffnen Sie dann einen Ordner in der Administration, wählen Sie den Reiter **Intelligence** und bitten Sie um etwas.

**Eine ältere Installation aktualisieren** (eine, die installiert wurde, bevor Exponential Intelligence zu den
Installationsprogrammen gehörte):

1. Aktivieren Sie ihn für den oder die Admin-Siteaccesses: `ActiveAccessExtensions[]=expai` in der
   `site.ini.append.php` jedes Admin-Siteaccess (oder `ActiveExtensions[]=expai` für alle).
2. Tragen Sie den Anbieterschlüssel in `settings/override/expai.ini.append.php` ein (`[AISettings] Enabled=true`,
   `ApiKey=...`), nie in eine eingecheckte Datei.
3. Legen Sie seine Tabellen an: `php extension/expai/bin/php/expaischema.php --install -s <admin siteaccess>`.
4. Geben Sie Redakteuren die Richtlinie `expai/write` (und `ezjscore/call`), erzeugen Sie die Autoloads neu, leeren Sie
   die Caches und fügen Sie die Cronjob-Teile `expqueue` und `expai` hinzu.
5. Öffnen Sie einen Ordner in der Administration, wählen Sie den Reiter **Intelligence** und bitten Sie um etwas.

Voraussetzungen: PHP 8.0 oder später mit `curl`, `dom`, `json` und `mbstring`; ezjscore und ezformtoken; expqueue für
eingereihte Arbeit. Lesen Sie die [Installationsanleitung](https://github.com/se7enxweb/expai/blob/main/INSTALL.md),
die [Bedienungsanleitung](https://github.com/se7enxweb/expai/blob/main/USAGE.md) und die
[vollständige Dokumentation](https://github.com/se7enxweb/expai/blob/main/doc/index.md) (Anbieter, Datenrichtlinie,
Vector, Sicherheit, Konfiguration). Eine Zusammenfassung steht in
[doc/eng-us/features/6.0/extensions/expai.md](funktionen/6.0/erweiterungen/expai.md).

## Exponential Layouts (revolutionär)

**Exponential Layouts ist ein visueller Seitenbaukasten für Exponential.** Er bringt das Konzept der
Layouts-Pakete aus dem Upstream in den Kernel von Exponential: Ein **Layout** ist eine gespeicherte Anordnung von
**Blöcken** in **Zonen**, und eine **Regel** entscheidet, welche Seiten es erhalten; so ordnen Redakteure Seiten neu
an, ohne Templates anzufassen.

### Was es ist

- **Layouts, Zonen und Blöcke**, gespeichert als Entwürfe und veröffentlichte Versionen, sodass unfertige Arbeit für
  Besucher nie sichtbar ist. Layouttypen (eine bis vier Spalten, Hero, Seitenleisten, Featured, Mosaik und mehr) sind
  in `explayouts.ini` festgelegt.
- **Blockdefinitionen und Handler**: Text, Titel, HTML, Markdown, Bild, Button, Karte, Liste, Raster, Galerie,
  Karussell, Tabs, Akkordeon, Landkarte, Video und mehr, mit den Standardblöcken von `explayouts_standard`; ein neuer
  Blocktyp ist eine kleine Handler-Klasse und ein Template in Ihrer eigenen Erweiterung.
- **Sammlungen und Abfragen**: Ein Block erhält seine Inhalte von Hand oder aus einer Abfrage (Kinder, Teilbaum,
  Geschwister, neueste, Relationslisten, Tags und einsteckbare Abfragetypen), wobei handverlesene Einträge zwischen
  dynamischen festgehalten werden können.
- **Regeln**, die Layouts Inhalten zuordnen: Ziele (ein Knoten, ein Teilbaum, ein Pfad oder Pfadanfang) und
  Bedingungen (Siteaccess, Inhaltsklasse, Query-Parameter, Zeit), ausgewertet nach Priorität.
- **Geteilte Layouts mit verknüpften Zonen**: Bauen Sie Kopfbereich, Fußbereich oder Prefooter einmal in einem
  geteilten Layout und verknüpfen Sie die Zone jedes Seitenlayouts damit; ändern Sie es einmal, und jede Seite folgt.
- **Der Editor** unter `/explayouts_ui_api/app`, eine Single-Page-Anwendung über einer JSON-API, und der Reiter
  **Layouts** der Administration: Dashboard, Layoutliste, geteilte Layouts, Layoutzuordnungen (Regeln), Import und
  Übertragung, der Template-Editor und die Einrichtung. Ein Reiter „Layouts“ in der Ansicht eines Knotens zeigt die
  Layouts und Regeln, die für ihn gelten.

### Warum es wichtig ist

- Redakteure bauen und ändern Seiten ohne Template-Arbeit.
- Jeder Teil einer Website erhält per Regel sein eigenes Layout, nach Teilbaum, Inhaltsklasse, Siteaccess oder
  Kampagnenzeitraum.
- Kopfbereich, Fußbereich und andere wiederkehrende Teile werden einmal festgelegt und über geteilte Layouts
  wiederverwendet.
- Layouts wandern per Export und Import zwischen Installationen.

### So schalten Sie es ein

Die Suite wird in `composer.json` verlangt, also hat jede Installation sie in `extension/`. Die Multi-Site-Installer-
Pakete von 7x richten sie für die Websites ein, die sie installieren und die sie nutzen. Andernfalls folgen Sie der
[Installations-Checkliste](bc/6.0/layouts.md#installation-checklist): Erweiterungen aktivieren, die Tabellen
`explayouts_*` aus der `sql/<engine>/schema.sql` der Erweiterung anlegen, die Autoloads neu erzeugen, die Caches
leeren, dann ein Layout und eine Regel anlegen. README und INSTALL jeder Erweiterung nennen ihre eigenen Einstellungen
und Schritte.

Die Anleitung: [doc/eng-us/bc/6.0/LAYOUTS.md](bc/6.0/layouts.md). Die Repositorys:
[explayouts](https://github.com/se7enxweb/explayouts) (Persistenz, Resolver, Rendering, Block-Handler),
[explayouts_core](https://github.com/se7enxweb/explayouts_core) (Dienste),
[explayouts_standard](https://github.com/se7enxweb/explayouts_standard) (Standardblöcke),
[explayouts_ui](https://github.com/se7enxweb/explayouts_ui) (der Reiter Layouts),
[explayouts_ui_api](https://github.com/se7enxweb/explayouts_ui_api) (der Editor und seine JSON-API),
[explayouts_api](https://github.com/se7enxweb/explayouts_api),
[explayouts_site_api](https://github.com/se7enxweb/explayouts_site_api),
[explayouts_content_browser](https://github.com/se7enxweb/explayouts_content_browser),
[explayouts_content_browser_core](https://github.com/se7enxweb/explayouts_content_browser_core),
[explayouts_content_browser_ui](https://github.com/se7enxweb/explayouts_content_browser_ui),
[explayouts_relation_list_query](https://github.com/se7enxweb/explayouts_relation_list_query) und
[explayouts_tags_query](https://github.com/se7enxweb/explayouts_tags_query). Ihre Composer-Pakete heißen
`se7enxweb/explayouts`, `se7enxweb/explayouts-core`, `se7enxweb/explayouts-ui` und so weiter.

## Das Ökosystem

Exponential ist der Kernel einer Familie von Produkten und Paketen. Jedes der folgenden ist in dieser Hilfe
beschrieben:

| Produkt | Was es ist | Mehr dazu |
|---|---|---|
| **Exponential Velocity** | Der Anwendungsserver von Exponential, seit 6.0.15 ein Teil davon (`se7enxweb/exponential-velocity`). Er hält die Anwendung zwischen den Anfragen geladen und liefert HTTP und HTTPS selbst aus; seine Engines sind Qbix, FrankenPHP und der eingebaute Server von PHP. | [Wie Exponential ausgeliefert wird](#wie-exponential-ausgeliefert-wird), [Velocity-Engines](bc/6.0/velocity-engines.md) |
| **Exponential Layouts** | Der visuelle Seitenbaukasten: Layouts, Zonen, Blöcke und Regeln, in den Erweiterungen `explayouts`. | [Exponential Layouts](#exponential-layouts-revolutionär), [Anleitung](bc/6.0/layouts.md) |
| **Exponential Intelligence** | Der Schreibassistent der Administration, die Erweiterung `se7enxweb/expai`. Er schreibt Entwürfe und veröffentlicht nie von selbst. | [Exponential Intelligence](#exponential-intelligence-neu), [expai](funktionen/6.0/erweiterungen/expai.md) |
| **xne (Exponential Network)** | Das Aktualisierungswerkzeug: Plan, geprüfte Sicherung, Aktualisierung, Gesundheitsprüfung und automatische Rücknahme, für eine Installation oder viele (`se7enxweb/xne`). | [Aktualisieren mit xne](anleitungen/aktualisieren-mit-xne.md) |
| **Exponential Tron** | Die MCP-Serverschicht, über die KI-Agenten innerhalb ihrer Berechtigungen in einer Installation arbeiten; seit 0.0.0.25 stabil, standardmäßig nicht aktiviert. Zu ihren Programmen gehört **centre** für Tickets, Karten und Entscheidungen auf einem Board. | [Exponential Tron](funktionen/6.0/exponential-tron-mcp-server.md) |
| **Request Shield** | Die Erweiterung `exp_request_shield`, die eine neue Installation ab der ersten Anfrage schützt: Sie weist Scanner, Anfragefluten und verirrte Formularsendungen ab, bevor der Kernel startet. | [Anleitung zum Request Shield](anleitungen/request-shield.md) |
| **Die Job-Warteschlange** | Die Erweiterung `expqueue`, die die eingereihte Arbeit von Erweiterungen ausführt. | [expqueue](funktionen/6.0/erweiterungen/expqueue.md) |
| **Exponential Components** | `se7enxweb/expcomponents-*`, der Fork der Zeta Components durch Exponential, die Bibliotheken, auf denen der Kernel aufbaut. | [Exponential Components](funktionen/6.0/expcomponents.md) |
| **Die Plattform-Linie** | Symfony-basierte Distributionen: Exponential Platform Legacy, Nexus und DXP. | [Editionen und Distributionen](#editionen-und-distributionen) |

Eine Karte des ganzen Ökosystems mit seinen Menschen, Organisationen und Paketen beginnt auf
[der Startseite des Ökosystems](hilfe/oekosystem/oekosystem-hier-beginnen.md); die Produkte einzeln stehen unter
[die Produkte des Ökosystems](hilfe/oekosystem/produkte/README.md).

## Die Architektur im Überblick

Eine Installation besteht aus dem Kernel von Exponential, den Erweiterungen aus `composer.json`, einem Seitenpaket mit
Inhalt und Design und ihren Einstellungen. Die wichtigsten Teile:

- **Das Inhaltsmodell.** Inhaltsklassen legen die Arten von Inhalten fest (einen Ordner, einen Artikel, ein Produkt)
  und ihre Felder. Jeder Eintrag ist ein Inhaltsobjekt mit Versionen und Übersetzungen, das als ein oder mehrere Knoten
  im Inhaltsbaum steht. Bereiche (Sections), Objektzustände, Rollen und Richtlinien entscheiden, wer was sehen und ändern
  darf. Siehe [Das Inhaltsmodell und das Bearbeiten von Inhalten](anleitungen/inhaltsmodell-und-bearbeitung.md) und
  [Rollen und Policies](anleitungen/rollen-und-richtlinien.md).
- **Siteaccesses.** Eine Installation bedient mehrere Oberflächen, jede ein Siteaccess mit eigenen Einstellungen und
  eigenem Design. Eine neue Installation hat drei: `site` für die Besucher, `admin` für die Administratoren und
  `editor` für die Redakteure, unterschieden nach URL-Pfad, Hostname oder Port.
- **Einstellungen.** INI-Dateien in `settings/`, überschrieben pro Siteaccess in `settings/siteaccess/<name>/` und
  für die ganze Installation in `settings/override/` sowie durch Erweiterungen. Wo jede Einstellung liegt und welche
  Datei gewinnt, steht in [Exponential 6.0 konfigurieren](CONFIGURING.md).
- **Module, Views und Templates.** Eine Anfrage wird an ein Modul und eine View geleitet (zum Beispiel
  `content/view`), die Templates des aktiven Designs ausgibt; Templates werden pro Design und Siteaccess überschrieben.
  Template-Engines und Designs: [Templates und Design](anleitungen/templates-und-design.md),
  [Template-Engines](anleitungen/template-engines.md).
- **Erweiterungen.** Was über den Kernel hinausgeht (Module, Datentypen, Template-Operatoren, Workflow-Ereignisse,
  Cronjob-Teile, Konsolenbefehle, Designs), kommt in Erweiterungen unter `extension/`, installiert mit Composer:
  [Exponential 6.0 erweitern](EXTENDING.md).
- **Die Datenbankschicht.** Eine Abstraktion über SQLite, PostgreSQL, MongoDB, MariaDB, Oracle, MySQL und SQL Server
  ([Datenbanken](#datenbanken)); ein Cluster hält seine Datei-Metadaten in der Datenbank
  ([Cluster-Modus](#cluster-modus-auf-jeder-plattform)).
- **Caches, Cronjobs und die Konsole.** Caches für Inhaltsansichten, Templates und INI-Dateien
  (`bin/php/ezcache.php`); geplante Arbeit über `runcronjobs.php` oder den Scheduler von Velocity; und eine Konsole,
  `bin/php/console`, zum Installieren, Aktualisieren, Ausliefern und Betreiben einer Website
  ([Eine Website betreiben](anleitungen/betrieb-einer-website.md)).
- **Schnittstellen.** Die Administration, die öffentliche Website, eine Headless-REST-API, GraphQL und das
  Hilfezentrum, alle vom selben Kernel ausgeliefert: [Mit Exponential 6.0 integrieren](INTEGRATING.md).

## Wie Exponential ausgeliefert wird

Exponential ist eine PHP-Anwendung; also muss etwas die Anfrage annehmen, die richtige Datei finden und PHP die
Arbeit übergeben. Sie haben die Wahl, und seit 6.0.15 gehört dazu ein Server, der genau für diese Anwendung gebaut ist.

### Die klassischen Möglichkeiten

Exponential läuft hinter jedem Webserver, der eine URL umschreiben kann, also eine lesbare Adresse wie
`/recipes/summer-salad` in eine Anfrage an `index.php` verwandelt. Jeder der folgenden Server kann das, und
Exponential liefert für jeden die Regeln mit oder beschreibt sie:

| Server | Wie er umschreibt | Hinweise |
|---|---|---|
| **Apache HTTP Server** | `mod_rewrite`, `.htaccess` | Der verbreitetste; `.htaccess` wird mit Exponential ausgeliefert |
| **Nginx** | `try_files` / `rewrite` | Sehr verbreitet; die Regeln gehören in den Server-Block, nicht in `.htaccess` |
| **LiteSpeed** und **OpenLiteSpeed** | `.htaccess`-kompatible Rewrite-Engine | Liest Apache-Regeln in den meisten Fällen direkt |
| **Caddy** | `rewrite` / `handle` / `try_files` | Automatisches HTTPS von Haus aus |
| **Microsoft IIS** | URL Rewrite Module (`web.config`) | Hosting unter Windows |
| **lighttpd** | `mod_rewrite` | Geringer Ressourcenbedarf |
| **H2O** | `redirect` / `file.custom-handler` | Auf HTTP/2 ausgerichtet |
| **Traefik** | Middleware `ReplacePathRegex` | Meist vor einem anderen Server |

Und nur für die Entwicklung:

| **Eingebauter Server von PHP** | `php -S` mit einem Router-Skript | **Nur für die Entwicklung.** Ein Thread, keine Nebenläufigkeit, nicht gehärtet. Nie ins Internet stellen. |

All diese funktionieren. Exponential verlangt keinen bestimmten.

### Exponential Velocity — die schnelle Möglichkeit

**Velocity ist ein in PHP geschriebener Webserver, der mit Exponential ausgeliefert wird und die Anwendung zwischen
den Anfragen geladen hält.**

#### Teil von Exponential seit 6.0.15

Seit 6.0.15 ist Velocity Teil von Exponential selbst. `composer.json` verlangt
`se7enxweb/exponential-velocity ~0.0.4.57`, also installiert `composer install` den Server mit dem Rest des Produkts,
auf PHP 8.0 und später, neben Apache mit PHP-FPM, nginx und FrankenPHP. Er ist die empfohlene Engine für jede Phase;
FrankenPHP ist die produktionsreife Alternative; die klassischen Server arbeiten genau wie bisher weiter.

Das ist ein Wendepunkt, ein Grundstein und ein Schlussstein für das Projekt: Der Weg von der Anfrage eines Besuchers
zur fertigen Seite gehört jetzt einem Produkt, mit einem Installationsprogramm, einer Konsole und einer Dokumentation.
Mit dem Server im Kern ist Exponential ein zusammenhängender Stack (Server, RAD-Anwendungsplattform, CMS, Digital
Experience und E-Commerce) statt eines Frameworks, um das andere Software herum zusammengesetzt werden muss; so lässt
es sich überall ohne die übliche Integrationsarbeit einsetzen. Die ganze Geschichte:
[Velocity ist Teil von Exponential 6.0.15](hilfe/velocity-ist-teil-von-exponential-6-0-15.md).

Er basiert auf dem Qbix-Server und wird zusammen mit Exponential entwickelt, sodass beide aufeinander abgestimmt und
nicht bloß miteinander verträglich gemacht sind.

#### Warum es schneller ist

Eine klassische Umgebung startet PHP für jede Anfrage neu: Framework laden, Einstellungen lesen, mit der Datenbank
verbinden, ausgeben, alles wegwerfen, von vorn. Diese Arbeit macht den größten Teil der Kosten einer Seite aus, und sie
ist jedes Mal dieselbe.

Velocity lädt das Framework **einmal** in einen Elternprozess und forkt Worker, die es teilen. Kommt eine Anfrage an,
ist die Anwendung schon im Speicher. Dazu kommt ein Antwort-Cache, der eine wiederholte Anfrage beantwortet, ohne die
Anwendung überhaupt zu wecken.

#### Was sich daraus messen lässt

Das sind die derzeit dokumentierten Zahlen für diesen Stack:

> **0,36 ms pro Seite aus dem Cache, 8.941 Anfragen pro Sekunde dauerhaft, und wiederholte Besuche berühren das
> Netzwerk nie.**

Ehrlich gelesen bedeuten sie:

- **0,36 ms** ist die eigene Arbeit des Servers, um eine Seite aus dem Cache zu beantworten, gemessen als Median über
  Hunderte von Anfragen, kein bester Einzelfall.
- **8.941 Anfragen/s dauerhaft** wurden auf einer Maschine mit 12 Kernen gemessen, die eine echte Seite auslieferte,
  mit **null Fehlern** bei jeder versuchten Nebenläufigkeit, bis zu 384 gleichzeitigen Verbindungen.
- **Wiederholte Besuche berühren das Netzwerk nie** bezieht sich auf den optionalen Navigations-Cache (einen Service
  Worker): Hat ein Besucher eine Seite einmal, beantwortet sein eigener Browser einen erneuten Besuch ganz ohne
  Hin- und Rückweg.

Jede dieser Zahlen lässt sich mit Skripten nachmessen, die zum Projekt gehören; es sind keine Marketingzahlen, und die
Methode ist daneben aufgeschrieben.

#### Was zählt, auch wenn Sie Velocity nie einsetzen

**Der größte Teil der Geschwindigkeit kam von Korrekturen an Exponential und am Cache, nicht vom Prozessmodell des
Servers.** Diese Korrekturen gelten überall, wo Exponential läuft:

- Das Neuladen eines wiederkehrenden Besuchers wird mit **202 Bytes statt der ganzen Seite** beantwortet, weil Seiten
  aus dem Cache bedingte Anfragen jetzt richtig beantworten
- Die Identität einer Seite leitet sich aus **ihrem Inhalt** ab; ein neu erzeugter Cache-Eintrag mit identischer
  Ausgabe zwingt also nicht mehr jeden Besucher, ihn erneut herunterzuladen
- Läuft eine Seite im Cache ab, erzeugt **eine** Anfrage sie neu, während alle anderen die vorhandene Kopie erhalten,
  statt dass jeder anwesende Besucher sie gleichzeitig neu erzeugt
- Ein „nicht gefunden“ wird gemerkt, statt jedes Mal von Grund auf neu erzeugt zu werden
- Seiten werden nicht mehr mit der Einrückung der Templates aufgebläht ausgeliefert

**Exponential 6.0.15+ ist auch unter Last mit Apache oder Nginx schnell.** Velocity hebt die Obergrenze weiter an; es
ist nicht das, was die Anwendung schnell macht.

#### Die Bedienung

```bash
./console exp:velocity deploy          --allow-root-user   # nach einer Änderung: Autoloads, Einstellungen, Caches, PHP-FPM, Velocity
./console exp:velocity cache clear --apply --allow-root-user   # den Antwort-Cache von Velocity leeren
./bin/php/console exp:velocity start     --allow-root-user
./bin/php/console exp:velocity status    --allow-root-user
./bin/php/console exp:velocity restart   --allow-root-user
./bin/php/console exp:velocity graceful  --allow-root-user   # ohne abgebrochene Verbindungen
./bin/php/console exp:velocity stop      --allow-root-user
```

`graceful` startet den Server neu, ohne den lauschenden Socket freizugeben, sodass ein Deployment keine Anfragen
verliert. `status --json` ist für das Monitoring da.

#### Engines: FrankenPHP, der eingebaute Server von PHP oder Qbix

Dieselben Befehle steuern drei Server, gewählt mit `[ServerSettings] Engine` in `velocity.ini`:

- **Qbix**: Velocitys eigener Server, installiert mit dem Paket `se7enxweb/exponential-velocity`. Die empfohlene
  Engine für jede Phase von der Entwicklung bis zum Produktivbetrieb und die schnellste. Er liefert HTTP und HTTPS
  selbst aus, mit eigenen Zertifikaten.
- **FrankenPHP**: Caddy mit eingebautem PHP, heruntergeladen als eine per Prüfsumme verifizierte Binärdatei. Die
  produktionsreife Alternative.
- **Der eingebaute Server von PHP**: Es ist nichts zu installieren. Für die Entwicklung und die ausgelieferte
  Voreinstellung, weil er immer funktioniert.

```bash
./bin/php/console exp:velocity config set --apply ServerSettings Engine qbix --allow-root-user   # jede echte Website
./bin/php/console exp:velocity start   --allow-root-user
./bin/php/console exp:velocity config set --apply ServerSettings Engine frankenphp --allow-root-user   # die Alternative
./bin/php/console exp:velocity install --allow-root-user   # die FrankenPHP-Binärdatei holen und prüfen
./bin/php/console exp:velocity start --all --allow-root-user   # alle drei nebeneinander, für Tests
```

Was jede Engine kann, die Ports, die gemeinsamen Einstellungen und wer die Ansichten öffnen darf, die jeder Server
selbst beantwortet, steht in [doc/eng-us/bc/6.0/velocity-engines.md](bc/6.0/velocity-engines.md).

Die Einstellungen liegen in `settings/override/velocity.ini.append.php`. Jede hat eine funktionierende
Voreinstellung; ein Server, an dem nichts konfiguriert ist, läuft also trotzdem.

#### Was Sie wissen sollten, bevor Sie sich darauf verlassen

**Worker halten die Anwendung zwischen den Anfragen im Speicher.** Starten Sie den Server neu, nachdem Sie ein
Template, eine Einstellung oder eine Klasse geändert haben; Caches zu leeren allein verdrängt nicht, was ein Worker
schon hält. Dasselbe gilt, wenn die Engine aus ihrem Archiv geladen wird: Bauen Sie es zuerst neu.

#### Wann ein klassischer Server weiterhin die richtige Wahl ist

- **Sie brauchen eine Trennung pro Website auf Betriebssystemebene.** Wenn mehrere Kunden die Daten der anderen nicht
  lesen dürfen, betreiben Sie eine Velocity-Instanz pro Website hinter einem Proxy, jede als eigener
  Betriebssystembenutzer. Ein einziger Serverprozess für mehrere Websites ist eine Bequemlichkeit beim Routing, keine
  Sicherheitsgrenze: Der Prozess, der eine Website ausliefert, kann jede Datei lesen, die die anderen haben.
- **Ihr Hosting erlaubt keinen langlebigen Prozess.** Shared Hosting erlaubt es meist nicht. Dort ist Apache oder
  LiteSpeed mit `.htaccess` die Antwort.
- **Sie haben schon ein abgestimmtes Nginx oder Apache davor.** Behalten Sie es. Velocity arbeitet gern hinter einem
  Reverse Proxy. Für TLS braucht es keinen: Velocity liefert HTTPS selbst aus, mit einem Zertifikat, das Sie ihm
  geben, einem selbst signierten, das es erzeugt, oder einem, das es bei Let's Encrypt holt und erneuert, und es tauscht
  ein erneuertes Zertifikat ohne Neustart aus.

### Kurz gefasst

| | Klassischer Server | Exponential Velocity |
|---|---|---|
| Laden der Anwendung | bei jeder Anfrage | einmal, geteilt von allen Workern |
| Seite aus dem Cache | erzeugt oder durchgereicht | **0,36 ms**, ohne Worker |
| Dauerhafter Durchsatz | hängt von der Pool-Größe ab | **8.941 Anfragen/s** gemessen |
| Wiederholter Besuch | ein Hin- und Rückweg | **gar kein Netzwerk** (optional) |
| Trennung zwischen Websites | pro vhost/Benutzer, wie konfiguriert | eine Instanz pro Website |
| Shared Hosting | ja | meist nicht |
| Einrichtung | vhost plus Rewrite-Regeln | ein Konsolenbefehl |

## Voraussetzungen
- PHP
- (Optional) Ein Webserver, der die Website an die Endbenutzer ausliefert. Apache, Nginx, LiteSpeed, Caddy, IIS,
  lighttpd und andere funktionieren alle, oder Sie nehmen das mitgelieferte **Exponential Velocity**, das außer PHP
  nichts Installiertes braucht.
- (Optional) Ein Datenbankserver, der die Inhalte der Website (und Daten der Anwendung) speichert. SQLite braucht
  keinen. **Unterstützte Datenbanken (Exponential 6.0.x), in der bevorzugten Reihenfolge:** 1. SQLite 3 (Voreinstellung)
  · 2. PostgreSQL · 3. MongoDB · 4. MariaDB · 5. Oracle · 6. MySQL · 7. Microsoft SQL Server und Azure SQL.
  Einzelheiten: [Datenbanken](#datenbanken) und [Datenbankunterstützung](hilfe/datenbankunterstuetzung.md).
- Betriebssystem: Linux, macOS, Windows und fast jedes andere, auf dem PHP 8.0 oder später läuft (PHP 7.4 ohne
  Unterstützung nutzbar); siehe [Plattformen](#plattformen) und [Betriebssystemunterstützung](hilfe/betriebssystemunterstuetzung.md).
- Composer. Lädt die Softwarepakete von Exponential für die Installation herunter und installiert insbesondere die
  benötigten PHP-Bibliotheken der Zeta Components und die Erweiterungen, die in `composer.json` stehen.
- (Optional) Für Exponential Intelligence: ein API-Schlüssel eines gehosteten KI-Anbieters oder ein lokales
  Open-Weight-Modell auf demselben Server.
- Ein Rechner, auf dem die PHP-Website-Anwendung läuft.

### Welche PHP-Version nötig ist

Unterstützt: PHP 8.0 bis 8.6. Ohne Unterstützung nutzbar: PHP 7.4 (Exponential 6.0.15 und später).

Nehmen Sie bitte die neueste PHP-Version, die Ihr Betriebssystem anbietet.

PHP 8.0 wird unterstützt, damit das mitgelieferte PHP von Red Hat Enterprise Linux 9 (und AlmaLinux / Rocky Linux 9)
Exponential unter Apache oder PHP-FPM und unter Exponential Velocity betreibt, dem eingebauten Anwendungsserver, der ab
seiner Version 0.0.4.54 auf PHP 8.0 bis 8.6 läuft (bis dahin brauchte er 8.1). Siehe
[Unterstützung für PHP 8.0](bc/6.0/php-8.0-unterstuetzung.md) und die Seite der Engine
[PHP 8.0 and Red Hat Enterprise Linux](https://github.com/se7enxweb/exponential-velocity/blob/main/docs/rhel.md).

PHP 7.4 ist ab 6.0.15 wieder nutzbar, ohne Unterstützung, als Brücke für Organisationen, die das PHP ihrer Server
noch nicht wechseln können. Der Kernel und die mitgelieferten Erweiterungen laufen darauf; Velocity, Exponential
Layouts und einige Erweiterungen, die PHP 8 brauchen, bleiben außen vor. Composer wählt die richtigen Pakete für jede
PHP-Version über das Metapaket [se7enxweb/exponential-php-floor](https://github.com/se7enxweb/exponential-php-floor).
Warum das Projekt das tut, was unter PHP 7.4 funktioniert, wie die Sicherheit gewahrt bleibt und die Haltung zum
Lebensende: [Warum Exponential PHP 7.4 unterstützt](hilfe/warum-exponential-php-7-4-unterstuetzt.md). PHP 7.4 selbst erhält
seit November 2022 keine Sicherheitskorrekturen mehr vom PHP-Projekt; betreiben Sie es also nur, wo der Hersteller
Ihres Betriebssystems oder Ihr Hoster es noch pflegt, und planen Sie den Wechsel auf PHP 8.

### Wichtiger Hinweis für neue Benutzer

**Exponential 6.0.x verlangt ausdrücklich den PHP-Paketmanager Composer; der Befehl `composer install;` muss
ausgeführt worden sein, bevor Exponential nutzbar ist.**

Um Exponential zu installieren, laden Sie zuerst die Software (dieses Repository) herunter und führen Sie im
Wurzelverzeichnis der Installation von Exponential 6.0.x `composer install` aus. Dazu müssen Sie zuerst:

1. Composer von [getcomposer.org](https://getcomposer.org/download/) installieren
1. Exponential 6.0.x herunterladen und dann im Wurzelverzeichnis des Webservers:
2. `composer install` im Wurzelverzeichnis der Installation von Exponential ausführen

Wenn Sie diese Schritte auslassen, läuft die Software nicht richtig oder gar nicht.

Installieren Sie bitte verantwortungsvoll und installieren Sie (mit Composer) die benötigten PHP-Bibliotheken der
Software, bevor Sie sie benutzen.

## Plattformen

Exponential ist reines PHP plus eine Datenbank: kein eigener kompilierter Code und keine Bindung an ein
Betriebssystem.

| Plattform | Wie es läuft | Einzelheiten |
|---|---|---|
| **Linux** (Red Hat Enterprise Linux 9 und 10 und ihre Nachbauten, Debian 12 und 13, Ubuntu 22.04 und 24.04, Alpine, Plesk-Hosts) | die Referenzplattform; PHP aus der Distribution oder ihren üblichen Repositorys; Velocity liefert `.deb`- und `.rpm`-Pakete | [Betriebssystemunterstützung](hilfe/betriebssystemunterstuetzung.md) |
| **macOS** (Apple Silicon und Intel) | PHP aus Homebrew; Velocity forkt seine Worker wie unter Linux und veröffentlicht Binärdateien für `macos-arm64` | [Hinweise zu macOS](hilfe/betriebssystemunterstuetzung.md#macos) |
| **Windows** (Windows Server 2022 und 2025, Windows 10 und 11) | das offizielle PHP für Windows hinter IIS (FastCGI und URL Rewrite, eine fertige `web.config`), Apache oder Velocity mit seinem portablen Worker-Pool; SQL Server und jede andere Engine | [Exponential unter Windows](hilfe/exponential-unter-windows.md) |
| **Container** | Offizielle Images unter `ghcr.io/se7enxweb/exponential` (Apache mit PHP-FPM oder Velocity, PHP 8.0 bis 8.6) und Velocitys eigene unter `ghcr.io/se7enxweb/exponential-velocity`, für amd64 und arm64 | [Container](#container) |

**Was die CI belegt.** Die Testsuiten des Kernels laufen bei jedem Push auf PHP 8.1 bis 8.6, mit Syntax- und
Startprüfungen auf PHP 8.0 und 7.4, gegen MySQL, PostgreSQL 13 bis 19, MongoDB, Oracle und SQL Server 2017 bis 2025;
der SQL-Server-Treiber läuft außerdem unter Windows gegen LocalDB. Velocitys eigene CI testet bei jedem Push seinen
portablen Pool auf Windows Server 2022 und 2025 (x64 und x86).

### Webserver

| Server | Konfiguration |
|---|---|
| Apache (Linux, Windows) | [virtueller Host](beispiele/webserver/apache-virtueller-host.md) |
| nginx | [Beispiel](beispiele/webserver/nginx.md) |
| LiteSpeed, OpenLiteSpeed | [Beispiel](beispiele/webserver/litespeed.md), [Seiten-Cache](anleitungen/seiten-cache-mit-litespeed.md) |
| Caddy | [Beispiel](beispiele/webserver/caddy.md) |
| Microsoft IIS | [Beispiel mit `web.config`](beispiele/webserver/iis.md) |
| Exponential Velocity (eingebaut; Engines Qbix, FrankenPHP oder der eingebaute Server von PHP) | [Velocity](beispiele/webserver/velocity.md), [Engines](bc/6.0/velocity-engines.md) |

### Cluster-Modus auf jeder Plattform

Ein Befehl macht eine Website zu einem DFS-Cluster: Die gemeinsamen Dateien liegen auf einer Freigabe, die jeder
Webserver einhängt, und ihre Metadaten in einer Datenbank, standardmäßig der eigenen der Website.

```bash
./console exp:cluster:enable --share=/mnt/exp-dfs/example.com            # der Plan
./console exp:cluster:enable --share=/mnt/exp-dfs/example.com --apply    # ausführen
```

Die Metadaten-Backends sind alle im Kernel: MySQL und MariaDB, PostgreSQL 13 bis 19, Oracle 12.1 und später, SQL Server
2017 und später und Azure SQL, MongoDB 5.0 und später (auch als Replica Set) und SQLite für eine einzelne Maschine. Der
Cluster-Modus ist reines PHP ohne Code, der an ein Betriebssystem gebunden ist; er läuft unter Linux, macOS und den
BSDs, jedes Backend besteht bei jedem Push seine Tests in der CI, und Windows-Freigaben (Laufwerksbuchstaben und
UNC-Pfade) kommen gerade zu den Einrichtungsbefehlen hinzu. Lese-Replikate übernehmen die anonymen Lesezugriffe auf
PostgreSQL, MariaDB, MySQL, Oracle und SQL Server.
[Clustering in Exponential 6.0](funktionen/6.0/clustering-ueberblick.md) behandelt jeden Teil.

## Datenbanken

| Engine | Versionen | Installationsprogramme | Metadaten-Backend für Cluster | Stand |
|---|---|---|---|---|
| SQLite 3 | 3.33 und später | Einrichtungsassistent (Voreinstellung), Kickstarter, `exp:install` (Voreinstellung) | eine Maschine | unterstützt, die Voreinstellung |
| PostgreSQL | 13 bis 19 | Einrichtungsassistent, Kickstarter, `exp:install` | ja, mit Lese-Replikaten | unterstützt, der empfohlene Server |
| MongoDB | 6.0 und später | Einrichtungsassistent, Kickstarter, `exp:install` | ja, auch als Replica Set | unterstützt |
| MariaDB | die Versionen, die Ihr Anbieter pflegt | Einrichtungsassistent, Kickstarter, `exp:install` | ja, mit Lese-Replikaten | unterstützt |
| Oracle | 19c und später | Einrichtungsassistent, Kickstarter, `exp:install` | ja, mit Lese-Replikaten | unterstützt |
| MySQL | die Versionen, die Ihr Anbieter pflegt | Einrichtungsassistent, Kickstarter, `exp:install` | ja, mit Lese-Replikaten | unterstützt |
| Microsoft SQL Server, Azure SQL | 2017, 2019, 2022, 2025; Azure SQL Database und Managed Instance | Kickstarter, `exp:install --db=sqlserver` | ja, mit Always-On-Lese-Replikaten | unterstützt, neu in 6.0.15 |

Treiber für Microsoft Access und für Datenbanken, die über eine allgemeine ODBC-Verbindung erreicht werden, sind in
Entwicklung.

- [Datenbankunterstützung](hilfe/datenbankunterstuetzung.md): die vollständige Unterstützungsmatrix, Versionen,
  PHP-Erweiterungen, Einstellungen, Installationsprogramme und Testabdeckung jeder Engine.
- [Weg von einer alten Datenbank](hilfe/weg-von-einer-alten-datenbank.md): warum und wie Sie eine bestehende Website von
  einem alten MySQL, einem nicht unterstützten Server oder einem SQLite auf einer Maschine auf eine aktuelle Engine
  umziehen, mit den Befehlen für jeden Schritt.
- [Treiber für Microsoft SQL Server](funktionen/6.0/sqlserver-datenbanktreiber.md),
  [PostgreSQL 18 und 19](funktionen/6.0/postgresql-18-und-19.md),
  [MongoDB als Datenbank](funktionen/6.0/mongodb-datenbankunterstuetzung.md),
  [SQLite-Datenbankunterstützung](funktionen/6.0/sqlite-datenbank.md).

## Installation

Die erste Stunde, von den Voraussetzungen bis zu den ersten Inhalten und der ersten Aktualisierung, steht in
[Erste Schritte](GETTING_STARTED.md).

Lesen Sie [doc/eng-us/INSTALL.md](INSTALL.md) oder gehen Sie zu [exponential.doc.exponential.earth/Exponential/Technical-manual/6.x/Installation.html](https://exponential.doc.exponential.earth/Exponential/Technical-manual/6.x/Installation.html)

Der kürzeste Weg braucht nur PHP und Composer (SQLite, kein Datenbankserver):

```bash
composer create-project se7enxweb/exponential exponential
cd exponential
php bin/php/console exp:install --apply --random-password --url=http://localhost:8087
php bin/php/console exp:velocity start --engine=php
```

Unter Windows laufen dieselben Befehle in der PowerShell oder der Eingabeaufforderung (`php bin\php\console ...`);
IIS, Apache und Velocity unter Windows behandelt [Exponential unter Windows](hilfe/exponential-unter-windows.md).

Sie bauen Websites mit Exponential? Der empfohlene Weg ist, den Kernel und jede Erweiterung von se7enxweb als
Git-Klone mit ihrer ganzen Geschichte zu holen; so können Sie der Entwicklung folgen, Ihre Änderungen auf einem
Branch halten und Korrekturen als Pull Requests zurückschicken:

```bash
composer config --global 'preferred-install.se7enxweb/*' source
git clone https://github.com/se7enxweb/exponential.git
cd exponential
git switch -c my-site
composer install
```

[Mit Git entwickeln](hilfe/mit-git-entwickeln.md) erklärt jeden Schritt und wie Sie eine bestehende Website auf Klone
umstellen.

Optionale Erweiterungen, die `composer.json` mitbringt, aber inaktiv lässt, wie Exponential Intelligence und die
Job-Warteschlange, werden danach eingeschaltet; wie, steht in [doc/eng-us/INSTALL.md](INSTALL.md#10-after-installing).

### Container

Offizielle Images für amd64 und arm64 erscheinen in der GitHub Container Registry als
`ghcr.io/se7enxweb/exponential`, gebaut aus [`docker/`](../../docker/Dockerfile) auf den offiziellen PHP-Images
(PHP 8.0 bis 8.6, voreingestellt 8.6). Jedes Image läuft als `www-data`, lauscht auf Port 8080, installiert beim
ersten Start eine Website und enthält keine Geheimnisse:

```bash
docker run -d --name exponential -p 8080:8080 \
  -v exp-var:/var/www/exponential/var \
  -v exp-override:/var/www/exponential/settings/override \
  -v exp-siteaccess:/var/www/exponential/settings/siteaccess \
  ghcr.io/se7enxweb/exponential:edge
docker exec exponential cat var/log/initial-admin-password    # das Passwort des Administrators
```

Das ist eine Website in einem einzelnen Container auf SQLite, ausgeliefert von Apache mit PHP-FPM. Die Tags mit
`-velocity` liefern dieselbe Installation mit Velocity aus, und
[`docker/compose.mariadb.yml`](../../docker/compose.mariadb.yml) und
[`docker/compose.postgresql.yml`](../../docker/compose.postgresql.yml) betreiben sie mit einem Datenbankserver. `edge`
folgt dem Branch main; jede Version erhält feste Tags (`<version>-php<php>-apache`, `<version>-php<php>-velocity`).
Tags, Variablen, Volumes und Geheimnisse:
[Container: Docker und Podman](hilfe/hosting/modelle/container-docker-und-podman.md).

## Editionen und Distributionen

Exponential 6 ist dieses Repository: der Kernel mit seinen Erweiterungen, installiert mit Composer, mit Seitenpaketen
für Inhalt und Design. Es ist freie Software ohne Lizenzgebühren; die Professional License des alten Produkts gibt es
nicht mehr. Derselbe Kernel ist auch Teil der Symfony-basierten Distributionen, und die Verbesserungen anderer
Distributionen des alten Kernels sind in ihn eingeflossen. Welche Distribution Sie wählen, mit ihren PHP-Versionen,
Datenbanken und neuesten Versionen, steht in [Distributionen von Exponential](DISTRIBUTIONS.md).

### Integration einer Distribution: LoveStack (2026.10)

**LoveStack**, der Fork des Legacy-Kernels von Mugo Web ([`mugoweb/ezpublish-legacy`](https://github.com/mugoweb/ezpublish-legacy)),
enthält wertvolle Verbesserungen, die Mugo Web über viele Jahre gebaut hat. Zum Zeitpunkt dieser Portierung
(12. Oktober 2026) war das LoveStack-Repository seit über sieben Monaten nicht aktualisiert worden (letzter Commit am
23. Februar 2026, letzte Version v2025.03.1 am 1. März 2025, mit Unterstützung bis PHP 8.3), was viele Benutzer über
die Zukunft der Distribution und ihrer besonderen Funktionen rätseln ließ. Diese Funktionen wurden sorgfältig
dokumentiert und in der Distribution Exponential 6.0.15 (diesem Haupt-Repository auf GitHub) neu gebaut, sodass alle
die modernen Funktionen von Exponential und die Verbesserungen von LoveStack zusammen nutzen können, als ein Stack,
auf PHP 8.1 bis 8.6. Sie in Exponential aufzunehmen hält sie für alle verfügbar und gepflegt, mit vollem Dank an Mugo
Web.

#### Was Sie gewinnen

- **Sicherer von Haus aus**: Abmelden beendet die Sitzung und ihr Cookie wirklich; hochgeladene Bilder und
  Paket-Vorschaubilder werden anhand ihres Inhalts geprüft; Aufrufe für Knotendaten (`ezjscnode`) und die
  Registrierung können eine Richtlinie verlangen; ein Konto pro Login, mit einem Bericht über Duplikate, bevor der
  eindeutige Index angelegt wird.
- **Für Redakteure**: ein Knopf Copy in der vollständigen Admin-Ansicht, ein verpflichtender Alternativtext für
  Bildfelder, getrimmte Textzeilenfelder, ein Fenster Locations, das versteckte Orte versteckt hält, versteckte
  Custom Tags und Steuerelemente für Custom Tags im Rich-Text-Editor.
- **Für Administratoren**: Audit-Einträge für Änderungen an Orten, Website-Daten unter **Setup > Site data**,
  zusätzliche Header pro Fehlerseite, PHP-Deprecations in einem eigenen Log, die Größe der Logdateien als
  Einstellung, eine Warnung, wenn eine Änderung jeden View-Cache leert, zwei optionale URL-Einstellungen.
- **Für Entwickler**: `eZURI::build()`, ein Mail-Transport pro Nachricht, die Template-Operatoren `rawurlencode` und
  `rawurldecode`, `[Include …]` in Einstellungsdateien, Namen aus Ihrer eigenen PHP-Klasse, Datenbankfehler mit der
  Fehlernummer des Treibers und die PHP-8-Korrekturen von LoveStack, nachvollzogen und dort korrigiert, wo es noch
  nötig war.

Insgesamt 36 Funktionen (L01 bis L36), jede mit ihren Tests.

#### So schalten Sie die optionalen ein

Auf einer bestehenden Website ändert sich nichts, solange Sie es nicht einschalten, außer reinen Fehlerkorrekturen,
den neuen Log-Einstellungen und Warnungen, dem Knopf Copy und den Sicherheitsprüfungen für das Abmelden und das
Hochladen von Bildern. Neue Installationen beginnen außerdem mit den Richtlinien für Knotendaten und Registrierung, dem
eindeutigen Login-Index und den Steuerelementen für Custom Tags. Der Rest ist jeweils eine Einstellung in einer
Override-Datei, zum Beispiel:

```ini
# settings/override/ezjscore.ini.append.php: Aufrufe für Knotendaten brauchen ezjscore/call mit ezjscnode
[ezjscServer_ezjscnode]
RequirePolicy=enabled

# settings/override/site.ini.append.php: die Registrierung braucht die Policy User / Register
[RoleSettings]
PolicyOmitListExclude[]=user/register

# settings/override/ezoe.ini.append.php: Steuerelemente für Custom Tags im Rich-Text-Editor
[EditorSettings]
CustomTagControls=enabled
```

danach `php bin/php/ezcache.php --clear-tag=ini`. Alternativtext und Trimmen sind Optionen pro Klassenattribut auf
der Seite zum Bearbeiten der Klasse. Einstellung, Voreinstellung und Test jeder Funktion stehen in der Übersicht.

#### Umstieg von LoveStack

```sh
./console exp:lovestack check            # nur lesend: was die Installation mitbringt
./console exp:lovestack migrate          # Probelauf; mit --apply wird die Datenbank als die von Exponential vermerkt
./console exp:user-login-check           # doppelte Logins; --fix-index legt den eindeutigen Index an
```

Schritt für Schritt: [Eine Website von LoveStack umziehen](bc/6.0/love/migration.md) und in der Anleitung zum
Aktualisieren [Umstieg von LoveStack](anleitungen/aktualisieren.md#coming-from-lovestack).

#### Dokumentation und Dank

Die Übersicht, Funktion für Funktion: [doc/eng-us/bc/6.0/lovestack.md](bc/6.0/lovestack.md), mit den ausführlichen
Seiten in [doc/eng-us/bc/6.0/love/](bc/6.0/love/README.md). LoveStack selbst: <https://github.com/mugoweb/ezpublish-legacy>.

Danke an **Mugo Web**, die diese Verbesserungen gebaut und als Open Source unter der GNU GPL veröffentlicht haben.
Jede neu gebaute Funktion behält ihren Copyright-Hinweis und nennt den LoveStack-Commit, aus dem sie stammt.
„LoveStack“ ist der Name, den Mugo Web seiner Distribution gibt; Exponential verwendet ihn nur, um zu sagen, woher
diese Funktionen kommen, und nichts hier deutet eine Billigung durch Mugo Web an. Sie sind Freunde dieses Projekts,
und wir sind für ihre Arbeit dankbar.

### Was war eZ Platform?

eZ Platform war der technologische Nachfolger von eZ Publish, bevor Ibexa es aufgab. eZ Platform war eine sehr gut
erweiterbare, reine Content-Management-Plattform, aufgebaut auf den Grundideen von Symfony. Im Kern bietet sie
dasselbe flexible Inhaltsmodell wie Exponential und hat eine wachsende Zahl zusätzlicher Funktionen außerhalb des
klassischen CMS-Umfangs, die über „Bundles“ hinzukommen, die sie erweitern.

Sie baut auf dem vollständigen Symfony-Framework auf und gibt Entwicklern Zugang zu „Standard“-Werkzeugen für die
schnelle Web- und Anwendungsentwicklung.

eZ Platform hatte in den Augen mancher Benutzer einen langen Weg zu einer stabilen Kompatibilität der Datentypen mit
bestehenden eigenen Umsetzungen von Exponential. Heute sind all diese Bedenken ausgeräumt, und es bleibt eine solide
Wahl, bei der sowohl Exponential Platform als auch eZ Platform ernsthafte Kandidaten sind, die sorgfältig abgewogen
werden sollten. [Netgens Media Website Core](https://github.com/netgen/media-site) steht für einen deutlich moderneren
Kern von eZ Platform auf Basis von Ibexa OSS. Wenn Sie wählen: Wählen Sie mit Bedacht.

Weiterlesen im Archiv: [https://ezplatform.com/](http://web.archive.org/web/20200328165348/https://ezplatform.com/)

Hinweis: Ibexa hat die Unterstützung der Produktlinie eZ Platform eingestellt und unterstützt künftig nur noch die
Produktlinie Ibexa DXP / OSS.

eZ Platform lebt zum Teil im Projekt Exponential Platform von 7x weiter, das den Stack der letzten freien Version von
eZ Platform geforkt, gespiegelt, aktualisiert und als Exponential Platform 3.2.9 und Exponential Platform Legacy
2.5.0.1 (mit Legacy-Unterstützung) umbenannt hat. Diese brachten dringend nötige Aktualisierungen für die verlangte
Unterstützung von PHP 8.3+, damit die Software weiter den Benutzern dienen kann, die sie von Anfang an ins Herz
geschlossen haben. Exponential Platform ist nur eine von vielen Symfony-basierten PHP-Lösungen für CMS und E-Commerce,
die unter freien bzw. Open-Source-Lizenzen verfügbar sind.

Seit der Veröffentlichung von Exponential Platform hat 7x die nächste Generation herausgebracht, Exponential Platform
Nexus, die für die Zukunft moderner Symfony-basierter CMS-Entwicklung steht.

### Was ist Exponential Platform?

Kurz gesagt ist Exponential Platform die direkte Fortsetzung des Software-Stacks, der als eZ Platform bekannt war, von
eZ Systems geschaffen und von Ibexa eingestellt. Diese Software steht für die letzte Produktlinie vor der Umbenennung
des Stacks in Ibexa DXP/OSS, aktualisiert für PHP 8.3+ und umbenannt, um Markenrechtsprobleme bei der weiteren Nutzung
durch Benutzer zu vermeiden, die in einem Symfony-basierten PHP-CMS klüger, schneller und mit leichterer Wartung bauen
möchten oder müssen.

Exponential Platform gibt es derzeit in neun verschiedenen Distributionen, die sehr leistungsfähig und sehr stabil
sind.

- **Exponential Platform Legacy 5.0.x** CMS mit zwei Kerneln auf Symfony, das auch eine vollständige Kopie von
  Exponential 6 enthält

- Exponential Platform Legacy 4.6.x CMS mit zwei Kerneln auf Symfony, das auch eine vollständige Kopie von
  Exponential 6 enthält

- Exponential Platform Legacy 3.3.x CMS mit zwei Kerneln auf Symfony, das auch eine vollständige Kopie von
  Exponential 6 enthält

- Exponential Platform Legacy 2.5.x CMS mit zwei Kerneln auf Symfony, das auch eine vollständige Kopie von
  Exponential 6 enthält

- Exponential Platform 3.2.9 CMS nur auf Symfony

- **Exponential Platform Nexus 1.3.0.x** ist Platform v5.x, ein CMS mit zwei Kerneln auf Symfony 7.4+, das auch eine
  vollständige Kopie von Exponential 6.x+ enthält

- Exponential Platform Nexus 1.2.0.x ist Platform v4.x, ein CMS mit zwei Kerneln auf Symfony 6+, das auch eine
  vollständige Kopie von Exponential 6.x+ enthält

- Exponential Platform Nexus 1.1.0.x ist Platform v3.x, ein CMS mit zwei Kerneln auf Symfony 5.4+ 3.4+, das auch eine
  vollständige Kopie von Exponential 6.x+ enthält

- Exponential Platform Nexus 1.0.0.x ist Platform v2.5.x, ein CMS mit zwei Kerneln auf Symfony 3.4+, das auch eine
  vollständige Kopie von Exponential 6.x+ enthält

Mehr unter https://platform.exponential.earth

Starten Sie eine Diskussion bei Share unter https://share.exponential.earth/forums/exponential-platform

### Was ist Ibexa DXP OSS?

Ibexa DXP OSS, der umbenannte und weiterentwickelte Nachfolger von eZ Platform, ist eine moderne und sehr gut
erweiterbare Digital Experience Platform auf dem robusten Symfony-Framework. Den Grundprinzipien von Exponential treu,
behält sie das flexible Inhaltsmodell als Kern und erweitert ihre Fähigkeiten um ein breites Spektrum an Funktionen
jenseits des klassischen CMS. Diese Funktionen kommen über „Bundles“ und geben Entwicklern starke Werkzeuge für
fortgeschrittene Web- und Digitallösungen.

Auf Symfony aufgebaut, bietet Ibexa DXP OSS Entwicklern standardisierte Werkzeuge für effiziente und skalierbare Web-
und Anwendungsentwicklung. Ihre Architektur unterstützt schnelle Innovation und sichert zugleich die Verträglichkeit
mit modernen Entwicklungsstandards.

Ibexa DXP OSS ist zu einer robusten und vielseitigen Plattform gereift und eine ernsthafte Option für Organisationen,
die eine hochmoderne CMS-Lösung suchen. Für moderne Weberlebnisse zeigen Werkzeuge wie Netgens Media Website Core,
die Ibexa OSS weiter ausbauen, ihr Potenzial als flexible und zukunftsfähige Plattform.

Wenn Sie wählen, wählen Sie mit Sorgfalt, und bedenken Sie die Stärke und Flexibilität von Ibexa DXP OSS.

Ibexa DXP OSS steht unter einer doppelten Lizenz: den unfreien Lizenzen von Ibexa oder, nach Ihrer Wahl, der GNU GPLv2.

Weiterlesen: [ibexa.co](https://ibexa.co/)

Dokumentation zu Ibexa DXP: [doc.ibexa.co/en/latest/](https://doc.ibexa.co/en/latest/)

Entwicklerportal von Ibexa DXP: [developers.ibexa.co](https://developers.ibexa.co/)

### Was ist Exponential Platform DXP?

**Exponential Platform DXP** ist eine freie, quelloffene Digital Experience Platform auf dem Symfony-Framework, die
von 7x gepflegte Fortsetzung der Linie eZ Platform und Ibexa OSS durch die Community.

Exponential Platform DXP gibt Organisationen einen Ort, um Inhalte zu erstellen, zu verwalten und über Websites, Apps
und Kanäle auszuliefern. Redakteure arbeiten mit strukturierten Inhaltstypen, die sie selbst festlegen, in vielen
Sprachen und über mehrere Websites aus einer Installation, mit Entwürfen, Versionsgeschichte und fein abgestuften
Berechtigungen für jede Rolle, während Entwickler auf Standardwerkzeugen von Symfony, Twig-Templates sowie REST- und
GraphQL-APIs aufbauen, um eine klassische Website, einen Headless-Content-Hub oder beides zu betreiben. Weil sie das
bewährte Inhaltsmodell ihrer Vorgänger behält und auf aktuellem PHP läuft, eignet sie sich für Teams, die ein
herstellerunabhängiges CMS auf Unternehmensniveau ohne Lizenzgebühren möchten, ob sie neu beginnen oder eine
bestehende Website auf eZ Publish oder Exponential weiterentwickeln.

#### Für wen es gedacht ist

- **Organisationen mit vielen strukturierten Inhalten**: Verlage, Verbände, Hochschulen, öffentliche Stellen und
  Unternehmen, die mehrere Websites, Marken oder Sprachen aus einem Inhalts-Repository betreiben.
- **Teams, die eZ Platform oder Ibexa OSS verlassen** und beim selben Inhaltsmodell, denselben APIs und derselben
  Arbeitsweise bleiben möchten, auf einem gepflegten Stack mit aktuellem PHP und Symfony.
- **Benutzer von Exponential und eZ Publish**, die einen modernen Symfony-Stack möchten: Die DXP selbst ist reines
  Symfony, und die Distributionen mit zwei Kerneln, Exponential Platform Legacy und Exponential Platform Nexus (siehe
  die Liste oben), enthalten daneben eine vollständige Kopie von Exponential 6.
- **Entwickler und Agenturen**, die Standard-Bundles von Symfony, Composer und Twig einem proprietären Framework
  vorziehen, und eine offene Lizenz einem Herstellervertrag.

#### Was es für Redakteure tut

- **Strukturierte Inhalte, die Sie festlegen**: Inhaltstypen mit typisierten Feldern (Text, Rich Text, Bilder,
  Dateien, Relationen, Datumsangaben, Preise, Orte und mehr), sodass derselbe Inhalt auf einer Seite, in einem Feed,
  in einer App oder in einem Newsletter erscheinen kann, ohne ihn zu kopieren.
- **Viele Websites und Sprachen aus einer Installation**: Übersetzungen nebeneinander, eine Website pro Domain, Pfad
  oder Sprache und Inhalte, die zwischen Websites geteilt werden, wo sie hingehören.
- **Ein sicherer redaktioneller Ablauf**: Entwürfe, eine vollständige Versionsgeschichte, zu der Sie zurückkehren
  können, und Berechtigungen bis hinunter zu Bereich, Teilbaum, Inhaltstyp und Sprache.
- **Eine Administrationsoberfläche und Inhaltsformulare**: Redakteure erstellen und bearbeiten Inhalte im Browser, und
  Inhaltsformulare lassen angemeldete Benutzer im Rahmen ihrer Berechtigungen Inhalte direkt auf der Website anlegen
  und bearbeiten.
- **Medien und Assets**: Bilder mit automatischen Varianten für jeden Bildschirm, Dateien und eingebettete Medien,
  verwaltet neben den Inhalten, die sie nutzen.

#### Was es für Entwickler tut

- **Standard-Symfony**: Bundles, Dependency Injection, Events, die Konsole, Twig und Composer, sodass jeder
  Symfony-Entwickler vom ersten Tag an daran arbeiten kann.
- **Headless oder vollständige Website oder beides**: REST- und GraphQL-APIs für Apps und Frontend-Frameworks und
  serverseitige Ausgabe mit Twig für klassische Websites, auf demselben Inhalts-Repository.
- **Auf jeder Ebene erweiterbar**: Feldtypen, Inhaltsansichten, Abfragetypen, die Suche und die
  Administrationsoberfläche lassen sich mit eigenen Bundles erweitern, statt den Kern zu patchen.
- **Suche und Leistung**: die eingebaute Suche oder Solr hinter einer API und HTTP-Caching, das für Reverse Proxies
  und CDNs ausgelegt ist.
- **Alles dabei**: Rich Text, Matrix- und Abfrage-Feldtypen, Benachrichtigungen, Hintergrundjobs über Symfony
  Messenger und Cron, JWT-Authentifizierung für APIs und eine GraphiQL-Konsole, um das GraphQL-Schema zu erkunden.

#### Was Exponential Platform DXP hinzufügt

Exponential Platform DXP bietet Verbesserungen, die es in Ibexa DXP OSS nicht gibt, zum Beispiel:

- **Den SQLite-Datenbanktreiber und die Unterstützung im Framework**, mit denen Sie eine Website, auch eine nur
  lesende, ohne eigenen Datenbankserver betreiben können: Eine Datei enthält das ganze Repository, was kleine Websites,
  Demos, Staging-Kopien und Archive einfach zu betreiben und umzuziehen macht.
- **Aktuelles PHP**: Der Stack wird für PHP 8.3 und später aktuell gehalten, mit den Korrekturen, die das in allen
  mitgelieferten Bundles verlangt.
- **Einen Weg von Exponential 6**: Die DXP ist die reine Symfony-Distribution; wenn eine bestehende Website auf
  Exponential oder eZ Publish Schritt für Schritt statt in einer einzigen Neuentwicklung vorankommen muss, betreiben
  die Distributionen mit zwei Kerneln, Exponential Platform Legacy und Exponential Platform Nexus, Exponential 6
  daneben.
- **Einen eigenen Namen**: Der Stack ist umbenannt, um Markenrechtsprobleme zu vermeiden; Sie können ihn also frei
  weiter nutzen, ändern und weitergeben.

#### Eine offene Community

Das Exponential-Projekt und die Exponential Foundation unterstützen die Open-Source-Community direkt, als Teil unserer
täglichen Routine und Arbeitsethik, und stellen die Bedürfnisse der Community-Benutzer an die erste Stelle. Ibexa
dagegen richtet Ibexa DXP auf eine geschlossene, kommerzielle Geschäftsbeziehung mit seinen Kunden aus statt auf eine
Open-Source-Community.

Exponential Platform DXP ist freie Software unter der GNU GPLv2 (oder jeder späteren Version), ohne Lizenzgebühren und
ohne eine Edition, die Funktionen zurückhält.

#### Erste Schritte

- Mehr erfahren und eine Distribution herunterladen auf [platform.exponential.earth](https://platform.exponential.earth).
- Stellen Sie Fragen und teilen Sie Ihre Erfahrungen in den Foren unter
  [share.exponential.earth/forums/exponential-platform](https://share.exponential.earth/forums/exponential-platform).

## Die Dokumentation von Exponential

**[doc.exponential.earth](https://doc.exponential.earth/)** ist das Dokumentationsportal von Exponential: das
Benutzerhandbuch für Redakteure, das technische Handbuch für Entwickler und Administratoren, der Erweiterungskatalog
und Antworten auf die häufigsten Fragen. Es ist selbst eine Exponential-Website und frei lesbar.

### Wie sie Zeit und Geld spart

- **Antworten, bevor Sie bauen.** Das meiste, was ein Projekt braucht (mehrere Sprachen, Zugriffssteuerung,
  Workflows, geplante Jobs, ein Shop, Clustering), steckt schon in Exponential. Die Handbücher zeigen, wie Sie das
  Vorhandene konfigurieren; Sie bezahlen also nicht dafür, eine eigene Fassung zu entwickeln, zu testen und zu pflegen.
- **Kürzere Einarbeitung.** Redakteure lernen ihre täglichen Aufgaben aus Schritt-für-Schritt-Seiten mit
  Bildschirmfotos der echten Administrationsoberfläche statt aus der Zeit Ihrer Entwickler.
- **Weniger Supportstunden.** Installationsvoraussetzungen, die Einrichtung virtueller Hosts und die Fehlersuche sind
  aufgeschrieben; eine kaputte Einrichtung ist meist eine Seite entfernt statt ein Support-Ticket.
- **Bessere Schätzungen.** Begriffe wie der Inhaltsbaum, Klassen, Bereiche und das Design- und Template-System
  erklären, wie eine Website zusammengesetzt ist; das macht es leichter, ein Projekt zu planen und einzuschätzen, was
  eine Erweiterung oder eine Änderung kosten wird.
- **Die richtige Erweiterung statt einer neuen.** Die Seiten zu den Erweiterungen zeigen, was es gibt, wer es pflegt
  und wie es unterstützt wird, bevor Sie eigenen Code in Auftrag geben.

### Wo Sie anfangen

| Sie möchten ... | Beginnen Sie hier |
|---|---|
| Alles an einem Ort sehen | [Startseite der Dokumentation von Exponential](https://doc.exponential.earth/exponential) |
| Schnelle Antworten zu Lizenzen, Unterstützung und Aktualisierungen | [Häufige Fragen](https://doc.exponential.earth/exponential/frequently-asked-questions) |
| Inhalte bearbeiten und veröffentlichen lernen | [Benutzerhandbuch](https://doc.exponential.earth/exponential/6/user-manual) und seine [täglichen Aufgaben](https://doc.exponential.earth/exponential/6/user-manual/daily-tasks) wie [Inhalte hinzufügen](https://doc.exponential.earth/exponential/6/user-manual/daily-tasks/adding-content), [Bilder und Dateien](https://doc.exponential.earth/exponential/6/user-manual/daily-tasks/images-and-files) und [Inhalte übersetzen](https://doc.exponential.earth/exponential/6/user-manual/daily-tasks/translating-content) |
| Seiten visuell bauen | [Seiten mit Layouts bauen](https://doc.exponential.earth/exponential/6/user-manual/building-pages-with-layouts) |
| Menschen und ihre Rechte verwalten | [Benutzer verwalten](https://doc.exponential.earth/exponential/6/user-manual/daily-tasks/managing-users) und [Zugriffssteuerung](https://doc.exponential.earth/exponential/6/technical-manual/concepts-and-basics/access-control) |
| Exponential installieren | [Installation](https://doc.exponential.earth/exponential/6/technical-manual/installation): [Voraussetzungen](https://doc.exponential.earth/exponential/6/technical-manual/installation/requirements), [Einrichtung virtueller Hosts](https://doc.exponential.earth/exponential/6/technical-manual/installation/virtual-host-setup) und [Fehlersuche](https://doc.exponential.earth/exponential/6/technical-manual/installation/troubleshooting) |
| Verstehen, wie Exponential arbeitet | [Begriffe und Grundlagen](https://doc.exponential.earth/exponential/6/technical-manual/concepts-and-basics), darunter [Content Management](https://doc.exponential.earth/exponential/6/technical-manual/concepts-and-basics/content-management) und [mehrere Sprachen](https://doc.exponential.earth/exponential/6/technical-manual/concepts-and-basics/content-management/multiple-languages) |
| Eine oder mehrere Websites konfigurieren | [Konfiguration](https://doc.exponential.earth/exponential/6/technical-manual/concepts-and-basics/configuration) und [Verwaltung der Websites](https://doc.exponential.earth/exponential/6/technical-manual/concepts-and-basics/configuration/site-management) |
| Eine Website gestalten | [Templates](https://doc.exponential.earth/exponential/6/technical-manual/templates), beginnend mit [wie Templates arbeiten](https://doc.exponential.earth/exponential/6/technical-manual/templates/how-templates-work) und [dem Pagelayout](https://doc.exponential.earth/exponential/6/technical-manual/templates/the-pagelayout) |
| Eingebaute Funktionen nutzen | [Funktionen](https://doc.exponential.earth/exponential/6/technical-manual/features), zum Beispiel [Cronjobs](https://doc.exponential.earth/exponential/6/technical-manual/features/cronjobs) und [Clustering](https://doc.exponential.earth/exponential/6/technical-manual/features/clustering2) |
| Einstellungen, Operatoren und Funktionen nachschlagen | [Referenz](https://doc.exponential.earth/exponential/6/technical-manual/reference) |
| Exponential erweitern | [Erweiterungen von Exponential](https://doc.exponential.earth/exponential/extensions/exponential-extensions) und die [Liste der Erweiterungen und ihrer Supportmöglichkeiten](https://doc.exponential.earth/exponential/extensions/list-of-exponential-extensions-and-their-support-options) |
| Das eingebaute Hilfezentrum online lesen | [Hilfezentrum](https://doc.exponential.earth/exphelp/dashboard) |

Die Dokumentation steht unter der [GNU Free Documentation License, Version 1.3 oder jeder späteren
Version](https://doc.exponential.earth/documentation-license). Dasselbe Hilfezentrum gehört auch zu jeder Installation,
unter [doc/](..) und in der Administrationsoberfläche.

## Community

Exponential wird offen von einer Community gebaut und von 7x geleitet, mit der gemeinnützigen Exponential Foundation
als Treuhänderin des Projekts ([Wer ist 7x?](hilfe/wer-ist-7x.md),
[Wer ist die Exponential Foundation?](hilfe/wer-ist-die-exponential-foundation.md), [Unsere Ziele](ziele.md)). Jeder
Kanal und jede öffentliche Website des Projekts steht in [Exponential Community](COMMUNITY.md), jeder Weg zu Hilfe in
[Unterstützung erhalten](SUPPORT.md).

### Issue-Tracker

#### Issue-Tracker von Exponential (6.x)

Fehler, Verbesserungen und Stories können Sie im [Issue-Tracker des Exponential-Projekts](https://issues.exponential.earth)
melden. Wenn Sie ein [Sicherheitsproblem](../../SECURITY.md) entdecken, melden Sie es bitte verantwortungsvoll per
E-Mail an security@se7enx.com.

#### Issue-Tracker des Exponential-Community-Projekts

Melden Sie Fehler, Stories und Anliegen zu fast allem rund um das Projekt, die Community, das Ökosystem und die
Websites von Exponential unter [https://github.com/se7enxweb/exponential-community/issues](https://github.com/se7enxweb/exponential-community/issues).

### Wo Sie weitere Hilfe bekommen

Das Buch [Exponential Community](COMMUNITY.md) im Hilfezentrum listet jeden Kanal und jede öffentliche Website des
Projekts.

Dokumentation von Exponential: [exponential.doc.exponential.earth/Exponential](https://exponential.doc.exponential.earth/Exponential)

Foren der Exponential-Community: [share.exponential.earth/forums](https://share.exponential.earth/forums)

Website des Exponential-Projekts: [exponential.earth](https://exponential.earth)

Unterstützen Sie Exponential! Website für die Unterstützung von Erweiterungen des Projekts:
[support.exponential.earth](https://support.exponential.earth)

Teilen Sie Exponential! Telegram-Chat für die Unterstützung durch die Community:
[https://t.me/exponentialcms](https://t.me/exponentialcms)

### Neue Funktionen und Fehlerkorrekturen zu Exponential beitragen

Alle sind eingeladen, zur Entwicklung neuer Funktionen und Fehlerkorrekturen für Exponential 6
[beizutragen](../../CONTRIBUTING.md).

Codebeiträge zum Kernel (diesem Repository), ob als Pull Request, Patch, Issue oder E-Mail, werden erst
übernommen, wenn der Autor die Contributor Licensing Agreement (Version 1.1.0) der Exponential Foundation und von 7x
unterzeichnet hat. **Mit Unterzeichnung und Einreichung übertragen Sie das Copyright an Ihrem Beitrag auf die
Exponential Foundation und 7x, die damit seine Inhaber werden, und geben die Kontrolle darüber ab:** Die Exponential
Foundation und 7x dürfen ihn auf jede Weise nutzen, ändern, neu lizenzieren und verbreiten, auch kommerziell und
unter anderen Lizenzen, ohne Sie zu fragen oder zu bezahlen, und Sie können ihn nicht zurückziehen oder an
Bedingungen knüpfen. Siehe [Übertragung des Copyrights (CLA)](../../CONTRIBUTING.md#copyright-assignment-cla). Ihre
eigenen Erweiterungen sind davon nicht betroffen.

### Spenden und ein Unterstützungsabo abschließen

#### Helfen Sie, Exponential zu finanzieren!

Sie können dieses Projekt und seine Community mit einer Spende jeder Höhe unterstützen, die Sie geben möchten.

Wenn wir Ihnen geholfen haben und Sie das Projekt mit einem Abo finanziell unterstützen möchten, können Sie das tun.
Das hilft uns, mehr neue Funktionen und Verbesserungen der Software zu liefern. Unterstützen Sie Exponential noch
heute mit einem Abo!

Viele Möglichkeiten zu spenden gibt es unter [sponsor.se7enx.com](https://sponsor.se7enx.com),
[paypal.com/paypalme/7xweb](https://www.paypal.com/paypalme/7xweb) und
[github.com/sponsors/se7enxweb](https://github.com/sponsors/se7enxweb)

## Lizenz

Exponential steht unter der GNU GPLv2. Sie können nicht mehr zwischen der GNU GPLv2-or-later und den eZ Publish
Professional Licenses von eZ Systems wählen. Die GNU GPLv2 gibt Ihnen das Recht, Exponential unter bestimmten
Bedingungen zu nutzen, zu ändern und weiterzugeben. Die GNU GPLv2 wird mit der Software ausgeliefert, siehe die Datei
LICENSE. Sie steht auch unter [https://www.gnu.org/licenses/old-licenses/gpl-2.0.txt](https://www.gnu.org/licenses/old-licenses/gpl-2.0.txt)

Die Nutzung von Exponential unter den Bedingungen der GNU GPL ist kostenlos.

Die Professional License gibt es nicht mehr.

Damit steht Exponential ausschließlich unter der GNU GPLv2-or-later.

## Copyright

Exponential Copyright © 1998-2026 Exponential Foundation and 7x

In Quelldateien: `Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.`
Ursprünglich von eZ Systems AS als eZ Publish entwickelt: Copyright (C) 1999 - 2014 eZ Systems AS. All rights reserved.

Am 29. Oktober 2026 ging das Copyright von Exponential von 7x allein auf die Exponential Foundation und 7x gemeinsam
über, und das Projekt ersetzte jeden bisherigen Hinweis durch diesen. Die Foundation steht bewusst an erster Stelle:
Sie ist die gemeinnützige Treuhänderin des Projekts, damit die Rechte an der Software, ihre Lizenz und ihre Geschichte
über das zwanzigjährige Unterstützungsfenster einer Versionslinie nicht von einem einzelnen Unternehmen abhängen. 7x
leitet die Entwicklung und ist vollwertige Inhaberin. Der Hinweis wird nie übersetzt. Siehe
[COPYRIGHT.md](../../COPYRIGHT.md) und [Copyright und Copyleft](hilfe/urheberrecht-und-copyleft.md) zur Geschichte, zu
dem, was die GPL für Sie bedeutet, zu den Hinweisen Dritter, die bestehen bleiben, und dazu, wie Sie den Hinweis in
neuen Dateien und Erweiterungen schreiben.

## Verwandte Seiten

- [Erste Schritte](GETTING_STARTED.md): die erste Stunde mit einer Installation
- [Exponential 6.0 installieren](INSTALL.md), [Exponential 6.0 konfigurieren](CONFIGURING.md), [Exponential 6.0 aktualisieren](UPDATE.md)
- [Distributionen von Exponential](DISTRIBUTIONS.md)
- [Geschichte von Exponential (1999 - 2026)](HISTORY.md)
- [Exponential Community](COMMUNITY.md) und [Unterstützung erhalten](SUPPORT.md)
- [Glossar](glossar.md)
