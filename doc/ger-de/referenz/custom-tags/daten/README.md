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

## Die Tags (250)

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
- [Kreuztabelle](pivot_summary.md) (`pivot_summary`): Eine Kreuztabelle von Werten nach zwei Merkmalen mit Zeilen- und Spaltensummen, etwa Umsatz nach Region und Quartal.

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
- [Wachstumsrate](growth_rate.md) (`growth_rate`): Berechnet die Veränderung zwischen zwei Werten: absolut, in Prozent und über mehrere Jahre die durchschnittliche jährliche Wachstumsrate.
- [Verfügbarkeitsübersicht](uptime_summary.md) (`uptime_summary`): Die Verfügbarkeit von Diensten über einen Zeitraum in Prozent mit der zulässigen Ausfallzeit, verglichen mit einem Ziel.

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
- [Veranstaltungsreihe](event_series.md) (`event_series`): Eine wiederkehrende Veranstaltungsreihe mit Rhythmus, Zeitraum und Ort; einzelne Termine können darin stehen, als schema.org-EventSeries.
- [Veranstaltungsort](venue_info.md) (`venue_info`): Die Eckdaten eines Veranstaltungsorts: Adresse, Kapazität, Räume, Parken, Anreise mit öffentlichen Verkehrsmitteln und Barrierefreiheit, als schema.org-EventVenue.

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
- [Schätzung](estimate.md) (`estimate`): Ein geschätzter Wert im Text mit Spanne oder Fehler, etwa 1,2 Millionen (1,0 bis 1,4) oder 42 ± 3.
- [Prüfsumme](checksum.md) (`checksum`): Die Prüfsumme eines Downloads, etwa SHA-256, vollständig gezeigt, mit einer Schaltfläche zum Kopieren.
- [Fahrzeugdaten](vehicle_specs.md) (`vehicle_specs`): Die Daten eines Fahrzeugs: Hersteller, Modell, Baujahr, Antrieb, Leistung, Verbrauch, Reichweite und Sitzplätze, als schema.org-Vehicle.
- [Länderdaten](country_facts.md) (`country_facts`): Die Eckdaten eines Landes: Hauptstadt, Einwohner, Fläche, Sprachen, Währung, Vorwahl und Zeitzone, als schema.org-Country.
- [Sprachdaten](language_info.md) (`language_info`): Die Eckdaten einer Sprache: Sprachfamilie, Sprecher, Schrift, Verbreitung und ISO-Code, als schema.org-Language.
- [Gebäudedaten](building_info.md) (`building_info`): Die Eckdaten eines Gebäudes: Architekt, Bauzeit, Höhe, Geschosse, Stil und Nutzung, und ob es denkmalgeschützt ist.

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
- [Alter](age.md) (`age`): Ein Alter in Jahren im Text, aus einem Geburts- oder Gründungsdatum berechnet und daher beim Erzeugen der Seite immer aktuell.
- [Feiertage](public_holidays.md) (`public_holidays`): Eine Liste der Feiertage mit Datum und den Regionen, in denen sie gelten.
- [Saisonkalender](seasonal_calendar.md) (`seasonal_calendar`): In welchen Monaten etwas Saison hat, etwa Obst und Gemüse oder Vogelzug, als Tabelle der zwölf Monate.

### Maße, Wissenschaft und Statistik

