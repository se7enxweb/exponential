---
title: Eine Seite als Gliederung lesen
audience: editor, admin, designer, user
category: publishing
order: 61
summary: Jede Seite der Site öffnet sich unter /layout/set/outline/ als Gliederung: ihre Überschriften, Absätze, Links und Daten als Punkte zum Auf- und Zuklappen, und darunter die Seiten unter ihr, von denen sich jede in ihre eigene Gliederung öffnet. Bedienung mit Maus, Tastatur und ohne JavaScript, und was zu prüfen ist, wenn ein Punkt falsch aussieht.
keywords: Gliederung, Gliederungsbrowser, Outliner, Baum, Inhaltsverzeichnis, Keil, aufklappen, zuklappen, OPML, /layout/set/outline, Layout-Set, Tastatur, exp-no-outline, outline, outline browser, davewiner
type: help
---
# Eine Seite als Gliederung lesen

Jede Seite der Site lässt sich als **Gliederung** lesen: Setzen Sie `/layout/set/outline` vor ihre Adresse.

| Seite | Ihre Gliederung |
| --- | --- |
| `https://example.com/` | `https://example.com/layout/set/outline/` |
| `https://example.com/about` | `https://example.com/layout/set/outline/about` |

Viele Sites haben auf ihren Seiten auch einen Link oder ein Symbol **Gliederungsbrowser** (oft neben Drucken und dem
OPML-Symbol); er öffnet dieselbe Adresse.

## Was Sie sehen

Oben den Namen der Seite, mit Links zu **Die Seite** (die normale Seite) und **OPML** (dieselbe Gliederung als Datei
für Outliner und Feedreader), und die Knöpfe **Alle aufklappen** und **Alle zuklappen**.

Darunter die Gliederung. **Jeder Punkt beginnt geschlossen.** Ein Punkt mit einem Keil (▸) davor enthält mehr:

- die **Überschriften** der Seite, jede mit dem, was ihr auf der Seite folgt;
- **Absätze** und **Listeneinträge**;
- **Links**, die ihre Seiten öffnen;
- **Bilder**, benannt nach ihrer Beschreibung (oder ihrem Dateinamen);
- **Daten**, klein neben dem Punkt, zu dem sie gehören.

Der letzte Punkt, **Seiten unter dieser Seite**, listet die Seiten unterhalb dieser Seite. Öffnen Sie eine, zeigt sie
**ihre eigene Gliederung** (ihre Überschriften, Absätze und Links) und darunter ihre eigenen *Seiten unter dieser
Seite*. So gehen Sie Seite für Seite hinunter; jede lädt beim ersten Öffnen, in einem Augenblick.

Verzierungen der Seite (Menüs, Teilen-Knöpfe, dekorative Bilder, das Kommentarformular) bleiben weg.

## Mit Maus oder Finger

- Klicken Sie den **Keil** oder den Text eines Punkts, der kein Link ist, um ihn zu öffnen oder zu schließen.
- Klicken Sie einen **Link**, um zu dieser Seite zu gehen.
- **Alle aufklappen** öffnet alles, was schon auf dem Bildschirm ist. Seiten, die beim Öffnen laden, bleiben
  geschlossen: Öffnen Sie die gewünschten, dann erneut Alle aufklappen.
- **Alle zuklappen** schließt alles.

Was Sie geöffnet haben, bleibt gemerkt, solange der Tab offen ist: Gehen Sie zu einer Seite und zurück, sind dieselben
Punkte offen.

## Mit der Tastatur

Drücken Sie **Tab**, um in die Gliederung zu gelangen, dann:

| Taste | Wirkung |
| --- | --- |
| Pfeil runter / Pfeil hoch | Nächster / vorheriger Punkt |
| Pfeil rechts | Öffnet den Punkt; auf einem offenen Punkt geht es zu seinem ersten Punkt |
| Pfeil links | Schließt den Punkt; auf einem geschlossenen geht es hinauf zum Punkt, in dem er steht |
| Pos1 / Ende | Erster / letzter Punkt |
| Leertaste | Öffnet oder schließt den Punkt |
| Eingabe | Öffnet den Link des Punkts (oder öffnet und schließt einen Punkt ohne Link) |
| `*` | Öffnet den Punkt und alle Punkte daneben |

Mit **Tab** verlassen Sie die Gliederung wieder. Screenreader nennen die Gliederung als Baum, mit der Ebene jedes
Punkts und ob er offen ist.

## Ohne JavaScript

Die Gliederung funktioniert weiter: Jeder Punkt mit mehr Inhalt öffnet und schließt sich von selbst (Ihr Browser
erledigt das). Eine Seite unter dieser Seite zeigt einen Link **Die Gliederung dieser Seite**, statt sich an Ort und
Stelle zu öffnen; folgen Sie ihm, um hinunterzugehen.

## Eine Gliederung drucken

Drucken Sie die Gliederung mit dem Druckbefehl Ihres Browsers. Alles, was offen ist oder geladen wurde, wird als eine
lange eingerückte Liste gedruckt; Keile und Knöpfe bleiben weg. Für einen Ausdruck der Seite selbst nehmen Sie die
Druckfassung (`/layout/set/print/`, siehe [Eine Seite drucken und ihre Gliederung](drucken-und-gliederungen.md)).

## Wenn etwas falsch aussieht

| Sie sehen | Warum, und was zu tun ist |
| --- | --- |
| Die normale Seite statt der Gliederung | Die Site hat den Gliederungsbrowser abgeschaltet (oder eine ältere Exponential-Version). Fragen Sie die Administration der Site. |
| Einen Punkt „Image“ ohne Beschreibung | Das Bild hat keine Beschreibung (Alternativtext). Bearbeiten Sie den Inhalt und geben Sie dem Bild eine; die Gliederung übernimmt sie. |
| Etwas von der Seite, das nicht in die Gliederung gehört | Ein Designer kann es weglassen: die Klasse `exp-no-outline` oder `StripClasses[]` in `layout.ini [outline]`. |
| Eine bearbeitete Seite zeigt noch die alte Gliederung | Gliederungen werden wie Seiten zwischengespeichert und beim Veröffentlichen erneuert. Laden Sie nach einem Moment neu; bleibt sie alt, bitten Sie die Administration, den Template-Block-Cache zu leeren. |
| „Nichts weiter auf dieser Seite“ | Diese Seite hat keinen eigenen Inhalt, der eine Gliederung ergibt (nur ein Bild, ein Video), und keine Seiten unter sich. |
| Eine Seite unter dieser Seite hat keinen Keil | Die Gliederung reicht eine festgelegte Zahl von Seitenebenen tief (standardmäßig sechs). Öffnen Sie die eigene Gliederung dieser Seite über ihren Link. |

## Für Designer und Entwickler

Einstellungen, Markup und Klassenreferenz, Design-Tokens, hell und dunkel, Template-Overrides, die PHP-Schnittstelle
und der Endpunkt für das Nachladen: [Der Gliederungsbrowser](../funktionen/6.0/gliederungsbrowser.md). Alle Layout-Sets:
[Layout-Sets](../anleitungen/layout-sets.md).
