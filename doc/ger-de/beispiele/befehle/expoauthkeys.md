---
title: exp:expoauthkeys
audience: developer, admin
category: examples
summary: "Die Schlüssel, mit denen OpenID Connect ID-Tokens signiert: sie auflisten, den aktiven Schlüssel rotieren (der alte bleibt für die Übergangsfrist veröffentlicht) oder abgelaufene entfernen; ein Probelauf ohne --apply."
keywords: Konsole, Befehl, exp:expoauthkeys, expoauthkeys, console, command, CLI, expoauthkeys.php, exp:oauth:keys
type: generated
generated: exp:help:examples
---
# exp:expoauthkeys

Die Schlüssel, mit denen OpenID Connect ID-Tokens signiert: sie auflisten, den aktiven Schlüssel rotieren (der alte bleibt für die Übergangsfrist veröffentlicht) oder abgelaufene entfernen; ein Probelauf ohne --apply.

Skript `bin/php/expoauthkeys.php`, Code in `kernel/private/classes/commands/expoauthkeys.php`. Führen Sie es im Wurzelverzeichnis der Installation aus, als der Benutzer, unter dem der Webserver läuft:

```bash
./console exp:expoauthkeys --help
./console exp:oauth:keys --help
php bin/php/expoauthkeys.php --help
```

## Hilfetext

Was `--help` ausgibt, so wie der Befehl es schreibt:

```text
The keys OpenID Connect signs ID tokens with (rest.ini [OpenIDConnectSettings]).
They are kept in the secret store (Setup > Secrets, oauth.oidc.signing_keys) and published,
public halves only, at /api/auth/v1/oauth/jwks. The first ID token makes the first key.

./console exp:oauth:keys                           the keys (kid, algorithm, made, retired)
./console exp:oauth:keys --rotate --apply          a new key; the old one is retired and stays
                                                   published for KeyGracePeriod seconds
./console exp:oauth:keys --rotate --alg=ES256 --apply
./console exp:oauth:keys --purge --apply           remove keys whose grace period is over
./console exp:oauth:keys --format=json

Nothing is written without --apply. No private key is ever printed.
Exit code: 0 done (or shown); 1 the key could not be made or stored; 2 wrong options.
```

## Optionen

| Option | Wert | Hilfe |
|---|---|---|
| `--rotate` |  | einen neuen Schlüssel anlegen und den aktiven außer Dienst stellen |
| `--purge` |  | die Schlüssel entfernen, deren Übergangsfrist vorbei ist |
| `--alg` | erforderlich | der Algorithmus von --rotate: RS256 oder ES256 (Standard: [OpenIDConnectSettings] SigningAlgorithm) |
| `--format` | erforderlich | text (Standard) oder json |
| `--apply` |  | schreiben; ohne diese Option wird nichts geändert |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/expoauthkeys.php`, `kernel/private/classes/commands/expoauthkeys.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
