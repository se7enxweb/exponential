# Die Datenfamilie der Custom-Tag-Bibliothek

Tags, die Daten und Inhalte darstellen: Diagramme und Tabellen aus eingegebenen Daten oder aus einer externen
Quelle, Kennzahlen und Fortschritt, strukturierte Inhalte mit schema.org (Fragen, Anleitungen, Rezepte,
Veranstaltungen, Datensätze ...), Datum und Zeit sowie Listen der eigenen Inhalte der Website. Jedes Tag ist ein
Bibliotheks-Tag des Kernels (`settings/content.ini`, `Family=data`, `Since=6.0.15`); das Format beschreibt die
[Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md).

## Daten in einem Attribut

Diagramm- und Tabellen-Tags lesen ihre Zeilen aus dem Attribut `data`: Zeilen durch `;` getrennt, die Beschriftung
einer Zeile vor `=`, ihre Werte durch `,` getrennt.

```
Jan=12,8;Feb=18,9;Mär=9,11
```

`series` benennt die Wertespalten (`2025,2026`), `unit` steht hinter jedem Wert. Ein Wert, der keine Zahl ist, zählt
im Diagramm als 0 und erscheint in der Tabelle so, wie er geschrieben wurde.

## Daten aus einer Quelle

Dieselben Tags lesen eine JSON-, CSV- oder RSS/Atom-Adresse aus `source` auf dem Server, über
`fetch( 'customtag', 'data', hash( 'url', ..., 'format', 'json', 'path', 'data.items' ) )`:

- `format`: `json`, `csv` (Kopfzeile; Komma, Semikolon oder Tabulator) oder `feed` (RSS 2.0, Atom);
- `path`: bei JSON der Pfad mit Punkten zur Liste im Dokument (`data.items`, `results`);
- `label_field` und `value_fields`: die Spalten für Beschriftung und Werte (Vorgabe: die erste Spalte und der Rest).

Nichts wird gelesen, bevor ein Administrator den Host in `content.ini` einträgt:

```ini
[CustomTagDataSettings]
AllowedHosts[]=data.example.org
AllowedHosts[]=*.statistics.example.net
```

Gelesen werden nur https-Adressen (`AllowHttp`), nie ein Host, der auf eine private oder reservierte Adresse zeigt
(`AllowPrivateAddresses`), innerhalb von `Timeout` Sekunden und `MaxBytes` Bytes, ohne Weiterleitungen zu folgen.
Eine gute Antwort bleibt `CacheTTL` Sekunden im Cluster-Datei-Handler, so dass alle Knoten sie teilen; fällt die
Quelle aus, erscheint die letzte gute Antwort mit einem Hinweis, ohne sie meldet das Tag, dass die Daten nicht
geladen werden konnten. Ein Diagramm nennt dann den Stand der Daten ("Datenstand").

## Inhalte der Website

Die Inhalts-Tags (`content_list`, `related_content`, `content_tree` ...) nutzen die Fetch-Funktionen des Kernels:
Sie zeigen nur, was der Leser lesen darf, und werden wie jeder Inhalt mit dem View-Cache der Seite gespeichert.

## Barrierefreiheit, Stile und Ausgaben

- Diagramme sind serverseitiges SVG, als dekorativ markiert; ihre Zahlen stehen immer in einer Tabelle darunter
  ("Daten anzeigen") oder in der Legende, das Diagramm ist also nie die einzige Form der Daten.
- Stile nutzen die Design-Tokens aus `customtags.css` und der Familiendatei `customtags/data.css`, im hellen und
  dunklen Modus, mit Rücksicht auf `prefers-reduced-motion`. Kein Inline-CSS, kein Inline-Skript.
- Skripte sind Vanilla-Module, die nur die Tags laden, die sie brauchen; ohne Skript bleiben die Tags lesbar.
- E-Mails erhalten statische Formen: Diagramme werden zu ihren Tabellen, interaktive Tags zur gemeinsamen Ersatzform.

## Die Tags (100)

