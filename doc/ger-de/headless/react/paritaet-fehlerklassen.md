# Paritätsergebnisse festhalten: Fehlerklassen und Urteile

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Ein Gate nützt nur, wenn seine Ergebnisse jedes Mal gleich festgehalten werden: welche Seite, welche Prüfung, was
abwich, wer es behebt, und das Urteil. Diese Seite beschreibt das Protokoll, das die React-Portierung führt: drei
Fehlerklassen, eine Fehlertabelle, Gate-Urteile und den QA-Durchlauf, der Fehler auf der ganzen Site findet.

## Drei Klassen

| Klasse | Bedeutung | Wer handelt |
|---|---|---|
| **a** | die Seite wird von PHP beantwortet (`php-fallback`): noch nicht portiert | der Portierungsplan; kein Fehler einer portierten Seite |
| **b** | eine portierte Seite (`react-ssr`) weicht von media ab oder erzeugt Fehler | die React-Portierung: beheben, neu bauen, erneut durch das Gate |
| **c** | eine Regression von media selbst, auf beiden Seiten oder nur auf der PHP-Site sichtbar | media oder der Kernel; React folgt nach der Behebung |

Klasse c zählt: Der Vergleich zweier Renderer findet oft Fehler im Original. Sie werden dort behoben, und die
React-Seite muss dann dem korrigierten Original folgen.

## Die Fehlertabelle

Eine Zeile pro Fehler, mit einer festen ID:

| # | Klasse | Seite | Fehler | Status |
|---|---|---|---|---|
| D1 | b | `/react/` | das Server-HTML trägt die Laufzeitklassen des Sliders; DOM 99,25 %, ohne JavaScript abweichend | BEHOBEN: Startseite DOM 100 %, ohne JS gleich |
| D9 | b, gering | Rich Text in Artikel und Rezept | Anker des Inhaltsverzeichnisses anders nummeriert | BEHOBEN: DOM 100 %, Kopfbereich gleich |
| D14 | b, sichtbar | Landingpages, seitenweise Listenblöcke | „Load more“ ohne Klick-Handler | BEHOBEN: Load more über zwei Runden gleich |
| D15 | c | eine verbotene Adresse (403) | media stellte das Layout der Startseite ohne seinen Fehlerblock dar | in media BEHOBEN; React gleich |

(Die Zeilen sind Beispiele aus dem eigenen Protokoll der Portierung, mit gekürzten Adressen.)

Schreiben Sie den Status mit dem Beleg: dem Gate-Lauf, der ihn nachgewiesen hat, mit seinen Ähnlichkeiten und
Pixelanteilen.

## Urteile

Ein **Urteil** schließt ein Gate für einen Seitentyp oder eine Gruppe von Seiten ab:

```text
G4  verdict  tour, contact, cart (react-ssr)
    PASS: DOM 99.6-100 % (rest = script position, a harness link), screens <= 0.49 %, console 0, hydrated
```

Ein Urteil nennt die Seiten, die Prüfungen, die Zahlen und was der verbleibende Unterschied ist. PASS schaltet die
Seiten ein; FAIL nennt die eröffneten Fehler.

## Der QA-Durchlauf

Neben den Gates einzelner Seitentypen durchläuft ein QA-Durchlauf den React-Siteaccess und vergleicht jede Seite mit
ihrem media-Gegenstück: Status, `X-Exp-Render`, Kopf-Metadaten, das normalisierte DOM von `<main>`, die Linkmengen,
defekte Links und im Browser Konsolenfehler, gescheiterte Anfragen, defekte Bilder, Bildschirmfotos bei 375, 768 und
1440 hell und dunkel, Hydration, ohne JavaScript und bei 375 Menü, Suche und Farbmodus. Jeden Befund ordnet er einer
der drei Klassen zu.

Regeln für den Durchlauf:

- er läuft auf einer eigenen Testmaschine, nie auf einem Knoten, der Besucher bedient;
- der Request Shield prüft neue Clients mit einer Browserprüfung (429); der Durchlauf besteht sie einmal in einem
  Browserkontext und ruft dann über diesen Kontext ab;
- Formulare werden mit Testdaten durchgeklickt (ein Testprodukt, ein Wegwerfkonto), und die Testdaten werden danach
  entfernt.

## Die Abdeckung zählen

Wie viele Seiten der Site React darstellt, ist eine einzelne Zahl, die sich zu verfolgen lohnt: Rufen Sie eine Liste
der Adressen der Site ab, zählen Sie `X-Exp-Render: react-ssr` und gruppieren Sie den Rest nach seinem Ablehnungsgrund
(vom Dienst auf dem Knoten erfragt). Die Gruppen sind der Portierungsplan, die größte zuerst.

## Siehe auch

- [Das Paritäts-Gate](paritaets-gate.md)
- [Parität in der CI](paritaet-ci-workflow.md)
- [Einen Seitentyp portieren: die Methode](portieren-ueberblick.md)
- [Referenz: Ablehnungsgründe](referenz-ablehnungsgruende.md)
