# Passwortschutz mit Velocity

**Exponential Velocity schützt eine ganze Website oder einen einzelnen Ordner mit Benutzername und Passwort. Es liest die `.htpasswd`-Dateien, die Sie schon haben. Es braucht kein Apache und kein nginx davor.**

Der Browser fragt in einem eigenen kleinen Fenster nach Name und Passwort. Das heißt HTTP Basic Auth. Velocity kann es ab Version 0.0.4.64. **Nehmen Sie die aktuelle Version, mindestens 0.0.5.0.**

**Sie kommen von Apache?** Velocity liest keine `.htaccess`-Dateien. Ein Ordner, den nur eine `.htaccess`-Datei schützt, ist **offen**, bis Sie seine Regel in die Einstellungen schreiben. Lesen Sie zuerst [.htaccess-Regeln umziehen](velocity-htaccess-regeln.md).

## Einen Ordner in drei Schritten schützen

Die Beispiele nehmen die Website `www.example.com` mit dem Dokumentenverzeichnis `/var/www/example/web`. Setzen Sie Ihre eigenen Namen ein.

### 1. Die Passwortdatei anlegen

Legen Sie sie außerhalb des Dokumentenverzeichnisses ab, wo keine Adresse zu ihr führt.

```
htpasswd -cB /var/www/example/.htpasswd anna
```

Der Befehl fragt zweimal nach dem Passwort. `-c` legt eine neue Datei an **und leert eine, die schon da ist**: Lassen Sie es weg, wenn Sie einen zweiten Benutzer hinzufügen.

Sie haben den Befehl `htpasswd` nicht? Jede dieser beiden Zeilen fügt einen Benutzer hinzu:

```
printf 'anna:%s\n' "$(openssl passwd -apr1)" >> /var/www/example/.htpasswd
php -r 'echo "anna:", password_hash(trim(fgets(STDIN)), PASSWORD_BCRYPT), "\n";' >> /var/www/example/.htpasswd
```

Die erste fragt nach dem Passwort. Die zweite wartet, ohne etwas zu sagen: Tippen Sie das Passwort und drücken Sie die Eingabetaste. Es ist beim Tippen sichtbar.

Der Benutzer, unter dem der Server läuft, muss die Datei lesen können.

### 2. Ordner und Datei in den Einstellungen nennen

Die Einstellungen sind eine JSON-Datei: die, mit der Sie den Server starten (`--config=`), oder die Datei der Website unter `/etc/vc/sites-available/`.

```
{ "Q": { "webserver": { "hosts": {
  "www.example.com": {
    "root": "/var/www/example/web",
    "access": {
      "auth": [
        { "dir": "admin", "realm": "Staff", "userFile": "/var/www/example/.htpasswd" }
      ]
    }
  }
} } } }
```

- `dir` ist der Ordner, vom Dokumentenverzeichnis aus gesehen: `admin`, nicht `/var/www/example/web/admin`. Er gilt für alles darunter, Dateien und PHP-Seiten gleichermaßen.
- `realm` ist der Name, den der Browser in seinem Fenster zeigen kann.
- `userFile` ist die Passwortdatei mit ihrem vollen Pfad.

**Startet Exponential Ihr Velocity?** Dann schreibt es die Datei der Website bei jedem Start neu aus `velocity.ini`, und Ihre Änderung darin ginge verloren. Legen Sie die Regel in eine eigene Datei, `/etc/vc/conf-available/passwords.conf`, ohne `root`:

```
{ "Q": { "webserver": { "hosts": {
  "www.example.com": {
    "access": {
      "auth": [
        { "dir": "admin", "realm": "Staff", "userFile": "/var/www/example/.htpasswd" }
      ]
    }
  }
} } } }
```

Schalten Sie die Datei ein und starten Sie neu, im Ordner Ihrer Installation:

```
./console exp:velocity conf enable --apply passwords
./console exp:velocity restart
```

### 3. Den Server neu starten oder neu laden, dann prüfen

```
curl -s -o /dev/null -w '%{http_code}\n' https://www.example.com/admin/
curl -s -o /dev/null -w '%{http_code}\n' -u anna https://www.example.com/admin/
```

Die erste Zeile muss **401** antworten: kein Zutritt ohne Passwort. Die zweite fragt nach dem Passwort und muss **200** antworten. Antwortet die erste Zeile mit 200, ist der Ordner offen: siehe unten „Wenn es nicht funktioniert“.

## Weitere Beispiele

Jede Zeile kommt in die Liste `auth`.

**Die ganze Website**

```
{ "dir": "", "realm": "Staff", "userFile": "/var/www/example/.htpasswd" }
```

**Die ganze Website, mit einem offenen Ordner**

```
{ "dir": "", "realm": "Staff", "userFile": "/var/www/example/.htpasswd" },
{ "dir": "public", "off": true }
```

Der tiefste Ordner entscheidet.

**Zwei Ordner mit verschiedenen Personen**

```
{ "dir": "admin", "realm": "Administration", "userFile": "/var/www/example/admin.htpasswd" },
{ "dir": "clients", "realm": "Clients", "userFile": "/var/www/example/clients.htpasswd" }
```

