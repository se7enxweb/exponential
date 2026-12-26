# Die Custom Tags

Die Bibliothekstags des Kernels, eine Seite pro Tag. Jede Seite zeigt die Definition, die gespeicherte Rich-Text-Form
(ezxml), den von Hand geschriebenen Tag mit der Meldung eines ungültigen Werts, den Dialog des Online-Editors und die
Ausgabe von Web, E-Mail, Druck und API. Wie Tags definiert werden: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md);
was die Bibliothek ist: [Die Custom-Tag-Bibliothek](../funktionen/6.0/custom-tag-bibliothek.md).

| Tag | Familie | Was er ist |
| --- | --- | --- |
| [Ausklappbarer Abschnitt](collapsible_section.md) (`collapsible_section`) | layout | Ein Abschnitt, den der Leser öffnet und schließt; stellt auch `Ausklappbarer_Textabschnitt` der Jumper-Erweiterung dar. |
| [Hinweiskasten](callout.md) (`callout`) | layout | Ein hervorgehobener Tipp, eine Warnung oder ein anderer Hinweis. |
| [Videoplayer](video_player.md) (`video_player`) | media | Ein YouTube- oder Vimeo-Video hinter der Einwilligungsfassade. |
| [Spalten](columns.md) (`columns`) | layout | Inhalt nebeneinander in zwei bis sechs Spalten, die auf kleinen Bildschirmen untereinander stehen. |
| [Spalte](column.md) (`column`) | layout | Eine Spalte eines Spaltenlayouts. |
| [Raster](grid.md) (`grid`) | layout | Ein responsives Raster, das so viele Zellen in eine Reihe setzt, wie die Breite erlaubt. |
| [Rasterzelle](grid_cell.md) (`grid_cell`) | layout | Eine Zelle eines Rasters, die mehrere Spalten oder Zeilen überspannen kann. |
| [Stapel](stack.md) (`stack`) | layout | Blöcke untereinander mit gleichmäßigem Abstand. |
| [Gruppe](cluster.md) (`cluster`) | layout | Kleine Elemente in einer Reihe, die bei Platzmangel in die nächste Zeile umbrechen. |
| [Umschalter-Reihe](switcher.md) (`switcher`) | layout | Gleich breite Teile in einer Reihe, die unter einer gewählten Breite in eine Spalte wechseln. |
| [Layout mit Seitenleiste](sidebar_layout.md) (`sidebar_layout`) | layout | Ein schmaler Seitenteil neben einem breiten Hauptteil; der erste Block darin ist der Seitenteil. |
| [Medienobjekt](media_object.md) (`media_object`) | layout | Ein Bild oder Symbol neben einem Textblock; der erste Block darin ist der Medienteil. |
| [Randbox](aside_box.md) (`aside_box`) | layout | Ergänzender Inhalt neben dem Haupttext, etwa Hintergrund oder eine Nebengeschichte. |
| [Inhaltsbreite](content_width.md) (`content_width`) | layout | Begrenzt die Zeilenlänge eines Abschnitts auf eine angenehme Lesebreite. |
| [Band über die ganze Breite](full_bleed.md) (`full_bleed`) | layout | Ein Band über die ganze Fensterbreite, außerhalb der Textspalte. |
| [Zentrierter Block](centered_block.md) (`centered_block`) | layout | Ein schmalerer, in der Textspalte zentrierter Block für eine kurze Aussage. |
| [Eingerückter Block](inset_block.md) (`inset_block`) | layout | Rückt einen Abschnitt beidseitig ein, um ihn vom umgebenden Text abzusetzen. |
| [Abstandhalter](spacer.md) (`spacer`) | layout | Leerer vertikaler Raum zwischen zwei Blöcken. |
| [Trennlinie](divider.md) (`divider`) | layout | Eine waagerechte Linie, die zwei Teile des Textes trennt, wahlweise mit Beschriftung. |
| [Abschnittswechsel](section_break.md) (`section_break`) | layout | Ein dekorativer Wechsel, etwa drei Sternchen, der einen Szenen- oder Themenwechsel markiert. |
| [Tafel](panel.md) (`panel`) | layout | Ein gerahmter Kasten, der zusammengehörige Inhalte gruppiert. |
| [Karte](card.md) (`card`) | layout | Eine in sich geschlossene Karte mit Überschrift und Text, wahlweise als Ganzes verlinkt. |
| [Umflossener Kasten](float_box.md) (`float_box`) | layout | Ein Kasten, um den der folgende Text links oder rechts herumfließt. |
| [Umfließen beenden](clear_float.md) (`clear_float`) | layout | Beendet das Umfließen eines Kastens; der nächste Block beginnt darunter. |
| [Zeilenumbruch](line_break.md) (`line_break`) | layout | Erzwingt einen Zeilenumbruch innerhalb eines Absatzes. |
| [Textspalten](text_columns.md) (`text_columns`) | layout | Lässt einen langen Abschnitt in mehreren Zeitungsspalten fließen. |
| [Spaltenumbruch](column_break.md) (`column_break`) | layout | Beginnt eine neue Spalte innerhalb von Textspalten. |
| [Scrollreihe](scroll_row.md) (`scroll_row`) | layout | Eine Reihe von Elementen, die seitlich scrollt, wenn sie breiter als die Seite ist. |
| [Scrollbox](scroll_box.md) (`scroll_box`) | layout | Ein Kasten begrenzter Höhe, dessen Inhalt scrollt, für lange Listen oder Rechtstexte. |
| [Haftender Block](sticky_block.md) (`sticky_block`) | layout | Ein Block, der beim Scrollen durch seinen Abschnitt oben oder unten sichtbar bleibt. |
| [Benannter Abschnitt](content_section.md) (`content_section`) | layout | Ein Abschnitt mit eigener Überschrift, den Screenreader als Region auflisten. |
| [Farbiger Abschnitt](tinted_section.md) (`tinted_section`) | layout | Ein Abschnitt auf farbigem Hintergrund, um ihn abzuheben. |
| [Deckblock](cover_block.md) (`cover_block`) | layout | Ein hoher Block mit vertikal zentriertem Inhalt, für eine einleitende Aussage. |
| [Sichtbarkeit je Ausgabe](output_visibility.md) (`output_visibility`) | layout | Zeigt einen Abschnitt nur im Web, nur in E-Mails oder nur im Druck, oder blendet ihn in einer Ausgabe aus. |
| [Sichtbarkeit je Bildschirmgröße](responsive_visibility.md) (`responsive_visibility`) | layout | Zeigt einen Abschnitt nur auf kleinen oder nur auf großen Bildschirmen. |
| [Zusammenhalten](keep_together.md) (`keep_together`) | layout | Hält einen Block auf einer gedruckten Seite und in einer Spalte zusammen, statt ihn zu teilen. |
| [Reiter](tabs.md) (`tabs`) | layout | Inhaltsfelder, von denen der Leser jeweils eines sieht, gewählt über Reiter. |
| [Reiterfeld](tab_panel.md) (`tab_panel`) | layout | Ein Feld eines Reiter-Tags; sein Titel wird zum Reiter. |
| [Akkordeon](accordion.md) (`accordion`) | layout | Eine Gruppe aufklappbarer Einträge, wahlweise mit nur einem gleichzeitig geöffneten. |
| [Akkordeon-Eintrag](accordion_item.md) (`accordion_item`) | layout | Ein aufklappbarer Eintrag eines Akkordeons. |
| [Auf kleinen Bildschirmen einklappbar](responsive_collapsible.md) (`responsive_collapsible`) | layout | Ein Abschnitt, der auf großen Bildschirmen offen und auf kleinen hinter seiner Zusammenfassung eingeklappt ist. |
| [Weiterlesen](read_more.md) (`read_more`) | layout | Zeigt die ersten Zeilen eines langen Abschnitts und den Rest, wenn der Leser es wünscht. |
| [Dialogfenster](dialog_box.md) (`dialog_box`) | layout | Inhalt, der sich über eine Schaltfläche in einem Dialogfenster öffnet, etwa Bedingungen oder eine längere Erklärung. |
| [Symbolbox](icon_box.md) (`icon_box`) | layout | Ein kurzer Text mit Überschrift und einem Symbol darüber, für Merkmale oder Kernpunkte. |
| [Fortschrittsanzeige](progress_steps.md) (`progress_steps`) | layout | Zeigt, bei welchem Schritt einer mehrteiligen Anleitung oder eines Ablaufs der Leser ist. |
| [Beim Scrollen einblenden](scroll_reveal.md) (`scroll_reveal`) | layout | Blendet einen Block beim Hinscrollen ein oder schiebt ihn herein, außer der Leser wünscht weniger Bewegung. |
| [Nach oben](back_to_top.md) (`back_to_top`) | layout | Ein Link, der den Leser zum Seitenanfang zurückbringt. |
| [Sprunglinks](jump_links.md) (`jump_links`) | layout | Eine kurze Liste von Links zu Abschnitten weiter unten auf der Seite. |
| [Inhaltsverzeichnis](table_of_contents.md) (`table_of_contents`) | layout | Eine Liste der Überschriften des Textes, im Browser erstellt, mit Links zu jeder. |
| [Lesefortschritt](reading_progress.md) (`reading_progress`) | layout | Ein schmaler Balken oben im Fenster, der zeigt, wie weit der Leser durch den Text gescrollt hat. |
| [Drucken-Schaltfläche](print_link.md) (`print_link`) | layout | Eine Schaltfläche, die den Druckdialog des Browsers für die Seite öffnet. |

Die vorhandenen Tags `factbox`, `quote`, `strike`, `sub`, `sup` und die der Erweiterungen behalten ihre Seiten und
verhalten sich wie zuvor: [Templates für Custom Tags](../hilfe/designer/vorlagen/templates-fuer-custom-tags.md).

Die Screenshots der Dialoge (`images/<id>-dialog.png`) kommen hinzu, sobald eine Site 6.0.15 ausführt.
