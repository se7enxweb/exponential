---
title: encryption.ini
audience: developer, admin
category: examples
order: 10
summary: Die Blöcke und Einstellungen von encryption.ini.
keywords: Beispiele, Referenz, encryption.ini, examples, reference
type: generated
generated: exp:help:examples
---
# encryption.ini

Die ausgelieferten Einstellungen von `settings/encryption.ini`: 13 Blöcke, 36 Einstellungen.

> Das Verschlüsselungssystem des Kernels, expEncryption (doc/eng-us/guides/encryption). Es schützt Inhaltsattribute (die  
> Checkbox "Encrypt" eines Klassenattributs) und mit den späteren Teilen Formulareinsendungen, ausgehende E-Mails und Dateien.  
> Richtlinien: encryption/decrypt (Einschränkungen Class, Section, Subtree), encryption/manage, encryption/userkeys,  
> encryption/audit. Kommandozeile: ./console exp:encryption:status, exp:encryption:selftest, exp:encryption:keys:\*.  
>
> Schlüssel: Was ein Schlüssel ist und sein öffentlicher Teil stehen in der Tabelle exp\_encryption\_key; sein geheimer Teil liegt im  
> Geheimnisspeicher des Kernels (secrets.ini, Setup > Secrets), verschlüsselt mit dem Schlüssel des Speichers, den jeder Knoten hat und die Datenbank  
> nicht. Geht der Schlüssel des Geheimnisspeichers verloren (EXP\_SECRET\_KEY oder var/secrets/exp\_secret.key), ist jeder verschlüsselte Wert verloren:  
> Sichern Sie ihn zusammen mit der Datenbank.  

| Block | Einstellungen |
|---|---|
| [EncryptionSettings](EncryptionSettings.md) | 5 |
| [DriverSettings](DriverSettings.md) | 2 |
| [SodiumSettings](SodiumSettings.md) | 1 |
| [OpenPGPSettings](OpenPGPSettings.md) | 3 |
| [SSHSettings](SSHSettings.md) | 1 |
| [X509Settings](X509Settings.md) | 5 |
| [KeySettings](KeySettings.md) | 3 |
| [KmsCommandSettings](KmsCommandSettings.md) | 2 |
| [ContentSettings](ContentSettings.md) | 2 |
| [SearchSettings](SearchSettings.md) | 1 |
| [AuditSettings](AuditSettings.md) | 4 |
| [MailSettings](MailSettings.md) | 3 |
| [PerformanceSettings](PerformanceSettings.md) | 4 |

- [Alle Beispiele](../../README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/encryption.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
