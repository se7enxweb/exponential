---
title: Verschlüsselung
audience: admin, developer
category: administration
order: 60
summary: Klassenattribute und Formulareinsendungen verschlüsselt speichern, lesbar nur mit der Richtlinie encryption/decrypt; der Selbsttest, die Schlüssel, Ihre eigenen öffentlichen Schlüssel, verschlüsselte Mail, Schlüsselwechsel und das Protokoll, mit dem, was zu sichern ist.
keywords: Verschlüsselung, verschlüsseln, entschlüsseln, Schlüssel, Schlüsselwechsel, Wiederherstellungsschlüssel, Hinterlegung, Protokoll, Geheimnisspeicher, Datenschutz, DSGVO, encryption, encrypt, decrypt, expEncryption, sodium, libsodium, OpenPGP, GnuPG, gpg, SSH key, age, X.509, S/MIME, PGP/MIME, rotate, recovery key, escrow, KMS, HSM, audit, encryption/decrypt
context: encryption/setup, encryption/userkeys, encryption/audit
type: help
---
# Verschlüsselung

Diese Seite richtet sich an Administratoren. Sie erklärt Einstellungen > Verschlüsselung, Meine
Verschlüsselungsschlüssel und das Protokoll der Verschlüsselung. Die vollständige Anleitung mit den Einstellungen und
der Entwickler-API ist [Verschlüsselung: gespeicherte Inhalte schützen](../anleitungen/verschluesselung/README.md).

## Was sie tut

Ein Attribut, bei dem in der Klassenbearbeitung **Verschlüsseln** angekreuzt ist, wird verschlüsselt gespeichert: in der
Datenbank ist jeder Wert ein Umschlag, den nur die Schlüssel dieser Site öffnen. Benutzer mit der Richtlinie
`encryption/decrypt` (begrenzt nach Klasse, Bereich oder Teilbaum wie `content/read`) sehen den Wert; alle anderen ein
leeres Feld. Suche, Sortierung, Objektname und URL-Alias erhalten den Wert nie. Formularfelder, die Informationen
sammeln, funktionieren genauso, und die Mail eines Formulars geht verschlüsselt hinaus, wenn ihre Empfänger Schlüssel
haben, sonst mit einem Link, um sie nach der Anmeldung zu lesen.

## Bevor Sie sie einschalten

1. Führen Sie den Selbsttest unter Einstellungen > Verschlüsselung aus (oder `./console exp:encryption:selftest`).
   Jede Zeile sollte bestehen.
2. Sichern Sie den Schlüssel des Geheimnisspeichers (`EXP_SECRET_KEY` oder `var/secrets/exp_secret.key`) mit jeder
   Datenbanksicherung. Ohne ihn lassen sich verschlüsselte Werte nicht mehr lesen. Einstellungen > Verschlüsselung
   zeigt einen Hinweis, bis Sie die Sicherung bestätigen.

## Einstellungen > Verschlüsselung

| Teil | Was Sie sehen und tun |
|---|---|
| Zustand | ob die Verschlüsselung an ist, der Site-Schlüssel, der Geheimnisspeicher, was Caches mit entschlüsselten Seiten tun |
| Selbsttest | Durchläufe mit jedem Treiber, Manipulationsprüfungen, Tempo |
| Treiber | libsodium, OpenPGP (gpg), SSH-Schlüssel, X.509: ob jeder auf diesem Server funktioniert |
| Schlüssel | jeder Schlüssel ohne seinen geheimen Teil; einen Schlüssel stilllegen (er entschlüsselt weiterhin, was er verschlüsselt hat) |
| Einen Schlüssel erzeugen | einen geheimen Schlüssel, ein Schlüsselpaar oder einen Signaturschlüssel mit jedem Treiber |
| Verschlüsselte Klassenattribute | welche Attribute verschlüsselt sind und ihr Suchmodus |

## Meine Verschlüsselungsschlüssel

Jeder Benutzer mit der Richtlinie `encryption/userkeys` fügt seinen öffentlichen OpenPGP-Schlüssel, öffentlichen
SSH-Schlüssel oder sein X.509-Zertifikat hinzu. Mails für ihn werden dann für diesen Schlüssel verschlüsselt. Fügen Sie
nie einen privaten Schlüssel ein: er wird abgelehnt.

## Das Protokoll

Einstellungen > Verschlüsselung > Protokoll listet erzeugte Schlüssel, geänderte Einstellungen, neu verschlüsselte
Werte und eine Zusammenfassung der Entschlüsselungen jeder Anfrage, die neuesten zuerst. Es enthält nie einen Wert,
einen Schlüssel oder einen Umschlag. Dieselben Zeilen stehen in `var/log/encryption.log`.

## Den Schlüssel wechseln

`./console exp:encryption:keys:rotate` erzeugt einen neuen Site-Schlüssel, legt den alten still und verschlüsselt jeden
Wert neu (im Hintergrund, wenn die Job-Warteschlange läuft).
