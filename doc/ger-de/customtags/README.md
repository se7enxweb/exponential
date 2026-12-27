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
| [Inhaltsverzeichnis](table_of_contents.md) (`table_of_contents`) | layout | Eine Liste der Überschriften des Textes, auf dem Server erstellt, mit Links zu jeder. |
| [Lesefortschritt](reading_progress.md) (`reading_progress`) | layout | Ein schmaler Balken oben im Fenster, der zeigt, wie weit der Leser durch den Text gescrollt hat. |
| [Drucken-Schaltfläche](print_link.md) (`print_link`) | layout | Eine Schaltfläche, die den Druckdialog des Browsers für die Seite öffnet. |
| [Das Wichtigste](key_takeaway.md) (`key_takeaway`) | layout | Der eine Punkt, den der Leser behalten soll, vom Text abgesetzt. |
| [Zusammenfassung](summary_box.md) (`summary_box`) | layout | Eine kurze Zusammenfassung eines langen Textes, an seinem Anfang oder Ende. |
| [Kurzreferat](abstract.md) (`abstract`) | layout | Der Abstract einer wissenschaftlichen Arbeit oder eines Berichts. |
| [Vorspann](lead_paragraph.md) (`lead_paragraph`) | layout | Der einleitende Absatz eines Artikels, größer gesetzt als der Fließtext. |
| [Herausgestelltes Zitat](pull_quote.md) (`pull_quote`) | layout | Ein markanter Satz aus dem Text, in großer Schrift wiederholt, um den Blick zu fangen. |
| [Motto](epigraph.md) (`epigraph`) | layout | Ein kurzes Zitat am Anfang eines Textes oder Kapitels, das sein Thema anklingen lässt. |
| [Randnotiz](sidenote.md) (`sidenote`) | layout | Eine kurze Bemerkung neben dem Text, die der Leser überspringen kann. |
| [Fußnote](footnote.md) (`footnote`) | layout | Eine Anmerkung zu einer Textstelle, gesammelt als nummerierte Liste am Ende des Textes. |
| [Fußnotenliste](footnote_list.md) (`footnote_list`) | layout | Die Stelle, an der die Fußnoten des Textes aufgelistet werden. |
| [Anmerkung der Redaktion](editor_note.md) (`editor_note`) | layout | Eine Anmerkung der Redaktion zum Text, seinem Zusammenhang oder seiner Entstehung. |
| [Aktualisierung](update_notice.md) (`update_notice`) | layout | Ein datierter Hinweis, dass der Text aktualisiert wurde, mit dem Geänderten. |
| [Haftungshinweis](disclaimer.md) (`disclaimer`) | layout | Ein Haftungsausschluss oder rechtlicher Hinweis, der einschränkt, was der Text verspricht. |
| [Inhaltswarnung](content_warning.md) (`content_warning`) | layout | Verbirgt belastende Inhalte hinter einer Warnung, die der Leser bewusst öffnet. |
| [Versionshinweis](version_note.md) (`version_note`) | layout | Markiert, in welcher Version etwas hinzukam, sich änderte, veraltet ist oder entfernt wurde. |
| [Bevor Sie beginnen](prerequisite_box.md) (`prerequisite_box`) | layout | Was der Leser vor dem Start einer Anleitung braucht: Wissen, Werkzeuge oder Zugänge. |
| [Lernziele](objectives.md) (`objectives`) | layout | Was der Leser nach der Lektion oder Anleitung können wird. |
| [Beispiel](example_box.md) (`example_box`) | layout | Ein ausgearbeitetes Beispiel, das den umgebenden Text veranschaulicht. |
| [Übung](exercise.md) (`exercise`) | layout | Eine Aufgabe, mit der der Leser das Erklärte übt. |
| [Lösung](exercise_solution.md) (`exercise_solution`) | layout | Die Lösung einer Übung, verborgen, bis der Leser sie öffnet. |
| [Richtig und falsch](do_dont.md) (`do_dont`) | layout | Ein Paar von Richtlinien, das Empfohlenes und zu Vermeidendes gegenüberstellt. |
| [Richtlinie](guideline.md) (`guideline`) | layout | Eine Empfehlung, markiert als richtig, falsch oder Vorsicht. |
| [Vor- und Nachteile](pros_cons.md) (`pros_cons`) | layout | Vor- und Nachteile nebeneinander. |
| [Liste der Vor- oder Nachteile](pro_con_list.md) (`pro_con_list`) | layout | Die Liste der Vor- oder der Nachteile in einem Vor-und-Nachteile-Tag. |
| [Hintergrund](background_box.md) (`background_box`) | layout | Zusammenhang, den der Leser zum Verständnis braucht, etwa frühere Ereignisse. |
| [Zusammenfassung in einfacher Sprache](plain_language_summary.md) (`plain_language_summary`) | layout | Eine Zusammenfassung des Textes in einfachen Worten für Leser, die sie brauchen. |
| [Vorlesbarer Abschnitt](speakable_section.md) (`speakable_section`) | layout | Markiert den Abschnitt, den Sprachassistenten vorlesen sollen, als schema.org-Inhalt „speakable“. |
| [Faktencheck](fact_check.md) (`fact_check`) | layout | Prüft eine Behauptung und nennt das Urteil, mit schema.org-Daten ClaimReview. |
| [Anforderung](requirement_item.md) (`requirement_item`) | layout | Eine nummerierte Anforderung einer Spezifikation mit ihrer Priorität. |
| [User Story](user_story.md) (`user_story`) | layout | Eine Anforderung aus Sicht des Nutzers: wer will was, und warum. |
| [Problem und Lösung](problem_solution.md) (`problem_solution`) | layout | Ein Eintrag zur Fehlerbehebung: das Problem, seine Ursache und die Lösung. |
| [Änderungseintrag](change_entry.md) (`change_entry`) | layout | Ein Eintrag eines Änderungsprotokolls: hinzugefügt, aktualisiert, entfernt, umbenannt, behoben oder Sicherheit. |
| [Satz](theorem.md) (`theorem`) | layout | Ein Satz, Lemma, Korollar, eine Proposition, Definition oder Vermutung in einem mathematischen Text. |
| [Beweis](proof.md) (`proof`) | layout | Der Beweis eines Satzes, beendet mit dem Beweisende-Zeichen. |
| [Klausel](clause.md) (`clause`) | layout | Eine nummerierte Klausel eines Vertrags, einer Richtlinie oder eines Gesetzes. |
| [Memokopf](memo_header.md) (`memo_header`) | layout | Der Kopf eines Memos: an, von, Datum und Betreff. |
| [Unterschrift](signature_block.md) (`signature_block`) | layout | Der Schluss eines Briefs oder einer Erklärung mit Name, Funktion, Ort und Datum. |
| [Nachsatz](postscript.md) (`postscript`) | layout | Ein Nachsatz nach dem Ende eines Briefs oder einer Nachricht. |
| [Buchteil](book_section.md) (`book_section`) | layout | Ein Vor- oder Nachspann eines Buchs oder langen Dokuments, etwa Vorwort, Anhang oder Impressum. |
| [Kapitelanfang](chapter_opener.md) (`chapter_opener`) | layout | Der Anfang eines Kapitels mit Nummer, Titel und Untertitel. |
| [Denkanstoß](reflection_prompt.md) (`reflection_prompt`) | layout | Eine Frage, die den Leser einlädt, innezuhalten und über das Gelesene nachzudenken. |
| [Zeitbedarf](time_estimate.md) (`time_estimate`) | layout | Wie lange eine Aufgabe oder Anleitung dauert, etwa „15 Min.“. |
| [Zielgruppenhinweis](audience_label.md) (`audience_label`) | layout | Sagt, für wen ein Abschnitt gedacht ist, etwa „Für Administratoren“. |
| [Plattformhinweis](platform_label.md) (`platform_label`) | layout | Sagt, auf welchem System ein Abschnitt gilt, etwa Linux, Windows oder macOS. |
| [Siehe auch](see_also.md) (`see_also`) | layout | Links zu verwandten Seiten oder Quellen am Ende eines Abschnitts. |
| [Ausführliche Beschreibung](long_description.md) (`long_description`) | layout | Eine ausführliche Textbeschreibung eines komplexen Diagramms für Leser, die es nicht sehen können. |
| [Lernkarte](flashcard.md) (`flashcard`) | layout | Eine Karte mit einer Frage vorne und der Antwort hinten, zum Lernen. |
| [Schritte](steps.md) (`steps`) | layout | Nummerierte Anweisungen, denen der Leser der Reihe nach folgt. |
| [Schritt](step.md) (`step`) | layout | Ein Schritt eines Schritte-Tags, wahlweise mit kurzem Titel. |
| [Checkliste](checklist.md) (`checklist`) | layout | Eine Liste von Punkten mit einer Markierung für jeden erledigten. |
| [Checklistenpunkt](checklist_item.md) (`checklist_item`) | layout | Ein Punkt einer Checkliste, erledigt oder offen. |
| [Liste mit Symbolen](marker_list.md) (`marker_list`) | layout | Eine Aufzählung mit gewähltem Symbol, etwa Häkchen, Pfeilen oder Sternen. |
| [Eintrag einer Symbolliste](marker_item.md) (`marker_item`) | layout | Ein Eintrag einer Liste mit Symbolen. |
| [Definitionsliste](definition_list.md) (`definition_list`) | layout | Begriffe mit ihren Erklärungen, etwa Einstellungen mit ihrer Wirkung. |
| [Begriffserklärung](definition_item.md) (`definition_item`) | layout | Ein Begriff und seine Erklärung in einer Definitionsliste. |
| [Literaturverzeichnis](reference_list.md) (`reference_list`) | layout | Die Liste der Quellen, die ein Text zitiert. |
| [Quellenangabe](reference_item.md) (`reference_item`) | layout | Eine Quelle in einem Literaturverzeichnis, auf die Zitate verlinken können. |
| [Zitatverweis](citation.md) (`citation`) | layout | Ein kurzer Verweis im Text, etwa [1] oder (Müller 2020), der auf einen Eintrag des Literaturverzeichnisses verlinkt. |
| [Baumliste](tree_list.md) (`tree_list`) | layout | Eine verschachtelte Liste, als Baum gezeichnet, etwa eine Ordnerstruktur oder Hierarchie. |
| [Rangliste](ranked_list.md) (`ranked_list`) | layout | Eine Rangfolge von Einträgen mit großen Zahlen, auf- oder absteigend. |
| [Ranglisteneintrag](ranked_item.md) (`ranked_item`) | layout | Ein Eintrag einer Rangliste mit eigener Überschrift. |
| [Prozessablauf](process_flow.md) (`process_flow`) | layout | Die Stufen eines Ablaufs in einer Reihe mit Pfeilen dazwischen. |
| [Prozessstufe](process_stage.md) (`process_stage`) | layout | Eine Stufe eines Prozessablaufs. |
| [Nummerierte Gliederung](numbered_outline.md) (`numbered_outline`) | layout | Eine verschachtelte Liste mit juristischer oder Gliederungsnummerierung, etwa 1.1.2 oder I. A. 1. |
| [Fließliste](separated_list.md) (`separated_list`) | layout | Eine kurze Liste in einer Zeile mit Trennzeichen, etwa „Start · Über uns · Kontakt“. |
| [Codeblock](code_block.md) (`code_block`) | layout | Programmcode in Festbreitenschrift, mit Sprache, Dateiname und Kopierschaltfläche. |
| [Code im Text](inline_code.md) (`inline_code`) | layout | Ein kurzes Stück Code, ein Befehl oder ein Bezeichner im Satz. |
| [Terminalsitzung](terminal_session.md) (`terminal_session`) | layout | In einem Terminal eingegebene Befehle und ihre Ausgabe, mit einer Eingabeaufforderung vor jedem Befehl. |
| [Codeänderungen](diff_block.md) (`diff_block`) | layout | Änderungen einer Datei als Diff, mit markierten hinzugefügten und entfernten Zeilen. |
| [Codegruppe](code_group.md) (`code_group`) | layout | Dasselbe Beispiel in mehreren Sprachen oder Varianten, einzeln über Reiter gezeigt. |
| [Code-Erläuterung](code_walkthrough.md) (`code_walkthrough`) | layout | Code neben seiner Erklärung, damit der Leser beidem zugleich folgen kann. |
| [Programmausgabe](code_output.md) (`code_output`) | layout | Die Ausgabe eines Programms oder Befehls, vom Code abgesetzt. |
| [Befehlsübersicht](command_synopsis.md) (`command_synopsis`) | layout | Die Syntax eines Befehls mit seinen Optionen und Argumenten. |
| [Parameterangabe](parameter_item.md) (`parameter_item`) | layout | Ein Parameter, eine Option oder Einstellung mit Typ, Standardwert und Bedeutung. |
| [Erwartetes Ergebnis](expected_result.md) (`expected_result`) | layout | Was der Leser nach einem Schritt sehen sollte, damit er prüfen kann, ob alles stimmt. |
| [Nächste Schritte](next_steps.md) (`next_steps`) | layout | Wie es weitergeht: Folgeaufgaben und weitere Anleitungen am Ende eines Textes. |
| [Sicherheitshinweis](safety_notice.md) (`safety_notice`) | layout | Ein Gefahrenhinweis mit Signalwort, der Gefahr, ihrer Folge und ihrer Vermeidung. |
| [Änderungsprotokoll](change_log.md) (`change_log`) | layout | Eine Liste von Änderungen, nach Version gruppiert, die neueste zuerst. |
| [Vorformatierter Text](preformatted.md) (`preformatted`) | layout | Text, dessen Leerzeichen und Zeilenumbrüche genau erhalten bleiben, etwa Textgrafik oder ausgerichtete Spalten. |
| [Vers](verse.md) (`verse`) | layout | Ein Gedicht oder Liedtext mit erhaltenen Zeilenumbrüchen und Einzügen. |
| [Liedtext mit Akkorden](chord_lyrics.md) (`chord_lyrics`) | layout | Liedtext mit Akkordnamen über den Wörtern, in ihren Spalten erhalten. |
| [Dialog](dialogue.md) (`dialogue`) | layout | Ein Gespräch oder Interview, Zeile für Zeile, mit dem Namen jedes Sprechers. |
| [Sprecherzeile](speaker_line.md) (`speaker_line`) | layout | Was ein Sprecher in einem Dialog sagt. |
| [Regieanweisung](stage_direction.md) (`stage_direction`) | layout | Eine Regieanweisung oder Handlungsnotiz in einem Skript, vom Gesprochenen abgesetzt. |
| [Szenenüberschrift](scene_heading.md) (`scene_heading`) | layout | Die Überschrift einer Szene in einem Skript, etwa „INNEN. KÜCHE – TAG“. |
| [Taste](keyboard_key.md) (`keyboard_key`) | layout | Eine Taste oder Tastenkombination, die der Leser drückt, etwa Strg+C. |
| [Beispielausgabe](sample_output.md) (`sample_output`) | layout | Ein kurzes Stück Programmausgabe im Satz. |
| [Benutzereingabe](user_input.md) (`user_input`) | layout | Text, den der Leser genau so eintippt. |
| [Variable](variable_name.md) (`variable_name`) | layout | Der Name einer Variablen in einer Formel oder im Code. |
| [Platzhalter](placeholder_text.md) (`placeholder_text`) | layout | Ein Platzhalter, den der Leser durch einen eigenen Wert ersetzt, etwa ihre-domain. |
| [Menüpfad](menu_path.md) (`menu_path`) | layout | Ein Weg durch Menüs oder Reiter eines Programms, etwa Einstellungen > Custom Tags. |
| [Oberflächenbeschriftung](gui_label.md) (`gui_label`) | layout | Der genaue Name einer Schaltfläche, eines Felds oder eines anderen Elements am Bildschirm. |
| [Eingabeaktion](input_action.md) (`input_action`) | layout | Eine Maus- oder Touch-Aktion, etwa Rechtsklick oder Wischen, überall gleich geschrieben. |
| [Dateipfad](file_path.md) (`file_path`) | layout | Der Pfad einer Datei oder eines Ordners. |
| [Kopierbarer Text](copy_snippet.md) (`copy_snippet`) | layout | Ein kurzer Text, etwa ein Befehl oder ein Code, mit einer Schaltfläche zum Kopieren. |
| [Nummernmarke](number_marker.md) (`number_marker`) | layout | Eine eingekreiste Zahl, die auf eine passende Stelle in einem Bild, Codebeispiel oder einer Legende zeigt. |
| [Verbindlichkeitswort](requirement_keyword.md) (`requirement_keyword`) | layout | Ein Schlüsselwort einer Spezifikation wie MUSS, SOLL oder KANN, im Sinn von RFC 2119. |
| [Wort als Wort](word_as_word.md) (`word_as_word`) | layout | Markiert ein Wort, über das gesprochen wird, statt es zu verwenden, etwa das Wort in „das Wort und ist kurz“. |
| [Marke](trademark.md) (`trademark`) | layout | Ein Produkt- oder Firmenname mit seinem Markenzeichen. |
| [Werktitel](cite_title.md) (`cite_title`) | layout | Der Titel eines Buchs, Films, Lieds oder anderen Werks. |
| [Gesetzesverweis](law_reference.md) (`law_reference`) | layout | Ein Verweis auf ein Gesetz oder eine Verordnung, etwa § 5 Abs. 2 TMG, wahlweise mit Link zum Text. |
| [Querverweis](cross_reference.md) (`cross_reference`) | layout | Ein Link zu einem nummerierten Element an anderer Stelle im Text, etwa „siehe Abbildung 3“. |
| [Randnummer](margin_number.md) (`margin_number`) | layout | Eine Absatznummer am Rand, wie in Kommentaren und Rechtstexten, die andere zitieren können. |
| [Versnummer](verse_number.md) (`verse_number`) | layout | Die Nummer eines Verses oder einer Zeile in heiligen Schriften, Gedichten oder nummerierten Texten. |
| [Seitenmarke der Druckausgabe](print_page_marker.md) (`print_page_marker`) | layout | Markiert, wo eine Seite der gedruckten Ausgabe beginnt, damit Leser Seitenzahlen zitieren können. |
| [Suchbegriffe](search_keywords.md) (`search_keywords`) | layout | Zusätzliche Wörter, unter denen die Suche die Seite findet; sie werden nicht angezeigt. |
| [Nicht in Suchauszügen](no_snippet.md) (`no_snippet`) | layout | Ein Abschnitt, den Suchmaschinen indexieren, aber nicht in ihren Ergebnisauszügen zitieren dürfen. |
| [Auszug](excerpt_marker.md) (`excerpt_marker`) | layout | Markiert den Abschnitt, den Listen und Anrisse als Auszug der Seite zeigen. |
| [Anrissende](teaser_break.md) (`teaser_break`) | layout | Markiert, wo der Anriss des Textes in Listen und Übersichten endet. |
| [Nicht übersetzen](no_translate.md) (`no_translate`) | layout | Lässt Namen und Begriffe unverändert, wenn die Seite maschinell übersetzt wird. |
| [Text für Screenreader](visually_hidden.md) (`visually_hidden`) | layout | Text, den Screenreader vorlesen, der aber nicht am Bildschirm erscheint. |
| [Fremdsprachige Wendung](foreign_phrase.md) (`foreign_phrase`) | layout | Ein Wort oder eine Wendung in einer anderen Sprache, damit Screenreader sie richtig aussprechen. |
| [Textrichtung](text_direction.md) (`text_direction`) | layout | Isoliert rechts nach links geschriebenen Text, etwa Arabisch oder Hebräisch, in links-nach-rechts-Text, oder umgekehrt. |
| [Ruby-Annotation](ruby_annotation.md) (`ruby_annotation`) | layout | Eine kleine Lesehilfe über Schriftzeichen, etwa Furigana über japanischen Kanji. |
| [Umschrift](transliteration.md) (`transliteration`) | layout | Ein Wort in lateinischen Buchstaben, das aus einer anderen Schrift stammt, mit der Sprache dieser Schrift. |
| [Glosse](gloss.md) (`gloss`) | layout | Ein Wort, gefolgt von seiner Bedeutung in Anführungszeichen, wie im Sprachunterricht. |
| [Abkürzung](abbreviation.md) (`abbreviation`) | layout | Eine Abkürzung oder ein Akronym mit der vollen Form. |
| [Definierter Begriff](glossary_term.md) (`glossary_term`) | layout | Die Stelle, an der ein Begriff definiert wird, mit kurzer Definition für Leser und Suchmaschinen. |
| [Hervorhebung](highlight.md) (`highlight`) | layout | Markiert eine Textstelle als wichtig, wie mit einem Textmarker. |
| [Kleingedrucktes](small_print.md) (`small_print`) | layout | Nebenbemerkungen und Kleingedrucktes, etwa Bedingungen oder Urheberrechtszeilen. |
| [Textänderung](text_change.md) (`text_change`) | layout | Markiert Text als eingefügt oder gelöscht, mit Datum und Grund der Änderung. |
| [Farbiger Text](text_color.md) (`text_color`) | layout | Text in einer der Designfarben, für eine zur Website passende Betonung. |
| [Schriftstil](text_style.md) (`text_style`) | layout | Ein typografischer Stil für eine Wendung: Kapitälchen, Großbuchstaben, Kleinbuchstaben, Festbreite, Serifen oder Tabellenziffern. |
| [Zitat im Text](inline_quote.md) (`inline_quote`) | layout | Ein kurzes Zitat im Satz, mit den Anführungszeichen der Sprache. |
| [Datum](date_time.md) (`date_time`) | layout | Ein Datum im Text, maschinenlesbar für Kalender und Suchmaschinen. |
| [Plakette](badge.md) (`badge`) | layout | Eine kleine Marke wie „Neu“, „Beta“ oder eine Anzahl. |
| [Statusanzeige](status_indicator.md) (`status_indicator`) | layout | Ein farbiger Punkt mit einem Wort für einen Zustand, etwa online, beschäftigt oder offline. |
| [Geschwärzter Text](redacted.md) (`redacted`) | layout | Eine geschwärzte Lücke, die zeigt, wo Text zurückgehalten wurde. |
| [Sic-Vermerk](sic.md) (`sic`) | layout | Markiert einen Fehler, der in der Originalquelle steht und absichtlich übernommen wurde. |
| [Auslassung](omission.md) (`omission`) | layout | Markiert, wo in einem Zitat Wörter ausgelassen wurden: […]. |
| [Redaktionelle Einfügung](editorial_insertion.md) (`editorial_insertion`) | layout | Von der Redaktion in ein Zitat eingefügte Wörter, in eckigen Klammern. |
| [Anmerkung](annotation.md) (`annotation`) | layout | Eine markierte Textstelle mit einem kurzen Kommentar dazu. |
| [Kurzinfo](tooltip.md) (`tooltip`) | layout | Ein Wort oder eine Wendung mit kurzer Erklärung, die sich öffnet, wenn der Leser sie aktiviert. |
| [Spoilerwarnung](spoiler.md) (`spoiler`) | layout | Verbirgt eine Wendung oder Lösung, bis der Leser sie aufdecken will. |
| [Aufklappbares Detail](stretch_text.md) (`stretch_text`) | layout | Eine kurze Wendung, die sich auf Wunsch des Lesers an Ort und Stelle zu einer längeren Erklärung erweitert. |
| [Lückenwort](cloze_gap.md) (`cloze_gap`) | layout | Ein Wort eines Lückentextes, das der Lernende per Klick aufdeckt, um sich selbst zu prüfen. |
| [Wörter zusammenhalten](keep_words_together.md) (`keep_words_together`) | layout | Hält Wörter in einer Zeile zusammen, etwa einen Namen, eine Zahl mit Einheit oder ein Datum. |
| [Trennstelle](word_break.md) (`word_break`) | layout | Eine Stelle, an der ein langes Wort oder eine Adresse umbrechen darf, mit oder ohne Bindestrich. |
| [Bruch](fraction.md) (`fraction`) | layout | Ein Bruch mit kleinem Zähler über dem Nenner, etwa ¾. |
| [Einstieg](lead_in.md) (`lead_in`) | layout | Die ersten Wörter eines Absatzes in fetten Kapitälchen, um den Blick hineinzuführen. |
| [Trennzeichen](inline_separator.md) (`inline_separator`) | layout | Ein kleines Trennzeichen zwischen Elementen in einer Zeile, etwa ein Mittelpunkt. |
| [Bezeichnung und Wert](key_value.md) (`key_value`) | layout | Ein kurzes Paar aus Bezeichnung und Wert im Text, etwa „Status: offen“. |
| [Redaktionskommentar](editor_comment.md) (`editor_comment`) | layout | Ein Kommentar für die Redaktion, der mit dem Text gespeichert, aber nie veröffentlicht wird. |
| [Schlusszeichen](end_mark.md) (`end_mark`) | layout | Ein kleines Symbol, das das Ende eines Artikels markiert, wie in Zeitschriften. |
| [Initiale](drop_cap.md) (`drop_cap`) | layout | Setzt den ersten Buchstaben eines Abschnitts als große Initiale über mehrere Zeilen. |
| [Untertitel](subheading.md) (`subheading`) | layout | Der Untertitel, der zum Titel eines Textes oder Abschnitts gehört. |
| [Dachzeile](eyebrow.md) (`eyebrow`) | layout | Eine kurze Zeile über einer Überschrift, die Thema oder Rubrik nennt. |
| [Ortsmarke](dateline.md) (`dateline`) | layout | Ort und Datum am Anfang einer Meldung, etwa „HAMBURG, 26. Dezember –“. |
| [Schautext](display_text.md) (`display_text`) | layout | Eine kurze Aussage in sehr großer Schrift, etwa eine Kernbotschaft. |
| [Textausrichtung](text_align.md) (`text_align`) | layout | Richtet einen Abschnitt am Anfang, mittig, am Ende oder an beiden Rändern aus. |
| [Senkrechter Text](vertical_text.md) (`vertical_text`) | layout | Von oben nach unten gesetzter Text, wie in traditionellen chinesischen, japanischen oder koreanischen Layouts. |
| [Absatzeinzüge](paragraph_indent.md) (`paragraph_indent`) | layout | Buchartige Erstzeileneinzüge oder hängende Einzüge für die Absätze eines Abschnitts. |
| [Über alle Spalten](column_span.md) (`column_span`) | layout | Ein Block in Textspalten, der über alle läuft, etwa eine Zwischenüberschrift. |
| [Randüberschrift](margin_heading.md) (`margin_heading`) | layout | Eine kurze Überschrift am Rand neben ihrem Abschnitt, wie in Berichten und Rechtstexten. |
| [Informelle Überschrift](rubric_heading.md) (`rubric_heading`) | layout | Eine überschriftartige Zeile, die einen Abschnitt gliedert, aber nicht ins Inhaltsverzeichnis kommt. |
| [Verborgene Überschrift](hidden_heading.md) (`hidden_heading`) | layout | Eine Überschrift, mit der Screenreader navigieren, die aber nicht am Bildschirm erscheint. |
| [Titelseite](title_page.md) (`title_page`) | layout | Die Titelseite eines Berichts oder langen Dokuments: Titel, Untertitel, Autor, Organisation und Datum. |
| [Geteilte Überschrift](split_heading.md) (`split_heading`) | layout | Eine Überschrift in einer schmalen Spalte neben ihrem Text in einer breiten, ein übliches Layout für Einleitungen. |
| [Überschriftengruppe](heading_group.md) (`heading_group`) | layout | Eine Überschrift, zusammengehalten mit ihrer Unterzeile oder ihrem Alternativtitel. |
| [Schriftgrößenregler](text_size_control.md) (`text_size_control`) | layout | Schaltflächen, mit denen der Leser den Text größer oder kleiner stellt. |
| [Inhaltsumschalter](content_switch.md) (`content_switch`) | layout | Lässt den Leser zwischen Fassungen desselben Inhalts wechseln, etwa metrisch und imperial oder Einsteiger und Profi. |
| [Inhaltsfassung](content_option.md) (`content_option`) | layout | Eine Fassung des Inhalts in einem Inhaltsumschalter. |
| [Filterbare Liste](filterable_list.md) (`filterable_list`) | layout | Eine lange Liste mit Suchfeld, die nur die Einträge zeigt, die zur Eingabe des Lesers passen. |
| [Lesezeit](reading_time.md) (`reading_time`) | layout | Eine Schätzung, wie lange das Lesen des Textes dauert, im Browser gezählt. |
| [Druckbarer Abschnitt](printable_section.md) (`printable_section`) | layout | Ein Abschnitt mit einer Schaltfläche, die nur diesen Abschnitt druckt, etwa ein Formular oder eine Wegbeschreibung. |
| [Vollbildansicht](fullscreen_section.md) (`fullscreen_section`) | layout | Ein Abschnitt mit einer Schaltfläche für die Vollbildansicht, für breiten Code, Tabellen oder Diagramme. |
| [Schritt-für-Schritt-Ansicht](walkthrough.md) (`walkthrough`) | layout | Schritte, einzeln gezeigt mit Zurück- und Weiter-Schaltflächen, für geführte Aufgaben. |
| [Alphabetnavigation](alphabet_nav.md) (`alphabet_nav`) | layout | Eine Reihe von Buchstaben, die zu den Einträgen eines Glossars oder Registers mit diesem Anfangsbuchstaben springen. |
| [Überspringen-Link](skip_link.md) (`skip_link`) | layout | Ein Link vor einem langen Block, etwa einer großen Tabelle, mit dem Tastaturnutzer ihn überspringen. |
| [Fremdsprachiger Abschnitt](language_block.md) (`language_block`) | layout | Ein Abschnitt in einer anderen Sprache als die Seite, mit Schreibrichtung, damit er richtig vorgelesen wird. |
| [Paralleltext](parallel_text.md) (`parallel_text`) | layout | Ein Original und seine Übersetzung nebeneinander, Abschnitt für Abschnitt. |
| [Interlineare Glossierung](interlinear_gloss.md) (`interlinear_gloss`) | layout | Ein sprachwissenschaftliches Beispiel mit Originalzeile, Wort-für-Wort-Glossierung und freier Übersetzung. |
| [Nummeriertes Beispiel](numbered_example.md) (`numbered_example`) | layout | Ein mit (1), (2) ... nummerierter Beispielsatz, auf den der Text verweisen kann, wie in der Sprachwissenschaft. |
| [Textgegenüberstellung](text_comparison.md) (`text_comparison`) | layout | Eine alte und eine neue Fassung nebeneinander, wie in einer Synopse von Änderungen. |
| [Dokumentauszug](document_excerpt.md) (`document_excerpt`) | layout | Ein wiedergegebener Auszug aus einem Dokument, Brief oder einer Akte, mit Quelle. |
| [Breiter Block](wide_block.md) (`wide_block`) | layout | Ein Block, breiter als die Textspalte, aber nicht so breit wie das Fenster. |
| [Wasserzeichen](watermark_block.md) (`watermark_block`) | layout | Zeigt ein Wort wie „Entwurf“ oder „Muster“ blass hinter einem Block. |
| [Mauerwerk-Raster](masonry_grid.md) (`masonry_grid`) | layout | Blöcke unterschiedlicher Höhe lückenlos in Spalten gepackt, wie an einer Pinnwand. |
| [Gruppe von Blöcken](group_block.md) (`group_block`) | layout | Gruppiert mehrere Blöcke, damit sie gemeinsam verschoben, verschachtelt und gestaltet werden, ohne sichtbaren Rahmen. |
| [Formtrenner](shape_divider.md) (`shape_divider`) | layout | Eine dekorative Welle, Schräge oder Kurve zwischen zwei Abschnitten. |
| [Mitwirkende](credits_section.md) (`credits_section`) | layout | Wer an einem Text oder einer Produktion mitgewirkt hat: Autoren, Fotos, Redaktion, Übersetzung. |
| [Fortsetzungshinweis](continuation_note.md) (`continuation_note`) | layout | Sagt dem Leser, wo ein Text weitergeht oder woher er fortgesetzt wird. |
| [Serienhinweis](series_note.md) (`series_note`) | layout | Sagt, dass der Text Teil einer Serie ist, welcher Teil er ist, und verlinkt die Serie. |
| [Sprachhinweis](language_notice.md) (`language_notice`) | layout | Sagt, dass ein Text nur in einer Sprache vorliegt, maschinell übersetzt wurde oder als Übersetzung veraltet sein kann. |
| [Herkunftshinweis](content_origin_notice.md) (`content_origin_notice`) | layout | Legt offen, wie der Inhalt entstand, etwa durch künstliche Intelligenz erzeugt oder unterstützt. |
| [Hinweis auf Alter](outdated_notice.md) (`outdated_notice`) | layout | Sagt Lesern, dass ein Text älter als eine festgelegte Zahl von Jahren ist, berechnet beim Anzeigen. |
| [Dokumentstatus](document_status.md) (`document_status`) | layout | Der Prüfstand eines Dokuments: Entwurf, in Prüfung, freigegeben oder veraltet. |
| [Einstufung](classification_label.md) (`classification_label`) | layout | Die Schutzstufe eines Dokuments, etwa öffentlich, intern oder vertraulich. |
| [Änderungsbalken](change_bar.md) (`change_bar`) | layout | Ein Balken am Rand, der einen seit der letzten Fassung eines Dokuments geänderten Abschnitt markiert. |
| [Projektstatus](project_status.md) (`project_status`) | layout | Der Stand eines Projekts oder Arbeitspakets: im Plan, gefährdet oder außer Plan, mit Zusammenfassung. |
| [Besprechungsnotizen](meeting_notes.md) (`meeting_notes`) | layout | Notizen einer Besprechung mit Datum und Teilnehmenden, mit Entscheidungen und Aufgaben. |
| [Legende der Nummernmarken](marker_legend.md) (`marker_legend`) | layout | Erklärt die Nummernmarken eines Bildes oder Codebeispiels, eine Zeile je Nummer. |
| [Unterschriftszeile](signature_line.md) (`signature_line`) | layout | Eine leere Linie für eine handschriftliche Unterschrift auf Ausdrucken, mit Beschriftung darunter. |
| [Zeitgesteuerter Inhalt](scheduled_content.md) (`scheduled_content`) | layout | Ein Abschnitt, der nur ab einem Startdatum und bis zu einem Enddatum gezeigt wird. |
| [Sprachabhängiger Inhalt](locale_content.md) (`locale_content`) | layout | Ein Abschnitt, der nur in den Siteaccesses eines Gebietsschemas erscheint, etwa ein Hinweis für deutsche Leser. |
| [Emoji-Zeichen](emoji.md) (`emoji`) | layout | Ein Emoji oder Symbol mit einer Textalternative, die Screenreader statt des Zeichens vorlesen. |
| [Seitenverhältnis-Box](aspect_box.md) (`aspect_box`) | layout | Eine Box mit festem Verhältnis von Breite zu Höhe, für ein Bild oder einen kurzen Text. |
| [Anmerkung der Übersetzung](translator_note.md) (`translator_note`) | layout | Eine Anmerkung zur Übersetzung, etwa zu einem Wort, einem Wortspiel oder einer Anspielung, die sich nicht übertragen lässt. |
| [Wussten Sie schon](did_you_know.md) (`did_you_know`) | layout | Eine überraschende oder nützliche Zusatzinformation neben dem Haupttext. |
| [Interviewfrage](interview_qa.md) (`interview_qa`) | layout | Eine Frage eines Interviews und die Antwort darauf, mit den Namen beider Gesprächspartner. |
| [Briefanschrift](letter_address.md) (`letter_address`) | layout | Die Anschrift des Empfängers oben in einem Brief, eine Zeile je Bestandteil. |
| [Irrtum und Tatsache](myth_fact.md) (`myth_fact`) | layout | Nennt einen verbreiteten Irrtum und stellt ihn mit den Tatsachen richtig. |
| [Nummerierte Formel](numbered_formula.md) (`numbered_formula`) | layout | Eine Formel in eigener Zeile mit einer Nummer, auf die der Text verweisen kann. |

Die vorhandenen Tags `factbox`, `quote`, `strike`, `sub`, `sup` und die der Erweiterungen behalten ihre Seiten und
verhalten sich wie zuvor: [Templates für Custom Tags](../hilfe/designer/vorlagen/templates-fuer-custom-tags.md).

Die Seiten der Tags mit Einstellungen zeigen den Dialog des Online-Editors (`images/<id>-dialog.png`); bei 30 Tags
kommt das Bild noch hinzu.
