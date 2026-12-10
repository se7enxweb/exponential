# Layout-Sets: eine Seite, andere Formen (/layout/set/)

Jede Seite einer Exponential-Site lässt sich in einem anderen **Layout** zeigen: derselbe Inhalt in einem anderen
Rahmen. Setzen Sie `/layout/set/<Name>` vor die Adresse der Seite, und die Seite wird mit dem Seitenlayout dieses
Layout-Sets statt mit dem der Site gezeichnet:

```text
https://example.com/about                     die Seite wie gewohnt
https://example.com/layout/set/print/about    dieselbe Seite als sauberes Blatt Papier
https://example.com/layout/set/opml/about     dieselbe Seite als OPML-Gliederung (XML)
https://example.com/layout/set/outline/about  dieselbe Gliederung zum Auf- und Zuklappen im Browser
```

Diese Anleitung erklärt, wie das heute funktioniert, jede Einstellung, die Sie ändern können, die Layouts, die
mit Exponential 6.0.15 und später kommen (**print**, **opml** und **outline**), und was sich darauf aufbauen ließe.

Sie richtet sich an Site-Bauer, Designer und Entwickler. Alles unten wurde am 9. Dezember 2026 mit dem Code dieses
Repositorys abgeglichen; die Dateien stehen unter [Quellen](#quellen).

[Anleitungen](README.md) · Siehe auch: [Caches](caches.md) · [Links, URL-Aliase, Platzhalter und Suchstatistiken](urls-und-aliase.md) ·
[Eine Seite drucken und ihre Gliederung](../hilfe/drucken-und-gliederungen.md) · [/layout/set](../beispiele/modulansichten/layout/set.md)

## Kurz gesagt

- `/layout/set/<Name>/<Pfad>` ruft die View `layout/set` auf. Sie liest die Gruppe `[<Name>]` aus
  `settings/layout.ini`, setzt für diese Anfrage das Seitenlayout, den Inhaltstyp und die Regeln für Links und führt
  dann `<Pfad>` aus, als wäre er direkt angefragt worden. View-Parameter wie `/(offset)/10` reisen mit.
- Ein Layout-Set ist eine Gruppe in `layout.ini` (oder in `layout.ini.append.php` einer Extension oder eines
  Siteaccess) und ein Seitenlayout-Template in einem Design. PHP ist nicht nötig.
- Der View-Cache der Inhalte hält eine Kopie je Layout, die Druckfassung ersetzt also nie die normale Seite.
- **print** zeigt die Seite als Papier: ein kleiner Kopf, der Inhalt ohne Menüs, Formulare und Player, nach jedem Link
  eine Nummer, am Ende die nummerierten Adressen und ein Fuß mit der Adresse der Seite.
- **opml** macht aus dem gerenderten Inhalt der Seite eine OPML-2.0-Gliederung: Überschriften werden verschachtelte
  Knoten, Absätze und Listenpunkte die Knoten darunter, Links und Bilder Knoten mit `type="link"`. `/(download)/1`
  speichert sie als Datei.

## Wie es funktioniert

### Die Adresse

```text
/[siteaccess/]layout/set/<LayoutStyle>/<die eigene Adresse der Seite>[/(name)/wert ...]
```

`layout/set` ist eine View des Moduls `layout` (`kernel/layout/module.php`). Sie hat einen geordneten Parameter,
`LayoutStyle`, den Namen des Layout-Sets; alles danach ist die Adresse der Seite, die gezeigt wird. Die View braucht
keine Richtlinie: `layout` steht in `[RoleSettings] PolicyOmitList[]` der `site.ini`, jeder Besucher darf sie also
verwenden, und die gezeigte Seite wird wie gewohnt geprüft.

### Was die View tut

Die View (`kernel/private/classes/views/layout/set.php`) tut fünf Dinge und gibt dann ab:

1. Sie sucht die Gruppe `[<LayoutStyle>]` in `layout.ini`. Gibt es keine, schreibt sie *No such layout style* ins Log,
   und die Seite erscheint wie gewohnt.
2. `PageLayout` ersetzt für diese Anfrage das Seitenlayout der Site (`pagelayout.tpl`).
3. `ContentType` sendet den Header `Content-Type`, ergänzt um den Zeichensatz aus `i18n.ini [CharacterSettings]
   Charset`: `ContentType=text/x-opml` ergibt `Content-Type: text/x-opml; charset=utf-8`.
4. Sie setzt den Design-Schlüssel `layout` auf den Namen, damit Templates und Overrides erkennen, welches Layout sie
   zeichnet (siehe [Templates, die das Layout kennen](#templates-die-das-layout-kennen)).
5. Außer bei `UseAccessPass=false` fügt sie `layout/set/<Name>` dem Zugriffspfad hinzu, sodass jeder Link, den die
   Seite mit `ezurl` schreibt, im Layout bleibt. `UseFullUrl=true` macht diese Links zu vollen Adressen
   (`https://host/...`).

Danach gibt sie dem Modul `STATUS_RERUN` mit dem Rest der Adresse und den View-Parametern, und der Kernel führt diese
Seite (`content/view/full/...`, einen URL-Alias, eine Modul-View wie `content/view/sitemap/2`) ganz normal aus.

### Weiterleitungen innerhalb eines Layouts

Ist die Adresse der Seite umgezogen (ein alter URL-Alias, ein Verlaufs-Alias, ein Platzhalter), antwortet der Kernel
mit einer Weiterleitung. Innerhalb eines Layouts behält die Weiterleitung das Layout: `/layout/set/print/alter-name`
führt zu `/layout/set/print/neuer-name`, nicht zur normalen Seite (`expLayoutSet::keepInRedirect()`, von der
Fehler-View für *verschoben* verwendet). Eine Weiterleitung auf eine volle Adresse einer anderen Site bleibt, wie sie
ist.

### Caching

- **View-Cache.** Der View-Cache der Inhalte (`var/<site>/cache/content/`) ist auch nach dem Layout geschlüsselt
  (`eZNodeviewfunctions`, der Schlüssel `layout`): `/about` und `/layout/set/print/about` sind zwei Cache-Dateien
  desselben Knotens, die beim Veröffentlichen des Knotens gemeinsam geleert werden. Ein Layout-Set kostet also
  nichts, bis jemand es öffnet.
- **Seitenlayout.** Das Seitenlayout selbst liegt nicht im View-Cache; es läuft bei jeder Anfrage, wie die
  `pagelayout.tpl` der Site. Für teure Teile verwenden Sie darin `{cache-block}`, geschlüsselt nach dem, wovon sie
  abhängen. Ein Template-Operator, der mit `$module_result.content` arbeitet (die Operatoren für Druck und Gliederung),
  läuft jedes Mal; er liest HTML, das schon im Speicher ist.
- **HTTP-Caches.** Die Adresse ist eine andere, daher halten Browser, der rollenbewusste Seiten-Cache, der
  Antwort-Cache von Velocity, LiteSpeed und ein CDN die Antwort des Layouts getrennt von der normalen Seite. Leeren
  Sie beide, wenn Sie eine von Hand leeren.
- **Debug-Bericht.** Ein Layout, dessen Ausgabe kein HTML ist, setzt `DebugOutput=disabled`: Der Kernel hängt dann
  keinen Debug-Bericht an, auch nicht für eine Adresse aus `[DebugSettings] DebugByIP`, was das XML unlesbar machen
  würde.

## Die Einstellungen eines Layout-Sets

Alle Schlüssel einer Gruppe `[<Name>]` in `layout.ini`:

| Schlüssel | Werte | Was er bewirkt |
| --- | --- | --- |
| `PageLayout` | ein Template-Name | Das Seitenlayout des Layout-Sets, in den Designs der Site gefunden wie jedes Template (`print_pagelayout.tpl`). Ohne ihn gilt das Seitenlayout der Site. |
| `ContentType` | ein MIME-Typ | Wird als `Content-Type` mit dem Zeichensatz der Site gesendet. Ohne ihn `text/html`. |
| `UseAccessPass` | `true` (Standard), `false` | `false`: Links der Seite tragen kein `/layout/set/<Name>`, sie führen zu den normalen Seiten. Richtig für Druck und Gliederungen, deren Links die echte Seite nennen sollen. |
| `UseFullUrl` | `false` (Standard), `true` | `true`: Links aus `ezurl` sind volle Adressen mit Schema und Host. |
| `DebugOutput` | `disabled` | An die Ausgabe dieses Layouts wird kein Debug-Bericht angehängt. |
| `StripElements[]` | Elementnamen | Was die Operatoren `print_link_notes` und `page_outline` samt Inhalt aus dem Inhalt nehmen: `script`, `form`, `nav` ... |
| `StripClasses[]` | Klassennamen | Elemente mit einer dieser Klassen werden ebenfalls entfernt. Ein Design trägt hier die Klassen seiner Menüs, Player und Widgets ein. |

Die mitgelieferten Gruppen (`settings/layout.ini`):

| Layout | Seitenlayout | Wofür |
| --- | --- | --- |
| `fullscreen` | `fullscreen_pagelayout.tpl` | Die Seite ohne den Rahmen der Site, für eine Seite, die das ganze Fenster braucht. |
| `popup` | `popup_pagelayout.tpl` | Die Seite in einem kleinen Fenster (Auswahlen, Vorschauen). |
| `print` | `print_pagelayout.tpl` | Die Seite als Papier. Siehe [Das Drucklayout](#das-drucklayout). |
| `opml` | `opml_pagelayout.tpl` | Die Seite als OPML-2.0-Gliederung. Siehe [Das OPML-Layout](#das-opml-layout). |
| `outline` | `outline_pagelayout.tpl` | Dieselbe Gliederung im Browser, zum Auf- und Zuklappen, mit den Seiten unter der Seite. Siehe [Der Gliederungsbrowser](#der-gliederungsbrowser). |

Weitere Layout-Sets gibt es in Extensions und Sites; die Administrationsdesigns haben ihre eigene
`print_pagelayout.tpl`. Ein Layout-Set `json` oder `xml` wird nicht mitgeliefert: Eine Site, die eines möchte, legt
es an, wie unter [Ein eigenes Layout-Set anlegen](#ein-eigenes-layout-set-anlegen) beschrieben.

## Was Sie heute alles anpassen können

### Ein mitgeliefertes Layout-Set ändern

Überschreiben Sie einen Schlüssel in `settings/override/layout.ini.append.php`, in einem Siteaccess
(`settings/siteaccess/<Name>/layout.ini.append.php`) oder in `settings/layout.ini.append.php` einer Extension (die
Extension muss aktiv sein):

```ini
<?php /* #?ini charset="utf-8"?

[print]
# Besucher bleiben im Drucklayout, wenn sie einem Link folgen
UseAccessPass=true
# auch die Teilen-Knöpfe und den Cookie-Hinweis der Site entfernen
StripClasses[]=share-buttons
StripClasses[]=cookie-notice

*/ ?>
```

`StripElements[]` und `StripClasses[]` sind Listen: Eine leere Zeile `StripClasses[]` zuerst ersetzt die
mitgelieferte Liste, statt sie zu ergänzen.

### Einem Design ein eigenes Seitenlayout geben

Legen Sie ein Template gleichen Namens in Ihr Design: `design/<Ihr Design>/templates/print_pagelayout.tpl`. Wie bei
jedem Template entscheidet die Design-Reihenfolge aus `site.ini [DesignSettings]`. Gehen Sie vom mitgelieferten aus
und ändern Sie den Kopf (Ihr Logo), die Schriften und das Stylesheet. Behalten Sie die Operator-Aufrufe
(`print_link_notes`, `page_outline`) und halten Sie alles CSS in einem Stylesheet des Designs, nie im Template.

### Templates, die das Layout kennen

Der Design-Schlüssel `layout` enthält den Namen des Layouts. Verwenden Sie ihn in `override.ini`, um einem Knoten,
einer Klasse oder einem beliebigen Template eine Fassung für ein Layout zu geben:

```ini
[full_article_print]
Source=node/view/full.tpl
MatchFile=print/full/article.tpl
Subdir=templates
Match[class_identifier]=article
Match[layout]=print
```

Da der View-Cache je Layout gehalten wird, erscheint ein solcher Override nie in der normalen Seite.

### Markieren, was Papier und Gliederung stattdessen zeigen

Ein Player, ein Videostandbild, das beim Klick abspielt, ein Knopf „Anhören": Auf Papier funktioniert nichts davon.
Markieren Sie das Element mit `data-exp-print-href` (und wahlweise `data-exp-print-text`); Druck- und
Gliederungslayout machen daraus einen einfachen Link auf diese Adresse, bevor sie Knöpfe entfernen:

```html
<button type="button" class="play" data-video="..."
        data-exp-print-href="https://www.youtube.com/watch?v={$id|wash}"
        data-exp-print-text="Video auf YouTube: {$title|wash}">...</button>
```

Die normale Seite beachtet die beiden Attribute nicht. Die Klasse `exp-no-print` (Druck) oder `exp-no-outline` (opml)
lässt ein Element ohne Einstellung aus diesen Layouts weg.

### Von einer Seite auf ein Layout verlinken

Bauen Sie die Adresse aus `$requested_uri_string`, der Adresse der Seite, wie sie angefragt wurde, mit
View-Parametern, damit jeder Seitentyp funktioniert (Inhaltsknoten, `content/view/sitemap/2`, eine geblätterte Liste):

```tpl
<a href={concat( '/layout/set/print/', $requested_uri_string|trim( '/' ) )|ezurl} rel="nofollow">Drucken</a>
<link rel="alternate" type="text/x-opml" title="Gliederung"
      href={concat( '/layout/set/opml/', $requested_uri_string|trim( '/' ) )|ezurl( , 'full' )}>
```

In einem `{cache-block}` nehmen Sie `$requested_uri_string` in dessen Schlüssel auf, sonst teilen sich alle Seiten
eines Knotens den ersten Link.

### Ein eigenes Layout-Set anlegen

Ein Layout-Set ist eine Einstellungsgruppe und ein Template. Eine JSON-Ansicht einer Seite zum Beispiel:

```ini
[json]
PageLayout=json_pagelayout.tpl
ContentType=application/json
UseAccessPass=false
UseFullUrl=true
DebugOutput=disabled
```

```tpl
{* design/<Ihr Design>/templates/json_pagelayout.tpl: vor dem JSON darf nichts stehen *}{*
*}{def $node = fetch( 'content', 'node', hash( 'node_id', $module_result.node_id ) )}{*
*}{concat( '{"name":', $node.name|json_encode, ',"url":', $node.url_alias|ezurl( 'no', 'full' )|json_encode, '}' )}
```

Zwei Regeln für Layouts, die kein HTML ausgeben: Beginnen Sie das Template so, dass vor dem Dokument nichts
geschrieben wird, nicht einmal ein Zeilenumbruch, indem Sie die Zeilen wie oben in Kommentaren verbinden; und setzen
Sie `DebugOutput=disabled`. Prüfen Sie, ob die verwendeten Operatoren auf Ihrer Site vorhanden sind (`json_encode` ist
ein Beispiel; verwenden Sie die Operatoren Ihrer Installation).

## Das Drucklayout

`/layout/set/print/<Pfad>`, Seitenlayout `design/standard/templates/print_pagelayout.tpl`, Stylesheet
`stylesheets/exp_print.css`, Skript `javascript/exp_print.js`.

Was eine gedruckte Seite zeigt:

- **Einen kleinen Kopf**: den Namen der Site, den Titel der Seite und ihr Datum (veröffentlicht, und aktualisiert,
  wenn sie sich später geändert hat).
- **Den Inhalt**, vom Operator `print_link_notes` für Papier vorbereitet: die Elemente aus `StripElements[]` und
  `StripClasses[]` entfernt, markierte Player in Links verwandelt, verzögert geladene Bilder sofort geladen, nach jedem
  Link seine Nummer in Klammern, `[3]`.
- **Links**: die nummerierte Liste aller Links mit Text und voller Adresse, wie Fußnoten. Dieselbe
  Adresse, zweimal verlinkt, behält ihre erste Nummer; Links innerhalb der Seite (`#teil`) und Skript-Links bekommen
  keine.
- **Einen Fuß** mit der eigenen Adresse der Seite und dem Datum des Drucks.

Auf dem Bildschirm erscheint die Seite als Blatt Papier mit einer Leiste darüber: **Diese Seite drucken** (nur mit
JavaScript sichtbar; ohne funktioniert der Druckbefehl des Browsers genauso) und **Zurück**. Die Leiste wird
nie gedruckt.

Das Stylesheet schont die Tinte: schwarz auf weiß, gleich welches helle oder dunkle Thema der Besucher verwendet, eine
Serifenschrift, die Akzentfarbe nur für Überschriften, Bilder höchstens so breit wie die Seite, kein Seitenumbruch in
einem Bild, einer Tabelle oder zwischen einer Überschrift und ihren ersten Zeilen, Seitenränder mit `@page`. Es
funktioniert auf A4 und US Letter, hoch und quer.

Der Operator für Ihre eigenen Templates:

```tpl
{def $notes = $module_result.content|print_link_notes( hash( 'url', $page_url ) )}
{$notes.html}
{foreach $notes.links as $link}{$link.number} {$link.text|wash} {$link.url|wash}{/foreach}
```

`url` ist die volle Adresse der Seite; relative Links werden gegen sie aufgelöst. Ohne sie gilt die Adresse der
Anfrage ohne `/layout/set/<Name>`. `layout` im Hash liest die Entfernungslisten eines anderen Layout-Sets.

Der Druckbefehl des Browsers auf einer normalen Seite ist eine eigene Sache: Geben Sie dem Stylesheet der Site einen
Block `@media print`, der Kopf, Menüs und Player verbirgt und schwarz auf weiß setzt. Das Drucklayout hängt nicht
davon ab.

## Das OPML-Layout

`/layout/set/opml/<Pfad>`, Seitenlayout `design/standard/templates/opml_pagelayout.tpl`, Inhaltstyp
`text/x-opml; charset=utf-8`.

OPML ist ein XML-Format für Gliederungen ([die Spezifikation OPML 2.0](http://opml.org/spec2.opml)). Das Layout
schreibt den **gerenderten** Inhalt der Seite als eine solche, so wie opml.org seine Seiten mit `?format=opml`
ausliefert:

- `<head>`: `title`, `dateCreated` und `dateModified` (die Daten des Objekts im Format von RFC 822), `ownerName` (der
  Name der Site) und `docs`.
- Überschriften werden Knoten, nach Ebene verschachtelt: ein `h3` ist ein Knoten unter dem `h2` davor.
- Absätze, Listenpunkte (verschachtelte Listen bleiben verschachtelt), Tabellenzeilen (Zellen mit `|` verbunden),
  Zitate und Bildunterschriften werden die Knoten unter der Überschrift, der sie folgen.
- Links werden Knoten mit `type="link"` und `url="..."` unter dem Text, der sie enthält; ein Absatz, der nur ein Link
  ist, ist selbst der Link. Bilder sind Knoten mit `type="link"` und der Adresse des Bildes, Frames und Player Links
  auf das, was sie zeigen.
- Ein Knoten, dessen Inhalt ein Datum hat (`<time datetime="...">`), bekommt `created="..."`; der erste Knoten bekommt
  das Datum der Seite.
- Eine **Karte** oder ein Teaser (ein Element mit genau einer Überschrift, die irgendwohin verlinkt, oder dessen Bild
  irgendwohin verlinkt: ein Artikel in einer Liste, ein Element eines Rasters) ist **ein** Knoten, so wie die Seite
  sie zeigt: `text` ist die Überschrift, `type="link"` und `url` die Adresse der Karte, `created` ihr Datum,
  `_note="..."` das, was sie sonst in wenigen Worten sagt (Autor, Dauer, Kalorien, eine kurze Zusammenfassung, mit
  ` · ` verbunden; `_note` ist das Notiz-Attribut, das Outliner aus OPML 2.0 lesen) und `image="..."` ihr erstes Bild.
  Die Überschrift einer Karte öffnet keinen Abschnitt, daher bleiben die Karten danach neben ihr, und ein Blocktitel
  (ein `h2` allein in seinem Block, „Most popular this week“) ist der Elternknoten der Karten, die ihm folgen, wie auf
  der Seite. Ein Element mit mehr als 500 Zeichen neben seiner Überschrift, einer Überschrift ohne Link (eine eigene
  Seite), einer Tabelle oder einem Player darin ist keine Karte und wird gelesen wie bisher.
- Nichts wird gekürzt: Die Gliederung ist so tief wie die Seite.

`layout.ini [LayoutSetSettings]` (oder die eigene Gruppe des Sets, `[opml]`, `[outline]`) legt fest, wie Karten
gelesen werden:

```ini
[LayoutSetSettings]
# enabled: Eine Karte ist ein Knoten (Titel, Link, Datum, _note, Bild); disabled: Bild, Titel, Autor ... sind
# eigene Knoten, wie vor 6.0.15
OutlineCards=enabled
# attribute: image="..." am Knoten der Karte; child: ein Knoten „Image: ...“ darunter; none: entfällt
OutlineCardImages=attribute
```

`/layout/set/opml/<Pfad>/(download)/1` ergänzt `Content-Disposition: attachment` mit einem Dateinamen aus dem
URL-Alias der Seite, sodass der Browser `about.opml` speichert. Es ist ein View-Parameter, wird also getrennt
gecacht und funktioniert auch über Weiterleitungen.

Das HTML der Seite wird mit DOMDocument gelesen und das OPML mit DOMDocument geschrieben (`expPageOutline`), daher ist
jeder Text und jede Adresse so maskiert, wie XML es verlangt; Zeichen, die XML nicht tragen kann, entfallen. Das
Ergebnis ist immer wohlgeformt, auch für eine leere Seite.

Der Operator für Ihre eigenen Templates:

```tpl
{$module_result.content|page_outline( hash( 'title', $title, 'url', $page_url, 'date_created', $published,
                                            'date_modified', $modified, 'owner_name', $site_name,
                                            'download', $file_name ) )}
```

Geben Sie ihn aus, wie er ist, nie mit `|wash`. Lassen Sie `download` leer, außer der Besucher hat die Datei
angefordert.

## Der Gliederungsbrowser

`/layout/set/outline/<Pfad>` zeigt die Gliederung des OPML-Layouts als Baum, den ein Leser auf- und zuklappt wie in
einem Outliner: Jeder Punkt beginnt geschlossen, ein Keil öffnet ihn, Links führen zu den echten Seiten, Daten stehen
neben den Punkten. Unter den eigenen Punkten der Seite listet *Unterelemente* die Seiten darunter; jede
öffnet sich in ihre eigene Inhaltsgliederung und ihre eigenen Seiten, beim Öffnen geladen von
`/layout/set/outline/<Pfad>/(fragment)/children` (dasselbe Layout, also dieselben Caches und Rechte). Tastatur (ein
WAI-ARIA-Baum), ohne JS (`<details>`), hell und dunkel, Telefone und 200 % Zoom sind abgedeckt; die Einstellungen
stehen in `layout.ini [outline]` (`MaxDepth`, `Subtree`, `ChildLimit`, `MaxSubtreeDepth`, Klassenfilter,
Datumsformate, weitere Stylesheets und Kopfskripte, `Strip*`).

Alles dazu, von der Bedienung bis zur Klassenreferenz, Design-Tokens, PHP-Schnittstelle und Erweiterungspunkten:
[Der Gliederungsbrowser](../funktionen/6.0/gliederungsbrowser.md). Für Leser:
[Eine Seite als Gliederung lesen](../hilfe/gliederungsbrowser.md).

## Der Inhalt eines Knotens

Das OPML-Layout und der Gliederungsbrowser zeigen mehr als die gezeichnete Seite: den **Inhalt des Knotens der
Seite**, seine Attribute so gruppiert, wie die Klasse sie im Editor gruppiert (die Kategorien der Klassenattribute aus
`content.ini [ClassAttributeSettings] CategoryList`: *Content*, *Meta* ...; ein Attribut ohne Kategorie oder mit
einer, die dort nicht steht, gehört zu `DefaultCategory`). Nach der Seite folgt ein Gliederungsknoten je Kategorie, in
der Reihenfolge der Klasse und mit dem Namen der Kategorie, darunter die Attribute in der Reihenfolge der Klasse mit
ihren Namen. Ein Rich Text behält seine Struktur (Überschriften mit dem, was ihnen folgt, Absätze, Listenpunkte,
Tabellen, Links und eingebettete Bilder), Tags verlinken auf ihre Tag-Seiten, verknüpfte Objekte auf ihre Seiten,
Daten tragen `created="..."`.

Jede **Karte und jeder Punkt, der nur ein Link auf einen Knoten der Site ist** (ein Teaser in einem Block, ein
Listenpunkt als Link), trägt ebenfalls die Gruppen dieses Knotens. Die Adresse wird über das URL-Alias-System
gelesen (mit Pfadpräfix und URI-Teil des Siteaccess), `https://example.com/fitness/running-free` und
`/react/fitness/running-free` führen also zum selben Knoten. Im OPML stehen die Gruppen unter der Karte, beim ersten
Link auf einen Knoten (eine zweite Karte desselben Knotens und eine Karte der Seite selbst bekommen keine Kopie), mit
einer Ebene von Werten (`LinkedNodeDepth`). Im Gliederungsbrowser öffnet sich eine solche Karte: Ihr Inhalt wird beim
Öffnen von `/layout/set/outline/<ihr Pfad>/(fragment)/children` geladen, und dieses Fragment sind die Gruppen des
Knotens, seine eigene Seite, wenn er ein eigenes Layout hat (eine Seite von Exponential Layouts: Ihre Blöcke sind keine
Attribute), dann seine *Unterelemente*, die sich ebenso öffnen, Ebene für Ebene, bis zu `[outline] MaxSubtreeDepth`
Seitenebenen. Das Fragment wird je Knoten, Tiefe, Sprache, Rollen und Siteaccess zwischengespeichert und verfällt,
wenn unter dem Knoten Inhalt veröffentlicht wird (`subtree_expiry`). *Unterelemente* erscheint nur, wenn es unter dem
Knoten eine Seite gibt, die der Leser sehen darf.

Was der Leser nicht lesen darf, bleibt draußen: Ein Knoten ohne Leserecht gibt keine Gruppen, ein verknüpftes oder
eingebettetes Objekt ohne Leserecht entfällt, und die Gliederung wird für den Benutzer geschrieben, der sie abruft (die
Caches des Gliederungsbrowsers sind nach Rollen und Einschränkungen getrennt; ein anonymer Besucher bekommt eine
anonyme Gliederung). Nie in der Gliederung: leere Attribute, Attribute von Informationssammlern (Formularfelder),
Benutzerkonten und die anderen Datentypen in `SkipDatatypes[]`, sowie E-Mail-Adressen, außer
`PublicEmailAttributes[]` nennt das Klassenattribut. Die Attribute sind die aktuelle Version des Objekts in der
Sprache, die der Siteaccess zeigt. Das Drucklayout bleibt, wie es ist: Es druckt die Seite.

```ini
# settings/override/layout.ini.append.php
[LayoutSetSettings]
# enabled oder disabled: der Inhalt von Knoten im OPML-Layout und im Gliederungsbrowser
NodeContent=enabled
# inline (OPML: die Gruppen unter der Karte), lazy (Gliederungsbrowser: beim Öffnen geladen) oder none
LinkedNodeContent=inline
# Ebenen von Werten, die ein Attribut behält (0: alle): der Knoten der Seite, ein verlinkter Knoten
NodeDepth=0
LinkedNodeDepth=1
# höchstens so viele Punkte Knoteninhalt in einer Gliederung, so viele verlinkte Knoten (0: keine Grenze)
MaxItems=2000
MaxLinkedNodes=60

[outline]
LinkedNodeContent=lazy
```

### Die Datentyp-Handler

Was aus einem Attribut wird, entscheidet der **Handler** seines Datentyps, eine Klasse, die in
`layout.ini [OutlineDatatypes]` steht:

| Datentyp | Handler | In der Gliederung |
|---|---|---|
| ezstring, eztext, ezisbn, ezidentifier | `expOutlineTextHandler` | „Name: Text“; ein Text aus mehreren Absätzen: ein Knoten mit einem Punkt je Absatz |
| ezxmltext, ezrichtext | `expOutlineRichTextHandler` | seine Struktur: Überschriften als Eltern, Absätze und Listenpunkte als Punkte, Links als Links, Tabellen als Zeilen „a \| b“, eingebettete Bilder als Bildlinks, andere Einbettungen als Links auf ihre Seiten |
| ezurl | `expOutlineUrlHandler` | „Name: Linktext“ mit Link auf die Adresse |
| eztags | `expOutlineTagsHandler` | ein Link je Tag auf seine Tag-Seite (`/tags/view/...`) |
| ezkeyword | `expOutlineKeywordHandler` | ein Punkt je Schlagwort |
| ezdate, ezdatetime | `expOutlineDateHandler` | „Name: Datum“ im Format der Locale, `created="..."` |
| ezimage | `expOutlineImageHandler` | „Name: Alternativtext (oder Dateiname)“ mit Link auf `ImageAlias` (reference) |
| ezobjectrelation, ezobjectrelationlist | `expOutlineRelationHandler` | ein Link je lesbarem verknüpftem Objekt auf seine Seite |
| ezauthor | `expOutlineAuthorHandler` | die Namen (nie die E-Mail-Adressen) |
| ezinteger, ezfloat, ezprice, ezboolean, ezselection, ezcountry, eztime | `expOutlineValueHandler` | „Name: Wert“ (Zahlen und Preise im Format der Locale, Yes/No, die Namen der Optionen) |
| ezbinaryfile, ezmedia | `expOutlineFileHandler` | „Name: Dateiname“ mit Link auf den Download |
| ezemail | `expOutlineEmailHandler` | entfällt, außer `PublicEmailAttributes[]` nennt es |
| alles andere | `expOutlineStringHandler` (`DefaultHandler`) | „Name: Wert“, wenn `toString()` des Datentyps schlichte Wörter sind; ein Dokument aus Feldern (xrowmetadata) als Punkte „Feld: Wert“; Markup, serialisierte Daten und Ähnliches entfallen |

Einen eigenen hinzufügen (für den Datentyp einer Erweiterung oder eine andere Darstellung eines Kernel-Datentyps):
eine Klasse, die `expOutlineDatatypeHandler` erweitert und `outline( $attribute, expNodeContentOutline $outline )`
umsetzt (ein `DOMElement` oder `null`), im Autoload der Erweiterung, und in ihrer
`settings/layout.ini.append.php`:

```ini
[OutlineDatatypes]
Handler[ezsrrating]=myRatingOutlineHandler
# Handler[ezmatrix]=none lässt einen Datentyp weg
```

`$outline` gibt, womit ein Handler schreibt: `element()`, `valueItem()` („Name: Wert“), `listItem()`, `name()`,
`url()`, `nodeUrl()`, `readableNode()`, `readableObjectNode()`, `readableObject()` (null für das, was der Benutzer nicht
lesen darf), `urlById()`, `image()`, `formatDate()`, `translate()`, `setting()`. Ein Beispiel und die Tests ohne
Datenbank stehen in der englischen Anleitung und in
`tests/tests/kernel/classes/pageoutline/expNodeContentOutlineTest.php`.

## Seiten von Exponential Layouts

Auf einer Site mit Exponential Layouts zeichnet nicht die Inhaltsansicht viele Seiten. Die Startseite, eine
Landingpage oder eine Rubrikseite zeichnet das Seitenlayout (pagelayout) des Designs aus dem Layout der Seite: seinen
Zonen und deren Blöcken (Listen, Teaser, Titel, HTML), die die Erweiterung für die Seite auflöst. Die Inhaltsansicht
(`$module_result.content`) einer solchen Seite enthält wenig oder nichts; ein Druckblatt oder eine Gliederung allein
daraus wäre eine leere Seite.

Die drei Seitenlayouts der Layout-Sets (`print_pagelayout.tpl`, `opml_pagelayout.tpl`, `outline_pagelayout.tpl`)
nehmen die Seite deshalb aus `design:layout_set/page_body.tpl`, das die Seite so zeichnet wie das Seitenlayout:

1. Es fragt `fetch( 'layout', 'page_layout', hash( 'node_id', <Knoten>, 'view_mode', 'full', 'layout_set', 'print' ) )`
   (Klasse `expLayoutSetPage`) nach dem Layout der Seite. Dieser Fetch ruft `fetch( 'explayouts',
   'resolve_layout_for_node' )` der Erweiterung nur, wenn das Modul `explayouts` da ist; er antwortet `false` ohne die
   Erweiterung, für eine Seite ohne Layout, für ein Layout ohne Block und für einen View-Modus, der nicht in
   `PageLayoutViewModes[]` steht.
2. Ein Layout zeichnet `PageLayoutTemplate` (`design:explayouts/layout.tpl`, der Layout-Renderer des Designs, mit
   `layout` und `module_result`, wie das Seitenlayout sie übergibt), in einem `{cache-block}` mit dem Layout-Set, dem
   Layout, der Seite, ihrem Inhalt und den Rollen des Besuchers als Schlüssel. Alles andere ist wie bisher die
   Inhaltsansicht.
3. Die Druckfußnoten, die OPML-Gliederung und der Gliederungsbrowser entstehen dann aus diesem HTML.

Die Zonen, die aus einem geteilten Layout verlinkt sind (Kopf, Fuß und Pre-Footer der Site, auf jeder Seite gleich),
tragen Menüs und siteweite Listen, die nicht auf einen Ausdruck und nicht in die Gliederung einer Seite gehören; sie
bleiben weg. Die Einstellungen stehen in `layout.ini [LayoutSetSettings]`:

```ini
[LayoutSetSettings]
# enabled oder disabled: Das Layout einer Seite von Exponential Layouts ist die Seite
PageLayouts=enabled
PageLayoutViewModes[]
PageLayoutViewModes[]=full
PageLayoutTemplate=design:explayouts/layout.tpl
# exclude: Zonen aus einem geteilten Layout bleiben weg; include: Sie werden gezeichnet
LinkedZones=exclude
# Zonen, die nach ihrem Bezeichner wegbleiben
ExcludeZones[]
```

Die eigene Gruppe eines Layout-Sets kann `LinkedZones` und `ExcludeZones[]` für sich setzen, etwa ein Drucklayout, das
den Pre-Footer behält:

```ini
[print]
LinkedZones=include
ExcludeZones[]
ExcludeZones[]=header
ExcludeZones[]=footer
```

Auf einer Site ohne Exponential Layouts ändert sich nichts: Der Fetch ist `false`, die Seite ist die Inhaltsansicht.

## React-Siteaccesses

Ein Siteaccess, dessen Seiten ein Skript im Browser zeichnet (ein React-Design, eine Single-Page-Anwendung), antwortet
auf die Anfrage des Servers nach einer Seite mit einer Hülle oder mit einem Design ohne eigene Templates der
Inhaltsansicht. Ein Druckblatt, eine OPML-Gliederung oder der Gliederungsbrowser einer solchen Seite wäre leer.

Ein solcher Siteaccess nennt in seinen eigenen Einstellungen den Siteaccess, dessen Design dieselben Seiten auf dem
Server zeichnet:

```ini
# settings/siteaccess/react/layout.ini.append.php
[LayoutSetSettings]
ClassicSiteAccess=site
# die Layout-Sets, die mit diesem Design gezeichnet werden (die Voreinstellung)
ClassicLayouts[]
ClassicLayouts[]=print
ClassicLayouts[]=opml
ClassicLayouts[]=outline
```

Für ein Layout-Set aus `ClassicLayouts[]` zeichnet die View `layout/set` (Klasse `expLayoutSetClassic`) die Seite dann
mit der Designliste des klassischen Siteaccess (`site.ini [DesignSettings] SiteDesign`, `AdditionalSiteDesignList[]`)
und seinen Template-Overrides (`override.ini`), bevor irgendein Template der Seite gezeichnet wird: dieselben Templates
der Inhaltsansicht und dieselben Zonen und Blöcke von Exponential Layouts wie die klassische Site. Alles andere bleibt
beim Siteaccess: sein Inhalt, seine Sprachen, sein URL-Präfix und seine Links, sodass jeder Link im Ausdruck oder in
der Gliederung auf die React-Seiten führt (`/react/...`).

- Nur ein Siteaccess aus `site.ini [SiteAccessSettings] AvailableSiteAccessList[]` wird genommen, nie der aktuelle; ein
  Layout-Set, das nicht in `ClassicLayouts[]` steht, behält das Design des Siteaccess.
- Die Änderung gilt nur für diese Anfrage, im Speicher. `ls-<Siteaccess>` kommt zum Cache-Variantenschlüssel der
  Anfrage, der den Cache der Designbasen, die kompilierten Templates, `{cache-block}` und den View-Cache von denen des
  Siteaccess trennt; ein dauerhafter Velocity-Worker stellt das Design zu Beginn der nächsten Anfrage wieder her.
- Die Front einer React-Site (ihr Node.js-Dienst) muss `/layout/set/`-Adressen an den Kernel durchreichen. Das
  React-Media-Design tut das: Eine Adresse ohne eigenen Knoten lehnt es ab, und der Kernel beantwortet sie.

## Was als Nächstes möglich wäre

Ideen, die der heutige Aufbau erlaubt und von denen keine heute mitgeliefert wird:

- **Mehr Formate aus demselben Leser.** `expRenderedHtml` liefert schon ein sauberes DOM des Inhalts einer Seite. Ein
  Markdown-Layout (`text/markdown`) für Autoren und KI-Werkzeuge, ein Reintext-Layout für E-Mails oder ein
  EPUB-Kapitel ließen sich als Layout-Sets mit je einem Operator ergänzen.
- **Ein JSON-Layout mit der Struktur der Seite**, gebaut wie das OPML-Layout, für Apps, die den Inhalt jeder Seite ohne
  die Inhalts-API möchten.
- **Das Layout nach Anfrage-Header wählen** (`Accept: text/x-opml`) statt nach Adresse, mit `Vary: Accept`.
- **Drucktemplates je Klasse** im Standarddesign (`Match[layout]=print`) für Galerien, Formulare und Produkte, wo der
  allgemeine Inhalt auf Papier eine andere Form braucht.
- **QR-Codes** für jede Fußnotenadresse im Drucklayout, damit sich die Links einer gedruckten Seite mit dem Telefon
  öffnen lassen.
- **OPML für ganze Teilbäume**: die Gliederung einer Seite, gefolgt von den Gliederungen der Seiten darunter, nach
  Tiefe begrenzt (der Gliederungsbrowser tut das im Browser schon, Seite für Seite).
- **Eine Layout-Auswahl in der Website-Werkzeugleiste**, die die Layout-Sets der Site mit ihren Links auflistet.

## Quellen

- `kernel/layout/module.php`, `kernel/layout/set.php`, `kernel/private/classes/views/layout/set.php`: die View.
- `settings/layout.ini`: die mitgelieferten Layout-Sets und jeder Schlüssel.
- `kernel/classes/explayoutset.php`: das Layout einer Anfrage, Weiterleitungen, die es behalten, der Debug-Bericht.
- `kernel/classes/explayoutsetpage.php`, `design/standard/templates/layout_set/page_body.tpl`: eine Seite von
  Exponential Layouts, aus ihrem Layout gezeichnet (`fetch( 'layout', 'page_layout' )`).
- `kernel/classes/explayoutsetclassic.php`: die Layout-Sets eines React-Siteaccess, mit dem Design seines klassischen
  Siteaccess gezeichnet.
- `kernel/classes/pageoutline/exprenderedhtml.php`, `expprintlinknotes.php`, `exppageoutline.php`: das Lesen des
  Inhalts, die Druck-Fußnoten, die OPML-Gliederung.
- `kernel/common/exppageoutlineoperator.php`: die Operatoren `print_link_notes` und `page_outline`.
- `design/standard/templates/print_pagelayout.tpl`, `opml_pagelayout.tpl`, `stylesheets/exp_print.css`,
  `javascript/exp_print.js`.
- `kernel/classes/eznodeviewfunctions.php`: der View-Cache-Schlüssel `layout`.
- `tests/tests/kernel/classes/pageoutline/`: die Tests (ohne Datenbank).

---

Freie Dokumentation: [GFDL 1.3 oder später](../hilfe/freie-dokumentation.md).

Seitenanker bleiben aus den Layouts print und outline heraus (`[PageAnchorSettings] ExcludeLayouts`), und das OPML-Layout verlinkt den Knoten jedes Abschnitts mit seinem Anker auf der Seite (`seite#anker`). Siehe [Seitenanker](seitenanker.md).