- [Größe mit Einheit](quantity.md) (`quantity`): Ein Wert mit Einheit im Text, etwa 42 km oder 3,5 kg, maschinenlesbar als schema.org-Wert mit Einheit.
- [Einheitenumrechnung](unit_conversion.md) (`unit_conversion`): Ein Wert im Text mit seiner Umrechnung in eine andere Einheit, etwa 10 km (6,2 mi) oder 20 °C (68 °F), auf dem Server berechnet.
- [Koordinaten](geo_coordinates.md) (`geo_coordinates`): Breite und Länge im Text in Grad, Minuten und Sekunden, mit einer Karte verlinkt, als schema.org-Koordinaten ausgezeichnet.
- [Chemische Formel](chemical_formula.md) (`chemical_formula`): Eine chemische Formel im Text wie H2O oder CO2, Ziffern tiefgestellt und Ladungen hochgestellt.
- [Wetterbericht](weather_report.md) (`weather_report`): Das aktuelle Wetter an einem Ort: Lage, Temperatur, Wind, Luftfeuchte und Niederschlag zu einem Beobachtungszeitpunkt.
- [Emissionsbilanz](emissions_summary.md) (`emissions_summary`): Die Treibhausgasemissionen einer Organisation oder eines Produkts nach Scope, mit Summe und Jahr.
- [Finanzkennzahlen](financial_summary.md) (`financial_summary`): Die wichtigsten Finanzkennzahlen eines Zeitraums: Umsatz, operatives Ergebnis, Jahresüberschuss, Cashflow und die Veränderung zum Vorjahr.
- [Kursangabe](stock_quote.md) (`stock_quote`): Der Kurs einer Aktie oder eines Index zu einem Zeitpunkt mit seiner Veränderung, von Hand aus einer Quelle übernommen, etwa in einer Investorenmeldung.
- [Umfrageergebnis](survey_results.md) (`survey_results`): Die Antworten auf eine Umfragefrage als Balken mit ihrem Anteil, der Zahl der Befragten und der gestellten Frage.
- [Abstimmungsergebnis](vote_results.md) (`vote_results`): Das Ergebnis einer Abstimmung oder Wahl: Stimmen je Option oder Kandidat, ihr Anteil, die Beteiligung und ob eine Mehrheit erreicht wurde.
- [Statistische Angabe](statistical_observation.md) (`statistical_observation`): Eine amtliche statistische Zahl mit dem Gemessenen, Ort, Zeitpunkt und Quelle, als schema.org-Observation ausgezeichnet.
- [Energielabel](energy_label.md) (`energy_label`): Die EU-Energieeffizienzklasse eines Produkts von A bis G mit dem Jahresverbrauch, die Klasse im Text neben der farbigen Skala.
- [Chemisches Element](periodic_element.md) (`periodic_element`): Die Daten eines chemischen Elements: Symbol, Ordnungszahl, Atommasse, Gruppe, Periode, Kategorie und Aggregatzustand.
- [Himmelskörper](celestial_body.md) (`celestial_body`): Die Daten eines Planeten, Mondes, Sterns oder anderen Körpers: Art, Masse, Radius, Entfernung, Umlaufzeit und Entdeckung.
- [Signifikanztest](significance_test.md) (`significance_test`): Das Ergebnis eines statistischen Tests: Verfahren, Teststatistik, Freiheitsgrade, p-Wert, Effektstärke und ob er auf dem gewählten Niveau signifikant ist.
- [Wettervorhersage](weather_forecast.md) (`weather_forecast`): Eine Vorhersage für die nächsten Tage mit Wetterlage, Höchst- und Tiefsttemperatur und Regenwahrscheinlichkeit, von Hand oder aus einer Quelle.
- [Klimatabelle](climate_table.md) (`climate_table`): Das Klima eines Ortes Monat für Monat: mittlere Höchst- und Tiefsttemperatur, Niederschlag und Sonnenstunden.
- [Gezeitentabelle](tide_table.md) (`tide_table`): Hoch- und Niedrigwasserzeiten und -höhen an einem Ort für einen oder mehrere Tage.

### Inhalte der Website