### Diagramme

- [Balkendiagramm](bar_chart.md) (`bar_chart`): Vergleicht Werte über Kategorien als Balken, mit einer oder mehreren Reihen, nebeneinander oder gestapelt.
- [Liniendiagramm](line_chart.md) (`line_chart`): Zeigt, wie sich ein oder mehrere Werte über eine geordnete Folge wie die Zeit ändern.
- [Kreisdiagramm](pie_chart.md) (`pie_chart`): Zeigt, wie sich Teile zu einem Ganzen fügen, als Kreis, Ring, Raster aus Quadraten oder ein geteilter Balken.
- [Sparkline](sparkline.md) (`sparkline`): Ein wortgroßes Liniendiagramm im Satz, das den Verlauf einiger Werte zeigt.
- [Streudiagramm](scatter_plot.md) (`scatter_plot`): Zeigt den Zusammenhang zweier Messgrößen als Punkte, eine dritte Größe auf Wunsch als Punktgröße.
- [Histogramm](histogram.md) (`histogram`): Zeigt die Verteilung einer Liste von Werten, gezählt in gleich breite Bereiche.
- [Wasserfalldiagramm](waterfall_chart.md) (`waterfall_chart`): Zeigt, wie ein Anfangswert durch eine Folge von Zu- und Abnahmen zu seinem Endwert wird.
- [Trichterdiagramm](funnel_chart.md) (`funnel_chart`): Zeigt, wie viele in jeder Stufe eines Ablaufs verbleiben, etwa Besucher, die zu Kunden werden.
- [Pareto-Diagramm](pareto_chart.md) (`pareto_chart`): Zeigt Ursachen als Säulen von der größten zur kleinsten mit kumuliertem Anteil, um die wichtigsten zu finden.
- [Steigungsdiagramm](slope_chart.md) (`slope_chart`): Vergleicht jede Kategorie zu zwei Zeitpunkten, etwa zwei Jahren, mit einer Linie vom ersten zum zweiten Wert.
- [Bevölkerungspyramide](population_pyramid.md) (`population_pyramid`): Zeigt zwei Gruppen nach Altersstufen als Balken links und rechts einer Mittellinie.
- [Skalendiagramm](likert_chart.md) (`likert_chart`): Zeigt Antworten auf einer Zustimmungsskala als Balken, nach links für Ablehnung, nach rechts für Zustimmung.
- [Boxplot](box_plot.md) (`box_plot`): Fasst Verteilungen durch Minimum, Quartile, Median und Maximum zusammen, eine Box je Kategorie.
- [Kerzendiagramm](candlestick_chart.md) (`candlestick_chart`): Zeigt Eröffnungs-, Höchst-, Tiefst- und Schlusswert eines Preises für jeden Zeitraum.
- [Spannweitendiagramm](range_chart.md) (`range_chart`): Zeigt die Spanne von einem niedrigen zu einem hohen Wert je Kategorie, etwa Tagestemperaturen.
- [Heatmap](heatmap.md) (`heatmap`): Zeigt ein Raster von Werten, die Zellen vom kleinsten zum größten Wert abgestuft eingefärbt.
- [Gantt-Diagramm](gantt_chart.md) (`gantt_chart`): Zeigt Aufgaben eines Plans als Balken von Beginn bis Ende auf einer Zeitachse.
- [Venn-Diagramm](venn_diagram.md) (`venn_diagram`): Zeigt, wie sich zwei Gruppen überschneiden: die Mitglieder jeder Gruppe und beider.
- [Bullet-Diagramm](bullet_chart.md) (`bullet_chart`): Zeigt einen Messwert im Vergleich zu seinem Ziel und zu Bereichen für schwach, befriedigend und gut.
- [Organigramm](org_chart.md) (`org_chart`): Zeigt den Aufbau einer Organisation als Baum aus Kästen, gezeichnet aus einer verschachtelten Liste.

### Tabellen

