---
title: exp:expapicontractcheck
audience: developer, admin
category: examples
summary: "Check the contract of the content API against the last exported OpenAPI document: a class change that breaks generated clients (a removed class or field that was not deprecated first, a changed type or nullability) fails."
keywords: Konsole, Befehl, exp:expapicontractcheck, expapicontractcheck, console, command, CLI, expapicontractcheck.php, exp:api:contract:check
type: generated
generated: exp:help:examples
---
# exp:expapicontractcheck

Check the contract of the content API against the last exported OpenAPI document: a class change that breaks generated clients (a removed class or field that was not deprecated first, a changed type or nullability) fails.

Skript `bin/php/expapicontractcheck.php`, Code in `kernel/private/classes/commands/expapicontractcheck.php`. Führen Sie es im Wurzelverzeichnis der Installation aus, als der Benutzer, unter dem der Webserver läuft:

```bash
./console exp:expapicontractcheck --help
./console exp:api:contract:check --help
php bin/php/expapicontractcheck.php --help
```

## Hilfetext

Was `--help` ausgibt, so wie der Befehl es schreibt:

```text
Check the contract against the last exported OpenAPI document (exp:api:openapi:export)
Breaking, exit 1: a class, path or field removed (a field may go only after it was deprecated,
graphql.ini DeprecatedFieldList[]), a field whose type or nullability changed. Additive changes and
new deprecations are listed and pass. Run it before a class change goes live, and in CI.

./console exp:api:openapi:export --siteaccess=site --output=contract/openapi.json   # the baseline
./console exp:api:contract:check --siteaccess=site --against=contract/openapi.json

Exit code: 0 compatible; 1 breaking; 2 wrong options or an unreadable baseline.
```

## Optionen

| Option | Wert | Hilfe |
|---|---|---|
| `--against` | erforderlich | the last exported OpenAPI document |
| `--json` |  | print JSON |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/expapicontractcheck.php`, `kernel/private/classes/commands/expapicontractcheck.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