- [Inhaltsliste](content_list.md) (`content_list`): Listet die Inhalte unter einem Ordner, neueste zuerst, nach Inhaltsklasse gefiltert.
- [Neueste Inhalte](latest_content.md) (`latest_content`): Listet die neuesten Inhalte irgendwo unter einem Ordner und seinen Unterordnern, etwa die letzten Neuigkeiten einer Website.
- [Kürzlich aktualisiert](recently_updated.md) (`recently_updated`): Listet die zuletzt geänderten Inhalte unter einem Ordner, mit dem Datum der Änderung.
- [Verwandte Inhalte](related_content.md) (`related_content`): Listet die Inhalte, auf die ein Objekt über seine Beziehungen verweist, etwa vom Redakteur gewählte weiterführende Artikel.
- [Verlinkt von](reverse_related.md) (`reverse_related`): Listet die Inhalte, die auf ein Objekt verweisen, etwa jeden Artikel, der eine Produktseite erwähnt.
- [Beliebte Inhalte](popular_content.md) (`popular_content`): Listet die meistgesehenen Inhalte eines Bereichs der Website, nach dem Seitenaufrufzähler.
- [Bereichssuche](content_search.md) (`content_search`): Ein Suchfeld, das nur einen Bereich der Website durchsucht, etwa die Hilfeseiten oder einen Produktkatalog.
- [Schlagwortverzeichnis](keyword_list.md) (`keyword_list`): Listet die in Inhalten verwendeten Schlagwörter aus dem Schlagwortfeld, jedes mit den Inhalten verlinkt, die es tragen.
- [Inhaltsbaum](content_tree.md) (`content_tree`): Zeigt die Ordner und Seiten unter einem Knoten als verschachtelte Liste über einige Ebenen, etwa eine Sitemap eines Bereichs.
- [Archiv nach Monat](content_archive.md) (`content_archive`): Listet die Inhalte unter einem Ordner nach Erscheinungsmonat gruppiert, etwa ein Blogarchiv.
- [Inhaltsfeld](content_field.md) (`content_field`): Zeigt ein Feld eines anderen Inhaltsobjekts, etwa den Preis eines Produkts oder die Öffnungszeiten eines Büros, damit er an einer Stelle gepflegt wird.
- [Autorenkasten](author_box.md) (`author_box`): Zeigt den Autor einer Seite mit Name, Bild und Kurzbiografie aus dem Benutzerkonto und verlinkt seine weiteren Artikel.
- [Zuletzt aktualisiert](last_updated.md) (`last_updated`): Nennt, wann eine Seite oder ein anderes Inhaltsobjekt zuletzt geändert wurde, aus dem Inhalt selbst gelesen und daher nie veraltet.
- [Verfügbare Übersetzungen](available_translations.md) (`available_translations`): Listet die Sprachen, in denen eine Seite vorliegt, jede mit der Übersetzung verlinkt.
- [Inhaltsanzahl](content_count.md) (`content_count`): Eine Zahl im Text: die Anzahl der Inhaltsobjekte unter einem Ordner, etwa die Zahl der Rezepte oder offenen Stellen.
- [Inhaltsstatistik](content_statistics.md) (`content_statistics`): Eine Tabelle, wie viele Inhaltsobjekte jeder Klasse unter einem Ordner liegen, etwa Artikel, Bilder und Dateien.
- [Mitgliederliste](member_list.md) (`member_list`): Listet die Mitglieder einer Benutzergruppe namentlich, etwa die Redaktion oder einen Vereinsvorstand.
- [Veranstaltungsliste](event_list.md) (`event_list`): Listet die Veranstaltungen unter einem Ordner, etwa die Termine eines Kalenders, neueste zuerst.
- [Register von A bis Z](a_to_z_index.md) (`a_to_z_index`): Listet die Inhalte unter einem Ordner alphabetisch unter ihrem Anfangsbuchstaben, etwa ein Lexikon oder ein Mitarbeiterverzeichnis.
- [Kommentarliste](comment_list.md) (`comment_list`): Listet die Kommentare unter einer Seite, älteste zuerst, mit Autor und Datum.
- [Inhalte einer Klasse](content_by_class.md) (`content_by_class`): Listet jedes Inhaltsobjekt einer Klasse irgendwo unter einem Knoten, etwa alle Produkte oder alle Standorte, nach Name.

### Externe Daten