- [Datentabelle](data_table.md) (`data_table`): Eine Tabelle mit Zeilen und Spalten aus eingegebenen Daten oder einer Quelle, die Leser sortieren und filtern können.
- [Eigenschaftsliste](key_value_table.md) (`key_value_table`): Eine Liste von Eigenschaften und ihren Werten, etwa die technischen Daten eines Geräts.
- [Entscheidungsmatrix](decision_matrix.md) (`decision_matrix`): Bewertet Optionen nach gewichteten Kriterien und zeigt die gewichtete Summe jeder Option.
- [Häufigkeitstabelle](frequency_table.md) (`frequency_table`): Listet Kategorien mit ihren Anzahlen und berechnet den Anteil und den kumulierten Anteil jeder Kategorie.
- [Veränderungstabelle](change_table.md) (`change_table`): Vergleicht je Zeile einen Vorher- und einen Nachher-Wert und berechnet die Änderung absolut und in Prozent.
- [Kennwerte einer Reihe](summary_statistics.md) (`summary_statistics`): Berechnet Anzahl, Summe, Mittelwert, Median, Minimum, Maximum und Standardabweichung einer Werteliste.
- [Datenwörterbuch](data_dictionary.md) (`data_dictionary`): Beschreibt die Felder eines Datensatzes oder Formulars: Name, Typ, ob Pflicht, und was sie bedeuten.
- [Tabellenstand](standings_table.md) (`standings_table`): Der Tabellenstand einer Liga oder eines Wettbewerbs: Rang, Team, Spiele, Siege, Unentschieden, Niederlagen und Punkte.
- [Stundenplan](timetable.md) (`timetable`): Ein Raster aus Zeiten und Tagen mit dem, was in jedem Feld stattfindet, etwa Unterricht, Schichten oder Termine.
- [Umrechnungstabelle](conversion_table.md) (`conversion_table`): Listet Werte in einer Einheit neben ihren Entsprechungen in einer anderen Einheit, berechnet mit einem Faktor.
- [Kompatibilitätsmatrix](compatibility_matrix.md) (`compatibility_matrix`): Zeigt, welche Versionen oder Produkte zusammenarbeiten, mit Markierungen für unterstützt, teilweise und nicht unterstützt.
- [Rangliste](ranking_list.md) (`ranking_list`): Eine geordnete Liste von Einträgen nach Rang mit ihrer Punktzahl, etwa eine Top Ten oder Bestenliste.
- [Benchmark-Ergebnisse](benchmark_results.md) (`benchmark_results`): Vergleicht Messergebnisse von Systemen oder Versionen als Balken und nennt, ob höher oder niedriger besser ist.

### Kennzahlen und Fortschritt

- [Statistik](stat.md) (`stat`): Eine Zahl mit Beschriftung und Quelle, etwa eine Einwohnerzahl oder ein Anteil, eingegeben oder aus einer Datenquelle.
- [Kennzahlen](key_figures.md) (`key_figures`): Eine Gruppe von Statistiken nebeneinander, etwa die wichtigsten Zahlen eines Berichts.
- [Leistungskennzahl](kpi_card.md) (`kpi_card`): Eine Leistungskennzahl mit aktuellem Wert, Ziel und Veränderung zur Vorperiode.
- [Trendanzeige](trend_indicator.md) (`trend_indicator`): Eine Veränderung in Prozent im Text, mit einem Pfeil, der sagt, ob ein Wert gestiegen oder gesunken ist.
- [Hochzählende Zahl](count_up.md) (`count_up`): Eine Zahl, die beim Sichtbarwerden von null hochzählt und dann als Endwert stehen bleibt.
- [Fortschrittsbalken](progress_bar.md) (`progress_bar`): Zeigt, wie weit eine Aufgabe oder ein Projekt ist, als Balken mit dem Prozentwert in Worten.
- [Zielfortschritt](goal_progress.md) (`goal_progress`): Zeigt einen erreichten Betrag im Vergleich zum Ziel, etwa gesammelte Spenden oder Unterschriften, mit Anteil und Rest.
- [Messanzeige](gauge.md) (`gauge`): Zeigt einen Wert auf einer Skala von Minimum bis Maximum, als Halbkreis-Anzeige mit dem Wert in Worten.
- [Verhältnis](ratio.md) (`ratio`): Ein Anteil im Text wie 3 von 4, berechnet als Prozentwert im Satz.
- [Vergleichszahl](versus_stat.md) (`versus_stat`): Vergleicht zwei Zahlen nebeneinander, etwa dieses Jahr mit dem Vorjahr oder eine Option mit einer anderen.
- [Schwierigkeitsgrad](difficulty_level.md) (`difficulty_level`): Zeigt eine Stufe auf einer kurzen Skala, etwa die Schwierigkeit eines Rezepts, einer Wanderung oder eines Kurses.
- [Laufender Zähler](rate_counter.md) (`rate_counter`): Ein Schätzwert, der von einem Startwert mit bekannter Rate pro Sekunde wächst, etwa der Energieverbrauch seit Jahresbeginn.
- [Wortwolke](word_cloud.md) (`word_cloud`): Zeigt Begriffe nach ihrem Gewicht vergrößert, etwa die häufigsten Wörter von Antworten, mit den Gewichten in Worten.

