---
title: Fehlersuche in der Multi-Kernel Bridge
audience: developer, admin, hosting
summary: Was zu tun ist, wenn in einer Einrichtung der Multi-Kernel Bridge etwas nicht funktioniert - wo Sie zuerst nachsehen (doctor, status, route:match, die Korrelations-ID) und die bekannten Symptome mit Ursache und Lösung - Composer findet die Pakete nicht, kernel:add weist zurück, Cannot redeclare __(), die gestaltete 502-Seite, ein Benutzer über Proxy ist nicht angemeldet, die Signaturschlüssel werden nicht gelesen, ein Exponential-Ziel verliert seine Sitzung, WordPress antwortet 200 für unbekannte Seiten, Leeren und Events werden zurückgewiesen, der Modus hat sich nach einem Linien-Upgrade geändert, und die Exit-Codes.
keywords: Fehlersuche, Korrelations-ID, zurückgewiesen, Exit-Code, Kollisionsscanner, Fehlerseite, Circuit Breaker, Pool-PHP, persistente Worker, troubleshooting, kernel:doctor, kernel:status, route:match, correlation id, X-Request-Id, Release, Constraint, minimum-stability, refused, exit code 2, Cannot redeclare, collision scanner, 502, circuit breaker, error page, EXP_MKB_KEYS_FILE, env[], JSON quotes, prefix_cookies, eZSESSID, permalinks, 404, webhook 401, 409, --kernel-version, --reconfigure, pool PHP, persistent workers, Velocity, FrankenPHP
type: guide
---
# Fehlersuche

[MKB-Anleitung](README.md) · Zurück: [Kompatibilitätsmatrix](kompatibilitaetsmatrix.md)

## Wo Sie zuerst nachsehen

```bash
bin/console exponential:kernel:doctor -v                         # jeder Befund mit seiner Lösung
bin/console exponential:kernel:status                            # antwortet jeder Upstream über Proxy (sonst Exit 5)
bin/console exponential:kernel:route:match https://www.example.com/blog/hello   # wer diese Adresse ausliefert
bin/console exponential:kernel:list --format=yaml                # mode und mode_reason jeder Instanz
```

Wenn ein Besucher die Fehlerseite der Plattform sieht, zeigt sie eine **Korrelations-ID**. Dieselbe ID steht in der
Logzeile der Plattform und in der Anfrage an den Upstream (`X-Request-Id`), sodass Sie die Anfrage auf beiden Seiten
finden.

## Symptome

