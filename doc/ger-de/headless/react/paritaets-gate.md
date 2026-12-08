# Das Paritäts-Gate: wie ein Seitentyp abgenommen wird

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Ein Seitentyp geht erst dann in React an Besucher, wenn er das Paritäts-Gate bestanden hat: Die React-Seite und die
PHP-Seite von media für dieselbe Adresse werden auf mehrere unabhängige Arten verglichen, und jede Prüfung muss
bestehen. Das Gate macht `react_media` zu „dem Design media, gerendert von React“ statt zu einer Nachahmung. Diese
Seite nennt die Prüfungen und den Ablauf eines Gate-Laufs; jede Prüfung hat eine eigene Seite.

## Die zwei Seiten einer Adresse

Jede Seite wird zweimal unter derselben Adresse abgerufen:

- **PHP media**: mit dem Anfrage-Header `X-Exp-SSR: off`, den Frontend und SSR-Dienst beide beachten;
- **React**: wie ausgeliefert (`X-Exp-Render: react-ssr`) oder direkt aus einem Testdienst mit
  `--ssr=http://127.0.0.1:<port>`, bevor das Frontend dorthin leitet.

Der Antwort-Header `X-Exp-Render` sagt, welche Seite geantwortet hat; eine React-Seite, die `php-fallback` meldet, ist
kein React-Ergebnis, und der Lauf muss das ausweisen, statt es als bestanden zu zählen.

## Die Prüfungen

| Prüfung | Was sie nachweist | Seite |
|---|---|---|
| Status | beide Seiten antworten mit demselben HTTP-Status (200, 302, 404 ...) | [DOM-Vergleich](paritaet-dom-vergleich.md) |
| Body-DOM | Elemente, maßgebliche Attribute und Text von `<body>` stimmen überein | [DOM-Vergleich](paritaet-dom-vergleich.md) |
| Kopfbereich | Titel, Meta, Canonical, Open Graph, Twitter, JSON-LD, Stylesheets stimmen überein | [Kopfvergleich](paritaet-kopfvergleich.md) |
| Bildschirmfotos | ganzseitige Pixel bei 375, 768 und 1440 px, hell und dunkel | [Bildschirmfotos](paritaet-bildschirmfotos.md) |
| Ohne JavaScript | die Seite ist ohne Skripte vollständig und gleich | [Ohne JavaScript](paritaet-ohne-javascript.md) |
| Hydration und Konsole | hydriert, keine Hydration-Warnungen, keine neuen Konsolen- oder Seitenfehler, Bedienelemente funktionieren | [Hydration-Prüfung](paritaet-hydration-pruefung.md) |
| Bilder | keines defekt, jedes in derselben dargestellten Größe wie bei media | [Bildschirmfotos](paritaet-bildschirmfotos.md) |
| Interaktionen | Load more, Menüs, Suche, Farbmodus und Formulare verhalten sich gleich | [Interaktive Teile](interaktive-teile.md) |

## Schwellen

| Prüfung | Bestanden |
|---|---|
| Body-DOM | `--min` Prozent von `exp:react:parity` (Standard 100); Gates portierter Seiten zielen auf 99,7 oder mehr; CI-Untergrenze 96, Ziel 99,9 |
| Kopfbereich | gleich, abgesehen von der dokumentierten Reihenfolge, die React 19 dem Viewport-Meta gibt |
| Bildschirmfotos | abweichende Pixel innerhalb der Toleranz des Gates: 0,05 bis 0,1 % der Pixel; das Ziel des Inhabers ist 0,1 % |
| Konsole | kein Fehler auf der React-Seite, den media nicht auch hat |

Ein Unterschied wird entweder behoben oder erklärt. „Erklärt“ heißt: eine Ursache, die nicht am Design liegt, etwa der
Aufnahmezeitpunkt eines animierten Bildes oder ein Artefakt des Prüfwerkzeugs, und sie wird mit dem Urteil
festgehalten.

## Wo es läuft

- **Auf einer Testmaschine neben der Site**, nie auf einem Knoten, der Besucher bedient: Ein Test-SSR-Dienst auf
  eigenem Port (`EXP_SSR_WARM=off`, eigenes `EXP_SSR_CACHE_DIR`) rendert die Seiten, die das Gate anfragt, und der
  Browser läuft dort.
- **In der CI**: `parity.yml` der Erweiterung installiert eine ganze Site auf sieben Datenbanken und führt
  `exp:react:parity` gegen eine Seitenauswahl aus ([Parität in der CI](paritaet-ci-workflow.md)).
- **Von Hand**: `./console exp:react:parity` auf der Installation, für eine Seite während der Portierung.

## Ein Gate-Lauf, der Reihe nach

1. Den Dienst aus dem Branch bauen und auf einem Testport starten.
2. Beide Seiten einmal vorwärmen (das erste Rendern nach einem Start wartet auf kalte Kernel-Caches).
3. DOM- und Kopfvergleich für die Seitenauswahl ausführen.
4. Bildschirmfotos, Prüfung ohne JavaScript und Hydration-Prüfung im Browser für dieselbe Auswahl ausführen.
5. Für Seiten mit seitenweisen Sammlungen oder Formularen die Interaktionsprüfungen ausführen.
6. Das Ergebnis pro Seite festhalten: Ähnlichkeiten, Pixelanteile, Konsolenzählungen, Urteil
   ([Ergebnisse festhalten](paritaet-fehlerklassen.md)).
7. Nur ein PASS schaltet die Klasse in `enabledTypes` (oder die Seite in `enabledModules`) ein.

## Siehe auch

- [Parität: der normalisierte DOM-Vergleich](paritaet-dom-vergleich.md)
- [Parität: Bildschirmfotos](paritaet-bildschirmfotos.md)
- [Parität in der CI](paritaet-ci-workflow.md)
- [Paritätsergebnisse festhalten](paritaet-fehlerklassen.md)
- [Einen Seitentyp portieren: die Methode](portieren-ueberblick.md)
