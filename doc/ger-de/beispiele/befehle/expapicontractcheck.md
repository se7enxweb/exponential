---
title: exp:expapicontractcheck
audience: developer, admin
category: examples
summary: "Den Vertrag der Content-API gegen das zuletzt exportierte OpenAPI-Dokument prüfen: eine Klassenänderung, die generierte Clients bricht (eine entfernte Klasse oder ein entferntes Feld, das nicht zuerst als veraltet markiert war, ein geänderter Typ oder eine geänderte ..."
keywords: Konsole, Befehl, exp:expapicontractcheck, expapicontractcheck, console, command, CLI, expapicontractcheck.php, exp:api:contract:check
type: generated
generated: exp:help:examples
---
# exp:expapicontractcheck

Den Vertrag der Content-API gegen das zuletzt exportierte OpenAPI-Dokument prüfen: eine Klassenänderung, die generierte Clients bricht (eine entfernte Klasse oder ein entferntes Feld, das nicht zuerst als veraltet markiert war, ein geänderter Typ oder eine geänderte Nullbarkeit), schlägt fehl.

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

Two documents, without a site (the core document in CI, a pull request against its base):
./console exp:api:contract:check --against=base.openapi.json --current=share/api/exponential-core.openapi.json

Exit code: 0 compatible; 1 breaking; 2 wrong options or an unreadable baseline.
```

## Optionen

| Option | Wert | Hilfe |
|---|---|---|
| `--against` | erforderlich | das zuletzt exportierte OpenAPI-Dokument |
| `--current` | erforderlich | mit diesem OpenAPI-Dokument vergleichen statt mit dem Vertrag des Siteaccess |
| `--json` |  | JSON ausgeben |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/expapicontractcheck.php`, `kernel/private/classes/commands/expapicontractcheck.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
