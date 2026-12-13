---
summary: A measured plan, in small independent waves, that brings every language of Exponential to daily use, administration, extensions and help, so that nobody needs English to work with the product; the priority group of the home languages of refugee children in Hamburg comes first.
---
# Translation waves: every language to daily use

The goal is that a person can work with Exponential in their own language every day, without ever falling back to
English: the administration, the extensions they use and the help. This page measures where each language stands and
cuts the remaining work into **waves**. A wave is one language and one work set, small enough for one translator (a
person or an agent) to start and finish in one sitting, at any time, independently of every other wave.

The figures and the queue below are generated from the files of this release; the rest of the page explains how a
wave is done and checked. The languages, their locales and their administration translations are described in
[Languages in Exponential](languages.md).

## Contents

1. [The plan, measured](#the-plan-measured): [where each language stands](#where-each-language-stands),
   [the help in tiers](#the-help-in-tiers), [languages without a translation](#languages-without-a-translation),
   [the queue](#the-queue-the-first-60-waves)
2. [What the waves are](#what-the-waves-are)
3. [The order of the waves](#the-order-of-the-waves)
4. [Before a wave: the prerequisites](#before-a-wave-the-prerequisites)
5. [How each kind of wave is done](#how-each-kind-of-wave-is-done)
6. [The checks after every wave](#the-checks-after-every-wave)
7. [Traps](#traps)
8. [Done: daily use and the goal](#done-daily-use-and-the-goal)
9. [Speakers and difficulty](#speakers-and-difficulty)
10. [Keeping this page current](#keeping-this-page-current)

## The plan, measured

<!-- generated: exp:i18n waves 2026-12-13 (start) -->
**Measured on 13 December 2026** by `./console exp:i18n waves` from the files of this release (no database):

| What | Size |
|---|---:|
| Administration: strings of `share/translations/untranslated/translation.ts`, in 11 parts | **21,457** (144,505 words) |
| Shipped extensions (`expimageeditor`, `expworkflow`, `ezjscore`, `ezoe`) | **1,223** strings |
| Help: pages below `doc/eng-us/` (the generated example pages left out) | **6,313** pages, 5,813,344 words |
| Help: tables of the generated example pages (`.examples/`) | **4,493** entries, 126,321 words |
| Administration translations, complete of them | **156**, 3 |
| of them in daily use (administration, extensions and daily-use help ≥ 97 %) | **2** |
| Languages without an administration translation ([list](#languages-without-a-translation)), being translated on a branch | **41**, 0 |
| Waves to 100 % in every language | **37,144** |

### Where each language stands

Percent of the strings (administration, extensions) and of the words (help), rounded down. **Bold**: below 97 %. "Daily-use help" is the part for editors, users and administrators ([tiers](#the-help-in-tiers)).

| Language | Code | Speakers (millions) | Difficulty | Administration | Extensions | Daily-use help | All help | Waves left | Next wave |
|---|---|---:|:-:|---:|---:|---:|---:|---:|---|
| Afrikaans | `afr-ZA` | 17 | 2 | 99 | **46** | **0** | **0** | 239 | #910 `A02` |
| Akan | `aka-GH` | 11 | 3 | 99 | **46** | **0** | **0** | 239 | #1034 `A02` |
| Albanian | `sqi-AL` | 8 | 2 | 99 | **46** | **0** | **0** | 239 | #1030 `A02` |
| Amharic | `amh-ET` | 60 | 4 | 99 | **46** | **0** | **0** | 242 | #831 `A01` |
| Arabic | `ara-SA` | 400 | 4 | 99 | **46** | **0** | **0** | 239 | #2 `A02` |
| Aramaic | `arc-IQ` | < 1 | 5 | 99 | **46** | **0** | **0** | 239 | #1253 `A02` |
| Armenian | `hye-AM` | 5 | 4 | 99 | **46** | **0** | **0** | 239 | #1129 `A02` |
| Assamese | `asm-IN` | 15 | 5 | 99 | **46** | **0** | **0** | 239 | #1050 `A02` |
| Asturian | `ast-ES` | < 1 | 3 | 99 | **46** | **0** | **0** | 239 | #1245 `A02` |
| Azerbaijani | `aze-AZ` | 10 | 3 | 99 | **46** | **0** | **0** | 239 | #1042 `A02` |
| Bambara | `bam-ML` | 14 | 3 | 99 | **46** | **0** | **0** | 239 | #998 `A02` |
| Basque | `eus-ES` | < 1 | 3 | 99 | **46** | **0** | **0** | 239 | #1217 `A02` |
| Belarusian | `bel-BY` | 5 | 4 | 99 | **46** | **0** | **0** | 239 | #1133 `A02` |
| Bengali | `ben-BD` | 285 | 4 | 99 | **46** | **0** | **0** | 242 | #700 `A01` |
| Bhojpuri | `bho-IN` | 52 | 5 | 99 | **46** | **0** | **0** | 239 | #871 `A02` |
| Bodo | `brx-IN` | 2 | 5 | 99 | **46** | **0** | **0** | 239 | #1209 `A02` |
| Bosnian | `bos-BA` | 3 | 3 | 99 | **46** | **0** | **0** | 239 | #1153 `A02` |
| Breton | `bre-FR` | < 1 | 4 | 99 | **46** | **0** | **0** | 239 | #1273 `A02` |
| Bulgarian | `bul-BG` | 8 | 2 | 99 | **46** | **0** | **0** | 239 | #1014 `A02` |
| Burmese | `mya-MM` | 43 | 5 | 99 | **46** | **0** | **0** | 239 | #906 `A02` |
| Catalan | `cat-ES` | 10 | 1 | 99 | **46** | **0** | **0** | 239 | #882 `A02` |
| Cebuano | `ceb-PH` | 28 | 3 | 99 | **46** | **0** | **0** | 239 | #890 `A02` |
| Central Kurdish (Sorani) | `ckb-IQ` | 7 | 5 | 99 | **46** | **0** | **0** | 239 | #1121 `A02` |
| Chechen | `che-RU` | 2 | 5 | 99 | **46** | **0** | **0** | 239 | #1201 `A02` |
| Chinese (Simplified) | `chi-CN` | 1,100 | 2 | 99 | **46** | **0** | **0** | 242 | #662 `A01` |
| Chinese (Traditional) | `chi-TW` | 31 | 2 | 99 | **46** | **0** | **0** | 242 | #806 `A01` |
| Croatian | `cro-HR` | 5 | 2 | 99 | **46** | **0** | **0** | 242 | #1070 `A01` |
| Czech | `cze-CZ` | 11 | 2 | 99 | **46** | **0** | **0** | 242 | #977 `A01` |
| Danish | `dan-DK` | 6 | 1 | 99 | **46** | **0** | **0** | 242 | #966 `A01` |
| Dari (Persian of Afghanistan) | `fas-AF` | 35 | 4 | 99 | **46** | **0** | **0** | 239 | #898 `A02` |
| Dhivehi | `div-MV` | < 1 | 5 | 99 | **46** | **0** | **0** | 239 | #1261 `A02` |
| Dogri | `doi-IN` | 3 | 5 | 99 | **46** | **0** | **0** | 239 | #1185 `A02` |
| Dutch | `dut-NL` | 25 | 1 | 99 | **46** | **0** | **0** | 242 | #759 `A01` |
| Dzongkha | `dzo-BT` | < 1 | 5 | 99 | **46** | **0** | **0** | 239 | #1241 `A02` |
| English (Australia) | `eng-AU` | 1,500 | 1 | 100 | 100 | 100 | 100 | 0 | source texts |
| English (United States) | `eng-US` | 1,500 | 1 | 100 | 100 | 100 | 100 | 0 | source texts |
| Esperanto | `epo-EO` | < 1 | 2 | 99 | **46** | **0** | **0** | 239 | #1277 `A02` |
| Estonian | `est-EE` | 1 | 3 | 99 | **46** | **0** | **0** | 239 | #1197 `A02` |
| Ewe | `ewe-GH` | 5 | 3 | 99 | **46** | **0** | **0** | 239 | #1109 `A02` |
| Faroese | `fao-FO` | < 1 | 4 | 99 | **46** | **0** | **0** | 239 | #1289 `A02` |
| Filipino | `fil-PH` | 83 | 2 | 99 | **46** | **0** | **0** | 239 | #729 `A02` |
| Finnish | `fin-FI` | 6 | 2 | 99 | **46** | **0** | **0** | 239 | #1058 `A02` |
| French | `fre-FR` | 310 | 1 | 99 | **46** | **0** | **0** | 239 | #673 `A02` |
| Fula | `ful-SN` | 37 | 4 | 99 | **46** | **0** | **0** | 239 | #894 `A02` |
| Galician | `glg-ES` | 2 | 2 | 99 | **46** | **0** | **0** | 239 | #1145 `A02` |
| Ganda | `lug-UG` | 11 | 4 | 99 | **46** | **0** | **0** | 239 | #1066 `A02` |
| Georgian | `kat-GE` | 4 | 4 | 99 | **46** | **0** | **0** | 239 | #1169 `A02` |
| German | `ger-DE` | 135 | 2 | 100 | **89** | 99 | 99 | 6 | #1 `E` |
| Greek | `ell-GR` | 13 | 3 | 99 | **46** | **0** | **0** | 239 | #1010 `A02` |
| Greenlandic | `kal-GL` | < 1 | 4 | 99 | **46** | **0** | **0** | 239 | #1293 `A02` |
| Guarani | `grn-PY` | 7 | 4 | 99 | **37** | **0** | **0** | 239 | #1113 `A02` |
| Gujarati | `guj-IN` | 62 | 4 | 99 | **46** | **0** | **0** | 242 | #813 `A01` |
| Hausa | `hau-NG` | 94 | 3 | 99 | **46** | **0** | **0** | 242 | #741 `A01` |
| Hawaiian | `haw-US` | < 1 | 3 | 99 | **46** | **0** | **0** | 239 | #1301 `A02` |
| Hebrew | `heb-IL` | 9 | 4 | 99 | **46** | **0** | **0** | 239 | #1081 `A02` |
| Hindi | `hin-IN` | 610 | 4 | 99 | **46** | **0** | **0** | 239 | #688 `A02` |
| Hulaulá (Jewish Neo-Aramaic) | `huy-IL` | < 1 | 5 | 99 | **46** | **0** | **0** | 239 | #1317 `A02` |
| Hungarian | `hun-HU` | 13 | 2 | 99 | **46** | **0** | **0** | 239 | #962 `A02` |
| Icelandic | `isl-IS` | < 1 | 3 | 99 | **46** | **0** | **0** | 239 | #1249 `A02` |
| Igbo | `ibo-NG` | 31 | 3 | 99 | **46** | **0** | **0** | 242 | #875 `A01` |
| Indonesian | `ind-ID` | 252 | 1 | 99 | **46** | **0** | **0** | 239 | #677 `A02` |
| Irish | `gle-IE` | 2 | 4 | 99 | **46** | **0** | **0** | 239 | #1189 `A02` |
| isiXhosa | `xho-ZA` | 19 | 4 | 99 | **46** | **0** | **0** | 242 | #991 `A01` |
| isiZulu | `zul-ZA` | 28 | 4 | 99 | **46** | **0** | **0** | 242 | #947 `A01` |
| Italian | `ita-IT` | 68 | 1 | 99 | **46** | **0** | **0** | 242 | #707 `A01` |
| Japanese | `jpn-JP` | 123 | 3 | 99 | **46** | **0** | **0** | 239 | #733 `A02` |
| Javanese | `jav-ID` | 68 | 3 | 99 | **46** | **0** | **0** | 239 | #777 `A02` |
| Kabyle | `kab-DZ` | 5 | 4 | 99 | **46** | **0** | **0** | 239 | #1137 `A02` |
| Kannada | `kan-IN` | 59 | 5 | 99 | **46** | **0** | **0** | 242 | #852 `A01` |
| Kashmiri | `kas-IN` | 7 | 5 | 99 | **46** | **0** | **0** | 239 | #1125 `A02` |
| Kazakh | `kaz-KZ` | 16 | 4 | 99 | **46** | **0** | **0** | 239 | #1018 `A02` |
| Khmer | `khm-KH` | 18 | 4 | 99 | **46** | **0** | **0** | 239 | #1002 `A02` |
| Kikuyu | `kik-KE` | 8 | 4 | 99 | **46** | **0** | **0** | 239 | #1093 `A02` |
| Kinyarwanda | `kin-RW` | 15 | 4 | 99 | **46** | **0** | **0** | 239 | #1022 `A02` |
| Kirundi | `run-BI` | 12 | 4 | 99 | **46** | **0** | **0** | 239 | #1054 `A02` |
| Klingon | `tlh-QO` | < 1 | 4 | 99 | **46** | **0** | **0** | 239 | #1329 `A02` |
| Konkani | `kok-IN` | 2 | 5 | 99 | **46** | **0** | **0** | 239 | #1193 `A02` |
| Korean | `kor-KR` | 82 | 3 | 99 | **46** | **0** | **0** | 239 | #748 `A02` |
| Korean (North Korea, Munhwaŏ) | `kor-KP` | 26 | 3 | 99 | **46** | **0** | **0** | 239 | #902 `A02` |
| Kurdish (Kurmanji) | `kur-TR` | 16 | 3 | 99 | **46** | **0** | **0** | 242 | #35 `A01` |
| Kyrgyz | `kir-KG` | 5 | 5 | 99 | **46** | **0** | **0** | 239 | #1157 `A02` |
| Lao | `lao-LA` | 30 | 5 | 99 | **46** | **0** | **0** | 239 | #973 `A02` |
| Latin | `lat-VA` | < 1 | 4 | 99 | **46** | **0** | **0** | 239 | #1321 `A02` |
| Latvian | `lav-LV` | 2 | 3 | 99 | **46** | **0** | **0** | 239 | #1181 `A02` |
| Lingala | `lin-CD` | 40 | 4 | 99 | **46** | **0** | **0** | 239 | #886 `A02` |
| Lithuanian | `lit-LT` | 3 | 3 | 99 | **46** | **0** | **0** | 239 | #1161 `A02` |
| Lower Sorbian | `dsb-DE` | < 1 | 4 | 99 | **46** | **0** | **0** | 239 | #1313 `A02` |
| Luxembourgish | `ltz-LU` | < 1 | 2 | 99 | **46** | **0** | **0** | 239 | #1221 `A02` |
| Macedonian | `mkd-MK` | 2 | 3 | 99 | **46** | **0** | **0** | 239 | #1177 `A02` |
| Maithili | `mai-IN` | 34 | 5 | 99 | **46** | **0** | **0** | 239 | #954 `A02` |
| Malagasy | `mlg-MG` | 25 | 3 | 99 | **46** | **0** | **0** | 239 | #914 `A02` |
| Malay | `msa-MY` | 60 | 1 | 99 | **46** | **0** | **0** | 239 | #714 `A02` |
| Malayalam | `mal-IN` | 37 | 5 | 99 | **46** | **0** | **0** | 242 | #936 `A01` |
| Maltese | `mlt-MT` | < 1 | 3 | 99 | **46** | **0** | **0** | 239 | #1229 `A02` |
| Manipuri | `mni-IN` | 2 | 5 | 99 | **46** | **0** | **0** | 239 | #1205 `A02` |
| Māori | `mri-NZ` | < 1 | 3 | 99 | **46** | **0** | **0** | 239 | #1265 `A02` |
| Marathi | `mar-IN` | 99 | 4 | 99 | **46** | **0** | **0** | 242 | #770 `A01` |
| Mongolian | `mon-MN` | 6 | 5 | 99 | **46** | **0** | **0** | 239 | #1149 `A02` |
| Nepali | `nep-NP` | 32 | 4 | 99 | **46** | **0** | **0** | 239 | #918 `A02` |
| Nigerian Pidgin | `pcm-NG` | 120 | 3 | 99 | **46** | **0** | **0** | 239 | #737 `A02` |
| Northern Sami | `sme-NO` | < 1 | 4 | 99 | **46** | **0** | **0** | 239 | #1297 `A02` |
| Norwegian | `nor-NO` | 5 | 1 | 99 | **46** | **0** | **0** | 242 | #984 `A01` |
| N’Ko | `nqo-GN` | – | 5 | 99 | **46** | **0** | **0** | 239 | #1325 `A02` |
| Occitan | `oci-FR` | < 1 | 3 | 99 | **46** | **0** | **0** | 239 | #1237 `A02` |
| Odia | `ori-IN` | 40 | 5 | 99 | **46** | **0** | **0** | 242 | #922 `A01` |
| Oromo | `orm-ET` | 45 | 4 | 99 | **46** | **0** | **0** | 239 | #863 `A02` |
| Pashto | `pus-AF` | 60 | 5 | 99 | **46** | **0** | **0** | 242 | #28 `A01` |
| Persian | `fas-IR` | 83 | 4 | 99 | **46** | **0** | **0** | 242 | #21 `A01` |
| Polish | `pol-PL` | 40 | 2 | 99 | **46** | **0** | **0** | 242 | #781 `A01` |
| Portuguese (Brazil) | `por-BR` | 215 | 1 | 99 | **46** | **0** | **0** | 242 | #681 `A01` |
| Portuguese (Portugal) | `por-PT` | 50 | 1 | 99 | **46** | **0** | **0** | 239 | #725 `A02` |
| Punjabi | `pan-IN` | 48 | 4 | 99 | **46** | **0** | **0** | 242 | #845 `A01` |
| Quechua | `que-PE` | 8 | 4 | 99 | **46** | **0** | **0** | 239 | #1097 `A02` |
| Romanian | `ron-RO` | 25 | 1 | 99 | **46** | **0** | **0** | 239 | #766 `A02` |
| Romansh | `roh-CH` | < 1 | 3 | 99 | **46** | **0** | **0** | 239 | #1285 `A02` |
| Russian | `rus-RU` | 255 | 3 | 99 | **46** | **0** | **0** | 239 | #17 `A02` |
| Sanskrit | `san-IN` | < 1 | 5 | 99 | **46** | **0** | **0** | 239 | #1305 `A02` |
| Santali | `sat-IN` | 8 | 5 | 99 | **46** | **0** | **0** | 239 | #1117 `A02` |
| Scottish Gaelic | `gla-GB` | < 1 | 4 | 99 | **46** | **0** | **0** | 239 | #1281 `A02` |
| Serbian (Cyrillic) | `srp-RS` | 10 | 4 | 99 | **46** | **0** | **0** | 239 | #1077 `A02` |
| Serbian (Latin) | `ser-SR` | 10 | 3 | 99 | **46** | **0** | **0** | 239 | #1046 `A02` |
| Shona | `sna-ZW` | 15 | 4 | 99 | **46** | **0** | **0** | 239 | #1026 `A02` |
| Sindhi | `snd-PK` | 34 | 5 | 99 | **46** | **0** | **0** | 239 | #958 `A02` |
| Sinhala | `sin-LK` | 18 | 4 | 99 | **46** | **0** | **0** | 239 | #1006 `A02` |
| Slovak | `slk-SK` | 7 | 2 | 99 | **46** | **0** | **0** | 239 | #1038 `A02` |
| Slovenian | `slv-SI` | 3 | 3 | 99 | **46** | **0** | **0** | 239 | #1173 `A02` |
| Somali | `som-SO` | 24 | 3 | 99 | **46** | **0** | **0** | 242 | #929 `A01` |
| Spanish (Mexico) | `esl-MX` | 130 | 1 | 99 | **46** | **0** | **0** | 239 | #692 `A02` |
| Spanish (Spain) | `esl-ES` | 430 | 1 | 99 | **46** | **0** | **0** | 239 | #669 `A02` |
| Standard Moroccan Tamazight | `zgh-MA` | 14 | 5 | 99 | **46** | **0** | **0** | 239 | #1062 `A02` |
| Sundanese | `sun-ID` | 32 | 3 | 99 | **46** | **0** | **0** | 239 | #867 `A02` |
| Swahili | `swa-KE` | 80 | 3 | 99 | **46** | **0** | **0** | 242 | #752 `A01` |
| Swedish | `swe-SE` | 13 | 1 | 99 | **46** | **0** | **0** | 242 | #838 `A01` |
| Syriac | `syr-IQ` | < 1 | 5 | 99 | **46** | **0** | **0** | 239 | #1257 `A02` |
| Tajik | `tgk-TJ` | 9 | 4 | 99 | **46** | **0** | **0** | 239 | #1085 `A02` |
| Tamil | `tam-IN` | 87 | 5 | 99 | **46** | **0** | **0** | 242 | #799 `A01` |
| Tatar | `tat-RU` | 5 | 5 | 99 | **46** | **0** | **0** | 239 | #1165 `A02` |
| Telugu | `tel-IN` | 96 | 5 | 99 | **46** | **0** | **0** | 242 | #788 `A01` |
| Thai | `tha-TH` | 61 | 4 | 99 | **46** | **0** | **0** | 239 | #827 `A02` |
| Tibetan | `bod-CN` | 6 | 5 | 99 | **46** | **0** | **0** | 239 | #1141 `A02` |
| Tigrinya | `tir-ET` | 10 | 5 | 99 | **46** | **0** | **0** | 239 | #1101 `A02` |
| Tongan | `ton-TO` | < 1 | 3 | 99 | **46** | **0** | **0** | 239 | #1269 `A02` |
| Turkish | `tur-TR` | 90 | 2 | 99 | **46** | **0** | **0** | 242 | #6 `A01` |
| Turkmen | `tuk-TM` | 7 | 4 | 99 | **46** | **0** | **0** | 239 | #1105 `A02` |
| Ukrainian | `ukr-UA` | 39 | 3 | 99 | **46** | **0** | **0** | 239 | #13 `A02` |
| Upper Sorbian | `hsb-DE` | < 1 | 4 | 99 | **46** | **0** | **0** | 239 | #1309 `A02` |
| Urdu | `urd-PK` | 232 | 4 | 99 | **46** | **0** | **0** | 242 | #718 `A01` |
| Uyghur | `uig-CN` | 11 | 5 | 99 | **46** | **0** | **0** | 239 | #1089 `A02` |
| Uzbek | `uzb-UZ` | 35 | 3 | 99 | **46** | **0** | **0** | 239 | #859 `A02` |
| Vietnamese | `vie-VN` | 86 | 1 | 99 | **46** | **0** | **0** | 239 | #696 `A02` |
| Welsh | `cym-GB` | < 1 | 3 | 99 | **46** | **0** | **0** | 239 | #1213 `A02` |
| Western Frisian | `fry-NL` | < 1 | 3 | 99 | **46** | **0** | **0** | 239 | #1233 `A02` |
| Western Punjabi | `pnb-PK` | 90 | 5 | 99 | **46** | **0** | **0** | 239 | #795 `A02` |
| Wolof | `wol-SN` | 22 | 3 | 99 | **46** | **0** | **0** | 239 | #943 `A02` |
| Yiddish | `yid-US` | 1 | 5 | 99 | **46** | **0** | **0** | 239 | #1225 `A02` |
| Yoruba | `yor-NG` | 46 | 3 | 99 | **46** | **0** | **0** | 242 | #820 `A01` |

### The help in tiers

| Tier | Sections | Pages | Words | Parts |
|---|---|---:|---:|---:|
| Daily use: editors, users, administrators’ how-tos | `help`, `help/manual`, `help/non-technical-people`, `guides`, `help/book-learning`, `help/book-building-a-site` | 366 | 508,657 | 20 |
| Product and audience guides | `install`, `features`, `competition`, `headless`, `help/adopters`, `help/advocates`, `help/business`, `help/businesses` and 30 more | 4,103 | 3,392,702 | 135 |
| Developer reference | `help/extension-development`, `help/template-language`, `help/template-operators`, `help/build-two-ways`, `help/php-developers`, `help/cms-developers`, `help/dxp-developers`, `help/software-engineers` and 12 more | 1,844 | 1,911,985 | 74 |
| Tables of the generated examples | `examples` | 4,493 entries | 126,321 | 5 |

<details><summary>The 234 parts of the help</summary>

| Part | Tier | Pages | Words | First … last page |
|---|---|---:|---:|---|
| `H-help-01` | daily | 12 | 46,643 | `help/README.md` … `help/demo-mode.md` |
| `H-help-02` | daily | 13 | 17,792 | `help/develop-with-git.md` … `help/maintaining-help-topics.md` |
| `H-help-03` | daily | 13 | 15,990 | `help/managing-members.md` … `help/searching.md` |
| `H-help-04` | daily | 13 | 34,850 | `help/security-hardening.md` … `help/why-exponential-supports-php-7-4.md` |
| `H-help-manual-01` | daily | 44 | 17,659 | `help/manual/README.md` … `help/manual/how-do-i-let-a-translator-edit-one-language.md` |
| `H-help-manual-02` | daily | 44 | 18,763 | `help/manual/how-do-i-move-a-user-to-another-group.md` … `help/manual/why-does-search-not-find-an-item.md` |
| `H-help-non-technical-people` | daily | 48 | 28,376 | `help/non-technical-people/a-website-without-hosting-costs.md` … `help/non-technical-people/words/the-site-and-the-administration.md` |
| `H-guides-01` | daily | 12 | 34,694 | `guides/README.md` … `guides/classic-menu-settings.md` |
| `H-guides-02` | daily | 13 | 31,067 | `guides/collected-information.md` … `guides/environment-variables.md` |
| `H-guides-03` | daily | 12 | 27,720 | `guides/extensions-page.md` … `guides/mail-preferences-administrator.md` |
| `H-guides-04` | daily | 13 | 30,334 | `guides/mail-preferences-developer.md` … `guides/migrations-yaml-steps.md` |
| `H-guides-05` | daily | 12 | 29,202 | `guides/migrations.md` … `guides/pdf-exports.md` |
| `H-guides-06` | daily | 13 | 37,496 | `guides/preloading-caches.md` … `guides/smarty-templates-converter.md` |
| `H-guides-07` | daily | 12 | 26,249 | `guides/smarty-templates-functions.md` … `guides/static-publishing-custom-domains-and-dns.md` |
| `H-guides-08` | daily | 13 | 15,795 | `guides/static-publishing-deploy-keys.md` … `guides/template-engines.md` |
| `H-guides-09` | daily | 12 | 18,040 | `guides/template-syntax-check.md` … `guides/twig-templates-operator-reference.md` |
| `H-guides-10` | daily | 13 | 15,284 | `guides/twig-templates-operators.md` … `guides/upgrade-steps-for-extensions.md` |
| `H-guides-11` | daily | 13 | 38,339 | `guides/upgrading-with-the-console.md` … `guides/your-devices-and-sessions.md` |
| `H-help-book-learning` | daily | 31 | 18,901 | `help/book-learning/README.md` … `help/book-learning/workflows-and-triggers.md` |
| `H-help-book-building-a-site` | daily | 10 | 5,463 | `help/book-building-a-site/README.md` … `help/book-building-a-site/your-first-static-site-in-15-minutes.md` |
| `H-install-01` | guides | 7 | 39,229 | `install/01-introduction.md` … `install/07-console-install.md` |
| `H-install-02` | guides | 7 | 62,916 | `install/08-serving-the-site.md` … `install/14-migrating-from-4x.md` |
| `H-install-03` | guides | 7 | 39,898 | `install/15-migrating-from-5x-legacy.md` … `install/migration/checklist.md` |
| `H-install-04` | guides | 7 | 8,467 | `install/migration/coldfusion-apps.md` … `install/migration/exponential-platform-legacy.md` |
| `H-install-05` | guides | 7 | 8,006 | `install/migration/exponential-platform-nexus.md` … `install/migration/magento.md` |
| `H-install-06` | guides | 7 | 5,299 | `install/migration/older-releases.md` … `install/migration/wordpress.md` |
| `H-features-01` | guides | 18 | 32,909 | `features/4.7/cluster_events.md` … `features/6.0/admin4l.md` |
| `H-features-02` | guides | 18 | 38,693 | `features/6.0/adminneo-database-manager.md` … `features/6.0/content-checks.md` |
| `H-features-03` | guides | 19 | 38,163 | `features/6.0/content-edit-locks.md` … `features/6.0/duckdb-database-driver.md` |
| `H-features-04` | guides | 18 | 18,914 | `features/6.0/editor-account-approval.md` … `features/6.0/extensions/cjw-exponential-media-site-data.md` |
| `H-features-05` | guides | 18 | 15,339 | `features/6.0/extensions/cjw_newsletter.md` … `features/6.0/extensions/ezmbpaex.md` |
| `H-features-06` | guides | 19 | 14,593 | `features/6.0/extensions/ezmultiupload.md` … `features/6.0/extensions/nxc_powercontent.md` |
| `H-features-07` | guides | 18 | 19,338 | `features/6.0/extensions/owsimpleoperator.md` … `features/6.0/graph-databases.md` |
| `H-features-08` | guides | 18 | 63,820 | `features/6.0/graphql.md` … `features/6.0/log-rotation.md` |
| `H-features-09` | guides | 19 | 31,054 | `features/6.0/log-viewer.md` … `features/6.0/mysql-wire-databases.md` |
| `H-features-10` | guides | 18 | 23,016 | `features/6.0/notifications.md` … `features/6.0/pdf-export.md` |
| `H-features-11` | guides | 18 | 31,172 | `features/6.0/permission-checks-for-many-assignments.md` … `features/6.0/quick-location-buttons.md` |
| `H-features-12` | guides | 19 | 23,469 | `features/6.0/rad-tools.md` … `features/6.0/safe-redirects.md` |
| `H-features-13` | guides | 18 | 27,568 | `features/6.0/second-factor-on-other-sign-in-paths.md` … `features/6.0/subitems-table-options.md` |
| `H-features-14` | guides | 18 | 26,077 | `features/6.0/system-card.md` … `features/6.0/user-notifications.md` |
| `H-features-15` | guides | 19 | 23,943 | `features/6.0/user-sessions.md` … `features/6.0/website-sidebar.md` |
| `H-competition` | guides | 4 | 13,376 | `competition/README.md` … `competition/proprietary-dxp-and-saas.md` |
| `H-headless-01` | guides | 28 | 44,009 | `headless/README.md` … `headless/links.md` |
| `H-headless-02` | guides | 28 | 23,993 | `headless/mail-preferences.md` … `headless/react/graphql-page-query.md` |
| `H-headless-03` | guides | 28 | 15,549 | `headless/react/graphql-session-endpoint.md` … `headless/react/prebuilt-bundle.md` |
| `H-headless-04` | guides | 28 | 15,985 | `headless/react/public-read-key.md` … `headless/react/several-web-nodes.md` |
| `H-headless-05` | guides | 28 | 26,260 | `headless/react/site-config-json.md` … `headless/workflows.md` |
| `H-help-adopters` | guides | 47 | 17,007 | `help/adopters/adopters-checklists.md` … `help/adopters/what-adoption-means.md` |
| `H-help-advocates-01` | guides | 48 | 29,533 | `help/advocates/7x-and-the-foundation-for-advocates.md` … `help/advocates/proposing-a-contribution-sprint.md` |
| `H-help-advocates-02` | guides | 48 | 29,674 | `help/advocates/proposing-a-meetup.md` … `help/advocates/your-first-week-as-an-advocate.md` |
| `H-help-business-01` | guides | 6 | 15,686 | `help/business/brand-and-naming-rules.md` … `help/business/feature-highlights-for-customers.md` |
| `H-help-business-02` | guides | 6 | 15,336 | `help/business/growing-the-community.md` … `help/business/who-exponential-is-for.md` |
| `H-help-businesses-01` | guides | 27 | 26,727 | `help/businesses/associations/README.md` … `help/businesses/costs/worked-example-intranet.md` |
| `H-help-businesses-02` | guides | 27 | 26,081 | `help/businesses/costs/worked-example-nonprofit.md` … `help/businesses/libraries/catalog-planning.md` |
| `H-help-businesses-03` | guides | 27 | 26,349 | `help/businesses/libraries/catalog-search.md` … `help/businesses/mobile-and-headless/selling-through-networks-and-partners.md` |
| `H-help-businesses-04` | guides | 27 | 27,151 | `help/businesses/multilingual/README.md` … `help/businesses/newsletters/queue-delivery.md` |
| `H-help-businesses-05` | guides | 27 | 30,420 | `help/businesses/newsletters/sign-up-consent-and-graphql.md` … `help/businesses/reliability/reliability-scorecard.md` |
| `H-help-businesses-06` | guides | 27 | 28,158 | `help/businesses/reliability/restore-drills.md` … `help/businesses/stores/payment-gateways-for-businesses.md` |
| `H-help-businesses-07` | guides | 27 | 22,334 | `help/businesses/stores/paypal-payments.md` … `help/businesses/why-businesses-rely-on-exponential.md` |
| `H-help-community` | guides | 53 | 27,434 | `help/community/a-free-site-for-your-user-group.md` … `help/community/your-first-week-in-the-community.md` |
| `H-help-creators-01` | guides | 47 | 23,738 | `help/creators/app-creators/access-control-in-code.md` … `help/creators/app-creators/remote-services-expservices.md` |
| `H-help-creators-02` | guides | 47 | 26,355 | `help/creators/app-creators/rest-api.md` … `help/creators/website-creators/member-registration-and-areas.md` |
| `H-help-creators-03` | guides | 47 | 29,080 | `help/creators/website-creators/menus-and-navigation.md` … `help/creators/website-creators/your-first-site-step-by-step.md` |
| `H-help-customers-01` | guides | 37 | 25,803 | `help/customers/commerce/README.md` … `help/customers/day-to-day/analytics-and-what-to-measure.md` |
| `H-help-customers-02` | guides | 38 | 26,709 | `help/customers/day-to-day/approvals-and-review.md` … `help/customers/growth/rss-and-podcast-feeds.md` |
| `H-help-customers-03` | guides | 38 | 24,975 | `help/customers/growth/using-ai-drafts-responsibly.md` … `help/customers/partners-and-hosts/who-does-what.md` |
| `H-help-customers-04` | guides | 38 | 22,272 | `help/customers/partners-and-hosts/working-with-7x-and-the-project.md` … `help/customers/what-you-own.md` |
| `H-help-designers-01` | guides | 64 | 28,898 | `help/designers/README.md` … `help/designers/extensions/install-and-changelog-files.md` |
| `H-help-designers-02` | guides | 64 | 24,228 | `help/designers/extensions/installing-your-package-on-a-test-site.md` … `help/designers/sales/contracts-and-terms.md` |
| `H-help-designers-03` | guides | 64 | 25,247 | `help/designers/sales/custom-theme-services.md` … `help/designers/templates/if-and-conditions.md` |
| `H-help-designers-04` | guides | 64 | 27,116 | `help/designers/templates/include.md` … `help/designers/theme-design/color-contrast.md` |
| `H-help-designers-05` | guides | 65 | 39,286 | `help/designers/theme-design/csp-safe-design.md` … `help/designers/theme-design/what-a-design-is.md` |
| `H-help-e-commerce-01` | guides | 26 | 17,960 | `help/e-commerce/catalog/README.md` … `help/e-commerce/operations/analytics-for-stores.md` |
| `H-help-e-commerce-02` | guides | 27 | 18,329 | `help/e-commerce/operations/commerce-audit-trail.md` … `help/e-commerce/settings/workflow-ini-for-the-shop.md` |
| `H-help-ecosystem` | guides | 45 | 19,285 | `help/ecosystem/a-short-history-of-the-ecosystem.md` … `help/ecosystem/what-the-ecosystem-is.md` |
| `H-help-government-01` | guides | 53 | 32,975 | `help/government/accessibility/README.md` … `help/government/building/documents-and-publications/pdf-export.md` |
| `H-help-government-02` | guides | 53 | 24,753 | `help/government/building/documents-and-publications/versions-of-documents.md` … `help/government/building/news-and-alerts/README.md` |
| `H-help-government-03` | guides | 53 | 28,389 | `help/government/building/news-and-alerts/archive-and-expiry.md` … `help/government/checklists/quarterly-access-review.md` |
| `H-help-government-04` | guides | 53 | 31,760 | `help/government/checklists/records-checklist.md` … `help/government/languages/redirecting-to-the-visitors-language.md` |
| `H-help-government-05` | guides | 53 | 34,251 | `help/government/languages/removing-a-translation-safely.md` … `help/government/levels/parliaments/structure-sections-and-roles.md` |
| `H-help-government-06` | guides | 53 | 35,497 | `help/government/levels/parliaments/what-it-publishes.md` … `help/government/operations/availability/database-high-availability.md` |
| `H-help-government-07` | guides | 53 | 39,369 | `help/government/operations/availability/high-availability-overview.md` … `help/government/operations/incidents/data-breach-notification-framing.md` |
| `H-help-government-08` | guides | 53 | 34,626 | `help/government/operations/incidents/database-unreachable.md` … `help/government/privacy/README.md` |
| `H-help-government-09` | guides | 53 | 32,256 | `help/government/privacy/analytics.md` … `help/government/procurement/exit-plans/lock-in-clauses-to-avoid.md` |
| `H-help-government-10` | guides | 53 | 34,464 | `help/government/procurement/exit-plans/personal-data-at-exit.md` … `help/government/procurement/total-cost-of-ownership/staff-and-skills.md` |
| `H-help-government-11` | guides | 53 | 30,520 | `help/government/procurement/total-cost-of-ownership/support-contracts.md` … `help/government/security/file-uploads-and-svg.md` |
| `H-help-government-12` | guides | 53 | 32,034 | `help/government/security/forwarding-audit-to-a-siem.md` … `help/government/tasks/compliance/add-security-txt.md` |
| `H-help-government-13` | guides | 53 | 19,562 | `help/government/tasks/compliance/add-your-own-words-to-the-weak-password-list.md` … `help/government/tasks/operations/bring-the-site-back-online.md` |
| `H-help-government-14` | guides | 53 | 23,514 | `help/government/tasks/operations/check-file-and-directory-permissions.md` … `help/government/tasks/people-and-permissions/keep-editors-out-of-the-admin-siteaccess.md` |
| `H-help-government-15` | guides | 53 | 25,206 | `help/government/tasks/people-and-permissions/let-a-contractor-edit-only-one-folder.md` … `help/government/tasks/publishing/find-and-fix-broken-links.md` |
| `H-help-government-16` | guides | 53 | 24,198 | `help/government/tasks/publishing/follow-changes-with-notifications.md` … `help/government/tasks/sites-and-languages/connect-staff-sign-in-to-ldap.md` |
| `H-help-government-17` | guides | 53 | 21,481 | `help/government/tasks/sites-and-languages/export-a-list-of-content-as-csv.md` … `help/government/transparency-and-foi/withdrawing-and-correcting-published-information.md` |
| `H-help-hosting-01` | guides | 24 | 25,778 | `help/hosting/basics/README.md` … `help/hosting/business/marketing-exponential-hosting.md` |
| `H-help-hosting-02` | guides | 24 | 23,376 | `help/hosting/business/partner-programs.md` … `help/hosting/models/managed-hosting.md` |
| `H-help-hosting-03` | guides | 24 | 32,309 | `help/hosting/models/platform-as-a-service.md` … `help/hosting/operations/storage-layout.md` |
| `H-help-hosting-04` | guides | 24 | 29,836 | `help/hosting/operations/system-card-for-hosts.md` … `help/hosting/performance/varnish-and-reverse-proxies.md` |
| `H-help-hosting-05` | guides | 24 | 22,770 | `help/hosting/performance/velocity-response-cache.md` … `help/hosting/security/demo-mode-for-hosts.md` |
| `H-help-hosting-06` | guides | 24 | 32,685 | `help/hosting/security/first-sign-in-and-default-passwords.md` … `help/hosting/static-publishing-and-your-hosting.md` |
| `H-help-individuals-01` | guides | 28 | 20,557 | `help/individuals/blogs/README.md` … `help/individuals/individuals-reading-path.md` |
| `H-help-individuals-02` | guides | 28 | 21,329 | `help/individuals/individuals-start-here.md` … `help/individuals/your-personal-site-for-free.md` |
| `H-help-leadership-01` | guides | 9 | 19,977 | `help/leadership/accessibility-security-and-compliance-checklists.md` … `help/leadership/planning-an-exponential-project.md` |
| `H-help-leadership-02` | guides | 9 | 20,262 | `help/leadership/project-managers-start-here.md` … `help/leadership/working-with-the-community.md` |
| `H-help-local-businesses-01` | guides | 28 | 18,013 | `help/local-businesses/a-fast-free-brochure-site-for-your-business.md` … `help/local-businesses/getting-started/working-with-a-local-partner-or-freelancer.md` |
| `H-help-local-businesses-02` | guides | 28 | 19,105 | `help/local-businesses/local-businesses-faq.md` … `help/local-businesses/templates/website-brief-for-a-local-business.md` |
| `H-help-migrations-01` | guides | 22 | 20,689 | `help/migrations/README.md` … `help/migrations/recipes/coming-from-sql-update-files.md` |
| `H-help-migrations-02` | guides | 23 | 21,913 | `help/migrations/recipes/create-or-change-a-content-class.md` … `help/migrations/when-a-migration-fails.md` |
| `H-help-non-profits-01` | guides | 28 | 19,186 | `help/non-profits/a-free-website-for-your-nonprofit.md` … `help/non-profits/non-profits-faq.md` |
| `H-help-non-profits-02` | guides | 28 | 19,746 | `help/non-profits/non-profits-glossary.md` … `help/non-profits/volunteers/volunteers-as-editors.md` |
| `H-help-partners-01` | guides | 37 | 15,758 | `help/partners/application-checklist.md` … `help/partners/partner-faq.md` |
| `H-help-partners-02` | guides | 38 | 17,508 | `help/partners/partner-glossary.md` … `help/partners/your-partner-page.md` |
| `H-help-podcasters-01` | guides | 24 | 17,308 | `help/podcasters/a-release-calendar.md` … `help/podcasters/podcaster-checklists.md` |
| `H-help-podcasters-02` | guides | 24 | 18,399 | `help/podcasters/podcaster-faq.md` … `help/podcasters/writing-show-notes.md` |
| `H-help-press-01` | guides | 38 | 28,043 | `help/press/7x-for-reporters.md` … `help/press/fact-checking-guide.md` |
| `H-help-press-02` | guides | 38 | 25,330 | `help/press/fact-sheet-for-journalists.md` … `help/press/reporter-faq.md` |
| `H-help-press-03` | guides | 38 | 24,043 | `help/press/requesting-an-interview.md` … `help/press/story-online-editor-tinymce-8.md` |
| `H-help-press-04` | guides | 38 | 25,354 | `help/press/story-open-source-and-licenses.md` … `help/press/writing-about-the-ez-publish-years.md` |
| `H-help-project` | guides | 12 | 16,272 | `help/project/README.md` … `help/project/roadmap.md` |
| `H-help-react` | guides | 72 | 18,749 | `help/react/README.md` … `help/react/write-the-site-settings-exp-react-config.md` |
| `H-help-request-shield` | guides | 11 | 13,585 | `help/request-shield/README.md` … `help/request-shield/under-velocity.md` |
| `H-help-resellers-01` | guides | 26 | 17,393 | `help/resellers/basics/choosing-a-partner-level.md` … `help/resellers/offers/demo-sites.md` |
| `H-help-resellers-02` | guides | 27 | 18,553 | `help/resellers/offers/e-commerce-offers.md` … `help/resellers/sales/sales-process.md` |
| `H-help-site-packages-01` | guides | 26 | 27,331 | `help/site-packages/README.md` … `help/site-packages/cjw-multisite/the-cjw-themes-jumper-extension.md` |
| `H-help-site-packages-02` | guides | 26 | 29,251 | `help/site-packages/cjw-multisite/the-demo-content-package.md` … `help/site-packages/requirements/the-requirements-checklist.md` |
| `H-help-site-packages-03` | guides | 26 | 26,810 | `help/site-packages/requirements/thumbnails-and-screenshots.md` … `help/site-packages/your-own/versioning-your-own-packages.md` |
| `H-help-sponsors` | guides | 11 | 5,286 | `help/sponsors/7x-the-first-sponsor.md` … `help/sponsors/what-sponsorship-funds.md` |
| `H-help-static-publishing` | guides | 25 | 13,270 | `help/static-publishing/README.md` … `help/static-publishing/who-may-publish-roles-and-policies.md` |
| `H-help-students-01` | guides | 28 | 21,903 | `help/students/asking-for-help-and-study-groups.md` … `help/students/project-05-a-multilingual-site.md` |
| `H-help-students-02` | guides | 28 | 22,761 | `help/students/project-06-search-that-finds-the-right-things.md` … `help/students/your-first-site-three-ways.md` |
| `H-help-supporters` | guides | 12 | 5,725 | `help/supporters/advocacy.md` … `help/supporters/ways-to-support-exponential.md` |
| `H-help-theme-designers-01` | guides | 22 | 18,799 | `help/theme-designers/building-a-portfolio-and-getting-work.md` … `help/theme-designers/designing-view-modes.md` |
| `H-help-theme-designers-02` | guides | 22 | 18,841 | `help/theme-designers/designing-with-real-content.md` … `help/theme-designers/your-first-day-as-a-theme-designer.md` |
| `H-help-trainers-01` | guides | 31 | 31,213 | `help/trainers/assessments/README.md` … `help/trainers/assessments/module-05-newsletter-and-migration/README.md` |
| `H-help-trainers-02` | guides | 32 | 32,178 | `help/trainers/assessments/module-05-newsletter-and-migration/migration-practical-task.md` … `help/trainers/developers/module-03-designs-overrides-and-debugging/the-design-chain.md` |
| `H-help-trainers-03` | guides | 31 | 29,233 | `help/trainers/developers/module-04-content-classes-and-datatypes/README.md` … `help/trainers/developers/module-09-the-console-and-persistent-objects/sql-safely-with-ezdb.md` |
| `H-help-trainers-04` | guides | 32 | 30,155 | `help/trainers/developers/module-09-the-console-and-persistent-objects/the-console.md` … `help/trainers/editors-101/module-04-the-online-editor/README.md` |
| `H-help-trainers-05` | guides | 32 | 29,014 | `help/trainers/editors-101/module-04-the-online-editor/embeds-tables-and-choosing-the-editor.md` … `help/trainers/editors-201/module-03-organizing-content/README.md` |
| `H-help-trainers-06` | guides | 31 | 26,155 | `help/trainers/editors-201/module-03-organizing-content/large-operations-and-the-trash.md` … `help/trainers/exponential-intelligence/module-02-the-intelligence-tab/keeping-sending-and-discarding-drafts.md` |
| `H-help-trainers-07` | guides | 32 | 29,476 | `help/trainers/exponential-intelligence/module-03-the-edit-form/README.md` … `help/trainers/hosting-operations/module-03-databases/README.md` |
| `H-help-trainers-08` | guides | 31 | 30,410 | `help/trainers/hosting-operations/module-03-databases/choosing-a-database.md` … `help/trainers/layouts/module-01-introducing-layouts/the-five-ideas.md` |
| `H-help-trainers-09` | guides | 32 | 26,649 | `help/trainers/layouts/module-02-layouts-and-layout-types/README.md` … `help/trainers/migration/module-01-planning-a-migration/phases-and-the-checklist.md` |
| `H-help-trainers-10` | guides | 32 | 32,671 | `help/trainers/migration/module-01-planning-a-migration/rehearsal-cut-over-and-rollback.md` … `help/trainers/multisite-and-packages/module-01-siteaccesses-for-several-sites/a-siteaccess-per-language.md` |
| `H-help-trainers-11` | guides | 31 | 35,773 | `help/trainers/multisite-and-packages/module-01-siteaccesses-for-several-sites/adding-a-second-site.md` … `help/trainers/newsletter/README.md` |
| `H-help-trainers-12` | guides | 32 | 31,603 | `help/trainers/newsletter/module-01-getting-started/README.md` … `help/trainers/search/module-01-how-search-works/where-people-search.md` |
| `H-help-trainers-13` | guides | 31 | 30,709 | `help/trainers/search/module-02-indexing/README.md` … `help/trainers/site-administrators/module-02-users-and-groups/passwords-resets-and-lockouts.md` |
| `H-help-trainers-14` | guides | 32 | 32,767 | `help/trainers/site-administrators/module-02-users-and-groups/unactivated-users-and-account-checks.md` … `help/trainers/site-administrators/module-08-security/README.md` |
| `H-help-trainers-15` | guides | 32 | 35,241 | `help/trainers/site-administrators/module-08-security/content-security-policy.md` … `help/trainers/theme-designers/module-03-stylesheets-and-scripts/listing-files-in-design-ini.md` |
| `H-help-trainers-16` | guides | 31 | 30,780 | `help/trainers/theme-designers/module-03-stylesheets-and-scripts/ready-for-a-content-security-policy.md` … `help/trainers/train-the-trainer/module-01-preparing-to-teach/the-help-center-as-your-textbook.md` |
| `H-help-trainers-17` | guides | 32 | 22,473 | `help/trainers/train-the-trainer/module-01-preparing-to-teach/your-material-and-the-gfdl.md` … `help/trainers/train-the-trainer/module-06-assessment-and-follow-up/certificates-of-attendance.md` |
| `H-help-trainers-18` | guides | 32 | 19,671 | `help/trainers/train-the-trainer/module-06-assessment-and-follow-up/checking-understanding-during-class.md` … `help/trainers/workshops/module-05-capstone-projects/multilingual-event-site.md` |
| `H-help-user-management-from-the-console` | guides | 20 | 7,857 | `help/user-management-from-the-console/README.md` … `help/user-management-from-the-console/when-a-command-fails.md` |
| `H-reference` | guides | 1 | 1,858 | `reference/template-check-rules.md` |
| `H-root-01` | guides | 4 | 17,606 | `COMMUNITY.md` … `DISTRIBUTIONS.md` |
| `H-root-02` | guides | 5 | 21,107 | `EXTENDING.md` … `INTEGRATING.md` |
| `H-root-03` | guides | 5 | 18,351 | `INTRODUCING.md` … `UNINSTALL.md` |
| `H-root-04` | guides | 5 | 38,868 | `UPDATE.md` … `languages.md` |
| `H-help-extension-development-01` | reference | 43 | 36,609 | `help/extension-development/README.md` … `help/extension-development/part-2-builder/the-exp-ini-command.md` |
| `H-help-extension-development-02` | reference | 43 | 25,707 | `help/extension-development/part-2-builder/view-modes-for-builders.md` … `help/extension-development/part-3-extension-developer/tutorials/by-hand-custom-tag.md` |
| `H-help-extension-development-03` | reference | 43 | 28,812 | `help/extension-development/part-3-extension-developer/tutorials/by-hand-datatype.md` … `help/extension-development/part-4-upgrading/old-jquery-to-jquery-4.md` |
| `H-help-extension-development-04` | reference | 43 | 30,286 | `help/extension-development/part-4-upgrading/php-8-1-to-8-5-deprecations.md` … `help/extension-development/part-7-releasing/github-releases-and-release-notes.md` |
| `H-help-extension-development-05` | reference | 44 | 24,730 | `help/extension-development/part-7-releasing/packages-ezpkg.md` … `help/extension-development/reading-paths.md` |
| `H-help-template-language-01` | reference | 16 | 18,348 | `help/template-language/README.md` … `help/template-language/moving-from-tpl-to-twig.md` |
| `H-help-template-language-02` | reference | 17 | 17,554 | `help/template-language/namespaces.md` … `help/template-language/what-the-template-language-is.md` |
| `H-help-template-operators-01` | reference | 24 | 24,150 | `help/template-operators/README.md` … `help/template-operators/menu-and-tree-operators.md` |
| `H-help-template-operators-02` | reference | 24 | 30,407 | `help/template-operators/newsletter-operators.md` … `help/template-operators/url-operators.md` |
| `H-help-build-two-ways-01` | reference | 83 | 27,828 | `help/build-two-ways/README.md` … `help/build-two-ways/examples/maintain/add-a-recipe-to-the-index.md` |
| `H-help-build-two-ways-02` | reference | 83 | 20,834 | `help/build-two-ways/examples/maintain/adjust-spacing.md` … `help/build-two-ways/examples/plan/inventory-from-the-console.md` |
| `H-help-build-two-ways-03` | reference | 84 | 30,664 | `help/build-two-ways/examples/plan/inventory-page-types.md` … `help/build-two-ways/your-own-design-extension.md` |
| `H-help-php-developers-01` | reference | 28 | 23,844 | `help/php-developers/a-php-development-checkout.md` … `help/php-developers/php-developer-faq.md` |
| `H-help-php-developers-02` | reference | 28 | 21,661 | `help/php-developers/php-developer-reading-path.md` … `help/php-developers/writing-migrations-in-php.md` |
| `H-help-cms-developers-01` | reference | 25 | 24,087 | `help/cms-developers/accessibility.md` … `help/cms-developers/headless-delivery.md` |
| `H-help-cms-developers-02` | reference | 26 | 23,152 | `help/cms-developers/images-and-image-aliases.md` … `help/cms-developers/workflows-and-triggers.md` |
| `H-help-dxp-developers` | reference | 52 | 27,695 | `help/dxp-developers/application-cache-and-redis.md` … `help/dxp-developers/what-the-dxp-ships-and-what-it-does-not.md` |
| `H-help-software-engineers-01` | reference | 26 | 19,475 | `help/software-engineers/api-design-rest-ezjscore-headless.md` … `help/software-engineers/http-security-csp-and-proxies.md` |
| `H-help-software-engineers-02` | reference | 26 | 21,772 | `help/software-engineers/i18n-and-right-to-left.md` … `help/software-engineers/writing-portable-sql.md` |
| `H-help-web-framework-developers-01` | reference | 27 | 18,673 | `help/web-framework-developers/authentication-and-sessions.md` … `help/web-framework-developers/migrations-and-dba-schema-files.md` |
| `H-help-web-framework-developers-02` | reference | 28 | 19,511 | `help/web-framework-developers/mixing-exponential-and-a-framework.md` … `help/web-framework-developers/your-first-module-step-by-step.md` |
| `H-help-mobile-app-developers-01` | reference | 27 | 15,978 | `help/mobile-app-developers/auth/README.md` … `help/mobile-app-developers/media-and-images/images-in-rest-answers.md` |
| `H-help-mobile-app-developers-02` | reference | 28 | 18,421 | `help/mobile-app-developers/mobile-app-developers-faq.md` … `help/mobile-app-developers/which-api-for-your-app.md` |
| `H-help-database-administrators-01` | reference | 24 | 20,800 | `help/database-administrators/applying-the-6-0-15-database-update.md` … `help/database-administrators/mysql-read-replicas.md` |
| `H-help-database-administrators-02` | reference | 25 | 22,586 | `help/database-administrators/oracle-connections-and-tuning.md` … `help/database-administrators/upgrades-and-sql-update-files.md` |
| `H-help-ai-agents-01` | reference | 24 | 16,482 | `help/ai-agents/agentic-workflows/README.md` … `help/ai-agents/expai/chains-and-queued-work.md` |
| `H-help-ai-agents-02` | reference | 24 | 18,527 | `help/ai-agents/expai/configuring-a-provider.md` … `help/ai-agents/which-path-fits-your-task.md` |
| `H-help-bundlers-01` | reference | 27 | 19,576 | `help/bundlers/adding-and-removing-extensions.md` … `help/bundlers/hosting-panel-installers.md` |
| `H-help-bundlers-02` | reference | 28 | 20,759 | `help/bundlers/integrity-checks.md` … `help/bundlers/your-own-package-server.md` |
| `H-help-integrators-01` | reference | 28 | 22,024 | `help/integrators/ai-job-queue-and-mcp.md` … `help/integrators/interface-specification-template.md` |
| `H-help-integrators-02` | reference | 29 | 24,568 | `help/integrators/login-handlers-ldap-and-textfile.md` … `help/integrators/writing-an-import-script.md` |
| `H-help-sqli-import` | reference | 6 | 6,974 | `help/sqli-import/README.md` … `help/sqli-import/upgrading-from-1x.md` |
| `H-specifications-01` | reference | 14 | 19,328 | `specifications/6.0/README.md` … `specifications/6.0/help-content-package.md` |
| `H-specifications-02` | reference | 15 | 26,116 | `specifications/6.0/help-standards.md` … `specifications/6.0/platform-package-map.md` |
| `H-specifications-03` | reference | 15 | 25,270 | `specifications/6.0/platform-sqlite-installer.md` … `specifications/6.0/xrowextract.md` |
| `H-standards-01` | reference | 18 | 35,003 | `standards/README.md` … `standards/patterns/area-extension-bcgooglesitemaps.md` |
| `H-standards-02` | reference | 18 | 21,769 | `standards/patterns/area-extension-bcwebsitestatistics.md` … `standards/patterns/area-extension-explayouts-content-browser.md` |
| `H-standards-03` | reference | 19 | 15,548 | `standards/patterns/area-extension-explayouts-core.md` … `standards/patterns/area-extension-ezautosave.md` |
| `H-standards-04` | reference | 18 | 10,141 | `standards/patterns/area-extension-ezdemo.md` … `standards/patterns/area-extension-ezprestapiprovider.md` |
| `H-standards-05` | reference | 19 | 10,278 | `standards/patterns/area-extension-ezssp.md` … `standards/patterns/area-extension-sevenx-themes-super.md` |
| `H-standards-06` | reference | 18 | 21,979 | `standards/patterns/area-extension-sqliimport.md` … `standards/patterns/area-kernel-classes-datatable.md` |
| `H-standards-07` | reference | 19 | 10,021 | `standards/patterns/area-kernel-classes-datatypes.md` … `standards/patterns/area-kernel-classes-secrets.md` |
| `H-standards-08` | reference | 18 | 23,028 | `standards/patterns/area-kernel-classes-shopaccounthandlers.md` … `standards/patterns/area-kernel-private-classes-httpcache.md` |
| `H-standards-09` | reference | 19 | 21,656 | `standards/patterns/area-kernel-private-classes-requestrules.md` … `standards/patterns/area-lib-eztemplate.md` |
| `H-standards-10` | reference | 18 | 90,563 | `standards/patterns/area-lib-ezutils.md` … `standards/patterns/module-view.md` |
| `H-standards-11` | reference | 19 | 58,405 | `standards/patterns/observer.md` … `standards/web-platform.md` |
| `H-bc-01` | reference | 11 | 43,488 | `bc/5.90/README.md` … `bc/6.0/admin4-styling.md` |
| `H-bc-02` | reference | 12 | 68,355 | `bc/6.0/admin4l.md` … `bc/6.0/cache-until.md` |
| `H-bc-03` | reference | 11 | 20,232 | `bc/6.0/ci.md` … `bc/6.0/content-writer-and-rest-writes.md` |
| `H-bc-04` | reference | 12 | 28,147 | `bc/6.0/debug-bar.md` … `bc/6.0/ezoe-tinymce8.md` |
| `H-bc-05` | reference | 11 | 28,953 | `bc/6.0/ezpsessionhandlerdb-php8-bugfix-and-tests.md` … `bc/6.0/httpcache.md` |
| `H-bc-06` | reference | 12 | 17,459 | `bc/6.0/image-aliases-on-demand.md` … `bc/6.0/love/CHANGELOG.md` |
| `H-bc-07` | reference | 11 | 15,913 | `bc/6.0/love/FAQ.md` … `bc/6.0/lovestack.md` |
| `H-bc-08` | reference | 12 | 15,990 | `bc/6.0/mail-preferences.md` … `bc/6.0/package-install-keeps-newer-extensions.md` |
| `H-bc-09` | reference | 11 | 15,872 | `bc/6.0/package-json-format.md` … `bc/6.0/phpunitv13.md` |
| `H-bc-10` | reference | 12 | 35,720 | `bc/6.0/phpunitv13forPHP841.md` … `bc/6.0/response-cache-and-navigation.md` |
| `H-bc-11` | reference | 11 | 18,450 | `bc/6.0/rest-cors.md` … `bc/6.0/sqlite-transactions.md` |
| `H-bc-12` | reference | 12 | 27,576 | `bc/6.0/static-cache-defaults.md` … `bc/6.0/user-password-change.md` |
| `H-bc-13` | reference | 12 | 26,113 | `bc/6.0/velocity-engine-upgrade-notes.md` … `bc/6.0/yui-removal.md` |
| `H-history-01` | reference | 23 | 9,704 | `history/2023/2023-12.md` … `history/2025/2025-09.md` |
| `H-history-02` | reference | 24 | 42,499 | `history/2025/2025-10.md` … `history/ecosystem/adminneo.md` |
| `H-history-03` | reference | 24 | 20,859 | `history/ecosystem/cjw-exponential-platform-nexus.md` … `history/ecosystem/ezplatform-query-fieldtype.md` |
| `H-history-04` | reference | 24 | 11,149 | `history/ecosystem/ezplatform-richtext.md` … `history/ecosystem/months/2021-10.md` |
| `H-history-05` | reference | 24 | 9,108 | `history/ecosystem/months/2021-11.md` … `history/ecosystem/months/2024-10.md` |
| `H-history-06` | reference | 24 | 19,259 | `history/ecosystem/months/2024-11.md` … `history/ecosystem/oss-skeleton.md` |
| `H-history-07` | reference | 24 | 20,766 | `history/ecosystem/oss.md` … `history/extensions/ezjscore.md` |
| `H-history-08` | reference | 24 | 18,075 | `history/extensions/ezmbpaex.md` … `history/extensions/months/2024-08.md` |
| `H-history-09` | reference | 24 | 24,372 | `history/extensions/months/2024-09.md` … `history/extensions/sevenx_valkey_cache.md` |
| `H-history-10` | reference | 24 | 73,419 | `history/extensions/swark.md` … `history/ledger/exp_enhanced_link.md` |
| `H-history-11` | reference | 24 | 79,951 | `history/ledger/explayouts_ui.md` … `history/ledger/ezoe.md` |
| `H-history-12` | reference | 24 | 7,378 | `history/ledger/ezpaypal.md` … `history/ledger/eztags.md` |
| `H-history-13` | reference | 24 | 33,737 | `history/ledger/ezupdate.md` … `history/ledger/recaptcha.md` |
| `H-history-14` | reference | 24 | 40,503 | `history/ledger/sevenx-recipes.md` … `history/velocity/installers-and-packages.md` |
| `H-examples` | reference | 29 | 27,339 | `examples/README.md` … `examples/web-servers/velocity.md` |
| `X01` | tables | 1,140 entries | 26,150 | `descriptions/01-command-accesscheck.json` … `descriptions/05-ini-settings-content-ini.json` |
| `X02` | tables | 598 entries | 26,292 | `descriptions/06-ini-settings-debugbar-ini.json` … `descriptions/08-ini-settings-package-ini.json` |
| `X03` | tables | 694 entries | 29,995 | `descriptions/09-ini-settings-site-ini.json` … `descriptions/12-shell-checkcalltimeref.json` |
| `X04` | tables | 1,378 entries | 29,063 | `descriptions/13-command-exptemplateconvert.json` … `descriptions/37-help-left-menu-2026-11-04.json` |
| `X05` | tables | 683 entries | 14,821 | `descriptions/38-help-examples-catch-up-2026-11-05.json` … `strings.json` |

</details>

<details><summary>The 11 parts of the administration catalogue</summary>

| Part | Strings | Words | Contexts (first … last) |
|---|---:|---:|---|
| `A01` | 1,982 | 12,432 | `contentstructuremenu/show_content_structure` … `design/admin/error/shop` |
| `A02` | 1,926 | 11,400 | `design/admin/ezinfo/about` … `design/admin/pdf/edit` |
| `A03` | 1,946 | 12,883 | `design/admin/pdf/list` … `design/admin/setup/extensions` |
| `A04` | 1,972 | 20,876 | `design/admin/setup/info` … `design/admin/setup/rad/override` |
| `A05` | 1,998 | 14,899 | `design/admin/setup/rad/settings` … `design/admin/visual/templateview` |
| `A06` | 1,998 | 9,072 | `design/admin/visual/toolbar` … `design/standard/section` |
| `A07` | 1,934 | 13,742 | `design/standard/setup` … `kernel/collaboration` |
| `A08` | 1,840 | 13,075 | `kernel/content` … `kernel/contentfinder` |
| `A09` | 1,953 | 10,385 | `design/admin/audit` … `design/admin/mailpreferences` |
| `A10` | 1,953 | 13,339 | `design/standard/mailpreferences` … `kernel/user/security/mail` |
| `A11` | 1,955 | 12,402 | `design/admin/graphql` … `kernel/usernotification` |

</details>

### Languages without a translation

The languages of the shipped locales that the administration shows in English, the ones being translated on a branch, and languages of five million speakers or more that have no locale yet (the code is a proposal). Sorted by speakers per point of difficulty.

| Language | Code | Speakers (millions) | Script | Direction | Difficulty | State |
|---|---|---:|---|---|:-:|---|
| Haitian Creole | `hat-HT` | 13 | Latn | LTR | 2 | new locale, wave #190 |
| Saraiki | `skr-PK` | 26 | Arab | RTL | 5 | new locale, wave #202 |
| Tswana | `tsn-ZA` | 14 | Latn | LTR | 3 | new locale, wave #214 |
| Dyula | `dyu-CI` | 12 | Latn | LTR | 3 | new locale, wave #226 |
| Chichewa | `nya-MW` | 15 | Latn | LTR | 4 | new locale, wave #238 |
| Northern Sotho | `nso-ZA` | 14 | Latn | LTR | 4 | new locale, wave #250 |
| Sesotho | `sot-ZA` | 14 | Latn | LTR | 4 | new locale, wave #262 |
| Mooré | `mos-BF` | 10 | Latn | LTR | 3 | new locale, wave #274 |
| South Azerbaijani | `azb-IR` | 15 | Arab | RTL | 5 | new locale, wave #286 |
| Kanuri | `kau-NG` | 10 | Latn | LTR | 4 | new locale, wave #298 |
| Makhuwa | `vmw-MZ` | 9 | Latn | LTR | 4 | new locale, wave #310 |
| Kongo | `kon-CD` | 7 | Latn | LTR | 4 | new locale, wave #322 |
| Luhya | `luy-KE` | 7 | Latn | LTR | 4 | new locale, wave #334 |
| Tsonga | `tso-ZA` | 7 | Latn | LTR | 4 | new locale, wave #346 |
| Umbundu | `umb-AO` | 7 | Latn | LTR | 4 | new locale, wave #358 |
| Dholuo | `luo-KE` | 5 | Latn | LTR | 3 | new locale, wave #370 |
| Sango | `sag-CF` | 5 | Latn | LTR | 3 | new locale, wave #382 |
| Balochi | `bal-PK` | 8 | Arab | RTL | 5 | new locale, wave #394 |
| Kalenjin | `kln-KE` | 6 | Latn | LTR | 4 | new locale, wave #406 |
| Luba-Kasai | `lua-CD` | 6 | Latn | LTR | 4 | new locale, wave #418 |
| Sukuma | `suk-TZ` | 5 | Latn | LTR | 4 | new locale, wave #430 |
| ale-US | `ale-US` | – | Latn | LTR | 3 | wave #442 |
| arn-CL | `arn-CL` | – | Latn | LTR | 3 | wave #453 |
| aym-BO | `aym-BO` | – | Latn | LTR | 3 | wave #464 |
| chr-US | `chr-US` | – | Latn | LTR | 3 | wave #475 |
| cre-CA | `cre-CA` | – | Latn | LTR | 3 | wave #486 |
| ems-US | `ems-US` | – | Latn | LTR | 3 | wave #497 |
| esu-US | `esu-US` | – | Latn | LTR | 3 | wave #508 |
| gwi-US | `gwi-US` | – | Latn | LTR | 3 | wave #519 |
| hai-US | `hai-US` | – | Latn | LTR | 3 | wave #530 |
| iku-CA | `iku-CA` | – | Latn | LTR | 3 | wave #541 |
| ipk-US | `ipk-US` | – | Latn | LTR | 3 | wave #552 |
| lkt-US | `lkt-US` | – | Latn | LTR | 3 | wave #563 |
| moh-CA | `moh-CA` | – | Latn | LTR | 3 | wave #574 |
| nah-MX | `nah-MX` | – | Latn | LTR | 3 | wave #585 |
| nav-US | `nav-US` | – | Latn | LTR | 3 | wave #596 |
| oji-CA | `oji-CA` | – | Latn | LTR | 3 | wave #607 |
| quc-GT | `quc-GT` | – | Latn | LTR | 3 | wave #618 |
| tli-US | `tli-US` | – | Latn | LTR | 3 | wave #629 |
| tsi-US | `tsi-US` | – | Latn | LTR | 3 | wave #640 |
| yua-MX | `yua-MX` | – | Latn | LTR | 3 | wave #651 |

### The queue: the first 60 waves

| Phase | Waves |
|---|---:|
| 1. Catalogues of the priority group | 41 |
| 2. German: daily-use help | 1 |
| 3. Daily-use help of the priority group | 147 |
| 4. New translations | 472 |
| 5. Extensions of the other languages | 671 |
| 6. Daily-use help of the other languages | 3,066 |
| 7. Rest of the help of the priority group | 1,502 |
| 8. Rest of the help of the other languages | 31,244 |

| # | Wave | Language | Work set | Size (left) | Difficulty | Prerequisites |
|---:|---|---|---|---|:-:|---|
| 1 | `ger-DE/E` | German | Shipped extensions | 135 of 1,223 strings | 2 | `GUIDE.md` |
| 2 | `ara-SA/A02` | Arabic | Administration, part A02 | 20 of 1,926 strings | 4 | `GUIDE.md`, RTL |
| 3 | `ara-SA/A08` | Arabic | Administration, part A08 | 19 of 1,840 strings | 4 | `GUIDE.md`, RTL |
| 4 | `ara-SA/A10` | Arabic | Administration, part A10 | 40 of 1,953 strings | 4 | `GUIDE.md`, RTL |
| 5 | `ara-SA/E` | Arabic | Shipped extensions | 661 of 1,223 strings | 4 | `GUIDE.md`, RTL |
| 6 | `tur-TR/A01` | Turkish | Administration, part A01 | 20 of 1,982 strings | 2 | `GUIDE.md` |
| 7 | `tur-TR/A02` | Turkish | Administration, part A02 | 20 of 1,926 strings | 2 | `GUIDE.md` |
| 8 | `tur-TR/A06` | Turkish | Administration, part A06 | 20 of 1,998 strings | 2 | `GUIDE.md` |
| 9 | `tur-TR/A08` | Turkish | Administration, part A08 | 19 of 1,840 strings | 2 | `GUIDE.md` |
| 10 | `tur-TR/A10` | Turkish | Administration, part A10 | 40 of 1,953 strings | 2 | `GUIDE.md` |
| 11 | `tur-TR/A11` | Turkish | Administration, part A11 | 59 of 1,955 strings | 2 | `GUIDE.md` |
| 12 | `tur-TR/E` | Turkish | Shipped extensions | 661 of 1,223 strings | 2 | `GUIDE.md` |
| 13 | `ukr-UA/A02` | Ukrainian | Administration, part A02 | 20 of 1,926 strings | 3 | `GUIDE.md` |
| 14 | `ukr-UA/A08` | Ukrainian | Administration, part A08 | 19 of 1,840 strings | 3 | `GUIDE.md` |
| 15 | `ukr-UA/A10` | Ukrainian | Administration, part A10 | 40 of 1,953 strings | 3 | `GUIDE.md` |
| 16 | `ukr-UA/E` | Ukrainian | Shipped extensions | 661 of 1,223 strings | 3 | `GUIDE.md` |
| 17 | `rus-RU/A02` | Russian | Administration, part A02 | 20 of 1,926 strings | 3 | `GUIDE.md` |
| 18 | `rus-RU/A08` | Russian | Administration, part A08 | 19 of 1,840 strings | 3 | `GUIDE.md` |
| 19 | `rus-RU/A10` | Russian | Administration, part A10 | 40 of 1,953 strings | 3 | `GUIDE.md` |
| 20 | `rus-RU/E` | Russian | Shipped extensions | 661 of 1,223 strings | 3 | `GUIDE.md` |
| 21 | `fas-IR/A01` | Persian | Administration, part A01 | 20 of 1,982 strings | 4 | `GUIDE.md`, RTL |
| 22 | `fas-IR/A02` | Persian | Administration, part A02 | 20 of 1,926 strings | 4 | `GUIDE.md`, RTL |
| 23 | `fas-IR/A06` | Persian | Administration, part A06 | 20 of 1,998 strings | 4 | `GUIDE.md`, RTL |
| 24 | `fas-IR/A08` | Persian | Administration, part A08 | 19 of 1,840 strings | 4 | `GUIDE.md`, RTL |
| 25 | `fas-IR/A10` | Persian | Administration, part A10 | 40 of 1,953 strings | 4 | `GUIDE.md`, RTL |
| 26 | `fas-IR/A11` | Persian | Administration, part A11 | 59 of 1,955 strings | 4 | `GUIDE.md`, RTL |
| 27 | `fas-IR/E` | Persian | Shipped extensions | 661 of 1,223 strings | 4 | `GUIDE.md`, RTL |
| 28 | `pus-AF/A01` | Pashto | Administration, part A01 | 20 of 1,982 strings | 5 | `GUIDE.md`, RTL |
| 29 | `pus-AF/A02` | Pashto | Administration, part A02 | 20 of 1,926 strings | 5 | `GUIDE.md`, RTL |
| 30 | `pus-AF/A06` | Pashto | Administration, part A06 | 20 of 1,998 strings | 5 | `GUIDE.md`, RTL |
| 31 | `pus-AF/A08` | Pashto | Administration, part A08 | 19 of 1,840 strings | 5 | `GUIDE.md`, RTL |
| 32 | `pus-AF/A10` | Pashto | Administration, part A10 | 40 of 1,953 strings | 5 | `GUIDE.md`, RTL |
| 33 | `pus-AF/A11` | Pashto | Administration, part A11 | 59 of 1,955 strings | 5 | `GUIDE.md`, RTL |
| 34 | `pus-AF/E` | Pashto | Shipped extensions | 661 of 1,223 strings | 5 | `GUIDE.md`, RTL |
| 35 | `kur-TR/A01` | Kurdish (Kurmanji) | Administration, part A01 | 20 of 1,982 strings | 3 | `GUIDE.md` |
| 36 | `kur-TR/A02` | Kurdish (Kurmanji) | Administration, part A02 | 20 of 1,926 strings | 3 | `GUIDE.md` |
| 37 | `kur-TR/A06` | Kurdish (Kurmanji) | Administration, part A06 | 20 of 1,998 strings | 3 | `GUIDE.md` |
| 38 | `kur-TR/A08` | Kurdish (Kurmanji) | Administration, part A08 | 19 of 1,840 strings | 3 | `GUIDE.md` |
| 39 | `kur-TR/A10` | Kurdish (Kurmanji) | Administration, part A10 | 40 of 1,953 strings | 3 | `GUIDE.md` |
| 40 | `kur-TR/A11` | Kurdish (Kurmanji) | Administration, part A11 | 59 of 1,955 strings | 3 | `GUIDE.md` |
| 41 | `kur-TR/E` | Kurdish (Kurmanji) | Shipped extensions | 661 of 1,223 strings | 3 | `GUIDE.md` |
| 42 | `ger-DE/H-guides-11` | German | Help `H-guides-11` | 13 pages, 1,917 words | 2 | `GUIDE.md`, waves `S` and administration |
| 43 | `ara-SA/S` | Arabic | Set up the help | small | 4 | `GUIDE.md`, RTL, PDF font Arab |
| 44 | `tur-TR/S` | Turkish | Set up the help | small | 2 | `GUIDE.md` |
| 45 | `ukr-UA/S` | Ukrainian | Set up the help | small | 3 | `GUIDE.md` |
| 46 | `rus-RU/S` | Russian | Set up the help | small | 3 | `GUIDE.md` |
| 47 | `fas-IR/S` | Persian | Set up the help | small | 4 | `GUIDE.md`, RTL, PDF font Arab |
| 48 | `pus-AF/S` | Pashto | Set up the help | small | 5 | `GUIDE.md`, RTL, PDF font Arab |
| 49 | `kur-TR/S` | Kurdish (Kurmanji) | Set up the help | small | 3 | `GUIDE.md` |
| 50 | `ara-SA/H-help-01` | Arabic | Help `H-help-01` | 12 pages, 46,643 words | 4 | `GUIDE.md`, RTL, PDF font Arab, waves `S` and administration |
| 51 | `tur-TR/H-help-01` | Turkish | Help `H-help-01` | 12 pages, 46,643 words | 2 | `GUIDE.md`, waves `S` and administration |
| 52 | `ukr-UA/H-help-01` | Ukrainian | Help `H-help-01` | 12 pages, 46,643 words | 3 | `GUIDE.md`, waves `S` and administration |
| 53 | `rus-RU/H-help-01` | Russian | Help `H-help-01` | 12 pages, 46,643 words | 3 | `GUIDE.md`, waves `S` and administration |
| 54 | `fas-IR/H-help-01` | Persian | Help `H-help-01` | 12 pages, 46,643 words | 4 | `GUIDE.md`, RTL, PDF font Arab, waves `S` and administration |
| 55 | `pus-AF/H-help-01` | Pashto | Help `H-help-01` | 12 pages, 46,643 words | 5 | `GUIDE.md`, RTL, PDF font Arab, waves `S` and administration |
| 56 | `kur-TR/H-help-01` | Kurdish (Kurmanji) | Help `H-help-01` | 12 pages, 46,643 words | 3 | `GUIDE.md`, waves `S` and administration |
| 57 | `ara-SA/H-help-02` | Arabic | Help `H-help-02` | 13 pages, 17,792 words | 4 | `GUIDE.md`, RTL, PDF font Arab, waves `S` and administration |
| 58 | `tur-TR/H-help-02` | Turkish | Help `H-help-02` | 13 pages, 17,792 words | 2 | `GUIDE.md`, waves `S` and administration |
| 59 | `ukr-UA/H-help-02` | Ukrainian | Help `H-help-02` | 13 pages, 17,792 words | 3 | `GUIDE.md`, waves `S` and administration |
| 60 | `rus-RU/H-help-02` | Russian | Help `H-help-02` | 13 pages, 17,792 words | 3 | `GUIDE.md`, waves `S` and administration |

The whole queue and the pages of a wave: `./console exp:i18n waves --list`, `./console exp:i18n waves --wave=<wave>`.

Made by `./console exp:i18n waves`; `./console exp:i18n waves --check` and the test `expI18nTranslationWavesTest` fail when a percentage changed or a size is more than 3 % off.
<!-- exp:i18n waves data {"status":{"afr-ZA":[99,46,0,0],"aka-GH":[99,46,0,0],"amh-ET":[99,46,0,0],"ara-SA":[99,46,0,0],"arc-IQ":[99,46,0,0],"asm-IN":[99,46,0,0],"ast-ES":[99,46,0,0],"aze-AZ":[99,46,0,0],"bam-ML":[99,46,0,0],"bel-BY":[99,46,0,0],"ben-BD":[99,46,0,0],"bho-IN":[99,46,0,0],"bod-CN":[99,46,0,0],"bos-BA":[99,46,0,0],"bre-FR":[99,46,0,0],"brx-IN":[99,46,0,0],"bul-BG":[99,46,0,0],"cat-ES":[99,46,0,0],"ceb-PH":[99,46,0,0],"che-RU":[99,46,0,0],"chi-CN":[99,46,0,0],"chi-TW":[99,46,0,0],"ckb-IQ":[99,46,0,0],"cro-HR":[99,46,0,0],"cym-GB":[99,46,0,0],"cze-CZ":[99,46,0,0],"dan-DK":[99,46,0,0],"div-MV":[99,46,0,0],"doi-IN":[99,46,0,0],"dsb-DE":[99,46,0,0],"dut-NL":[99,46,0,0],"dzo-BT":[99,46,0,0],"ell-GR":[99,46,0,0],"eng-AU":[100,100,100,100],"eng-US":[100,100,100,100],"epo-EO":[99,46,0,0],"esl-ES":[99,46,0,0],"esl-MX":[99,46,0,0],"est-EE":[99,46,0,0],"eus-ES":[99,46,0,0],"ewe-GH":[99,46,0,0],"fao-FO":[99,46,0,0],"fas-AF":[99,46,0,0],"fas-IR":[99,46,0,0],"fil-PH":[99,46,0,0],"fin-FI":[99,46,0,0],"fre-FR":[99,46,0,0],"fry-NL":[99,46,0,0],"ful-SN":[99,46,0,0],"ger-DE":[100,89,99,99],"gla-GB":[99,46,0,0],"gle-IE":[99,46,0,0],"glg-ES":[99,46,0,0],"grn-PY":[99,37,0,0],"guj-IN":[99,46,0,0],"hau-NG":[99,46,0,0],"haw-US":[99,46,0,0],"heb-IL":[99,46,0,0],"hin-IN":[99,46,0,0],"hsb-DE":[99,46,0,0],"hun-HU":[99,46,0,0],"huy-IL":[99,46,0,0],"hye-AM":[99,46,0,0],"ibo-NG":[99,46,0,0],"ind-ID":[99,46,0,0],"isl-IS":[99,46,0,0],"ita-IT":[99,46,0,0],"jav-ID":[99,46,0,0],"jpn-JP":[99,46,0,0],"kab-DZ":[99,46,0,0],"kal-GL":[99,46,0,0],"kan-IN":[99,46,0,0],"kas-IN":[99,46,0,0],"kat-GE":[99,46,0,0],"kaz-KZ":[99,46,0,0],"khm-KH":[99,46,0,0],"kik-KE":[99,46,0,0],"kin-RW":[99,46,0,0],"kir-KG":[99,46,0,0],"kok-IN":[99,46,0,0],"kor-KP":[99,46,0,0],"kor-KR":[99,46,0,0],"kur-TR":[99,46,0,0],"lao-LA":[99,46,0,0],"lat-VA":[99,46,0,0],"lav-LV":[99,46,0,0],"lin-CD":[99,46,0,0],"lit-LT":[99,46,0,0],"ltz-LU":[99,46,0,0],"lug-UG":[99,46,0,0],"mai-IN":[99,46,0,0],"mal-IN":[99,46,0,0],"mar-IN":[99,46,0,0],"mkd-MK":[99,46,0,0],"mlg-MG":[99,46,0,0],"mlt-MT":[99,46,0,0],"mni-IN":[99,46,0,0],"mon-MN":[99,46,0,0],"mri-NZ":[99,46,0,0],"msa-MY":[99,46,0,0],"mya-MM":[99,46,0,0],"nep-NP":[99,46,0,0],"nor-NO":[99,46,0,0],"nqo-GN":[99,46,0,0],"oci-FR":[99,46,0,0],"ori-IN":[99,46,0,0],"orm-ET":[99,46,0,0],"pan-IN":[99,46,0,0],"pcm-NG":[99,46,0,0],"pnb-PK":[99,46,0,0],"pol-PL":[99,46,0,0],"por-BR":[99,46,0,0],"por-PT":[99,46,0,0],"pus-AF":[99,46,0,0],"que-PE":[99,46,0,0],"roh-CH":[99,46,0,0],"ron-RO":[99,46,0,0],"run-BI":[99,46,0,0],"rus-RU":[99,46,0,0],"san-IN":[99,46,0,0],"sat-IN":[99,46,0,0],"ser-SR":[99,46,0,0],"sin-LK":[99,46,0,0],"slk-SK":[99,46,0,0],"slv-SI":[99,46,0,0],"sme-NO":[99,46,0,0],"sna-ZW":[99,46,0,0],"snd-PK":[99,46,0,0],"som-SO":[99,46,0,0],"sqi-AL":[99,46,0,0],"srp-RS":[99,46,0,0],"sun-ID":[99,46,0,0],"swa-KE":[99,46,0,0],"swe-SE":[99,46,0,0],"syr-IQ":[99,46,0,0],"tam-IN":[99,46,0,0],"tat-RU":[99,46,0,0],"tel-IN":[99,46,0,0],"tgk-TJ":[99,46,0,0],"tha-TH":[99,46,0,0],"tir-ET":[99,46,0,0],"tlh-QO":[99,46,0,0],"ton-TO":[99,46,0,0],"tuk-TM":[99,46,0,0],"tur-TR":[99,46,0,0],"uig-CN":[99,46,0,0],"ukr-UA":[99,46,0,0],"urd-PK":[99,46,0,0],"uzb-UZ":[99,46,0,0],"vie-VN":[99,46,0,0],"wol-SN":[99,46,0,0],"xho-ZA":[99,46,0,0],"yid-US":[99,46,0,0],"yor-NG":[99,46,0,0],"zgh-MA":[99,46,0,0],"zul-ZA":[99,46,0,0]},"sizes":{"messages":21457,"extensions":1223,"parts":234,"daily_pages":366,"daily_words":508657,"guides_pages":4103,"guides_words":3392702,"reference_pages":1844,"reference_words":1911985,"tables_pages":0,"tables_words":126321},"waves":37144,"untranslated":["hat-HT","skr-PK","tsn-ZA","dyu-CI","nya-MW","nso-ZA","sot-ZA","mos-BF","azb-IR","kau-NG","vmw-MZ","kon-CD","luy-KE","tso-ZA","umb-AO","luo-KE","sag-CF","bal-PK","kln-KE","lua-CD","suk-TZ","ale-US","arn-CL","aym-BO","chr-US","cre-CA","ems-US","esu-US","gwi-US","hai-US","iku-CA","ipk-US","lkt-US","moh-CA","nah-MX","nav-US","oji-CA","quc-GT","tli-US","tsi-US","yua-MX"]} -->
<!-- generated: exp:i18n waves (end) -->

## What the waves are

A **work set** is a piece of the product's text that is translated as a whole:

| Work set | What it is | Size of one wave |
|---|---|---|
| `A01` … `A10` | A part of the administration catalogue `share/translations/<code>/translation.ts`: its contexts in their order, at most 2,000 strings | up to 2,000 strings |
| `E` | The catalogues of the extensions the kernel ships (`extension/<name>/translations/<code>/translation.ts`) | a few hundred strings |
| `E1` … `E6` | The catalogues of the other extensions of an installation, in groups (see [below](#the-extensions-of-an-installation-e1-to-e6)) | up to 1,900 strings |
| `L` | A new locale (`share/locale/<code>.ini`), or a catalogue derived from a complete one (Dari, North Korean) | one file, or one copy and its glossary |
| `S` | The setup of the help in a language: its directory below `doc/`, its settings, its direction and fonts | a few settings |
| `H-…` | A part of the help: one section of `doc/eng-us/`, cut into parts of at most 100 pages and about 30,000 words | up to 100 pages |
| `X01` … | A part of the tables from which the reference examples are generated (`doc/<language>/.examples/`) | up to 30,000 words |

A **wave** is a work set for one language, named `<locale>/<work set>`: `ara-SA/H-help-manual-01` is the first part of
the user manual in Arabic. The command shows what a wave covers and what of it is done:

```bash
./console exp:i18n waves --wave=ara-SA/H-help-manual-01    # the pages, + done, - open
./console exp:i18n waves --wave=A03                         # the contexts of part A03
./console exp:i18n waves --list                             # the whole queue
```

**The help in tiers.** The sections of the help are grouped by who needs them every day:

- **Daily use**: the pages of the help center (`help/*.md`: getting started, signing in, editing content, media,
  searching, shortcuts), the user manual (`help/manual/`), the plain-language guides (`help/non-technical-people/`),
  the administrator's how-tos (`guides/`) and the two books of learning (`help/book-learning/`,
  `help/book-building-a-site/`). These come first in every language.
- **Product and audience guides**: installation, the feature descriptions, and the guides for each audience of the
  help center (government, businesses, trainers, designers, hosting and the others).
- **Developer reference**: extension development, the template language and operators, backwards compatibility,
  standards, specifications, history and the hand-written examples.
- **Tables of the generated examples**: the more than two thousand reference pages are generated from the code
  (`exp:help:examples`); a language translates their tables, not the pages (see
  [the examples](examples/README.md#how-the-generated-pages-are-made)).

## The order of the waves

The queue is computed, not chosen by hand. It runs in eight phases; within a phase a language with more speakers per
point of difficulty comes first:

1. **The catalogues of the priority group** below 100 %: the administration parts and the shipped extensions of
   German, Arabic, Turkish, Ukrainian, Russian, Persian, Pashto and Kurdish (Kurmanji), and the Dari catalogue
   (`fas-AF`, see [derived catalogues](#derived-catalogues-dari-and-north-korean)).
2. **German: the daily-use help** that is not translated yet (German has nearly all of the help).
3. **The daily-use help of the priority group**: first the setup of each language's help (`S`), then part after part,
   one language after the other: every language gets the getting-started pages before any language gets the manual.
   The order is Arabic (which serves the Syrian children too), Turkish, Ukrainian, Russian, Persian, Pashto, Kurdish.
4. **New administration translations**: the review of the derived catalogues, North Korean, then every language
   without a translation, the languages of five million speakers or more without a locale among them (their locale
   first, wave `L`). The languages being translated on a branch wait until it is merged.
5. **The shipped extensions** of every other translation below 100 %.
6. **The daily-use help of every other translation**, in the same way as phase 3.
7. **The rest of the help of the priority group**: guides, reference and tables, German first.
8. **The rest of the help of every other translation.**

**The priority group** is the most common home languages of refugee children in Hamburg: German, English, Arabic
(Syrian Arabic reads Modern Standard Arabic, `ara-SA`), Turkish, Ukrainian, Russian, Persian (Farsi `fas-IR`, Dari
`fas-AF`), Pashto and Kurdish (Kurmanji, `kur-TR`). Their administration is complete; what they lack is the help and
some extensions, so their help comes before the new languages.

## Before a wave: the prerequisites

Read these before the first wave of a language, and again when a wave touches something new:

- **`share/translations/TRANSLATING.md`**: the rules every language shares (placeholders, markup, whitespace, what is
  not translated, words that need their context, the forms of the interface).
- **The language's `GUIDE.md`** next to its catalogue (`share/translations/<code>/GUIDE.md`): register, form of
  address, script and typography, and the **glossary**, which binds the kernel, every extension and the help. A new
  language writes its `GUIDE.md` in its first wave (`A01`), before the first string; a term changes in the guide
  first. The help uses the same glossary as the administration, so a button is named in a page as it is on screen.
- **Right to left** (Arabic, Persian, Pashto, Urdu, Hebrew, Yiddish, Sindhi, Uyghur, Sorani, Dhivehi, Syriac, N’Ko):
  the locale has `TextDirection=rtl`, and the help shows a language right to left when its code is in
  `expHelpLanguage::RTL_LANGUAGES` (check it in wave `S`; Syriac and N’Ko are not listed yet). See
  [Right-to-left languages](languages.md#9-right-to-left-languages).
- **Fonts**: the administration uses the reader's system fonts; the help's PDF export embeds the font of
  `exphelp.ini [PdfSettings] FontFiles[]` (DejaVu Sans), which draws Latin, Cyrillic, Greek, Armenian, Georgian and
  Hebrew. For any other script, wave `S` adds a font that has it (a Noto font) before the first page is exported;
  scripts with complex shaping (Arabic, the Indic scripts, Thai, Khmer, Burmese, Tibetan) must be checked in a
  printed page, not only on screen. See [Scripts, fonts and line breaking](languages.md#scripts-fonts-and-line-breaking).
- **The locale**: a language needs its `share/locale/<code>.ini` before its catalogue can be chosen (wave `L`, see
  [Adding a locale](languages.md#7-adding-a-locale)).

## How each kind of wave is done

Every wave is one branch with one commit (or a few), named after the wave (`i18n-wave-ara-SA-H-help-manual-01`), so
that two translators do not take the same wave: look at the open branches first. Start from a current `main`.

### Administration part (A01 to A10)

1. `./console exp:i18n waves --wave=A03` lists the contexts of the part.
2. A new language: create `share/translations/<code>/` from `share/translations/untranslated/translation.ts`
   (change the `language` attribute of `<TS>`), write `GUIDE.md` in `A01`. An existing one: refresh it with
   `bin/linux/ezlupdate <code>` ([section 8 of the languages page](languages.md#8-adding-or-completing-an-administration-translation)).
3. Translate every message of the part's contexts: text in `<translation>`, `type="unfinished"` removed. Keep each
   `<source>` exactly as it is, byte for byte (see [traps](#traps)).
4. Measure: `php bin/php/ezchecktranslation.php <code> --allow-root-user`, and
   `./console exp:i18n waves --check` names the part when its percentage changed.
5. A language that reaches 100 % in every part joins the list of `tests/tests/lib/ezi18n/expTranslationQualityTest.php`
   and the settings of a new translation ([section 8](languages.md#8-adding-or-completing-an-administration-translation)).

### Shipped extensions (E)

The catalogues of `ezoe`, `ezjscore` and `expimageeditor` (the extensions with a catalogue in the kernel's manifest).
A missing catalogue is created from the extension's `translations/untranslated/translation.ts`; then as above, with
the extension's own context names. `ezoe` and `ezjscore` are in the quality test too.

### The extensions of an installation (E1 to E6)

The other extensions are released from their own repositories, so their catalogues are measured on an installation,
not here: `./console exp:i18n fallbacks --locale=<code>` lists each extension's coverage. On the reference
installation (38 extensions with catalogues, 9,060 strings, measured on 26 October 2026) Croatian, Czech, Danish,
Dutch, Italian, Norwegian, Polish, Portuguese (Brazil), Swedish and Turkish had 98 % of them, Spanish and Hebrew 96 %,
German, Mexican Spanish, Latin and Klingon 94 %, every other translation between 28 and 35 %, Yiddish 5 %. The groups,
done in this order after a language's daily-use help:

| Group | Extensions | Strings |
|---|---|---:|
| `E1` editing | ezoe, exp_oe_tiptap, expimageeditor, eztags, ezmultiupload, ezautosave, ezwt, expui, ezownerchange, expchangeclass, enhancedezbinaryfile, enhancedselection2, ezstarrating, ezgmaplocation, birthday, recaptcha, powercontent, ngclasslist, exp_enhanced_link, ezjscore | 1,628 |
| `E2` layouts | explayouts, explayouts_ui, explayouts_ui_api, explayouts_content_browser_ui | 1,177 |
| `E3` administration tools | ezupdate, git_manager, sevenx_authentication_2fa, expqueue, xrowmetadata, bccie, ezodf, sevenx_dse, bcwebsitestatistics | 1,294 |
| `E4` site designs | ezwebin, sevenx_themes_media, sevenx_themes_simple | 1,434 |
| `E5` newsletter | cjw_newsletter | 1,822 |
| `E6` data export | xrowextract | 1,705 |

Each group is a commit in each extension's repository and a new release of that extension, with its version raised
as every extension release does.

### New locale (L)

A language without `share/locale/<code>.ini` gets it first, as [Adding a locale](languages.md#7-adding-a-locale)
describes: generated from CLDR where CLDR has the language, else written by hand and checked by a speaker (most of
the African languages and Haitian Creole and Guarani have no CLDR data in the generator's ICU, see
[Common languages still missing](languages.md#6-common-languages-still-missing)). Its check, `expLocaleFilesTest`,
must pass. The code in the table [Languages without a translation](#languages-without-a-translation) is a proposal:
take the ISO 639-2 code the other locales use and the country with the most readers.

### Derived catalogues: Dari and North Korean

Two languages are close enough to a complete catalogue that the first wave copies it and changes only what differs.
Wave `L` makes the catalogue usable at once; the review waves (`A01` to `A10`, marked "review") read it part by part
against the glossary.

- **Dari** (`fas-AF`, the Persian of Afghanistan): the locale exists and falls back to Iranian Persian (`fas-IR`).
  Wave `L` copies `share/translations/fas-IR/` to `fas-AF/`, writes in its `GUIDE.md` the terms where Dari differs
  (vocabulary, the names of the solar months used in Afghanistan, the name of the language, دری), applies them, and
  removes the fallback line of `fas-AF` from `settings/i18n.ini`. A reader from Afghanistan reviews it.
- **North Korean** (`kor-KP`, Munhwaŏ, the standard of the Democratic People's Republic of Korea): a new locale
  derived from `kor-KR`. The differences are systematic, so they belong in the `GUIDE.md` before any string changes:
  no initial-sound rule (리용, 련결, 로동 where the South writes 이용, 연결, 노동); different spacing, compounds written
  together; the interstitial ㅅ not written; loanwords in the northern form or a native word (콤퓨터, 프로그람, 화일,
  차림표 for computer, program, file, menu); the name of the language 조선말 and of the country
  조선민주주의인민공화국, never the southern names; a different alphabetical order of the letters, which the locale's
  sorting must follow. The locale file (`share/locale/kor-KP.ini`, `ContentLanguage=ko-KP`, the North Korean won) comes
  from CLDR. A speaker of the northern standard reviews it.

### Setting up a help language (S)

1. Create the directory `doc/<locale in lower case>/` (`doc/ara-sa/`) and add it to `exphelp.ini [DocLanguages]
   Directories[]` and `Names[]`; the name is translated in the `kernel/exphelp` context of the catalogues. Other
   locales of the language read it without a `Map[]` entry (`ara-EG` reads `doc/ara-sa/`).
2. Keep the English file names: a page at the same relative path needs no `.paths.json`. Translated file names
   (as German has) are possible but cost every later wave a map entry; in a script other than Latin they are not
   recommended.
3. Check the direction (`expHelpLanguage::RTL_LANGUAGES`) and the PDF font, as in the
   [prerequisites](#before-a-wave-the-prerequisites).
4. The procedure and the settings are in [Translated documentation](bc/6.0/translated-documentation.md#adding-a-translation).

### Help part (H-…)

1. `./console exp:i18n waves --wave=<locale>/<part>` lists the pages of the part, `-` for those still open.
2. Copy each open page from `doc/eng-us/` to the same path below the language's directory and translate it: the text,
   the headings, the link texts and the image descriptions. The front matter keys, code blocks, commands, settings,
   file names and anchors written in code stay as they are; the `summary:` is translated. Links keep their targets: a
   link to a page that is not translated yet shows the English page.
3. Use the glossary: a button, menu or setting is named in the page as the administration names it in that language.
4. Commit only the pages of the part: the help shows only pages git tracks.

### Tables of the generated examples (X…)

The reference pages are made by `php bin/php/exphelpexamples.php` from tables in `doc/<language>/.examples/`
(`strings.json` and `descriptions/*.json`). A wave translates the entries of its files:
`./console exp:help:examples --language=<directory> --worklist=var/tmp/todo.json` writes the open ones, the command
then generates the pages, and `--check` must pass. The method is described in
[the examples](examples/README.md#how-the-generated-pages-are-made).

## The checks after every wave

```bash
# the rules of the catalogues (placeholders, markup, whitespace, not empty, not English)
vendor/bin/phpunit --no-coverage tests/tests/lib/ezi18n/expTranslationQualityTest.php
# the finished share of a catalogue
php bin/php/ezchecktranslation.php <code> --allow-root-user
# the links and images of the help, below the part's section
./console exp:help check --below=<section>/
# the generated examples are current
php bin/php/exphelpexamples.php --check --allow-root-user
# this page: the percentages it shows are the measured ones
./console exp:i18n waves --check
```

Then read the result in the running product: the administration with a user preference or a siteaccess
`Locale=<code>` after clearing the translation cache (`php bin/php/ezcache.php --clear-tag=i18n --allow-root-user`),
and the translated pages in the help center in that language. After a wave, run `./console exp:i18n waves` and
commit the updated page with the wave, so that the queue shows the next one.

## Traps

- **A source with a Qt byte element.** One source text of the administration catalogue holds an apostrophe stored as
  `<byte value="x19"/>` inside `<source>`. Copy every `<source>` element unchanged, never retype or "repair" it: the
  translator finds a message by its exact source, and a changed source is a new, untranslated message.
- **PHP and Python count differently.** A Python script that reads `<source>` with ElementTree's `.text` stops at that
  byte element, and one that does not skip `type="vanished"` or blank translations counts them as done. The figures
  of this page, of the languages page and of the interface language switch come from the PHP reader
  (`expUISwitchLanguageCatalogue::messageKeys()`: context, source and comment; unfinished, obsolete and empty
  translations not counted; percentages rounded down). When two counts disagree, the PHP one is right.
- **A worktree with a linked vendor directory.** In a git worktree whose `vendor/` is a symbolic link to another
  checkout, Composer's autoloader loads that checkout's kernel classes, so the tests test the other code and still
  pass. Give the worktree its own `vendor/composer/` and `vendor/autoload.php` (copies; the packages may stay links)
  and confirm that the test run reports tests and assertions, not "No tests executed".
- **The manifest.** `share/filelist.md5` lists every shipped file with its checksum; the upgrade check reports every
  file that differs from it. Leave it out of a wave's commits: the Manifest workflow refreshes it
  on main after every push or merge.
- **Placeholders and markup.** `%1`, `%name`, `<b>`, `&nbsp;` stay exactly; nothing is glued to a placeholder
  (`TRANSLATING.md`, rule 1). The quality test catches most of it, not all of it.
- **The translation cache.** A changed catalogue shows only after `php bin/php/ezcache.php --clear-tag=i18n`.
- **Translated file names in the help** need an entry in `.paths.json`; two translators who both add entries merge
  them with `./console exp:help maps --language=<directory> --fix`.
- **The generated part of this page** is never edited by hand; `./console exp:i18n waves` writes it.

## Done: daily use and the goal

- **A wave is done** when its work set is 100 % in that language, the checks above pass and the result has been read
  in the running product.
- **A language is in daily use** when its administration, its extensions and its daily-use help are each at least
  **97 %**: what is left is rare enough that a reader does not meet English in a normal working day.
- **The goal is 100 %** in every work set, the whole help included.

## Speakers and difficulty

The speaker figures are total speakers, first and second language, in millions, rounded, after Ethnologue as
Wikipedia's "List of languages by total number of speakers" and the languages' own articles give them (state of
2025). They order the queue; they are not a census, and a better figure is welcome as a change of
`expI18nTranslationWaves::LANGUAGES`.

The **difficulty** (1 to 5) of a language is 1, plus 1 for a script other than Latin (2 for a script with complex
shaping or without spaces between words: the Indic scripts, Thai, Lao, Khmer, Burmese, Tibetan, Ol Chiki), plus 1 for
right to left, plus 1 for rich inflection or agglutination, plus 1 or 2 when little software terminology exists in the
language, at most 5. The queue orders by speakers per point of difficulty.

Languages that are written in another standard are served by it and get no waves of their own: Swiss German and
Bavarian (German), Neapolitan and Sicilian (Italian), the spoken varieties of Arabic (Modern Standard Arabic), Cantonese
and Wu (written Chinese), the regional languages of India written in Hindi or Bengali.

## Keeping this page current

`./console exp:i18n waves` measures again and writes the generated part of this page and of its German translation;
it keeps the date while nothing changes. This page itself is not counted among the help's pages. `./console exp:i18n waves --check` and the test
`tests/tests/kernel/classes/i18n/expI18nTranslationWavesTest.php` (no database) fail when a percentage of a language
changed, a language without a translation was added or got one, or a size is more than 3 % away from the measured one,
so that a small edit of a help page does not make every other change fail, while the plan cannot go stale.
