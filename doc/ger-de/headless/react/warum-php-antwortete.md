# Warum antwortete PHP? Den Ablehnungsgrund finden

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Eine Seite unter dem React-Präfix wird vom PHP-Design media beantwortet, sobald der SSR-Dienst sie ablehnt, scheitert
oder nicht erreichbar ist. Das ist so gewollt: Eine teilweise portierte Site ist immer vollständig. Diese Seite zeigt,
wie Sie für eine Seite oder eine ganze Site herausfinden, warum PHP geantwortet hat.

## Schritt 1: bestätigen, dass PHP geantwortet hat

```bash
curl -sI https://www.example.com/react/videos | grep -i '^x-exp-render'
# X-Exp-Render: php-fallback
```

`php-fallback` setzt der Rückfall-Ort der Front (`@exp_ssr_php` von vcc). Das Velocity-Modul `node` bedient die Seite
über seinen normalen Weg ohne diesen Header; achten Sie mit Velocity daher auf das Fehlen von `react-ssr`.

## Schritt 2: den Dienst direkt fragen

Auf dem Knoten, auf dem der Dienst läuft:

```bash
curl -sI http://127.0.0.1:7390/react/videos | grep -iE '^(HTTP|x-exp-ssr|x-exp-ssr-reason)'
# HTTP/1.1 501 Not Implemented
# X-Exp-SSR: pass
# X-Exp-SSR-Reason: not ported: ng_video
```

| Was Sie sehen | Bedeutung |
|---|---|
| `501` mit `X-Exp-SSR: pass` und einem Grund | der Dienst hat die Seite bewusst abgelehnt; der Grund sagt warum |
| `503` mit Grund `error` | das Rendering ist gescheitert; das Protokoll hat den Fehler |
| `200` mit `X-Exp-Render: react-ssr` | der Dienst rendert sie; die Front hat ihn nicht erreicht (Route, Zeitüberschreitung) |
| Verbindung abgelehnt | der Dienst steht |

Antwortet der Dienst direkt mit `200`, liefert die Front aber trotzdem PHP, liegt die Ursache dazwischen: Die Front
gibt nach ihrer Zeitgrenze auf (`node_timeout` von vcc, standardmäßig 5 s; `timeout` von Velocity), oder die Route
leitet den Pfad nicht an den Dienst.

## Schritt 3: den Grund lesen

Die Gründe fallen in fünf Familien; [Referenz: Ablehnungsgründe](referenz-ablehnungsgruende.md) listet jeden einzelnen.

| Familie | Beispiele | Was zu tun ist |
|---|---|---|
| Die Anfrage gehört PHP | `method`, `off`, `query`, `outside prefix`, `view parameters` | nichts: Formulare, `X-Exp-SSR: off`, Query-Strings und seitenweise Adressen gehen an PHP |
| Ein Schalter | `switched off: ng_video`, `module switched off`, `held back: <reason>` | in `site.config.json` einschalten, wenn die Parität bestanden ist |
| Nicht portiert | `not ported: <class>`, `block not ported: list/carousel`, `full view not ported` | die Klasse oder den Block portieren |
| Die API kann es nicht sagen | `no content at the address (...)`, `no layout for the page`, `empty dynamic collection`, `paged collection without total`, `no accountForms` | den Funktionsbereich einschalten, den Kernel aktualisieren oder PHP überlassen |
| Sitzung und Zeit | `session form`, `signed in`, `not signed in`, `no session yet`, `render takes longer than 3500 ms`, `media head unavailable: ...` | für diesen Besucher oder Moment erwartet |

## Eine ganze Site auf einmal

Zählen Sie die Seiten und ihre Gründe: Nehmen Sie eine Liste von Adressen (etwa alle Links der Startseite), fragen Sie
die Front, welcher Renderer jede beantwortet hat, und den Dienst, warum PHP bei den übrigen antwortete.

```bash
while read -r p; do
  r=$(curl -s -o /dev/null -D - "https://www.example.com$p" | tr -d '\r' | sed -n 's/^[Xx]-[Ee]xp-[Rr]ender: //p')
  why=''
  [ "$r" != react-ssr ] && why=$(curl -s -o /dev/null -D - "http://127.0.0.1:7390$p" | tr -d '\r' | sed -n 's/^[Xx]-[Ee]xp-[Ss][Ss][Rr]-[Rr]eason: //p')
  printf '%s\t%s\t%s\n' "${r:-none}" "$p" "$why"
done < paths.txt | sort | tee render-paths.txt
cut -f3 render-paths.txt | sort | uniq -c | sort -rn
```

Das Dienstprotokoll liefert dasselbe über die Zeit, ohne zusätzliche Anfragen:

```bash
jq -r 'select(.pass) | .pass' /var/log/exp-react-ssr/example.log | sort | uniq -c | sort -rn
```

## Der Cache merkt sich Entscheidungen

Eine Ablehnung wird wie eine Seite gecacht: Die nächste Anfrage für die Adresse bekommt dasselbe `pass` aus dem
Seitencache, bis der Eintrag neu gerendert wird. Leeren Sie nach dem Einschalten einer Klasse, damit das Aufwärmen sie
sofort rendert:

```bash
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'
```

Bei Modulseiten und Knotenansichten ist es anders: Eine Seite, die nicht in `enabledModules` steht, geht an PHP, bevor
der Cache gefragt wird.

## Siehe auch

- [Referenz: Ablehnungsgründe](referenz-ablehnungsgruende.md)
- [Fehlersuche: Symptome und Lösungen](fehlersuche.md)
- [Die Schalter](schalter.md)
- [Das Dienstprotokoll](protokolle.md)