- [Feed-Liste](feed_list.md) (`feed_list`): Listet die neuesten Einträge eines externen RSS- oder Atom-Feeds, auf dem Server von einem erlaubten Host gelesen und zwischengespeichert.
- [Externe Datenliste](data_list.md) (`data_list`): Listet Datensätze einer externen JSON- oder CSV-Quelle als Liste aus Beschriftung und Wert, auf dem Server von einem erlaubten Host gelesen.
- [Dienststatus](service_status.md) (`service_status`): Zeigt, ob Dienste in Betrieb, eingeschränkt, ausgefallen oder in Wartung sind, von Hand eingetragen oder aus einer externen Statusquelle gelesen.
- [Externer Datensatz](remote_record.md) (`remote_record`): Zeigt die Felder eines Datensatzes aus einer externen JSON-Quelle, etwa die Angaben eines öffentlichen Registereintrags.

### Bildung

- [Kurs](course.md) (`course`): Ein Kurs mit Anbieter, Kursnummer, Niveau, Dauer, Sprache und Preis, als schema.org-Course ausgezeichnet.
- [Lehrplan](syllabus.md) (`syllabus`): Die Einheiten eines Kurses in ihrer Reihenfolge, jede mit Themen und der Woche oder Sitzung, in der sie behandelt wird.
- [Unterrichtsentwurf](lesson_plan.md) (`lesson_plan`): Der Plan einer Unterrichtsstunde: Fach, Klassenstufe, Dauer, Ziele, Material und der Verlauf darin.
- [Lernziel](learning_objective.md) (`learning_objective`): Etwas, das Lernende nach einer Einheit können, mit einem Handlungsverb und auf Wunsch der Stufe der Bloomschen Taxonomie.
- [Studiengang](study_program.md) (`study_program`): Ein Studiengang mit Abschluss, Dauer, Leistungspunkten, Sprache, Beginn und Zulassung, als schema.org-EducationalOccupationalProgram.
- [Nachweis](credential_info.md) (`credential_info`): Ein Abschluss, Zertifikat oder Abzeichen einer Person, mit Aussteller, Datum und einer Adresse zur Prüfung.
- [Vokabelliste](vocabulary_list.md) (`vocabulary_list`): Wörter in einer Sprache mit Übersetzung und optionalem Beispiel, etwa für eine Sprachlektion.
- [Notenskala](grade_scale.md) (`grade_scale`): Eine Notenskala mit den Noten, ihren Bezeichnungen und den jeweils nötigen Punkten oder Prozenten.
- [Bewertungsraster](rubric.md) (`rubric`): Ein Bewertungsraster: Kriterien in Zeilen, Stufen in Spalten und die Beschreibung jeder Stufe in den Zellen.
- [Konjugationstabelle](conjugation_table.md) (`conjugation_table`): Die Formen eines Verbs nach Person in einer oder mehreren Zeiten, etwa für einen Sprachkurs.

### Personen, Organisationen und Arbeit

- [Stellenanzeige](job_posting.md) (`job_posting`): Ein Stellenangebot mit Arbeitgeber, Ort, Art der Anstellung, Gehaltsspanne und Bewerbungsschluss, als schema.org-JobPosting.
- [Berufsprofil](occupation_profile.md) (`occupation_profile`): Beschreibt einen Beruf: Aufgaben, Qualifikationen, übliches Gehalt und Aussichten, als schema.org-Occupation ausgezeichnet.
- [Organisationsprofil](organization_profile.md) (`organization_profile`): Die Eckdaten einer Organisation: Firmenname, Gründungsjahr, Sitz, Größe, Branche und Registereintrag, als schema.org-Organization ausgezeichnet.
- [Teamübersicht](team_roster.md) (`team_roster`): Die Mitglieder eines Teams mit ihren Rollen, jedes als Karte mit Name, Rolle und Kontakt.
- [Teammitglied](team_member.md) (`team_member`): Ein Mitglied einer Teamübersicht mit Name, Rolle, Abteilung und Kontaktadresse.
- [Auszeichnungen](award_list.md) (`award_list`): Die Auszeichnungen einer Person, Organisation oder eines Werks, jede mit Jahr und verleihender Stelle.
- [Auszeichnung](award_entry.md) (`award_entry`): Eine Auszeichnung mit Jahr, Kategorie und verleihender Stelle.
- [Förderung](grant_info.md) (`grant_info`): Nennt die Förderung eines Projekts: Förderer, Programm, Förderkennzeichen, Betrag und Laufzeit, als schema.org-Grant ausgezeichnet.
- [Forschungsprojekt](research_project.md) (`research_project`): Ein Forschungsprojekt mit Leitung, Partnern, Laufzeit, Status und Förderung, als schema.org-ResearchProject ausgezeichnet.