**Einen Ordner für alle schließen**, auch für Personen mit Passwort. Das kommt neben `auth`, nicht hinein:

```
"deny": [ { "dir": "private/" } ]
```

## Personen hinzufügen, ändern und entfernen

Ändern Sie die Passwortdatei. Sie starten nichts neu: Schon die nächste Anfrage zählt.

```
htpasswd -B /var/www/example/.htpasswd bert
htpasswd -D /var/www/example/.htpasswd anna
```

Die erste Zeile fügt Bert hinzu oder gibt Bert ein neues Passwort. Die zweite entfernt Anna.

## Welche Passwörter funktionieren

| In der Datei | Erzeugt von | Funktioniert |
|---|---|---|
| `$2y$` (bcrypt) | `htpasswd -B`, PHP | ja, die beste Wahl |
| `$apr1$` | `htpasswd`, `openssl passwd -apr1` | ja |
| `$5$`, `$6$` | `htpasswd -2`, `openssl passwd -6` | ja |
| `{SHA}` | `htpasswd -s` | ja, aber schwach: Vergeben Sie ein neues Passwort |
| Klartext | `htpasswd -p` | nein |
| `$argon2id$` | PHP | nein |

Eine bcrypt-Prüfung ist absichtlich langsam, und sie läuft bei jeder Anfrage, auch für jedes Bild einer Seite. Erhöhen Sie bei Seiten mit vielen Bildern die Kosten von `htpasswd -B` nicht.

## Was Velocity antwortet

| Anfrage | Antwort |
|---|---|
| Geschützte Datei oder Seite, kein Passwort | 401 |
| Falsches Passwort | 401 |
| Richtiges Passwort | 200 |
| Offener Ordner in einem geschützten | 200 |
| Ordner unter `deny`, mit oder ohne Passwort | 403 |
| Passwortdatei fehlt, kein Passwort gesendet | 401 |
| Passwortdatei fehlt, Passwort gesendet | 500, und eine Zeile im Fehlerprotokoll |

Eine fehlende Passwortdatei öffnet den Ordner nie.

Ihre PHP-Seiten finden den Namen in `$_SERVER['PHP_AUTH_USER']`. `REMOTE_USER` und `AUTH_TYPE` sind nicht gesetzt. Ein Programm, das `REMOTE_USER` liest, braucht eine kleine Änderung.

## Hinter einem Lastverteiler oder Proxy

Der Proxy muss zwei Dinge weitergeben: den Hostnamen, nach dem der Besucher gefragt hat, und den Header `Authorization`. Schreiben Sie in nginx `proxy_set_header Host $host;`.

Fragt der Proxy `/Q/health`, um zu sehen, ob es dem Server gut geht, lassen Sie ihn über die Adresse fragen und nicht über den Namen einer Website, die für alles ein Passwort hat. Unter diesem Namen ist die Antwort 401.

## Wenn es nicht funktioniert

| Was Sie sehen | Warum | Was Sie tun |
|---|---|---|
| 200 ohne Passwort | Die Regel steht nur in `.htaccess` | Schreiben Sie sie in die Einstellungen |
| 200 ohne Passwort | Der Hostname in den Einstellungen ist nicht der, den Besucher benutzen | Nennen Sie jeden Namen der Website |
| 200 ohne Passwort | `dir` enthält den vollen Pfad des Servers | Schreiben Sie ihn ab dem Dokumentenverzeichnis |
| 200 ohne Passwort | Der Server wurde nicht neu gestartet oder neu geladen | Holen Sie es nach und prüfen Sie erneut |
| 401 mit richtigem Passwort | Das Passwort steht in einer Form in der Datei, die nicht funktioniert | Erzeugen Sie es neu mit `htpasswd -B` |
| 401 mit richtigem Passwort | Der Proxy gibt `Authorization` nicht weiter | Korrigieren Sie den Proxy |
| 500 | Der Server kann die Passwortdatei nicht lesen | Prüfen Sie Pfad und Rechte der Datei |

## Gut zu wissen

- **Nehmen Sie HTTPS.** Der Browser sendet das Passwort mit jeder Anfrage.
- **Es gibt keine Abmeldung.** Man schließt den Browser.
- **Falsche Passwörter sind nicht begrenzt.** Nehmen Sie lange Passwörter. Um das Raten zu bremsen, lassen Sie fail2ban oder Ihren Proxy die Antworten mit Status 401 im Zugriffsprotokoll zählen.
- **Alle in der Datei dürfen hinein.** Für einen kleineren Kreis geben Sie dem Ordner eine eigene Datei.
- **Das Passwort eines Ordners ist nicht das Passwort des Control Panels.** Siehe [Die eigenen Seiten des Servers](velocity-eigene-seiten-und-anmeldung.md).

## Weiterlesen

- [.htaccess-Regeln umziehen](velocity-htaccess-regeln.md)
- [Die eigenen Seiten des Servers: wer sie öffnen darf](velocity-eigene-seiten-und-anmeldung.md)
- [Die vollständige Referenz im Repository (Englisch)](https://github.com/se7enxweb/exponential-velocity/blob/main/docs/password-protection.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