### Fragen, Anleitungen und Rezepte

- [Häufige Fragen](faq.md) (`faq`): Eine Liste von Fragen und Antworten, für Suchmaschinen als schema.org-FAQ-Seite ausgezeichnet.
- [Frage und Antwort](faq_item.md) (`faq_item`): Eine Frage mit ihrer Antwort in einer Liste häufiger Fragen; der Leser klappt die Antwort auf.
- [Anleitung](howto.md) (`howto`): Eine Schritt-für-Schritt-Anleitung mit Gesamtzeit, Kosten, Material und Werkzeug, als schema.org-HowTo ausgezeichnet.
- [Anleitungsschritt](howto_step.md) (`howto_step`): Ein Schritt einer Anleitung, mit optionalem Kurznamen; nummeriert in der Reihenfolge der Schritte.
- [Anleitungstipp](howto_tip.md) (`howto_tip`): Ein Tipp zu einer Anleitung, etwa eine Abkürzung oder ein Hinweis auf einen häufigen Fehler.
- [Material](howto_supply.md) (`howto_supply`): Etwas, das eine Anleitung verbraucht, etwa Farbe oder Schrauben, mit der benötigten Menge.
- [Werkzeug](howto_tool.md) (`howto_tool`): Ein Werkzeug, das eine Anleitung braucht und nicht verbraucht, etwa ein Bohrer oder eine Leiter.
- [Rezept](recipe.md) (`recipe`): Ein Rezept mit Zeiten, Portionen, Kategorie und Küche; Zutaten und Schritte stehen darin, als schema.org-Recipe ausgezeichnet.
- [Zutat](recipe_ingredient.md) (`recipe_ingredient`): Eine Zutat eines Rezepts mit ihrer Menge, etwa 200 g Mehl.
- [Nährwerte](nutrition_facts.md) (`nutrition_facts`): Die Nährwerte einer Portion: Energie, Fett, Kohlenhydrate, Zucker, Eiweiß, Ballaststoffe und Salz.
- [Frage mit Antworten](question_answer.md) (`question_answer`): Eine Frage eines Lesers mit den Antworten darauf, als schema.org-Frage-und-Antwort-Seite ausgezeichnet.
- [Antwort](qa_answer.md) (`qa_answer`): Eine Antwort auf eine Frage, mit Autor, Datum und Stimmen; eine akzeptierte Antwort ist als solche markiert.

### Veranstaltungen und Pläne

- [Veranstaltung](event.md) (`event`): Eine Veranstaltung mit Datum, Ort, Veranstalter und Status, als schema.org-Event ausgezeichnet.
- [Programm](agenda.md) (`agenda`): Das Programm einer Veranstaltung oder Sitzung, mit den Programmpunkten in zeitlicher Reihenfolge.
- [Programmpunkt](agenda_item.md) (`agenda_item`): Ein Programmpunkt mit Uhrzeit, Titel, Sprecher und Raum.