### Bücher, Film, Musik und Kultur

- [Buch](book.md) (`book`): Ein Buch mit Autor, Verlag, Jahr, ISBN, Seitenzahl und Auflage, als schema.org-Book ausgezeichnet.
- [Film](movie.md) (`movie`): Ein Film mit Regie, Jahr, Laufzeit, Besetzung, Land und Altersfreigabe, als schema.org-Movie ausgezeichnet.
- [Fernsehserie](tv_series.md) (`tv_series`): Eine Fernsehserie mit Sender, Jahren, Staffeln und Folgen, als schema.org-TVSeries ausgezeichnet.
- [Fernsehfolge](tv_episode.md) (`tv_episode`): Eine Folge einer Fernsehserie mit Staffel, Nummer, Sendedatum und Regie, als schema.org-TVEpisode ausgezeichnet.
- [Musikalbum](music_album.md) (`music_album`): Ein Musikalbum mit Künstler, Label, Erscheinungsjahr, Titelzahl und Spielzeit, als schema.org-MusicAlbum ausgezeichnet.
- [Musiktitel](music_track.md) (`music_track`): Ein Titel eines Albums oder einer Playlist mit Nummer, Künstler und Länge.
- [Playlist](music_playlist.md) (`music_playlist`): Eine Liste von Musiktiteln in ihrer Reihenfolge, etwa eine Radiosendung oder ein Set, als schema.org-MusicPlaylist ausgezeichnet.
- [Videospiel](video_game.md) (`video_game`): Ein Videospiel mit Entwickler, Publisher, Plattformen, Jahr und Altersfreigabe, als schema.org-VideoGame ausgezeichnet.
- [Brettspiel](board_game.md) (`board_game`): Ein Brett- oder Kartenspiel mit Spielerzahl, Spieldauer, Alter, Autor und Verlag.
- [Kunstwerk](artwork_info.md) (`artwork_info`): Die Beschriftung eines Kunstwerks: Künstler, Jahr, Technik, Maße, Sammlung und Inventarnummer, als schema.org-VisualArtwork.
- [Reihe](series_info.md) (`series_info`): Beschreibt eine Reihe von Büchern, Filmen oder Veranstaltungen: Zahl der Teile, Jahre und Reihenfolge.
- [Ausgabe](publication_issue.md) (`publication_issue`): Eine Ausgabe einer Zeitschrift mit Jahrgang, Nummer, Datum und Seitenzahl, als schema.org-PublicationIssue ausgezeichnet.
- [Archivale](archive_record.md) (`archive_record`): Eine Archivale mit Signatur, Laufzeit, Umfang, Provenienz und Zugangsbedingungen, nach ISAD(G).
- [Besetzung](cast_list.md) (`cast_list`): Besetzung und Team einer Produktion: Rolle oder Funktion und Person, etwa für ein Theaterstück, einen Film oder ein Konzert.

### Software und Betrieb

- [Anwendung](software_application.md) (`software_application`): Eine Anwendung mit Kategorie, Betriebssystemen, Version, Lizenz und Preis, als schema.org-SoftwareApplication ausgezeichnet.
- [Softwareversion](software_release.md) (`software_release`): Eine Version einer Software mit Versionsnummer, Datum, Stabilität und Download, mit den Hinweisen darin.
- [Systemanforderungen](system_requirements.md) (`system_requirements`): Die minimalen und empfohlenen Anforderungen einer Software: System, Prozessor, Arbeitsspeicher, Speicherplatz und mehr.
- [API-Endpunkt](api_endpoint.md) (`api_endpoint`): Dokumentiert einen Endpunkt einer Web-API: Methode, Pfad, Authentifizierung, Parameter und eine Beispielantwort.
- [Tastenkürzel](shortcut_list.md) (`shortcut_list`): Eine Tabelle von Tastenkürzeln mit Tasten und Wirkung, auf Wunsch mit eigenen Tasten für macOS.
- [Fehlercodes](error_codes.md) (`error_codes`): Eine Referenztabelle von Fehlercodes mit Bedeutung und Abhilfe, etwa für eine API oder ein Gerät.
- [Abhängigkeiten](dependency_list.md) (`dependency_list`): Eine Tabelle der Pakete, von denen eine Software abhängt, mit Versionsbedingung, Lizenz und Zweck.
- [Konfigurationsreferenz](config_reference.md) (`config_reference`): Eine Referenztabelle von Konfigurationseinstellungen mit Typ, Standardwert und Beschreibung.
- [Dateibaum](file_tree.md) (`file_tree`): Eine Verzeichnisstruktur als verschachtelte Liste, etwa der Aufbau einer Erweiterung oder eines Projekts, mit optionalen Kommentaren.

