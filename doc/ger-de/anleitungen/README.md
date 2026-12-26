# Anleitungen: der Lernpfad

Diese Seite ist das Inhaltsverzeichnis der Anleitungen. Lesen Sie sie, wenn Sie neu bei Exponential sind oder wenn Sie das System
kennen und den kürzesten Weg zu einem bestimmten Ergebnis suchen.

> **Warnung**
> **`.htaccess` bremst jede Anfrage.** Sind `.htaccess`-Dateien erlaubt (`AllowOverride` alles außer `None`), geschweige
> denn genutzt, sucht Apache sie bei jeder Anfrage in jedem Verzeichnis des Pfads und liest und wertet sie aus, und
> die Ladezeiten der Seiten steigen drastisch ([gemessen](setup-dateien-von-der-konsole.md#gemessen-htaccess-gegen-regeln-im-virtuellen-host)). Die einzige wirkliche Abhilfe ist, die
> Funktion für den virtuellen Host abzuschalten: `AllowOverride None` im virtuellen HTTPS-Host, und die Regeln in
> der Konfiguration des virtuellen Hosts selbst als mod_rewrite-Regeln. Das ist in Geschwindigkeitstests im
> Produktivbetrieb weit schneller und die Zeit für die Optimierung einer Produktivkonfiguration unbedingt wert.
> Stellen Sie sofort um: Übernehmen Sie die Regeln des [Beispiels für einen virtuellen HTTPS-Host](../beispiele/webserver/apache-virtueller-host.md) in
> Ihren virtuellen Host (mit dem statischen Cache auch [`staticcache_offload.conf`](../../eng-us/examples/staticcache_offload.conf)), setzen Sie
> `AllowOverride None`, führen Sie `apachectl configtest` aus, laden Sie Apache neu und testen Sie die Website.
> Dieselben Regeln für andere Server: [nginx](../beispiele/webserver/nginx.md), [LiteSpeed](../beispiele/webserver/litespeed.md), [Caddy](../beispiele/webserver/caddy.md), [IIS](../beispiele/webserver/iis.md),
> [Velocity](../beispiele/webserver/velocity.md) (eingebaut); wohin Regeln für virtuelle Hosts in einem Control Panel gehören:
> [Plesk](../hilfe/hosting/control-panels/plesk.md), [cPanel](../hilfe/hosting/control-panels/cpanel.md), [DirectAdmin](../hilfe/hosting/control-panels/directadmin.md), [ISPConfig](../hilfe/hosting/control-panels/ispconfig.md).
> **Unter LiteSpeed oder OpenLiteSpeed** kann zusätzlich der Seiten-Cache des Servers anonyme Besucher und Crawler ohne PHP bedienen: [Seiten-Caching mit LiteSpeed und OpenLiteSpeed](seiten-cache-mit-litespeed.md).
>
> **Mit Varnish davor** beginnen Sie mit der mitgelieferten Referenzkonfiguration [`share/varnish/default.vcl`](../../../share/varnish/default.vcl) und der Anleitung [Varnish vor Exponential](varnish/README.md).
>
> **Ohne eigene Server:** AWS Lambda, Google Cloud Run und andere Plattformen mit Dateien in S3, Caches in Valkey und schreibgeschütztem Code: [Serverless betreiben](serverless/README.md).

> **LiteSpeed statt Varnish:** OpenLiteSpeed oder LiteSpeed Enterprise bewahren Seiten nach den eigenen Headern des Kernels auf und werden von `exp_proxy_purge` geleert: [LiteSpeed Cache vor Exponential](litespeed/README.md).

> **Hinter Cloudflare:** DNS und TLS, Edge-Caching ohne Varnish, Leeren beim Veröffentlichen mit `exp_proxy_purge`, WAF und Rate Limits, R2, Workers und Pages, Lastverteilung: [Cloudflare mit Exponential](cloudflare/README.md).
>
> **Hinter HAProxy:** ein Knoten oder ein gewichteter Cluster, TLS durchreichen oder beenden, das PROXY-Protokoll und die Adresse des Besuchers, Zustandsprüfungen, Drain und Deployments ohne Ausfall, HTTP/3, vollständige Beispielkonfigurationen für Exponential und Exponential Platform: [HAProxy vor Exponential](haproxy/README.md).
>
> **Andere Anwendungen neben der Plattform:** WordPress, Laravel, Drupal, Joomla, Symfony-Anwendungen, CodeIgniter, andere Exponential-Installationen, Python- und Ruby-Anwendungen in einem Exponential-Platform-Projekt (DXP 2.5 bis 6.x), im Prozess oder über Proxy, mit einem Router, einer signierten Identität, getrennten Cookies und einem Leeren für alle Caches: [Exponential Platform Multi-Kernel Bridge](platform-multi-kernel/README.md).

Eine Anleitung ist ein Tutorial. Sie arbeiten sie von oben nach unten durch und brauchen kein Vorwissen. Am Ende haben Sie ein funktionierendes
Ergebnis: eine installierte Site, eine veröffentlichte Seite, ein geändertes Template, eine Site hinter einem echten Webserver, einen gezielt
geleerten Cache. Jeder Schritt ist ein Befehl oder ein Klickpfad, mit der zu erwartenden Ausgabe. Wo ein Thema mehr Tiefe braucht, verweist die
Anleitung auf die Funktionsseite, die Spezifikation oder den Upgrade-Hinweis.

## Kurz gesagt

- Beginnen Sie mit [Erste Schritte](erste-schritte.md). In zehn bis fünfzehn Minuten haben Sie eine installierte Site, einen Login und eine erste Template-Änderung.
- Wählen Sie dann unten Ihren Weg: **Redakteure**, **Site-Gestalter**, **Entwickler** oder **Betreiber**.
- Ein Wort unklar? [Das Glossar](../glossar.md) erklärt jeden Begriff in einer Zeile und verweist auf die Seite, die ihn vermittelt.
- Sie möchten wissen, warum etwas so ist, wie es ist? [Die Geschichte](../geschichte/README.md) erzählt sie Monat für Monat.

## Die eigene Einrichtung in zwei Minuten prüfen

Diese Befehle lesen nur. Führen Sie sie im Wurzelverzeichnis der Installation aus (dem Verzeichnis mit `console`, `index.php` und
`settings/`). Ergänzen Sie `--allow-root-user` bei einem Befehl, der die Ausführung als root verweigert.

```bash
./console --version
```

Erwartet: Die erste Zeile lautet `console (Exponential) 6.0.15stable`. Darunter stehen die Version, der Build, die
Anzahl der Extensions, der Webserver und die PHP-Version, und am Ende die Zeile
`Written by the Exponential Foundation and 7x (se7enx.com).`

```bash
./console list exp
```

Erwartet: die Liste der Befehle der Familie `exp:`, je eine Zeile (`exp:cache`, `exp:install`, `exp:ini`,
`exp:maintenance`, `exp:velocity` und viele mehr). `./console help <command>` erklärt jeden einzelnen davon.

```bash
./console exp:cache clear --all --dry-run --allow-root-user
```

Erwartet: die Liste der Caches, die ein echtes Leeren leeren würde, mit einer abschließenden Zeile, die mit
`DRY RUN PASS` beginnt und die Anzahl der Caches nennt. Es wird nichts geleert.

```bash
./console exp:maintenance status --allow-root-user
```

Erwartet: auf einer normalen Site die Zeile `Maintenance is off.`.

Schlägt der erste Befehl fehl, sind Sie nicht im Wurzelverzeichnis der Installation, oder PHP fehlt.
[Erste Schritte](erste-schritte.md#1-was-sie-brauchen) sagt, was nötig ist.

## Die Anleitungen

Lesen Sie sie beim ersten Mal in dieser Reihenfolge. Jede steht aber auch für sich.

| Anleitung | Am Ende haben Sie | Zeit |
|---|---|---|
| [Erste Schritte](erste-schritte.md) | Eine installierte Site, den Administrator-Login, eine erste Seite, eine erste Template-Änderung | 10 bis 15 Minuten |
| [Das Inhaltsmodell und das Bearbeiten von Inhalten](inhaltsmodell-und-bearbeitung.md) | Eine Inhaltsklasse, ein Objekt, die Tabelle der Unterelemente, den Papierkorb, einen Inhaltsjob | 30 Minuten |
| [Twig-Templates: Leistung (Geschwindigkeit)](twig-templates-leistung.md) | Was `.twig` schnell macht, gecachte und ungecachte Seiten auf Apache und Velocity mit ihrer Last gemessen, der Leistungswächter, eigene Seiten messen | 20 Minuten |
| [Geschwindigkeit der drei Template-Engines](template-engines-geschwindigkeit.md) | Twig, Smarty und Exponential-Templates gecacht, ungecacht und mit Debug-Ausgabe gemessen, mit den Bedingungen jedes Laufs, wo eine Anfrage ihre Zeit verbringt, was in Arbeit ist und wie man es wiederholt | 20 Minuten |
| [Twig-Templates für Exponential nativ schreiben](twig-templates-nativ-schreiben.md) | Template-Vererbung zusammen mit Override-Regeln, `include`, `embed` und `expinclude`, Makros, Filter, Funktionen und Tests, Autoescape und `\|raw`, Whitespace-Steuerung, die Sandbox, die Variablen jedes Templates | 30 Minuten |
| [Twig-Templates: Rezepte](twig-templates-rezepte.md) | Ein Pagelayout, eine Zeilenansicht, ein Layouts-Block, ein Mail-Template, Cache-Blöcke je Rolle und je Benutzer, ein Formular mit Formular-Token, Texte mit einer Anzahl, Bilder in einem Alias | Referenz |
| [Fehlersuche in Twig-Templates](twig-templates-fehlersuche.md) | Fehler finden, bevor es eine Seite tut, die Meldung in der Seite Zeile für Zeile lesen, Kommentare mit Template-Pfaden, die Debug-Leiste, das Twig-Profil, Twigs Debug-Modus, eine Änderung, die sich nicht zeigt | 20 Minuten |
| [Twig-Templates im Editor](twig-templates-im-editor.md) | Syntaxhervorhebung und Dateiendungen, was die Twig-Prüfungen eines Editors nicht wissen, `exp:template:check` im Editor, Formatierung, Snippets | 15 Minuten |
| [Twig-Templates: Versionen, Upgrades und Kompatibilität](twig-templates-versionen-und-kompatibilitaet.md) | Welches Twig auf welchem PHP läuft und was Composer installiert, fehlendes Twig, Upgrades von Twig, PHP und Exponential, Velocity | 15 Minuten |
| [Template-Syntax prüfen](template-syntaxpruefung.md) | `exp:template:check` für `.tpl`, `.stpl` und `.twig`: Ziele, Stufen, Ausgabeformate, Baselines, CI und Hooks, jede Regel ([Regeln](../referenz/template-syntaxpruefung-regeln.md)) | 15 Minuten, dazu die Referenz |
| [Templates zwischen Template-Engines konvertieren](template-konvertierung.md) | Ein Template oder ein ganzes Design zwischen Exponential-Templates (`.tpl`) und Smarty-Templates (`.stpl`) mit `exp:template:convert` konvertiert: jede Option, die Ausgabe und die Exit-Codes, die Markierung, die Handänderungen schützt, die Override-Einstellungen, dasselbe aus PHP | 15 Minuten, dazu die Referenz |
| [Templates und Design](templates-und-design.md) | Das Design, das Sie verwenden, das Template, das ein Stück einer Seite geschrieben hat, einen Override, den Sie rückgängig machen können, das Design admin4 | 15 Minuten |
| [Extensions](extensions.md) | Eine Extension gefunden, installiert, eingeschaltet und konfiguriert; eine eigene gebaut und veröffentlicht | 45 Minuten |
| [Die Seite „Extensions“](extensions-seite.md) | Extensions in einer einzigen Liste aktiviert, deaktiviert und sortiert, die Änderungen mit ihren Risiken geprüft und angewendet, die geschriebene und die tatsächliche Ladereihenfolge auseinandergehalten | 10 Minuten |
| [Eine Extension dokumentieren](eine-extension-dokumentieren.md) | README.md und INSTALL.md oben in der Extension, jede weitere Seite als Markdown (.md) in ihrem doc/, auf Englisch; die Seiten im Hilfecenter mit Reihenfolge, Titeln und Kontexthilfe; ein altes Klartextdokument in Markdown umgewandelt | 20 Minuten |
| [Bereitstellung](bereitstellung.md) | Die Site ausgeliefert von Apache mit PHP-FPM, von Velocity oder von FrankenPHP, mit HTTPS | 30 Minuten |
| [.htaccess und config.php von der Konsole aus einrichten](setup-dateien-von-der-konsole.md) | `.htaccess` und `config.php` aus ihren Vorlagen kopiert, mit Sicherung und ohne stilles Überschreiben, eine Einstellung in `config.php` ohne Editor gelesen, gesetzt und entfernt, die Dateien nach einem Upgrade mit den neuen Vorlagen verglichen | 10 Minuten |
| [Betrieb einer Site](betrieb-einer-website.md) | Die richtigen Caches geleert, Cronjobs in Betrieb genommen, den statischen Cache und Preload eingeschaltet, eine Sicherung, eine Checkliste | 30 Minuten |
| [Systeminformationen](systeminformationen.md) | Welcher Server geantwortet hat und wie er PHP ausführt, die Zustandsprüfungen gelesen und umgesetzt, die Übersichtskarten verstanden, einen maskierten Bericht für den Support heruntergeladen, dasselbe über die Kommandozeile | 15 Minuten |
| [Zeitabhängige Inhalte cachen](zeitabhaengige-inhalte-cachen.md) | Kommende Termine, Beitrag des Tages, Öffnungszeiten, Countdowns, befristete Hinweise und Live-Ticker mit `cache_until` gecacht, im Pagelayout, in Layouts-Blöcken und in Cache-Blöcken, von `cache_ttl` umgestiegen, mit curl und der Debug-Leiste geprüft, die Zeitzone eingerichtet | 25 Minuten |
| [Seitenanker](seitenanker.md) | Jede Überschrift und jeder Abschnitt der Seiten eines Siteaccess verlinkbar (`seite#abschnitt`), der Sprung hält bei jeder Breite mit und ohne JavaScript unter der Kopfzeile, jede Einstellung von `[PageAnchorSettings]` gesetzt, über die optionale Liste der Abschnitte entschieden, je Domain getestet ([Testen und Fehlersuche](seitenanker-testen-und-fehlersuche.md), [ältere Kernel](seitenanker-auf-aelterem-kernel.md)) | 30 Minuten |
| [Caches](caches.md) | Jeden Cache in seiner Gruppe gelesen, mit seinem Inhalt, seiner Größe und dem Zeitpunkt der letzten Leerung, ein Cache, eine Gruppe oder alle geleert mit der Bestätigung, die nennt, was wegfällt, Velocitys Antwort-Cache und Neustart verstanden, dasselbe aus einer Shell | 15 Minuten |
| [Benchmarks](benchmarking.md) | Seiten gemessen, aus dem Cache und gerendert, Apache gegen Velocity, eine Codeänderung und eine Bereitstellung auf Rückschritte geprüft, die Performance-Prüfung der CI verstanden | 30 Minuten |
| [Listen von Inhaltsknoten](inhaltsknotenlisten.md) | Welche Knotenlisten die Datenbank mit `SELECT DISTINCT` liest und welche ohne, warum die Listen gleich bleiben, was es auf großen Sites gebracht hat, `NodeListDistinct=always` für den Weg zurück, eine feste Reihenfolge für Listen, die durch Gleichstände blättern | 10 Minuten |
| [Cronjobs](cronjobs.md) | Jeden Teil und jedes Skript gesehen, einen Teil und ein einzelnes Skript ausgeführt und im Browser verfolgt, die Crontab-Zeilen installiert, die Logs gelesen, die üblichen Probleme gelöst | 30 Minuten |
| [Benachrichtigungen für Ihre Erweiterung](benutzerbenachrichtigungen-entwickler.md) | Einen Benachrichtigungstyp geschrieben und registriert, `expUserNotificationService::notify` mit den wichtigen Optionen aufgerufen, die Namensregel, die Erkennung der Funktion und die Regel, dass die Quelle entscheidet, wann sie benachrichtigt | 20 Minuten |
| [Caches vorwärmen](caches-vorwaermen.md) | Eine Site über Setup > Vorladen und aus der Shell vorgewärmt, einen Probelauf gelesen, einen Lauf verfolgt und seine defekten Links und Bild-Aliase gelesen, die Cron-Zeile installiert, die Adresse eines Siteaccess geprüft | 15 Minuten |
| [Der Request Shield](request-shield.md) | Request Shield auf einer bestehenden Website: die eigenen Regeln der Website, prüfen, testen und nachverfolgen, Beobachten oder Durchsetzen, eine Ausnahme, Pausieren, die Bibliothek aktualisiert; danach das [Kochbuch](../hilfe/request-shield/kochbuch.md) mit Rezepten und die [Konfigurationsreferenz](../hilfe/request-shield/konfigurationsreferenz.md) | 20 Minuten |
| [Statische Websites auf GitHub Pages hosten mit Exponential 6.0.15+](statische-websites-auf-github-pages-hosten.md) | Eine kostenlose öffentliche Kopie einer Website: ein Ziel eingerichtet, ein Build, ein Probelauf, eine Vorschau unterhalb des Repository-Pfads, die Linkprüfung, der Push in einen Pages-Branch, die Befehle in CI | 20 Minuten |
| [Statisches Veröffentlichen: Repositorys und Zugangsdaten](statisches-veroeffentlichen-repositorys-und-zugangsdaten.md) | Der Ordner des Ziels als sein Git-Repository, ein Commit und Tag pro Veröffentlichung, ein Token oder Deploy-Key, der nie auf eine Befehlszeile oder in ein Log gelangt, wartende Pushes erneut gesendet | 20 Minuten |
| [Statisches Veröffentlichen: Verlauf und Zurücknehmen](statisches-veroeffentlichen-verlauf-und-zuruecknehmen.md) | Die Veröffentlichungen eines Ziels, und eine frühere wieder online als neuer Commit und Tag, der Verlauf bleibt | 10 Minuten |
| [Statisches Veröffentlichen: dynamische Funktionen](statisches-veroeffentlichen-dynamische-funktionen.md) | Was eine statische Kopie nicht kann und ihr Ersatz, Suchindex und Suchseite, der Formular-Endpunkt, Weiterleitungsseiten, Veröffentlichen beim Veröffentlichen von Inhalten und nach Zeitplan | 20 Minuten |
| [Statisches Veröffentlichen: SSH-Deploy-Keys](statisches-veroeffentlichen-deploy-keys.md) | Ein Schlüssel für ein Repository, von Exponential erzeugt, die private Hälfte im Geheimnisspeicher, die öffentliche beim Git-Host | 10 Minuten |
| [Verschlüsselung: gespeicherte Inhalte schützen](verschluesselung/README.md) | Ein Attribut verschlüsselt gespeichert und nur per Richtlinie lesbar, der Site-Schlüssel im Geheimnisspeicher und gesichert, Suche, Sortierung und Caches ohne die Werte, die vorhandenen Werte verschlüsselt, der Selbsttest bestanden | 20 Minuten |
| [Statisches Veröffentlichen: ein Überblick für Administratoren](statisches-veroeffentlichen.md) | Ziele, Builds, Veröffentlichungen, Verlauf und Trigger; was eine Installation braucht; eine Checkliste zum Einschalten | 10 Minuten |
| [Statisches Veröffentlichen: eigene Domains und DNS](statisches-veroeffentlichen-eigene-domains-und-dns.md) | Eine Kopie unter Ihrer eigenen Domain: `CNAME`, die DNS-Einträge, die DNS-Prüfung, HTTPS | 15 Minuten |
| [Statisches Veröffentlichen: CI und GitHub Actions](statisches-veroeffentlichen-ci-und-github-actions.md) | Die Befehle in einem CI-Job, der Pages-Workflow Zeile für Zeile erklärt, die Startvorlage | 20 Minuten |
| [Statisches Veröffentlichen: Fehlerbehebung](statisches-veroeffentlichen-fehlerbehebung.md) | Symptome bei Einstellungen, Builds, Pushes und GitHub Pages, mit Ursache und Lösung | 10 Minuten |
| [Statisches Veröffentlichen: Grenzen und GitHub-Bedingungen](statisches-veroeffentlichen-grenzen-und-github-bedingungen.md) | Die vor jedem Push geprüften Größengrenzen, ein kleinerer Build, welche Sites auf GitHub Pages gehören | 10 Minuten |
| [Statisches Veröffentlichen für Multisite-Installationen](statisches-veroeffentlichen-fuer-multisite-installationen.md) | Ein Ziel je Siteaccess und Sprache, gemeinsame Zugangsdaten, Richtlinien je Ziel | 15 Minuten |
| [Statisches Veröffentlichen unter Windows und in Clustern](statisches-veroeffentlichen-unter-windows-und-in-clustern.md) | Git, Pfade und Zeilenenden unter Windows, Bauen auf einem Cluster-Knoten, Velocity | 10 Minuten |
| [Vom statischen Cache zum statischen Veröffentlichen](vom-statischen-cache-zum-statischen-veroeffentlichen.md) | Beide Funktionen verglichen, welche wann, eine Site umstellen | 15 Minuten |
| [Öffentlich entwickeln, kostenlos veröffentlichen](oeffentlich-entwickeln-kostenlos-veroeffentlichen.md) | Tutorial: der Code in einem öffentlichen Repository, Inhalte in Exponential, die Kopie auf GitHub Pages, Veröffentlichen von selbst | 30 Minuten |
| [Ein statisches Blog mit Exponential](ein-statisches-blog-mit-exponential.md) | Tutorial: Beiträge, Blättern, Suche und neue Beiträge, die sich selbst veröffentlichen | 30 Minuten |
| [Eine statische Dokumentations-Site](eine-statische-dokumentations-site.md) | Tutorial: Suche, Sitemap, Weiterleitungen von alten Adressen, eine Linkprüfung, Veröffentlichen mit jedem Release | 30 Minuten |
| [Von einer statischen HTML-Site zu Exponential und zurück zu statisch](von-statischem-html-zu-exponential-und-zurueck.md) | Tutorial: Design und Inhalte übernommen, alte `.html`-Adressen weitergeleitet, dieselbe Adresse behalten | 60 Minuten |
| [Benutzerverwaltung von der Konsole](benutzerverwaltung-von-der-konsole.md) | Konten mit `exp:user` aufgelistet, angesehen, angelegt, geändert, deaktiviert, aktiviert und entfernt; Passwörter zurückgesetzt, ohne eines auf einer Befehlszeile; Registrierungen freigegeben; dasselbe in Skripten mit `--format=json` | 20 Minuten |
| [Seiten-Caching mit LiteSpeed und OpenLiteSpeed](seiten-cache-mit-litespeed.md) | Den Seiten-Cache eines LiteSpeed- oder OpenLiteSpeed-Servers für anonyme Besucher und Crawler ohne Plugin eingeschaltet, aus `.htaccess`, dem virtuellen Host oder einem Control Panel; einen Treffer in den Headern gesehen und gesehen, dass eine angemeldete Anfrage nie einer ist, Seiten geleert, die üblichen Probleme gelöst | 20 Minuten |
| [Varnish vor Exponential](varnish/README.md) | Varnish 7 mit xkey aus der mitgelieferten Referenz-VCL eingerichtet, den HTTP-Cache des Kernels seine Purge-Tags senden lassen (`TagHeader=xkey`), Leeren über `exp_proxy_purge`, angemeldete Besucher durchgereicht, Treffer und Leeren mit curl und varnishlog nachgewiesen; mit 19 Seiten zu VCL, Einstellungen, Leeren, Sicherheit, Fehlersuche, Velocity, nginx, Cloudflare, Platform/DXP und Migration | 30 Minuten, dazu die Referenz |
| [LiteSpeed Cache vor Exponential](litespeed/README.md) | LSCache von OpenLiteSpeed oder LiteSpeed Enterprise, gesteuert durch die Header des Kernels (`X-LiteSpeed-Cache-Control`, `X-LiteSpeed-Tag`), angemeldete Benutzer im privaten Cache, Leeren durch den Treiber `litespeed` von `exp_proxy_purge`, der Notschalter, Treffer und Leeren mit curl nachgewiesen; 8 Seiten | 30 Minuten, plus Nachschlagen |
| [Cloudflare mit Exponential](cloudflare/README.md) | Die Website hinter Cloudflare mit TLS im Modus Full (strict) und der echten Adresse des Besuchers, anonyme Seiten am Edge gecacht mit einer Cache Rule, die angemeldete Besucher umgeht, Leeren beim Veröffentlichen über `exp_proxy_purge` (`Type=cloudflare`), WAF- und Rate-Limiting-Regeln, Access und Tunnel für die Administration, R2 als Dateispeicher, Frontends auf Workers und Pages, Load Balancing und eine Checkliste für das Go-Live | 20 Minuten pro Seite |
| [HAProxy vor Exponential](haproxy/README.md) | Ein oder mehrere Exponential-Knoten hinter HAProxy: Topologien vom einzelnen Knoten bis zum gewichteten Cluster hinter Cloudflare mit HTTP/3-Front, SNI-Durchreichen oder TLS-Terminierung, das PROXY-Protokoll und `TrustedProxies[]` für die echte Adresse des Besuchers, Zustandsprüfungen, die belegen, dass PHP antwortet, mit einer Untergrenze aus Last-Resort-Servern, Gewichte, Drain und Deployments ohne Ausfall, gemeinsame Sitzungen, Dateien und Caches, Rate Limits, Logs, der Stats-Socket, drei vollständige Beispielkonfigurationen (auch für Exponential Platform), Fehlersuche und eine Checkliste für das Go-Live; 11 Seiten | 20 Minuten pro Seite |
| [Exponential Platform Multi-Kernel Bridge](platform-multi-kernel/README.md) | WordPress, Laravel, Drupal, Joomla, Symfony-Anwendungen, CodeIgniter, andere Exponential-Installationen und jede HTTP-, Python- oder Ruby-Anwendung neben einem Exponential-Platform-Projekt auf DXP 2.5 bis 6.x: Installation je Plattformlinie, die Konsolenbefehle `exponential:kernel:*`, eine Seite je Bridge mit Modus im Prozess oder über Proxy je Linie, die signierte Identität und OpenID Connect über den Kernel, Rollenzuordnungen, ein Leeren für alle Cache-Ebenen, vertrauenswürdige Header und Cookie-Trennung, Profile und Konformität, die Kompatibilitätsmatrix und Fehlersuche, und zuerst die zwei Pfade: eine bestehende Website migrieren (unverändert hinter der Plattform, Inhaltsimporte in Stufen, reines Exponential) und eine neue Website installieren; 19 Seiten | 15 Minuten pro Seite |
| [Workflows](workflows.md) | Eine Freigabe vor dem Veröffentlichen mit ihrem Trigger eingerichtet, jeden wartenden Prozess unter Setup > Workflow-Prozesse in Worten gelesen, den Workflow-Cronjob geprüft, einen hängenden Prozess sicher abgebrochen, die Trigger und Workflow-Gruppen gelesen und eine Gruppe entfernt im Wissen, was mit ihr wegfällt | 30 Minuten |
| [Wartungsmodus](wartungsmodus.md) | Die Site für ein Zeitfenster vom Netz genommen, mit einer Meldung, einem voraussichtlichen Ende und durchgelassenen Testern, die Vorschau geprüft, die Site über die Seite und aus einer Shell zurückgeholt, die üblichen Aussperrungen gelöst | 20 Minuten |
| [Sicherheit und Audit](sicherheit-und-audit.md) | Die Härtung geprüft, Rollen, die nur das Nötige geben, das Audit-Protokoll gelesen, Debug-Ausgabe nur für Ihre Adresse | 30 Minuten |
| [Zweistufige Anmeldung](zwei-faktor-anmeldung.md) | Einen Code aus einer Authenticator-App oder per E-Mail nach dem Passwort: von einem Benutzer eingerichtet, vom Eigentümer eingeschaltet oder vorgeschrieben, ein verlorenes Telefon behandelt, Schaltflächen für Social Login | 15 Minuten |
| [Passkeys](passkeys.md) | Einen Passkey unter Mein Konto hinzugefügt, benannt und entfernt, mit der Schaltfläche oder dem Autofill des Browsers angemeldet, ein verlorenes Gerät behandelt; die Einstellungen, die Tabelle und wie ein Passkey geprüft wird | 15 Minuten |
| [Identität bestätigen](identitaet-bestaetigen.md) | Die Frage vor heiklen Aktionen: die fünf Gruppen und ihre Regeln, Inhalte unter Setup eingeschaltet, eine Regel für die Ansicht einer Extension ergänzt, was mit der Anfrage geschieht, wo nie gefragt wird | 15 Minuten |
| [Die Einstellungsseite](einstellungsseite.md) | Die Herkunft jedes INI-Werts unter Setup > INI-Einstellungen mit seiner Override-Kette gelesen, eine Einstellung in jeder Datei gefunden, zwei Siteaccesses verglichen, ein Wert geändert und seine Wirkung unter PHP-FPM und Velocity gesehen, Geheimnisse maskiert gehalten | 20 Minuten |
| [RSS-Feeds](rss-feeds.md) | Jeden Export und Import auf der überarbeiteten RSS-Seite gelesen, mit Adresse, Quellen, Einträgen und letztem Lauf, den Import-Cronjob geprüft, einen Feed entfernt im Wissen, was das für seine Leser bedeutet | 20 Minuten |
| [Seitenaufrufe zählen](seitenaufrufe-zaehlen.md) | Seitenaufrufe aus den Zugriffsprotokollen gezählt, für eine Site, für Siteaccesses mit eigenen Protokollen und für viele Siteaccesses in einem Protokoll; warum der Cronjob für mehrere Sites neu gebaut wurde, ein Probelauf gelesen, Rotation, Robots und die Umstellung vom bisherigen Cronjob | 20 Minuten |
| [Seitenaufrufe im Cluster](seitenaufrufe-im-cluster.md) | Die Seitenaufrufe jedes Knotens hinter einem Lastverteiler, jedes Hosts und eines vorgeschalteten Webservers: wie der zählende Knoten jedes Protokoll kopiert und jede Kopie einmal zählt, jede Einstellung, die Befehle, geplante Aufgaben in Plesk und systemd-Timer, Rotation, Fehlerbehebung und der Umstieg vom Zähler mit einem Protokoll oder von eigenen Skripten einer Site | 25 Minuten |
| [Caches aus dem DFS-Cluster nach Valkey verlegen](caches-aus-dem-dfs-cluster-nach-valkey.md) | Die Caches einer DFS-Cluster-Site in Valkey, während Bilder und Uploads im Cluster bleiben: die Voraussetzungen auf jedem Knoten, der verteilende Handler und gemeinsame Ablaufzeitpunkte, mehrere Knoten umstellen, prüfen, dass keine Cache-Zeilen mehr geschrieben werden, die alten Zeilen und Dateien entfernen, zurück | 20 Minuten |
| [Klassengruppen](klassengruppen.md) | Jede Klassengruppe mit ihren Klassen und Objekten gelesen, bevor sie angehakt wird gewusst, was das Entfernen einer Gruppe entfernen würde, eine Gruppe sicher entfernt | 15 Minuten |
| [Datentypen](datentypen.md) | Jeden Datentyp des Kernels und der Extensions mit Anbieter, Klasse und Merkmalen gelesen, wie viel der Inhalte ihn nutzt, ein Datentyp mit Templates, Klassen und Knoten, und Inhalte, deren Datentyp nichts registriert, gefunden und repariert | 15 Minuten |
| [Sektionen](sektionen.md) | Sektionen verstanden und auf den überarbeiteten Seiten gesehen, eine angelegt, Inhalte ihr zugewiesen, eine Rolle auf sie beschränkt, ein Template für sie überschrieben, eine ungenutzte entfernt, die üblichen Probleme gelöst | 30 Minuten |
| [Rollen, Richtlinien und nicht aktivierte Benutzer](rollen-und-richtlinien.md) | Jede Rolle gelesen mit dem, was sie gibt und wem, ihre Richtlinien als Sätze, eine Rolle mit eingeschränkten Richtlinien gebaut und per Drag and Drop sortiert, einer Gruppe zugewiesen, und unvollständige Registrierungen aktiviert, erneut gemailt oder entfernt | 25 Minuten |
| [Neue Redakteurskonten freigeben](neue-redakteurskonten-freigeben.md) | Die Freigabe neuer Redakteurskonten mit `adduserapproval.php` eingerichtet oder geprüft, das neue Konto eines Redakteurs von der Anfrage bis zur Mail mit ihrem Link verfolgt, in der Administration freigegeben und abgelehnt, das verweigerte Verschieben und die Einträge im Prüfprotokoll gelesen, im Workflow-Ereignis geändert, wer was freigibt | 15 Minuten |
| [Der Design-Umschalter der Administration](ui-umschalter-design.md) | Die Designs eingerichtet, die ein Benutzer für seine eigene Sitzung wählen darf, ein installiertes oder Extension-Design mit seiner Fallback-Kette hinzugefügt, das Umschaltwerkzeug in jedem angebotenen Design, `uiswitch/design` einer Rolle gegeben, den Umschalter getestet und die üblichen Probleme gelöst | 20 Minuten |
| [Pakete](pakete.md) | Jedes Repository und Paket unter Setup > Pakete gelesen, mit Installationszustand, Größe und Abhängigkeiten, die eigenen Pakete des Installationsprogramms erkannt, ein Paket im klassischen oder im JSON-Format heruntergeladen, einen Upload vor der Annahme validiert, ein Paket im Hintergrund oder als Entwürfe installiert, ein Paket entfernt im Wissen, was wegfällt | 20 Minuten |
| [Klassische Menüs](klassische-menueeinstellungen.md) | Ob für Ihren Siteaccess Design > Menüs (klassisch) zählt oder Layouts, die vier Anordnungen und was jede auflistet, fünf Rezepte mit ihren genauen Zeilen, klassische Menüs aus eigenen Templates gezeichnet | 20 Minuten |
| [Sitzungen](sitzungen.md) | Wer sich kürzlich angemeldet hat und wer gerade angemeldet ist, den Session-Handler verstanden, Sitzungen gesucht, sortiert und sicher entfernt, ohne sich selbst abzumelden | 15 Minuten |
| [Ihre Geräte und Sitzungen](ihre-geraete-und-sitzungen.md) | Jedes bei einem Konto angemeldete Gerät mit Browser, Ort und Anmeldemethode gelesen, ein Gerät oder alle anderen endgültig abgemeldet, die E-Mail über ein neues Gerät ab- oder angeschaltet, ein Benutzer von einem Administrator überall abgemeldet | 10 Minuten |
| [Lesezeichen](lesezeichen.md) | Ihre Lesezeichen nach Ordnern gruppiert mit ihrem Zustand gelesen, gefunden, sortiert und geblättert, durch Auswählen oder Ziehen zwischen Ordnern verschoben, einen Ordner umbenannt und entfernt im Wissen, was mit seinem Inhalt geschieht, die üblichen Probleme gelöst | 15 Minuten |
| [Versionen eines Objekts](inhaltsverlauf.md) | Die Versionen eines Eintrags nach Status, Übersetzung und Ersteller gelesen, zwei verglichen, aus einer alten Version einen neuen Entwurf in der gewählten Übersetzung erzeugt, Versionen entfernt im Wissen, was bleibt, wer was sieht | 15 Minuten |
| [Meine Entwürfe und meine ausstehenden Einträge](entwuerfe-und-ausstehende-objekte.md) | Ihre Entwürfe nach Übersetzung, Klasse und Alter gefunden und einzeln, per Auswahl oder wenn sie alt sind entfernt, Ihre ausstehenden Versionen mit dem gelesen, was sie aufhält, die Versionen geöffnet, die auf Ihre Freigabe warten | 10 Minuten |
| [Gesammelte Informationen](gesammelte-informationen.md) | Die Formulare, die Daten gesammelt haben, gefunden und sortiert, ihre Sammlungen gelesen und als CSV exportiert, Sammlungen nach einem Export entfernt, die üblichen Probleme gelöst | 15 Minuten |
| [PDF-Exporte](pdf-exporte.md) | Ein PDF aus einem Teil des Inhaltsbaums erstellt, einmalig oder bei Bedarf erzeugt, aus der Liste heruntergeladen und neu erzeugt, sein Formular fehlerfrei ausgefüllt, einen Export entfernt im Wissen, welche Datei mit ihm wegfällt | 15 Minuten |
| [Links, URL-Aliase, Platzhalter und Suchstatistiken](urls-und-aliase.md) | Defekte und ungeprüfte Links mit den Objekten gefunden, die sie verwenden, Links von Hand markiert, einen globalen Alias und einen Platzhalter angelegt und ausprobiert, die Suchbegriffe gelesen, die nichts finden, die üblichen Probleme gelöst | 30 Minuten |
| [Layout-Sets: eine Seite, andere Formen](layout-sets.md) | Eine Seite im Drucklayout und als OPML-Gliederung geöffnet, jede Einstellung der `layout.ini` gelesen, einem Design eine eigene Druckseite und einen Override für ein Layout gegeben, ein eigenes Layout-Set angelegt, das Caching verstanden | 30 Minuten |
| [URL-Zuordnungen: Import, Export und Rückgängig](url-zuordnungen.md) | Eine Datei mit alten Adressen Zeile für Zeile in der Vorschau geprüft und als ein Import übernommen, ein Import aus der Historie zurückgenommen, die URL-Zuordnung exportiert, die Weiterleitungen mit Abfrage gelistet und entfernt | 15 Minuten |
| [Objektzustände](objektzustaende.md) | Eine Zustandsgruppe mit ihren Zuständen, sortiert und übersetzt, Inhalte einzeln und nach Teilbaum zwischen Zuständen verschoben, Rollen, die Zustände je Stufe lesen, bearbeiten und setzen, ein Prüf-Workflow, die üblichen Probleme gelöst | 30 Minuten |
| [Eigentümer ändern](eigentuemer-aendern.md) | Den Eigentümer eines Objekts und eines Teilbaums in der Administration nach einer Vorschau geändert, dasselbe auf der Kommandozeile mit --dry-run, die Anleitungen der Extension gefunden | 10 Minuten |
| [Benachrichtigungen: ausführen und Probleme beheben](benachrichtigungen-administrator.md) | Den Benachrichtigungs-Cronjob eingerichtet, die Statusseite gelesen, einen Lauf ohne E-Mail-Versand ausprobiert, die üblichen Probleme gelöst | 30 Minuten |
| [Benachrichtigungen: Architektur, Erweiterung und Tests](benachrichtigungen-entwickler.md) | Einen eigenen Ereignistyp und Handler, die an eine Adresse mailen, einen Test, der E-Mails in Dateien hält | 45 Minuten |
| [E-Mail-Einstellungen: einrichten und ausführen](mail-einstellungen-administrator.md) | Fußzeile und Links eingerichtet, die Statusseite gelesen, eine Bitte um Einstellung der E-Mails, einen Export und eine Löschung bearbeitet, die Schranke ohne Versand getestet | 30 Minuten |
| [E-Mail-Einstellungen: Kategorien, die E-Mail-Schranke und Tests](mail-einstellungen-entwickler.md) | Eine eigene Kategorie mit einem Handler für ältere Daten, E-Mails durch die Schranke, einen Test, der E-Mails in Dateien hält | 30 Minuten |
| [Inhaltssprachen](inhaltssprachen.md) | Eine Sprache mit der durchsuchbaren Auswahl hinzugefügt, von einem Siteaccess über SiteLanguageList angezeigt, Inhalte in sie übersetzt, Inhalte aus einer falschen Sprache herausgeholt, eine Sprache entfernt, ohne etwas zu verlieren | 30 Minuten |
| [Remote-Dienste und Apps](entfernte-dienste-und-apps.md) | Dienste aus der Shell und aus Python aufgerufen, ein persönliches API-Token, ein Portal-Frontend | 20 Minuten |
| [Persönliche API-Schlüssel](api-schluessel.md) | Einen Schlüssel auf der Site erstellt, mit nur den Scopes, die er braucht, REST damit aus curl und Python aufgerufen, einen Schlüssel rotiert und widerrufen; als Administrator: Schlüssel für eine Rolle erlaubt, jeden Schlüssel gesehen und widerrufen, das Audit gelesen | 20 Minuten |
| [Ein Frontend auf der GraphQL-API, Schritt für Schritt](graphql-schritt-fuer-schritt.md) | Die GraphQL-API mit einem Befehl eingeschaltet, ein Schlüssel für ein Frontend, ein Next.js-, Nuxt-, Astro-, HTML- oder Expo-Projekt aus dem Schema der Site erzeugt, seine Abfragen gespeichert und gecacht, die Mutationen eingeschaltet | 20 Minuten |
| [GraphQL-Rezepte](graphql-rezepte.md) | Ein Blog- oder News-Frontend, eine mobile App, ein statischer Build und ein KI-Agent auf der GraphQL-API, mit an den Demo-Inhalten erprobten Abfragen | 15 Minuten |
| [REST-API v1 und v2: eine Extension](rest-api-v1-und-v2.md) | Welche URL unter v1 und v2 aus der einen Extension `ezprestapi` antwortet, einen Client mit OAuth2 oder einem Schlüssel authentifiziert, die API mit curl aufgerufen, `rest.ini` gelesen, eine Installation weg vom veralteten `ezprestapiprovider` gebracht | 20 Minuten |
| [Custom Tags: die Entwickleranleitung](custom-tags-entwickler.md) | Ein Bibliothekstag mit typisierten Attributen, Verschachtelungsregeln und einem Template pro Ausgabe, ein Kernel-Tag für eine Site geändert, eine Art der Einwilligungsfassade, der Tag als Daten in den APIs | 20 Minuten |
| [Custom Tags auf Exponential Platform](custom-tags-plattform-bibliothek.md) | Die Plattform-Bibliothek neben der Kernel-Bibliothek: das Manifest (exp:customtag:export), Entwürfe und die Paritätsprüfung auf beiden Seiten, wie die Typen auf der Plattform gespeichert werden | 10 Minuten |
| [Inhalte aus PHP schreiben mit expContentWriter](inhalte-aus-php-schreiben.md) | Inhalte aus einem Skript mit jeweils wenigen Zeilen angelegt, geändert, übersetzt und entfernt, die Antwort gelesen, ein wiederholbarer Import, Inhalte in einer Migration, eine Integration, Berechtigungen im eigenen Code geprüft | 30 Minuten |
| [Upgrade](aktualisieren.md) | Eine Installation von 4.x, 5.x oder einer früheren 6.0.x auf die aktuelle 6.0-Linie gebracht und geprüft | 20 Minuten für eine kleine Site |
| [Upgrade mit xne](aktualisieren-mit-xne.md) | Eine Installation erkannt, ihre Fallen gelesen, das Upgrade geplant, mit geprüfter Sicherung und automatischem Rollback ausgeführt und von Hand zurückgerollt; unter Linux, macOS und Windows | 20 Minuten |
| [Upgrade mit der Konsole](aktualisieren-mit-der-konsole.md) | Den Zustand jedes Upgrade-Schritts gelesen, einen Probelauf gemacht, das Upgrade mit Sicherung in einem Aufruf ausgeführt, nach einem Fehler fortgesetzt, Abweichungen gefunden, dasselbe aus einer Pipeline | 15 Minuten |
| [Zu Exponential Components beitragen](zu-expcomponents-beitragen.md) | Eine Korrektur an einer Bibliothek des Kernels (dem Fork der Zeta Components) geklont, auf jeder unterstützten PHP-Version getestet, mit ihrem ChangeLog-Eintrag committet und als Pull-Request angeboten; wie Releases, Versionen und der Abgleich mit Upstream funktionieren | 30 Minuten, dann die Korrektur |
| [Die offiziellen Exponential-Repositories mit fork-exponential forken](forken-mit-fork-exponential.md) | Die offiziellen Repositories, oder nur die, die eine lauffähige Installation braucht, in die eigene Organisation oder das eigene Konto auf GitHub, GitLab, Gitea oder Forgejo geforkt, mit Upstream abgeglichen und mit ihm verglichen; das nötige Token und was die Lizenz verlangt | 15 Minuten |
| [Upgrade-Schritte für Erweiterungen](upgrade-schritte-fuer-erweiterungen.md) | Eine Tabelle, eine Spalte und eine Standardzeile einer Erweiterung zu Upgrade-Schritten gemacht, registriert, frisch, alt, zweimal und halb ausgeführt getestet | 30 Minuten |
| [Die Upgrade-Prüfung](upgrade-pruefung.md) | Die Dateien und die Datenbank unter Setup > Upgrade-Prüfung mit der Release verglichen, jede Art von Befund gelesen und behandelt, den Bericht heruntergeladen, dieselbe Prüfung aus einer Shell ausgeführt | 15 Minuten |
| [Migrationen](migrationen.md) | Was eine Migration ist und wann man sie nimmt, der Lebenszyklus vom Schreiben bis zum Push, wo Dateien liegen, Reihenfolge, Umgebungen, die Aufzeichnung, Transaktionen, die Sperre, jede Voreinstellung und jeder Schalter | 15 Minuten |
| [Migrationen: eine erste PHP-Migration, Schritt für Schritt](migrationen-tutorial.md) | Zwei PHP-Migrationen erzeugt, ausgefüllt, geprüft, simuliert, ausgeführt, aufgezeichnet, eine mit ihrem down() zurückgenommen, ein Fehler aus seinem Sicherungspunkt wiederhergestellt | 20 Minuten |
| [PHP-Migrationen](migrationen-php.md) | Die Klasse, plan(), up(), down() und detect(), der Kontext, Referenzen, Transaktionen, Fehler, Wartungsmodus, Ereignisse, Erweiterungen, Tests | Referenz |
| [Schritte von YAML-Migrationen](migrationen-yaml-schritte.md) | Die Schritttypen des Kernels: Inhalte in mehreren Sprachen, Orte, Versionen; Bezeichner, Workflows, welche Schritte sich selbst zurücknehmen, ein eigener Schritttyp | Referenz |
| [Migrationen: SQL und Einstellungen](migrationen-sql-und-einstellungen.md) | Tabellen, Spalten, Indizes und Zeilen auf jeder Engine, SQL-Dateien je Engine und für MongoDB, was nicht in einer Transaktion liegt, INI-Migrationen und Einstellungsschritte mit ihren Sicherungskopien | Referenz |
| [Migrationen: Zurücknehmen und Sicherungspunkte](migrationen-rueckgaengig-und-captions.md) | Die Sicherungspunkte eines Laufs, ihre Wiederverwendung, die automatische Wiederherstellung nach einem Fehler, ein Lauf, eine Migration oder ein beliebiger Sicherungspunkt von Hand zurückgenommen | 15 Minuten |
| [Migrationen: das Migrations-Repository](migrationen-repositories.md) | Die Statusdatei und das Laufprotokoll, das Repository der Site oder ein separates, ein Lauf ein Commit und Tag, gescheiterte Pushes und der Cronjob-Teil migrationpush | 10 Minuten |
| [Migrationen: Generatoren und das Aufzeichnen von Änderungen](migrationen-erzeugen-und-aufzeichnen.md) | Die eigenen Änderungen oder jede Änderung der Website als Schritte einer Migration aufgezeichnet, auf der Ebene der Operationen des Kernels und ohne personenbezogene Daten; die Befehle, Setup > Migrationen > Aufzeichnung, die Ereignisse und die Schritte, die daraus werden | 15 Minuten |
| [Migrationen: Pakete, Deploys und lange Läufe](migrationen-pakete-deploy-und-lange-laeufe.md) | Die Migrationen, die ein Paket mitbringt, und wann sie laufen, der Lauf des Kickstarters, `exp:velocity deploy --migrate`, Läufe in Teilen und gedrosselt, PHP-Migrationen in Stapeln mit Checkpoint, Läufe in der Warteschlange von expqueue | 15 Minuten |
| [Migrationen: Deploy auf entfernte Installationen](migrationen-remote-deploy.md) | `exp:migration:deploy` auf eine oder viele Gegenstellen gleichzeitig und im Gleichstand: Gegenstellen und Zugangsdaten per Name, ssh, sftp, rsync, FTP, Preflight und Prüfung auf allen, Umschalten und Rollback nach dem Prinzip alles oder nichts, Status und Verlauf | 15 Minuten |
| [Migrationen: Engines und Leistung](migrationen-engines-und-leistung.md) | Auf welchen Engines jede Familie der Migrations-Engine getestet wird (SQLite, MySQL/MariaDB, PostgreSQL, MongoDB), wie man die Matrix ausführt und wie die CI es tut, Zeit und Speicher von 1.000 Migrationen, eines großen Datenschritts und eines langen Laufs mit Checkpoints | 10 Minuten |
| [Migrationen: Fehlerbehebung](migrationen-fehlerbehebung.md) | Jede Meldung der Migrationsbefehle, was sie bedeutet und was zu tun ist | Referenz |
| [Migrationen im Hilfezentrum](../hilfe/migrationen/README.md) | Der Einstieg: 25 Rezepte (Tabellen, Klassen, Inhalte in großen Mengen, Rollen, Einstellungen, Tests, CI und Auslieferung), Seiten je Zielgruppe, die häufigen Fragen und die Fehlerbehebung nach Symptom | Referenz |
| [Fehlende Dateien und Bild-Aliase](fehlende-dateien.md) | Im Speicher fehlende Dateien und veraltete Bild-Aliase unterhalb eines Knotens gefunden, mit dem Ziel „Fehlende Dateien“ der defekten Beziehungen, jede Zeile gelesen und nach einer Vorschau aufgelöst (neu erzeugt, wiederhergestellt, erneut hochgeladen, ihre Referenz entfernt oder zur Prüfung markiert), dasselbe aus einer Shell, zuerst mit einem Probelauf | 15 Minuten |
| [Einen Fehler anhand seiner Referenz finden](fehler-anhand-der-referenz-finden.md) | Die Logzeilen einer fehlgeschlagenen Anfrage über die ERR-Referenz gefunden, die ihre Fehlerseite anzeigte, den Rest der Anfrage und das Audit jener Minute gelesen, dasselbe aus einer Shell, ohne personenbezogene Daten preiszugeben | 10 Minuten |

## Weg 1: Redakteure

Sie schreiben und verwalten Inhalte in der Administrationsoberfläche.

1. [Erste Schritte](erste-schritte.md): Abschnitte 4 bis 6 (die Site ansehen, erste Anmeldung, erste Inhalte).
2. [Das Inhaltsmodell und das Bearbeiten von Inhalten](inhaltsmodell-und-bearbeitung.md): Klassen, Objekte, der Online-Editor, die Tabelle der Unterelemente, das Bearbeiten mehrerer Knoten, der Papierkorb, Inhaltsjobs.
3. Vertiefung, wenn Sie sie brauchen:
   - [Die Tabelle der Unterelemente: Optionen und Spalten](../funktionen/6.0/optionen-der-unterelementtabelle.md) und [Blättern in Listen](../funktionen/6.0/seitenweise-listen-im-admin.md)
   - [Mehrere Einträge auf einmal bearbeiten](../bc/6.0/mehrere-elemente-bearbeiten.md)
   - [Online-Editor: TinyMCE 8](../funktionen/6.0/online-editor-tinymce8.md)
   - [Der Papierkorb: wer es gelöscht hat und wo es war](../funktionen/6.0/papierkorb-wer-und-wo.md)
   - [Große Vorgänge als Inhaltsjobs](../funktionen/6.0/inhaltsauftraege.md)
   - [Exponential Intelligence](../funktionen/6.0/erweiterungen/expai.md): der Schreibassistent, der Entwürfe im Tab Intelligence, im Bearbeitungsformular und in Vector schreibt
   - [Exponential Layouts](../bc/6.0/layouts.md): Seiten im Layout-Editor aus Layouts, Zonen und Blöcken zusammenstellen
   - [Objektzustände](objektzustaende.md): eine Stufe wie „In Prüfung“ oder „Freigegeben“ für Inhalte setzen
   - [PDF-Export](../funktionen/6.0/pdf-export.md), [Übersetzungen und Sprachen](../funktionen/6.0/uebersetzungen-und-sprachen.md), [Inhaltssprachen](inhaltssprachen.md) (die Anleitung)
   - [Ihre E-Mail-Einstellungen](../funktionen/6.0/e-mail-einstellungen.md): welche E-Mails Sie erhalten, Abmelden mit einem Klick, Ihre Daten
   - [Shop-Dashboard](../funktionen/6.0/shop-dashboard.md) und [Bestellbelege](../funktionen/6.0/bestellbelege.md), wenn Sie einen Shop betreiben

## Weg 2: Site-Gestalter

Sie bestimmen, wie die Site aussieht und welche Extensions sie verwendet.

1. [Erste Schritte](erste-schritte.md): Abschnitt 7 (erste Template-Änderung, per Klickpfad und per Datei).
2. [Das Inhaltsmodell und das Bearbeiten von Inhalten](inhaltsmodell-und-bearbeitung.md): das Modell, das Ihre Templates rendern.
3. [Templates und Design](templates-und-design.md): das Template finden, überschreiben, prüfen, das Design der Administration wechseln.
   Vertiefung:
   - [Template-Pfad-Kommentare](../funktionen/6.0/template-pfad-kommentare.md): sehen, welche Datei welches Markup geschrieben hat
   - [Template-Editor](../funktionen/6.0/template-editor-ueberschreibungen.md) und [Reihenfolge der Overrides](../funktionen/6.0/reihenfolge-der-template-ueberschreibungen.md)
   - [Die Exp-Debug-Leiste](../funktionen/6.0/exp-debug-leiste.md)
   - [Zeitabhängige Inhalte cachen](zeitabhaengige-inhalte-cachen.md): Seiten, die pünktlich ablaufen, mit `cache_until`
   - [Exponential Admin UI](../funktionen/6.0/exp-adminui.md): das Aussehen der Admin UI für die Administration, als eigener Siteaccess `adminui`
   - [Das Design der Administration wählen](../funktionen/6.0/ui-umschalter-design.md): admin4l, admin4, AdminUI oder das klassische Design je Benutzer und Sitzung, und [die zugehörige Anleitung](ui-umschalter-design.md)
   - [Exponential Layouts](../bc/6.0/layouts.md): Blöcke, Zonen und Regeln, im Browser gebaut
4. [Extensions](extensions.md): eine Extension finden, installieren, einschalten und konfigurieren. Vertiefung:
   - [Was eine neue Installation mitbringt](../funktionen/6.0/standard-extension-auslieferung.md), [die Liste der Extensions](../funktionen/6.0/extension-liste-und-downloads.md), [Ladereihenfolge](../funktionen/6.0/ladereihenfolge-der-extensions.md)
   - [Einstellungen über die Kommandozeile ändern](../funktionen/6.0/exp-ini-befehl.md), [INI-Overrides für mehrere Sites](../funktionen/6.0/ini-ueberschreibungen-fuer-mehrere-websites.md)
   - [Anfrageregeln](../funktionen/6.0/anfrageregeln.md), [robots.txt](../funktionen/6.0/robots-txt.md)
   - [Rollen und Richtlinien in Reihenfolge](../funktionen/6.0/reihenfolge-der-richtlinien-einer-rolle.md), [ausgeblendete Tabs der Administration](../funktionen/6.0/ausgeblendete-admin-reiter.md), [Objektzustände](objektzustaende.md) (Stufen wie Entwurf, in Prüfung und freigegeben, die Rollen berücksichtigen)
   - Eine Seite je Extension: [Index der Extensions](../funktionen/6.0/erweiterungen/README.md)

## Weg 3: Entwickler

Sie schreiben Extensions, Templates mit Logik, Befehle und Integrationen.

1. [Erste Schritte](erste-schritte.md), dann das Einstellungswerkzeug: [exp:ini](../funktionen/6.0/exp-ini-befehl.md).
2. [Extensions](extensions.md), Abschnitte 6 und 7: eine Extension von Hand oder mit den RAD-Assistenten bauen und veröffentlichen.
   Ihre Dokumentation: [Eine Extension dokumentieren](eine-extension-dokumentieren.md) (README.md und INSTALL.md oben, der Rest als Markdown in `doc/`).
   Erweiterungspunkte (RAD): [RAD-Werkzeuge](../funktionen/6.0/rad-werkzeuge.md), [die Erweiterungspunkte](../bc/6.0/rad-erweiterungspunkte.md), [die Erweiterungsoberfläche](../bc/6.0/rad-erweiterungsoberflaeche.md), [RAD-Sicherheit](../bc/6.0/rad-sicherheit.md).
3. Befehle, Cronjobs und Modul-Views als Klassen: [Befehle, Cronjob-Teile und Modul-Views](../bc/6.0/cli-cronjob-und-view-abstraktionen.md) und die [Spezifikation](../spezifikationen/6.0/ausfuehrbare-befehle-cronjobs-ansichten.md); [Konsole](../bc/6.0/konsole.md).
4. Metadaten und Dienste: [Remote-Dienste und Apps](entfernte-dienste-und-apps.md) (die Anleitung), [Persönliche API-Schlüssel](api-schluessel.md) (REST mit einem Schlüssel), [Metadaten von Extensions](../spezifikationen/6.0/extension-metadaten.md), [Backend-Dienste über ezjscore](../bc/6.0/backend-dienste-ueber-ezjscore.md).
5. Benachrichtigungen: [Architektur, Erweiterung und Tests](benachrichtigungen-entwickler.md), [die Spezifikation](../spezifikationen/6.0/benachrichtigungen.md), [die INI-Referenz](../spezifikationen/6.0/benachrichtigungen-ini.md), [die Befehle](../spezifikationen/6.0/benachrichtigungen-cli.md).
   E-Mail-Einstellungen: [Kategorien, die E-Mail-Schranke und Tests](mail-einstellungen-entwickler.md), [die Spezifikation](../spezifikationen/6.0/mail-einstellungen.md), [die Befehle](../spezifikationen/6.0/mail-einstellungen-cli.md), [die rechtliche Checkliste](../spezifikationen/6.0/mail-einstellungen-compliance.md).
6. Tests und Kompatibilität: [Continuous Integration](../spezifikationen/6.0/kontinuierliche-integration.md), [Unterstützung für PHP 8](../bc/6.0/php8.md).
   Die Bibliotheken des Kernels (`ezc*`-Klassen): [Exponential Components](../funktionen/6.0/expcomponents.md) und
   [Zu Exponential Components beitragen](zu-expcomponents-beitragen.md).
   Eigene Kopien der offiziellen Repositories, mit Upstream abgeglichen: [Die offiziellen Exponential-Repositories mit fork-exponential forken](forken-mit-fork-exponential.md).
   Inhalte aus eigenem PHP-Code (Skripte, Importe, Integrationen): [Inhalte aus PHP schreiben mit expContentWriter](inhalte-aus-php-schreiben.md).
   Änderungen an Datenbank und Inhalten einer Site im Code: [Migrationen](migrationen.md), beginnend mit [dem Tutorial](migrationen-tutorial.md), dann [PHP-Migrationen](migrationen-php.md) und [das Dateiformat](../spezifikationen/6.0/migrationsdateiformat.md).
7. Brücken zur Symfony-Plattform: [Legacy Bridge](../funktionen/6.0/legacy-bridge.md), [die Repositorys der Plattform](../geschichte/oekosystem.md).

## Weg 4: Betreiber

Sie betreiben die Installation: Server, Caches, Sicherungen, Upgrades, Sicherheit.

1. [Erste Schritte](erste-schritte.md), dann [Bereitstellung](bereitstellung.md) und [Betrieb einer Site](betrieb-einer-website.md).
2. Gezielt installieren: [Installation mit einem Befehl](../funktionen/6.0/installation-mit-einem-befehl.md), [Kickstarter](../funktionen/6.0/kickstarter-cli.md) für wiederholbare Installationen, [.htaccess und config.php von der Konsole](setup-dateien-von-der-konsole.md), [SQLite](../funktionen/6.0/sqlite-datenbank.md), [MongoDB](../funktionen/6.0/mongodb-datenbankunterstuetzung.md).
3. Der Webserver: [Velocity-Webserver](../funktionen/6.0/velocity-webserver.md), [sein Control Panel](../funktionen/6.0/velocity-control-panel.md), [HTTPS-Zertifikate](../funktionen/6.0/velocity-https-zertifikate.md), [Engines im Vergleich](../bc/6.0/velocity-engines.md), [FrankenPHP](../bc/6.0/frankenphp.md).
4. Caches und Geschwindigkeit: [Cache-Steuerung](../bc/6.0/cache-konsole.md), [HTTP-Caching](../bc/6.0/http-caching.md), [SQL-Abfrage-Cache](../bc/6.0/sql-abfrage-cache.md), [statischer Cache](../funktionen/6.0/generator-fuer-den-statischen-cache.md), [Preload](../funktionen/6.0/ansicht-websites-vorladen.md), [Benchmark](../funktionen/6.0/benchmark.md), die Anleitung [Benchmarks](benchmarking.md) und, unter LiteSpeed oder OpenLiteSpeed, [Seiten-Caching mit LiteSpeed und OpenLiteSpeed](seiten-cache-mit-litespeed.md); hinter Varnish [Varnish vor Exponential](varnish/README.md).
5. Gesund halten: [Benachrichtigungen](benachrichtigungen-administrator.md) (der Cronjob, die Statusseite, Fehlerbehebung), [E-Mail-Einstellungen](mail-einstellungen-administrator.md) (die Fußzeile, Einwilligung, Sperrliste, Aufbewahrung), [Wartungsmodus](../funktionen/6.0/wartungsmodus.md), [Reparatur aus dem Browser](../funktionen/6.0/reparatur-im-browser.md), [Prüfung der Dateikonsistenz](../funktionen/6.0/dateikonsistenzpruefung.md), [fehlende Dateien und Bild-Aliase](fehlende-dateien.md), [Cronjobs](../funktionen/6.0/cronjobs-in-der-konsole.md), [der Log-Viewer](../funktionen/6.0/log-betrachter.md) und [einen Fehler anhand seiner Referenz finden](fehler-anhand-der-referenz-finden.md), [Workflows und ihre wartenden Prozesse](workflows.md), [Audit-Protokoll](../funktionen/6.0/pruefprotokoll.md).
6. Sicherheit: [Sicherheit und Audit](sicherheit-und-audit.md) (die Anleitung), [Benutzerverwaltung von der Konsole](benutzerverwaltung-von-der-konsole.md), [Zweistufige Anmeldung](zwei-faktor-anmeldung.md), [Passkeys](passkeys.md), [Identität bestätigen](identitaet-bestaetigen.md), [Sicherheitsvorgaben vom September 2026](../spezifikationen/6.0/sicherheitsvorgaben-2026-09.md), [die Patches vom August 2026](../spezifikationen/6.0/sicherheitshaertung-2026-08.md), [die Härtung in 6.0.13](../spezifikationen/6.0/sicherheitshaertung-6.0.13.md).
7. Upgrade: Folgen Sie [Upgrade](aktualisieren.md); lesen Sie das [Changelog zu 6.0.15](../../changelogs/6.0/6.0.15.md), dann die Verhaltensänderungen von [Juli und August](../bc/6.0/verhaltensaenderungen-2026-07-08.md), [16. bis 30. September](../bc/6.0/verhaltensaenderungen-2026-09b.md) und [Oktober](../bc/6.0/verhaltensaenderungen-2026-10.md), in dieser Reihenfolge.
   Die eigenen Änderungen einer Site kommen als Migrationen: [Migrationen](migrationen.md), [Zurücknehmen und Sicherungspunkte](migrationen-rueckgaengig-und-captions.md), [das Migrations-Repository](migrationen-repositories.md).

## Verwandte Seiten

- Ein Wort, das Sie nicht kennen: [Glossar](../glossar.md).
- Was sich geändert hat und warum: [Geschichte](../geschichte/README.md); der Nachweis, dass nichts fehlt: [Abdeckung](../geschichte/abdeckung.md).
- Release Notes: [Changelogs von 6.0](../../changelogs/6.0/6.0.15.md) und [der Extensions](../../changelogs/extensions/README.md).
- Der Installationstext an einem Ort: [INSTALL](../INSTALL.md).

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
