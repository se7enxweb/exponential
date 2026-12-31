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

<!-- generated: exp:i18n waves 2026-12-31 (start) -->
**Measured on 31 December 2026** by `./console exp:i18n waves` from the files of this release (no database):

| What | Size |
|---|---:|
| Administration: strings of `share/translations/untranslated/translation.ts`, in 12 parts | **21,835** (146,950 words) |
| Shipped extensions (`expimageeditor`, `expworkflow`, `ezjscore`, `ezoe`) | **1,223** strings |
| Help: pages below `doc/eng-us/` (the generated example pages left out) | **7,444** pages, 6,243,904 words |
| Help: tables of the generated example pages (`.examples/`) | **5,152** entries, 150,124 words |
| Administration translations, complete of them | **156**, 156 |
| of them in daily use (administration, extensions and daily-use help ≥ 97 %) | **2** |
| Languages without an administration translation ([list](#languages-without-a-translation)), being translated on a branch | **41**, 0 |
| Waves to 100 % in every language | **39,076** |

### Where each language stands

Percent of the strings (administration, extensions) and of the words (help), rounded down. **Bold**: below 97 %. "Daily-use help" is the part for editors, users and administrators ([tiers](#the-help-in-tiers)).

| Language | Code | Speakers (millions) | Difficulty | Administration | Extensions | Daily-use help | All help | Waves left | Next wave |
|---|---|---:|:-:|---:|---:|---:|---:|---:|---|
| Afrikaans | `afr-ZA` | 17 | 2 | 100 | **46** | **0** | **0** | 252 | #730 `E` |
| Akan | `aka-GH` | 11 | 3 | 100 | **46** | **0** | **0** | 252 | #755 `E` |
| Albanian | `sqi-AL` | 8 | 2 | 100 | **46** | **0** | **0** | 252 | #754 `E` |
| Amharic | `amh-ET` | 60 | 4 | 100 | **46** | **0** | **0** | 252 | #714 `E` |
| Arabic | `ara-SA` | 400 | 4 | 100 | **46** | **0** | **0** | 252 | #2 `E` |
| Aramaic | `arc-IQ` | < 1 | 5 | 100 | **46** | **0** | **0** | 252 | #809 `E` |
| Armenian | `hye-AM` | 5 | 4 | 100 | **46** | **0** | **0** | 252 | #778 `E` |
| Assamese | `asm-IN` | 15 | 5 | 100 | **46** | **0** | **0** | 252 | #759 `E` |
| Asturian | `ast-ES` | < 1 | 3 | 100 | **46** | **0** | **0** | 252 | #807 `E` |
| Azerbaijani | `aze-AZ` | 10 | 3 | 100 | **46** | **0** | **0** | 252 | #757 `E` |
| Bambara | `bam-ML` | 14 | 3 | 100 | **46** | **0** | **0** | 252 | #746 `E` |
| Basque | `eus-ES` | < 1 | 3 | 100 | **46** | **0** | **0** | 252 | #800 `E` |
| Belarusian | `bel-BY` | 5 | 4 | 100 | **46** | **0** | **0** | 252 | #779 `E` |
| Bengali | `ben-BD` | 285 | 4 | 100 | **46** | **0** | **0** | 252 | #691 `E` |
| Bhojpuri | `bho-IN` | 52 | 5 | 100 | **46** | **0** | **0** | 252 | #721 `E` |
| Bodo | `brx-IN` | 2 | 5 | 100 | **46** | **0** | **0** | 252 | #798 `E` |
| Bosnian | `bos-BA` | 3 | 3 | 100 | **46** | **0** | **0** | 252 | #784 `E` |
| Breton | `bre-FR` | < 1 | 4 | 100 | **46** | **0** | **0** | 252 | #814 `E` |
| Bulgarian | `bul-BG` | 8 | 2 | 100 | **46** | **0** | **0** | 252 | #750 `E` |
| Burmese | `mya-MM` | 43 | 5 | 100 | **46** | **0** | **0** | 252 | #729 `E` |
| Catalan | `cat-ES` | 10 | 1 | 100 | **46** | **0** | **0** | 252 | #723 `E` |
| Cebuano | `ceb-PH` | 28 | 3 | 100 | **46** | **0** | **0** | 252 | #725 `E` |
| Central Kurdish (Sorani) | `ckb-IQ` | 7 | 5 | 100 | **46** | **0** | **0** | 252 | #776 `E` |
| Chechen | `che-RU` | 2 | 5 | 100 | **46** | **0** | **0** | 252 | #796 `E` |
| Chinese (Simplified) | `chi-CN` | 1,100 | 2 | 100 | **46** | **0** | **0** | 252 | #683 `E` |
| Chinese (Traditional) | `chi-TW` | 31 | 2 | 100 | **46** | **0** | **0** | 252 | #710 `E` |
| Croatian | `cro-HR` | 5 | 2 | 100 | **46** | **0** | **0** | 252 | #764 `E` |
| Czech | `cze-CZ` | 11 | 2 | 100 | **46** | **0** | **0** | 252 | #743 `E` |
| Danish | `dan-DK` | 6 | 1 | 100 | **46** | **0** | **0** | 252 | #741 `E` |
| Dari (Persian of Afghanistan) | `fas-AF` | 35 | 4 | 100 | **46** | **0** | **0** | 252 | #727 `E` |
| Dhivehi | `div-MV` | < 1 | 5 | 100 | **46** | **0** | **0** | 252 | #811 `E` |
| Dogri | `doi-IN` | 3 | 5 | 100 | **46** | **0** | **0** | 252 | #792 `E` |
| Dutch | `dut-NL` | 25 | 1 | 100 | **46** | **0** | **0** | 252 | #702 `E` |
| Dzongkha | `dzo-BT` | < 1 | 5 | 100 | **46** | **0** | **0** | 252 | #806 `E` |
| English (Australia) | `eng-AU` | 1,500 | 1 | 100 | 100 | 100 | 100 | 0 | source texts |
| English (United States) | `eng-US` | 1,500 | 1 | 100 | 100 | 100 | 100 | 0 | source texts |
| Esperanto | `epo-EO` | < 1 | 2 | 100 | **46** | **0** | **0** | 252 | #815 `E` |
| Estonian | `est-EE` | 1 | 3 | 100 | **46** | **0** | **0** | 252 | #795 `E` |
| Ewe | `ewe-GH` | 5 | 3 | 100 | **46** | **0** | **0** | 252 | #773 `E` |
| Faroese | `fao-FO` | < 1 | 4 | 100 | **46** | **0** | **0** | 252 | #818 `E` |
| Filipino | `fil-PH` | 83 | 2 | 100 | **46** | **0** | **0** | 252 | #696 `E` |
| Finnish | `fin-FI` | 6 | 2 | 100 | **46** | **0** | **0** | 252 | #761 `E` |
| French | `fre-FR` | 310 | 1 | 100 | **46** | **0** | **0** | 252 | #685 `E` |
| Fula | `ful-SN` | 37 | 4 | 100 | **46** | **0** | **0** | 252 | #726 `E` |
| Galician | `glg-ES` | 2 | 2 | 100 | **46** | **0** | **0** | 252 | #782 `E` |
| Ganda | `lug-UG` | 11 | 4 | 100 | **46** | **0** | **0** | 252 | #763 `E` |
| Georgian | `kat-GE` | 4 | 4 | 100 | **46** | **0** | **0** | 252 | #788 `E` |
| German | `ger-DE` | 135 | 2 | 100 | **89** | 100 | 99 | 7 | #1 `E` |
| Greek | `ell-GR` | 13 | 3 | 100 | **46** | **0** | **0** | 252 | #749 `E` |
| Greenlandic | `kal-GL` | < 1 | 4 | 100 | **46** | **0** | **0** | 252 | #819 `E` |
| Guarani | `grn-PY` | 7 | 4 | 100 | **37** | **0** | **0** | 252 | #774 `E` |
| Gujarati | `guj-IN` | 62 | 4 | 100 | **46** | **0** | **0** | 252 | #711 `E` |
| Hausa | `hau-NG` | 94 | 3 | 100 | **46** | **0** | **0** | 252 | #699 `E` |
| Hawaiian | `haw-US` | < 1 | 3 | 100 | **46** | **0** | **0** | 252 | #821 `E` |
| Hebrew | `heb-IL` | 9 | 4 | 100 | **46** | **0** | **0** | 252 | #766 `E` |
| Hindi | `hin-IN` | 610 | 4 | 100 | **46** | **0** | **0** | 252 | #688 `E` |
| Hulaulá (Jewish Neo-Aramaic) | `huy-IL` | < 1 | 5 | 100 | **46** | **0** | **0** | 252 | #825 `E` |
| Hungarian | `hun-HU` | 13 | 2 | 100 | **46** | **0** | **0** | 252 | #740 `E` |
| Icelandic | `isl-IS` | < 1 | 3 | 100 | **46** | **0** | **0** | 252 | #808 `E` |
| Igbo | `ibo-NG` | 31 | 3 | 100 | **46** | **0** | **0** | 252 | #722 `E` |
| Indonesian | `ind-ID` | 252 | 1 | 100 | **46** | **0** | **0** | 252 | #686 `E` |
| Irish | `gle-IE` | 2 | 4 | 100 | **46** | **0** | **0** | 252 | #793 `E` |
| isiXhosa | `xho-ZA` | 19 | 4 | 100 | **46** | **0** | **0** | 252 | #745 `E` |
| isiZulu | `zul-ZA` | 28 | 4 | 100 | **46** | **0** | **0** | 252 | #737 `E` |
| Italian | `ita-IT` | 68 | 1 | 100 | **46** | **0** | **0** | 252 | #692 `E` |
| Japanese | `jpn-JP` | 123 | 3 | 100 | **46** | **0** | **0** | 252 | #697 `E` |
| Javanese | `jav-ID` | 68 | 3 | 100 | **46** | **0** | **0** | 252 | #705 `E` |
| Kabyle | `kab-DZ` | 5 | 4 | 100 | **46** | **0** | **0** | 252 | #780 `E` |
| Kannada | `kan-IN` | 59 | 5 | 100 | **46** | **0** | **0** | 252 | #717 `E` |
| Kashmiri | `kas-IN` | 7 | 5 | 100 | **46** | **0** | **0** | 252 | #777 `E` |
| Kazakh | `kaz-KZ` | 16 | 4 | 100 | **46** | **0** | **0** | 252 | #751 `E` |
| Khmer | `khm-KH` | 18 | 4 | 100 | **46** | **0** | **0** | 252 | #747 `E` |
| Kikuyu | `kik-KE` | 8 | 4 | 100 | **46** | **0** | **0** | 252 | #769 `E` |
| Kinyarwanda | `kin-RW` | 15 | 4 | 100 | **46** | **0** | **0** | 252 | #752 `E` |
| Kirundi | `run-BI` | 12 | 4 | 100 | **46** | **0** | **0** | 252 | #760 `E` |
| Klingon | `tlh-QO` | < 1 | 4 | 100 | **46** | **0** | **0** | 252 | #828 `E` |
| Konkani | `kok-IN` | 2 | 5 | 100 | **46** | **0** | **0** | 252 | #794 `E` |
| Korean | `kor-KR` | 82 | 3 | 100 | **46** | **0** | **0** | 252 | #700 `E` |
| Korean (North Korea, Munhwaŏ) | `kor-KP` | 26 | 3 | 100 | **46** | **0** | **0** | 252 | #728 `E` |
| Kurdish (Kurmanji) | `kur-TR` | 16 | 3 | 100 | **46** | **0** | **0** | 252 | #8 `E` |
| Kyrgyz | `kir-KG` | 5 | 5 | 100 | **46** | **0** | **0** | 252 | #785 `E` |
| Lao | `lao-LA` | 30 | 5 | 100 | **46** | **0** | **0** | 252 | #742 `E` |
| Latin | `lat-VA` | < 1 | 4 | 100 | **46** | **0** | **0** | 252 | #826 `E` |
| Latvian | `lav-LV` | 2 | 3 | 100 | **46** | **0** | **0** | 252 | #791 `E` |
| Lingala | `lin-CD` | 40 | 4 | 100 | **46** | **0** | **0** | 252 | #724 `E` |
| Lithuanian | `lit-LT` | 3 | 3 | 100 | **46** | **0** | **0** | 252 | #786 `E` |
| Lower Sorbian | `dsb-DE` | < 1 | 4 | 100 | **46** | **0** | **0** | 252 | #824 `E` |
| Luxembourgish | `ltz-LU` | < 1 | 2 | 100 | **46** | **0** | **0** | 252 | #801 `E` |
| Macedonian | `mkd-MK` | 2 | 3 | 100 | **46** | **0** | **0** | 252 | #790 `E` |
| Maithili | `mai-IN` | 34 | 5 | 100 | **46** | **0** | **0** | 252 | #738 `E` |
| Malagasy | `mlg-MG` | 25 | 3 | 100 | **46** | **0** | **0** | 252 | #731 `E` |
| Malay | `msa-MY` | 60 | 1 | 100 | **46** | **0** | **0** | 252 | #693 `E` |
| Malayalam | `mal-IN` | 37 | 5 | 100 | **46** | **0** | **0** | 252 | #735 `E` |
| Maltese | `mlt-MT` | < 1 | 3 | 100 | **46** | **0** | **0** | 252 | #803 `E` |
| Manipuri | `mni-IN` | 2 | 5 | 100 | **46** | **0** | **0** | 252 | #797 `E` |
| Māori | `mri-NZ` | < 1 | 3 | 100 | **46** | **0** | **0** | 252 | #812 `E` |
| Marathi | `mar-IN` | 99 | 4 | 100 | **46** | **0** | **0** | 252 | #704 `E` |
| Mongolian | `mon-MN` | 6 | 5 | 100 | **46** | **0** | **0** | 252 | #783 `E` |
| Nepali | `nep-NP` | 32 | 4 | 100 | **46** | **0** | **0** | 252 | #732 `E` |
| Nigerian Pidgin | `pcm-NG` | 120 | 3 | 100 | **46** | **0** | **0** | 252 | #698 `E` |
| Northern Sami | `sme-NO` | < 1 | 4 | 100 | **46** | **0** | **0** | 252 | #820 `E` |
| Norwegian | `nor-NO` | 5 | 1 | 100 | **46** | **0** | **0** | 252 | #744 `E` |
| N’Ko | `nqo-GN` | – | 5 | 100 | **46** | **0** | **0** | 252 | #827 `E` |
| Occitan | `oci-FR` | < 1 | 3 | 100 | **46** | **0** | **0** | 252 | #805 `E` |
| Odia | `ori-IN` | 40 | 5 | 100 | **46** | **0** | **0** | 252 | #733 `E` |
| Oromo | `orm-ET` | 45 | 4 | 100 | **46** | **0** | **0** | 252 | #719 `E` |
| Pashto | `pus-AF` | 60 | 5 | 100 | **46** | **0** | **0** | 252 | #7 `E` |
| Persian | `fas-IR` | 83 | 4 | 100 | **46** | **0** | **0** | 252 | #6 `E` |
| Polish | `pol-PL` | 40 | 2 | 100 | **46** | **0** | **0** | 252 | #706 `E` |
| Portuguese (Brazil) | `por-BR` | 215 | 1 | 100 | **46** | **0** | **0** | 252 | #687 `E` |
| Portuguese (Portugal) | `por-PT` | 50 | 1 | 100 | **46** | **0** | **0** | 252 | #695 `E` |
| Punjabi | `pan-IN` | 48 | 4 | 100 | **46** | **0** | **0** | 252 | #716 `E` |
| Quechua | `que-PE` | 8 | 4 | 100 | **46** | **0** | **0** | 252 | #770 `E` |
| Romanian | `ron-RO` | 25 | 1 | 100 | **46** | **0** | **0** | 252 | #703 `E` |
| Romansh | `roh-CH` | < 1 | 3 | 100 | **46** | **0** | **0** | 252 | #817 `E` |
| Russian | `rus-RU` | 255 | 3 | 100 | **46** | **0** | **0** | 252 | #5 `E` |
| Sanskrit | `san-IN` | < 1 | 5 | 100 | **46** | **0** | **0** | 252 | #822 `E` |
| Santali | `sat-IN` | 8 | 5 | 100 | **46** | **0** | **0** | 252 | #775 `E` |
| Scottish Gaelic | `gla-GB` | < 1 | 4 | 100 | **46** | **0** | **0** | 252 | #816 `E` |
| Serbian (Cyrillic) | `srp-RS` | 10 | 4 | 100 | **46** | **0** | **0** | 252 | #765 `E` |
| Serbian (Latin) | `ser-SR` | 10 | 3 | 100 | **46** | **0** | **0** | 252 | #758 `E` |
| Shona | `sna-ZW` | 15 | 4 | 100 | **46** | **0** | **0** | 252 | #753 `E` |
| Sindhi | `snd-PK` | 34 | 5 | 100 | **46** | **0** | **0** | 252 | #739 `E` |
| Sinhala | `sin-LK` | 18 | 4 | 100 | **46** | **0** | **0** | 252 | #748 `E` |
| Slovak | `slk-SK` | 7 | 2 | 100 | **46** | **0** | **0** | 252 | #756 `E` |
| Slovenian | `slv-SI` | 3 | 3 | 100 | **46** | **0** | **0** | 252 | #789 `E` |
| Somali | `som-SO` | 24 | 3 | 100 | **46** | **0** | **0** | 252 | #734 `E` |
| Spanish (Mexico) | `esl-MX` | 130 | 1 | 100 | **46** | **0** | **0** | 252 | #689 `E` |
| Spanish (Spain) | `esl-ES` | 430 | 1 | 100 | **46** | **0** | **0** | 252 | #684 `E` |
| Standard Moroccan Tamazight | `zgh-MA` | 14 | 5 | 100 | **46** | **0** | **0** | 252 | #762 `E` |
| Sundanese | `sun-ID` | 32 | 3 | 100 | **46** | **0** | **0** | 252 | #720 `E` |
| Swahili | `swa-KE` | 80 | 3 | 100 | **46** | **0** | **0** | 252 | #701 `E` |
| Swedish | `swe-SE` | 13 | 1 | 100 | **46** | **0** | **0** | 252 | #715 `E` |
| Syriac | `syr-IQ` | < 1 | 5 | 100 | **46** | **0** | **0** | 252 | #810 `E` |
| Tajik | `tgk-TJ` | 9 | 4 | 100 | **46** | **0** | **0** | 252 | #767 `E` |
| Tamil | `tam-IN` | 87 | 5 | 100 | **46** | **0** | **0** | 252 | #709 `E` |
| Tatar | `tat-RU` | 5 | 5 | 100 | **46** | **0** | **0** | 252 | #787 `E` |
| Telugu | `tel-IN` | 96 | 5 | 100 | **46** | **0** | **0** | 252 | #707 `E` |
| Thai | `tha-TH` | 61 | 4 | 100 | **46** | **0** | **0** | 252 | #713 `E` |
| Tibetan | `bod-CN` | 6 | 5 | 100 | **46** | **0** | **0** | 252 | #781 `E` |
| Tigrinya | `tir-ET` | 10 | 5 | 100 | **46** | **0** | **0** | 252 | #771 `E` |
| Tongan | `ton-TO` | < 1 | 3 | 100 | **46** | **0** | **0** | 252 | #813 `E` |
| Turkish | `tur-TR` | 90 | 2 | 100 | **46** | **0** | **0** | 252 | #3 `E` |
| Turkmen | `tuk-TM` | 7 | 4 | 100 | **46** | **0** | **0** | 252 | #772 `E` |
| Ukrainian | `ukr-UA` | 39 | 3 | 100 | **46** | **0** | **0** | 252 | #4 `E` |
| Upper Sorbian | `hsb-DE` | < 1 | 4 | 100 | **46** | **0** | **0** | 252 | #823 `E` |
| Urdu | `urd-PK` | 232 | 4 | 100 | **46** | **0** | **0** | 252 | #694 `E` |
| Uyghur | `uig-CN` | 11 | 5 | 100 | **46** | **0** | **0** | 252 | #768 `E` |
| Uzbek | `uzb-UZ` | 35 | 3 | 100 | **46** | **0** | **0** | 252 | #718 `E` |
| Vietnamese | `vie-VN` | 86 | 1 | 100 | **46** | **0** | **0** | 252 | #690 `E` |
| Welsh | `cym-GB` | < 1 | 3 | 100 | **46** | **0** | **0** | 252 | #799 `E` |
| Western Frisian | `fry-NL` | < 1 | 3 | 100 | **46** | **0** | **0** | 252 | #804 `E` |
| Western Punjabi | `pnb-PK` | 90 | 5 | 100 | **46** | **0** | **0** | 252 | #708 `E` |
| Wolof | `wol-SN` | 22 | 3 | 100 | **46** | **0** | **0** | 252 | #736 `E` |
| Yiddish | `yid-US` | 1 | 5 | 100 | **46** | **0** | **0** | 252 | #802 `E` |
| Yoruba | `yor-NG` | 46 | 3 | 100 | **46** | **0** | **0** | 252 | #712 `E` |

### The help in tiers

| Tier | Sections | Pages | Words | Parts |
|---|---|---:|---:|---:|
| Daily use: editors, users, administrators’ how-tos | `help`, `help/manual`, `help/non-technical-people`, `guides`, `help/book-learning`, `help/book-building-a-site` | 440 | 586,781 | 22 |
| Product and audience guides | `install`, `features`, `competition`, `customtags`, `headless`, `help/adopters`, `help/advocates`, `help/business` and 31 more | 5,133 | 3,691,366 | 146 |
| Developer reference | `help/extension-development`, `help/template-language`, `help/template-operators`, `help/build-two-ways`, `help/php-developers`, `help/cms-developers`, `help/dxp-developers`, `help/software-engineers` and 12 more | 1,871 | 1,965,757 | 76 |
| Tables of the generated examples | `examples` | 5,152 entries | 150,124 | 6 |

<details><summary>The 250 parts of the help</summary>

| Part | Tier | Pages | Words | First … last page |
|---|---|---:|---:|---|
| `H-help-01` | daily | 13 | 49,722 | `help/README.md` … `help/develop-with-git.md` |
| `H-help-02` | daily | 13 | 15,111 | `help/editing-content.md` … `help/maintaining-help-topics.md` |
| `H-help-03` | daily | 13 | 15,992 | `help/managing-members.md` … `help/searching.md` |
| `H-help-04` | daily | 13 | 34,855 | `help/security-hardening.md` … `help/why-exponential-supports-php-7-4.md` |
| `H-help-manual-01` | daily | 44 | 18,047 | `help/manual/README.md` … `help/manual/how-do-i-let-a-translator-edit-one-language.md` |
| `H-help-manual-02` | daily | 44 | 18,763 | `help/manual/how-do-i-move-a-user-to-another-group.md` … `help/manual/why-does-search-not-find-an-item.md` |
| `H-help-non-technical-people` | daily | 48 | 28,376 | `help/non-technical-people/a-website-without-hosting-costs.md` … `help/non-technical-people/words/the-site-and-the-administration.md` |
| `H-guides-01` | daily | 16 | 40,312 | `guides/README.md` … `guides/cloudflare/edge-caching-without-varnish.md` |
| `H-guides-02` | daily | 16 | 37,854 | `guides/cloudflare/headless-and-edge.md` … `guides/deploying.md` |
| `H-guides-03` | daily | 16 | 23,229 | `guides/develop-in-public-publish-free.md` … `guides/haproxy/example-configurations.md` |
| `H-guides-04` | daily | 16 | 27,138 | `guides/haproxy/health-checks.md` … `guides/litespeed/runtimes.md` |
| `H-guides-05` | daily | 17 | 31,852 | `guides/litespeed/security.md` … `guides/migrations-tutorial.md` |
| `H-guides-06` | daily | 16 | 36,024 | `guides/migrations-yaml-steps.md` … `guides/platform-multi-kernel/caching-and-purge.md` |
| `H-guides-07` | daily | 16 | 15,473 | `guides/platform-multi-kernel/codeigniter.md` … `guides/platform-multi-kernel/troubleshooting.md` |
| `H-guides-08` | daily | 16 | 42,000 | `guides/platform-multi-kernel/wordpress.md` … `guides/smarty-templates-functions.md` |
| `H-guides-09` | daily | 17 | 28,435 | `guides/smarty-templates-migrating.md` … `guides/static-publishing-on-windows-and-clusters.md` |
| `H-guides-10` | daily | 16 | 25,008 | `guides/static-publishing-targets-and-credentials.md` … `guides/twig-templates-functions.md` |
| `H-guides-11` | daily | 16 | 20,346 | `guides/twig-templates-migrating.md` … `guides/upgrade-steps-for-extensions.md` |
| `H-guides-12` | daily | 16 | 29,277 | `guides/upgrading-with-the-console.md` … `guides/varnish/platform-and-dxp-notes.md` |
| `H-guides-13` | daily | 17 | 24,603 | `guides/varnish/purging-tags-urls-and-bans.md` … `guides/your-devices-and-sessions.md` |
| `H-help-book-learning` | daily | 31 | 18,901 | `help/book-learning/README.md` … `help/book-learning/workflows-and-triggers.md` |
| `H-help-book-building-a-site` | daily | 10 | 5,463 | `help/book-building-a-site/README.md` … `help/book-building-a-site/your-first-static-site-in-15-minutes.md` |
| `H-install-01` | guides | 7 | 39,423 | `install/01-introduction.md` … `install/07-console-install.md` |
| `H-install-02` | guides | 7 | 63,025 | `install/08-serving-the-site.md` … `install/14-migrating-from-4x.md` |
| `H-install-03` | guides | 7 | 40,009 | `install/15-migrating-from-5x-legacy.md` … `install/migration/checklist.md` |
| `H-install-04` | guides | 7 | 8,476 | `install/migration/coldfusion-apps.md` … `install/migration/exponential-platform-legacy.md` |
| `H-install-05` | guides | 7 | 8,158 | `install/migration/exponential-platform-nexus.md` … `install/migration/magento.md` |
| `H-install-06` | guides | 7 | 5,299 | `install/migration/older-releases.md` … `install/migration/wordpress.md` |
| `H-features-01` | guides | 18 | 33,073 | `features/4.7/cluster_events.md` … `features/6.0/admin4l.md` |
| `H-features-02` | guides | 18 | 33,577 | `features/6.0/adminneo-database-manager.md` … `features/6.0/columnar-databases.md` |
| `H-features-03` | guides | 18 | 34,867 | `features/6.0/content-checks.md` … `features/6.0/custom-tag-editors.md` |
| `H-features-04` | guides | 19 | 37,068 | `features/6.0/custom-tag-gallery.md` … `features/6.0/extension-list-and-downloads.md` |
| `H-features-05` | guides | 18 | 14,552 | `features/6.0/extension-loading-order.md` … `features/6.0/extensions/expimageeditor.md` |
| `H-features-06` | guides | 18 | 14,069 | `features/6.0/extensions/explayouts_ui.md` … `features/6.0/extensions/ezprestapi.md` |
| `H-features-07` | guides | 18 | 15,500 | `features/6.0/extensions/ezprestapiprovider.md` … `features/6.0/extensions/sevenx_dse.md` |
| `H-features-08` | guides | 19 | 53,821 | `features/6.0/extensions/sevenx_themes_admin_classic.md` … `features/6.0/icon-themes-in-extensions.md` |
| `H-features-09` | guides | 18 | 36,756 | `features/6.0/image-aliases-on-demand.md` … `features/6.0/maintenance-mode.md` |
| `H-features-10` | guides | 18 | 25,453 | `features/6.0/managed-by-deployment.md` … `features/6.0/online-editor-tinymce8.md` |
| `H-features-11` | guides | 18 | 23,278 | `features/6.0/oracle-database.md` … `features/6.0/platform-layouts-core-fork.md` |
| `H-features-12` | guides | 19 | 32,627 | `features/6.0/platform-nexus-starter.md` … `features/6.0/remote-services-expservices.md` |
| `H-features-13` | guides | 18 | 21,539 | `features/6.0/repair-from-the-browser.md` … `features/6.0/setup-files-and-config-php-commands.md` |
| `H-features-14` | guides | 18 | 29,066 | `features/6.0/setup-wizard-and-editor-siteaccess.md` … `features/6.0/template-override-ordering.md` |
| `H-features-15` | guides | 18 | 26,267 | `features/6.0/template-path-comments.md` … `features/6.0/velocity-control-panel.md` |
| `H-features-16` | guides | 19 | 21,481 | `features/6.0/velocity-discovery-federation-and-deploy.md` … `features/6.0/website-sidebar.md` |
| `H-competition` | guides | 4 | 13,376 | `competition/README.md` … `competition/proprietary-dxp-and-saas.md` |
| `H-customtags-01` | guides | 84 | 26,211 | `customtags/README.md` … `customtags/float_box.md` |
| `H-customtags-02` | guides | 85 | 21,091 | `customtags/footnote.md` … `customtags/ranked_list.md` |
| `H-customtags-03` | guides | 85 | 21,103 | `customtags/read_more.md` … `customtags/word_break.md` |
| `H-headless-01` | guides | 28 | 49,339 | `headless/README.md` … `headless/layouts.md` |
| `H-headless-02` | guides | 29 | 30,487 | `headless/links.md` … `headless/react/full-views.md` |
| `H-headless-03` | guides | 28 | 15,862 | `headless/react/glossary.md` … `headless/react/porting-overview.md` |
| `H-headless-04` | guides | 29 | 16,396 | `headless/react/porting-step-by-step.md` … `headless/react/session-pages.md` |
| `H-headless-05` | guides | 29 | 27,725 | `headless/react/several-web-nodes.md` … `headless/workflows.md` |
| `H-help-adopters` | guides | 47 | 17,007 | `help/adopters/adopters-checklists.md` … `help/adopters/what-adoption-means.md` |
| `H-help-advocates-01` | guides | 48 | 29,536 | `help/advocates/7x-and-the-foundation-for-advocates.md` … `help/advocates/proposing-a-contribution-sprint.md` |
| `H-help-advocates-02` | guides | 48 | 29,677 | `help/advocates/proposing-a-meetup.md` … `help/advocates/your-first-week-as-an-advocate.md` |
| `H-help-business-01` | guides | 6 | 15,686 | `help/business/brand-and-naming-rules.md` … `help/business/feature-highlights-for-customers.md` |
| `H-help-business-02` | guides | 6 | 15,336 | `help/business/growing-the-community.md` … `help/business/who-exponential-is-for.md` |
| `H-help-businesses-01` | guides | 27 | 26,727 | `help/businesses/associations/README.md` … `help/businesses/costs/worked-example-intranet.md` |
| `H-help-businesses-02` | guides | 27 | 26,081 | `help/businesses/costs/worked-example-nonprofit.md` … `help/businesses/libraries/catalog-planning.md` |
| `H-help-businesses-03` | guides | 27 | 26,353 | `help/businesses/libraries/catalog-search.md` … `help/businesses/mobile-and-headless/selling-through-networks-and-partners.md` |
| `H-help-businesses-04` | guides | 27 | 27,151 | `help/businesses/multilingual/README.md` … `help/businesses/newsletters/queue-delivery.md` |
| `H-help-businesses-05` | guides | 27 | 30,420 | `help/businesses/newsletters/sign-up-consent-and-graphql.md` … `help/businesses/reliability/reliability-scorecard.md` |
| `H-help-businesses-06` | guides | 27 | 28,158 | `help/businesses/reliability/restore-drills.md` … `help/businesses/stores/payment-gateways-for-businesses.md` |
| `H-help-businesses-07` | guides | 27 | 22,346 | `help/businesses/stores/paypal-payments.md` … `help/businesses/why-businesses-rely-on-exponential.md` |
| `H-help-community` | guides | 53 | 27,434 | `help/community/a-free-site-for-your-user-group.md` … `help/community/your-first-week-in-the-community.md` |
| `H-help-creators-01` | guides | 47 | 23,741 | `help/creators/app-creators/access-control-in-code.md` … `help/creators/app-creators/remote-services-expservices.md` |
| `H-help-creators-02` | guides | 47 | 26,355 | `help/creators/app-creators/rest-api.md` … `help/creators/website-creators/member-registration-and-areas.md` |
| `H-help-creators-03` | guides | 47 | 29,186 | `help/creators/website-creators/menus-and-navigation.md` … `help/creators/website-creators/your-first-site-step-by-step.md` |
| `H-help-customers-01` | guides | 37 | 25,803 | `help/customers/commerce/README.md` … `help/customers/day-to-day/analytics-and-what-to-measure.md` |
| `H-help-customers-02` | guides | 38 | 26,709 | `help/customers/day-to-day/approvals-and-review.md` … `help/customers/growth/rss-and-podcast-feeds.md` |
| `H-help-customers-03` | guides | 38 | 24,975 | `help/customers/growth/using-ai-drafts-responsibly.md` … `help/customers/partners-and-hosts/who-does-what.md` |
| `H-help-customers-04` | guides | 38 | 22,272 | `help/customers/partners-and-hosts/working-with-7x-and-the-project.md` … `help/customers/what-you-own.md` |
| `H-help-designers-01` | guides | 64 | 28,898 | `help/designers/README.md` … `help/designers/extensions/install-and-changelog-files.md` |
| `H-help-designers-02` | guides | 64 | 24,228 | `help/designers/extensions/installing-your-package-on-a-test-site.md` … `help/designers/sales/contracts-and-terms.md` |
| `H-help-designers-03` | guides | 64 | 25,417 | `help/designers/sales/custom-theme-services.md` … `help/designers/templates/if-and-conditions.md` |
| `H-help-designers-04` | guides | 64 | 27,116 | `help/designers/templates/include.md` … `help/designers/theme-design/color-contrast.md` |
| `H-help-designers-05` | guides | 65 | 39,286 | `help/designers/theme-design/csp-safe-design.md` … `help/designers/theme-design/what-a-design-is.md` |
| `H-help-e-commerce-01` | guides | 26 | 17,960 | `help/e-commerce/catalog/README.md` … `help/e-commerce/operations/analytics-for-stores.md` |
| `H-help-e-commerce-02` | guides | 27 | 18,330 | `help/e-commerce/operations/commerce-audit-trail.md` … `help/e-commerce/settings/workflow-ini-for-the-shop.md` |
| `H-help-ecosystem` | guides | 45 | 19,804 | `help/ecosystem/a-short-history-of-the-ecosystem.md` … `help/ecosystem/what-the-ecosystem-is.md` |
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
| `H-help-hosting-01` | guides | 24 | 25,939 | `help/hosting/basics/README.md` … `help/hosting/business/marketing-exponential-hosting.md` |
| `H-help-hosting-02` | guides | 24 | 23,376 | `help/hosting/business/partner-programs.md` … `help/hosting/models/managed-hosting.md` |
| `H-help-hosting-03` | guides | 24 | 32,347 | `help/hosting/models/platform-as-a-service.md` … `help/hosting/operations/storage-layout.md` |
| `H-help-hosting-04` | guides | 24 | 30,025 | `help/hosting/operations/system-card-for-hosts.md` … `help/hosting/performance/varnish-and-reverse-proxies.md` |
| `H-help-hosting-05` | guides | 24 | 22,770 | `help/hosting/performance/velocity-response-cache.md` … `help/hosting/security/demo-mode-for-hosts.md` |
| `H-help-hosting-06` | guides | 24 | 32,685 | `help/hosting/security/first-sign-in-and-default-passwords.md` … `help/hosting/static-publishing-and-your-hosting.md` |
| `H-help-individuals-01` | guides | 28 | 20,557 | `help/individuals/blogs/README.md` … `help/individuals/individuals-reading-path.md` |
| `H-help-individuals-02` | guides | 28 | 21,335 | `help/individuals/individuals-start-here.md` … `help/individuals/your-personal-site-for-free.md` |
| `H-help-leadership-01` | guides | 9 | 19,977 | `help/leadership/accessibility-security-and-compliance-checklists.md` … `help/leadership/planning-an-exponential-project.md` |
| `H-help-leadership-02` | guides | 9 | 20,263 | `help/leadership/project-managers-start-here.md` … `help/leadership/working-with-the-community.md` |
| `H-help-local-businesses-01` | guides | 28 | 18,013 | `help/local-businesses/a-fast-free-brochure-site-for-your-business.md` … `help/local-businesses/getting-started/working-with-a-local-partner-or-freelancer.md` |
| `H-help-local-businesses-02` | guides | 28 | 19,105 | `help/local-businesses/local-businesses-faq.md` … `help/local-businesses/templates/website-brief-for-a-local-business.md` |
| `H-help-migrations-01` | guides | 22 | 20,700 | `help/migrations/README.md` … `help/migrations/recipes/coming-from-sql-update-files.md` |
| `H-help-migrations-02` | guides | 23 | 21,913 | `help/migrations/recipes/create-or-change-a-content-class.md` … `help/migrations/when-a-migration-fails.md` |
| `H-help-non-profits-01` | guides | 28 | 19,186 | `help/non-profits/a-free-website-for-your-nonprofit.md` … `help/non-profits/non-profits-faq.md` |
| `H-help-non-profits-02` | guides | 28 | 19,746 | `help/non-profits/non-profits-glossary.md` … `help/non-profits/volunteers/volunteers-as-editors.md` |
| `H-help-partners-01` | guides | 37 | 15,758 | `help/partners/application-checklist.md` … `help/partners/partner-faq.md` |
| `H-help-partners-02` | guides | 38 | 17,508 | `help/partners/partner-glossary.md` … `help/partners/your-partner-page.md` |
| `H-help-podcasters-01` | guides | 24 | 17,308 | `help/podcasters/a-release-calendar.md` … `help/podcasters/podcaster-checklists.md` |
| `H-help-podcasters-02` | guides | 24 | 18,399 | `help/podcasters/podcaster-faq.md` … `help/podcasters/writing-show-notes.md` |
| `H-help-press-01` | guides | 38 | 28,052 | `help/press/7x-for-reporters.md` … `help/press/fact-checking-guide.md` |
| `H-help-press-02` | guides | 38 | 25,330 | `help/press/fact-sheet-for-journalists.md` … `help/press/reporter-faq.md` |
| `H-help-press-03` | guides | 38 | 24,072 | `help/press/requesting-an-interview.md` … `help/press/story-online-editor-tinymce-8.md` |
| `H-help-press-04` | guides | 38 | 25,371 | `help/press/story-open-source-and-licenses.md` … `help/press/writing-about-the-ez-publish-years.md` |
| `H-help-project` | guides | 12 | 16,272 | `help/project/README.md` … `help/project/roadmap.md` |
| `H-help-react` | guides | 72 | 18,749 | `help/react/README.md` … `help/react/write-the-site-settings-exp-react-config.md` |
| `H-help-request-shield` | guides | 11 | 13,585 | `help/request-shield/README.md` … `help/request-shield/under-velocity.md` |
| `H-help-resellers-01` | guides | 26 | 17,393 | `help/resellers/basics/choosing-a-partner-level.md` … `help/resellers/offers/demo-sites.md` |
| `H-help-resellers-02` | guides | 27 | 18,553 | `help/resellers/offers/e-commerce-offers.md` … `help/resellers/sales/sales-process.md` |
| `H-help-site-packages-01` | guides | 26 | 27,331 | `help/site-packages/README.md` … `help/site-packages/cjw-multisite/the-cjw-themes-jumper-extension.md` |
| `H-help-site-packages-02` | guides | 26 | 29,251 | `help/site-packages/cjw-multisite/the-demo-content-package.md` … `help/site-packages/requirements/the-requirements-checklist.md` |
| `H-help-site-packages-03` | guides | 26 | 26,810 | `help/site-packages/requirements/thumbnails-and-screenshots.md` … `help/site-packages/your-own/versioning-your-own-packages.md` |
| `H-help-sponsors` | guides | 11 | 5,290 | `help/sponsors/7x-the-first-sponsor.md` … `help/sponsors/what-sponsorship-funds.md` |
| `H-help-static-publishing` | guides | 25 | 13,270 | `help/static-publishing/README.md` … `help/static-publishing/who-may-publish-roles-and-policies.md` |
| `H-help-students-01` | guides | 28 | 21,896 | `help/students/asking-for-help-and-study-groups.md` … `help/students/project-05-a-multilingual-site.md` |
| `H-help-students-02` | guides | 28 | 22,761 | `help/students/project-06-search-that-finds-the-right-things.md` … `help/students/your-first-site-three-ways.md` |
| `H-help-supporters` | guides | 12 | 5,725 | `help/supporters/advocacy.md` … `help/supporters/ways-to-support-exponential.md` |
| `H-help-theme-designers-01` | guides | 22 | 18,799 | `help/theme-designers/building-a-portfolio-and-getting-work.md` … `help/theme-designers/designing-view-modes.md` |
| `H-help-theme-designers-02` | guides | 22 | 18,841 | `help/theme-designers/designing-with-real-content.md` … `help/theme-designers/your-first-day-as-a-theme-designer.md` |
| `H-help-trainers-01` | guides | 31 | 31,214 | `help/trainers/assessments/README.md` … `help/trainers/assessments/module-05-newsletter-and-migration/README.md` |
| `H-help-trainers-02` | guides | 32 | 32,172 | `help/trainers/assessments/module-05-newsletter-and-migration/migration-practical-task.md` … `help/trainers/developers/module-03-designs-overrides-and-debugging/the-design-chain.md` |
| `H-help-trainers-03` | guides | 31 | 29,233 | `help/trainers/developers/module-04-content-classes-and-datatypes/README.md` … `help/trainers/developers/module-09-the-console-and-persistent-objects/sql-safely-with-ezdb.md` |
| `H-help-trainers-04` | guides | 32 | 30,150 | `help/trainers/developers/module-09-the-console-and-persistent-objects/the-console.md` … `help/trainers/editors-101/module-04-the-online-editor/README.md` |
| `H-help-trainers-05` | guides | 32 | 29,014 | `help/trainers/editors-101/module-04-the-online-editor/embeds-tables-and-choosing-the-editor.md` … `help/trainers/editors-201/module-03-organizing-content/README.md` |
| `H-help-trainers-06` | guides | 31 | 26,155 | `help/trainers/editors-201/module-03-organizing-content/large-operations-and-the-trash.md` … `help/trainers/exponential-intelligence/module-02-the-intelligence-tab/keeping-sending-and-discarding-drafts.md` |
| `H-help-trainers-07` | guides | 32 | 29,476 | `help/trainers/exponential-intelligence/module-03-the-edit-form/README.md` … `help/trainers/hosting-operations/module-03-databases/README.md` |
| `H-help-trainers-08` | guides | 31 | 30,410 | `help/trainers/hosting-operations/module-03-databases/choosing-a-database.md` … `help/trainers/layouts/module-01-introducing-layouts/the-five-ideas.md` |
| `H-help-trainers-09` | guides | 32 | 26,649 | `help/trainers/layouts/module-02-layouts-and-layout-types/README.md` … `help/trainers/migration/module-01-planning-a-migration/phases-and-the-checklist.md` |
| `H-help-trainers-10` | guides | 32 | 32,676 | `help/trainers/migration/module-01-planning-a-migration/rehearsal-cut-over-and-rollback.md` … `help/trainers/multisite-and-packages/module-01-siteaccesses-for-several-sites/a-siteaccess-per-language.md` |
| `H-help-trainers-11` | guides | 31 | 35,773 | `help/trainers/multisite-and-packages/module-01-siteaccesses-for-several-sites/adding-a-second-site.md` … `help/trainers/newsletter/README.md` |
| `H-help-trainers-12` | guides | 32 | 31,609 | `help/trainers/newsletter/module-01-getting-started/README.md` … `help/trainers/search/module-01-how-search-works/where-people-search.md` |
| `H-help-trainers-13` | guides | 31 | 30,751 | `help/trainers/search/module-02-indexing/README.md` … `help/trainers/site-administrators/module-02-users-and-groups/passwords-resets-and-lockouts.md` |
| `H-help-trainers-14` | guides | 32 | 32,767 | `help/trainers/site-administrators/module-02-users-and-groups/unactivated-users-and-account-checks.md` … `help/trainers/site-administrators/module-08-security/README.md` |
| `H-help-trainers-15` | guides | 32 | 35,241 | `help/trainers/site-administrators/module-08-security/content-security-policy.md` … `help/trainers/theme-designers/module-03-stylesheets-and-scripts/listing-files-in-design-ini.md` |
| `H-help-trainers-16` | guides | 31 | 30,780 | `help/trainers/theme-designers/module-03-stylesheets-and-scripts/ready-for-a-content-security-policy.md` … `help/trainers/train-the-trainer/module-01-preparing-to-teach/the-help-center-as-your-textbook.md` |
| `H-help-trainers-17` | guides | 32 | 22,473 | `help/trainers/train-the-trainer/module-01-preparing-to-teach/your-material-and-the-gfdl.md` … `help/trainers/train-the-trainer/module-06-assessment-and-follow-up/certificates-of-attendance.md` |
| `H-help-trainers-18` | guides | 32 | 19,671 | `help/trainers/train-the-trainer/module-06-assessment-and-follow-up/checking-understanding-during-class.md` … `help/trainers/workshops/module-05-capstone-projects/multilingual-event-site.md` |
| `H-help-user-management-from-the-console` | guides | 20 | 7,857 | `help/user-management-from-the-console/README.md` … `help/user-management-from-the-console/when-a-command-fails.md` |
| `H-reference-01` | guides | 94 | 31,629 | `reference/custom-tag-definition.md` … `reference/custom-tags/commerce/food_business_operator.md` |
| `H-reference-02` | guides | 94 | 21,963 | `reference/custom-tags/commerce/forward_to_friend.md` … `reference/custom-tags/commerce/roi_calculator.md` |
| `H-reference-03` | guides | 95 | 25,942 | `reference/custom-tags/commerce/room_type_card.md` … `reference/custom-tags/data/cast_list.md` |
| `H-reference-04` | guides | 94 | 13,243 | `reference/custom-tags/data/celestial_body.md` … `reference/custom-tags/data/key_figures.md` |
| `H-reference-05` | guides | 94 | 13,486 | `reference/custom-tags/data/key_result.md` … `reference/custom-tags/data/swot_analysis.md` |
| `H-reference-06` | guides | 95 | 21,741 | `reference/custom-tags/data/syllabus.md` … `reference/custom-tags/media/flipbook.md` |
| `H-reference-07` | guides | 94 | 30,493 | `reference/custom-tags/media/font_specimen.md` … `reference/custom-tags/media/podcast_series.md` |
| `H-reference-08` | guides | 95 | 27,436 | `reference/custom-tags/media/podcast_subscribe.md` … `reference/template-check-rules.md` |
| `H-root-01` | guides | 5 | 20,412 | `COMMUNITY.md` … `EXPONENTIAL_WORLD.md` |
| `H-root-02` | guides | 5 | 21,270 | `EXTENDING.md` … `INTEGRATING.md` |
| `H-root-03` | guides | 5 | 18,328 | `INTRODUCING.md` … `UNINSTALL.md` |
| `H-root-04` | guides | 6 | 41,270 | `UPDATE.md` … `translation-drafts.md` |
| `H-help-extension-development-01` | reference | 43 | 36,609 | `help/extension-development/README.md` … `help/extension-development/part-2-builder/the-exp-ini-command.md` |
| `H-help-extension-development-02` | reference | 43 | 25,923 | `help/extension-development/part-2-builder/view-modes-for-builders.md` … `help/extension-development/part-3-extension-developer/tutorials/by-hand-custom-tag.md` |
| `H-help-extension-development-03` | reference | 43 | 28,812 | `help/extension-development/part-3-extension-developer/tutorials/by-hand-datatype.md` … `help/extension-development/part-4-upgrading/old-jquery-to-jquery-4.md` |
| `H-help-extension-development-04` | reference | 43 | 30,286 | `help/extension-development/part-4-upgrading/php-8-1-to-8-5-deprecations.md` … `help/extension-development/part-7-releasing/github-releases-and-release-notes.md` |
| `H-help-extension-development-05` | reference | 44 | 24,787 | `help/extension-development/part-7-releasing/packages-ezpkg.md` … `help/extension-development/reading-paths.md` |
| `H-help-template-language-01` | reference | 16 | 18,348 | `help/template-language/README.md` … `help/template-language/moving-from-tpl-to-twig.md` |
| `H-help-template-language-02` | reference | 17 | 17,554 | `help/template-language/namespaces.md` … `help/template-language/what-the-template-language-is.md` |
| `H-help-template-operators-01` | reference | 24 | 24,150 | `help/template-operators/README.md` … `help/template-operators/menu-and-tree-operators.md` |
| `H-help-template-operators-02` | reference | 24 | 30,407 | `help/template-operators/newsletter-operators.md` … `help/template-operators/url-operators.md` |
| `H-help-build-two-ways-01` | reference | 83 | 27,828 | `help/build-two-ways/README.md` … `help/build-two-ways/examples/maintain/add-a-recipe-to-the-index.md` |
| `H-help-build-two-ways-02` | reference | 83 | 20,834 | `help/build-two-ways/examples/maintain/adjust-spacing.md` … `help/build-two-ways/examples/plan/inventory-from-the-console.md` |
| `H-help-build-two-ways-03` | reference | 84 | 30,664 | `help/build-two-ways/examples/plan/inventory-page-types.md` … `help/build-two-ways/your-own-design-extension.md` |
| `H-help-php-developers-01` | reference | 28 | 23,845 | `help/php-developers/a-php-development-checkout.md` … `help/php-developers/php-developer-faq.md` |
| `H-help-php-developers-02` | reference | 28 | 21,671 | `help/php-developers/php-developer-reading-path.md` … `help/php-developers/writing-migrations-in-php.md` |
| `H-help-cms-developers-01` | reference | 25 | 24,087 | `help/cms-developers/accessibility.md` … `help/cms-developers/headless-delivery.md` |
| `H-help-cms-developers-02` | reference | 26 | 23,364 | `help/cms-developers/images-and-image-aliases.md` … `help/cms-developers/workflows-and-triggers.md` |
| `H-help-dxp-developers-01` | reference | 36 | 22,028 | `help/dxp-developers/7x-synergy-in-your-project.md` … `help/dxp-developers/jwt-authentication.md` |
| `H-help-dxp-developers-02` | reference | 36 | 27,062 | `help/dxp-developers/layouts-core-in-dxp.md` … `help/dxp-developers/what-the-dxp-ships-and-what-it-does-not.md` |
| `H-help-software-engineers-01` | reference | 26 | 19,512 | `help/software-engineers/api-design-rest-ezjscore-headless.md` … `help/software-engineers/http-security-csp-and-proxies.md` |
| `H-help-software-engineers-02` | reference | 26 | 21,772 | `help/software-engineers/i18n-and-right-to-left.md` … `help/software-engineers/writing-portable-sql.md` |
| `H-help-web-framework-developers-01` | reference | 27 | 18,673 | `help/web-framework-developers/authentication-and-sessions.md` … `help/web-framework-developers/migrations-and-dba-schema-files.md` |
| `H-help-web-framework-developers-02` | reference | 28 | 19,518 | `help/web-framework-developers/mixing-exponential-and-a-framework.md` … `help/web-framework-developers/your-first-module-step-by-step.md` |
| `H-help-mobile-app-developers-01` | reference | 27 | 15,978 | `help/mobile-app-developers/auth/README.md` … `help/mobile-app-developers/media-and-images/images-in-rest-answers.md` |
| `H-help-mobile-app-developers-02` | reference | 28 | 18,421 | `help/mobile-app-developers/mobile-app-developers-faq.md` … `help/mobile-app-developers/which-api-for-your-app.md` |
| `H-help-database-administrators-01` | reference | 24 | 21,431 | `help/database-administrators/applying-the-6-0-15-database-update.md` … `help/database-administrators/mysql-read-replicas.md` |
| `H-help-database-administrators-02` | reference | 25 | 22,727 | `help/database-administrators/oracle-connections-and-tuning.md` … `help/database-administrators/upgrades-and-sql-update-files.md` |
| `H-help-ai-agents-01` | reference | 24 | 16,482 | `help/ai-agents/agentic-workflows/README.md` … `help/ai-agents/expai/chains-and-queued-work.md` |
| `H-help-ai-agents-02` | reference | 24 | 18,527 | `help/ai-agents/expai/configuring-a-provider.md` … `help/ai-agents/which-path-fits-your-task.md` |
| `H-help-bundlers-01` | reference | 27 | 19,612 | `help/bundlers/adding-and-removing-extensions.md` … `help/bundlers/hosting-panel-installers.md` |
| `H-help-bundlers-02` | reference | 28 | 20,810 | `help/bundlers/integrity-checks.md` … `help/bundlers/your-own-package-server.md` |
| `H-help-integrators-01` | reference | 28 | 22,024 | `help/integrators/ai-job-queue-and-mcp.md` … `help/integrators/interface-specification-template.md` |
| `H-help-integrators-02` | reference | 29 | 24,598 | `help/integrators/login-handlers-ldap-and-textfile.md` … `help/integrators/writing-an-import-script.md` |
| `H-help-sqli-import` | reference | 6 | 6,974 | `help/sqli-import/README.md` … `help/sqli-import/upgrading-from-1x.md` |
| `H-specifications-01` | reference | 14 | 19,332 | `specifications/6.0/README.md` … `specifications/6.0/help-content-package.md` |
| `H-specifications-02` | reference | 15 | 26,193 | `specifications/6.0/help-standards.md` … `specifications/6.0/platform-package-map.md` |
| `H-specifications-03` | reference | 15 | 25,270 | `specifications/6.0/platform-sqlite-installer.md` … `specifications/6.0/xrowextract.md` |
| `H-standards-01` | reference | 18 | 35,051 | `standards/README.md` … `standards/patterns/area-extension-bcgooglesitemaps.md` |
| `H-standards-02` | reference | 18 | 21,769 | `standards/patterns/area-extension-bcwebsitestatistics.md` … `standards/patterns/area-extension-explayouts-content-browser.md` |
| `H-standards-03` | reference | 19 | 15,551 | `standards/patterns/area-extension-explayouts-core.md` … `standards/patterns/area-extension-ezautosave.md` |
| `H-standards-04` | reference | 18 | 10,141 | `standards/patterns/area-extension-ezdemo.md` … `standards/patterns/area-extension-ezprestapiprovider.md` |
| `H-standards-05` | reference | 19 | 10,278 | `standards/patterns/area-extension-ezssp.md` … `standards/patterns/area-extension-sevenx-themes-super.md` |
| `H-standards-06` | reference | 18 | 21,979 | `standards/patterns/area-extension-sqliimport.md` … `standards/patterns/area-kernel-classes-datatable.md` |
| `H-standards-07` | reference | 19 | 10,021 | `standards/patterns/area-kernel-classes-datatypes.md` … `standards/patterns/area-kernel-classes-secrets.md` |
| `H-standards-08` | reference | 18 | 23,028 | `standards/patterns/area-kernel-classes-shopaccounthandlers.md` … `standards/patterns/area-kernel-private-classes-httpcache.md` |
| `H-standards-09` | reference | 19 | 21,656 | `standards/patterns/area-kernel-private-classes-requestrules.md` … `standards/patterns/area-lib-eztemplate.md` |
| `H-standards-10` | reference | 18 | 90,563 | `standards/patterns/area-lib-ezutils.md` … `standards/patterns/module-view.md` |
| `H-standards-11` | reference | 19 | 58,533 | `standards/patterns/observer.md` … `standards/web-platform.md` |
| `H-bc-01` | reference | 11 | 43,763 | `bc/5.90/README.md` … `bc/6.0/admin4-styling.md` |
| `H-bc-02` | reference | 11 | 65,582 | `bc/6.0/admin4l.md` … `bc/6.0/bookmarks-of-system-pages.md` |
| `H-bc-03` | reference | 11 | 21,347 | `bc/6.0/cache-console.md` … `bc/6.0/content-object-fallback-locale.md` |
| `H-bc-04` | reference | 11 | 26,240 | `bc/6.0/content-removal-checks.md` … `bc/6.0/expinfo-operator.md` |
| `H-bc-05` | reference | 12 | 25,000 | `bc/6.0/exponentialsdk-and-exponential-cron.md` … `bc/6.0/help-content-dita-ebooks-reviews.md` |
| `H-bc-06` | reference | 11 | 22,895 | `bc/6.0/help-content-workflow-feedback.md` … `bc/6.0/kickstartercli.md` |
| `H-bc-07` | reference | 11 | 10,152 | `bc/6.0/legacy-fork-fixes.md` … `bc/6.0/love/PHP8-REVIEW.md` |
| `H-bc-08` | reference | 11 | 20,274 | `bc/6.0/love/README.md` … `bc/6.0/multi-node-edit.md` |
| `H-bc-09` | reference | 11 | 12,276 | `bc/6.0/node-list-distinct.md` … `bc/6.0/passkeys-and-verify-its-you.md` |
| `H-bc-10` | reference | 12 | 19,574 | `bc/6.0/password-change-at-next-sign-in.md` … `bc/6.0/preload.md` |
| `H-bc-11` | reference | 11 | 54,024 | `bc/6.0/rad-extension-points.md` … `bc/6.0/search-links-with-view-parameters.md` |
| `H-bc-12` | reference | 11 | 17,452 | `bc/6.0/setup-wizard-on-installed-site.md` … `bc/6.0/static-publishing.md` |
| `H-bc-13` | reference | 11 | 28,857 | `bc/6.0/subitems-table-options.md` … `bc/6.0/velocity-engine-upgrade-notes.md` |
| `H-bc-14` | reference | 12 | 25,436 | `bc/6.0/velocity-engines.md` … `bc/6.0/yui-removal.md` |
| `H-history-01` | reference | 23 | 9,704 | `history/2023/2023-12.md` … `history/2025/2025-09.md` |
| `H-history-02` | reference | 24 | 42,503 | `history/2025/2025-10.md` … `history/ecosystem/adminneo.md` |
| `H-history-03` | reference | 24 | 20,859 | `history/ecosystem/cjw-exponential-platform-nexus.md` … `history/ecosystem/ezplatform-query-fieldtype.md` |
| `H-history-04` | reference | 24 | 11,149 | `history/ecosystem/ezplatform-richtext.md` … `history/ecosystem/months/2021-10.md` |
| `H-history-05` | reference | 24 | 9,108 | `history/ecosystem/months/2021-11.md` … `history/ecosystem/months/2024-10.md` |
| `H-history-06` | reference | 24 | 19,259 | `history/ecosystem/months/2024-11.md` … `history/ecosystem/oss-skeleton.md` |
| `H-history-07` | reference | 24 | 20,846 | `history/ecosystem/oss.md` … `history/extensions/ezjscore.md` |
| `H-history-08` | reference | 24 | 18,075 | `history/extensions/ezmbpaex.md` … `history/extensions/months/2024-08.md` |
| `H-history-09` | reference | 24 | 24,372 | `history/extensions/months/2024-09.md` … `history/extensions/sevenx_valkey_cache.md` |
| `H-history-10` | reference | 24 | 73,419 | `history/extensions/swark.md` … `history/ledger/exp_enhanced_link.md` |
| `H-history-11` | reference | 24 | 79,951 | `history/ledger/explayouts_ui.md` … `history/ledger/ezoe.md` |
| `H-history-12` | reference | 24 | 7,378 | `history/ledger/ezpaypal.md` … `history/ledger/eztags.md` |
| `H-history-13` | reference | 24 | 33,737 | `history/ledger/ezupdate.md` … `history/ledger/recaptcha.md` |
| `H-history-14` | reference | 24 | 40,503 | `history/ledger/sevenx-recipes.md` … `history/velocity/installers-and-packages.md` |
| `H-examples` | reference | 29 | 27,339 | `examples/README.md` … `examples/web-servers/velocity.md` |
| `X01` | tables | 1,142 entries | 26,417 | `descriptions/01-command-accesscheck.json` … `descriptions/05-ini-settings-content-ini.json` |
| `X02` | tables | 598 entries | 27,047 | `descriptions/06-ini-settings-debugbar-ini.json` … `descriptions/08-ini-settings-package-ini.json` |
| `X03` | tables | 438 entries | 19,034 | `descriptions/09-ini-settings-site-ini.json` … `descriptions/10-ini-settings-site-ini-runnablesettings-listeners.json` |
| `X04` | tables | 931 entries | 29,928 | `descriptions/11-ini-settings-syscard-ini.json` … `descriptions/23-migration-admin-2026-11-01.json` |
| `X05` | tables | 999 entries | 23,763 | `descriptions/23-migration-yaml-engine-2026-11-01.json` … `descriptions/57-user-removal-leftovers-2026-12-06.json` |
| `X06` | tables | 1,044 entries | 23,935 | `descriptions/58-docs-catchup-2026-12-15.json` … `strings.json` |

</details>

<details><summary>The 12 parts of the administration catalogue</summary>

| Part | Strings | Words | Contexts (first … last) |
|---|---:|---:|---|
| `A01` | 1,969 | 12,377 | `contentstructuremenu/show_content_structure` … `design/admin/dashboard/wishlist` |
| `A02` | 1,988 | 11,969 | `design/admin/error/kernel` … `design/admin/pdf/edit` |
| `A03` | 1,948 | 12,917 | `design/admin/pdf/list` … `design/admin/setup/extensions` |
| `A04` | 1,983 | 20,981 | `design/admin/setup/info` … `design/admin/setup/rad/override` |
| `A05` | 1,998 | 14,899 | `design/admin/setup/rad/settings` … `design/admin/visual/templateview` |
| `A06` | 1,998 | 9,072 | `design/admin/visual/toolbar` … `design/standard/section` |
| `A07` | 1,937 | 13,770 | `design/standard/setup` … `kernel/collaboration` |
| `A08` | 1,856 | 13,346 | `kernel/content` … `kernel/contentfinder` |
| `A09` | 1,953 | 10,385 | `design/admin/audit` … `design/admin/mailpreferences` |
| `A10` | 1,953 | 13,339 | `design/standard/mailpreferences` … `kernel/user/security/mail` |
| `A11` | 1,957 | 12,428 | `design/admin/graphql` … `kernel/encryption` |
| `A12` | 295 | 1,467 | `design/admin/encryption` … `kernel/customtag` |

</details>

### Languages without a translation

The languages of the shipped locales that the administration shows in English, the ones being translated on a branch, and languages of five million speakers or more that have no locale yet (the code is a proposal). Sorted by speakers per point of difficulty.

| Language | Code | Speakers (millions) | Script | Direction | Difficulty | State |
|---|---|---:|---|---|:-:|---|
| Haitian Creole | `hat-HT` | 13 | Latn | LTR | 2 | new locale, wave #170 |
| Saraiki | `skr-PK` | 26 | Arab | RTL | 5 | new locale, wave #183 |
| Tswana | `tsn-ZA` | 14 | Latn | LTR | 3 | new locale, wave #196 |
| Dyula | `dyu-CI` | 12 | Latn | LTR | 3 | new locale, wave #209 |
| Chichewa | `nya-MW` | 15 | Latn | LTR | 4 | new locale, wave #222 |
| Northern Sotho | `nso-ZA` | 14 | Latn | LTR | 4 | new locale, wave #235 |
| Sesotho | `sot-ZA` | 14 | Latn | LTR | 4 | new locale, wave #248 |
| Mooré | `mos-BF` | 10 | Latn | LTR | 3 | new locale, wave #261 |
| South Azerbaijani | `azb-IR` | 15 | Arab | RTL | 5 | new locale, wave #274 |
| Kanuri | `kau-NG` | 10 | Latn | LTR | 4 | new locale, wave #287 |
| Makhuwa | `vmw-MZ` | 9 | Latn | LTR | 4 | new locale, wave #300 |
| Kongo | `kon-CD` | 7 | Latn | LTR | 4 | new locale, wave #313 |
| Luhya | `luy-KE` | 7 | Latn | LTR | 4 | new locale, wave #326 |
| Tsonga | `tso-ZA` | 7 | Latn | LTR | 4 | new locale, wave #339 |
| Umbundu | `umb-AO` | 7 | Latn | LTR | 4 | new locale, wave #352 |
| Dholuo | `luo-KE` | 5 | Latn | LTR | 3 | new locale, wave #365 |
| Sango | `sag-CF` | 5 | Latn | LTR | 3 | new locale, wave #378 |
| Balochi | `bal-PK` | 8 | Arab | RTL | 5 | new locale, wave #391 |
| Kalenjin | `kln-KE` | 6 | Latn | LTR | 4 | new locale, wave #404 |
| Luba-Kasai | `lua-CD` | 6 | Latn | LTR | 4 | new locale, wave #417 |
| Sukuma | `suk-TZ` | 5 | Latn | LTR | 4 | new locale, wave #430 |
| ale-US | `ale-US` | – | Latn | LTR | 3 | wave #443 |
| arn-CL | `arn-CL` | – | Latn | LTR | 3 | wave #455 |
| aym-BO | `aym-BO` | – | Latn | LTR | 3 | wave #467 |
| chr-US | `chr-US` | – | Latn | LTR | 3 | wave #479 |
| cre-CA | `cre-CA` | – | Latn | LTR | 3 | wave #491 |
| ems-US | `ems-US` | – | Latn | LTR | 3 | wave #503 |
| esu-US | `esu-US` | – | Latn | LTR | 3 | wave #515 |
| gwi-US | `gwi-US` | – | Latn | LTR | 3 | wave #527 |
| hai-US | `hai-US` | – | Latn | LTR | 3 | wave #539 |
| iku-CA | `iku-CA` | – | Latn | LTR | 3 | wave #551 |
| ipk-US | `ipk-US` | – | Latn | LTR | 3 | wave #563 |
| lkt-US | `lkt-US` | – | Latn | LTR | 3 | wave #575 |
| moh-CA | `moh-CA` | – | Latn | LTR | 3 | wave #587 |
| nah-MX | `nah-MX` | – | Latn | LTR | 3 | wave #599 |
| nav-US | `nav-US` | – | Latn | LTR | 3 | wave #611 |
| oji-CA | `oji-CA` | – | Latn | LTR | 3 | wave #623 |
| quc-GT | `quc-GT` | – | Latn | LTR | 3 | wave #635 |
| tli-US | `tli-US` | – | Latn | LTR | 3 | wave #647 |
| tsi-US | `tsi-US` | – | Latn | LTR | 3 | wave #659 |
| yua-MX | `yua-MX` | – | Latn | LTR | 3 | wave #671 |

### The queue: the first 60 waves

| Phase | Waves |
|---|---:|
| 1. Catalogues of the priority group | 8 |
| 2. German: daily-use help | 0 |
| 3. Daily-use help of the priority group | 161 |
| 4. New translations | 513 |
| 5. Extensions of the other languages | 146 |
| 6. Daily-use help of the other languages | 3,358 |
| 7. Rest of the help of the priority group | 1,602 |
| 8. Rest of the help of the other languages | 33,288 |

| # | Wave | Language | Work set | Size (left) | Difficulty | Prerequisites |
|---:|---|---|---|---|:-:|---|
| 1 | `ger-DE/E` | German | Shipped extensions | 135 of 1,223 strings | 2 | `GUIDE.md` |
| 2 | `ara-SA/E` | Arabic | Shipped extensions | 661 of 1,223 strings | 4 | `GUIDE.md`, RTL |
| 3 | `tur-TR/E` | Turkish | Shipped extensions | 661 of 1,223 strings | 2 | `GUIDE.md` |
| 4 | `ukr-UA/E` | Ukrainian | Shipped extensions | 661 of 1,223 strings | 3 | `GUIDE.md` |
| 5 | `rus-RU/E` | Russian | Shipped extensions | 661 of 1,223 strings | 3 | `GUIDE.md` |
| 6 | `fas-IR/E` | Persian | Shipped extensions | 661 of 1,223 strings | 4 | `GUIDE.md`, RTL |
| 7 | `pus-AF/E` | Pashto | Shipped extensions | 661 of 1,223 strings | 5 | `GUIDE.md`, RTL |
| 8 | `kur-TR/E` | Kurdish (Kurmanji) | Shipped extensions | 661 of 1,223 strings | 3 | `GUIDE.md` |
| 9 | `ara-SA/S` | Arabic | Set up the help | small | 4 | `GUIDE.md`, RTL, PDF font Arab |
| 10 | `tur-TR/S` | Turkish | Set up the help | small | 2 | `GUIDE.md` |
| 11 | `ukr-UA/S` | Ukrainian | Set up the help | small | 3 | `GUIDE.md` |
| 12 | `rus-RU/S` | Russian | Set up the help | small | 3 | `GUIDE.md` |
| 13 | `fas-IR/S` | Persian | Set up the help | small | 4 | `GUIDE.md`, RTL, PDF font Arab |
| 14 | `pus-AF/S` | Pashto | Set up the help | small | 5 | `GUIDE.md`, RTL, PDF font Arab |
| 15 | `kur-TR/S` | Kurdish (Kurmanji) | Set up the help | small | 3 | `GUIDE.md` |
| 16 | `ara-SA/H-help-01` | Arabic | Help `H-help-01` | 13 pages, 49,722 words | 4 | `GUIDE.md`, RTL, PDF font Arab, waves `S` and administration |
| 17 | `tur-TR/H-help-01` | Turkish | Help `H-help-01` | 13 pages, 49,722 words | 2 | `GUIDE.md`, waves `S` and administration |
| 18 | `ukr-UA/H-help-01` | Ukrainian | Help `H-help-01` | 13 pages, 49,722 words | 3 | `GUIDE.md`, waves `S` and administration |
| 19 | `rus-RU/H-help-01` | Russian | Help `H-help-01` | 13 pages, 49,722 words | 3 | `GUIDE.md`, waves `S` and administration |
| 20 | `fas-IR/H-help-01` | Persian | Help `H-help-01` | 13 pages, 49,722 words | 4 | `GUIDE.md`, RTL, PDF font Arab, waves `S` and administration |
| 21 | `pus-AF/H-help-01` | Pashto | Help `H-help-01` | 13 pages, 49,722 words | 5 | `GUIDE.md`, RTL, PDF font Arab, waves `S` and administration |
| 22 | `kur-TR/H-help-01` | Kurdish (Kurmanji) | Help `H-help-01` | 13 pages, 49,722 words | 3 | `GUIDE.md`, waves `S` and administration |
| 23 | `ara-SA/H-help-02` | Arabic | Help `H-help-02` | 13 pages, 15,111 words | 4 | `GUIDE.md`, RTL, PDF font Arab, waves `S` and administration |
| 24 | `tur-TR/H-help-02` | Turkish | Help `H-help-02` | 13 pages, 15,111 words | 2 | `GUIDE.md`, waves `S` and administration |
| 25 | `ukr-UA/H-help-02` | Ukrainian | Help `H-help-02` | 13 pages, 15,111 words | 3 | `GUIDE.md`, waves `S` and administration |
| 26 | `rus-RU/H-help-02` | Russian | Help `H-help-02` | 13 pages, 15,111 words | 3 | `GUIDE.md`, waves `S` and administration |
| 27 | `fas-IR/H-help-02` | Persian | Help `H-help-02` | 13 pages, 15,111 words | 4 | `GUIDE.md`, RTL, PDF font Arab, waves `S` and administration |
| 28 | `pus-AF/H-help-02` | Pashto | Help `H-help-02` | 13 pages, 15,111 words | 5 | `GUIDE.md`, RTL, PDF font Arab, waves `S` and administration |
| 29 | `kur-TR/H-help-02` | Kurdish (Kurmanji) | Help `H-help-02` | 13 pages, 15,111 words | 3 | `GUIDE.md`, waves `S` and administration |
| 30 | `ara-SA/H-help-03` | Arabic | Help `H-help-03` | 13 pages, 15,992 words | 4 | `GUIDE.md`, RTL, PDF font Arab, waves `S` and administration |
| 31 | `tur-TR/H-help-03` | Turkish | Help `H-help-03` | 13 pages, 15,992 words | 2 | `GUIDE.md`, waves `S` and administration |
| 32 | `ukr-UA/H-help-03` | Ukrainian | Help `H-help-03` | 13 pages, 15,992 words | 3 | `GUIDE.md`, waves `S` and administration |
| 33 | `rus-RU/H-help-03` | Russian | Help `H-help-03` | 13 pages, 15,992 words | 3 | `GUIDE.md`, waves `S` and administration |
| 34 | `fas-IR/H-help-03` | Persian | Help `H-help-03` | 13 pages, 15,992 words | 4 | `GUIDE.md`, RTL, PDF font Arab, waves `S` and administration |
| 35 | `pus-AF/H-help-03` | Pashto | Help `H-help-03` | 13 pages, 15,992 words | 5 | `GUIDE.md`, RTL, PDF font Arab, waves `S` and administration |
| 36 | `kur-TR/H-help-03` | Kurdish (Kurmanji) | Help `H-help-03` | 13 pages, 15,992 words | 3 | `GUIDE.md`, waves `S` and administration |
| 37 | `ara-SA/H-help-04` | Arabic | Help `H-help-04` | 13 pages, 34,855 words | 4 | `GUIDE.md`, RTL, PDF font Arab, waves `S` and administration |
| 38 | `tur-TR/H-help-04` | Turkish | Help `H-help-04` | 13 pages, 34,855 words | 2 | `GUIDE.md`, waves `S` and administration |
| 39 | `ukr-UA/H-help-04` | Ukrainian | Help `H-help-04` | 13 pages, 34,855 words | 3 | `GUIDE.md`, waves `S` and administration |
| 40 | `rus-RU/H-help-04` | Russian | Help `H-help-04` | 13 pages, 34,855 words | 3 | `GUIDE.md`, waves `S` and administration |
| 41 | `fas-IR/H-help-04` | Persian | Help `H-help-04` | 13 pages, 34,855 words | 4 | `GUIDE.md`, RTL, PDF font Arab, waves `S` and administration |
| 42 | `pus-AF/H-help-04` | Pashto | Help `H-help-04` | 13 pages, 34,855 words | 5 | `GUIDE.md`, RTL, PDF font Arab, waves `S` and administration |
| 43 | `kur-TR/H-help-04` | Kurdish (Kurmanji) | Help `H-help-04` | 13 pages, 34,855 words | 3 | `GUIDE.md`, waves `S` and administration |
| 44 | `ara-SA/H-help-manual-01` | Arabic | Help `H-help-manual-01` | 44 pages, 18,047 words | 4 | `GUIDE.md`, RTL, PDF font Arab, waves `S` and administration |
| 45 | `tur-TR/H-help-manual-01` | Turkish | Help `H-help-manual-01` | 44 pages, 18,047 words | 2 | `GUIDE.md`, waves `S` and administration |
| 46 | `ukr-UA/H-help-manual-01` | Ukrainian | Help `H-help-manual-01` | 44 pages, 18,047 words | 3 | `GUIDE.md`, waves `S` and administration |
| 47 | `rus-RU/H-help-manual-01` | Russian | Help `H-help-manual-01` | 44 pages, 18,047 words | 3 | `GUIDE.md`, waves `S` and administration |
| 48 | `fas-IR/H-help-manual-01` | Persian | Help `H-help-manual-01` | 44 pages, 18,047 words | 4 | `GUIDE.md`, RTL, PDF font Arab, waves `S` and administration |
| 49 | `pus-AF/H-help-manual-01` | Pashto | Help `H-help-manual-01` | 44 pages, 18,047 words | 5 | `GUIDE.md`, RTL, PDF font Arab, waves `S` and administration |
| 50 | `kur-TR/H-help-manual-01` | Kurdish (Kurmanji) | Help `H-help-manual-01` | 44 pages, 18,047 words | 3 | `GUIDE.md`, waves `S` and administration |
| 51 | `ara-SA/H-help-manual-02` | Arabic | Help `H-help-manual-02` | 44 pages, 18,763 words | 4 | `GUIDE.md`, RTL, PDF font Arab, waves `S` and administration |
| 52 | `tur-TR/H-help-manual-02` | Turkish | Help `H-help-manual-02` | 44 pages, 18,763 words | 2 | `GUIDE.md`, waves `S` and administration |
| 53 | `ukr-UA/H-help-manual-02` | Ukrainian | Help `H-help-manual-02` | 44 pages, 18,763 words | 3 | `GUIDE.md`, waves `S` and administration |
| 54 | `rus-RU/H-help-manual-02` | Russian | Help `H-help-manual-02` | 44 pages, 18,763 words | 3 | `GUIDE.md`, waves `S` and administration |
| 55 | `fas-IR/H-help-manual-02` | Persian | Help `H-help-manual-02` | 44 pages, 18,763 words | 4 | `GUIDE.md`, RTL, PDF font Arab, waves `S` and administration |
| 56 | `pus-AF/H-help-manual-02` | Pashto | Help `H-help-manual-02` | 44 pages, 18,763 words | 5 | `GUIDE.md`, RTL, PDF font Arab, waves `S` and administration |
| 57 | `kur-TR/H-help-manual-02` | Kurdish (Kurmanji) | Help `H-help-manual-02` | 44 pages, 18,763 words | 3 | `GUIDE.md`, waves `S` and administration |
| 58 | `ara-SA/H-help-non-technical-people` | Arabic | Help `H-help-non-technical-people` | 48 pages, 28,376 words | 4 | `GUIDE.md`, RTL, PDF font Arab, waves `S` and administration |
| 59 | `tur-TR/H-help-non-technical-people` | Turkish | Help `H-help-non-technical-people` | 48 pages, 28,376 words | 2 | `GUIDE.md`, waves `S` and administration |
| 60 | `ukr-UA/H-help-non-technical-people` | Ukrainian | Help `H-help-non-technical-people` | 48 pages, 28,376 words | 3 | `GUIDE.md`, waves `S` and administration |

The whole queue and the pages of a wave: `./console exp:i18n waves --list`, `./console exp:i18n waves --wave=<wave>`.

Made by `./console exp:i18n waves`; `./console exp:i18n waves --check` and the test `expI18nTranslationWavesTest` fail when a percentage changed or a size is more than 3 % off.
<!-- exp:i18n waves data {"status":{"afr-ZA":[100,46,0,0],"aka-GH":[100,46,0,0],"amh-ET":[100,46,0,0],"ara-SA":[100,46,0,0],"arc-IQ":[100,46,0,0],"asm-IN":[100,46,0,0],"ast-ES":[100,46,0,0],"aze-AZ":[100,46,0,0],"bam-ML":[100,46,0,0],"bel-BY":[100,46,0,0],"ben-BD":[100,46,0,0],"bho-IN":[100,46,0,0],"bod-CN":[100,46,0,0],"bos-BA":[100,46,0,0],"bre-FR":[100,46,0,0],"brx-IN":[100,46,0,0],"bul-BG":[100,46,0,0],"cat-ES":[100,46,0,0],"ceb-PH":[100,46,0,0],"che-RU":[100,46,0,0],"chi-CN":[100,46,0,0],"chi-TW":[100,46,0,0],"ckb-IQ":[100,46,0,0],"cro-HR":[100,46,0,0],"cym-GB":[100,46,0,0],"cze-CZ":[100,46,0,0],"dan-DK":[100,46,0,0],"div-MV":[100,46,0,0],"doi-IN":[100,46,0,0],"dsb-DE":[100,46,0,0],"dut-NL":[100,46,0,0],"dzo-BT":[100,46,0,0],"ell-GR":[100,46,0,0],"eng-AU":[100,100,100,100],"eng-US":[100,100,100,100],"epo-EO":[100,46,0,0],"esl-ES":[100,46,0,0],"esl-MX":[100,46,0,0],"est-EE":[100,46,0,0],"eus-ES":[100,46,0,0],"ewe-GH":[100,46,0,0],"fao-FO":[100,46,0,0],"fas-AF":[100,46,0,0],"fas-IR":[100,46,0,0],"fil-PH":[100,46,0,0],"fin-FI":[100,46,0,0],"fre-FR":[100,46,0,0],"fry-NL":[100,46,0,0],"ful-SN":[100,46,0,0],"ger-DE":[100,89,100,99],"gla-GB":[100,46,0,0],"gle-IE":[100,46,0,0],"glg-ES":[100,46,0,0],"grn-PY":[100,37,0,0],"guj-IN":[100,46,0,0],"hau-NG":[100,46,0,0],"haw-US":[100,46,0,0],"heb-IL":[100,46,0,0],"hin-IN":[100,46,0,0],"hsb-DE":[100,46,0,0],"hun-HU":[100,46,0,0],"huy-IL":[100,46,0,0],"hye-AM":[100,46,0,0],"ibo-NG":[100,46,0,0],"ind-ID":[100,46,0,0],"isl-IS":[100,46,0,0],"ita-IT":[100,46,0,0],"jav-ID":[100,46,0,0],"jpn-JP":[100,46,0,0],"kab-DZ":[100,46,0,0],"kal-GL":[100,46,0,0],"kan-IN":[100,46,0,0],"kas-IN":[100,46,0,0],"kat-GE":[100,46,0,0],"kaz-KZ":[100,46,0,0],"khm-KH":[100,46,0,0],"kik-KE":[100,46,0,0],"kin-RW":[100,46,0,0],"kir-KG":[100,46,0,0],"kok-IN":[100,46,0,0],"kor-KP":[100,46,0,0],"kor-KR":[100,46,0,0],"kur-TR":[100,46,0,0],"lao-LA":[100,46,0,0],"lat-VA":[100,46,0,0],"lav-LV":[100,46,0,0],"lin-CD":[100,46,0,0],"lit-LT":[100,46,0,0],"ltz-LU":[100,46,0,0],"lug-UG":[100,46,0,0],"mai-IN":[100,46,0,0],"mal-IN":[100,46,0,0],"mar-IN":[100,46,0,0],"mkd-MK":[100,46,0,0],"mlg-MG":[100,46,0,0],"mlt-MT":[100,46,0,0],"mni-IN":[100,46,0,0],"mon-MN":[100,46,0,0],"mri-NZ":[100,46,0,0],"msa-MY":[100,46,0,0],"mya-MM":[100,46,0,0],"nep-NP":[100,46,0,0],"nor-NO":[100,46,0,0],"nqo-GN":[100,46,0,0],"oci-FR":[100,46,0,0],"ori-IN":[100,46,0,0],"orm-ET":[100,46,0,0],"pan-IN":[100,46,0,0],"pcm-NG":[100,46,0,0],"pnb-PK":[100,46,0,0],"pol-PL":[100,46,0,0],"por-BR":[100,46,0,0],"por-PT":[100,46,0,0],"pus-AF":[100,46,0,0],"que-PE":[100,46,0,0],"roh-CH":[100,46,0,0],"ron-RO":[100,46,0,0],"run-BI":[100,46,0,0],"rus-RU":[100,46,0,0],"san-IN":[100,46,0,0],"sat-IN":[100,46,0,0],"ser-SR":[100,46,0,0],"sin-LK":[100,46,0,0],"slk-SK":[100,46,0,0],"slv-SI":[100,46,0,0],"sme-NO":[100,46,0,0],"sna-ZW":[100,46,0,0],"snd-PK":[100,46,0,0],"som-SO":[100,46,0,0],"sqi-AL":[100,46,0,0],"srp-RS":[100,46,0,0],"sun-ID":[100,46,0,0],"swa-KE":[100,46,0,0],"swe-SE":[100,46,0,0],"syr-IQ":[100,46,0,0],"tam-IN":[100,46,0,0],"tat-RU":[100,46,0,0],"tel-IN":[100,46,0,0],"tgk-TJ":[100,46,0,0],"tha-TH":[100,46,0,0],"tir-ET":[100,46,0,0],"tlh-QO":[100,46,0,0],"ton-TO":[100,46,0,0],"tuk-TM":[100,46,0,0],"tur-TR":[100,46,0,0],"uig-CN":[100,46,0,0],"ukr-UA":[100,46,0,0],"urd-PK":[100,46,0,0],"uzb-UZ":[100,46,0,0],"vie-VN":[100,46,0,0],"wol-SN":[100,46,0,0],"xho-ZA":[100,46,0,0],"yid-US":[100,46,0,0],"yor-NG":[100,46,0,0],"zgh-MA":[100,46,0,0],"zul-ZA":[100,46,0,0]},"sizes":{"messages":21835,"extensions":1223,"parts":250,"daily_pages":440,"daily_words":586781,"guides_pages":5133,"guides_words":3691366,"reference_pages":1871,"reference_words":1965757,"tables_pages":0,"tables_words":150124},"waves":39076,"untranslated":["hat-HT","skr-PK","tsn-ZA","dyu-CI","nya-MW","nso-ZA","sot-ZA","mos-BF","azb-IR","kau-NG","vmw-MZ","kon-CD","luy-KE","tso-ZA","umb-AO","luo-KE","sag-CF","bal-PK","kln-KE","lua-CD","suk-TZ","ale-US","arn-CL","aym-BO","chr-US","cre-CA","ems-US","esu-US","gwi-US","hai-US","iku-CA","ipk-US","lkt-US","moh-CA","nah-MX","nav-US","oji-CA","quc-GT","tli-US","tsi-US","yua-MX"]} -->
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
