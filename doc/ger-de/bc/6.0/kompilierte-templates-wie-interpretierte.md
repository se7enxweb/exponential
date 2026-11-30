# Kompilierte Templates geben dasselbe aus wie interpretierte: was Sie beim Aktualisieren prüfen

Templates laufen interpretiert oder kompiliert (`[TemplateSettings] TemplateCompile`). Beide Modi sollen dieselbe
Ausgabe liefern; an einigen Stellen tat der kompilierte Code das nicht. Jeder Abschnitt unten nennt eine Stelle, die
jetzt dem Interpreter folgt, wer es bemerken kann und was zu prüfen ist.

## `{default}` und `{let}` behalten eine als null übergebene Variable

**Was sich geändert hat.** Eine Variable, die mit dem Wert `null` existiert, gilt in kompilierten Templates als
vorhanden, wie es in interpretierten schon immer der Fall war. `{default}` ersetzt sie nicht mehr durch seinen
Ersatzwert und entfernt sie am End-Tag nicht mehr; `{let}` überschreibt sie nicht (der Interpreter schreibt dazu
zusätzlich eine Warnung, dass die Variable schon existiert; der kompilierte Code nicht). Eine Variable, die nicht
existiert, wird weiterhin definiert und am End-Tag entfernt. Dasselbe gilt für `{include}` und `{tool_bar}`: Eine
Variable des Aufrufers, die null enthält und von einem Parameter des Includes überschrieben wird, bekommt danach
wieder null, wo der kompilierte Code sie entfernte.

**Wer betroffen ist.** Templates, die sich bei aktivierter Kompilierung darauf verlassen, dass
`{default var=ersatz}` den Ersatzwert liefert, wenn der Aufrufer ausdrücklich `null` übergibt. Sie sahen bisher den
Ersatzwert; jetzt sehen sie `null`, was dasselbe Template ohne Kompilierung zeigte.

**Was zu tun ist.** Prüfen Sie auf null, wo der Ersatzwert gewünscht ist, zum Beispiel mit
`{if is_null( $var )}…{/if}` oder `$var|choose( … )`. Ohne Kompilierung ist nichts zu ändern.

## Kompiliertes `fetch_alias` mit einer Parametervariablen wendet die Konstanten des Alias an

**Was sich geändert hat.** `{fetch_alias( 'alias', $params )}` mit dem ganzen Parameter-Hash in einer Variablen
übergibt jetzt auch in kompilierten Templates die `Constant[]`-Werte aus `fetchalias.ini`, wie interpretierte
Templates es schon immer taten. Ein in `$params` vorhandener Schlüssel entscheidet (ein Wert null ergibt den
Standardwert des Parameters); ein fehlender Schlüssel nimmt die Konstante. Bisher überging der kompilierte Code die
Konstanten und nahm den Standardwert des Parameters.

**Wer betroffen ist.** Templates, die einen Alias so aufrufen und sich auf das kompilierte Ergebnis verlassen haben,
zum Beispiel auf eine Klassenfilter-Konstante, die stillschweigend nicht angewendet wurde, sodass der Fetch mehr
Objekte lieferte als dasselbe Template ohne Kompilierung.

**Was zu tun ist.** Prüfen Sie die Seiten, die über solche Aliase lesen: Das Ergebnis entspricht jetzt dem
interpretierten. Um einen Wert zu behalten, den der Alias als Konstante festlegt, geben Sie den Schlüssel ausdrücklich
in `$params` an. Ohne Kompilierung ist nichts zu ändern.

Dieselben Regeln gelten jetzt, wenn die Parameter im Template stehen (`hash( ... )`): Eine Konstante wird unter dem
eigenen Parameternamen der Funktion gesucht, auch für einen Parameter, den der Alias mit `Parameter[]` umbenennt; sie
gilt vor einem Wert unter dem umbenannten Namen, und nur ein Wert unter dem eigenen Namen der Funktion überschreibt
sie. Eine Konstante, die eine leere Liste nennt (`Constant[class_filter_array]=`), gilt als keine Konstante, sodass
der Standardwert des Parameters gilt, wie in interpretierten Templates.

## Ein kompiliertes Include übersteht das Leeren des Template-Caches

**Was sich geändert hat.** Ein kompiliertes Template, das ein anderes Template über eine feste URI einbindet
(`{include uri="design:…"}`), gibt das eingebundene Template jetzt auch dann aus, wenn dessen kompilierte Datei
verschwindet, während die Seite erzeugt wird, zum Beispiel weil der Template-Cache genau dann geleert wird. Der
erzeugte Code prüft das Ergebnis des `include` und gibt das Template, wenn die Datei nicht geöffnet werden konnte, über
`eZTemplate::processURI()` aus, das es erneut kompiliert. Bisher gab das Include nichts aus, und der Seite fehlte
dieser Teil. PHP meldet das fehlgeschlagene Include selbst weiterhin als Warnung; das Include eines Objekt-Forwarders
behält seine einfache Form.

**Wer betroffen ist.** Sites, die den Template-Cache leeren, während sie Anfragen beantworten. Sie sehen keine Seiten
mit fehlendem Teil mehr, und die Warnung des fehlgeschlagenen Includes ist die einzige verbleibende Meldung.

**Was zu tun ist.** Nichts. Wenn Sie beim Leeren der Caches das PHP- oder Debug-Log beobachten, erwarten Sie die eine
Warnung des fehlgeschlagenen Includes und keine weiteren Fehler der Seite.

## Jedes Template wird nach dem Update einmal kompiliert

**Was sich geändert hat.** Das Code-Datum des Template-Compilers (`eZTemplateCompiler::CODE_DATE`) ist jetzt Teil des
Namens jedes kompilierten Templates, und es wurde mit den obigen Korrekturen erhöht. Eine von einem älteren Compiler
geschriebene Datei hat einen anderen Namen, wird also nie gefunden und nie ausgeführt: Jedes Template wird bei seiner
ersten Verwendung nach dem Update noch einmal kompiliert. `eZTemplateCompiler::compilationFilename()` nimmt das
Code-Datum als optionalen dritten Parameter, der standardmäßig das aktuelle ist; vorhandene Aufrufer müssen nichts
ändern.

**Wer betroffen ist.** Jede Installation, die Templates kompiliert. Die erste Anfrage, die ein Template nach dem
Update verwendet, kompiliert es erneut, sodass die ersten Anfragen langsamer sind. Kompilierte Dateien des älteren
Compilers bleiben ungenutzt auf der Platte bis zum nächsten Leeren des Template-Caches.

**Was zu tun ist.** Nichts ist nötig. Um die alten Dateien zu entfernen, leeren Sie nach dem Update den
Template-Cache. Code, der den Namen einer kompilierten Datei selbst bildet, sollte `compilationFilename()` aufrufen,
statt dessen Regeln zu wiederholen.