### Sport

- [Sportmannschaft](sports_team.md) (`sports_team`): Eine Mannschaft mit Sportart, Liga, Spielstätte, Trainer und Gründungsjahr, als schema.org-SportsTeam ausgezeichnet.
- [Spielergebnis](match_result.md) (`match_result`): Das Ergebnis eines Spiels: beide Mannschaften, Spielstand, Datum, Ort und Wettbewerb, als schema.org-SportsEvent ausgezeichnet.
- [Spielplan](fixture_list.md) (`fixture_list`): Die kommenden Spiele einer Mannschaft oder eines Wettbewerbs mit Datum, Uhrzeit, Gegner und Ort.
- [Sportlerprofil](athlete_profile.md) (`athlete_profile`): Die Eckdaten eines Sportlers: Sportart, Verein, Position, Nationalität, Größe und größte Erfolge.
- [Rennergebnis](race_results.md) (`race_results`): Die Zieleinlaufliste eines Rennens mit Zeiten, Abständen und Punkten, etwa eines Marathons oder Autorennens.
- [Tempo](pace.md) (`pace`): Berechnet Tempo und Geschwindigkeit aus Strecke und Zeit, etwa 5:15 min/km und 11,4 km/h für 10 km in 52:30.
- [Aufstellung](match_lineup.md) (`match_lineup`): Die Aufstellung einer Mannschaft für ein Spiel: Rückennummer, Spieler und Position, die Auswechselspieler danach.
- [Medaillenspiegel](medal_table.md) (`medal_table`): Gold-, Silber- und Bronzemedaillen je Land oder Team mit Summe, in der angegebenen Reihenfolge.
- [Rekorde](record_list.md) (`record_list`): Eine Liste von Rekorden mit Inhaber, Leistung, Datum und Ort, etwa Vereins- oder Weltrekorde.

### Gesundheit und Lebenswissenschaften