### Redaktionelle Hinweise und Faktenchecks

- [Faktencheck](claim_review.md) (`claim_review`): Prüft eine Behauptung und nennt ein Urteil wie wahr, irreführend oder falsch, als schema.org-ClaimReview ausgezeichnet.
- [Korrekturhinweis](correction_notice.md) (`correction_notice`): Nennt, dass ein Artikel korrigiert wurde, wann und was falsch war, als schema.org-Korrekturkommentar.
- [Aktualisierungshinweis](update_note.md) (`update_note`): Nennt, dass ein Artikel nach der Veröffentlichung aktualisiert wurde, wann, und was ergänzt oder geändert wurde.
- [Prüfdatum](last_reviewed.md) (`last_reviewed`): Nennt, wann der Inhalt zuletzt von einer Fachperson geprüft wurde, und von wem, etwa bei medizinischen oder rechtlichen Seiten.
- [Methodenhinweis](methodology_note.md) (`methodology_note`): Erklärt, wie Daten erhoben wurden: Methode, Zeitraum, Stichprobengröße und Fehlerspanne.
- [Liveblog](live_blog.md) (`live_blog`): Laufende Berichterstattung zu einem Ereignis mit zeitgestempelten Updates, neueste zuerst, als schema.org-LiveBlogPosting.
- [Liveblog-Update](live_blog_update.md) (`live_blog_update`): Ein zeitgestempeltes Update eines Liveblogs mit optionaler Überschrift.

### Datenveröffentlichung und Zitieren

- [Datensatz](dataset.md) (`dataset`): Beschreibt einen veröffentlichten Datensatz mit Lizenz, Abdeckung, Version und Schlagwörtern, als schema.org-Dataset.
- [Daten-Download](data_download.md) (`data_download`): Eine Datei eines Datensatzes zum Herunterladen, mit Format und Größe, als schema.org-DataDownload.
- [Datenquelle](data_source.md) (`data_source`): Nennt die Quelle der gezeigten Daten, mit Herausgeber, Adresse und Abrufdatum.
- [Dokumentinformationen](document_metadata.md) (`document_metadata`): Die Metadaten eines Dokuments: Kennung, Version, Status, Sprache, Autor und Daten.
- [Lizenzhinweis](license_info.md) (`license_info`): Nennt, unter welcher Lizenz ein Werk nachgenutzt werden darf, wer die Rechte hält, und verlinkt den Lizenztext.
- [Persistente Kennung](persistent_identifier.md) (`persistent_identifier`): Eine DOI-, ORCID-, ISBN-, ISSN-, ROR- oder Handle-Kennung im Text, mit ihrem Auflöser verlinkt, wo es einen gibt.
- [Zitiervorschlag](cite_this.md) (`cite_this`): Gibt Lesern ein fertiges Zitat der Seite im Stil APA, MLA oder Chicago, mit einer Schaltfläche zum Kopieren.

### Quellen und Glossare

- [Literaturverzeichnis](bibliography.md) (`bibliography`): Eine nummerierte Liste zitierter oder empfohlener Werke, jeder Eintrag mit Autor, Titel, Jahr und Verlag.
- [Literatureintrag](bibliography_entry.md) (`bibliography_entry`): Ein Werk in einem Literaturverzeichnis: Autor, Titel, Sammelwerk, Jahr, Verlag, Seiten, DOI und Adresse.
- [Leseliste](reading_list.md) (`reading_list`): Eine ausgewählte Liste weiterführender Lektüre mit kurzer Einführung, etwa Bücher und Artikel zu einem Thema.
- [Glossar](glossary.md) (`glossary`): Eine Liste von Begriffen mit ihren Definitionen, als schema.org-DefinedTermSet ausgezeichnet.
- [Glossareintrag](glossary_entry.md) (`glossary_entry`): Ein Begriff eines Glossars mit seiner Definition, Abkürzung und weiteren Bezeichnungen.
- [Definierter Begriff](defined_term.md) (`defined_term`): Markiert die Stelle im Text, an der ein Begriff definiert wird, auf Wunsch mit seiner Glossarseite verlinkt.

