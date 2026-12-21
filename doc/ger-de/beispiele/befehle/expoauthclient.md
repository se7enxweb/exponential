---
title: exp:expoauthclient
audience: developer, admin
category: examples
summary: "OAuth-Clients registrieren und auflisten: öffentliche Clients für Mobil-, Desktop- und Browser-Anwendungen (PKCE, kein Geheimnis) und vertrauliche, mit mehreren Weiterleitungs-URIs."
keywords: Konsole, Befehl, exp:expoauthclient, expoauthclient, console, command, CLI, expoauthclient.php, exp:oauth:client
type: generated
generated: exp:help:examples
---
# exp:expoauthclient

OAuth-Clients registrieren und auflisten: öffentliche Clients für Mobil-, Desktop- und Browser-Anwendungen (PKCE, kein Geheimnis) und vertrauliche, mit mehreren Weiterleitungs-URIs.

Skript `bin/php/expoauthclient.php`, Code in `kernel/private/classes/commands/expoauthclient.php`. Führen Sie es im Wurzelverzeichnis der Installation aus, als der Benutzer, unter dem der Webserver läuft:

```bash
./console exp:expoauthclient --help
./console exp:oauth:client --help
php bin/php/expoauthclient.php --help
```

## Hilfetext

Was `--help` ausgibt, so wie der Befehl es schreibt:

```text
Register and list the OAuth clients of the installation (Setup > oAuth admin does the same).

./console exp:oauth:client list
./console exp:oauth:client show exponential-app
./console exp:oauth:client create --name="Exponential App" --public --client-id=exponential-app \
    --redirect-uri=earth.exponential.app:/oauth/callback --redirect-uri=http://127.0.0.1/oauth/callback
./console exp:oauth:client redirect-uris exponential-app --redirect-uri=https://app.example.com/oauth/callback

A public client (--public) has no secret and signs users in with PKCE (S256); use it for apps on devices
and single-page web applications. A confidential client gets a secret, printed once by create.
Redirect URIs: https, http on 127.0.0.1 or [::1] (matched with any port), or a private-use scheme
in reverse domain order (com.example.app:/oauth/callback). redirect-uris replaces the whole list.
--json prints the result as JSON (the secret of a new confidential client included).

Exit code: 0 done; 1 refused (the reasons are printed); 2 wrong arguments.
```

## Optionen

| Option | Wert | Hilfe |
|---|---|---|
| `--name` | erforderlich | create: der Name, den Benutzer sehen, wenn die Anwendung um Autorisierung bittet |
| `--description` | erforderlich | create: eine Beschreibung |
| `--public` |  | create: ein öffentlicher Client, ohne Geheimnis (PKCE mit S256) |
| `--client-id` | erforderlich | create: ein fester Client-Bezeichner (3 bis 64 Zeichen aus A-Z a-z 0-9 . _ -); ohne die Option zufällig |
| `--redirect-uri` | erforderlich | create, redirect-uris: eine Weiterleitungs-URI; kann wiederholt werden |
| `--owner` | erforderlich | create: die Benutzer-ID des Besitzers (Standard: der Administrator, 14) |
| `--json` |  | JSON ausgeben |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

Argumente: `[ACTION] [CLIENT_ID]`.

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/expoauthclient.php`, `kernel/private/classes/commands/expoauthclient.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
