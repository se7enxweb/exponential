---
title: exp:expencryption
audience: developer, admin
category: examples
summary: "Das Verschlüsselungssystem des Kernels: Status, Selbsttest, Schlüssel, Ver- und Entschlüsseln (stdin nach stdout), Verschlüsseln der vorhandenen Werte eines Attributs."
keywords: Konsole, Befehl, exp:expencryption, expencryption, console, command, CLI, expencryption.php, exp:encryption:status, exp:encryption:selftest, exp:encryption:keys:list, exp:encryption:keys:generate, exp:encryption:keys:import, exp:encryption:keys:export, exp:encryption:keys:rotate, exp:encryption:keys:recover, exp:encryption:encrypt, exp:encryption:decrypt, exp:encryption:reencrypt, exp:encryption:shop:reencrypt, exp:encryption:shop:anonymize, exp:encryption:shop:export
type: generated
generated: exp:help:examples
---
# exp:expencryption

Das Verschlüsselungssystem des Kernels: Status, Selbsttest, Schlüssel, Ver- und Entschlüsseln (stdin nach stdout), Verschlüsseln der vorhandenen Werte eines Attributs.

Skript `bin/php/expencryption.php`, Code in `kernel/private/classes/commands/expencryption.php`. Führen Sie es im Wurzelverzeichnis der Installation aus, als der Benutzer, unter dem der Webserver läuft:

```bash
./console exp:expencryption --help
./console exp:encryption:status --help
./console exp:encryption:selftest --help
./console exp:encryption:keys:list --help
./console exp:encryption:keys:generate --help
./console exp:encryption:keys:import --help
./console exp:encryption:keys:export --help
./console exp:encryption:keys:rotate --help
./console exp:encryption:keys:recover --help
./console exp:encryption:encrypt --help
./console exp:encryption:decrypt --help
./console exp:encryption:reencrypt --help
./console exp:encryption:shop:reencrypt --help
./console exp:encryption:shop:anonymize --help
./console exp:encryption:shop:export --help
php bin/php/expencryption.php --help
```

## Hilfetext

Was `--help` ausgibt, so wie der Befehl es schreibt:

```text
The kernel's encryption system (expEncryption, settings/encryption.ini)

./console exp:encryption:status                     drivers, keys, tables, encrypted attributes
./console exp:encryption:selftest                   round trips, tamper checks, speed; exit 1 on a failure
./console exp:encryption:keys:list
./console exp:encryption:keys:generate --kind=secret|box|sign [--driver=sodium|openpgp] [--label=...]
./console exp:encryption:keys:import --driver=openpgp --owner=user:<id> < key.asc    a public key of somebody
./console exp:encryption:keys:export --key=<id>                     the public part of a key on stdout
./console exp:encryption:keys:rotate [--kind=secret]               a new site key; the old one retired; values re-encrypted
./console exp:encryption:keys:recover --key=<id> < recovery-key     a key's secret part back from its escrow copy
./console exp:encryption:encrypt [--context=...] [--key=<id>] < plain.txt     the envelope on stdout
./console exp:encryption:decrypt [--context=...] < envelope.txt               the plain text on stdout
./console exp:encryption:reencrypt --class-attribute=<id> [--apply]          encrypt (or, after Encrypt
        was turned off, decrypt) the stored values of every version, draft and translation in batches
./console exp:encryption:shop:reencrypt --shop=<siteaccess> [--apply]     orders in line with its shop encryption
./console exp:encryption:shop:anonymize --shop=<siteaccess> [--email=..|--user=<id>] [--apply]
        the personal data of orders older than RetentionDays, or of one customer, removed
./console exp:encryption:shop:export --shop=<siteaccess> --email=<address>   one customer's data as JSON

Plain text never goes to a file: encrypt and decrypt read stdin and write stdout. --format=json for machines.
```

## Optionen

| Option | Wert | Hilfe |
|---|---|---|
| `--format` | erforderlich | text (Standard) oder json |
| `--driver` | erforderlich | keys:generate: der Treiber (Standard: encryption.ini DefaultDriver) |
| `--kind` | erforderlich | keys:generate: secret (Standard), box (Schlüsselpaar nur zum Verschlüsseln) oder sign |
| `--label` | erforderlich | keys:generate: eine Bezeichnung für den Schlüssel |
| `--owner` | erforderlich | keys:import: wem der Schlüssel gehört (user:<id>, form:<id>) |
| `--context` | erforderlich | encrypt/decrypt: der in den Wert eingebundene Kontext (cca:<class attribute id> für Inhalte) |
| `--key` | erforderlich | encrypt: die Schlüssel-ID (Standard: der Website-Schlüssel) |
| `--class-attribute` | erforderlich | reencrypt: das Klassenattribut, dessen gespeicherte Werte neu geschrieben werden |
| `--apply` |  | reencrypt: schreiben (ohne die Option: nur zählen) |
| `--batch` | erforderlich | reencrypt: Werte pro Stapel (Standard encryption.ini BatchSize) |
| `--shop` | erforderlich | shop:*: der Shop-Siteaccess |
| `--email` | erforderlich | shop:anonymize, shop:export: die E-Mail-Adresse des Kunden |
| `--user` | erforderlich | shop:anonymize: die Benutzer-ID des Kunden |

Aus den Optionsdefinitionen im Code gelesen (`startup()`, `getOptions()`, `options()` oder `ezcConsoleOption`). Jedes Skript nimmt außerdem die Standardoptionen des Skript-Frameworks (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

Argumente: `[action]`.

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/expencryption.php`, `kernel/private/classes/commands/expencryption.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
