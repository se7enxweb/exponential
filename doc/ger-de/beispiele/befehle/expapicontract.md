---
title: exp:expapicontract
audience: developer, admin
category: examples
summary: "The contract of the headless APIs of a siteaccess: API version, kernel version, the hash of the OpenAPI document and of the GraphQL schema; --check fails when a hash differs (drift in CI)."
keywords: Konsole, Befehl, exp:expapicontract, expapicontract, console, command, CLI, expapicontract.php, exp:api:contract
type: generated
generated: exp:help:examples
---
# exp:expapicontract

The contract of the headless APIs of a siteaccess: API version, kernel version, the hash of the OpenAPI document and of the GraphQL schema; --check fails when a hash differs (drift in CI).

Skript `bin/php/expapicontract.php`, Code in `kernel/private/classes/commands/expapicontract.php`. Führen Sie es im Wurzelverzeichnis der Installation aus, als der Benutzer, unter dem der Webserver läuft:

```bash
./console exp:expapicontract --help
./console exp:api:contract --help
php bin/php/expapicontract.php --help
```

## Hilfetext

Was `--help` ausgibt, so wie der Befehl es schreibt:

```text
The contract of the headless APIs of a siteaccess, as /api/content/v1/version answers it
--check=<hash> exits 1 when neither the OpenAPI hash nor the GraphQL hash is <hash>: a client
generated from that hash is out of date.

./console exp:api:contract --siteaccess=site
./console exp:api:contract --siteaccess=site --check=4f1c2a9b7e3d --json

Exit code: 0 printed (or the hash is current); 1 drift; 2 wrong options.
```

## Optionen

| Option | Wert | Hilfe |
|---|---|---|
| `--check` | erforderlich | a schema hash a client was generated from |
| `--json` |  | print JSON |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/expapicontract.php`, `kernel/private/classes/commands/expapicontract.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