### Datum, Zeit und Verlauf

- [Zeitleiste](timeline.md) (`timeline`): Eine Folge datierter Ereignisse entlang einer Linie, etwa die Geschichte eines Unternehmens oder Projekts.
- [Zeitleisteneintrag](timeline_entry.md) (`timeline_entry`): Ein datiertes Ereignis einer Zeitleiste mit Titel; das Datum kann ein Jahr, ein Tag oder eine Spanne sein.
- [Änderungsprotokoll](changelog.md) (`changelog`): Die Versionsgeschichte eines Produkts mit dem, was jede Version ergänzt, geändert, behoben oder entfernt hat.
- [Protokolleintrag](changelog_entry.md) (`changelog_entry`): Eine Version in einem Änderungsprotokoll mit Datum und Art der Änderung; die Änderungen stehen darin.
- [Roadmap](roadmap.md) (`roadmap`): Der geplante Weg eines Produkts oder Projekts, mit Punkten als geplant, in Arbeit, erledigt oder abgesagt markiert.
- [Roadmap-Punkt](roadmap_item.md) (`roadmap_item`): Ein Punkt einer Roadmap mit Status und Zielzeitraum.
- [Countdown](countdown.md) (`countdown`): Zählt Tage, Stunden, Minuten und Sekunden bis zu einem Zeitpunkt herunter und meldet, wenn er vorbei ist.
- [Datum](formatted_date.md) (`formatted_date`): Ein Datum im Text im Format der Website-Sprache, für Suchmaschinen maschinenlesbar.
- [Relative Zeit](relative_time.md) (`relative_time`): Ein Zeitpunkt im Text, der für den Leser als "vor 3 Tagen" oder "in 2 Stunden" erscheint, mit der genauen Zeit dahinter.
- [Ortszeit](local_time.md) (`local_time`): Datum und Uhrzeit im Text, in UTC angegeben und in der Zeitzone jedes Lesers gezeigt.
- [Zeitraum](date_range.md) (`date_range`): Eine Spanne im Text von einem Anfangs- zu einem Enddatum, kompakt geschrieben und maschinenlesbar.
- [Dauer](duration.md) (`duration`): Eine Zeitdauer im Text wie 1 Std. 30 Min., maschinenlesbar als ISO-8601-Dauer.
- [Weltuhr](world_clock.md) (`world_clock`): Zeigt die aktuelle Uhrzeit an mehreren Orten zugleich, etwa an den Standorten eines Unternehmens.
- [Monatskalender](date_calendar.md) (`date_calendar`): Ein Kalender eines Monats mit markierten Tagen, etwa Öffnungstagen, Fristen oder Ferien.
- [Vergangene Zeit](elapsed_time.md) (`elapsed_time`): Zeigt, wie lange etwas her ist, in Jahren oder Tagen, etwa das Alter eines Unternehmens oder eine Serie.
- [Fristhinweis](deadline_notice.md) (`deadline_notice`): Nennt eine Frist und ob sie offen ist, bald endet oder abgelaufen ist, etwa für Bewerbungen oder Stellungnahmen.
- [Sendeplan](broadcast_schedule.md) (`broadcast_schedule`): Das Programm eines Fernseh- oder Radiosenders oder Livestreams für einen Tag, mit den Sendungen in zeitlicher Reihenfolge.
- [Sendung](broadcast_item.md) (`broadcast_item`): Eine Sendung in einem Sendeplan mit Beginn, Titel, Folge und ob sie live ist.

### Maße, Wissenschaft und Statistik

- [Größe mit Einheit](quantity.md) (`quantity`): Ein Wert mit Einheit im Text, etwa 42 km oder 3,5 kg, maschinenlesbar als schema.org-Wert mit Einheit.
