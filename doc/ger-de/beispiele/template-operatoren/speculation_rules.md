---
title: Template-Operator speculation_rules
audience: developer, admin
category: examples
summary: "Der Template-Operator speculation_rules: keine benannten Parameter, registriert von expSpeculationRulesOperator."
keywords: Template-Operator, Operator, speculation_rules, template operator, operator, tpl, expSpeculationRulesOperator
type: generated
generated: exp:help:examples
---
# Der Template-Operator speculation_rules

Registriert in `kernel/common/eztemplateautoload.php` von der Klasse `expSpeculationRulesOperator` (`kernel/common/expspeculationrulesoperator.php`).

## Parameter

Keine.

## Beispiel

Aus der Parameterliste oben gebildet; die Werte sind Platzhalter (die Template-Hinweise des Operators entscheiden, ob er eine Eingabe nimmt).

```tpl
{$value|speculation_rules}
```

## In einem ausgelieferten Template

Die erste Verwendung in den Templates dieser Installation, `design/standard/templates/page_head_speculation_rules.tpl` Zeile 4:

```tpl
{speculation_rules()}
```

## Siehe auch

- [Alle Template-Operatoren](README.md)
- [Templates und Design](../../anleitungen/templates-und-design.md)
- [Ein eigener Template-Operator](../kochbuch/eigener-template-operator.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `kernel/common/eztemplateautoload.php`, `kernel/common/expspeculationrulesoperator.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