| Symptom | Ursache | Lösung |
|---|---|---|
| Composer findet keine Version des Bundles oder einer Bridge | Der Constraint nennt das Release einer anderen Linie | Das Release Ihrer Linie verlangen: `~1.4.0.0` auf DXP 6.x, `~1.3.0.0` auf 5.x, `~1.2.0.0` auf 4.6, `~1.1.0.0` auf 3.3, `~1.0.0.0` auf 2.5 |
| `kernel:add` meldet, die Version liege außerhalb der unterstützten Versionen | Das installierte Profil markiert sie als entfernt oder führt sie nicht auf | Eine aufgeführte Version verwenden; für neue Upstream-Versionen das Profilpaket mit `composer update` aktualisieren |
| `kernel:add` weist den Modus im Prozess zurück | Die Matrix gibt für diese Linie, diesen Kernel, diese Datenbank oder dieses PHP Proxy vor (siehe `mode_reason`) | `--mode=auto` belassen oder `--mode=proxy` verwenden; siehe [Kompatibilitätsmatrix](kompatibilitaetsmatrix.md) |
| `--version` tut etwas anderes | Die Symfony-Konsole behält `--version` für sich | `--kernel-version` verwenden |
| `kernel:add` weist wegen des Tabellenpräfixes zurück | Tabellen mit diesem Präfix existieren bereits | Ein anderes `--table-prefix` oder einen anderen `--name` wählen |
| "Cannot redeclare __()" oder `site_url()` | Zwei Kernel im Prozess deklarieren dieselbe globale Funktion (Laravel oder CodeIgniter neben WordPress) | Der Kollisionsscanner verschiebt die neuere Instanz zu Proxy; fügen Sie sie mit `--mode=proxy` neu hinzu, wenn sie erzwungen war |
| Die gestaltete Fehlerseite mit 502 | Der Upstream antwortet nicht: Sein Pool läuft nicht, der Socket-Pfad ist falsch, oder der Circuit Breaker ist nach wiederholten Fehlern offen | `kernel:status`; den Pool prüfen (`kernel:system:apply --dry-run` zeigt die erwartete Datei); der Breaker schließt nach seiner Wartezeit wieder (`transport.breaker`) |
| Der Pool wurde erzeugt, aber nichts antwortet | Ohne `--apply-system` ändert sich nichts außerhalb des Projekts | `bin/console exponential:kernel:system:apply <name>` |
| Eine Anwendung über Proxy zeigt keinen angemeldeten Benutzer | Der Begleiter fehlt, die Schlüssel unterscheiden sich, die Audience ist falsch, oder die Uhren weichen um mehr als die Lebensdauer der Zusicherung ab | `EXP_MKB_INSTANCE` mit dem Instanznamen und die Schlüssel-IDs auf beiden Seiten vergleichen; die Uhren synchron halten (NTP) |
| Der Begleiter kann seine Schlüssel nicht lesen | `env[]` von PHP-FPM entfernt die Anführungszeichen eines JSON-Werts | `EXP_MKB_KEYS_FILE` (die Datei, die `kernel:add` geschrieben hat) statt `EXP_MKB_KEYS` verwenden |
| Die Anmeldung an einem Exponential-Ziel bleibt nicht bestehen | Sein `eZSESSID` hat den Cookie-Namen der Plattform selbst, der nie an den Upstream geht | `prefix_cookies: true` auf der Instanz setzen |
| `--identity=oidc`, und der Doctor meldet, der Issuer sei nicht bereit | Dem Discovery-Dokument des Issuers fehlt OpenID Connect | Einen Exponential-Kernel verwenden, der `/.well-known/openid-configuration` ausliefert; `--oauth-issuer` prüfen |
| Das Registrieren eines OAuth-Clients wird zurückgewiesen | Die Weiterleitung ist einfaches `http` auf einem Host, der keine Loopback-Adresse ist | Eine `https`-Redirect-URI verwenden |
| Ein WordPress über Proxy antwortet für jede unbekannte Seite mit 200 | Einfache Permalinks: WordPress liefert die Startseite aus | Sprechende Permalinks verwenden und `home` auf die öffentliche URL setzen |
| Ein drush-, artisan- oder wp-cli-Befehl schlägt als root fehl | Er muss als Pool-Benutzer mit dem PHP des Pools laufen | Über `exponential:kernel:run <name> -- ...` ausführen |
| WordPress verhält sich unter Velocity- oder FrankenPHP-Workern im Prozess fehlerhaft | WordPress im Prozess liefert eine Hauptanfrage je Prozess aus | Mit `--mode=proxy` hinzufügen |
| Ein signiertes Event wird mit 401 beantwortet | Fehlende oder falsche `X-Exp-Mkb-Signature`, oder das Event ist älter als `webhooks.max_age` | `"<time>.<body>"` mit dem `webhook.secret` der Instanz signieren; sofort senden |
| Ein signiertes Event wird mit 409 beantwortet | Die Event-ID wurde schon verwendet (Wiederholung) | Jedem Event eine neue ID geben |
| Ein Leeren erreicht Cloudflare nicht nach Tag | Der Tarif bietet kein Leeren nach Tag | `purge.cloudflare.tag_purge: false` leert die URLs, die der Tag-Index gesehen hat |
| Nach dem Wechsel auf die nächste Plattformlinie meldet der Doctor Modusänderungen | Synergy oder PHP der neuen Linie entscheiden anders | Dem Doctor folgen: `kernel:remove <name>` (behält die Daten), dann erneut `kernel:add` mit `--set reconfigure=1` |
| Der Doctor meldet ignorierte Sicherheitsmeldungen | Das Projekt ignoriert eine Sicherheitsmeldung, die nicht in der dokumentierten Fork-Nachweisliste steht | Die Liste mit `exponential:kernel:advisories:refresh` aktualisieren; nie eine Sicherheitsmeldung ohne ihren Fork-Nachweis ignorieren |
| `bin/mkb-install register` schlägt auf 2.5 mit Exit 2 fehl | Die geänderte `AppKernel.php` hat `php -l` nicht bestanden; die vorherige Datei wurde zurückgeschrieben | Den übergebenen Namen der Bundle-Klasse prüfen; die Sicherung liegt in `var/multi-kernel/backup/<time>/` |

## Exit-Codes

| Code | Bedeutung | Was zu tun ist |
|---|---|---|
| 0 | OK | |
| 1 | Fehler | Die Meldung lesen; bei geplanten Schritten bleibt nichts halb erledigt zurück |
| 2 | Zurückgewiesen, nichts geändert | Der Plan wurde vor jedem Schritt zurückgewiesen (eine Version, ein Modus, `--refuse-if-data`) |
| 3 | Zurückgerollt | Ein Schritt schlug fehl; jeder Schritt davor wurde rückgängig gemacht |
| 4 | Zurückrollen unvollständig | Ein Schritt schlug fehl, und das Rückgängigmachen schlug ebenfalls fehl; die Plandatei listet, was übrig ist |
| 5 | Warnungen | Zum Beispiel ein Upstream, der nicht antwortet (`kernel:status`) |

## Hilfe erhalten

Eröffnen Sie ein Issue im Repository des betroffenen Bundles oder der betroffenen Bridge, mit der Ausgabe des Doctors,
der Plandatei und der Korrelations-ID: [Issues des Bundles](https://github.com/se7enxweb/exponential-platform-multi-kernel-bundle/issues).
Die Community-Übersicht steht auf [eZpedia](https://ezpedia.se7enx.com/en/platform/exponential_platform_multi_kernel_bridge).
