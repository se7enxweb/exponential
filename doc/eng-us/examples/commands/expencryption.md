---
title: exp:expencryption
audience: developer, admin
category: examples
summary: "The kernel's encryption system: status, self-test, keys, encrypt and decrypt (stdin to stdout), encrypting the existing values of an attribute."
keywords: exp:expencryption, expencryption, console, command, CLI, expencryption.php, exp:encryption:status, exp:encryption:selftest, exp:encryption:keys:list, exp:encryption:keys:generate, exp:encryption:keys:import, exp:encryption:keys:export, exp:encryption:keys:rotate, exp:encryption:keys:recover, exp:encryption:encrypt, exp:encryption:decrypt, exp:encryption:reencrypt, exp:encryption:shop:reencrypt, exp:encryption:shop:anonymize, exp:encryption:shop:export
type: generated
generated: exp:help:examples
---
# exp:expencryption

The kernel's encryption system: status, self-test, keys, encrypt and decrypt (stdin to stdout), encrypting the existing values of an attribute.

Script `bin/php/expencryption.php`, code in `kernel/private/classes/commands/expencryption.php`. Run it from the installation root, as the user the web server runs as:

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

## Help text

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

## Options

| Option | Value | Help |
|---|---|---|
| `--format` | required | text (default) or json |
| `--driver` | required | keys:generate: the driver (default: encryption.ini DefaultDriver) |
| `--kind` | required | keys:generate: secret (default), box (encrypt-only key pair) or sign |
| `--label` | required | keys:generate: a label for the key |
| `--owner` | required | keys:import: whose key it is (user:<id>, form:<id>) |
| `--context` | required | encrypt/decrypt: the context bound into the value (cca:<class attribute id> for content) |
| `--key` | required | encrypt: the key id (default: the site key) |
| `--class-attribute` | required | reencrypt: the class attribute whose stored values are rewritten |
| `--apply` |  | reencrypt: write (without it: count only) |
| `--batch` | required | reencrypt: values per batch (default encryption.ini BatchSize) |
| `--shop` | required | shop:*: the shop siteaccess |
| `--email` | required | shop:anonymize, shop:export: the customer's e-mail address |
| `--user` | required | shop:anonymize: the customer's user id |

Read from the option definitions in the code (`startup()`, `getOptions()`, `options()` or `ezcConsoleOption`). Every script also takes the standard options of the script framework (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

Arguments: `[action]`.

## Related

- [All console commands](README.md)

---

Generated by `./console exp:help:examples` from `bin/php/expencryption.php`, `kernel/private/classes/commands/expencryption.php`. Do not edit this page: change the source and generate again ([how](../README.md#how-the-generated-pages-are-made)). Free documentation: [GFDL 1.3 or later](../../help/free-documentation.md).
