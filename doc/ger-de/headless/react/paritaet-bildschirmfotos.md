# Parität: Bildschirmfotos hell und dunkel bei 375, 768 und 1440

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Zwei Seiten mit gleichem DOM können trotzdem verschieden aussehen: eine fehlende Klasse an einem Wrapper, ein Bild in
anderer Größe, ein Slider in anderem Zustand. Die Bildschirmfoto-Prüfung rendert beide Seiten in einem echten Browser,
ganzseitig, hell und dunkel in drei Breiten, und vergleicht sie Pixel für Pixel. Außerdem prüft sie jedes Bild.

## Die Fälle

| Breite x Höhe | Skalierung | Farbschemata | Steht für |
|---|---|---|---|
| 375 x 812 | 1 | hell, dunkel | Telefone |
| 768 x 1024 | 1 | hell, dunkel | Tablets |
| 1440 x 900 | 1 | hell, dunkel | Desktops |
| 960 x 800 | 2 | hell, dunkel | ein Desktop-Browser mit 200 % Zoom (`exp:react:parity --screens`) |

Das Farbschema ist das `colorScheme` des Browserkontexts; der Farbmodus-Wächter von media und von React wählt das
dunkle Schema dann von selbst. Jeder Fall nimmt von beiden Seiten ein **ganzseitiges** Bildschirmfoto auf.

## Mit exp:react:parity

```bash
cd extension/sevenx_themes_react/ssr && npm i -D playwright && npx playwright install chromium
./console exp:react:parity --url=https://www.example.com/react/ --ssr=http://127.0.0.1:7390 --screens=var/parity-screens
#     screens 1440-light   0.000 % of pixels, first screen 0.000 %
```

Der Befehl führt pro Seite `ssr/scripts/screens.mjs` aus: 1440 mit Skalierung 1 und 960 mit Skalierung 2, hell und
dunkel. Das Skript nimmt außerdem `--widths=375,768,1440` für diese Breiten mit Skalierung 1, hell und dunkel, und
`--tolerance=<percent>` (Standard 0,1). Es gibt pro Fall eine JSON-Zeile aus und endet mit 1, wenn ein Fall über der
Toleranz liegt.

Was das Skript tut, damit die beiden Seiten vergleichbar sind:

- **Service Worker gesperrt** (`serviceWorkers: 'block'`), damit beide Seiten zeigen, was der Server sendet;
- **Cookie-Banner weggeklickt**, indem das Einwilligungs-Cookie `ng-cc-consent=v1.rejected` vor dem Laden gesetzt
  wird;
- die PHP-Seite mit `X-Exp-SSR: off`; die React-Seite wie ausgeliefert oder für die Seite und ihre `/_ssr/`-Assets an
  den Testdienst geleitet (`--ssr`);
- Konsolen- und Seitenfehler der React-Seite pro Fall gesammelt.

## Der Vergleich

Der Pixelvergleich läuft im Browser selbst (Canvas): Beide Bilder werden in Canvas-Flächen der größeren Größe
gezeichnet, und ein Pixel weicht ab, wenn sein Farbabstand über einer Schwelle von 24 liegt. Das Ergebnis ist der
Anteil abweichender Pixel der ganzen Seite, dazu derselbe Wert für den ersten Bildschirm. Eine Seite anderer Höhe
weicht unterhalb der kürzeren in jedem Pixel ab; ein Höhenunterschied fällt also sofort auf.

| Toleranz | Wo |
|---|---|
| 0,1 % der Pixel | der Standard der Bildschirmfoto-Prüfung und das Ziel des Inhabers |
| 0,05 % | strengere Gates für Seitentypen, bei denen alles statisch ist |

## Bilder

Derselbe Browserlauf prüft jedes Bild der React-Seite:

- **keines defekt**: ein `<img>`, dessen `naturalWidth` nach dem Laden 0 ist, ist ein defektes Bild;
- **gleiche dargestellte Größe**: jedes Bild (über sein `src` zugeordnet) hat dieselbe dargestellte Breite und Höhe wie
  bei media.

Ein Größenunterschied bedeutet meist einen anderen Alias oder ein fehlendes `width`/`height`, `srcset` oder `sizes`.

## Einen Fehlschlag lesen

1. Schauen Sie auf den Anteil des ersten Bildschirms: 0 dort und ein Unterschied weiter unten heißt oft, dass ein
   Element anderer Höhe alles darunter verschiebt.
2. Öffnen Sie die beiden PNG-Dateien nebeneinander oder einen Ausschnitt des abweichenden Bereichs.
3. Vergleichen Sie das DOM dieses Bereichs ([DOM-Vergleich](paritaet-dom-vergleich.md)); ein Pixelunterschied ohne
   DOM-Unterschied deutet auf zur Laufzeit ergänzte CSS-Klassen, ein Bild oder den Aufnahmezeitpunkt.
4. Wiederholen Sie den Fall einmal: Animationen und lazy geladene Bilder können eine einzelne Aufnahme verändern. Ein
   Unterschied, der sich nicht wiederholt, wird mit Beleg als Aufnahmezeitpunkt festgehalten.

## Wo es läuft

Auf einer Testmaschine neben der Site, nie auf einem Knoten, der Besucher bedient: Ein vollständiger Lauf bedeutet
mehrere Browser und Hunderte Bildschirmfotos.

## Siehe auch

- [Das Paritäts-Gate](paritaets-gate.md)
- [Parität: Seiten ohne JavaScript](paritaet-ohne-javascript.md)
- [Parität: Hydration- und Konsolenprüfung](paritaet-hydration-pruefung.md)
- [Parität in der CI](paritaet-ci-workflow.md)
