## 2026-12-26: The custom tag manifest without labels, and template texts in the translation check

### Updated

- Updated: `share/customtags/manifest.json` holds the tags of the kernel's library without the translated labels, which
  are in `share/translations-customtags/` already; `./console exp:customtag:export --labels` still writes them.
- Updated: the translation check of the custom tags workflow (`.github/scripts/customtag_translations.py`) also counts
  the texts the tags' templates write themselves (context `design/standard/content/datatype/customtag`).
