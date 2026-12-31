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

<!-- generated: exp:i18n waves 2026-12-31 (start) -->
**Gemessen am 31. Dezember 2026** mit `./console exp:i18n waves` aus den Dateien dieser Version (ohne Datenbank):

| Was | Umfang |
|---|---:|
| Administration: Texte in `share/translations/untranslated/translation.ts`, in 12 Teilen | **21.835** (146.950 Wörter) |
| Mitgelieferte Erweiterungen (`expimageeditor`, `expworkflow`, `ezjscore`, `ezoe`) | **1.223** Texte |
| Hilfe: Seiten unter `doc/eng-us/` (ohne die erzeugten Beispielseiten) | **7.444** Seiten, 6.245.636 Wörter |
| Hilfe: Tabellen der erzeugten Beispielseiten (`.examples/`) | **5.152** Einträge, 150.124 Wörter |
| Übersetzungen der Administration, davon vollständig | **156**, 156 |
| davon im täglichen Gebrauch (Administration, Erweiterungen und Hilfe des Alltags ≥ 97 %) | **2** |
| Sprachen ohne Übersetzung der Administration ([Liste](#sprachen-ohne-übersetzung)), davon auf einem Branch in Arbeit | **41**, 0 |
| Wellen bis 100 % in jeder Sprache | **39.076** |

### Wo jede Sprache steht

Prozent der Texte (Administration, Erweiterungen) und der Wörter (Hilfe), abgerundet. **Fett**: unter 97 %. „Hilfe des Alltags“ sind die Teile für Redakteure, Benutzer und Administratoren ([Stufen](#die-hilfe-in-stufen)).

| Sprache | Code | Sprecher (Mio.) | Schwierigkeit | Administration | Erweiterungen | Hilfe des Alltags | Hilfe gesamt | Wellen offen | Nächste Welle |
|---|---|---:|:-:|---:|---:|---:|---:|---:|---|
| Afrikaans | `afr-ZA` | 17 | 2 | 100 | **46** | **0** | **0** | 252 | #730 `E` |
| Akan | `aka-GH` | 11 | 3 | 100 | **46** | **0** | **0** | 252 | #755 `E` |
| Albanisch | `sqi-AL` | 8 | 2 | 100 | **46** | **0** | **0** | 252 | #754 `E` |
| Amharisch | `amh-ET` | 60 | 4 | 100 | **46** | **0** | **0** | 252 | #714 `E` |
| Arabisch | `ara-SA` | 400 | 4 | 100 | **46** | **0** | **0** | 252 | #2 `E` |
| Aramäisch | `arc-IQ` | < 1 | 5 | 100 | **46** | **0** | **0** | 252 | #809 `E` |
| Armenisch | `hye-AM` | 5 | 4 | 100 | **46** | **0** | **0** | 252 | #778 `E` |
| Aserbaidschanisch | `aze-AZ` | 10 | 3 | 100 | **46** | **0** | **0** | 252 | #757 `E` |
| Assamesisch | `asm-IN` | 15 | 5 | 100 | **46** | **0** | **0** | 252 | #759 `E` |
| Asturisch | `ast-ES` | < 1 | 3 | 100 | **46** | **0** | **0** | 252 | #807 `E` |
| Bambara | `bam-ML` | 14 | 3 | 100 | **46** | **0** | **0** | 252 | #746 `E` |
| Baskisch | `eus-ES` | < 1 | 3 | 100 | **46** | **0** | **0** | 252 | #800 `E` |
| Belarussisch | `bel-BY` | 5 | 4 | 100 | **46** | **0** | **0** | 252 | #779 `E` |
| Bengalisch | `ben-BD` | 285 | 4 | 100 | **46** | **0** | **0** | 252 | #691 `E` |
| Bhojpuri | `bho-IN` | 52 | 5 | 100 | **46** | **0** | **0** | 252 | #721 `E` |
| Birmanisch | `mya-MM` | 43 | 5 | 100 | **46** | **0** | **0** | 252 | #729 `E` |
| Bodo | `brx-IN` | 2 | 5 | 100 | **46** | **0** | **0** | 252 | #798 `E` |
| Bosnisch | `bos-BA` | 3 | 3 | 100 | **46** | **0** | **0** | 252 | #784 `E` |
| Bretonisch | `bre-FR` | < 1 | 4 | 100 | **46** | **0** | **0** | 252 | #814 `E` |
| Bulgarisch | `bul-BG` | 8 | 2 | 100 | **46** | **0** | **0** | 252 | #750 `E` |
| Cebuano | `ceb-PH` | 28 | 3 | 100 | **46** | **0** | **0** | 252 | #725 `E` |
| Chinesisch (traditionell) | `chi-TW` | 31 | 2 | 100 | **46** | **0** | **0** | 252 | #710 `E` |
| Chinesisch (vereinfacht) | `chi-CN` | 1.100 | 2 | 100 | **46** | **0** | **0** | 252 | #683 `E` |
| Dänisch | `dan-DK` | 6 | 1 | 100 | **46** | **0** | **0** | 252 | #741 `E` |
| Dari (Persisch in Afghanistan) | `fas-AF` | 35 | 4 | 100 | **46** | **0** | **0** | 252 | #727 `E` |
| Deutsch | `ger-DE` | 135 | 2 | 100 | **89** | 100 | 99 | 7 | #1 `E` |
| Dhivehi | `div-MV` | < 1 | 5 | 100 | **46** | **0** | **0** | 252 | #811 `E` |
| Dogri | `doi-IN` | 3 | 5 | 100 | **46** | **0** | **0** | 252 | #792 `E` |
| Dzongkha | `dzo-BT` | < 1 | 5 | 100 | **46** | **0** | **0** | 252 | #806 `E` |
| Englisch (Australien) | `eng-AU` | 1.500 | 1 | 100 | 100 | 100 | 100 | 0 | Quelltexte |
| Englisch (USA) | `eng-US` | 1.500 | 1 | 100 | 100 | 100 | 100 | 0 | Quelltexte |
| Esperanto | `epo-EO` | < 1 | 2 | 100 | **46** | **0** | **0** | 252 | #815 `E` |
| Estnisch | `est-EE` | 1 | 3 | 100 | **46** | **0** | **0** | 252 | #795 `E` |
| Ewe | `ewe-GH` | 5 | 3 | 100 | **46** | **0** | **0** | 252 | #773 `E` |
| Färöisch | `fao-FO` | < 1 | 4 | 100 | **46** | **0** | **0** | 252 | #818 `E` |
| Filipino | `fil-PH` | 83 | 2 | 100 | **46** | **0** | **0** | 252 | #696 `E` |
| Finnisch | `fin-FI` | 6 | 2 | 100 | **46** | **0** | **0** | 252 | #761 `E` |
| Französisch | `fre-FR` | 310 | 1 | 100 | **46** | **0** | **0** | 252 | #685 `E` |
| Fulfulde | `ful-SN` | 37 | 4 | 100 | **46** | **0** | **0** | 252 | #726 `E` |
| Galicisch | `glg-ES` | 2 | 2 | 100 | **46** | **0** | **0** | 252 | #782 `E` |
| Georgisch | `kat-GE` | 4 | 4 | 100 | **46** | **0** | **0** | 252 | #788 `E` |
| Griechisch | `ell-GR` | 13 | 3 | 100 | **46** | **0** | **0** | 252 | #749 `E` |
| Grönländisch | `kal-GL` | < 1 | 4 | 100 | **46** | **0** | **0** | 252 | #819 `E` |
| Guaraní | `grn-PY` | 7 | 4 | 100 | **37** | **0** | **0** | 252 | #774 `E` |
| Gujarati | `guj-IN` | 62 | 4 | 100 | **46** | **0** | **0** | 252 | #711 `E` |
| Hausa | `hau-NG` | 94 | 3 | 100 | **46** | **0** | **0** | 252 | #699 `E` |
| Hawaiisch | `haw-US` | < 1 | 3 | 100 | **46** | **0** | **0** | 252 | #821 `E` |
| Hebräisch | `heb-IL` | 9 | 4 | 100 | **46** | **0** | **0** | 252 | #766 `E` |
| Hindi | `hin-IN` | 610 | 4 | 100 | **46** | **0** | **0** | 252 | #688 `E` |
| Hulaulá (jüdisches Neuaramäisch) | `huy-IL` | < 1 | 5 | 100 | **46** | **0** | **0** | 252 | #825 `E` |
| Igbo | `ibo-NG` | 31 | 3 | 100 | **46** | **0** | **0** | 252 | #722 `E` |
| Indonesisch | `ind-ID` | 252 | 1 | 100 | **46** | **0** | **0** | 252 | #686 `E` |
| Irisch | `gle-IE` | 2 | 4 | 100 | **46** | **0** | **0** | 252 | #793 `E` |
| isiXhosa | `xho-ZA` | 19 | 4 | 100 | **46** | **0** | **0** | 252 | #745 `E` |
| isiZulu | `zul-ZA` | 28 | 4 | 100 | **46** | **0** | **0** | 252 | #737 `E` |
| Isländisch | `isl-IS` | < 1 | 3 | 100 | **46** | **0** | **0** | 252 | #808 `E` |
| Italienisch | `ita-IT` | 68 | 1 | 100 | **46** | **0** | **0** | 252 | #692 `E` |
| Japanisch | `jpn-JP` | 123 | 3 | 100 | **46** | **0** | **0** | 252 | #697 `E` |
| Javanisch | `jav-ID` | 68 | 3 | 100 | **46** | **0** | **0** | 252 | #705 `E` |
| Jiddisch | `yid-US` | 1 | 5 | 100 | **46** | **0** | **0** | 252 | #802 `E` |
| Kabylisch | `kab-DZ` | 5 | 4 | 100 | **46** | **0** | **0** | 252 | #780 `E` |
| Kannada | `kan-IN` | 59 | 5 | 100 | **46** | **0** | **0** | 252 | #717 `E` |
| Kasachisch | `kaz-KZ` | 16 | 4 | 100 | **46** | **0** | **0** | 252 | #751 `E` |
| Kaschmiri | `kas-IN` | 7 | 5 | 100 | **46** | **0** | **0** | 252 | #777 `E` |
| Katalanisch | `cat-ES` | 10 | 1 | 100 | **46** | **0** | **0** | 252 | #723 `E` |
| Khmer | `khm-KH` | 18 | 4 | 100 | **46** | **0** | **0** | 252 | #747 `E` |
| Kikuyu | `kik-KE` | 8 | 4 | 100 | **46** | **0** | **0** | 252 | #769 `E` |
| Kinyarwanda | `kin-RW` | 15 | 4 | 100 | **46** | **0** | **0** | 252 | #752 `E` |
| Kirgisisch | `kir-KG` | 5 | 5 | 100 | **46** | **0** | **0** | 252 | #785 `E` |
| Kirundi | `run-BI` | 12 | 4 | 100 | **46** | **0** | **0** | 252 | #760 `E` |
| Klingonisch | `tlh-QO` | < 1 | 4 | 100 | **46** | **0** | **0** | 252 | #828 `E` |
| Konkani | `kok-IN` | 2 | 5 | 100 | **46** | **0** | **0** | 252 | #794 `E` |
| Koreanisch | `kor-KR` | 82 | 3 | 100 | **46** | **0** | **0** | 252 | #700 `E` |
| Koreanisch (Nordkorea, Munhwaŏ) | `kor-KP` | 26 | 3 | 100 | **46** | **0** | **0** | 252 | #728 `E` |
| Kroatisch | `cro-HR` | 5 | 2 | 100 | **46** | **0** | **0** | 252 | #764 `E` |
| Kurdisch (Kurmandschi) | `kur-TR` | 16 | 3 | 100 | **46** | **0** | **0** | 252 | #8 `E` |
| Laotisch | `lao-LA` | 30 | 5 | 100 | **46** | **0** | **0** | 252 | #742 `E` |
| Latein | `lat-VA` | < 1 | 4 | 100 | **46** | **0** | **0** | 252 | #826 `E` |
| Lettisch | `lav-LV` | 2 | 3 | 100 | **46** | **0** | **0** | 252 | #791 `E` |
| Lingala | `lin-CD` | 40 | 4 | 100 | **46** | **0** | **0** | 252 | #724 `E` |
| Litauisch | `lit-LT` | 3 | 3 | 100 | **46** | **0** | **0** | 252 | #786 `E` |
| Luganda | `lug-UG` | 11 | 4 | 100 | **46** | **0** | **0** | 252 | #763 `E` |
| Luxemburgisch | `ltz-LU` | < 1 | 2 | 100 | **46** | **0** | **0** | 252 | #801 `E` |
| Maithili | `mai-IN` | 34 | 5 | 100 | **46** | **0** | **0** | 252 | #738 `E` |
| Malagasy | `mlg-MG` | 25 | 3 | 100 | **46** | **0** | **0** | 252 | #731 `E` |
| Malaiisch | `msa-MY` | 60 | 1 | 100 | **46** | **0** | **0** | 252 | #693 `E` |
| Malayalam | `mal-IN` | 37 | 5 | 100 | **46** | **0** | **0** | 252 | #735 `E` |
| Maltesisch | `mlt-MT` | < 1 | 3 | 100 | **46** | **0** | **0** | 252 | #803 `E` |
| Maori | `mri-NZ` | < 1 | 3 | 100 | **46** | **0** | **0** | 252 | #812 `E` |
| Marathi | `mar-IN` | 99 | 4 | 100 | **46** | **0** | **0** | 252 | #704 `E` |
| Marokkanisches Standard-Tamazight | `zgh-MA` | 14 | 5 | 100 | **46** | **0** | **0** | 252 | #762 `E` |
| Mazedonisch | `mkd-MK` | 2 | 3 | 100 | **46** | **0** | **0** | 252 | #790 `E` |
| Meitei | `mni-IN` | 2 | 5 | 100 | **46** | **0** | **0** | 252 | #797 `E` |
| Mongolisch | `mon-MN` | 6 | 5 | 100 | **46** | **0** | **0** | 252 | #783 `E` |
| Nepali | `nep-NP` | 32 | 4 | 100 | **46** | **0** | **0** | 252 | #732 `E` |
| Niederländisch | `dut-NL` | 25 | 1 | 100 | **46** | **0** | **0** | 252 | #702 `E` |
| Niedersorbisch | `dsb-DE` | < 1 | 4 | 100 | **46** | **0** | **0** | 252 | #824 `E` |
| Nigerianisches Pidgin | `pcm-NG` | 120 | 3 | 100 | **46** | **0** | **0** | 252 | #698 `E` |
| Nordsamisch | `sme-NO` | < 1 | 4 | 100 | **46** | **0** | **0** | 252 | #820 `E` |
| Norwegisch | `nor-NO` | 5 | 1 | 100 | **46** | **0** | **0** | 252 | #744 `E` |
| N’Ko | `nqo-GN` | – | 5 | 100 | **46** | **0** | **0** | 252 | #827 `E` |
| Obersorbisch | `hsb-DE` | < 1 | 4 | 100 | **46** | **0** | **0** | 252 | #823 `E` |
| Okzitanisch | `oci-FR` | < 1 | 3 | 100 | **46** | **0** | **0** | 252 | #805 `E` |
| Oriya | `ori-IN` | 40 | 5 | 100 | **46** | **0** | **0** | 252 | #733 `E` |
| Oromo | `orm-ET` | 45 | 4 | 100 | **46** | **0** | **0** | 252 | #719 `E` |
| Panjabi | `pan-IN` | 48 | 4 | 100 | **46** | **0** | **0** | 252 | #716 `E` |
| Paschtu | `pus-AF` | 60 | 5 | 100 | **46** | **0** | **0** | 252 | #7 `E` |
| Persisch | `fas-IR` | 83 | 4 | 100 | **46** | **0** | **0** | 252 | #6 `E` |
| Polnisch | `pol-PL` | 40 | 2 | 100 | **46** | **0** | **0** | 252 | #706 `E` |
| Portugiesisch (Brasilien) | `por-BR` | 215 | 1 | 100 | **46** | **0** | **0** | 252 | #687 `E` |
| Portugiesisch (Portugal) | `por-PT` | 50 | 1 | 100 | **46** | **0** | **0** | 252 | #695 `E` |
| Quechua | `que-PE` | 8 | 4 | 100 | **46** | **0** | **0** | 252 | #770 `E` |
| Rätoromanisch | `roh-CH` | < 1 | 3 | 100 | **46** | **0** | **0** | 252 | #817 `E` |
| Rumänisch | `ron-RO` | 25 | 1 | 100 | **46** | **0** | **0** | 252 | #703 `E` |
| Russisch | `rus-RU` | 255 | 3 | 100 | **46** | **0** | **0** | 252 | #5 `E` |
| Sanskrit | `san-IN` | < 1 | 5 | 100 | **46** | **0** | **0** | 252 | #822 `E` |
| Santali | `sat-IN` | 8 | 5 | 100 | **46** | **0** | **0** | 252 | #775 `E` |
| Schottisch-Gälisch | `gla-GB` | < 1 | 4 | 100 | **46** | **0** | **0** | 252 | #816 `E` |
| Schwedisch | `swe-SE` | 13 | 1 | 100 | **46** | **0** | **0** | 252 | #715 `E` |
| Serbisch (kyrillisch) | `srp-RS` | 10 | 4 | 100 | **46** | **0** | **0** | 252 | #765 `E` |
| Serbisch (lateinisch) | `ser-SR` | 10 | 3 | 100 | **46** | **0** | **0** | 252 | #758 `E` |
| Shona | `sna-ZW` | 15 | 4 | 100 | **46** | **0** | **0** | 252 | #753 `E` |
| Sindhi | `snd-PK` | 34 | 5 | 100 | **46** | **0** | **0** | 252 | #739 `E` |
| Singhalesisch | `sin-LK` | 18 | 4 | 100 | **46** | **0** | **0** | 252 | #748 `E` |
| Slowakisch | `slk-SK` | 7 | 2 | 100 | **46** | **0** | **0** | 252 | #756 `E` |
| Slowenisch | `slv-SI` | 3 | 3 | 100 | **46** | **0** | **0** | 252 | #789 `E` |
| Somali | `som-SO` | 24 | 3 | 100 | **46** | **0** | **0** | 252 | #734 `E` |
| Spanisch (Mexiko) | `esl-MX` | 130 | 1 | 100 | **46** | **0** | **0** | 252 | #689 `E` |
| Spanisch (Spanien) | `esl-ES` | 430 | 1 | 100 | **46** | **0** | **0** | 252 | #684 `E` |
| Sundanesisch | `sun-ID` | 32 | 3 | 100 | **46** | **0** | **0** | 252 | #720 `E` |
| Swahili | `swa-KE` | 80 | 3 | 100 | **46** | **0** | **0** | 252 | #701 `E` |
| Syrisch (Aramäisch) | `syr-IQ` | < 1 | 5 | 100 | **46** | **0** | **0** | 252 | #810 `E` |
| Tadschikisch | `tgk-TJ` | 9 | 4 | 100 | **46** | **0** | **0** | 252 | #767 `E` |
| Tamil | `tam-IN` | 87 | 5 | 100 | **46** | **0** | **0** | 252 | #709 `E` |
| Tatarisch | `tat-RU` | 5 | 5 | 100 | **46** | **0** | **0** | 252 | #787 `E` |
| Telugu | `tel-IN` | 96 | 5 | 100 | **46** | **0** | **0** | 252 | #707 `E` |
| Thai | `tha-TH` | 61 | 4 | 100 | **46** | **0** | **0** | 252 | #713 `E` |
| Tibetisch | `bod-CN` | 6 | 5 | 100 | **46** | **0** | **0** | 252 | #781 `E` |
| Tigrinya | `tir-ET` | 10 | 5 | 100 | **46** | **0** | **0** | 252 | #771 `E` |
| Tongaisch | `ton-TO` | < 1 | 3 | 100 | **46** | **0** | **0** | 252 | #813 `E` |
| Tschechisch | `cze-CZ` | 11 | 2 | 100 | **46** | **0** | **0** | 252 | #743 `E` |
| Tschetschenisch | `che-RU` | 2 | 5 | 100 | **46** | **0** | **0** | 252 | #796 `E` |
| Türkisch | `tur-TR` | 90 | 2 | 100 | **46** | **0** | **0** | 252 | #3 `E` |
| Turkmenisch | `tuk-TM` | 7 | 4 | 100 | **46** | **0** | **0** | 252 | #772 `E` |
| Uigurisch | `uig-CN` | 11 | 5 | 100 | **46** | **0** | **0** | 252 | #768 `E` |
| Ukrainisch | `ukr-UA` | 39 | 3 | 100 | **46** | **0** | **0** | 252 | #4 `E` |
| Ungarisch | `hun-HU` | 13 | 2 | 100 | **46** | **0** | **0** | 252 | #740 `E` |
| Urdu | `urd-PK` | 232 | 4 | 100 | **46** | **0** | **0** | 252 | #694 `E` |
| Usbekisch | `uzb-UZ` | 35 | 3 | 100 | **46** | **0** | **0** | 252 | #718 `E` |
| Vietnamesisch | `vie-VN` | 86 | 1 | 100 | **46** | **0** | **0** | 252 | #690 `E` |
| Walisisch | `cym-GB` | < 1 | 3 | 100 | **46** | **0** | **0** | 252 | #799 `E` |
| Westfriesisch | `fry-NL` | < 1 | 3 | 100 | **46** | **0** | **0** | 252 | #804 `E` |
| Westpanjabi | `pnb-PK` | 90 | 5 | 100 | **46** | **0** | **0** | 252 | #708 `E` |
| Wolof | `wol-SN` | 22 | 3 | 100 | **46** | **0** | **0** | 252 | #736 `E` |
| Yoruba | `yor-NG` | 46 | 3 | 100 | **46** | **0** | **0** | 252 | #712 `E` |
| Zentralkurdisch (Sorani) | `ckb-IQ` | 7 | 5 | 100 | **46** | **0** | **0** | 252 | #776 `E` |

### Die Hilfe in Stufen

| Stufe | Abschnitte | Seiten | Wörter | Teile |
|---|---|---:|---:|---:|
| Alltag: Redakteure, Benutzer, Anleitungen für Administratoren | `help`, `help/manual`, `help/non-technical-people`, `guides`, `help/book-learning`, `help/book-building-a-site` | 440 | 587.042 | 22 |
| Produkt- und Zielgruppen-Leitfäden | `install`, `features`, `competition`, `customtags`, `headless`, `help/adopters`, `help/advocates`, `help/business` und 31 weitere | 5.133 | 3.692.745 | 146 |
| Entwicklerreferenz | `help/extension-development`, `help/template-language`, `help/template-operators`, `help/build-two-ways`, `help/php-developers`, `help/cms-developers`, `help/dxp-developers`, `help/software-engineers` und 12 weitere | 1.871 | 1.965.849 | 76 |
| Tabellen der erzeugten Beispiele | `examples` | 5.152 Einträge | 150.124 | 6 |

<details><summary>Die 250 Teile der Hilfe</summary>

| Teil | Stufe | Seiten | Wörter | Erste … letzte Seite |
|---|---|---:|---:|---|
| `H-help-01` | daily | 13 | 49.740 | `help/README.md` … `help/develop-with-git.md` |
| `H-help-02` | daily | 13 | 15.111 | `help/editing-content.md` … `help/maintaining-help-topics.md` |
| `H-help-03` | daily | 13 | 15.992 | `help/managing-members.md` … `help/searching.md` |
| `H-help-04` | daily | 13 | 34.855 | `help/security-hardening.md` … `help/why-exponential-supports-php-7-4.md` |
| `H-help-manual-01` | daily | 44 | 18.047 | `help/manual/README.md` … `help/manual/how-do-i-let-a-translator-edit-one-language.md` |
| `H-help-manual-02` | daily | 44 | 18.763 | `help/manual/how-do-i-move-a-user-to-another-group.md` … `help/manual/why-does-search-not-find-an-item.md` |
| `H-help-non-technical-people` | daily | 48 | 28.376 | `help/non-technical-people/a-website-without-hosting-costs.md` … `help/non-technical-people/words/the-site-and-the-administration.md` |
| `H-guides-01` | daily | 16 | 40.312 | `guides/README.md` … `guides/cloudflare/edge-caching-without-varnish.md` |
| `H-guides-02` | daily | 16 | 38.097 | `guides/cloudflare/headless-and-edge.md` … `guides/deploying.md` |
| `H-guides-03` | daily | 16 | 23.229 | `guides/develop-in-public-publish-free.md` … `guides/haproxy/example-configurations.md` |
| `H-guides-04` | daily | 16 | 27.138 | `guides/haproxy/health-checks.md` … `guides/litespeed/runtimes.md` |
| `H-guides-05` | daily | 17 | 31.852 | `guides/litespeed/security.md` … `guides/migrations-tutorial.md` |
| `H-guides-06` | daily | 16 | 36.024 | `guides/migrations-yaml-steps.md` … `guides/platform-multi-kernel/caching-and-purge.md` |
| `H-guides-07` | daily | 16 | 15.473 | `guides/platform-multi-kernel/codeigniter.md` … `guides/platform-multi-kernel/troubleshooting.md` |
| `H-guides-08` | daily | 16 | 42.000 | `guides/platform-multi-kernel/wordpress.md` … `guides/smarty-templates-functions.md` |
| `H-guides-09` | daily | 17 | 28.435 | `guides/smarty-templates-migrating.md` … `guides/static-publishing-on-windows-and-clusters.md` |
| `H-guides-10` | daily | 16 | 25.008 | `guides/static-publishing-targets-and-credentials.md` … `guides/twig-templates-functions.md` |
| `H-guides-11` | daily | 16 | 20.346 | `guides/twig-templates-migrating.md` … `guides/upgrade-steps-for-extensions.md` |
| `H-guides-12` | daily | 16 | 29.277 | `guides/upgrading-with-the-console.md` … `guides/varnish/platform-and-dxp-notes.md` |
| `H-guides-13` | daily | 17 | 24.603 | `guides/varnish/purging-tags-urls-and-bans.md` … `guides/your-devices-and-sessions.md` |
| `H-help-book-learning` | daily | 31 | 18.901 | `help/book-learning/README.md` … `help/book-learning/workflows-and-triggers.md` |
| `H-help-book-building-a-site` | daily | 10 | 5.463 | `help/book-building-a-site/README.md` … `help/book-building-a-site/your-first-static-site-in-15-minutes.md` |
| `H-install-01` | guides | 7 | 39.423 | `install/01-introduction.md` … `install/07-console-install.md` |
| `H-install-02` | guides | 7 | 63.025 | `install/08-serving-the-site.md` … `install/14-migrating-from-4x.md` |
| `H-install-03` | guides | 7 | 40.009 | `install/15-migrating-from-5x-legacy.md` … `install/migration/checklist.md` |
| `H-install-04` | guides | 7 | 8.476 | `install/migration/coldfusion-apps.md` … `install/migration/exponential-platform-legacy.md` |
| `H-install-05` | guides | 7 | 8.158 | `install/migration/exponential-platform-nexus.md` … `install/migration/magento.md` |
| `H-install-06` | guides | 7 | 5.299 | `install/migration/older-releases.md` … `install/migration/wordpress.md` |
| `H-features-01` | guides | 18 | 33.073 | `features/4.7/cluster_events.md` … `features/6.0/admin4l.md` |
| `H-features-02` | guides | 18 | 33.577 | `features/6.0/adminneo-database-manager.md` … `features/6.0/columnar-databases.md` |
| `H-features-03` | guides | 18 | 34.867 | `features/6.0/content-checks.md` … `features/6.0/custom-tag-editors.md` |
| `H-features-04` | guides | 19 | 37.068 | `features/6.0/custom-tag-gallery.md` … `features/6.0/extension-list-and-downloads.md` |
| `H-features-05` | guides | 18 | 14.552 | `features/6.0/extension-loading-order.md` … `features/6.0/extensions/expimageeditor.md` |
| `H-features-06` | guides | 18 | 14.069 | `features/6.0/extensions/explayouts_ui.md` … `features/6.0/extensions/ezprestapi.md` |
| `H-features-07` | guides | 18 | 15.500 | `features/6.0/extensions/ezprestapiprovider.md` … `features/6.0/extensions/sevenx_dse.md` |
| `H-features-08` | guides | 19 | 53.821 | `features/6.0/extensions/sevenx_themes_admin_classic.md` … `features/6.0/icon-themes-in-extensions.md` |
| `H-features-09` | guides | 18 | 36.756 | `features/6.0/image-aliases-on-demand.md` … `features/6.0/maintenance-mode.md` |
| `H-features-10` | guides | 18 | 25.453 | `features/6.0/managed-by-deployment.md` … `features/6.0/online-editor-tinymce8.md` |
| `H-features-11` | guides | 18 | 23.278 | `features/6.0/oracle-database.md` … `features/6.0/platform-layouts-core-fork.md` |
| `H-features-12` | guides | 19 | 32.627 | `features/6.0/platform-nexus-starter.md` … `features/6.0/remote-services-expservices.md` |
| `H-features-13` | guides | 18 | 21.539 | `features/6.0/repair-from-the-browser.md` … `features/6.0/setup-files-and-config-php-commands.md` |
| `H-features-14` | guides | 18 | 29.066 | `features/6.0/setup-wizard-and-editor-siteaccess.md` … `features/6.0/template-override-ordering.md` |
| `H-features-15` | guides | 18 | 26.267 | `features/6.0/template-path-comments.md` … `features/6.0/velocity-control-panel.md` |
| `H-features-16` | guides | 19 | 21.481 | `features/6.0/velocity-discovery-federation-and-deploy.md` … `features/6.0/website-sidebar.md` |
| `H-competition` | guides | 4 | 13.376 | `competition/README.md` … `competition/proprietary-dxp-and-saas.md` |
| `H-customtags-01` | guides | 84 | 26.211 | `customtags/README.md` … `customtags/float_box.md` |
| `H-customtags-02` | guides | 85 | 21.091 | `customtags/footnote.md` … `customtags/ranked_list.md` |
| `H-customtags-03` | guides | 85 | 21.103 | `customtags/read_more.md` … `customtags/word_break.md` |
| `H-headless-01` | guides | 28 | 49.339 | `headless/README.md` … `headless/layouts.md` |
| `H-headless-02` | guides | 29 | 30.487 | `headless/links.md` … `headless/react/full-views.md` |
| `H-headless-03` | guides | 28 | 15.862 | `headless/react/glossary.md` … `headless/react/porting-overview.md` |
| `H-headless-04` | guides | 29 | 16.396 | `headless/react/porting-step-by-step.md` … `headless/react/session-pages.md` |
| `H-headless-05` | guides | 29 | 27.725 | `headless/react/several-web-nodes.md` … `headless/workflows.md` |
| `H-help-adopters` | guides | 47 | 17.007 | `help/adopters/adopters-checklists.md` … `help/adopters/what-adoption-means.md` |
| `H-help-advocates-01` | guides | 48 | 29.557 | `help/advocates/7x-and-the-foundation-for-advocates.md` … `help/advocates/proposing-a-contribution-sprint.md` |
| `H-help-advocates-02` | guides | 48 | 29.700 | `help/advocates/proposing-a-meetup.md` … `help/advocates/your-first-week-as-an-advocate.md` |
| `H-help-business-01` | guides | 6 | 15.726 | `help/business/brand-and-naming-rules.md` … `help/business/feature-highlights-for-customers.md` |
| `H-help-business-02` | guides | 6 | 15.357 | `help/business/growing-the-community.md` … `help/business/who-exponential-is-for.md` |
| `H-help-businesses-01` | guides | 27 | 26.727 | `help/businesses/associations/README.md` … `help/businesses/costs/worked-example-intranet.md` |
| `H-help-businesses-02` | guides | 27 | 26.081 | `help/businesses/costs/worked-example-nonprofit.md` … `help/businesses/libraries/catalog-planning.md` |
| `H-help-businesses-03` | guides | 27 | 26.353 | `help/businesses/libraries/catalog-search.md` … `help/businesses/mobile-and-headless/selling-through-networks-and-partners.md` |
| `H-help-businesses-04` | guides | 27 | 27.265 | `help/businesses/multilingual/README.md` … `help/businesses/newsletters/queue-delivery.md` |
| `H-help-businesses-05` | guides | 27 | 30.420 | `help/businesses/newsletters/sign-up-consent-and-graphql.md` … `help/businesses/reliability/reliability-scorecard.md` |
| `H-help-businesses-06` | guides | 27 | 28.158 | `help/businesses/reliability/restore-drills.md` … `help/businesses/stores/payment-gateways-for-businesses.md` |
| `H-help-businesses-07` | guides | 27 | 22.346 | `help/businesses/stores/paypal-payments.md` … `help/businesses/why-businesses-rely-on-exponential.md` |
| `H-help-community` | guides | 53 | 27.434 | `help/community/a-free-site-for-your-user-group.md` … `help/community/your-first-week-in-the-community.md` |
| `H-help-creators-01` | guides | 47 | 23.741 | `help/creators/app-creators/access-control-in-code.md` … `help/creators/app-creators/remote-services-expservices.md` |
| `H-help-creators-02` | guides | 47 | 26.355 | `help/creators/app-creators/rest-api.md` … `help/creators/website-creators/member-registration-and-areas.md` |
| `H-help-creators-03` | guides | 47 | 29.211 | `help/creators/website-creators/menus-and-navigation.md` … `help/creators/website-creators/your-first-site-step-by-step.md` |
| `H-help-customers-01` | guides | 37 | 25.803 | `help/customers/commerce/README.md` … `help/customers/day-to-day/analytics-and-what-to-measure.md` |
| `H-help-customers-02` | guides | 38 | 26.726 | `help/customers/day-to-day/approvals-and-review.md` … `help/customers/growth/rss-and-podcast-feeds.md` |
| `H-help-customers-03` | guides | 38 | 24.975 | `help/customers/growth/using-ai-drafts-responsibly.md` … `help/customers/partners-and-hosts/who-does-what.md` |
| `H-help-customers-04` | guides | 38 | 22.272 | `help/customers/partners-and-hosts/working-with-7x-and-the-project.md` … `help/customers/what-you-own.md` |
| `H-help-designers-01` | guides | 64 | 28.898 | `help/designers/README.md` … `help/designers/extensions/install-and-changelog-files.md` |
| `H-help-designers-02` | guides | 64 | 24.228 | `help/designers/extensions/installing-your-package-on-a-test-site.md` … `help/designers/sales/contracts-and-terms.md` |
| `H-help-designers-03` | guides | 64 | 25.417 | `help/designers/sales/custom-theme-services.md` … `help/designers/templates/if-and-conditions.md` |
| `H-help-designers-04` | guides | 64 | 27.116 | `help/designers/templates/include.md` … `help/designers/theme-design/color-contrast.md` |
| `H-help-designers-05` | guides | 65 | 39.286 | `help/designers/theme-design/csp-safe-design.md` … `help/designers/theme-design/what-a-design-is.md` |
| `H-help-e-commerce-01` | guides | 26 | 17.960 | `help/e-commerce/catalog/README.md` … `help/e-commerce/operations/analytics-for-stores.md` |
| `H-help-e-commerce-02` | guides | 27 | 18.330 | `help/e-commerce/operations/commerce-audit-trail.md` … `help/e-commerce/settings/workflow-ini-for-the-shop.md` |
| `H-help-ecosystem` | guides | 45 | 19.804 | `help/ecosystem/a-short-history-of-the-ecosystem.md` … `help/ecosystem/what-the-ecosystem-is.md` |
| `H-help-government-01` | guides | 53 | 32.975 | `help/government/accessibility/README.md` … `help/government/building/documents-and-publications/pdf-export.md` |
| `H-help-government-02` | guides | 53 | 24.753 | `help/government/building/documents-and-publications/versions-of-documents.md` … `help/government/building/news-and-alerts/README.md` |
| `H-help-government-03` | guides | 53 | 28.389 | `help/government/building/news-and-alerts/archive-and-expiry.md` … `help/government/checklists/quarterly-access-review.md` |
| `H-help-government-04` | guides | 53 | 31.835 | `help/government/checklists/records-checklist.md` … `help/government/languages/redirecting-to-the-visitors-language.md` |
| `H-help-government-05` | guides | 53 | 34.722 | `help/government/languages/removing-a-translation-safely.md` … `help/government/levels/parliaments/structure-sections-and-roles.md` |
| `H-help-government-06` | guides | 53 | 35.497 | `help/government/levels/parliaments/what-it-publishes.md` … `help/government/operations/availability/database-high-availability.md` |
| `H-help-government-07` | guides | 53 | 39.369 | `help/government/operations/availability/high-availability-overview.md` … `help/government/operations/incidents/data-breach-notification-framing.md` |
| `H-help-government-08` | guides | 53 | 34.626 | `help/government/operations/incidents/database-unreachable.md` … `help/government/privacy/README.md` |
| `H-help-government-09` | guides | 53 | 32.256 | `help/government/privacy/analytics.md` … `help/government/procurement/exit-plans/lock-in-clauses-to-avoid.md` |
| `H-help-government-10` | guides | 53 | 34.520 | `help/government/procurement/exit-plans/personal-data-at-exit.md` … `help/government/procurement/total-cost-of-ownership/staff-and-skills.md` |
| `H-help-government-11` | guides | 53 | 30.520 | `help/government/procurement/total-cost-of-ownership/support-contracts.md` … `help/government/security/file-uploads-and-svg.md` |
| `H-help-government-12` | guides | 53 | 32.034 | `help/government/security/forwarding-audit-to-a-siem.md` … `help/government/tasks/compliance/add-security-txt.md` |
| `H-help-government-13` | guides | 53 | 19.562 | `help/government/tasks/compliance/add-your-own-words-to-the-weak-password-list.md` … `help/government/tasks/operations/bring-the-site-back-online.md` |
| `H-help-government-14` | guides | 53 | 23.514 | `help/government/tasks/operations/check-file-and-directory-permissions.md` … `help/government/tasks/people-and-permissions/keep-editors-out-of-the-admin-siteaccess.md` |
| `H-help-government-15` | guides | 53 | 25.206 | `help/government/tasks/people-and-permissions/let-a-contractor-edit-only-one-folder.md` … `help/government/tasks/publishing/find-and-fix-broken-links.md` |
| `H-help-government-16` | guides | 53 | 24.216 | `help/government/tasks/publishing/follow-changes-with-notifications.md` … `help/government/tasks/sites-and-languages/connect-staff-sign-in-to-ldap.md` |
| `H-help-government-17` | guides | 53 | 21.481 | `help/government/tasks/sites-and-languages/export-a-list-of-content-as-csv.md` … `help/government/transparency-and-foi/withdrawing-and-correcting-published-information.md` |
| `H-help-hosting-01` | guides | 24 | 25.939 | `help/hosting/basics/README.md` … `help/hosting/business/marketing-exponential-hosting.md` |
| `H-help-hosting-02` | guides | 24 | 23.376 | `help/hosting/business/partner-programs.md` … `help/hosting/models/managed-hosting.md` |
| `H-help-hosting-03` | guides | 24 | 32.347 | `help/hosting/models/platform-as-a-service.md` … `help/hosting/operations/storage-layout.md` |
| `H-help-hosting-04` | guides | 24 | 30.025 | `help/hosting/operations/system-card-for-hosts.md` … `help/hosting/performance/varnish-and-reverse-proxies.md` |
| `H-help-hosting-05` | guides | 24 | 22.770 | `help/hosting/performance/velocity-response-cache.md` … `help/hosting/security/demo-mode-for-hosts.md` |
| `H-help-hosting-06` | guides | 24 | 32.685 | `help/hosting/security/first-sign-in-and-default-passwords.md` … `help/hosting/static-publishing-and-your-hosting.md` |
| `H-help-individuals-01` | guides | 28 | 20.557 | `help/individuals/blogs/README.md` … `help/individuals/individuals-reading-path.md` |
| `H-help-individuals-02` | guides | 28 | 21.335 | `help/individuals/individuals-start-here.md` … `help/individuals/your-personal-site-for-free.md` |
| `H-help-leadership-01` | guides | 9 | 20.020 | `help/leadership/accessibility-security-and-compliance-checklists.md` … `help/leadership/planning-an-exponential-project.md` |
| `H-help-leadership-02` | guides | 9 | 20.277 | `help/leadership/project-managers-start-here.md` … `help/leadership/working-with-the-community.md` |
| `H-help-local-businesses-01` | guides | 28 | 18.013 | `help/local-businesses/a-fast-free-brochure-site-for-your-business.md` … `help/local-businesses/getting-started/working-with-a-local-partner-or-freelancer.md` |
| `H-help-local-businesses-02` | guides | 28 | 19.105 | `help/local-businesses/local-businesses-faq.md` … `help/local-businesses/templates/website-brief-for-a-local-business.md` |
| `H-help-migrations-01` | guides | 22 | 20.700 | `help/migrations/README.md` … `help/migrations/recipes/coming-from-sql-update-files.md` |
| `H-help-migrations-02` | guides | 23 | 21.913 | `help/migrations/recipes/create-or-change-a-content-class.md` … `help/migrations/when-a-migration-fails.md` |
| `H-help-non-profits-01` | guides | 28 | 19.273 | `help/non-profits/a-free-website-for-your-nonprofit.md` … `help/non-profits/non-profits-faq.md` |
| `H-help-non-profits-02` | guides | 28 | 19.763 | `help/non-profits/non-profits-glossary.md` … `help/non-profits/volunteers/volunteers-as-editors.md` |
| `H-help-partners-01` | guides | 37 | 15.758 | `help/partners/application-checklist.md` … `help/partners/partner-faq.md` |
| `H-help-partners-02` | guides | 38 | 17.508 | `help/partners/partner-glossary.md` … `help/partners/your-partner-page.md` |
| `H-help-podcasters-01` | guides | 24 | 17.308 | `help/podcasters/a-release-calendar.md` … `help/podcasters/podcaster-checklists.md` |
| `H-help-podcasters-02` | guides | 24 | 18.399 | `help/podcasters/podcaster-faq.md` … `help/podcasters/writing-show-notes.md` |
| `H-help-press-01` | guides | 38 | 28.052 | `help/press/7x-for-reporters.md` … `help/press/fact-checking-guide.md` |
| `H-help-press-02` | guides | 38 | 25.330 | `help/press/fact-sheet-for-journalists.md` … `help/press/reporter-faq.md` |
| `H-help-press-03` | guides | 38 | 24.120 | `help/press/requesting-an-interview.md` … `help/press/story-online-editor-tinymce-8.md` |
| `H-help-press-04` | guides | 38 | 25.371 | `help/press/story-open-source-and-licenses.md` … `help/press/writing-about-the-ez-publish-years.md` |
| `H-help-project` | guides | 12 | 16.272 | `help/project/README.md` … `help/project/roadmap.md` |
| `H-help-react` | guides | 72 | 18.749 | `help/react/README.md` … `help/react/write-the-site-settings-exp-react-config.md` |
| `H-help-request-shield` | guides | 11 | 13.585 | `help/request-shield/README.md` … `help/request-shield/under-velocity.md` |
| `H-help-resellers-01` | guides | 26 | 17.393 | `help/resellers/basics/choosing-a-partner-level.md` … `help/resellers/offers/demo-sites.md` |
| `H-help-resellers-02` | guides | 27 | 18.588 | `help/resellers/offers/e-commerce-offers.md` … `help/resellers/sales/sales-process.md` |
| `H-help-site-packages-01` | guides | 26 | 27.331 | `help/site-packages/README.md` … `help/site-packages/cjw-multisite/the-cjw-themes-jumper-extension.md` |
| `H-help-site-packages-02` | guides | 26 | 29.251 | `help/site-packages/cjw-multisite/the-demo-content-package.md` … `help/site-packages/requirements/the-requirements-checklist.md` |
| `H-help-site-packages-03` | guides | 26 | 26.810 | `help/site-packages/requirements/thumbnails-and-screenshots.md` … `help/site-packages/your-own/versioning-your-own-packages.md` |
| `H-help-sponsors` | guides | 11 | 5.290 | `help/sponsors/7x-the-first-sponsor.md` … `help/sponsors/what-sponsorship-funds.md` |
| `H-help-static-publishing` | guides | 25 | 13.270 | `help/static-publishing/README.md` … `help/static-publishing/who-may-publish-roles-and-policies.md` |
| `H-help-students-01` | guides | 28 | 21.896 | `help/students/asking-for-help-and-study-groups.md` … `help/students/project-05-a-multilingual-site.md` |
| `H-help-students-02` | guides | 28 | 22.761 | `help/students/project-06-search-that-finds-the-right-things.md` … `help/students/your-first-site-three-ways.md` |
| `H-help-supporters` | guides | 12 | 5.725 | `help/supporters/advocacy.md` … `help/supporters/ways-to-support-exponential.md` |
| `H-help-theme-designers-01` | guides | 22 | 18.799 | `help/theme-designers/building-a-portfolio-and-getting-work.md` … `help/theme-designers/designing-view-modes.md` |
| `H-help-theme-designers-02` | guides | 22 | 18.841 | `help/theme-designers/designing-with-real-content.md` … `help/theme-designers/your-first-day-as-a-theme-designer.md` |
| `H-help-trainers-01` | guides | 31 | 31.214 | `help/trainers/assessments/README.md` … `help/trainers/assessments/module-05-newsletter-and-migration/README.md` |
| `H-help-trainers-02` | guides | 32 | 32.172 | `help/trainers/assessments/module-05-newsletter-and-migration/migration-practical-task.md` … `help/trainers/developers/module-03-designs-overrides-and-debugging/the-design-chain.md` |
| `H-help-trainers-03` | guides | 31 | 29.233 | `help/trainers/developers/module-04-content-classes-and-datatypes/README.md` … `help/trainers/developers/module-09-the-console-and-persistent-objects/sql-safely-with-ezdb.md` |
| `H-help-trainers-04` | guides | 32 | 30.150 | `help/trainers/developers/module-09-the-console-and-persistent-objects/the-console.md` … `help/trainers/editors-101/module-04-the-online-editor/README.md` |
| `H-help-trainers-05` | guides | 32 | 29.014 | `help/trainers/editors-101/module-04-the-online-editor/embeds-tables-and-choosing-the-editor.md` … `help/trainers/editors-201/module-03-organizing-content/README.md` |
| `H-help-trainers-06` | guides | 31 | 26.155 | `help/trainers/editors-201/module-03-organizing-content/large-operations-and-the-trash.md` … `help/trainers/exponential-intelligence/module-02-the-intelligence-tab/keeping-sending-and-discarding-drafts.md` |
| `H-help-trainers-07` | guides | 32 | 29.476 | `help/trainers/exponential-intelligence/module-03-the-edit-form/README.md` … `help/trainers/hosting-operations/module-03-databases/README.md` |
| `H-help-trainers-08` | guides | 31 | 30.410 | `help/trainers/hosting-operations/module-03-databases/choosing-a-database.md` … `help/trainers/layouts/module-01-introducing-layouts/the-five-ideas.md` |
| `H-help-trainers-09` | guides | 32 | 26.649 | `help/trainers/layouts/module-02-layouts-and-layout-types/README.md` … `help/trainers/migration/module-01-planning-a-migration/phases-and-the-checklist.md` |
| `H-help-trainers-10` | guides | 32 | 32.712 | `help/trainers/migration/module-01-planning-a-migration/rehearsal-cut-over-and-rollback.md` … `help/trainers/multisite-and-packages/module-01-siteaccesses-for-several-sites/a-siteaccess-per-language.md` |
| `H-help-trainers-11` | guides | 31 | 35.773 | `help/trainers/multisite-and-packages/module-01-siteaccesses-for-several-sites/adding-a-second-site.md` … `help/trainers/newsletter/README.md` |
| `H-help-trainers-12` | guides | 32 | 31.609 | `help/trainers/newsletter/module-01-getting-started/README.md` … `help/trainers/search/module-01-how-search-works/where-people-search.md` |
| `H-help-trainers-13` | guides | 31 | 30.751 | `help/trainers/search/module-02-indexing/README.md` … `help/trainers/site-administrators/module-02-users-and-groups/passwords-resets-and-lockouts.md` |
| `H-help-trainers-14` | guides | 32 | 32.782 | `help/trainers/site-administrators/module-02-users-and-groups/unactivated-users-and-account-checks.md` … `help/trainers/site-administrators/module-08-security/README.md` |
| `H-help-trainers-15` | guides | 32 | 35.241 | `help/trainers/site-administrators/module-08-security/content-security-policy.md` … `help/trainers/theme-designers/module-03-stylesheets-and-scripts/listing-files-in-design-ini.md` |
| `H-help-trainers-16` | guides | 31 | 30.780 | `help/trainers/theme-designers/module-03-stylesheets-and-scripts/ready-for-a-content-security-policy.md` … `help/trainers/train-the-trainer/module-01-preparing-to-teach/the-help-center-as-your-textbook.md` |
| `H-help-trainers-17` | guides | 32 | 22.473 | `help/trainers/train-the-trainer/module-01-preparing-to-teach/your-material-and-the-gfdl.md` … `help/trainers/train-the-trainer/module-06-assessment-and-follow-up/certificates-of-attendance.md` |
| `H-help-trainers-18` | guides | 32 | 19.671 | `help/trainers/train-the-trainer/module-06-assessment-and-follow-up/checking-understanding-during-class.md` … `help/trainers/workshops/module-05-capstone-projects/multilingual-event-site.md` |
| `H-help-user-management-from-the-console` | guides | 20 | 7.857 | `help/user-management-from-the-console/README.md` … `help/user-management-from-the-console/when-a-command-fails.md` |
| `H-reference-01` | guides | 94 | 31.629 | `reference/custom-tag-definition.md` … `reference/custom-tags/commerce/food_business_operator.md` |
| `H-reference-02` | guides | 94 | 21.963 | `reference/custom-tags/commerce/forward_to_friend.md` … `reference/custom-tags/commerce/roi_calculator.md` |
| `H-reference-03` | guides | 95 | 25.942 | `reference/custom-tags/commerce/room_type_card.md` … `reference/custom-tags/data/cast_list.md` |
| `H-reference-04` | guides | 94 | 13.243 | `reference/custom-tags/data/celestial_body.md` … `reference/custom-tags/data/key_figures.md` |
| `H-reference-05` | guides | 94 | 13.486 | `reference/custom-tags/data/key_result.md` … `reference/custom-tags/data/swot_analysis.md` |
| `H-reference-06` | guides | 95 | 21.741 | `reference/custom-tags/data/syllabus.md` … `reference/custom-tags/media/flipbook.md` |
| `H-reference-07` | guides | 94 | 30.493 | `reference/custom-tags/media/font_specimen.md` … `reference/custom-tags/media/podcast_series.md` |
| `H-reference-08` | guides | 95 | 27.436 | `reference/custom-tags/media/podcast_subscribe.md` … `reference/template-check-rules.md` |
| `H-root-01` | guides | 5 | 20.412 | `COMMUNITY.md` … `EXPONENTIAL_WORLD.md` |
| `H-root-02` | guides | 5 | 21.270 | `EXTENDING.md` … `INTEGRATING.md` |
| `H-root-03` | guides | 5 | 18.373 | `INTRODUCING.md` … `UNINSTALL.md` |
| `H-root-04` | guides | 6 | 41.428 | `UPDATE.md` … `translation-drafts.md` |
| `H-help-extension-development-01` | reference | 43 | 36.609 | `help/extension-development/README.md` … `help/extension-development/part-2-builder/the-exp-ini-command.md` |
| `H-help-extension-development-02` | reference | 43 | 25.923 | `help/extension-development/part-2-builder/view-modes-for-builders.md` … `help/extension-development/part-3-extension-developer/tutorials/by-hand-custom-tag.md` |
| `H-help-extension-development-03` | reference | 43 | 28.812 | `help/extension-development/part-3-extension-developer/tutorials/by-hand-datatype.md` … `help/extension-development/part-4-upgrading/old-jquery-to-jquery-4.md` |
| `H-help-extension-development-04` | reference | 43 | 30.286 | `help/extension-development/part-4-upgrading/php-8-1-to-8-5-deprecations.md` … `help/extension-development/part-7-releasing/github-releases-and-release-notes.md` |
| `H-help-extension-development-05` | reference | 44 | 24.787 | `help/extension-development/part-7-releasing/packages-ezpkg.md` … `help/extension-development/reading-paths.md` |
| `H-help-template-language-01` | reference | 16 | 18.348 | `help/template-language/README.md` … `help/template-language/moving-from-tpl-to-twig.md` |
| `H-help-template-language-02` | reference | 17 | 17.554 | `help/template-language/namespaces.md` … `help/template-language/what-the-template-language-is.md` |
| `H-help-template-operators-01` | reference | 24 | 24.150 | `help/template-operators/README.md` … `help/template-operators/menu-and-tree-operators.md` |
| `H-help-template-operators-02` | reference | 24 | 30.407 | `help/template-operators/newsletter-operators.md` … `help/template-operators/url-operators.md` |
| `H-help-build-two-ways-01` | reference | 83 | 27.828 | `help/build-two-ways/README.md` … `help/build-two-ways/examples/maintain/add-a-recipe-to-the-index.md` |
| `H-help-build-two-ways-02` | reference | 83 | 20.834 | `help/build-two-ways/examples/maintain/adjust-spacing.md` … `help/build-two-ways/examples/plan/inventory-from-the-console.md` |
| `H-help-build-two-ways-03` | reference | 84 | 30.664 | `help/build-two-ways/examples/plan/inventory-page-types.md` … `help/build-two-ways/your-own-design-extension.md` |
| `H-help-php-developers-01` | reference | 28 | 23.845 | `help/php-developers/a-php-development-checkout.md` … `help/php-developers/php-developer-faq.md` |
| `H-help-php-developers-02` | reference | 28 | 21.671 | `help/php-developers/php-developer-reading-path.md` … `help/php-developers/writing-migrations-in-php.md` |
| `H-help-cms-developers-01` | reference | 25 | 24.087 | `help/cms-developers/accessibility.md` … `help/cms-developers/headless-delivery.md` |
| `H-help-cms-developers-02` | reference | 26 | 23.364 | `help/cms-developers/images-and-image-aliases.md` … `help/cms-developers/workflows-and-triggers.md` |
| `H-help-dxp-developers-01` | reference | 36 | 22.028 | `help/dxp-developers/7x-synergy-in-your-project.md` … `help/dxp-developers/jwt-authentication.md` |
| `H-help-dxp-developers-02` | reference | 36 | 27.103 | `help/dxp-developers/layouts-core-in-dxp.md` … `help/dxp-developers/what-the-dxp-ships-and-what-it-does-not.md` |
| `H-help-software-engineers-01` | reference | 26 | 19.512 | `help/software-engineers/api-design-rest-ezjscore-headless.md` … `help/software-engineers/http-security-csp-and-proxies.md` |
| `H-help-software-engineers-02` | reference | 26 | 21.818 | `help/software-engineers/i18n-and-right-to-left.md` … `help/software-engineers/writing-portable-sql.md` |
| `H-help-web-framework-developers-01` | reference | 27 | 18.673 | `help/web-framework-developers/authentication-and-sessions.md` … `help/web-framework-developers/migrations-and-dba-schema-files.md` |
| `H-help-web-framework-developers-02` | reference | 28 | 19.518 | `help/web-framework-developers/mixing-exponential-and-a-framework.md` … `help/web-framework-developers/your-first-module-step-by-step.md` |
| `H-help-mobile-app-developers-01` | reference | 27 | 15.978 | `help/mobile-app-developers/auth/README.md` … `help/mobile-app-developers/media-and-images/images-in-rest-answers.md` |
| `H-help-mobile-app-developers-02` | reference | 28 | 18.421 | `help/mobile-app-developers/mobile-app-developers-faq.md` … `help/mobile-app-developers/which-api-for-your-app.md` |
| `H-help-database-administrators-01` | reference | 24 | 21.431 | `help/database-administrators/applying-the-6-0-15-database-update.md` … `help/database-administrators/mysql-read-replicas.md` |
| `H-help-database-administrators-02` | reference | 25 | 22.727 | `help/database-administrators/oracle-connections-and-tuning.md` … `help/database-administrators/upgrades-and-sql-update-files.md` |
| `H-help-ai-agents-01` | reference | 24 | 16.482 | `help/ai-agents/agentic-workflows/README.md` … `help/ai-agents/expai/chains-and-queued-work.md` |
| `H-help-ai-agents-02` | reference | 24 | 18.527 | `help/ai-agents/expai/configuring-a-provider.md` … `help/ai-agents/which-path-fits-your-task.md` |
| `H-help-bundlers-01` | reference | 27 | 19.612 | `help/bundlers/adding-and-removing-extensions.md` … `help/bundlers/hosting-panel-installers.md` |
| `H-help-bundlers-02` | reference | 28 | 20.810 | `help/bundlers/integrity-checks.md` … `help/bundlers/your-own-package-server.md` |
| `H-help-integrators-01` | reference | 28 | 22.024 | `help/integrators/ai-job-queue-and-mcp.md` … `help/integrators/interface-specification-template.md` |
| `H-help-integrators-02` | reference | 29 | 24.598 | `help/integrators/login-handlers-ldap-and-textfile.md` … `help/integrators/writing-an-import-script.md` |
| `H-help-sqli-import` | reference | 6 | 6.974 | `help/sqli-import/README.md` … `help/sqli-import/upgrading-from-1x.md` |
| `H-specifications-01` | reference | 14 | 19.332 | `specifications/6.0/README.md` … `specifications/6.0/help-content-package.md` |
| `H-specifications-02` | reference | 15 | 26.193 | `specifications/6.0/help-standards.md` … `specifications/6.0/platform-package-map.md` |
| `H-specifications-03` | reference | 15 | 25.270 | `specifications/6.0/platform-sqlite-installer.md` … `specifications/6.0/xrowextract.md` |
| `H-standards-01` | reference | 18 | 35.056 | `standards/README.md` … `standards/patterns/area-extension-bcgooglesitemaps.md` |
| `H-standards-02` | reference | 18 | 21.769 | `standards/patterns/area-extension-bcwebsitestatistics.md` … `standards/patterns/area-extension-explayouts-content-browser.md` |
| `H-standards-03` | reference | 19 | 15.551 | `standards/patterns/area-extension-explayouts-core.md` … `standards/patterns/area-extension-ezautosave.md` |
| `H-standards-04` | reference | 18 | 10.141 | `standards/patterns/area-extension-ezdemo.md` … `standards/patterns/area-extension-ezprestapiprovider.md` |
| `H-standards-05` | reference | 19 | 10.278 | `standards/patterns/area-extension-ezssp.md` … `standards/patterns/area-extension-sevenx-themes-super.md` |
| `H-standards-06` | reference | 18 | 21.979 | `standards/patterns/area-extension-sqliimport.md` … `standards/patterns/area-kernel-classes-datatable.md` |
| `H-standards-07` | reference | 19 | 10.021 | `standards/patterns/area-kernel-classes-datatypes.md` … `standards/patterns/area-kernel-classes-secrets.md` |
| `H-standards-08` | reference | 18 | 23.028 | `standards/patterns/area-kernel-classes-shopaccounthandlers.md` … `standards/patterns/area-kernel-private-classes-httpcache.md` |
| `H-standards-09` | reference | 19 | 21.656 | `standards/patterns/area-kernel-private-classes-requestrules.md` … `standards/patterns/area-lib-eztemplate.md` |
| `H-standards-10` | reference | 18 | 90.563 | `standards/patterns/area-lib-ezutils.md` … `standards/patterns/module-view.md` |
| `H-standards-11` | reference | 19 | 58.533 | `standards/patterns/observer.md` … `standards/web-platform.md` |
| `H-bc-01` | reference | 11 | 43.763 | `bc/5.90/README.md` … `bc/6.0/admin4-styling.md` |
| `H-bc-02` | reference | 11 | 65.582 | `bc/6.0/admin4l.md` … `bc/6.0/bookmarks-of-system-pages.md` |
| `H-bc-03` | reference | 11 | 21.347 | `bc/6.0/cache-console.md` … `bc/6.0/content-object-fallback-locale.md` |
| `H-bc-04` | reference | 11 | 26.240 | `bc/6.0/content-removal-checks.md` … `bc/6.0/expinfo-operator.md` |
| `H-bc-05` | reference | 12 | 25.000 | `bc/6.0/exponentialsdk-and-exponential-cron.md` … `bc/6.0/help-content-dita-ebooks-reviews.md` |
| `H-bc-06` | reference | 11 | 22.895 | `bc/6.0/help-content-workflow-feedback.md` … `bc/6.0/kickstartercli.md` |
| `H-bc-07` | reference | 11 | 10.152 | `bc/6.0/legacy-fork-fixes.md` … `bc/6.0/love/PHP8-REVIEW.md` |
| `H-bc-08` | reference | 11 | 20.274 | `bc/6.0/love/README.md` … `bc/6.0/multi-node-edit.md` |
| `H-bc-09` | reference | 11 | 12.276 | `bc/6.0/node-list-distinct.md` … `bc/6.0/passkeys-and-verify-its-you.md` |
| `H-bc-10` | reference | 12 | 19.574 | `bc/6.0/password-change-at-next-sign-in.md` … `bc/6.0/preload.md` |
| `H-bc-11` | reference | 11 | 54.024 | `bc/6.0/rad-extension-points.md` … `bc/6.0/search-links-with-view-parameters.md` |
| `H-bc-12` | reference | 11 | 17.452 | `bc/6.0/setup-wizard-on-installed-site.md` … `bc/6.0/static-publishing.md` |
| `H-bc-13` | reference | 11 | 28.857 | `bc/6.0/subitems-table-options.md` … `bc/6.0/velocity-engine-upgrade-notes.md` |
| `H-bc-14` | reference | 12 | 25.436 | `bc/6.0/velocity-engines.md` … `bc/6.0/yui-removal.md` |
| `H-history-01` | reference | 23 | 9.704 | `history/2023/2023-12.md` … `history/2025/2025-09.md` |
| `H-history-02` | reference | 24 | 42.503 | `history/2025/2025-10.md` … `history/ecosystem/adminneo.md` |
| `H-history-03` | reference | 24 | 20.859 | `history/ecosystem/cjw-exponential-platform-nexus.md` … `history/ecosystem/ezplatform-query-fieldtype.md` |
| `H-history-04` | reference | 24 | 11.149 | `history/ecosystem/ezplatform-richtext.md` … `history/ecosystem/months/2021-10.md` |
| `H-history-05` | reference | 24 | 9.108 | `history/ecosystem/months/2021-11.md` … `history/ecosystem/months/2024-10.md` |
| `H-history-06` | reference | 24 | 19.259 | `history/ecosystem/months/2024-11.md` … `history/ecosystem/oss-skeleton.md` |
| `H-history-07` | reference | 24 | 20.846 | `history/ecosystem/oss.md` … `history/extensions/ezjscore.md` |
| `H-history-08` | reference | 24 | 18.075 | `history/extensions/ezmbpaex.md` … `history/extensions/months/2024-08.md` |
| `H-history-09` | reference | 24 | 24.372 | `history/extensions/months/2024-09.md` … `history/extensions/sevenx_valkey_cache.md` |
| `H-history-10` | reference | 24 | 73.419 | `history/extensions/swark.md` … `history/ledger/exp_enhanced_link.md` |
| `H-history-11` | reference | 24 | 79.951 | `history/ledger/explayouts_ui.md` … `history/ledger/ezoe.md` |
| `H-history-12` | reference | 24 | 7.378 | `history/ledger/ezpaypal.md` … `history/ledger/eztags.md` |
| `H-history-13` | reference | 24 | 33.737 | `history/ledger/ezupdate.md` … `history/ledger/recaptcha.md` |
| `H-history-14` | reference | 24 | 40.503 | `history/ledger/sevenx-recipes.md` … `history/velocity/installers-and-packages.md` |
| `H-examples` | reference | 29 | 27.339 | `examples/README.md` … `examples/web-servers/velocity.md` |
| `X01` | tables | 1.142 Einträge | 26.417 | `descriptions/01-command-accesscheck.json` … `descriptions/05-ini-settings-content-ini.json` |
| `X02` | tables | 598 Einträge | 27.047 | `descriptions/06-ini-settings-debugbar-ini.json` … `descriptions/08-ini-settings-package-ini.json` |
| `X03` | tables | 438 Einträge | 19.034 | `descriptions/09-ini-settings-site-ini.json` … `descriptions/10-ini-settings-site-ini-runnablesettings-listeners.json` |
| `X04` | tables | 931 Einträge | 29.928 | `descriptions/11-ini-settings-syscard-ini.json` … `descriptions/23-migration-admin-2026-11-01.json` |
| `X05` | tables | 999 Einträge | 23.763 | `descriptions/23-migration-yaml-engine-2026-11-01.json` … `descriptions/57-user-removal-leftovers-2026-12-06.json` |
| `X06` | tables | 1.044 Einträge | 23.935 | `descriptions/58-docs-catchup-2026-12-15.json` … `strings.json` |

</details>

<details><summary>Die 12 Teile des Administrationskatalogs</summary>

| Teil | Texte | Wörter | Kontexte (erster … letzter) |
|---|---:|---:|---|
| `A01` | 1.969 | 12.377 | `contentstructuremenu/show_content_structure` … `design/admin/dashboard/wishlist` |
| `A02` | 1.988 | 11.969 | `design/admin/error/kernel` … `design/admin/pdf/edit` |
| `A03` | 1.948 | 12.917 | `design/admin/pdf/list` … `design/admin/setup/extensions` |
| `A04` | 1.983 | 20.981 | `design/admin/setup/info` … `design/admin/setup/rad/override` |
| `A05` | 1.998 | 14.899 | `design/admin/setup/rad/settings` … `design/admin/visual/templateview` |
| `A06` | 1.998 | 9.072 | `design/admin/visual/toolbar` … `design/standard/section` |
| `A07` | 1.937 | 13.770 | `design/standard/setup` … `kernel/collaboration` |
| `A08` | 1.856 | 13.346 | `kernel/content` … `kernel/contentfinder` |
| `A09` | 1.953 | 10.385 | `design/admin/audit` … `design/admin/mailpreferences` |
| `A10` | 1.953 | 13.339 | `design/standard/mailpreferences` … `kernel/user/security/mail` |
| `A11` | 1.957 | 12.428 | `design/admin/graphql` … `kernel/encryption` |
| `A12` | 295 | 1.467 | `design/admin/encryption` … `kernel/customtag` |

</details>

### Sprachen ohne Übersetzung

Die Sprachen der mitgelieferten Locales, die die Administration auf Englisch zeigt, die Sprachen, die auf einem Branch übersetzt werden, und Sprachen mit fünf Millionen Sprechern oder mehr, für die es noch keine Locale gibt (der Code ist ein Vorschlag). Sortiert nach Sprechern je Schwierigkeitspunkt.

| Sprache | Code | Sprecher (Mio.) | Schrift | Richtung | Schwierigkeit | Stand |
|---|---|---:|---|---|:-:|---|
| Haitianisch | `hat-HT` | 13 | Latn | LTR | 2 | neue Locale, Welle #170 |
| Saraiki | `skr-PK` | 26 | Arab | RTL | 5 | neue Locale, Welle #183 |
| Setswana | `tsn-ZA` | 14 | Latn | LTR | 3 | neue Locale, Welle #196 |
| Dioula | `dyu-CI` | 12 | Latn | LTR | 3 | neue Locale, Welle #209 |
| Chichewa | `nya-MW` | 15 | Latn | LTR | 4 | neue Locale, Welle #222 |
| Nord-Sotho | `nso-ZA` | 14 | Latn | LTR | 4 | neue Locale, Welle #235 |
| Sesotho | `sot-ZA` | 14 | Latn | LTR | 4 | neue Locale, Welle #248 |
| Mòoré | `mos-BF` | 10 | Latn | LTR | 3 | neue Locale, Welle #261 |
| Südaserbaidschanisch | `azb-IR` | 15 | Arab | RTL | 5 | neue Locale, Welle #274 |
| Kanuri | `kau-NG` | 10 | Latn | LTR | 4 | neue Locale, Welle #287 |
| Makua | `vmw-MZ` | 9 | Latn | LTR | 4 | neue Locale, Welle #300 |
| Kikongo | `kon-CD` | 7 | Latn | LTR | 4 | neue Locale, Welle #313 |
| Luhya | `luy-KE` | 7 | Latn | LTR | 4 | neue Locale, Welle #326 |
| Xitsonga | `tso-ZA` | 7 | Latn | LTR | 4 | neue Locale, Welle #339 |
| Umbundu | `umb-AO` | 7 | Latn | LTR | 4 | neue Locale, Welle #352 |
| Luo | `luo-KE` | 5 | Latn | LTR | 3 | neue Locale, Welle #365 |
| Sango | `sag-CF` | 5 | Latn | LTR | 3 | neue Locale, Welle #378 |
| Belutschisch | `bal-PK` | 8 | Arab | RTL | 5 | neue Locale, Welle #391 |
| Kalenjin | `kln-KE` | 6 | Latn | LTR | 4 | neue Locale, Welle #404 |
| Tshiluba | `lua-CD` | 6 | Latn | LTR | 4 | neue Locale, Welle #417 |
| Sukuma | `suk-TZ` | 5 | Latn | LTR | 4 | neue Locale, Welle #430 |
| ale-US | `ale-US` | – | Latn | LTR | 3 | Welle #443 |
| arn-CL | `arn-CL` | – | Latn | LTR | 3 | Welle #455 |
| aym-BO | `aym-BO` | – | Latn | LTR | 3 | Welle #467 |
| chr-US | `chr-US` | – | Latn | LTR | 3 | Welle #479 |
| cre-CA | `cre-CA` | – | Latn | LTR | 3 | Welle #491 |
| ems-US | `ems-US` | – | Latn | LTR | 3 | Welle #503 |
| esu-US | `esu-US` | – | Latn | LTR | 3 | Welle #515 |
| gwi-US | `gwi-US` | – | Latn | LTR | 3 | Welle #527 |
| hai-US | `hai-US` | – | Latn | LTR | 3 | Welle #539 |
| iku-CA | `iku-CA` | – | Latn | LTR | 3 | Welle #551 |
| ipk-US | `ipk-US` | – | Latn | LTR | 3 | Welle #563 |
| lkt-US | `lkt-US` | – | Latn | LTR | 3 | Welle #575 |
| moh-CA | `moh-CA` | – | Latn | LTR | 3 | Welle #587 |
| nah-MX | `nah-MX` | – | Latn | LTR | 3 | Welle #599 |
| nav-US | `nav-US` | – | Latn | LTR | 3 | Welle #611 |
| oji-CA | `oji-CA` | – | Latn | LTR | 3 | Welle #623 |
| quc-GT | `quc-GT` | – | Latn | LTR | 3 | Welle #635 |
| tli-US | `tli-US` | – | Latn | LTR | 3 | Welle #647 |
| tsi-US | `tsi-US` | – | Latn | LTR | 3 | Welle #659 |
| yua-MX | `yua-MX` | – | Latn | LTR | 3 | Welle #671 |

### Die Warteschlange: die ersten 60 Wellen

| Phase | Wellen |
|---|---:|
| 1. Kataloge der Prioritätsgruppe | 8 |
| 2. Deutsch: Hilfe des Alltags | 0 |
| 3. Hilfe des Alltags der Prioritätsgruppe | 161 |
| 4. Neue Übersetzungen | 513 |
| 5. Erweiterungen der übrigen Sprachen | 146 |
| 6. Hilfe des Alltags der übrigen Sprachen | 3.358 |
| 7. Übrige Hilfe der Prioritätsgruppe | 1.602 |
| 8. Übrige Hilfe der übrigen Sprachen | 33.288 |

| # | Welle | Sprache | Arbeitspaket | Umfang (offen) | Schwierigkeit | Voraussetzungen |
|---:|---|---|---|---|:-:|---|
| 1 | `ger-DE/E` | Deutsch | Mitgelieferte Erweiterungen | 135 von 1.223 Texten | 2 | `GUIDE.md` |
| 2 | `ara-SA/E` | Arabisch | Mitgelieferte Erweiterungen | 661 von 1.223 Texten | 4 | `GUIDE.md`, RTL |
| 3 | `tur-TR/E` | Türkisch | Mitgelieferte Erweiterungen | 661 von 1.223 Texten | 2 | `GUIDE.md` |
| 4 | `ukr-UA/E` | Ukrainisch | Mitgelieferte Erweiterungen | 661 von 1.223 Texten | 3 | `GUIDE.md` |
| 5 | `rus-RU/E` | Russisch | Mitgelieferte Erweiterungen | 661 von 1.223 Texten | 3 | `GUIDE.md` |
| 6 | `fas-IR/E` | Persisch | Mitgelieferte Erweiterungen | 661 von 1.223 Texten | 4 | `GUIDE.md`, RTL |
| 7 | `pus-AF/E` | Paschtu | Mitgelieferte Erweiterungen | 661 von 1.223 Texten | 5 | `GUIDE.md`, RTL |
| 8 | `kur-TR/E` | Kurdisch (Kurmandschi) | Mitgelieferte Erweiterungen | 661 von 1.223 Texten | 3 | `GUIDE.md` |
| 9 | `ara-SA/S` | Arabisch | Hilfe einrichten | klein | 4 | `GUIDE.md`, RTL, PDF-Schrift Arab |
| 10 | `tur-TR/S` | Türkisch | Hilfe einrichten | klein | 2 | `GUIDE.md` |
| 11 | `ukr-UA/S` | Ukrainisch | Hilfe einrichten | klein | 3 | `GUIDE.md` |
| 12 | `rus-RU/S` | Russisch | Hilfe einrichten | klein | 3 | `GUIDE.md` |
| 13 | `fas-IR/S` | Persisch | Hilfe einrichten | klein | 4 | `GUIDE.md`, RTL, PDF-Schrift Arab |
| 14 | `pus-AF/S` | Paschtu | Hilfe einrichten | klein | 5 | `GUIDE.md`, RTL, PDF-Schrift Arab |
| 15 | `kur-TR/S` | Kurdisch (Kurmandschi) | Hilfe einrichten | klein | 3 | `GUIDE.md` |
| 16 | `ara-SA/H-help-01` | Arabisch | Hilfe `H-help-01` | 13 Seiten, 49.740 Wörter | 4 | `GUIDE.md`, RTL, PDF-Schrift Arab, Wellen `S` und Administration |
| 17 | `tur-TR/H-help-01` | Türkisch | Hilfe `H-help-01` | 13 Seiten, 49.740 Wörter | 2 | `GUIDE.md`, Wellen `S` und Administration |
| 18 | `ukr-UA/H-help-01` | Ukrainisch | Hilfe `H-help-01` | 13 Seiten, 49.740 Wörter | 3 | `GUIDE.md`, Wellen `S` und Administration |
| 19 | `rus-RU/H-help-01` | Russisch | Hilfe `H-help-01` | 13 Seiten, 49.740 Wörter | 3 | `GUIDE.md`, Wellen `S` und Administration |
| 20 | `fas-IR/H-help-01` | Persisch | Hilfe `H-help-01` | 13 Seiten, 49.740 Wörter | 4 | `GUIDE.md`, RTL, PDF-Schrift Arab, Wellen `S` und Administration |
| 21 | `pus-AF/H-help-01` | Paschtu | Hilfe `H-help-01` | 13 Seiten, 49.740 Wörter | 5 | `GUIDE.md`, RTL, PDF-Schrift Arab, Wellen `S` und Administration |
| 22 | `kur-TR/H-help-01` | Kurdisch (Kurmandschi) | Hilfe `H-help-01` | 13 Seiten, 49.740 Wörter | 3 | `GUIDE.md`, Wellen `S` und Administration |
| 23 | `ara-SA/H-help-02` | Arabisch | Hilfe `H-help-02` | 13 Seiten, 15.111 Wörter | 4 | `GUIDE.md`, RTL, PDF-Schrift Arab, Wellen `S` und Administration |
| 24 | `tur-TR/H-help-02` | Türkisch | Hilfe `H-help-02` | 13 Seiten, 15.111 Wörter | 2 | `GUIDE.md`, Wellen `S` und Administration |
| 25 | `ukr-UA/H-help-02` | Ukrainisch | Hilfe `H-help-02` | 13 Seiten, 15.111 Wörter | 3 | `GUIDE.md`, Wellen `S` und Administration |
| 26 | `rus-RU/H-help-02` | Russisch | Hilfe `H-help-02` | 13 Seiten, 15.111 Wörter | 3 | `GUIDE.md`, Wellen `S` und Administration |
| 27 | `fas-IR/H-help-02` | Persisch | Hilfe `H-help-02` | 13 Seiten, 15.111 Wörter | 4 | `GUIDE.md`, RTL, PDF-Schrift Arab, Wellen `S` und Administration |
| 28 | `pus-AF/H-help-02` | Paschtu | Hilfe `H-help-02` | 13 Seiten, 15.111 Wörter | 5 | `GUIDE.md`, RTL, PDF-Schrift Arab, Wellen `S` und Administration |
| 29 | `kur-TR/H-help-02` | Kurdisch (Kurmandschi) | Hilfe `H-help-02` | 13 Seiten, 15.111 Wörter | 3 | `GUIDE.md`, Wellen `S` und Administration |
| 30 | `ara-SA/H-help-03` | Arabisch | Hilfe `H-help-03` | 13 Seiten, 15.992 Wörter | 4 | `GUIDE.md`, RTL, PDF-Schrift Arab, Wellen `S` und Administration |
| 31 | `tur-TR/H-help-03` | Türkisch | Hilfe `H-help-03` | 13 Seiten, 15.992 Wörter | 2 | `GUIDE.md`, Wellen `S` und Administration |
| 32 | `ukr-UA/H-help-03` | Ukrainisch | Hilfe `H-help-03` | 13 Seiten, 15.992 Wörter | 3 | `GUIDE.md`, Wellen `S` und Administration |
| 33 | `rus-RU/H-help-03` | Russisch | Hilfe `H-help-03` | 13 Seiten, 15.992 Wörter | 3 | `GUIDE.md`, Wellen `S` und Administration |
| 34 | `fas-IR/H-help-03` | Persisch | Hilfe `H-help-03` | 13 Seiten, 15.992 Wörter | 4 | `GUIDE.md`, RTL, PDF-Schrift Arab, Wellen `S` und Administration |
| 35 | `pus-AF/H-help-03` | Paschtu | Hilfe `H-help-03` | 13 Seiten, 15.992 Wörter | 5 | `GUIDE.md`, RTL, PDF-Schrift Arab, Wellen `S` und Administration |
| 36 | `kur-TR/H-help-03` | Kurdisch (Kurmandschi) | Hilfe `H-help-03` | 13 Seiten, 15.992 Wörter | 3 | `GUIDE.md`, Wellen `S` und Administration |
| 37 | `ara-SA/H-help-04` | Arabisch | Hilfe `H-help-04` | 13 Seiten, 34.855 Wörter | 4 | `GUIDE.md`, RTL, PDF-Schrift Arab, Wellen `S` und Administration |
| 38 | `tur-TR/H-help-04` | Türkisch | Hilfe `H-help-04` | 13 Seiten, 34.855 Wörter | 2 | `GUIDE.md`, Wellen `S` und Administration |
| 39 | `ukr-UA/H-help-04` | Ukrainisch | Hilfe `H-help-04` | 13 Seiten, 34.855 Wörter | 3 | `GUIDE.md`, Wellen `S` und Administration |
| 40 | `rus-RU/H-help-04` | Russisch | Hilfe `H-help-04` | 13 Seiten, 34.855 Wörter | 3 | `GUIDE.md`, Wellen `S` und Administration |
| 41 | `fas-IR/H-help-04` | Persisch | Hilfe `H-help-04` | 13 Seiten, 34.855 Wörter | 4 | `GUIDE.md`, RTL, PDF-Schrift Arab, Wellen `S` und Administration |
| 42 | `pus-AF/H-help-04` | Paschtu | Hilfe `H-help-04` | 13 Seiten, 34.855 Wörter | 5 | `GUIDE.md`, RTL, PDF-Schrift Arab, Wellen `S` und Administration |
| 43 | `kur-TR/H-help-04` | Kurdisch (Kurmandschi) | Hilfe `H-help-04` | 13 Seiten, 34.855 Wörter | 3 | `GUIDE.md`, Wellen `S` und Administration |
| 44 | `ara-SA/H-help-manual-01` | Arabisch | Hilfe `H-help-manual-01` | 44 Seiten, 18.047 Wörter | 4 | `GUIDE.md`, RTL, PDF-Schrift Arab, Wellen `S` und Administration |
| 45 | `tur-TR/H-help-manual-01` | Türkisch | Hilfe `H-help-manual-01` | 44 Seiten, 18.047 Wörter | 2 | `GUIDE.md`, Wellen `S` und Administration |
| 46 | `ukr-UA/H-help-manual-01` | Ukrainisch | Hilfe `H-help-manual-01` | 44 Seiten, 18.047 Wörter | 3 | `GUIDE.md`, Wellen `S` und Administration |
| 47 | `rus-RU/H-help-manual-01` | Russisch | Hilfe `H-help-manual-01` | 44 Seiten, 18.047 Wörter | 3 | `GUIDE.md`, Wellen `S` und Administration |
| 48 | `fas-IR/H-help-manual-01` | Persisch | Hilfe `H-help-manual-01` | 44 Seiten, 18.047 Wörter | 4 | `GUIDE.md`, RTL, PDF-Schrift Arab, Wellen `S` und Administration |
| 49 | `pus-AF/H-help-manual-01` | Paschtu | Hilfe `H-help-manual-01` | 44 Seiten, 18.047 Wörter | 5 | `GUIDE.md`, RTL, PDF-Schrift Arab, Wellen `S` und Administration |
| 50 | `kur-TR/H-help-manual-01` | Kurdisch (Kurmandschi) | Hilfe `H-help-manual-01` | 44 Seiten, 18.047 Wörter | 3 | `GUIDE.md`, Wellen `S` und Administration |
| 51 | `ara-SA/H-help-manual-02` | Arabisch | Hilfe `H-help-manual-02` | 44 Seiten, 18.763 Wörter | 4 | `GUIDE.md`, RTL, PDF-Schrift Arab, Wellen `S` und Administration |
| 52 | `tur-TR/H-help-manual-02` | Türkisch | Hilfe `H-help-manual-02` | 44 Seiten, 18.763 Wörter | 2 | `GUIDE.md`, Wellen `S` und Administration |
| 53 | `ukr-UA/H-help-manual-02` | Ukrainisch | Hilfe `H-help-manual-02` | 44 Seiten, 18.763 Wörter | 3 | `GUIDE.md`, Wellen `S` und Administration |
| 54 | `rus-RU/H-help-manual-02` | Russisch | Hilfe `H-help-manual-02` | 44 Seiten, 18.763 Wörter | 3 | `GUIDE.md`, Wellen `S` und Administration |
| 55 | `fas-IR/H-help-manual-02` | Persisch | Hilfe `H-help-manual-02` | 44 Seiten, 18.763 Wörter | 4 | `GUIDE.md`, RTL, PDF-Schrift Arab, Wellen `S` und Administration |
| 56 | `pus-AF/H-help-manual-02` | Paschtu | Hilfe `H-help-manual-02` | 44 Seiten, 18.763 Wörter | 5 | `GUIDE.md`, RTL, PDF-Schrift Arab, Wellen `S` und Administration |
| 57 | `kur-TR/H-help-manual-02` | Kurdisch (Kurmandschi) | Hilfe `H-help-manual-02` | 44 Seiten, 18.763 Wörter | 3 | `GUIDE.md`, Wellen `S` und Administration |
| 58 | `ara-SA/H-help-non-technical-people` | Arabisch | Hilfe `H-help-non-technical-people` | 48 Seiten, 28.376 Wörter | 4 | `GUIDE.md`, RTL, PDF-Schrift Arab, Wellen `S` und Administration |
| 59 | `tur-TR/H-help-non-technical-people` | Türkisch | Hilfe `H-help-non-technical-people` | 48 Seiten, 28.376 Wörter | 2 | `GUIDE.md`, Wellen `S` und Administration |
| 60 | `ukr-UA/H-help-non-technical-people` | Ukrainisch | Hilfe `H-help-non-technical-people` | 48 Seiten, 28.376 Wörter | 3 | `GUIDE.md`, Wellen `S` und Administration |

Die ganze Warteschlange und die Seiten einer Welle: `./console exp:i18n waves --list`, `./console exp:i18n waves --wave=<Welle>`.

Erzeugt mit `./console exp:i18n waves`; `./console exp:i18n waves --check` und der Test `expI18nTranslationWavesTest` schlagen fehl, sobald ein Prozentwert nicht mehr stimmt oder ein Umfang um mehr als 3 % abweicht.
<!-- exp:i18n waves data {"status":{"afr-ZA":[100,46,0,0],"aka-GH":[100,46,0,0],"amh-ET":[100,46,0,0],"ara-SA":[100,46,0,0],"arc-IQ":[100,46,0,0],"asm-IN":[100,46,0,0],"ast-ES":[100,46,0,0],"aze-AZ":[100,46,0,0],"bam-ML":[100,46,0,0],"bel-BY":[100,46,0,0],"ben-BD":[100,46,0,0],"bho-IN":[100,46,0,0],"bod-CN":[100,46,0,0],"bos-BA":[100,46,0,0],"bre-FR":[100,46,0,0],"brx-IN":[100,46,0,0],"bul-BG":[100,46,0,0],"cat-ES":[100,46,0,0],"ceb-PH":[100,46,0,0],"che-RU":[100,46,0,0],"chi-CN":[100,46,0,0],"chi-TW":[100,46,0,0],"ckb-IQ":[100,46,0,0],"cro-HR":[100,46,0,0],"cym-GB":[100,46,0,0],"cze-CZ":[100,46,0,0],"dan-DK":[100,46,0,0],"div-MV":[100,46,0,0],"doi-IN":[100,46,0,0],"dsb-DE":[100,46,0,0],"dut-NL":[100,46,0,0],"dzo-BT":[100,46,0,0],"ell-GR":[100,46,0,0],"eng-AU":[100,100,100,100],"eng-US":[100,100,100,100],"epo-EO":[100,46,0,0],"esl-ES":[100,46,0,0],"esl-MX":[100,46,0,0],"est-EE":[100,46,0,0],"eus-ES":[100,46,0,0],"ewe-GH":[100,46,0,0],"fao-FO":[100,46,0,0],"fas-AF":[100,46,0,0],"fas-IR":[100,46,0,0],"fil-PH":[100,46,0,0],"fin-FI":[100,46,0,0],"fre-FR":[100,46,0,0],"fry-NL":[100,46,0,0],"ful-SN":[100,46,0,0],"ger-DE":[100,89,100,99],"gla-GB":[100,46,0,0],"gle-IE":[100,46,0,0],"glg-ES":[100,46,0,0],"grn-PY":[100,37,0,0],"guj-IN":[100,46,0,0],"hau-NG":[100,46,0,0],"haw-US":[100,46,0,0],"heb-IL":[100,46,0,0],"hin-IN":[100,46,0,0],"hsb-DE":[100,46,0,0],"hun-HU":[100,46,0,0],"huy-IL":[100,46,0,0],"hye-AM":[100,46,0,0],"ibo-NG":[100,46,0,0],"ind-ID":[100,46,0,0],"isl-IS":[100,46,0,0],"ita-IT":[100,46,0,0],"jav-ID":[100,46,0,0],"jpn-JP":[100,46,0,0],"kab-DZ":[100,46,0,0],"kal-GL":[100,46,0,0],"kan-IN":[100,46,0,0],"kas-IN":[100,46,0,0],"kat-GE":[100,46,0,0],"kaz-KZ":[100,46,0,0],"khm-KH":[100,46,0,0],"kik-KE":[100,46,0,0],"kin-RW":[100,46,0,0],"kir-KG":[100,46,0,0],"kok-IN":[100,46,0,0],"kor-KP":[100,46,0,0],"kor-KR":[100,46,0,0],"kur-TR":[100,46,0,0],"lao-LA":[100,46,0,0],"lat-VA":[100,46,0,0],"lav-LV":[100,46,0,0],"lin-CD":[100,46,0,0],"lit-LT":[100,46,0,0],"ltz-LU":[100,46,0,0],"lug-UG":[100,46,0,0],"mai-IN":[100,46,0,0],"mal-IN":[100,46,0,0],"mar-IN":[100,46,0,0],"mkd-MK":[100,46,0,0],"mlg-MG":[100,46,0,0],"mlt-MT":[100,46,0,0],"mni-IN":[100,46,0,0],"mon-MN":[100,46,0,0],"mri-NZ":[100,46,0,0],"msa-MY":[100,46,0,0],"mya-MM":[100,46,0,0],"nep-NP":[100,46,0,0],"nor-NO":[100,46,0,0],"nqo-GN":[100,46,0,0],"oci-FR":[100,46,0,0],"ori-IN":[100,46,0,0],"orm-ET":[100,46,0,0],"pan-IN":[100,46,0,0],"pcm-NG":[100,46,0,0],"pnb-PK":[100,46,0,0],"pol-PL":[100,46,0,0],"por-BR":[100,46,0,0],"por-PT":[100,46,0,0],"pus-AF":[100,46,0,0],"que-PE":[100,46,0,0],"roh-CH":[100,46,0,0],"ron-RO":[100,46,0,0],"run-BI":[100,46,0,0],"rus-RU":[100,46,0,0],"san-IN":[100,46,0,0],"sat-IN":[100,46,0,0],"ser-SR":[100,46,0,0],"sin-LK":[100,46,0,0],"slk-SK":[100,46,0,0],"slv-SI":[100,46,0,0],"sme-NO":[100,46,0,0],"sna-ZW":[100,46,0,0],"snd-PK":[100,46,0,0],"som-SO":[100,46,0,0],"sqi-AL":[100,46,0,0],"srp-RS":[100,46,0,0],"sun-ID":[100,46,0,0],"swa-KE":[100,46,0,0],"swe-SE":[100,46,0,0],"syr-IQ":[100,46,0,0],"tam-IN":[100,46,0,0],"tat-RU":[100,46,0,0],"tel-IN":[100,46,0,0],"tgk-TJ":[100,46,0,0],"tha-TH":[100,46,0,0],"tir-ET":[100,46,0,0],"tlh-QO":[100,46,0,0],"ton-TO":[100,46,0,0],"tuk-TM":[100,46,0,0],"tur-TR":[100,46,0,0],"uig-CN":[100,46,0,0],"ukr-UA":[100,46,0,0],"urd-PK":[100,46,0,0],"uzb-UZ":[100,46,0,0],"vie-VN":[100,46,0,0],"wol-SN":[100,46,0,0],"xho-ZA":[100,46,0,0],"yid-US":[100,46,0,0],"yor-NG":[100,46,0,0],"zgh-MA":[100,46,0,0],"zul-ZA":[100,46,0,0]},"sizes":{"messages":21835,"extensions":1223,"parts":250,"daily_pages":440,"daily_words":587042,"guides_pages":5133,"guides_words":3692745,"reference_pages":1871,"reference_words":1965849,"tables_pages":0,"tables_words":150124},"waves":39076,"untranslated":["hat-HT","skr-PK","tsn-ZA","dyu-CI","nya-MW","nso-ZA","sot-ZA","mos-BF","azb-IR","kau-NG","vmw-MZ","kon-CD","luy-KE","tso-ZA","umb-AO","luo-KE","sag-CF","bal-PK","kln-KE","lua-CD","suk-TZ","ale-US","arn-CL","aym-BO","chr-US","cre-CA","ems-US","esu-US","gwi-US","hai-US","iku-CA","ipk-US","lkt-US","moh-CA","nah-MX","nav-US","oji-CA","quc-GT","tli-US","tsi-US","yua-MX"]} -->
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
