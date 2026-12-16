---
summary: Ein gemessener Plan in kleinen, voneinander unabhängigen Wellen, der jede Sprache von Exponential in den täglichen Gebrauch bringt, Administration, Erweiterungen und Hilfe, damit niemand für die Arbeit mit dem Produkt Englisch braucht; zuerst die Prioritätsgruppe der Herkunftssprachen geflüchteter Kinder in Hamburg.
---
# Übersetzungswellen: jede Sprache in den täglichen Gebrauch

Das Ziel ist, dass jeder Mensch jeden Tag in seiner eigenen Sprache mit Exponential arbeiten kann, ohne je auf
Englisch auszuweichen: in der Administration, in den Erweiterungen, die er benutzt, und in der Hilfe. Diese Seite misst,
wo jede Sprache steht, und teilt die verbleibende Arbeit in **Wellen**. Eine Welle ist eine Sprache und ein
Arbeitspaket, so klein, dass ein Übersetzer (ein Mensch oder ein Agent) sie in einem Zug beginnen und abschließen kann,
jederzeit und unabhängig von jeder anderen Welle.

Die Zahlen und die Warteschlange unten werden aus den Dateien dieser Version erzeugt; der Rest der Seite erklärt, wie
eine Welle gemacht und geprüft wird. Die Sprachen, ihre Locales und ihre Übersetzungen der Administration beschreibt
[Sprachen in Exponential](sprachen.md).

## Inhalt