- [Erkrankung](medical_condition.md) (`medical_condition`): Beschreibt eine Erkrankung: weitere Namen, Symptome, Ursachen, Risikofaktoren, Diagnose und Behandlung, als schema.org-MedicalCondition.
- [Arzneimittel](drug_info.md) (`drug_info`): Die Eckdaten eines Arzneimittels: Wirkstoff, Darreichungsform, Stärke, Verschreibungspflicht und Hersteller, als schema.org-Drug.
- [Trainingsplan](exercise_plan.md) (`exercise_plan`): Ein Trainingsplan mit Ziel, Niveau und Häufigkeit; die Übungen stehen darin.
- [Übung](workout_set.md) (`workout_set`): Eine Übung eines Trainingsplans mit Sätzen, Wiederholungen, Gewicht und Pause.
- [Ernährungsplan](diet_plan.md) (`diet_plan`): Ein Ernährungsplan mit Zweck, täglicher Energiemenge und Dauer; Mahlzeiten oder Regeln stehen darin.
- [Klinische Studie](clinical_trial.md) (`clinical_trial`): Eine klinische Studie mit Registernummer, Phase, Erkrankung, Status, Sponsor und Teilnehmerzahl, als schema.org-MedicalTrial.
- [Artensteckbrief](species_profile.md) (`species_profile`): Der Steckbrief einer Art: wissenschaftlicher Name, Familie, Verbreitung, Lebensraum, Größe und Gefährdungsstatus.
- [Chemischer Stoff](chemical_substance.md) (`chemical_substance`): Die Eckdaten eines Stoffes: Formel, CAS-Nummer, molare Masse, Schmelz- und Siedepunkt, Dichte und Gefahren.
- [Gen](gene_info.md) (`gene_info`): Die Eckdaten eines Gens: Symbol, voller Name, Organismus, Lage auf dem Chromosom und das codierte Protein, als schema.org-Gene.
- [Referenzbereich](reference_range.md) (`reference_range`): Eine Tabelle von Labor- oder Messwerten mit ihren Normalbereichen, etwa Blutwerte, Werte außerhalb markiert.
- [Allergenkennzeichnung](allergen_info.md) (`allergen_info`): Kennzeichnet, welche der 14 Hauptallergene ein Gericht oder Produkt enthält oder enthalten kann, im Text und nicht nur mit Symbolen.
- [Einnahmeplan](dosage_schedule.md) (`dosage_schedule`): Wann welches Arzneimittel eingenommen wird: morgens, mittags, abends und zur Nacht, mit Hinweisen, etwa aus einem Medikationsplan.
- [Trainingsprotokoll](workout_log.md) (`workout_log`): Ein Protokoll von Trainingseinheiten mit Datum, Aktivität, Dauer, Strecke und Anstrengung, mit den Summen darunter.

### Öffentlicher Sektor und Recht

- [Verwaltungsleistung](government_service.md) (`government_service`): Eine Verwaltungsleistung mit zuständiger Stelle, Berechtigten, Gebühren, Bearbeitungszeit und benötigten Unterlagen, als schema.org-GovernmentService.
- [Rechtsnorm](legislation_reference.md) (`legislation_reference`): Ein Verweis im Text auf ein Gesetz oder eine Verordnung und deren Abschnitt, etwa § 5 TMG oder Art. 6 DSGVO, mit dem amtlichen Text verlinkt.
- [Amtliche Bekanntmachung](public_notice.md) (`public_notice`): Eine amtliche Bekanntmachung mit erlassender Behörde, Aktenzeichen, Veröffentlichungsdatum und Aushangfrist.
- [Kandidat](election_candidate.md) (`election_candidate`): Ein Kandidat einer Wahl mit Partei, Wahlkreis, Listenplatz, Beruf und Alter.
- [Norm](standard_reference.md) (`standard_reference`): Ein Verweis im Text auf eine technische Norm wie ISO 9001:2015 oder EN 301 549, mit Titel und Status.
- [Patent](patent_info.md) (`patent_info`): Ein Patent mit Nummer, Titel, Erfindern, Inhaber, Anmelde- und Erteilungsdatum und Status.
- [Angaben zur Barrierefreiheit](accessibility_facts.md) (`accessibility_facts`): Nennt die Barrierefreiheit eines Ortes oder einer Veranstaltung, etwa stufenlosen Zugang, barrierefreie Toiletten, Induktionsschleifen und Gebärdensprache.
- [Produktrückruf](recall_notice.md) (`recall_notice`): Ein Produktrückruf mit Produkt, Chargennummern, Verkaufszeitraum, Gefahr und dem, was Kunden tun sollen.
- [Störungsmeldung](incident_report.md) (`incident_report`): Ein Bericht über eine Störung: was betroffen war, Beginn und Ende, Auswirkung, Ursache und ergriffene Maßnahmen.
- [Wartungsfenster](maintenance_window.md) (`maintenance_window`): Kündigt eine geplante Wartung an: betroffene Dienste, Beginn und Ende und die erwartete Auswirkung.
- [Notrufnummern](emergency_numbers.md) (`emergency_numbers`): Notruf- und Hilfenummern mit ihrem Zweck, jede Nummer ein Link, der sie auf einem Telefon anruft.
- [Ausschreibung](tender_notice.md) (`tender_notice`): Eine öffentliche Ausschreibung mit Vergabestelle, Aktenzeichen, Verfahren, geschätztem Auftragswert, Frist und Bezugsquelle der Unterlagen.
- [Amtsinhaber](office_holder.md) (`office_holder`): Eine Person in einem öffentlichen Amt mit Amt, Amtszeit, Partei sowie Vorgänger und Nachfolger.

