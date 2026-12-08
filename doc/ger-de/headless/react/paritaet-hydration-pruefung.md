# Parität: Hydration- und Konsolenprüfung

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Eine React-Seite, die richtig aussieht, kann im Browser trotzdem defekt sein: Die Hydration kann gescheitert sein, eine
Komponente kann eine Ausnahme werfen, ein Bedienelement reagiert nicht. Diese Prüfung lädt die React-Seite in einem
echten Browser, sammelt jede Warnung und jeden Fehler, weist nach, dass React die Seite übernommen hat, und bedient die
Elemente im Kopf auf einem Bildschirm in Telefongröße.

## Was gesammelt wird

Für die React-Seite jedes Falls (Breite und Farbschema):

| Quelle | Behalten |
|---|---|
| `console`-Meldungen | Typ `error` und `warning` sowie jede Meldung, die Hydration erwähnt |
| `pageerror` | nicht abgefangene Ausnahmen |
| `react_media: hydration ...` | die behebbaren Hydration-Fehler, die `client.tsx` über `onRecoverableError` protokolliert |

Die eigenen Konsolenfehler von media werden ebenfalls gesammelt, damit das Gate einen neuen Fehler von einem
unterscheiden kann, den media schon hat. Die Bestehensregel lautet: kein Fehler auf der React-Seite, den media nicht
hat, und überhaupt keine Hydration-Warnung.

## Ist die Seite hydriert?

React kennzeichnet die DOM-Knoten, die es verwaltet, mit internen Eigenschaften. Die Prüfung fragt den Browser, ob der
Button des Hauptmenüs eine davon trägt:

```js
() => { const b = document.querySelector('.mainnav-toggle'); return !!b && Object.keys(b).some(k => k.startsWith('__react')); }
```

`false` heißt, dass das Bundle nicht geladen wurde oder die Hydration aufgegeben hat: Schauen Sie auf
`GET /_ssr/health` (`client: true`, wenn das Browser-Bundle vorhanden ist) und im Netzwerk-Panel nach
`<prefix>/_ssr/assets/*.js`.

## Die Bedienelemente bei 375 px

In der Telefonbreite bedient die Prüfung den Kopf auf beiden Seiten und vergleicht das Ergebnis:

1. der **Menü**-Button öffnet die Hauptnavigation (`mainnav-active`) und schließt sie wieder;
2. der **Such**-Umschalter öffnet das Suchfeld (`searchbox-active`, `aria-expanded="true"`) und fokussiert es; die
   Eingabe eines Wortes sendet auf beiden Seiten die Vorschlagsanfrage;
3. der **Farbmodus**-Umschalter wechselt den Farbmodus (`data-exp-theme`, `data-exp-theme-choice`).

## Load more, Runde für Runde

Auf Seiten mit seitenweisen Sammlungen wird jeder sichtbare Link „Load more“ einmal pro Runde geklickt, zwei Runden
lang. Nach jeder Runde wird die Anzahl der Einträge jeder `ajax-collection` (Listeneinträge, Rasterspalten) zwischen
den beiden Seiten verglichen und das Body-DOM (ohne Skripte) mit den DOM-Tokens; die Gates nutzen dafür eine
Untergrenze von 99,7 %.

## Von Hand

```bash
curl -s http://127.0.0.1:7390/_ssr/health        # "client": true
```

Öffnen Sie dann die Seite mit geöffneter Konsole, laden Sie mit abgeschaltetem Cache neu und suchen Sie nach
`react_media: hydration`. Wählen Sie im Elemente-Panel den Menü-Button aus und prüfen Sie seine Eigenschaften auf
einen Schlüssel `__reactFiber...`.

## Häufige Ursachen

| Befund | Ursache | Behebung |
|---|---|---|
| `react_media: hydration` | das erste Rendern im Client weicht von dem des Servers ab | Browserzugriffe in `useEffect` verlegen ([Hydration-Abweichungen](hydration-abweichungen.md)) |
| nicht hydriert, keine Fehler | das Bundle wurde nicht geladen: `<prefix>/_ssr/assets/` nicht an den Dienst geleitet | die Assets an Node leiten |
| ein Fehler nur bei React | eine Komponente wirft in einem Effekt oder Handler | die Komponente korrigieren; den Handler testen |
| ein Fehler auf beiden Seiten | der von media; festhalten, es ist kein React-Fehler | für media melden |

## Siehe auch

- [Interaktive Teile nach der Hydration](interaktive-teile.md)
- [Hydration-Abweichungen](hydration-abweichungen.md)
- [Das Paritäts-Gate](paritaets-gate.md)
- [Parität: Bildschirmfotos](paritaet-bildschirmfotos.md)