1. [Der Plan, gemessen](#der-plan-gemessen): [wo jede Sprache steht](#wo-jede-sprache-steht),
   [die Hilfe in Stufen](#die-hilfe-in-stufen), [Sprachen ohne Übersetzung](#sprachen-ohne-übersetzung),
   [die Warteschlange](#die-warteschlange-die-ersten-60-wellen)
2. [Was die Wellen sind](#was-die-wellen-sind)
3. [Die Reihenfolge der Wellen](#die-reihenfolge-der-wellen)
4. [Vor einer Welle: die Voraussetzungen](#vor-einer-welle-die-voraussetzungen)
5. [Wie jede Art von Welle gemacht wird](#wie-jede-art-von-welle-gemacht-wird)
6. [Die Prüfungen nach jeder Welle](#die-prüfungen-nach-jeder-welle)
7. [Fallen](#fallen)
8. [Fertig: täglicher Gebrauch und Ziel](#fertig-täglicher-gebrauch-und-ziel)
9. [Sprecher und Schwierigkeit](#sprecher-und-schwierigkeit)
10. [Diese Seite aktuell halten](#diese-seite-aktuell-halten)

## Der Plan, gemessen

<!-- generated: exp:i18n waves 2026-12-16 (start) -->
**Gemessen am 16. Dezember 2026** mit `./console exp:i18n waves` aus den Dateien dieser Version (ohne Datenbank):

| Was | Umfang |
|---|---:|
| Administration: Texte in `share/translations/untranslated/translation.ts`, in 11 Teilen | **21.465** (144.619 Wörter) |
| Mitgelieferte Erweiterungen (`expimageeditor`, `expworkflow`, `ezjscore`, `ezoe`) | **1.223** Texte |
| Hilfe: Seiten unter `doc/eng-us/` (ohne die erzeugten Beispielseiten) | **6.351** Seiten, 5.845.340 Wörter |
| Hilfe: Tabellen der erzeugten Beispielseiten (`.examples/`) | **4.495** Einträge, 126.360 Wörter |
| Übersetzungen der Administration, davon vollständig | **156**, 3 |
| davon im täglichen Gebrauch (Administration, Erweiterungen und Hilfe des Alltags ≥ 97 %) | **2** |
| Sprachen ohne Übersetzung der Administration ([Liste](#sprachen-ohne-übersetzung)), davon auf einem Branch in Arbeit | **41**, 0 |
| Wellen bis 100 % in jeder Sprache | **36.897** |

### Wo jede Sprache steht

Prozent der Texte (Administration, Erweiterungen) und der Wörter (Hilfe), abgerundet. **Fett**: unter 97 %. „Hilfe des Alltags“ sind die Teile für Redakteure, Benutzer und Administratoren ([Stufen](#die-hilfe-in-stufen)).

| Sprache | Code | Sprecher (Mio.) | Schwierigkeit | Administration | Erweiterungen | Hilfe des Alltags | Hilfe gesamt | Wellen offen | Nächste Welle |
|---|---|---:|:-:|---:|---:|---:|---:|---:|---|
| Afrikaans | `afr-ZA` | 17 | 2 | 99 | **46** | **0** | **0** | 238 | #784 `A01` |
| Akan | `aka-GH` | 11 | 3 | 99 | **46** | **0** | **0** | 238 | #859 `A01` |
| Albanisch | `sqi-AL` | 8 | 2 | 99 | **46** | **0** | **0** | 238 | #856 `A01` |
| Amharisch | `amh-ET` | 60 | 4 | 99 | **46** | **0** | **0** | 238 | #736 `A01` |
| Arabisch | `ara-SA` | 400 | 4 | 99 | **46** | **0** | **0** | 238 | #2 `A01` |
| Aramäisch | `arc-IQ` | < 1 | 5 | 99 | **46** | **0** | **0** | 238 | #1021 `A01` |
| Armenisch | `hye-AM` | 5 | 4 | 99 | **46** | **0** | **0** | 238 | #928 `A01` |
| Aserbaidschanisch | `aze-AZ` | 10 | 3 | 99 | **46** | **0** | **0** | 238 | #865 `A01` |
| Assamesisch | `asm-IN` | 15 | 5 | 99 | **46** | **0** | **0** | 238 | #871 `A01` |
| Asturisch | `ast-ES` | < 1 | 3 | 99 | **46** | **0** | **0** | 238 | #1015 `A01` |
| Bambara | `bam-ML` | 14 | 3 | 99 | **46** | **0** | **0** | 238 | #832 `A01` |
| Baskisch | `eus-ES` | < 1 | 3 | 99 | **46** | **0** | **0** | 238 | #994 `A01` |
| Belarussisch | `bel-BY` | 5 | 4 | 99 | **46** | **0** | **0** | 238 | #931 `A01` |
| Bengalisch | `ben-BD` | 285 | 4 | 99 | **46** | **0** | **0** | 238 | #667 `A01` |
| Bhojpuri | `bho-IN` | 52 | 5 | 99 | **46** | **0** | **0** | 238 | #757 `A01` |
| Birmanisch | `mya-MM` | 43 | 5 | 99 | **46** | **0** | **0** | 238 | #781 `A01` |
| Bodo | `brx-IN` | 2 | 5 | 99 | **46** | **0** | **0** | 238 | #988 `A01` |
| Bosnisch | `bos-BA` | 3 | 3 | 99 | **46** | **0** | **0** | 238 | #946 `A01` |
| Bretonisch | `bre-FR` | < 1 | 4 | 99 | **46** | **0** | **0** | 238 | #1036 `A01` |
| Bulgarisch | `bul-BG` | 8 | 2 | 99 | **46** | **0** | **0** | 238 | #844 `A01` |
| Cebuano | `ceb-PH` | 28 | 3 | 99 | **46** | **0** | **0** | 238 | #769 `A01` |
| Chinesisch (traditionell) | `chi-TW` | 31 | 2 | 99 | **46** | **0** | **0** | 238 | #724 `A01` |
| Chinesisch (vereinfacht) | `chi-CN` | 1.100 | 2 | 99 | **46** | **0** | **0** | 238 | #643 `A01` |
| Dänisch | `dan-DK` | 6 | 1 | 99 | **46** | **0** | **0** | 238 | #817 `A01` |
| Dari (Persisch in Afghanistan) | `fas-AF` | 35 | 4 | 99 | **46** | **0** | **0** | 238 | #775 `A01` |
| Deutsch | `ger-DE` | 135 | 2 | 100 | **89** | 99 | 99 | 11 | #1 `E` |
| Dhivehi | `div-MV` | < 1 | 5 | 99 | **46** | **0** | **0** | 238 | #1027 `A01` |
| Dogri | `doi-IN` | 3 | 5 | 99 | **46** | **0** | **0** | 238 | #970 `A01` |
| Dzongkha | `dzo-BT` | < 1 | 5 | 99 | **46** | **0** | **0** | 238 | #1012 `A01` |
| Englisch (Australien) | `eng-AU` | 1.500 | 1 | 100 | 100 | 100 | 100 | 0 | Quelltexte |
| Englisch (USA) | `eng-US` | 1.500 | 1 | 100 | 100 | 100 | 100 | 0 | Quelltexte |
| Esperanto | `epo-EO` | < 1 | 2 | 99 | **46** | **0** | **0** | 238 | #1039 `A01` |
| Estnisch | `est-EE` | 1 | 3 | 99 | **46** | **0** | **0** | 238 | #979 `A01` |
| Ewe | `ewe-GH` | 5 | 3 | 99 | **46** | **0** | **0** | 238 | #913 `A01` |
| Färöisch | `fao-FO` | < 1 | 4 | 99 | **46** | **0** | **0** | 238 | #1048 `A01` |
| Filipino | `fil-PH` | 83 | 2 | 99 | **46** | **0** | **0** | 238 | #682 `A01` |
| Finnisch | `fin-FI` | 6 | 2 | 99 | **46** | **0** | **0** | 238 | #877 `A01` |
| Französisch | `fre-FR` | 310 | 1 | 99 | **46** | **0** | **0** | 238 | #649 `A01` |
| Fulfulde | `ful-SN` | 37 | 4 | 99 | **46** | **0** | **0** | 238 | #772 `A01` |
| Galicisch | `glg-ES` | 2 | 2 | 99 | **46** | **0** | **0** | 238 | #940 `A01` |
| Georgisch | `kat-GE` | 4 | 4 | 99 | **46** | **0** | **0** | 238 | #958 `A01` |
| Griechisch | `ell-GR` | 13 | 3 | 99 | **46** | **0** | **0** | 238 | #841 `A01` |
| Grönländisch | `kal-GL` | < 1 | 4 | 99 | **46** | **0** | **0** | 238 | #1051 `A01` |
| Guaraní | `grn-PY` | 7 | 4 | 99 | **37** | **0** | **0** | 238 | #916 `A01` |
| Gujarati | `guj-IN` | 62 | 4 | 99 | **46** | **0** | **0** | 238 | #727 `A01` |
| Hausa | `hau-NG` | 94 | 3 | 99 | **46** | **0** | **0** | 238 | #691 `A01` |
| Hawaiisch | `haw-US` | < 1 | 3 | 99 | **46** | **0** | **0** | 238 | #1057 `A01` |
| Hebräisch | `heb-IL` | 9 | 4 | 99 | **46** | **0** | **0** | 238 | #892 `A01` |
| Hindi | `hin-IN` | 610 | 4 | 99 | **46** | **0** | **0** | 238 | #658 `A01` |
| Hulaulá (jüdisches Neuaramäisch) | `huy-IL` | < 1 | 5 | 99 | **46** | **0** | **0** | 238 | #1069 `A01` |
| Igbo | `ibo-NG` | 31 | 3 | 99 | **46** | **0** | **0** | 238 | #760 `A01` |
| Indonesisch | `ind-ID` | 252 | 1 | 99 | **46** | **0** | **0** | 238 | #652 `A01` |
| Irisch | `gle-IE` | 2 | 4 | 99 | **46** | **0** | **0** | 238 | #973 `A01` |
| isiXhosa | `xho-ZA` | 19 | 4 | 99 | **46** | **0** | **0** | 238 | #829 `A01` |
| isiZulu | `zul-ZA` | 28 | 4 | 99 | **46** | **0** | **0** | 238 | #805 `A01` |
| Isländisch | `isl-IS` | < 1 | 3 | 99 | **46** | **0** | **0** | 238 | #1018 `A01` |
| Italienisch | `ita-IT` | 68 | 1 | 99 | **46** | **0** | **0** | 238 | #670 `A01` |
| Japanisch | `jpn-JP` | 123 | 3 | 99 | **46** | **0** | **0** | 238 | #685 `A01` |
| Javanisch | `jav-ID` | 68 | 3 | 99 | **46** | **0** | **0** | 238 | #709 `A01` |
| Jiddisch | `yid-US` | 1 | 5 | 99 | **46** | **0** | **0** | 238 | #1000 `A01` |
| Kabylisch | `kab-DZ` | 5 | 4 | 99 | **46** | **0** | **0** | 238 | #934 `A01` |
| Kannada | `kan-IN` | 59 | 5 | 99 | **46** | **0** | **0** | 238 | #745 `A01` |
| Kasachisch | `kaz-KZ` | 16 | 4 | 99 | **46** | **0** | **0** | 238 | #847 `A01` |
| Kaschmiri | `kas-IN` | 7 | 5 | 99 | **46** | **0** | **0** | 238 | #925 `A01` |
| Katalanisch | `cat-ES` | 10 | 1 | 99 | **46** | **0** | **0** | 238 | #763 `A01` |
| Khmer | `khm-KH` | 18 | 4 | 99 | **46** | **0** | **0** | 238 | #835 `A01` |
| Kikuyu | `kik-KE` | 8 | 4 | 99 | **46** | **0** | **0** | 238 | #901 `A01` |
| Kinyarwanda | `kin-RW` | 15 | 4 | 99 | **46** | **0** | **0** | 238 | #850 `A01` |
| Kirgisisch | `kir-KG` | 5 | 5 | 99 | **46** | **0** | **0** | 238 | #949 `A01` |
| Kirundi | `run-BI` | 12 | 4 | 99 | **46** | **0** | **0** | 238 | #874 `A01` |
| Klingonisch | `tlh-QO` | < 1 | 4 | 99 | **46** | **0** | **0** | 238 | #1078 `A01` |
| Konkani | `kok-IN` | 2 | 5 | 99 | **46** | **0** | **0** | 238 | #976 `A01` |
| Koreanisch | `kor-KR` | 82 | 3 | 99 | **46** | **0** | **0** | 238 | #694 `A01` |
| Koreanisch (Nordkorea, Munhwaŏ) | `kor-KP` | 26 | 3 | 99 | **46** | **0** | **0** | 238 | #778 `A01` |
| Kroatisch | `cro-HR` | 5 | 2 | 99 | **46** | **0** | **0** | 238 | #886 `A01` |
| Kurdisch (Kurmandschi) | `kur-TR` | 16 | 3 | 99 | **46** | **0** | **0** | 238 | #20 `A01` |
| Laotisch | `lao-LA` | 30 | 5 | 99 | **46** | **0** | **0** | 238 | #820 `A01` |
| Latein | `lat-VA` | < 1 | 4 | 99 | **46** | **0** | **0** | 238 | #1072 `A01` |
| Lettisch | `lav-LV` | 2 | 3 | 99 | **46** | **0** | **0** | 238 | #967 `A01` |
| Lingala | `lin-CD` | 40 | 4 | 99 | **46** | **0** | **0** | 238 | #766 `A01` |
| Litauisch | `lit-LT` | 3 | 3 | 99 | **46** | **0** | **0** | 238 | #952 `A01` |
| Luganda | `lug-UG` | 11 | 4 | 99 | **46** | **0** | **0** | 238 | #883 `A01` |
| Luxemburgisch | `ltz-LU` | < 1 | 2 | 99 | **46** | **0** | **0** | 238 | #997 `A01` |
| Maithili | `mai-IN` | 34 | 5 | 99 | **46** | **0** | **0** | 238 | #808 `A01` |
| Malagasy | `mlg-MG` | 25 | 3 | 99 | **46** | **0** | **0** | 238 | #787 `A01` |
| Malaiisch | `msa-MY` | 60 | 1 | 99 | **46** | **0** | **0** | 238 | #673 `A01` |
| Malayalam | `mal-IN` | 37 | 5 | 99 | **46** | **0** | **0** | 238 | #799 `A01` |
| Maltesisch | `mlt-MT` | < 1 | 3 | 99 | **46** | **0** | **0** | 238 | #1003 `A01` |
| Maori | `mri-NZ` | < 1 | 3 | 99 | **46** | **0** | **0** | 238 | #1030 `A01` |
| Marathi | `mar-IN` | 99 | 4 | 99 | **46** | **0** | **0** | 238 | #706 `A01` |
| Marokkanisches Standard-Tamazight | `zgh-MA` | 14 | 5 | 99 | **46** | **0** | **0** | 238 | #880 `A01` |
| Mazedonisch | `mkd-MK` | 2 | 3 | 99 | **46** | **0** | **0** | 238 | #964 `A01` |
| Meitei | `mni-IN` | 2 | 5 | 99 | **46** | **0** | **0** | 238 | #985 `A01` |
| Mongolisch | `mon-MN` | 6 | 5 | 99 | **46** | **0** | **0** | 238 | #943 `A01` |
| Nepali | `nep-NP` | 32 | 4 | 99 | **46** | **0** | **0** | 238 | #790 `A01` |
| Niederländisch | `dut-NL` | 25 | 1 | 99 | **46** | **0** | **0** | 238 | #700 `A01` |
| Niedersorbisch | `dsb-DE` | < 1 | 4 | 99 | **46** | **0** | **0** | 238 | #1066 `A01` |
| Nigerianisches Pidgin | `pcm-NG` | 120 | 3 | 99 | **46** | **0** | **0** | 238 | #688 `A01` |
| Nordsamisch | `sme-NO` | < 1 | 4 | 99 | **46** | **0** | **0** | 238 | #1054 `A01` |
| Norwegisch | `nor-NO` | 5 | 1 | 99 | **46** | **0** | **0** | 238 | #826 `A01` |
| N’Ko | `nqo-GN` | – | 5 | 99 | **46** | **0** | **0** | 238 | #1075 `A01` |
| Obersorbisch | `hsb-DE` | < 1 | 4 | 99 | **46** | **0** | **0** | 238 | #1063 `A01` |
| Okzitanisch | `oci-FR` | < 1 | 3 | 99 | **46** | **0** | **0** | 238 | #1009 `A01` |
| Oriya | `ori-IN` | 40 | 5 | 99 | **46** | **0** | **0** | 238 | #793 `A01` |
| Oromo | `orm-ET` | 45 | 4 | 99 | **46** | **0** | **0** | 238 | #751 `A01` |
| Panjabi | `pan-IN` | 48 | 4 | 99 | **46** | **0** | **0** | 238 | #742 `A01` |
| Paschtu | `pus-AF` | 60 | 5 | 99 | **46** | **0** | **0** | 238 | #17 `A01` |
| Persisch | `fas-IR` | 83 | 4 | 99 | **46** | **0** | **0** | 238 | #14 `A01` |
| Polnisch | `pol-PL` | 40 | 2 | 99 | **46** | **0** | **0** | 238 | #712 `A01` |
| Portugiesisch (Brasilien) | `por-BR` | 215 | 1 | 99 | **46** | **0** | **0** | 238 | #655 `A01` |
| Portugiesisch (Portugal) | `por-PT` | 50 | 1 | 99 | **46** | **0** | **0** | 238 | #679 `A01` |
| Quechua | `que-PE` | 8 | 4 | 99 | **46** | **0** | **0** | 238 | #904 `A01` |
| Rätoromanisch | `roh-CH` | < 1 | 3 | 99 | **46** | **0** | **0** | 238 | #1045 `A01` |
| Rumänisch | `ron-RO` | 25 | 1 | 99 | **46** | **0** | **0** | 238 | #703 `A01` |
| Russisch | `rus-RU` | 255 | 3 | 99 | **46** | **0** | **0** | 238 | #11 `A01` |
| Sanskrit | `san-IN` | < 1 | 5 | 99 | **46** | **0** | **0** | 238 | #1060 `A01` |
| Santali | `sat-IN` | 8 | 5 | 99 | **46** | **0** | **0** | 238 | #919 `A01` |
| Schottisch-Gälisch | `gla-GB` | < 1 | 4 | 99 | **46** | **0** | **0** | 238 | #1042 `A01` |
| Schwedisch | `swe-SE` | 13 | 1 | 99 | **46** | **0** | **0** | 238 | #739 `A01` |
| Serbisch (kyrillisch) | `srp-RS` | 10 | 4 | 99 | **46** | **0** | **0** | 238 | #889 `A01` |
| Serbisch (lateinisch) | `ser-SR` | 10 | 3 | 99 | **46** | **0** | **0** | 238 | #868 `A01` |
| Shona | `sna-ZW` | 15 | 4 | 99 | **46** | **0** | **0** | 238 | #853 `A01` |
| Sindhi | `snd-PK` | 34 | 5 | 99 | **46** | **0** | **0** | 238 | #811 `A01` |
| Singhalesisch | `sin-LK` | 18 | 4 | 99 | **46** | **0** | **0** | 238 | #838 `A01` |
| Slowakisch | `slk-SK` | 7 | 2 | 99 | **46** | **0** | **0** | 238 | #862 `A01` |
| Slowenisch | `slv-SI` | 3 | 3 | 99 | **46** | **0** | **0** | 238 | #961 `A01` |
| Somali | `som-SO` | 24 | 3 | 99 | **46** | **0** | **0** | 238 | #796 `A01` |
| Spanisch (Mexiko) | `esl-MX` | 130 | 1 | 99 | **46** | **0** | **0** | 238 | #661 `A01` |
| Spanisch (Spanien) | `esl-ES` | 430 | 1 | 99 | **46** | **0** | **0** | 238 | #646 `A01` |
| Sundanesisch | `sun-ID` | 32 | 3 | 99 | **46** | **0** | **0** | 238 | #754 `A01` |
| Swahili | `swa-KE` | 80 | 3 | 99 | **46** | **0** | **0** | 238 | #697 `A01` |
| Syrisch (Aramäisch) | `syr-IQ` | < 1 | 5 | 99 | **46** | **0** | **0** | 238 | #1024 `A01` |
| Tadschikisch | `tgk-TJ` | 9 | 4 | 99 | **46** | **0** | **0** | 238 | #895 `A01` |
| Tamil | `tam-IN` | 87 | 5 | 99 | **46** | **0** | **0** | 238 | #721 `A01` |
| Tatarisch | `tat-RU` | 5 | 5 | 99 | **46** | **0** | **0** | 238 | #955 `A01` |
| Telugu | `tel-IN` | 96 | 5 | 99 | **46** | **0** | **0** | 238 | #715 `A01` |
| Thai | `tha-TH` | 61 | 4 | 99 | **46** | **0** | **0** | 238 | #733 `A01` |
| Tibetisch | `bod-CN` | 6 | 5 | 99 | **46** | **0** | **0** | 238 | #937 `A01` |
| Tigrinya | `tir-ET` | 10 | 5 | 99 | **46** | **0** | **0** | 238 | #907 `A01` |
| Tongaisch | `ton-TO` | < 1 | 3 | 99 | **46** | **0** | **0** | 238 | #1033 `A01` |
| Tschechisch | `cze-CZ` | 11 | 2 | 99 | **46** | **0** | **0** | 238 | #823 `A01` |
| Tschetschenisch | `che-RU` | 2 | 5 | 99 | **46** | **0** | **0** | 238 | #982 `A01` |
| Türkisch | `tur-TR` | 90 | 2 | 99 | **46** | **0** | **0** | 238 | #5 `A01` |
| Turkmenisch | `tuk-TM` | 7 | 4 | 99 | **46** | **0** | **0** | 238 | #910 `A01` |
| Uigurisch | `uig-CN` | 11 | 5 | 99 | **46** | **0** | **0** | 238 | #898 `A01` |
| Ukrainisch | `ukr-UA` | 39 | 3 | 99 | **46** | **0** | **0** | 238 | #8 `A01` |
| Ungarisch | `hun-HU` | 13 | 2 | 99 | **46** | **0** | **0** | 238 | #814 `A01` |
| Urdu | `urd-PK` | 232 | 4 | 99 | **46** | **0** | **0** | 238 | #676 `A01` |
| Usbekisch | `uzb-UZ` | 35 | 3 | 99 | **46** | **0** | **0** | 238 | #748 `A01` |
| Vietnamesisch | `vie-VN` | 86 | 1 | 99 | **46** | **0** | **0** | 238 | #664 `A01` |
| Walisisch | `cym-GB` | < 1 | 3 | 99 | **46** | **0** | **0** | 238 | #991 `A01` |
| Westfriesisch | `fry-NL` | < 1 | 3 | 99 | **46** | **0** | **0** | 238 | #1006 `A01` |
| Westpanjabi | `pnb-PK` | 90 | 5 | 99 | **46** | **0** | **0** | 238 | #718 `A01` |
| Wolof | `wol-SN` | 22 | 3 | 99 | **46** | **0** | **0** | 238 | #802 `A01` |
| Yoruba | `yor-NG` | 46 | 3 | 99 | **46** | **0** | **0** | 238 | #730 `A01` |
| Zentralkurdisch (Sorani) | `ckb-IQ` | 7 | 5 | 99 | **46** | **0** | **0** | 238 | #922 `A01` |

### Die Hilfe in Stufen

| Stufe | Abschnitte | Seiten | Wörter | Teile |
|---|---|---:|---:|---:|
| Alltag: Redakteure, Benutzer, Anleitungen für Administratoren | `help`, `help/manual`, `help/non-technical-people`, `guides`, `help/book-learning`, `help/book-building-a-site` | 395 | 529.812 | 20 |
| Produkt- und Zielgruppen-Leitfäden | `install`, `features`, `competition`, `headless`, `help/adopters`, `help/advocates`, `help/business`, `help/businesses` und 30 weitere | 4.110 | 3.400.790 | 135 |
| Entwicklerreferenz | `help/extension-development`, `help/template-language`, `help/template-operators`, `help/build-two-ways`, `help/php-developers`, `help/cms-developers`, `help/dxp-developers`, `help/software-engineers` und 12 weitere | 1.846 | 1.914.738 | 74 |
| Tabellen der erzeugten Beispiele | `examples` | 4.495 Einträge | 126.360 | 5 |

<details><summary>Die 234 Teile der Hilfe</summary>

| Teil | Stufe | Seiten | Wörter | Erste … letzte Seite |
|---|---|---:|---:|---|
| `H-help-01` | daily | 12 | 46.643 | `help/README.md` … `help/demo-mode.md` |
| `H-help-02` | daily | 13 | 17.792 | `help/develop-with-git.md` … `help/maintaining-help-topics.md` |
| `H-help-03` | daily | 13 | 15.990 | `help/managing-members.md` … `help/searching.md` |
| `H-help-04` | daily | 13 | 34.850 | `help/security-hardening.md` … `help/why-exponential-supports-php-7-4.md` |
| `H-help-manual-01` | daily | 44 | 17.659 | `help/manual/README.md` … `help/manual/how-do-i-let-a-translator-edit-one-language.md` |
| `H-help-manual-02` | daily | 44 | 18.763 | `help/manual/how-do-i-move-a-user-to-another-group.md` … `help/manual/why-does-search-not-find-an-item.md` |
| `H-help-non-technical-people` | daily | 48 | 28.376 | `help/non-technical-people/a-website-without-hosting-costs.md` … `help/non-technical-people/words/the-site-and-the-administration.md` |
| `H-guides-01` | daily | 15 | 43.072 | `guides/README.md` … `guides/content-languages.md` |
| `H-guides-02` | daily | 15 | 29.726 | `guides/content-model-and-editing.md` … `guides/from-static-html-to-exponential-and-back.md` |
| `H-guides-03` | daily | 15 | 26.146 | `guides/getting-started.md` … `guides/mail-preferences-administrator.md` |
| `H-guides-04` | daily | 15 | 34.343 | `guides/mail-preferences-developer.md` … `guides/missing-files.md` |
| `H-guides-05` | daily | 15 | 37.376 | `guides/notifications-administrator.md` … `guides/roles-and-policies.md` |
| `H-guides-06` | daily | 16 | 43.588 | `guides/rss-feeds.md` … `guides/smarty-templates-security.md` |
| `H-guides-07` | daily | 15 | 19.846 | `guides/smarty-templates-troubleshooting.md` … `guides/system-information.md` |
| `H-guides-08` | daily | 15 | 23.258 | `guides/template-conversion.md` … `guides/twig-templates-operator-reference.md` |
| `H-guides-09` | daily | 15 | 23.053 | `guides/twig-templates-operators.md` … `guides/upgrading-with-xne.md` |
| `H-guides-10` | daily | 15 | 20.996 | `guides/upgrading.md` … `guides/varnish/purging-tags-urls-and-bans.md` |
| `H-guides-11` | daily | 16 | 23.971 | `guides/varnish/security.md` … `guides/your-devices-and-sessions.md` |
| `H-help-book-learning` | daily | 31 | 18.901 | `help/book-learning/README.md` … `help/book-learning/workflows-and-triggers.md` |
| `H-help-book-building-a-site` | daily | 10 | 5.463 | `help/book-building-a-site/README.md` … `help/book-building-a-site/your-first-static-site-in-15-minutes.md` |
| `H-install-01` | guides | 7 | 39.229 | `install/01-introduction.md` … `install/07-console-install.md` |
| `H-install-02` | guides | 7 | 62.916 | `install/08-serving-the-site.md` … `install/14-migrating-from-4x.md` |
| `H-install-03` | guides | 7 | 39.898 | `install/15-migrating-from-5x-legacy.md` … `install/migration/checklist.md` |
| `H-install-04` | guides | 7 | 8.467 | `install/migration/coldfusion-apps.md` … `install/migration/exponential-platform-legacy.md` |
| `H-install-05` | guides | 7 | 8.006 | `install/migration/exponential-platform-nexus.md` … `install/migration/magento.md` |
| `H-install-06` | guides | 7 | 5.299 | `install/migration/older-releases.md` … `install/migration/wordpress.md` |
| `H-features-01` | guides | 18 | 32.937 | `features/4.7/cluster_events.md` … `features/6.0/admin4l.md` |
| `H-features-02` | guides | 19 | 39.688 | `features/6.0/adminneo-database-manager.md` … `features/6.0/content-edit-locks.md` |
| `H-features-03` | guides | 19 | 36.535 | `features/6.0/content-finder.md` … `features/6.0/dfs-s3-backend.md` |
| `H-features-04` | guides | 18 | 23.459 | `features/6.0/dispatch-cluster-file-handler.md` … `features/6.0/extensions/bcgooglesitemaps.md` |
| `H-features-05` | guides | 19 | 14.971 | `features/6.0/extensions/bcwebsitestatistics.md` … `features/6.0/extensions/ezie.md` |
| `H-features-06` | guides | 19 | 15.009 | `features/6.0/extensions/ezjscore.md` … `features/6.0/extensions/ngclasslist.md` |
| `H-features-07` | guides | 19 | 18.850 | `features/6.0/extensions/ngsymfonytools.md` … `features/6.0/front-design-switch.md` |
| `H-features-08` | guides | 18 | 64.202 | `features/6.0/graph-databases.md` … `features/6.0/libsql-database-driver.md` |
| `H-features-09` | guides | 19 | 28.501 | `features/6.0/log-rotation.md` … `features/6.0/multisite-cross-site-links.md` |
| `H-features-10` | guides | 19 | 26.330 | `features/6.0/my-orders.md` … `features/6.0/password-change-at-next-sign-in.md` |
| `H-features-11` | guides | 19 | 31.908 | `features/6.0/pdf-export.md` … `features/6.0/quick-location-buttons.md` |
| `H-features-12` | guides | 18 | 21.996 | `features/6.0/rad-tools.md` … `features/6.0/role-policy-order.md` |
| `H-features-13` | guides | 19 | 28.665 | `features/6.0/rss-podcast-and-feed-list.md` … `features/6.0/subitems-copy-selected.md` |
| `H-features-14` | guides | 19 | 26.991 | `features/6.0/subitems-table-options.md` … `features/6.0/user-notifications.md` |
| `H-features-15` | guides | 19 | 24.280 | `features/6.0/user-sessions.md` … `features/6.0/website-sidebar.md` |
| `H-competition` | guides | 4 | 13.376 | `competition/README.md` … `competition/proprietary-dxp-and-saas.md` |
| `H-headless-01` | guides | 28 | 44.888 | `headless/README.md` … `headless/layouts.md` |
| `H-headless-02` | guides | 28 | 23.912 | `headless/links.md` … `headless/react/glossary.md` |
| `H-headless-03` | guides | 28 | 15.632 | `headless/react/graphql-page-query.md` … `headless/react/porting-step-by-step.md` |
| `H-headless-04` | guides | 28 | 15.883 | `headless/react/prebuilt-bundle.md` … `headless/react/session-pages.md` |
| `H-headless-05` | guides | 29 | 27.047 | `headless/react/several-web-nodes.md` … `headless/workflows.md` |
| `H-help-adopters` | guides | 47 | 17.007 | `help/adopters/adopters-checklists.md` … `help/adopters/what-adoption-means.md` |
| `H-help-advocates-01` | guides | 48 | 29.533 | `help/advocates/7x-and-the-foundation-for-advocates.md` … `help/advocates/proposing-a-contribution-sprint.md` |
| `H-help-advocates-02` | guides | 48 | 29.674 | `help/advocates/proposing-a-meetup.md` … `help/advocates/your-first-week-as-an-advocate.md` |
| `H-help-business-01` | guides | 6 | 15.686 | `help/business/brand-and-naming-rules.md` … `help/business/feature-highlights-for-customers.md` |
| `H-help-business-02` | guides | 6 | 15.336 | `help/business/growing-the-community.md` … `help/business/who-exponential-is-for.md` |
| `H-help-businesses-01` | guides | 27 | 26.727 | `help/businesses/associations/README.md` … `help/businesses/costs/worked-example-intranet.md` |
| `H-help-businesses-02` | guides | 27 | 26.081 | `help/businesses/costs/worked-example-nonprofit.md` … `help/businesses/libraries/catalog-planning.md` |
| `H-help-businesses-03` | guides | 27 | 26.349 | `help/businesses/libraries/catalog-search.md` … `help/businesses/mobile-and-headless/selling-through-networks-and-partners.md` |
| `H-help-businesses-04` | guides | 27 | 27.151 | `help/businesses/multilingual/README.md` … `help/businesses/newsletters/queue-delivery.md` |
| `H-help-businesses-05` | guides | 27 | 30.420 | `help/businesses/newsletters/sign-up-consent-and-graphql.md` … `help/businesses/reliability/reliability-scorecard.md` |
| `H-help-businesses-06` | guides | 27 | 28.158 | `help/businesses/reliability/restore-drills.md` … `help/businesses/stores/payment-gateways-for-businesses.md` |
| `H-help-businesses-07` | guides | 27 | 22.334 | `help/businesses/stores/paypal-payments.md` … `help/businesses/why-businesses-rely-on-exponential.md` |
| `H-help-community` | guides | 53 | 27.434 | `help/community/a-free-site-for-your-user-group.md` … `help/community/your-first-week-in-the-community.md` |
| `H-help-creators-01` | guides | 47 | 23.738 | `help/creators/app-creators/access-control-in-code.md` … `help/creators/app-creators/remote-services-expservices.md` |
| `H-help-creators-02` | guides | 47 | 26.355 | `help/creators/app-creators/rest-api.md` … `help/creators/website-creators/member-registration-and-areas.md` |
| `H-help-creators-03` | guides | 47 | 29.080 | `help/creators/website-creators/menus-and-navigation.md` … `help/creators/website-creators/your-first-site-step-by-step.md` |
| `H-help-customers-01` | guides | 37 | 25.803 | `help/customers/commerce/README.md` … `help/customers/day-to-day/analytics-and-what-to-measure.md` |
| `H-help-customers-02` | guides | 38 | 26.709 | `help/customers/day-to-day/approvals-and-review.md` … `help/customers/growth/rss-and-podcast-feeds.md` |
| `H-help-customers-03` | guides | 38 | 24.975 | `help/customers/growth/using-ai-drafts-responsibly.md` … `help/customers/partners-and-hosts/who-does-what.md` |
| `H-help-customers-04` | guides | 38 | 22.272 | `help/customers/partners-and-hosts/working-with-7x-and-the-project.md` … `help/customers/what-you-own.md` |
| `H-help-designers-01` | guides | 64 | 28.898 | `help/designers/README.md` … `help/designers/extensions/install-and-changelog-files.md` |
| `H-help-designers-02` | guides | 64 | 24.228 | `help/designers/extensions/installing-your-package-on-a-test-site.md` … `help/designers/sales/contracts-and-terms.md` |
| `H-help-designers-03` | guides | 64 | 25.247 | `help/designers/sales/custom-theme-services.md` … `help/designers/templates/if-and-conditions.md` |
| `H-help-designers-04` | guides | 64 | 27.116 | `help/designers/templates/include.md` … `help/designers/theme-design/color-contrast.md` |
| `H-help-designers-05` | guides | 65 | 39.286 | `help/designers/theme-design/csp-safe-design.md` … `help/designers/theme-design/what-a-design-is.md` |
| `H-help-e-commerce-01` | guides | 26 | 17.960 | `help/e-commerce/catalog/README.md` … `help/e-commerce/operations/analytics-for-stores.md` |
| `H-help-e-commerce-02` | guides | 27 | 18.329 | `help/e-commerce/operations/commerce-audit-trail.md` … `help/e-commerce/settings/workflow-ini-for-the-shop.md` |
| `H-help-ecosystem` | guides | 45 | 19.307 | `help/ecosystem/a-short-history-of-the-ecosystem.md` … `help/ecosystem/what-the-ecosystem-is.md` |
| `H-help-government-01` | guides | 53 | 32.975 | `help/government/accessibility/README.md` … `help/government/building/documents-and-publications/pdf-export.md` |
| `H-help-government-02` | guides | 53 | 24.753 | `help/government/building/documents-and-publications/versions-of-documents.md` … `help/government/building/news-and-alerts/README.md` |
| `H-help-government-03` | guides | 53 | 28.389 | `help/government/building/news-and-alerts/archive-and-expiry.md` … `help/government/checklists/quarterly-access-review.md` |
| `H-help-government-04` | guides | 53 | 31.760 | `help/government/checklists/records-checklist.md` … `help/government/languages/redirecting-to-the-visitors-language.md` |
| `H-help-government-05` | guides | 53 | 34.251 | `help/government/languages/removing-a-translation-safely.md` … `help/government/levels/parliaments/structure-sections-and-roles.md` |
| `H-help-government-06` | guides | 53 | 35.497 | `help/government/levels/parliaments/what-it-publishes.md` … `help/government/operations/availability/database-high-availability.md` |
| `H-help-government-07` | guides | 53 | 39.369 | `help/government/operations/availability/high-availability-overview.md` … `help/government/operations/incidents/data-breach-notification-framing.md` |
| `H-help-government-08` | guides | 53 | 34.626 | `help/government/operations/incidents/database-unreachable.md` … `help/government/privacy/README.md` |
| `H-help-government-09` | guides | 53 | 32.256 | `help/government/privacy/analytics.md` … `help/government/procurement/exit-plans/lock-in-clauses-to-avoid.md` |
| `H-help-government-10` | guides | 53 | 34.464 | `help/government/procurement/exit-plans/personal-data-at-exit.md` … `help/government/procurement/total-cost-of-ownership/staff-and-skills.md` |
| `H-help-government-11` | guides | 53 | 30.520 | `help/government/procurement/total-cost-of-ownership/support-contracts.md` … `help/government/security/file-uploads-and-svg.md` |
| `H-help-government-12` | guides | 53 | 32.034 | `help/government/security/forwarding-audit-to-a-siem.md` … `help/government/tasks/compliance/add-security-txt.md` |
| `H-help-government-13` | guides | 53 | 19.562 | `help/government/tasks/compliance/add-your-own-words-to-the-weak-password-list.md` … `help/government/tasks/operations/bring-the-site-back-online.md` |
| `H-help-government-14` | guides | 53 | 23.514 | `help/government/tasks/operations/check-file-and-directory-permissions.md` … `help/government/tasks/people-and-permissions/keep-editors-out-of-the-admin-siteaccess.md` |
| `H-help-government-15` | guides | 53 | 25.206 | `help/government/tasks/people-and-permissions/let-a-contractor-edit-only-one-folder.md` … `help/government/tasks/publishing/find-and-fix-broken-links.md` |
| `H-help-government-16` | guides | 53 | 24.198 | `help/government/tasks/publishing/follow-changes-with-notifications.md` … `help/government/tasks/sites-and-languages/connect-staff-sign-in-to-ldap.md` |
| `H-help-government-17` | guides | 53 | 21.481 | `help/government/tasks/sites-and-languages/export-a-list-of-content-as-csv.md` … `help/government/transparency-and-foi/withdrawing-and-correcting-published-information.md` |
| `H-help-hosting-01` | guides | 24 | 25.778 | `help/hosting/basics/README.md` … `help/hosting/business/marketing-exponential-hosting.md` |
| `H-help-hosting-02` | guides | 24 | 23.376 | `help/hosting/business/partner-programs.md` … `help/hosting/models/managed-hosting.md` |
| `H-help-hosting-03` | guides | 24 | 32.309 | `help/hosting/models/platform-as-a-service.md` … `help/hosting/operations/storage-layout.md` |
| `H-help-hosting-04` | guides | 24 | 29.942 | `help/hosting/operations/system-card-for-hosts.md` … `help/hosting/performance/varnish-and-reverse-proxies.md` |
| `H-help-hosting-05` | guides | 24 | 22.770 | `help/hosting/performance/velocity-response-cache.md` … `help/hosting/security/demo-mode-for-hosts.md` |
| `H-help-hosting-06` | guides | 24 | 32.685 | `help/hosting/security/first-sign-in-and-default-passwords.md` … `help/hosting/static-publishing-and-your-hosting.md` |
| `H-help-individuals-01` | guides | 28 | 20.557 | `help/individuals/blogs/README.md` … `help/individuals/individuals-reading-path.md` |
| `H-help-individuals-02` | guides | 28 | 21.329 | `help/individuals/individuals-start-here.md` … `help/individuals/your-personal-site-for-free.md` |
| `H-help-leadership-01` | guides | 9 | 19.977 | `help/leadership/accessibility-security-and-compliance-checklists.md` … `help/leadership/planning-an-exponential-project.md` |
| `H-help-leadership-02` | guides | 9 | 20.262 | `help/leadership/project-managers-start-here.md` … `help/leadership/working-with-the-community.md` |
| `H-help-local-businesses-01` | guides | 28 | 18.013 | `help/local-businesses/a-fast-free-brochure-site-for-your-business.md` … `help/local-businesses/getting-started/working-with-a-local-partner-or-freelancer.md` |
| `H-help-local-businesses-02` | guides | 28 | 19.105 | `help/local-businesses/local-businesses-faq.md` … `help/local-businesses/templates/website-brief-for-a-local-business.md` |
| `H-help-migrations-01` | guides | 22 | 20.689 | `help/migrations/README.md` … `help/migrations/recipes/coming-from-sql-update-files.md` |
| `H-help-migrations-02` | guides | 23 | 21.913 | `help/migrations/recipes/create-or-change-a-content-class.md` … `help/migrations/when-a-migration-fails.md` |
| `H-help-non-profits-01` | guides | 28 | 19.186 | `help/non-profits/a-free-website-for-your-nonprofit.md` … `help/non-profits/non-profits-faq.md` |
| `H-help-non-profits-02` | guides | 28 | 19.746 | `help/non-profits/non-profits-glossary.md` … `help/non-profits/volunteers/volunteers-as-editors.md` |
| `H-help-partners-01` | guides | 37 | 15.758 | `help/partners/application-checklist.md` … `help/partners/partner-faq.md` |
| `H-help-partners-02` | guides | 38 | 17.508 | `help/partners/partner-glossary.md` … `help/partners/your-partner-page.md` |
| `H-help-podcasters-01` | guides | 24 | 17.308 | `help/podcasters/a-release-calendar.md` … `help/podcasters/podcaster-checklists.md` |
| `H-help-podcasters-02` | guides | 24 | 18.399 | `help/podcasters/podcaster-faq.md` … `help/podcasters/writing-show-notes.md` |
| `H-help-press-01` | guides | 38 | 28.043 | `help/press/7x-for-reporters.md` … `help/press/fact-checking-guide.md` |
| `H-help-press-02` | guides | 38 | 25.330 | `help/press/fact-sheet-for-journalists.md` … `help/press/reporter-faq.md` |
| `H-help-press-03` | guides | 38 | 24.043 | `help/press/requesting-an-interview.md` … `help/press/story-online-editor-tinymce-8.md` |
| `H-help-press-04` | guides | 38 | 25.354 | `help/press/story-open-source-and-licenses.md` … `help/press/writing-about-the-ez-publish-years.md` |
| `H-help-project` | guides | 12 | 16.272 | `help/project/README.md` … `help/project/roadmap.md` |
| `H-help-react` | guides | 72 | 18.749 | `help/react/README.md` … `help/react/write-the-site-settings-exp-react-config.md` |
| `H-help-request-shield` | guides | 11 | 13.585 | `help/request-shield/README.md` … `help/request-shield/under-velocity.md` |
| `H-help-resellers-01` | guides | 26 | 17.393 | `help/resellers/basics/choosing-a-partner-level.md` … `help/resellers/offers/demo-sites.md` |
| `H-help-resellers-02` | guides | 27 | 18.553 | `help/resellers/offers/e-commerce-offers.md` … `help/resellers/sales/sales-process.md` |
| `H-help-site-packages-01` | guides | 26 | 27.331 | `help/site-packages/README.md` … `help/site-packages/cjw-multisite/the-cjw-themes-jumper-extension.md` |
| `H-help-site-packages-02` | guides | 26 | 29.251 | `help/site-packages/cjw-multisite/the-demo-content-package.md` … `help/site-packages/requirements/the-requirements-checklist.md` |
| `H-help-site-packages-03` | guides | 26 | 26.810 | `help/site-packages/requirements/thumbnails-and-screenshots.md` … `help/site-packages/your-own/versioning-your-own-packages.md` |
| `H-help-sponsors` | guides | 11 | 5.286 | `help/sponsors/7x-the-first-sponsor.md` … `help/sponsors/what-sponsorship-funds.md` |
| `H-help-static-publishing` | guides | 25 | 13.270 | `help/static-publishing/README.md` … `help/static-publishing/who-may-publish-roles-and-policies.md` |
| `H-help-students-01` | guides | 28 | 21.903 | `help/students/asking-for-help-and-study-groups.md` … `help/students/project-05-a-multilingual-site.md` |
| `H-help-students-02` | guides | 28 | 22.761 | `help/students/project-06-search-that-finds-the-right-things.md` … `help/students/your-first-site-three-ways.md` |
| `H-help-supporters` | guides | 12 | 5.725 | `help/supporters/advocacy.md` … `help/supporters/ways-to-support-exponential.md` |
| `H-help-theme-designers-01` | guides | 22 | 18.799 | `help/theme-designers/building-a-portfolio-and-getting-work.md` … `help/theme-designers/designing-view-modes.md` |
| `H-help-theme-designers-02` | guides | 22 | 18.841 | `help/theme-designers/designing-with-real-content.md` … `help/theme-designers/your-first-day-as-a-theme-designer.md` |
| `H-help-trainers-01` | guides | 31 | 31.213 | `help/trainers/assessments/README.md` … `help/trainers/assessments/module-05-newsletter-and-migration/README.md` |
| `H-help-trainers-02` | guides | 32 | 32.178 | `help/trainers/assessments/module-05-newsletter-and-migration/migration-practical-task.md` … `help/trainers/developers/module-03-designs-overrides-and-debugging/the-design-chain.md` |
| `H-help-trainers-03` | guides | 31 | 29.233 | `help/trainers/developers/module-04-content-classes-and-datatypes/README.md` … `help/trainers/developers/module-09-the-console-and-persistent-objects/sql-safely-with-ezdb.md` |
| `H-help-trainers-04` | guides | 32 | 30.155 | `help/trainers/developers/module-09-the-console-and-persistent-objects/the-console.md` … `help/trainers/editors-101/module-04-the-online-editor/README.md` |
| `H-help-trainers-05` | guides | 32 | 29.014 | `help/trainers/editors-101/module-04-the-online-editor/embeds-tables-and-choosing-the-editor.md` … `help/trainers/editors-201/module-03-organizing-content/README.md` |
| `H-help-trainers-06` | guides | 31 | 26.155 | `help/trainers/editors-201/module-03-organizing-content/large-operations-and-the-trash.md` … `help/trainers/exponential-intelligence/module-02-the-intelligence-tab/keeping-sending-and-discarding-drafts.md` |
| `H-help-trainers-07` | guides | 32 | 29.476 | `help/trainers/exponential-intelligence/module-03-the-edit-form/README.md` … `help/trainers/hosting-operations/module-03-databases/README.md` |
| `H-help-trainers-08` | guides | 31 | 30.410 | `help/trainers/hosting-operations/module-03-databases/choosing-a-database.md` … `help/trainers/layouts/module-01-introducing-layouts/the-five-ideas.md` |
| `H-help-trainers-09` | guides | 32 | 26.649 | `help/trainers/layouts/module-02-layouts-and-layout-types/README.md` … `help/trainers/migration/module-01-planning-a-migration/phases-and-the-checklist.md` |
| `H-help-trainers-10` | guides | 32 | 32.671 | `help/trainers/migration/module-01-planning-a-migration/rehearsal-cut-over-and-rollback.md` … `help/trainers/multisite-and-packages/module-01-siteaccesses-for-several-sites/a-siteaccess-per-language.md` |
| `H-help-trainers-11` | guides | 31 | 35.773 | `help/trainers/multisite-and-packages/module-01-siteaccesses-for-several-sites/adding-a-second-site.md` … `help/trainers/newsletter/README.md` |
| `H-help-trainers-12` | guides | 32 | 31.603 | `help/trainers/newsletter/module-01-getting-started/README.md` … `help/trainers/search/module-01-how-search-works/where-people-search.md` |
| `H-help-trainers-13` | guides | 31 | 30.709 | `help/trainers/search/module-02-indexing/README.md` … `help/trainers/site-administrators/module-02-users-and-groups/passwords-resets-and-lockouts.md` |
| `H-help-trainers-14` | guides | 32 | 32.767 | `help/trainers/site-administrators/module-02-users-and-groups/unactivated-users-and-account-checks.md` … `help/trainers/site-administrators/module-08-security/README.md` |
| `H-help-trainers-15` | guides | 32 | 35.241 | `help/trainers/site-administrators/module-08-security/content-security-policy.md` … `help/trainers/theme-designers/module-03-stylesheets-and-scripts/listing-files-in-design-ini.md` |
| `H-help-trainers-16` | guides | 31 | 30.780 | `help/trainers/theme-designers/module-03-stylesheets-and-scripts/ready-for-a-content-security-policy.md` … `help/trainers/train-the-trainer/module-01-preparing-to-teach/the-help-center-as-your-textbook.md` |
| `H-help-trainers-17` | guides | 32 | 22.473 | `help/trainers/train-the-trainer/module-01-preparing-to-teach/your-material-and-the-gfdl.md` … `help/trainers/train-the-trainer/module-06-assessment-and-follow-up/certificates-of-attendance.md` |
| `H-help-trainers-18` | guides | 32 | 19.671 | `help/trainers/train-the-trainer/module-06-assessment-and-follow-up/checking-understanding-during-class.md` … `help/trainers/workshops/module-05-capstone-projects/multilingual-event-site.md` |
| `H-help-user-management-from-the-console` | guides | 20 | 7.857 | `help/user-management-from-the-console/README.md` … `help/user-management-from-the-console/when-a-command-fails.md` |
| `H-reference` | guides | 1 | 1.858 | `reference/template-check-rules.md` |
| `H-root-01` | guides | 4 | 17.606 | `COMMUNITY.md` … `DISTRIBUTIONS.md` |
| `H-root-02` | guides | 5 | 21.107 | `EXTENDING.md` … `INTEGRATING.md` |
| `H-root-03` | guides | 5 | 18.351 | `INTRODUCING.md` … `UNINSTALL.md` |
| `H-root-04` | guides | 5 | 39.008 | `UPDATE.md` … `languages.md` |
| `H-help-extension-development-01` | reference | 43 | 36.609 | `help/extension-development/README.md` … `help/extension-development/part-2-builder/the-exp-ini-command.md` |
| `H-help-extension-development-02` | reference | 43 | 25.707 | `help/extension-development/part-2-builder/view-modes-for-builders.md` … `help/extension-development/part-3-extension-developer/tutorials/by-hand-custom-tag.md` |
| `H-help-extension-development-03` | reference | 43 | 28.812 | `help/extension-development/part-3-extension-developer/tutorials/by-hand-datatype.md` … `help/extension-development/part-4-upgrading/old-jquery-to-jquery-4.md` |
| `H-help-extension-development-04` | reference | 43 | 30.286 | `help/extension-development/part-4-upgrading/php-8-1-to-8-5-deprecations.md` … `help/extension-development/part-7-releasing/github-releases-and-release-notes.md` |
| `H-help-extension-development-05` | reference | 44 | 24.730 | `help/extension-development/part-7-releasing/packages-ezpkg.md` … `help/extension-development/reading-paths.md` |
| `H-help-template-language-01` | reference | 16 | 18.348 | `help/template-language/README.md` … `help/template-language/moving-from-tpl-to-twig.md` |
| `H-help-template-language-02` | reference | 17 | 17.554 | `help/template-language/namespaces.md` … `help/template-language/what-the-template-language-is.md` |
| `H-help-template-operators-01` | reference | 24 | 24.150 | `help/template-operators/README.md` … `help/template-operators/menu-and-tree-operators.md` |
| `H-help-template-operators-02` | reference | 24 | 30.407 | `help/template-operators/newsletter-operators.md` … `help/template-operators/url-operators.md` |
| `H-help-build-two-ways-01` | reference | 83 | 27.828 | `help/build-two-ways/README.md` … `help/build-two-ways/examples/maintain/add-a-recipe-to-the-index.md` |
| `H-help-build-two-ways-02` | reference | 83 | 20.834 | `help/build-two-ways/examples/maintain/adjust-spacing.md` … `help/build-two-ways/examples/plan/inventory-from-the-console.md` |
| `H-help-build-two-ways-03` | reference | 84 | 30.664 | `help/build-two-ways/examples/plan/inventory-page-types.md` … `help/build-two-ways/your-own-design-extension.md` |
| `H-help-php-developers-01` | reference | 28 | 23.844 | `help/php-developers/a-php-development-checkout.md` … `help/php-developers/php-developer-faq.md` |
| `H-help-php-developers-02` | reference | 28 | 21.661 | `help/php-developers/php-developer-reading-path.md` … `help/php-developers/writing-migrations-in-php.md` |
| `H-help-cms-developers-01` | reference | 25 | 24.087 | `help/cms-developers/accessibility.md` … `help/cms-developers/headless-delivery.md` |
| `H-help-cms-developers-02` | reference | 26 | 23.222 | `help/cms-developers/images-and-image-aliases.md` … `help/cms-developers/workflows-and-triggers.md` |
| `H-help-dxp-developers` | reference | 52 | 27.721 | `help/dxp-developers/application-cache-and-redis.md` … `help/dxp-developers/what-the-dxp-ships-and-what-it-does-not.md` |
| `H-help-software-engineers-01` | reference | 26 | 19.475 | `help/software-engineers/api-design-rest-ezjscore-headless.md` … `help/software-engineers/http-security-csp-and-proxies.md` |
| `H-help-software-engineers-02` | reference | 26 | 21.772 | `help/software-engineers/i18n-and-right-to-left.md` … `help/software-engineers/writing-portable-sql.md` |
| `H-help-web-framework-developers-01` | reference | 27 | 18.673 | `help/web-framework-developers/authentication-and-sessions.md` … `help/web-framework-developers/migrations-and-dba-schema-files.md` |
| `H-help-web-framework-developers-02` | reference | 28 | 19.511 | `help/web-framework-developers/mixing-exponential-and-a-framework.md` … `help/web-framework-developers/your-first-module-step-by-step.md` |
| `H-help-mobile-app-developers-01` | reference | 27 | 15.978 | `help/mobile-app-developers/auth/README.md` … `help/mobile-app-developers/media-and-images/images-in-rest-answers.md` |
| `H-help-mobile-app-developers-02` | reference | 28 | 18.421 | `help/mobile-app-developers/mobile-app-developers-faq.md` … `help/mobile-app-developers/which-api-for-your-app.md` |
| `H-help-database-administrators-01` | reference | 24 | 20.809 | `help/database-administrators/applying-the-6-0-15-database-update.md` … `help/database-administrators/mysql-read-replicas.md` |
| `H-help-database-administrators-02` | reference | 25 | 22.586 | `help/database-administrators/oracle-connections-and-tuning.md` … `help/database-administrators/upgrades-and-sql-update-files.md` |
| `H-help-ai-agents-01` | reference | 24 | 16.482 | `help/ai-agents/agentic-workflows/README.md` … `help/ai-agents/expai/chains-and-queued-work.md` |
| `H-help-ai-agents-02` | reference | 24 | 18.527 | `help/ai-agents/expai/configuring-a-provider.md` … `help/ai-agents/which-path-fits-your-task.md` |
| `H-help-bundlers-01` | reference | 27 | 19.576 | `help/bundlers/adding-and-removing-extensions.md` … `help/bundlers/hosting-panel-installers.md` |
| `H-help-bundlers-02` | reference | 28 | 20.759 | `help/bundlers/integrity-checks.md` … `help/bundlers/your-own-package-server.md` |
| `H-help-integrators-01` | reference | 28 | 22.024 | `help/integrators/ai-job-queue-and-mcp.md` … `help/integrators/interface-specification-template.md` |
| `H-help-integrators-02` | reference | 29 | 24.568 | `help/integrators/login-handlers-ldap-and-textfile.md` … `help/integrators/writing-an-import-script.md` |
| `H-help-sqli-import` | reference | 6 | 6.974 | `help/sqli-import/README.md` … `help/sqli-import/upgrading-from-1x.md` |
| `H-specifications-01` | reference | 14 | 19.328 | `specifications/6.0/README.md` … `specifications/6.0/help-content-package.md` |
| `H-specifications-02` | reference | 15 | 26.116 | `specifications/6.0/help-standards.md` … `specifications/6.0/platform-package-map.md` |
| `H-specifications-03` | reference | 15 | 25.270 | `specifications/6.0/platform-sqlite-installer.md` … `specifications/6.0/xrowextract.md` |
| `H-standards-01` | reference | 18 | 35.003 | `standards/README.md` … `standards/patterns/area-extension-bcgooglesitemaps.md` |
| `H-standards-02` | reference | 18 | 21.769 | `standards/patterns/area-extension-bcwebsitestatistics.md` … `standards/patterns/area-extension-explayouts-content-browser.md` |
| `H-standards-03` | reference | 19 | 15.548 | `standards/patterns/area-extension-explayouts-core.md` … `standards/patterns/area-extension-ezautosave.md` |
| `H-standards-04` | reference | 18 | 10.141 | `standards/patterns/area-extension-ezdemo.md` … `standards/patterns/area-extension-ezprestapiprovider.md` |
| `H-standards-05` | reference | 19 | 10.278 | `standards/patterns/area-extension-ezssp.md` … `standards/patterns/area-extension-sevenx-themes-super.md` |
| `H-standards-06` | reference | 18 | 21.979 | `standards/patterns/area-extension-sqliimport.md` … `standards/patterns/area-kernel-classes-datatable.md` |
| `H-standards-07` | reference | 19 | 10.021 | `standards/patterns/area-kernel-classes-datatypes.md` … `standards/patterns/area-kernel-classes-secrets.md` |
| `H-standards-08` | reference | 18 | 23.028 | `standards/patterns/area-kernel-classes-shopaccounthandlers.md` … `standards/patterns/area-kernel-private-classes-httpcache.md` |
| `H-standards-09` | reference | 19 | 21.656 | `standards/patterns/area-kernel-private-classes-requestrules.md` … `standards/patterns/area-lib-eztemplate.md` |
| `H-standards-10` | reference | 18 | 90.563 | `standards/patterns/area-lib-ezutils.md` … `standards/patterns/module-view.md` |
| `H-standards-11` | reference | 19 | 58.416 | `standards/patterns/observer.md` … `standards/web-platform.md` |
| `H-bc-01` | reference | 11 | 43.488 | `bc/5.90/README.md` … `bc/6.0/admin4-styling.md` |
| `H-bc-02` | reference | 12 | 68.355 | `bc/6.0/admin4l.md` … `bc/6.0/cache-until.md` |
| `H-bc-03` | reference | 12 | 30.614 | `bc/6.0/ci.md` … `bc/6.0/debug-bar.md` |
| `H-bc-04` | reference | 11 | 17.765 | `bc/6.0/demo-mode.md` … `bc/6.0/ezoe-tinymce8.md` |
| `H-bc-05` | reference | 12 | 30.362 | `bc/6.0/ezpsessionhandlerdb-php8-bugfix-and-tests.md` … `bc/6.0/image-aliases-on-demand.md` |
| `H-bc-06` | reference | 12 | 16.768 | `bc/6.0/image-focal-point.md` … `bc/6.0/love/FAQ.md` |
| `H-bc-07` | reference | 11 | 17.268 | `bc/6.0/love/FEATURES.md` … `bc/6.0/mail-preferences.md` |
| `H-bc-08` | reference | 12 | 15.976 | `bc/6.0/mail-transport-hardening.md` … `bc/6.0/package-json-format.md` |
| `H-bc-09` | reference | 12 | 17.098 | `bc/6.0/page-anchors.md` … `bc/6.0/phpunitv13forPHP841.md` |
| `H-bc-10` | reference | 11 | 34.036 | `bc/6.0/platform-package-forks-and-command-renames.md` … `bc/6.0/response-cache-and-navigation.md` |
| `H-bc-11` | reference | 12 | 19.486 | `bc/6.0/rest-cors.md` … `bc/6.0/sqlite-transactions.md` |
| `H-bc-12` | reference | 12 | 27.576 | `bc/6.0/static-cache-defaults.md` … `bc/6.0/user-password-change.md` |
| `H-bc-13` | reference | 12 | 26.113 | `bc/6.0/velocity-engine-upgrade-notes.md` … `bc/6.0/yui-removal.md` |
| `H-history-01` | reference | 23 | 9.704 | `history/2023/2023-12.md` … `history/2025/2025-09.md` |
| `H-history-02` | reference | 24 | 42.499 | `history/2025/2025-10.md` … `history/ecosystem/adminneo.md` |
| `H-history-03` | reference | 24 | 20.859 | `history/ecosystem/cjw-exponential-platform-nexus.md` … `history/ecosystem/ezplatform-query-fieldtype.md` |
| `H-history-04` | reference | 24 | 11.149 | `history/ecosystem/ezplatform-richtext.md` … `history/ecosystem/months/2021-10.md` |
| `H-history-05` | reference | 24 | 9.108 | `history/ecosystem/months/2021-11.md` … `history/ecosystem/months/2024-10.md` |
| `H-history-06` | reference | 24 | 19.259 | `history/ecosystem/months/2024-11.md` … `history/ecosystem/oss-skeleton.md` |
| `H-history-07` | reference | 24 | 20.766 | `history/ecosystem/oss.md` … `history/extensions/ezjscore.md` |
| `H-history-08` | reference | 24 | 18.075 | `history/extensions/ezmbpaex.md` … `history/extensions/months/2024-08.md` |
| `H-history-09` | reference | 24 | 24.372 | `history/extensions/months/2024-09.md` … `history/extensions/sevenx_valkey_cache.md` |
| `H-history-10` | reference | 24 | 73.419 | `history/extensions/swark.md` … `history/ledger/exp_enhanced_link.md` |
| `H-history-11` | reference | 24 | 79.951 | `history/ledger/explayouts_ui.md` … `history/ledger/ezoe.md` |
| `H-history-12` | reference | 24 | 7.378 | `history/ledger/ezpaypal.md` … `history/ledger/eztags.md` |
| `H-history-13` | reference | 24 | 33.737 | `history/ledger/ezupdate.md` … `history/ledger/recaptcha.md` |
| `H-history-14` | reference | 24 | 40.503 | `history/ledger/sevenx-recipes.md` … `history/velocity/installers-and-packages.md` |
| `H-examples` | reference | 29 | 27.339 | `examples/README.md` … `examples/web-servers/velocity.md` |
| `X01` | tables | 1.142 Einträge | 26.189 | `descriptions/01-command-accesscheck.json` … `descriptions/05-ini-settings-content-ini.json` |
| `X02` | tables | 598 Einträge | 26.292 | `descriptions/06-ini-settings-debugbar-ini.json` … `descriptions/08-ini-settings-package-ini.json` |
| `X03` | tables | 694 Einträge | 29.995 | `descriptions/09-ini-settings-site-ini.json` … `descriptions/12-shell-checkcalltimeref.json` |
| `X04` | tables | 1.378 Einträge | 29.063 | `descriptions/13-command-exptemplateconvert.json` … `descriptions/37-help-left-menu-2026-11-04.json` |
| `X05` | tables | 683 Einträge | 14.821 | `descriptions/38-help-examples-catch-up-2026-11-05.json` … `strings.json` |

</details>

<details><summary>Die 11 Teile des Administrationskatalogs</summary>

| Teil | Texte | Wörter | Kontexte (erster … letzter) |
|---|---:|---:|---|
| `A01` | 1.984 | 12.470 | `contentstructuremenu/show_content_structure` … `design/admin/error/shop` |
| `A02` | 1.926 | 11.400 | `design/admin/ezinfo/about` … `design/admin/pdf/edit` |
| `A03` | 1.948 | 12.917 | `design/admin/pdf/list` … `design/admin/setup/extensions` |
| `A04` | 1.972 | 20.876 | `design/admin/setup/info` … `design/admin/setup/rad/override` |
| `A05` | 1.998 | 14.899 | `design/admin/setup/rad/settings` … `design/admin/visual/templateview` |
| `A06` | 1.998 | 9.072 | `design/admin/visual/toolbar` … `design/standard/section` |
| `A07` | 1.934 | 13.742 | `design/standard/setup` … `kernel/collaboration` |
| `A08` | 1.844 | 13.117 | `kernel/content` … `kernel/contentfinder` |
| `A09` | 1.953 | 10.385 | `design/admin/audit` … `design/admin/mailpreferences` |
| `A10` | 1.953 | 13.339 | `design/standard/mailpreferences` … `kernel/user/security/mail` |
| `A11` | 1.955 | 12.402 | `design/admin/graphql` … `kernel/usernotification` |

</details>

### Sprachen ohne Übersetzung

Die Sprachen der mitgelieferten Locales, die die Administration auf Englisch zeigt, die Sprachen, die auf einem Branch übersetzt werden, und Sprachen mit fünf Millionen Sprechern oder mehr, für die es noch keine Locale gibt (der Code ist ein Vorschlag). Sortiert nach Sprechern je Schwierigkeitspunkt.

| Sprache | Code | Sprecher (Mio.) | Schrift | Richtung | Schwierigkeit | Stand |
|---|---|---:|---|---|:-:|---|
| Haitianisch | `hat-HT` | 13 | Latn | LTR | 2 | neue Locale, Welle #171 |
| Saraiki | `skr-PK` | 26 | Arab | RTL | 5 | neue Locale, Welle #183 |
| Setswana | `tsn-ZA` | 14 | Latn | LTR | 3 | neue Locale, Welle #195 |
| Dioula | `dyu-CI` | 12 | Latn | LTR | 3 | neue Locale, Welle #207 |
| Chichewa | `nya-MW` | 15 | Latn | LTR | 4 | neue Locale, Welle #219 |
| Nord-Sotho | `nso-ZA` | 14 | Latn | LTR | 4 | neue Locale, Welle #231 |
| Sesotho | `sot-ZA` | 14 | Latn | LTR | 4 | neue Locale, Welle #243 |
| Mòoré | `mos-BF` | 10 | Latn | LTR | 3 | neue Locale, Welle #255 |
| Südaserbaidschanisch | `azb-IR` | 15 | Arab | RTL | 5 | neue Locale, Welle #267 |
| Kanuri | `kau-NG` | 10 | Latn | LTR | 4 | neue Locale, Welle #279 |
| Makua | `vmw-MZ` | 9 | Latn | LTR | 4 | neue Locale, Welle #291 |
| Kikongo | `kon-CD` | 7 | Latn | LTR | 4 | neue Locale, Welle #303 |
| Luhya | `luy-KE` | 7 | Latn | LTR | 4 | neue Locale, Welle #315 |
| Xitsonga | `tso-ZA` | 7 | Latn | LTR | 4 | neue Locale, Welle #327 |
| Umbundu | `umb-AO` | 7 | Latn | LTR | 4 | neue Locale, Welle #339 |
| Luo | `luo-KE` | 5 | Latn | LTR | 3 | neue Locale, Welle #351 |
| Sango | `sag-CF` | 5 | Latn | LTR | 3 | neue Locale, Welle #363 |
| Belutschisch | `bal-PK` | 8 | Arab | RTL | 5 | neue Locale, Welle #375 |
| Kalenjin | `kln-KE` | 6 | Latn | LTR | 4 | neue Locale, Welle #387 |
| Tshiluba | `lua-CD` | 6 | Latn | LTR | 4 | neue Locale, Welle #399 |
| Sukuma | `suk-TZ` | 5 | Latn | LTR | 4 | neue Locale, Welle #411 |
| ale-US | `ale-US` | – | Latn | LTR | 3 | Welle #423 |
| arn-CL | `arn-CL` | – | Latn | LTR | 3 | Welle #434 |
| aym-BO | `aym-BO` | – | Latn | LTR | 3 | Welle #445 |
| chr-US | `chr-US` | – | Latn | LTR | 3 | Welle #456 |
| cre-CA | `cre-CA` | – | Latn | LTR | 3 | Welle #467 |
| ems-US | `ems-US` | – | Latn | LTR | 3 | Welle #478 |
| esu-US | `esu-US` | – | Latn | LTR | 3 | Welle #489 |
| gwi-US | `gwi-US` | – | Latn | LTR | 3 | Welle #500 |
| hai-US | `hai-US` | – | Latn | LTR | 3 | Welle #511 |
| iku-CA | `iku-CA` | – | Latn | LTR | 3 | Welle #522 |
| ipk-US | `ipk-US` | – | Latn | LTR | 3 | Welle #533 |
| lkt-US | `lkt-US` | – | Latn | LTR | 3 | Welle #544 |
| moh-CA | `moh-CA` | – | Latn | LTR | 3 | Welle #555 |
| nah-MX | `nah-MX` | – | Latn | LTR | 3 | Welle #566 |
| nav-US | `nav-US` | – | Latn | LTR | 3 | Welle #577 |
| oji-CA | `oji-CA` | – | Latn | LTR | 3 | Welle #588 |
| quc-GT | `quc-GT` | – | Latn | LTR | 3 | Welle #599 |
| tli-US | `tli-US` | – | Latn | LTR | 3 | Welle #610 |
| tsi-US | `tsi-US` | – | Latn | LTR | 3 | Welle #621 |
| yua-MX | `yua-MX` | – | Latn | LTR | 3 | Welle #632 |

### Die Warteschlange: die ersten 60 Wellen

| Phase | Wellen |
|---|---:|
| 1. Kataloge der Prioritätsgruppe | 22 |
| 2. Deutsch: Hilfe des Alltags | 1 |
| 3. Hilfe des Alltags der Prioritätsgruppe | 147 |
| 4. Neue Übersetzungen | 472 |
| 5. Erweiterungen der übrigen Sprachen | 438 |
| 6. Hilfe des Alltags der übrigen Sprachen | 3.066 |
| 7. Übrige Hilfe der Prioritätsgruppe | 1.507 |
| 8. Übrige Hilfe der übrigen Sprachen | 31.244 |

| # | Welle | Sprache | Arbeitspaket | Umfang (offen) | Schwierigkeit | Voraussetzungen |
|---:|---|---|---|---|:-:|---|
| 1 | `ger-DE/E` | Deutsch | Mitgelieferte Erweiterungen | 135 von 1.223 Texten | 2 | `GUIDE.md` |
| 2 | `ara-SA/A01` | Arabisch | Administration, Teil A01 | 20 von 1.984 Texten | 4 | `GUIDE.md`, RTL |
| 3 | `ara-SA/A08` | Arabisch | Administration, Teil A08 | 19 von 1.844 Texten | 4 | `GUIDE.md`, RTL |
| 4 | `ara-SA/E` | Arabisch | Mitgelieferte Erweiterungen | 661 von 1.223 Texten | 4 | `GUIDE.md`, RTL |
| 5 | `tur-TR/A01` | Türkisch | Administration, Teil A01 | 20 von 1.984 Texten | 2 | `GUIDE.md` |
| 6 | `tur-TR/A08` | Türkisch | Administration, Teil A08 | 19 von 1.844 Texten | 2 | `GUIDE.md` |
| 7 | `tur-TR/E` | Türkisch | Mitgelieferte Erweiterungen | 661 von 1.223 Texten | 2 | `GUIDE.md` |
| 8 | `ukr-UA/A01` | Ukrainisch | Administration, Teil A01 | 20 von 1.984 Texten | 3 | `GUIDE.md` |
| 9 | `ukr-UA/A08` | Ukrainisch | Administration, Teil A08 | 19 von 1.844 Texten | 3 | `GUIDE.md` |
| 10 | `ukr-UA/E` | Ukrainisch | Mitgelieferte Erweiterungen | 661 von 1.223 Texten | 3 | `GUIDE.md` |
| 11 | `rus-RU/A01` | Russisch | Administration, Teil A01 | 20 von 1.984 Texten | 3 | `GUIDE.md` |
| 12 | `rus-RU/A08` | Russisch | Administration, Teil A08 | 19 von 1.844 Texten | 3 | `GUIDE.md` |
| 13 | `rus-RU/E` | Russisch | Mitgelieferte Erweiterungen | 661 von 1.223 Texten | 3 | `GUIDE.md` |
| 14 | `fas-IR/A01` | Persisch | Administration, Teil A01 | 20 von 1.984 Texten | 4 | `GUIDE.md`, RTL |
| 15 | `fas-IR/A08` | Persisch | Administration, Teil A08 | 19 von 1.844 Texten | 4 | `GUIDE.md`, RTL |
| 16 | `fas-IR/E` | Persisch | Mitgelieferte Erweiterungen | 661 von 1.223 Texten | 4 | `GUIDE.md`, RTL |
| 17 | `pus-AF/A01` | Paschtu | Administration, Teil A01 | 20 von 1.984 Texten | 5 | `GUIDE.md`, RTL |
| 18 | `pus-AF/A08` | Paschtu | Administration, Teil A08 | 19 von 1.844 Texten | 5 | `GUIDE.md`, RTL |
| 19 | `pus-AF/E` | Paschtu | Mitgelieferte Erweiterungen | 661 von 1.223 Texten | 5 | `GUIDE.md`, RTL |
| 20 | `kur-TR/A01` | Kurdisch (Kurmandschi) | Administration, Teil A01 | 20 von 1.984 Texten | 3 | `GUIDE.md` |
| 21 | `kur-TR/A08` | Kurdisch (Kurmandschi) | Administration, Teil A08 | 19 von 1.844 Texten | 3 | `GUIDE.md` |
| 22 | `kur-TR/E` | Kurdisch (Kurmandschi) | Mitgelieferte Erweiterungen | 661 von 1.223 Texten | 3 | `GUIDE.md` |
| 23 | `ger-DE/H-guides-10` | Deutsch | Hilfe `H-guides-10` | 15 Seiten, 1.680 Wörter | 2 | `GUIDE.md`, Wellen `S` und Administration |
| 24 | `ara-SA/S` | Arabisch | Hilfe einrichten | klein | 4 | `GUIDE.md`, RTL, PDF-Schrift Arab |
| 25 | `tur-TR/S` | Türkisch | Hilfe einrichten | klein | 2 | `GUIDE.md` |
| 26 | `ukr-UA/S` | Ukrainisch | Hilfe einrichten | klein | 3 | `GUIDE.md` |
| 27 | `rus-RU/S` | Russisch | Hilfe einrichten | klein | 3 | `GUIDE.md` |
| 28 | `fas-IR/S` | Persisch | Hilfe einrichten | klein | 4 | `GUIDE.md`, RTL, PDF-Schrift Arab |
| 29 | `pus-AF/S` | Paschtu | Hilfe einrichten | klein | 5 | `GUIDE.md`, RTL, PDF-Schrift Arab |
| 30 | `kur-TR/S` | Kurdisch (Kurmandschi) | Hilfe einrichten | klein | 3 | `GUIDE.md` |
| 31 | `ara-SA/H-help-01` | Arabisch | Hilfe `H-help-01` | 12 Seiten, 46.643 Wörter | 4 | `GUIDE.md`, RTL, PDF-Schrift Arab, Wellen `S` und Administration |
| 32 | `tur-TR/H-help-01` | Türkisch | Hilfe `H-help-01` | 12 Seiten, 46.643 Wörter | 2 | `GUIDE.md`, Wellen `S` und Administration |
| 33 | `ukr-UA/H-help-01` | Ukrainisch | Hilfe `H-help-01` | 12 Seiten, 46.643 Wörter | 3 | `GUIDE.md`, Wellen `S` und Administration |
| 34 | `rus-RU/H-help-01` | Russisch | Hilfe `H-help-01` | 12 Seiten, 46.643 Wörter | 3 | `GUIDE.md`, Wellen `S` und Administration |
| 35 | `fas-IR/H-help-01` | Persisch | Hilfe `H-help-01` | 12 Seiten, 46.643 Wörter | 4 | `GUIDE.md`, RTL, PDF-Schrift Arab, Wellen `S` und Administration |
| 36 | `pus-AF/H-help-01` | Paschtu | Hilfe `H-help-01` | 12 Seiten, 46.643 Wörter | 5 | `GUIDE.md`, RTL, PDF-Schrift Arab, Wellen `S` und Administration |
| 37 | `kur-TR/H-help-01` | Kurdisch (Kurmandschi) | Hilfe `H-help-01` | 12 Seiten, 46.643 Wörter | 3 | `GUIDE.md`, Wellen `S` und Administration |
| 38 | `ara-SA/H-help-02` | Arabisch | Hilfe `H-help-02` | 13 Seiten, 17.792 Wörter | 4 | `GUIDE.md`, RTL, PDF-Schrift Arab, Wellen `S` und Administration |
| 39 | `tur-TR/H-help-02` | Türkisch | Hilfe `H-help-02` | 13 Seiten, 17.792 Wörter | 2 | `GUIDE.md`, Wellen `S` und Administration |
| 40 | `ukr-UA/H-help-02` | Ukrainisch | Hilfe `H-help-02` | 13 Seiten, 17.792 Wörter | 3 | `GUIDE.md`, Wellen `S` und Administration |
| 41 | `rus-RU/H-help-02` | Russisch | Hilfe `H-help-02` | 13 Seiten, 17.792 Wörter | 3 | `GUIDE.md`, Wellen `S` und Administration |
| 42 | `fas-IR/H-help-02` | Persisch | Hilfe `H-help-02` | 13 Seiten, 17.792 Wörter | 4 | `GUIDE.md`, RTL, PDF-Schrift Arab, Wellen `S` und Administration |
| 43 | `pus-AF/H-help-02` | Paschtu | Hilfe `H-help-02` | 13 Seiten, 17.792 Wörter | 5 | `GUIDE.md`, RTL, PDF-Schrift Arab, Wellen `S` und Administration |
| 44 | `kur-TR/H-help-02` | Kurdisch (Kurmandschi) | Hilfe `H-help-02` | 13 Seiten, 17.792 Wörter | 3 | `GUIDE.md`, Wellen `S` und Administration |
| 45 | `ara-SA/H-help-03` | Arabisch | Hilfe `H-help-03` | 13 Seiten, 15.990 Wörter | 4 | `GUIDE.md`, RTL, PDF-Schrift Arab, Wellen `S` und Administration |
| 46 | `tur-TR/H-help-03` | Türkisch | Hilfe `H-help-03` | 13 Seiten, 15.990 Wörter | 2 | `GUIDE.md`, Wellen `S` und Administration |
| 47 | `ukr-UA/H-help-03` | Ukrainisch | Hilfe `H-help-03` | 13 Seiten, 15.990 Wörter | 3 | `GUIDE.md`, Wellen `S` und Administration |
| 48 | `rus-RU/H-help-03` | Russisch | Hilfe `H-help-03` | 13 Seiten, 15.990 Wörter | 3 | `GUIDE.md`, Wellen `S` und Administration |
| 49 | `fas-IR/H-help-03` | Persisch | Hilfe `H-help-03` | 13 Seiten, 15.990 Wörter | 4 | `GUIDE.md`, RTL, PDF-Schrift Arab, Wellen `S` und Administration |
| 50 | `pus-AF/H-help-03` | Paschtu | Hilfe `H-help-03` | 13 Seiten, 15.990 Wörter | 5 | `GUIDE.md`, RTL, PDF-Schrift Arab, Wellen `S` und Administration |
| 51 | `kur-TR/H-help-03` | Kurdisch (Kurmandschi) | Hilfe `H-help-03` | 13 Seiten, 15.990 Wörter | 3 | `GUIDE.md`, Wellen `S` und Administration |
| 52 | `ara-SA/H-help-04` | Arabisch | Hilfe `H-help-04` | 13 Seiten, 34.850 Wörter | 4 | `GUIDE.md`, RTL, PDF-Schrift Arab, Wellen `S` und Administration |
| 53 | `tur-TR/H-help-04` | Türkisch | Hilfe `H-help-04` | 13 Seiten, 34.850 Wörter | 2 | `GUIDE.md`, Wellen `S` und Administration |
| 54 | `ukr-UA/H-help-04` | Ukrainisch | Hilfe `H-help-04` | 13 Seiten, 34.850 Wörter | 3 | `GUIDE.md`, Wellen `S` und Administration |
| 55 | `rus-RU/H-help-04` | Russisch | Hilfe `H-help-04` | 13 Seiten, 34.850 Wörter | 3 | `GUIDE.md`, Wellen `S` und Administration |
| 56 | `fas-IR/H-help-04` | Persisch | Hilfe `H-help-04` | 13 Seiten, 34.850 Wörter | 4 | `GUIDE.md`, RTL, PDF-Schrift Arab, Wellen `S` und Administration |
| 57 | `pus-AF/H-help-04` | Paschtu | Hilfe `H-help-04` | 13 Seiten, 34.850 Wörter | 5 | `GUIDE.md`, RTL, PDF-Schrift Arab, Wellen `S` und Administration |
| 58 | `kur-TR/H-help-04` | Kurdisch (Kurmandschi) | Hilfe `H-help-04` | 13 Seiten, 34.850 Wörter | 3 | `GUIDE.md`, Wellen `S` und Administration |
| 59 | `ara-SA/H-help-manual-01` | Arabisch | Hilfe `H-help-manual-01` | 44 Seiten, 17.659 Wörter | 4 | `GUIDE.md`, RTL, PDF-Schrift Arab, Wellen `S` und Administration |
| 60 | `tur-TR/H-help-manual-01` | Türkisch | Hilfe `H-help-manual-01` | 44 Seiten, 17.659 Wörter | 2 | `GUIDE.md`, Wellen `S` und Administration |

Die ganze Warteschlange und die Seiten einer Welle: `./console exp:i18n waves --list`, `./console exp:i18n waves --wave=<Welle>`.

Erzeugt mit `./console exp:i18n waves`; `./console exp:i18n waves --check` und der Test `expI18nTranslationWavesTest` schlagen fehl, sobald ein Prozentwert nicht mehr stimmt oder ein Umfang um mehr als 3 % abweicht.
<!-- exp:i18n waves data {"status":{"afr-ZA":[99,46,0,0],"aka-GH":[99,46,0,0],"amh-ET":[99,46,0,0],"ara-SA":[99,46,0,0],"arc-IQ":[99,46,0,0],"asm-IN":[99,46,0,0],"ast-ES":[99,46,0,0],"aze-AZ":[99,46,0,0],"bam-ML":[99,46,0,0],"bel-BY":[99,46,0,0],"ben-BD":[99,46,0,0],"bho-IN":[99,46,0,0],"bod-CN":[99,46,0,0],"bos-BA":[99,46,0,0],"bre-FR":[99,46,0,0],"brx-IN":[99,46,0,0],"bul-BG":[99,46,0,0],"cat-ES":[99,46,0,0],"ceb-PH":[99,46,0,0],"che-RU":[99,46,0,0],"chi-CN":[99,46,0,0],"chi-TW":[99,46,0,0],"ckb-IQ":[99,46,0,0],"cro-HR":[99,46,0,0],"cym-GB":[99,46,0,0],"cze-CZ":[99,46,0,0],"dan-DK":[99,46,0,0],"div-MV":[99,46,0,0],"doi-IN":[99,46,0,0],"dsb-DE":[99,46,0,0],"dut-NL":[99,46,0,0],"dzo-BT":[99,46,0,0],"ell-GR":[99,46,0,0],"eng-AU":[100,100,100,100],"eng-US":[100,100,100,100],"epo-EO":[99,46,0,0],"esl-ES":[99,46,0,0],"esl-MX":[99,46,0,0],"est-EE":[99,46,0,0],"eus-ES":[99,46,0,0],"ewe-GH":[99,46,0,0],"fao-FO":[99,46,0,0],"fas-AF":[99,46,0,0],"fas-IR":[99,46,0,0],"fil-PH":[99,46,0,0],"fin-FI":[99,46,0,0],"fre-FR":[99,46,0,0],"fry-NL":[99,46,0,0],"ful-SN":[99,46,0,0],"ger-DE":[100,89,99,99],"gla-GB":[99,46,0,0],"gle-IE":[99,46,0,0],"glg-ES":[99,46,0,0],"grn-PY":[99,37,0,0],"guj-IN":[99,46,0,0],"hau-NG":[99,46,0,0],"haw-US":[99,46,0,0],"heb-IL":[99,46,0,0],"hin-IN":[99,46,0,0],"hsb-DE":[99,46,0,0],"hun-HU":[99,46,0,0],"huy-IL":[99,46,0,0],"hye-AM":[99,46,0,0],"ibo-NG":[99,46,0,0],"ind-ID":[99,46,0,0],"isl-IS":[99,46,0,0],"ita-IT":[99,46,0,0],"jav-ID":[99,46,0,0],"jpn-JP":[99,46,0,0],"kab-DZ":[99,46,0,0],"kal-GL":[99,46,0,0],"kan-IN":[99,46,0,0],"kas-IN":[99,46,0,0],"kat-GE":[99,46,0,0],"kaz-KZ":[99,46,0,0],"khm-KH":[99,46,0,0],"kik-KE":[99,46,0,0],"kin-RW":[99,46,0,0],"kir-KG":[99,46,0,0],"kok-IN":[99,46,0,0],"kor-KP":[99,46,0,0],"kor-KR":[99,46,0,0],"kur-TR":[99,46,0,0],"lao-LA":[99,46,0,0],"lat-VA":[99,46,0,0],"lav-LV":[99,46,0,0],"lin-CD":[99,46,0,0],"lit-LT":[99,46,0,0],"ltz-LU":[99,46,0,0],"lug-UG":[99,46,0,0],"mai-IN":[99,46,0,0],"mal-IN":[99,46,0,0],"mar-IN":[99,46,0,0],"mkd-MK":[99,46,0,0],"mlg-MG":[99,46,0,0],"mlt-MT":[99,46,0,0],"mni-IN":[99,46,0,0],"mon-MN":[99,46,0,0],"mri-NZ":[99,46,0,0],"msa-MY":[99,46,0,0],"mya-MM":[99,46,0,0],"nep-NP":[99,46,0,0],"nor-NO":[99,46,0,0],"nqo-GN":[99,46,0,0],"oci-FR":[99,46,0,0],"ori-IN":[99,46,0,0],"orm-ET":[99,46,0,0],"pan-IN":[99,46,0,0],"pcm-NG":[99,46,0,0],"pnb-PK":[99,46,0,0],"pol-PL":[99,46,0,0],"por-BR":[99,46,0,0],"por-PT":[99,46,0,0],"pus-AF":[99,46,0,0],"que-PE":[99,46,0,0],"roh-CH":[99,46,0,0],"ron-RO":[99,46,0,0],"run-BI":[99,46,0,0],"rus-RU":[99,46,0,0],"san-IN":[99,46,0,0],"sat-IN":[99,46,0,0],"ser-SR":[99,46,0,0],"sin-LK":[99,46,0,0],"slk-SK":[99,46,0,0],"slv-SI":[99,46,0,0],"sme-NO":[99,46,0,0],"sna-ZW":[99,46,0,0],"snd-PK":[99,46,0,0],"som-SO":[99,46,0,0],"sqi-AL":[99,46,0,0],"srp-RS":[99,46,0,0],"sun-ID":[99,46,0,0],"swa-KE":[99,46,0,0],"swe-SE":[99,46,0,0],"syr-IQ":[99,46,0,0],"tam-IN":[99,46,0,0],"tat-RU":[99,46,0,0],"tel-IN":[99,46,0,0],"tgk-TJ":[99,46,0,0],"tha-TH":[99,46,0,0],"tir-ET":[99,46,0,0],"tlh-QO":[99,46,0,0],"ton-TO":[99,46,0,0],"tuk-TM":[99,46,0,0],"tur-TR":[99,46,0,0],"uig-CN":[99,46,0,0],"ukr-UA":[99,46,0,0],"urd-PK":[99,46,0,0],"uzb-UZ":[99,46,0,0],"vie-VN":[99,46,0,0],"wol-SN":[99,46,0,0],"xho-ZA":[99,46,0,0],"yid-US":[99,46,0,0],"yor-NG":[99,46,0,0],"zgh-MA":[99,46,0,0],"zul-ZA":[99,46,0,0]},"sizes":{"messages":21465,"extensions":1223,"parts":234,"daily_pages":395,"daily_words":529812,"guides_pages":4110,"guides_words":3400790,"reference_pages":1846,"reference_words":1914738,"tables_pages":0,"tables_words":126360},"waves":36897,"untranslated":["hat-HT","skr-PK","tsn-ZA","dyu-CI","nya-MW","nso-ZA","sot-ZA","mos-BF","azb-IR","kau-NG","vmw-MZ","kon-CD","luy-KE","tso-ZA","umb-AO","luo-KE","sag-CF","bal-PK","kln-KE","lua-CD","suk-TZ","ale-US","arn-CL","aym-BO","chr-US","cre-CA","ems-US","esu-US","gwi-US","hai-US","iku-CA","ipk-US","lkt-US","moh-CA","nah-MX","nav-US","oji-CA","quc-GT","tli-US","tsi-US","yua-MX"]} -->
<!-- generated: exp:i18n waves (end) -->

## Was die Wellen sind

Ein **Arbeitspaket** ist ein Stück Text des Produkts, das als Ganzes übersetzt wird:

| Arbeitspaket | Was es ist | Umfang einer Welle |
|---|---|---|
| `A01` … `A10` | Ein Teil des Administrationskatalogs `share/translations/<Code>/translation.ts`: seine Kontexte in ihrer Reihenfolge, höchstens 2.000 Texte | bis 2.000 Texte |
| `E` | Die Kataloge der Erweiterungen, die der Kernel mitliefert (`extension/<Name>/translations/<Code>/translation.ts`) | einige hundert Texte |
| `E1` … `E6` | Die Kataloge der übrigen Erweiterungen einer Installation, in Gruppen (siehe [unten](#die-erweiterungen-einer-installation-e1-bis-e6)) | bis 1.900 Texte |
| `L` | Eine neue Locale (`share/locale/<Code>.ini`) oder ein aus einem vollständigen abgeleiteter Katalog (Dari, Nordkoreanisch) | eine Datei, oder eine Kopie und ihr Glossar |
| `S` | Die Einrichtung der Hilfe in einer Sprache: ihr Verzeichnis unter `doc/`, ihre Einstellungen, Schreibrichtung und Schriften | wenige Einstellungen |
| `H-…` | Ein Teil der Hilfe: ein Abschnitt von `doc/eng-us/`, in Teile von höchstens 100 Seiten und etwa 30.000 Wörtern geschnitten | bis 100 Seiten |
| `X01` … | Ein Teil der Tabellen, aus denen die Referenzbeispiele erzeugt werden (`doc/<Sprache>/.examples/`) | bis 30.000 Wörter |

Eine **Welle** ist ein Arbeitspaket für eine Sprache, benannt `<Locale>/<Arbeitspaket>`: `ara-SA/H-help-manual-01` ist der
erste Teil des Benutzerhandbuchs auf Arabisch. Der Befehl zeigt, was eine Welle umfasst und was davon fertig ist:

```bash
./console exp:i18n waves --wave=ara-SA/H-help-manual-01    # die Seiten, + fertig, - offen
./console exp:i18n waves --wave=A03                         # die Kontexte von Teil A03
./console exp:i18n waves --list                             # die ganze Warteschlange
```

**Die Hilfe in Stufen.** Die Abschnitte der Hilfe sind danach gruppiert, wer sie jeden Tag braucht:

- **Alltag**: die Seiten des Hilfecenters (`help/*.md`: erste Schritte, Anmelden, Inhalte bearbeiten, Medien, Suchen,
  Tastenkürzel), das Benutzerhandbuch (`help/manual/`), die Leitfäden in einfacher Sprache
  (`help/non-technical-people/`), die Anleitungen für Administratoren (`guides/`) und die beiden Lernbücher
  (`help/book-learning/`, `help/book-building-a-site/`). Sie kommen in jeder Sprache zuerst.
- **Produkt- und Zielgruppen-Leitfäden**: Installation, die Beschreibungen der Funktionen und die Leitfäden für jede
  Zielgruppe des Hilfecenters (Verwaltung, Unternehmen, Trainer, Designer, Hosting und die übrigen).
- **Entwicklerreferenz**: Erweiterungsentwicklung, Template-Sprache und Operatoren, Rückwärtskompatibilität,
  Standards, Spezifikationen, Geschichte und die handgeschriebenen Beispiele.
- **Tabellen der erzeugten Beispiele**: die mehr als zweitausend Referenzseiten werden aus dem Code erzeugt
  (`exp:help:examples`); eine Sprache übersetzt ihre Tabellen, nicht die Seiten (siehe
  [die Beispiele](beispiele/README.md#so-entstehen-die-generierten-seiten)).

## Die Reihenfolge der Wellen

Die Warteschlange wird berechnet, nicht von Hand gewählt. Sie läuft in acht Phasen; innerhalb einer Phase kommt eine
Sprache mit mehr Sprechern je Schwierigkeitspunkt zuerst:

1. **Die Kataloge der Prioritätsgruppe** unter 100 %: die Teile der Administration und die mitgelieferten
   Erweiterungen von Deutsch, Arabisch, Türkisch, Ukrainisch, Russisch, Persisch, Paschtu und Kurdisch (Kurmandschi),
   und der Dari-Katalog (`fas-AF`, siehe [abgeleitete Kataloge](#abgeleitete-kataloge-dari-und-nordkoreanisch)).
2. **Deutsch: die Hilfe des Alltags**, soweit sie noch nicht übersetzt ist (Deutsch hat fast die ganze Hilfe).
3. **Die Hilfe des Alltags der Prioritätsgruppe**: zuerst die Einrichtung der Hilfe jeder Sprache (`S`), dann Teil
   für Teil, eine Sprache nach der anderen: jede Sprache bekommt die ersten Schritte, bevor eine Sprache das Handbuch
   bekommt. Die Reihenfolge ist Arabisch (das auch den syrischen Kindern dient), Türkisch, Ukrainisch, Russisch,
   Persisch, Paschtu, Kurdisch.
4. **Neue Übersetzungen der Administration**: die Prüfung der abgeleiteten Kataloge, Nordkoreanisch, dann jede
   Sprache ohne Übersetzung, darunter die Sprachen mit fünf Millionen Sprechern oder mehr ohne Locale (ihre Locale
   zuerst, Welle `L`). Die Sprachen, die auf einem Branch übersetzt werden, warten, bis er zusammengeführt ist.
5. **Die mitgelieferten Erweiterungen** jeder anderen Übersetzung unter 100 %.
6. **Die Hilfe des Alltags jeder anderen Übersetzung**, wie in Phase 3.
7. **Die übrige Hilfe der Prioritätsgruppe**: Leitfäden, Referenz und Tabellen, Deutsch zuerst.
8. **Die übrige Hilfe jeder anderen Übersetzung.**

**Die Prioritätsgruppe** sind die häufigsten Herkunftssprachen geflüchteter Kinder in Hamburg: Deutsch, Englisch,
Arabisch (syrisches Arabisch liest Hocharabisch, `ara-SA`), Türkisch, Ukrainisch, Russisch, Persisch (Farsi `fas-IR`,
Dari `fas-AF`), Paschtu und Kurdisch (Kurmandschi, `kur-TR`). Ihre Administration ist vollständig; es fehlen die
Hilfe und einige Erweiterungen, daher kommt ihre Hilfe vor den neuen Sprachen.

## Vor einer Welle: die Voraussetzungen

Lesen Sie diese vor der ersten Welle einer Sprache, und wieder, wenn eine Welle etwas Neues berührt:

- **`share/translations/TRANSLATING.md`**: die Regeln, die alle Sprachen teilen (Platzhalter, Markup, Leerraum, was
  nicht übersetzt wird, Wörter, die ihren Kontext brauchen, die Formen der Oberfläche).
- **Die `GUIDE.md` der Sprache** neben ihrem Katalog (`share/translations/<Code>/GUIDE.md`): Register, Anrede, Schrift
  und Typografie und das **Glossar**, das für den Kernel, jede Erweiterung und die Hilfe verbindlich ist. Eine neue
  Sprache schreibt ihre `GUIDE.md` in ihrer ersten Welle (`A01`), vor dem ersten Text; ein Begriff ändert sich zuerst
  im Leitfaden. Die Hilfe benutzt dasselbe Glossar wie die Administration, sodass eine Schaltfläche auf einer Seite so
  heißt wie auf dem Bildschirm.
- **Von rechts nach links** (Arabisch, Persisch, Paschtu, Urdu, Hebräisch, Jiddisch, Sindhi, Uigurisch, Sorani,
  Dhivehi, Syrisch, N’Ko): die Locale hat `TextDirection=rtl`, und die Hilfe zeigt eine Sprache von rechts nach
  links, wenn ihr Code in `expHelpLanguage::RTL_LANGUAGES` steht (in Welle `S` prüfen; Syrisch und N’Ko stehen noch
  nicht darin). Siehe [Sprachen, die von rechts nach links geschrieben werden](sprachen.md#9-sprachen-die-von-rechts-nach-links-geschrieben-werden).
- **Schriften**: die Administration benutzt die Systemschriften des Lesers; der PDF-Export der Hilfe bettet die Schrift
  aus `exphelp.ini [PdfSettings] FontFiles[]` ein (DejaVu Sans), die Lateinisch, Kyrillisch, Griechisch, Armenisch,
  Georgisch und Hebräisch zeichnet. Für jede andere Schrift fügt Welle `S` eine Schrift hinzu, die sie hat (eine
  Noto-Schrift), bevor die erste Seite exportiert wird; Schriften mit komplexer Formung (Arabisch, die indischen
  Schriften, Thai, Khmer, Birmanisch, Tibetisch) werden an einer gedruckten Seite geprüft, nicht nur am Bildschirm.
  Siehe [Schriften, Fonts und Zeilenumbruch](sprachen.md#schriften-fonts-und-zeilenumbruch).
- **Die Locale**: eine Sprache braucht ihre `share/locale/<Code>.ini`, bevor ihr Katalog gewählt werden kann (Welle
  `L`, siehe [Eine Locale hinzufügen](sprachen.md#7-eine-locale-hinzufügen)).

## Wie jede Art von Welle gemacht wird

Jede Welle ist ein Branch mit einem Commit (oder wenigen), benannt nach der Welle
(`i18n-wave-ara-SA-H-help-manual-01`), damit nicht zwei Übersetzer dieselbe Welle nehmen: sehen Sie zuerst die offenen
Branches an. Beginnen Sie mit einem aktuellen `main`.

### Teil der Administration (A01 bis A10)

1. `./console exp:i18n waves --wave=A03` listet die Kontexte des Teils.
2. Eine neue Sprache: legen Sie `share/translations/<Code>/` aus `share/translations/untranslated/translation.ts` an
   (das Attribut `language` von `<TS>` ändern), schreiben Sie die `GUIDE.md` in `A01`. Eine vorhandene: mit
   `bin/linux/ezlupdate <Code>` auffrischen
   ([Abschnitt 8 der Sprachenseite](sprachen.md#8-eine-übersetzung-der-administrationsoberfläche-hinzufügen-oder-vervollständigen)).
3. Übersetzen Sie jede Nachricht der Kontexte des Teils: Text in `<translation>`, `type="unfinished"` entfernt. Jedes
   `<source>` bleibt genau, wie es ist, Byte für Byte (siehe [Fallen](#fallen)).
4. Messen: `php bin/php/ezchecktranslation.php <Code> --allow-root-user`, und `./console exp:i18n waves --check`
   nennt den Teil, wenn sich sein Prozentwert geändert hat.
5. Eine Sprache, die in jedem Teil 100 % erreicht, kommt auf die Liste von
   `tests/tests/lib/ezi18n/expTranslationQualityTest.php` und in die Einstellungen einer neuen Übersetzung
   ([Abschnitt 8](sprachen.md#8-eine-übersetzung-der-administrationsoberfläche-hinzufügen-oder-vervollständigen)).

### Mitgelieferte Erweiterungen (E)

Die Kataloge von `ezoe`, `ezjscore` und `expimageeditor` (die Erweiterungen mit einem Katalog im Manifest des
Kernels). Ein fehlender Katalog wird aus `translations/untranslated/translation.ts` der Erweiterung angelegt; dann wie
oben, mit den Kontextnamen der Erweiterung. `ezoe` und `ezjscore` stehen auch im Qualitätstest.

### Die Erweiterungen einer Installation (E1 bis E6)

Die übrigen Erweiterungen erscheinen aus ihren eigenen Repositories, daher werden ihre Kataloge an einer Installation
gemessen, nicht hier: `./console exp:i18n fallbacks --locale=<Code>` listet die Abdeckung jeder Erweiterung. Auf der
Referenzinstallation (38 Erweiterungen mit Katalogen, 9.060 Texte, gemessen am 26. Oktober 2026) hatten Kroatisch,
Tschechisch, Dänisch, Niederländisch, Italienisch, Norwegisch, Polnisch, Portugiesisch (Brasilien), Schwedisch und
Türkisch 98 % davon, Spanisch und Hebräisch 96 %, Deutsch, mexikanisches Spanisch, Latein und Klingonisch 94 %, jede
andere Übersetzung zwischen 28 und 35 %, Jiddisch 5 %. Die Gruppen, in dieser Reihenfolge nach der Hilfe des Alltags
einer Sprache:

| Gruppe | Erweiterungen | Texte |
|---|---|---:|
| `E1` Bearbeiten | ezoe, exp_oe_tiptap, expimageeditor, eztags, ezmultiupload, ezautosave, ezwt, expui, ezownerchange, expchangeclass, enhancedezbinaryfile, enhancedselection2, ezstarrating, ezgmaplocation, birthday, recaptcha, powercontent, ngclasslist, exp_enhanced_link, ezjscore | 1.628 |
| `E2` Layouts | explayouts, explayouts_ui, explayouts_ui_api, explayouts_content_browser_ui | 1.177 |
| `E3` Werkzeuge der Administration | ezupdate, git_manager, sevenx_authentication_2fa, expqueue, xrowmetadata, bccie, ezodf, sevenx_dse, bcwebsitestatistics | 1.294 |
| `E4` Site-Designs | ezwebin, sevenx_themes_media, sevenx_themes_simple | 1.434 |
| `E5` Newsletter | cjw_newsletter | 1.822 |
| `E6` Datenexport | xrowextract | 1.705 |

Jede Gruppe ist ein Commit im Repository jeder Erweiterung und eine neue Version dieser Erweiterung, mit erhöhter
Versionsnummer wie bei jeder Version einer Erweiterung.

### Neue Locale (L)

Eine Sprache ohne `share/locale/<Code>.ini` bekommt sie zuerst, wie [Eine Locale hinzufügen](sprachen.md#7-eine-locale-hinzufügen)
beschreibt: aus CLDR erzeugt, wo CLDR die Sprache hat, sonst von Hand geschrieben und von einem Sprecher geprüft (die
meisten afrikanischen Sprachen sowie Haitianisch und Guaraní haben im ICU des Generators keine CLDR-Daten, siehe
[Verbreitete Sprachen, die noch fehlen](sprachen.md#6-verbreitete-sprachen-die-noch-fehlen)). Ihre Prüfung,
`expLocaleFilesTest`, muss bestehen. Der Code in der Tabelle [Sprachen ohne Übersetzung](#sprachen-ohne-übersetzung)
ist ein Vorschlag: nehmen Sie den ISO-639-2-Code, den die übrigen Locales benutzen, und das Land mit den meisten Lesern.

### Abgeleitete Kataloge: Dari und Nordkoreanisch

Zwei Sprachen stehen einem vollständigen Katalog so nahe, dass die erste Welle ihn kopiert und nur ändert, was
abweicht. Welle `L` macht den Katalog sofort benutzbar; die Prüfwellen (`A01` bis `A10`, als „prüfen“ markiert) lesen
ihn Teil für Teil gegen das Glossar.

- **Dari** (`fas-AF`, das Persisch Afghanistans): die Locale gibt es, sie fällt auf iranisches Persisch (`fas-IR`)
  zurück. Welle `L` kopiert `share/translations/fas-IR/` nach `fas-AF/`, schreibt in deren `GUIDE.md` die Begriffe,
  in denen Dari abweicht (Wortschatz, die in Afghanistan gebrauchten Namen der Sonnenmonate, der Name der Sprache,
  دری), wendet sie an und entfernt die Fallback-Zeile von `fas-AF` aus `settings/i18n.ini`. Ein Leser aus Afghanistan
  prüft das Ergebnis.
- **Nordkoreanisch** (`kor-KP`, Munhwaŏ, der Standard der Demokratischen Volksrepublik Korea): eine neue, aus `kor-KR`
  abgeleitete Locale. Die Unterschiede sind systematisch und gehören deshalb in die `GUIDE.md`, bevor sich ein Text
  ändert: keine Anlautregel (리용, 련결, 로동, wo der Süden 이용, 연결, 노동 schreibt); andere Getrennt- und
  Zusammenschreibung, Komposita zusammen; das Zwischen-ㅅ wird nicht geschrieben; Lehnwörter in der nördlichen Form oder
  ein eigenes Wort (콤퓨터, 프로그람, 화일, 차림표 für Computer, Programm, Datei, Menü); der Name der Sprache 조선말 und des
  Landes 조선민주주의인민공화국, nie die südlichen Namen; eine andere alphabetische Reihenfolge der Buchstaben, der die
  Sortierung der Locale folgen muss. Die Locale-Datei (`share/locale/kor-KP.ini`, `ContentLanguage=ko-KP`, der
  nordkoreanische Won) kommt aus CLDR. Ein Sprecher des nördlichen Standards prüft das Ergebnis.

### Eine Sprache der Hilfe einrichten (S)

1. Legen Sie das Verzeichnis `doc/<Locale in Kleinbuchstaben>/` an (`doc/ara-sa/`) und tragen Sie es in
   `exphelp.ini [DocLanguages] Directories[]` und `Names[]` ein; der Name wird im Kontext `kernel/exphelp` der Kataloge
   übersetzt. Andere Locales der Sprache lesen es ohne Eintrag in `Map[]` (`ara-EG` liest `doc/ara-sa/`).
2. Behalten Sie die englischen Dateinamen: eine Seite unter demselben relativen Pfad braucht keine `.paths.json`.
   Übersetzte Dateinamen (wie im Deutschen) sind möglich, kosten aber jede spätere Welle einen Eintrag; in einer
   anderen als der lateinischen Schrift sind sie nicht zu empfehlen.
3. Prüfen Sie die Schreibrichtung (`expHelpLanguage::RTL_LANGUAGES`) und die PDF-Schrift, wie in den
   [Voraussetzungen](#vor-einer-welle-die-voraussetzungen).
4. Ablauf und Einstellungen stehen in [Übersetzte Dokumentation](bc/6.0/uebersetzte-dokumentation.md#eine-übersetzung-hinzufügen).

### Teil der Hilfe (H-…)

1. `./console exp:i18n waves --wave=<Locale>/<Teil>` listet die Seiten des Teils, `-` für die noch offenen.
2. Kopieren Sie jede offene Seite aus `doc/eng-us/` unter denselben Pfad im Verzeichnis der Sprache und übersetzen Sie
   sie: den Text, die Überschriften, die Linktexte und die Bildbeschreibungen. Die Schlüssel der Front Matter,
   Codeblöcke, Befehle, Einstellungen, Dateinamen und in Code geschriebene Anker bleiben, wie sie sind; das
   `summary:` wird übersetzt. Links behalten ihre Ziele: ein Link auf eine noch nicht übersetzte Seite zeigt die
   englische Seite.
3. Benutzen Sie das Glossar: eine Schaltfläche, ein Menü oder eine Einstellung heißt auf der Seite so, wie die
   Administration sie in dieser Sprache nennt.
4. Committen Sie nur die Seiten des Teils: die Hilfe zeigt nur Seiten, die git verfolgt.

### Tabellen der erzeugten Beispiele (X…)

Die Referenzseiten erzeugt `php bin/php/exphelpexamples.php` aus Tabellen in `doc/<Sprache>/.examples/`
(`strings.json` und `descriptions/*.json`). Eine Welle übersetzt die Einträge ihrer Dateien:
`./console exp:help:examples --language=<Verzeichnis> --worklist=var/tmp/todo.json` schreibt die offenen, danach
erzeugt der Befehl die Seiten, und `--check` muss bestehen. Das Verfahren beschreiben
[die Beispiele](beispiele/README.md#so-entstehen-die-generierten-seiten).

## Die Prüfungen nach jeder Welle

```bash
# die Regeln der Kataloge (Platzhalter, Markup, Leerraum, nicht leer, nicht Englisch)
vendor/bin/phpunit --no-coverage tests/tests/lib/ezi18n/expTranslationQualityTest.php
# der fertige Anteil eines Katalogs
php bin/php/ezchecktranslation.php <Code> --allow-root-user
# die Links und Bilder der Hilfe, unterhalb des Abschnitts des Teils
./console exp:help check --below=<Abschnitt>/
# die erzeugten Beispiele sind aktuell
php bin/php/exphelpexamples.php --check --allow-root-user
# diese Seite: die gezeigten Prozentwerte sind die gemessenen
./console exp:i18n waves --check
```

Lesen Sie danach das Ergebnis im laufenden Produkt: die Administration mit einer Benutzereinstellung oder einem
Siteaccess `Locale=<Code>` nach dem Leeren des Übersetzungscaches
(`php bin/php/ezcache.php --clear-tag=i18n --allow-root-user`), und die übersetzten Seiten im Hilfecenter in dieser
Sprache. Nach einer Welle führen Sie `./console exp:i18n waves` aus und committen die aktualisierte Seite mit der
Welle, damit die Warteschlange die nächste zeigt.

## Fallen

- **Eine Quelle mit einem Qt-Byte-Element.** Ein Quelltext des Administrationskatalogs enthält einen als
  `<byte value="x19"/>` gespeicherten Apostroph in `<source>`. Kopieren Sie jedes `<source>`-Element unverändert,
  tippen oder „reparieren“ Sie es nie neu: der Übersetzer findet eine Nachricht an ihrer genauen Quelle, und eine
  geänderte Quelle ist eine neue, unübersetzte Nachricht.
- **PHP und Python zählen verschieden.** Ein Python-Skript, das `<source>` mit `.text` von ElementTree liest, bricht an
  diesem Byte-Element ab, und eines, das `type="vanished"` oder leere Übersetzungen nicht überspringt, zählt sie als
  fertig. Die Zahlen dieser Seite, der Sprachenseite und der Sprachumschaltung der Oberfläche kommen vom PHP-Leser
  (`expUISwitchLanguageCatalogue::messageKeys()`: Kontext, Quelle und Kommentar; unfertige, veraltete und leere
  Übersetzungen nicht gezählt; Prozente abgerundet). Weichen zwei Zählungen ab, hat die PHP-Zählung recht.
- **Ein Worktree mit verlinktem vendor-Verzeichnis.** In einem git-Worktree, dessen `vendor/` ein symbolischer Link auf
  einen anderen Checkout ist, lädt der Autoloader von Composer die Kernel-Klassen jenes Checkouts, sodass die Tests den
  anderen Code testen und trotzdem bestehen. Geben Sie dem Worktree ein eigenes `vendor/composer/` und
  `vendor/autoload.php` (Kopien; die Pakete dürfen Links bleiben) und prüfen Sie, dass der Testlauf Tests und
  Assertions meldet, nicht „No tests executed“.
- **Das Manifest.** `share/filelist.md5` listet jede mitgelieferte Datei mit ihrer Prüfsumme; die
  Aktualisierungsprüfung meldet jede Datei, die davon abweicht. Lassen Sie es aus den Commits einer Welle
  heraus: Der Manifest-Workflow frischt es nach jedem Push oder Merge auf main auf.
- **Platzhalter und Markup.** `%1`, `%name`, `<b>`, `&nbsp;` bleiben genau so; an einen Platzhalter wird nichts
  angehängt (`TRANSLATING.md`, Regel 1). Der Qualitätstest fängt das meiste davon, nicht alles.
- **Der Übersetzungscache.** Ein geänderter Katalog zeigt sich erst nach `php bin/php/ezcache.php --clear-tag=i18n`.
- **Übersetzte Dateinamen in der Hilfe** brauchen einen Eintrag in `.paths.json`; zwei Übersetzer, die beide Einträge
  hinzufügen, führen sie mit `./console exp:help maps --language=<Verzeichnis> --fix` zusammen.
- **Der erzeugte Teil dieser Seite** wird nie von Hand bearbeitet; `./console exp:i18n waves` schreibt ihn.

## Fertig: täglicher Gebrauch und Ziel

- **Eine Welle ist fertig**, wenn ihr Arbeitspaket in dieser Sprache bei 100 % steht, die Prüfungen oben bestehen und
  das Ergebnis im laufenden Produkt gelesen wurde.
- **Eine Sprache ist im täglichen Gebrauch**, wenn ihre Administration, ihre Erweiterungen und ihre Hilfe des Alltags
  je mindestens **97 %** erreichen: was übrig bleibt, ist so selten, dass ein Leser an einem normalen Arbeitstag nicht
  auf Englisch trifft.
- **Das Ziel sind 100 %** in jedem Arbeitspaket, die ganze Hilfe eingeschlossen.

## Sprecher und Schwierigkeit

Die Sprecherzahlen sind Sprecher insgesamt, Erst- und Zweitsprache, in Millionen, gerundet, nach Ethnologue, wie
Wikipedias „List of languages by total number of speakers“ und die Artikel der Sprachen sie angeben (Stand 2025). Sie
ordnen die Warteschlange; sie sind keine Volkszählung, und eine bessere Zahl ist als Änderung von
`expI18nTranslationWaves::LANGUAGES` willkommen.

Die **Schwierigkeit** (1 bis 5) einer Sprache ist 1, plus 1 für eine andere als die lateinische Schrift (2 für eine
Schrift mit komplexer Formung oder ohne Leerzeichen zwischen den Wörtern: die indischen Schriften, Thai, Laotisch,
Khmer, Birmanisch, Tibetisch, Ol Chiki), plus 1 für rechts nach links, plus 1 für reiche Flexion oder Agglutination,
plus 1 oder 2, wenn es in der Sprache wenig Software-Terminologie gibt, höchstens 5. Die Warteschlange ordnet nach
Sprechern je Schwierigkeitspunkt.

Sprachen, die in einem anderen Standard geschrieben werden, werden von ihm bedient und bekommen keine eigenen Wellen:
Schweizerdeutsch und Bairisch (Deutsch), Neapolitanisch und Sizilianisch (Italienisch), die gesprochenen Varietäten
des Arabischen (Hocharabisch), Kantonesisch und Wu (geschriebenes Chinesisch), die Regionalsprachen Indiens, die auf
Hindi oder Bengalisch geschrieben werden.

## Diese Seite aktuell halten

`./console exp:i18n waves` misst neu und schreibt den erzeugten Teil dieser Seite und ihres englischen Originals; das
Datum bleibt, solange sich nichts ändert. Diese Seite selbst zählt nicht zu den Seiten der Hilfe. `./console exp:i18n waves --check` und der Test
`tests/tests/kernel/classes/i18n/expI18nTranslationWavesTest.php` (ohne Datenbank) schlagen fehl, wenn sich ein
Prozentwert einer Sprache geändert hat, eine Sprache ohne Übersetzung hinzugekommen ist oder eine bekommen hat, oder ein
Umfang mehr als 3 % vom gemessenen abweicht, sodass eine kleine Änderung an einer Hilfeseite nicht jede andere Änderung
scheitern lässt, der Plan aber nicht veralten kann.
