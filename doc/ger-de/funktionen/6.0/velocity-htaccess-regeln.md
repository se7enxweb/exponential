# .htaccess-Regeln zu Velocity umziehen

**Exponential Velocity liest keine `.htaccess`-Dateien. Keine Regel darin wirkt: kein Passwort, kein geschlossener Ordner, keine Weiterleitung. Sie schreiben die Regeln einmal in die Einstellungen der Website.**

**Tun Sie das, bevor Besucher den neuen Server erreichen.** Ein Ordner, den nur eine `.htaccess`-Datei schützt, ist offen, bis seine Regel in den Einstellungen steht.

## Was ohne Einstellung funktioniert

Eine Adresse, zu der es keine Datei gibt, geht an `index.php` im Dokumentenverzeichnis. Das tut die übliche `.htaccess` eines Content-Management-Systems für seine normalen Seiten. Enthält Ihre nur diese Zeilen, haben Sie dafür nichts zu tun.

Die Dateien `.htaccess` und `.htpasswd` selbst werden nie an einen Besucher gesendet. Die Antwort ist 403.

## Ihre Dateien finden

Listen Sie jede `.htaccess` der Website auf, auch die in den Ordnern darunter:

```
find /var/www/example/web -name .htaccess
```

Beim Start hilft Ihnen Velocity mit der im Dokumentenverzeichnis. Ab Version 0.0.4.101 schreibt es eine Zeile wie diese, solange die Einstellungen der Website keine solchen Regeln haben:

```
Notice: /var/www/example/web/.htaccess has 2 access rules that are not applied; see docs/migrate-apache.md
```

Die Ordner darunter sieht es nicht an. Diese prüfen Sie selbst.

## Was wird woraus

Alles kommt in die Einstellungen des Hosts: `Q`, `webserver`, `hosts`, dann der Name der Website.

| In `.htaccess` | In den Einstellungen |
|---|---|
| `AuthType Basic`, `AuthUserFile`, `Require valid-user` | `access.auth`, mit derselben Passwortdatei |
| `Require all denied` | `access.deny` |
| `<Files>`, `<FilesMatch>` mit `Require all denied` | `access.deny` mit `files` oder `filesMatch` |
| `RewriteRule ... [F]` | `access.deny` |
| `RewriteRule ... [R=301]` | `rewrite` |
| `DirectoryIndex` | `index` |
| `ErrorDocument` | `errorDocuments` |
| Alles an `index.php` | nichts zu tun |

**Startet Exponential Ihr Velocity?** Dann führen Sie Ihre Regeln in einer eigenen Datei unter `/etc/vc/conf-available/`. [Passwortschutz](velocity-passwortschutz.md) zeigt es in Schritt 2. Die Regeln, die Exponential selbst braucht, sind eingebaut: Aus seiner `.htaccess` kopieren Sie nichts.

## Ein Passwort

Apache, im Ordner `admin`:

```
AuthType Basic
AuthName "Staff"
AuthUserFile /var/www/example/.htpasswd
Require valid-user
```

Velocity:

```
"access": { "auth": [
  { "dir": "admin", "realm": "Staff", "userFile": "/var/www/example/.htpasswd" }
] }
```

Die Passwortdatei bleibt, wie sie ist. Alle Einzelheiten: [Passwortschutz](velocity-passwortschutz.md).

## Ein geschlossener Ordner

Apache:

```
RewriteRule ^private/ - [F]
```

Velocity:

```
"access": { "deny": [ { "dir": "private/" } ] }
```

## Eine Weiterleitung

Apache:

```
RewriteRule ^old/(.*)$ /new/$1 [R=301,L]
```

Velocity:

```
"rewrite": [ { "dir": "", "base": "/", "rules": [
  { "pattern": "^old/(.*)$", "target": "/new/$1", "flags": { "R": 301, "L": true } }
] } ]
```

Mehrere Regeln kommen in eine Liste `rules`, in der Reihenfolge der Datei.

## Ein vollständiges Beispiel

Eine Website mit einem Passwort, einem geschlossenen Ordner und einer Weiterleitung:

```
{ "Q": { "webserver": { "hosts": {
  "www.example.com": {
    "root": "/var/www/example/web",
    "access": {
      "auth": [
        { "dir": "admin", "realm": "Staff", "userFile": "/var/www/example/.htpasswd" }
      ],
      "deny": [ { "dir": "private/" } ]
    },
    "rewrite": [ { "dir": "", "base": "/", "rules": [
      { "pattern": "^old/(.*)$", "target": "/new/$1", "flags": { "R": 301, "L": true } }
    ] } ]
  }
} } } }
```

Starten Sie den Server nach jeder Änderung der Einstellungen neu, oder laden Sie ihn neu.

## Jede Regel prüfen

Fragen Sie jede Adresse ohne Passwort ab, bevor Besucher kommen:

```
curl -s -o /dev/null -w '%{http_code}\n' https://www.example.com/admin/
curl -s -o /dev/null -w '%{http_code}\n' https://www.example.com/private/
curl -s -o /dev/null -w '%{http_code} %{redirect_url}\n' https://www.example.com/old/page
```

Sie wollen **401** für den Ordner mit Passwort, **403** für den geschlossenen und **301** mit der neuen Adresse für die Weiterleitung. Eine 200 bei einer der ersten beiden heißt: offen.

## Was noch kein Gegenstück hat

- `Require user` und Gruppen: Geben Sie dem Ordner eine Passwortdatei mit nur diesen Personen.
- `Require ip`, oder „ein Passwort oder eine Adresse“.
- `AuthType Digest`.
- `Header` für einen einzelnen Ordner. Header für den ganzen Server stehen in den Einstellungen.

## Weiterlesen

- [Passwortschutz](velocity-passwortschutz.md)
- [Die eigenen Seiten des Servers: wer sie öffnen darf](velocity-eigene-seiten-und-anmeldung.md)
- [Jede Anweisung und ihre Einstellung (Englisch)](https://github.com/se7enxweb/exponential-velocity/blob/main/docs/migrate-apache.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
