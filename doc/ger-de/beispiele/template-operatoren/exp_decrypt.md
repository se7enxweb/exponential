---
title: Template-Operator exp_decrypt
audience: developer, admin
category: examples
summary: "Der Template-Operator exp_decrypt: 1 Parameter, registriert von expEncryptionOperators."
keywords: Template-Operator, Operator, exp_decrypt, template operator, operator, tpl, expEncryptionOperators
type: generated
generated: exp:help:examples
---
# Der Template-Operator exp_decrypt

Registriert in `kernel/common/eztemplateautoload.php` von der Klasse `expEncryptionOperators` (`kernel/common/expencryptionoperators.php`).
Dieselbe Klasse registriert auch: [exp_encrypt](exp_encrypt.md), [exp_sign](exp_sign.md), [exp_verify](exp_verify.md), [exp_encryption_protected](exp_encryption_protected.md), [exp_encryption_browser_key](exp_encryption_browser_key.md).

## Parameter

| Parameter | Typ | Erforderlich | Standard |
|---|---|---|---|
| `context` | mixed | nein | `null` |

## Beispiel

Aus der Parameterliste oben gebildet; die Werte sind Platzhalter (die Template-Hinweise des Operators entscheiden, ob er eine Eingabe nimmt).

```tpl
{$value|exp_decrypt( $context )}
```

## Siehe auch

- [Alle Template-Operatoren](README.md)
- [Templates und Design](../../anleitungen/templates-und-design.md)
- [Ein eigener Template-Operator](../kochbuch/eigener-template-operator.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `kernel/common/eztemplateautoload.php`, `kernel/common/expencryptionoperators.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
