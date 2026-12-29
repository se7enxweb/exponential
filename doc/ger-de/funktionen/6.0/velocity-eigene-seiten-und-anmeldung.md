# Die eigenen Seiten von Velocity: wer sie öffnen darf

**Exponential Velocity hat eigene Seiten unter `/Q/`: ein Control Panel, ein Dashboard, Zahlen für die Überwachung. Diese Seite sagt, wer sie öffnen darf und wie Sie von einem anderen Rechner aus hineinkommen.**

Es gibt zwei getrennte Passwörter. Das [Passwort eines Ordners](velocity-passwortschutz.md) schützt Ihre Website. Das **Panel-Passwort** schützt die eigenen Seiten des Servers. Das eine öffnet das andere nicht.

## Wer was öffnen darf

| Adresse | Was es ist | Ein Besucher | Ein Programm auf dem Server selbst |
|---|---|---|---|
| `/Q/health` | Geht es dem Server gut? | ja, nur den Status | ja, mit Zahlen |
| `/Q/panel` | Das Control Panel | die Anmeldeseite, sobald ein Passwort gewählt ist; vorher 403 | ja |
| `/Q/dashboard` | Live-Zahlen | nein, 403 | ja |
| `/Q/stats`, `/Q/metrics` | Zahlen für die Überwachung | nein, 403 | ja |
| `/Q/docs` | Die Dokumentation | nein, 403 | ja |
| `/Q/cluster/status` | Der Zustand eines Clusters | nein, 403 | ja |
| `/.well-known/openapi.json`, `/.well-known/mcp.json` | Eine Beschreibung für Programme | ja | ja |

„Auf dem Server selbst“ meint ein Programm, das dort läuft und über die Adresse fragt, etwa `http://127.0.0.1/Q/stats`.

**Sie haben einen Proxy auf demselben Rechner?** Lassen Sie ihn den Hostnamen und die Adresse des Besuchers weitergeben. Dann weiß Velocity, dass ein Besucher fragt. In nginx:

```
proxy_set_header Host $host;
proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
```

Kann Ihr Proxy das nicht, setzen Sie `Q.dashboard.local` auf `false`. Dann öffnet nur das Panel-Passwort oder das Token diese Seiten, auch auf dem Server selbst.

## Zuerst das Panel-Passwort wählen

```
qbixctl panel:password --root=/var/www/example/web
```

Der Befehl fragt zweimal. Geben Sie ihm dasselbe `--root` wie dem Server, und dasselbe `--config` oder `--conf-dir`, falls der Server eines hat. Ein Neustart ist nicht nötig.

Sie möchten sich lieber keines ausdenken? Dieser Befehl erzeugt ein starkes und zeigt es einmal:

```
qbixctl panel:password --root=/var/www/example/web --generate
```

**Was ein Passwort braucht:** mindestens 16 Zeichen, davon zehn verschiedene, mit einem Großbuchstaben, einem Kleinbuchstaben, einer Ziffer und einem Sonderzeichen. Gängige Wörter und Reihen wie `1234` werden abgelehnt. Der Befehl sagt Ihnen, was fehlt.

Bis Sie eines wählen, gilt ein erstes Passwort: `panel`. Ab Version 0.0.4.101 funktioniert es nur auf dem Server selbst oder mit dem Dashboard-Token, und es endet in dem Moment, in dem Sie Ihr eigenes wählen.

## Von einem anderen Rechner aus hineinkommen

**Mit dem Panel-Passwort.** Öffnen Sie `/Q/panel` und melden Sie sich an. Danach öffnen sich auch das Dashboard und die anderen Seiten.

**Mit dem Dashboard-Token**, für Programme wie eine Überwachung. Setzen Sie einen langen zufälligen Wert in den Einstellungen:

```
{ "Q": { "dashboard": { "token": "PUT-A-LONG-RANDOM-VALUE-HERE" } } }
```

Mit Exponential ist derselbe Wert `Token` im Block `DashboardSettings` der `velocity.ini`.

Senden Sie ihn dann mit jeder Anfrage:

```
curl -H "Authorization: Bearer PUT-A-LONG-RANDOM-VALUE-HERE" https://www.example.com/Q/metrics
```

`?token=` am Ende der Adresse funktioniert auch. Nehmen Sie lieber den Header: Adressen landen in Protokollen.

## Eine Adresse für Besucher öffnen oder schließen

```
{ "Q": { "webserver": { "builtin": { "visitors": {
  "/Q/docs": true, "/Q/docs/": true,
  "/.well-known/openapi.json": false
} } } } }
```

Mit diesen Zeilen dürfen alle die Dokumentation des Servers lesen, und niemand von außen bekommt `openapi.json`.

## Von außen prüfen

Führen Sie das auf einem **anderen** Rechner aus:

```
for a in health panel dashboard stats metrics docs; do
  curl -s -o /dev/null -w "%{http_code} $a\n" https://www.example.com/Q/$a
done
```

Sie wollen 200 für `health` und `panel` und 403 für die anderen. Eine 200 bei `dashboard` heißt, dass ein Proxy den Besucher verdeckt: siehe oben „Wer was öffnen darf“. Eine 403 bei `panel` heißt, dass noch niemand ein Panel-Passwort gewählt hat.

## Weiterlesen

- [Passwortschutz](velocity-passwortschutz.md)
- [.htaccess-Regeln umziehen](velocity-htaccess-regeln.md)
- [Das Dashboard](https://github.com/se7enxweb/exponential-velocity/blob/main/docs/dashboard.md) und [die Regeln für Panel-Passwörter](https://github.com/se7enxweb/exponential-velocity/blob/main/docs/passwords.md) im Repository (Englisch)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
