# ezoe: das Repository des Online-Editors

Diese Seite ist für alle, die den Code des Rich-Text-Editors suchen. `ezoe` („eZ Online Editor“) ist der
Rich-Text-Editor der Administrationsoberfläche und der Redakteure auf der Website.

Das eigenständige Repository `se7enxweb/ezoe` ist **nicht mehr der Ort, an dem der Code liegt**. Sein README sagt,
dass der Code in das Kernel-Repository von Exponential (den Ordner `extension`) umgezogen ist und Änderungen dort
eingehen. In der Zeit von Exponential 6 erhielt das eigenständige Repository nur Metadaten zur Finanzierung.

## Wo Sie weiterlesen

Wie der Editor aufgebaut ist, auf TinyMCE 8 aktualisiert wurde und in Exponential 6 konfiguriert wird, beschreiben
[ezoe und TinyMCE 8](../../../bc/6.0/ezoe-tinymce8.md) und die Funktionsseite
[Online-Editor auf TinyMCE 8](../online-editor-tinymce8.md). Zeichen oberhalb von U+FFFF und TeX-Quelltext in
eigenen Tags: [Rich Text: Zeichen oberhalb von U+FFFF und TeX-Quelltext](../rich-text-zusatzzeichen-und-tex-quelltext.md).
Der Dialog für eigene Tags bietet die Tags der [Custom-Tag-Bibliothek](../custom-tag-bibliothek.md) an, die eine Site
freischaltet, mit einem Feld pro typisiertem Attribut (6.0.15).
„Custom Tag einfügen“ öffnet in TinyMCE 3 und TinyMCE 8 den [Custom-Tag-Katalog](../custom-tag-editoren.md): Suche,
Familien, Favoriten, zuletzt verwendete Tags, Live-Vorschau, ein Bedienelement je Attributtyp und Einfügen mit
Schrägstrich (`ezoe.ini [EditorSettings] CustomTagCatalog`, `CustomTagSlashInsert`).

## Verwandte Seiten

- [Chronik](../../../geschichte/erweiterungen/ezoe.md) und [Versionshinweise](../../../../changelogs/extensions/ezoe.md)
- [Änderungsverzeichnis](../../../geschichte/aenderungsverzeichnis/ezoe.md)
- [Verhaltensänderungen der Extensions](../../../bc/6.0/verhaltensaenderungen-von-erweiterungen.md)
- Monate: [2024-01](../../../geschichte/erweiterungen/monate/2024-01.md), [2026-03](../../../geschichte/erweiterungen/monate/2026-03.md)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