### Reisen, Orte und Wetter

- [Sehenswürdigkeit](tourist_attraction.md) (`tourist_attraction`): Ein Ausflugsziel mit Adresse, Öffnungszeiten, Eintritt, Barrierefreiheit und Website, als schema.org-TouristAttraction ausgezeichnet.
- [Reiseverlauf](travel_itinerary.md) (`travel_itinerary`): Der Verlauf einer Reise Tag für Tag, jede Station mit Ort, Zeit und Programm.
- [Reisestation](itinerary_stop.md) (`itinerary_stop`): Eine Station oder ein Tag eines Reiseverlaufs mit Tag, Ort, Übernachtung und Strecke.
- [Flug](flight_info.md) (`flight_info`): Ein Flug mit Flugnummer, Fluggesellschaft, Abflug- und Zielflughafen, Zeiten und Terminal.
- [Verbindung](transit_connection.md) (`transit_connection`): Eine Verbindung im öffentlichen Verkehr mit ihren Abschnitten: Linien, Abfahrts- und Ankunftszeiten und Umstiegen.
- [Wanderweg](trail_info.md) (`trail_info`): Eine Wander- oder Radroute mit Länge, Anstieg, Dauer, Schwierigkeit, Start und Ziel.
- [Entfernungstabelle](distance_table.md) (`distance_table`): Eine Tabelle der Entfernungen zwischen Orten, jeder Ort Zeile und Spalte, etwa Straßenentfernungen zwischen Städten.

### Planung und Entscheidungen

- [Ziel](objective.md) (`objective`): Ein Ziel mit Verantwortlichem und Zeitraum; seine Schlüsselergebnisse stehen darin, mit ihrem Fortschritt.
- [Schlüsselergebnis](key_result.md) (`key_result`): Ein messbares Schlüsselergebnis eines Ziels mit Anfangs-, Ist- und Zielwert und dem Fortschritt dazwischen.
- [Risikoregister](risk_matrix.md) (`risk_matrix`): Ein Register von Risiken mit Eintrittswahrscheinlichkeit und Auswirkung von 1 bis 5, ihrer Punktzahl und der geplanten Maßnahme; hohe Werte sind im Text markiert.
- [SWOT-Analyse](swot_analysis.md) (`swot_analysis`): Stärken, Schwächen, Chancen und Risiken in vier beschrifteten Feldern, als Liste auf schmalen Bildschirmen und im Druck.
- [RACI-Matrix](raci_matrix.md) (`raci_matrix`): Wer für jede Aufgabe verantwortlich, rechenschaftspflichtig, zu konsultieren und zu informieren ist, mit für Screenreader erklärten Buchstaben.
- [Entscheidungsprotokoll](decision_record.md) (`decision_record`): Hält eine Entscheidung fest: Status, Datum, Entscheider, Kontext, betrachtete Optionen und Folgen darin.
- [Sitzungsprotokoll](meeting_minutes.md) (`meeting_minutes`): Das Protokoll einer Sitzung: Datum, Ort, Leitung, Anwesende und Entschuldigte; Tagesordnungspunkte, Beschlüsse und Aufgaben stehen darin.
- [Aufgabe](action_item.md) (`action_item`): Eine in einer Sitzung oder einem Plan vereinbarte Aufgabe mit Verantwortlichem, Fälligkeit und Status.
- [Kostenaufstellung](cost_breakdown.md) (`cost_breakdown`): Wie sich ein Gesamtbetrag aus seinen Posten zusammensetzt, mit Anteil und Summe, etwa die Kosten eines Projekts.
- [Soll-Ist-Vergleich](budget_vs_actual.md) (`budget_vs_actual`): Geplante gegen tatsächliche Beträge je Posten mit Abweichung, Überschreitungen im Text markiert.
