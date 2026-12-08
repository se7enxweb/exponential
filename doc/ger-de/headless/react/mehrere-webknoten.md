# Mehrere Webknoten und Lastverteiler
> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Wie Sie das React-Design auf einer Installation betreiben, die von mehr als einem Webknoten hinter einem Lastverteiler
bedient wird: ein SSR-Dienst je Knoten, gemeinsame API-Antworten in Valkey, Leerungen, die jeden Knoten erreichen,
gleiche Builds, und wie Sie erkennen, welcher Knoten antwortete.

## Ein Dienst je Knoten

Jeder Webknoten betreibt seinen eigenen SSR-Dienst auf seiner eigenen Loopback-Adresse und seine eigene Route mit dem
PHP-Rückfall. Die Dienste sprechen nicht miteinander; jeder hat seinen eigenen Seitencache im Speicher und in
`EXP_SSR_CACHE_DIR`. Ein Knoten, dessen Dienst gestoppt ist, liefert PHP media, daher braucht ein Lastverteiler keine
besondere Health-Regel für Node.

| Gemeinsam für alle Knoten | Je Knoten |
|---|---|
| die Inhalte, die Datenbank, die Caches des Kernels wie eingerichtet | der SSR-Prozess und sein Seitencache |
| der API-Antwortcache, wenn jeder Dienst dieselbe `EXP_SSR_VALKEY_URL` und dasselbe `EXP_SSR_VALKEY_PREFIX` nutzt | `ssr/dist` (muss überall derselbe Build sein) |
| `ssr/site.config.json`, wenn der Installationsbaum abgeglichen wird | die systemd-Unit oder `vcc-node@<site>` von vcc |

## Gemeinsame API-Antworten

```bash
EXP_SSR_VALKEY_URL=redis://10.0.0.5:6379/0
EXP_SSR_VALKEY_PREFIX=expssr:site:
```

Eine Antwort, die ein Knoten geholt hat, ist auf den anderen ein Treffer; eine Leerung auf einem Knoten entfernt sie
überall. Halten Sie die Valkey-Adresse in einem privaten Netz.

## Leerungen, die jeden Knoten erreichen

Der Webhook-Endpunkt des Kernels nennt eine Adresse. Zwei Wege:

1. **Ein Endpunkt je Knoten.** Registrieren Sie für jeden Knoten einen Endpunkt unter einer Adresse, die der Host mit
   dem Cron-Teil `graphqlwebhooks` erreicht. Der Dienst lauscht dann auf dieser privaten Adresse:

   ```bash
   EXP_SSR_LISTEN=10.0.0.11:7390
   EXP_SSR_ALLOW_PUBLIC=1        # nötig für jede Adresse, die nicht Loopback ist
   ```

   ```bash
   ./console exp:graphql:webhooks --add=react_ssr_node1 --url=http://10.0.0.11:7390/_ssr/webhook \
       --events=publish,update,trash,delete,move,hide,reveal,clear,layout.publish --apply
   ```

   Schließen Sie diese Adresse nach außen ab: `/_ssr/purge` hat keine Authentifizierung und setzt darauf, nicht
   erreichbar zu sein.

2. **Ein Endpunkt, die anderen Knoten vom ersten aus geleert.** Registrieren Sie den Webhook für einen Knoten und
   geben Sie dessen Leerung mit `POST /_ssr/purge` (dieselben Tags) aus einem vertrauenswürdigen Skript im privaten
   Netz an die anderen weiter.

Die API-Antworten in Valkey brauchen in beiden Fällen nur eine Leerung; die Seitencaches eine je Knoten.

## Gleiche Builds

Ein anderes `ssr/dist` auf zwei Knoten erzeugt zwei Fassungen derselben Seite, und die Paritätsprüfungen werden
unvorhersehbar. Liefern Sie einen neuen Build an jeden Knoten aus und starten Sie danach jeden Dienst neu:

```bash
vcc node restart <site>                         # vcc, auf jedem Knoten
systemctl restart exp-react-ssr@<site user>     # systemd, auf jedem Knoten
```

`GET /_ssr/health` liefert `version`; vergleichen Sie sie nach dem Ausliefern über alle Knoten. Das vorgebaute Paket
einer Version ist überall dieselbe Datei (ihre SHA-256 steht fest in `ssr/bundle.sha256`).

## Welcher Knoten antwortete

Die eigenen Header des Dienstes nennen den Knoten nicht. Ergänzen Sie in Ihrem Frontend einen Knoten-Header
(zum Beispiel `X-Exp-Node`) und nutzen Sie `X-Request-Id`, die der Dienst in seine Protokollzeile schreibt, um die
Anfrage im Protokoll dieses Knotens zu finden.

```bash
for i in 1 2 3 4 5 6; do curl -sI https://www.example.com/react/ | grep -iE '^(x-exp-node|x-exp-render|x-exp-ssr-cache)'; done
```

## Uhren

Die Signatur `X-Exp-Self` des Request Shield trägt ihre Zeit und gilt zwei Minuten. Lassen Sie NTP auf jedem Knoten
laufen, sonst werden Signaturen abgewiesen und der Shield behandelt den Dienst wie einen Besucher.

## Sitzungen

Seiten für eine Sitzung lesen die Sitzung des Kernels über den Sitzungsendpunkt. Jeder Knoten muss dieselben
Sitzungen sehen (ein gemeinsamer Sitzungsspeicher), wie es die PHP-Site hinter einem Lastverteiler ohnehin verlangt.

## Siehe auch

- [Der API-Antwortcache](api-antwortcache.md)
- [Leeren mit den Webhooks des Kernels](leeren-und-webhooks.md)
- [Betrieb mit vcc](betrieb-mit-vcc.md)
- [Zustand und Überwachung](zustand-und-ueberwachung.md)
- [Auslieferungs-Checkliste](auslieferungs-checkliste.md)
