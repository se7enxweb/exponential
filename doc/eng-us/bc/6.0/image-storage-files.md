# Image storage: checks, file names and moves

Read this page if you write an importer that stores images through the image datatype, if you read `error.log` after
moving or renaming objects with images, or if your web server treats a file differently by the dots in its name.
Four things changed in how stored image files are made and moved.

## In short

| | |
|---|---|
| What changed | `eZImageAliasHandler::initializeFromFile()` applies the checks of an upload and reports a failed copy; stored file names contain no dot in their base name; moving or renaming an image skips files that are not there; `eZFileHandler::copy()` reports an incomplete copy (see the end of this page). |
| Who is affected | Importers and extensions that call `initializeFromFile()` directly (package import, bulk import, document import) and anyone who relied on a refused file being stored anyway. Names of existing files do not change. |
| How to check | `grep -n "is not an image type\|is not an image that can be stored\|could not be copied\|does not exist, it is not" var/log/error.log` |
| How to fix | See "What to do" under each heading. |

## Import checks and a failed copy

`initializeFromFile()` used to take any readable file: the stored type came from the suffix of the path alone, the
content was not looked at for anything but SVG, and a failed copy into the storage was ignored, so the attribute
recorded a path with no file behind it. It now applies the same two checks as the upload forms, before it changes
anything:

1. the name that decides the stored suffix (the path, or the original file name when the path's suffix is unknown)
   must be an image type;
2. the content must pass the upload check (`eZImageType::imageFileError()`: a type on `image.ini
   [ImageUploadSettings] AllowedMIMETypes[]`, readable as an image, no markup at the start, within `MaxImagePixels`).

SVG files keep their own check, the sanitizer (see [SVG images](svg-images.md)). A refused file is logged by name and reason, the method returns `false`, and the attribute, its aliases and the
storage stay as they were. A copy into the storage that fails returns `false` with an error as well, instead of
recording the path.

**How to check.** Look for the log lines above (`is not an image type`, `is not an image that can be stored`, `could not be copied`) after an import. A caller that ignores the return value, as some
importers do, ends up with an attribute without an image.

**What to do.** Test the return value of `initializeFromFile()`. If a file type you need is refused, add its MIME type
to `AllowedMIMETypes[]` in `image.ini`; a valid image under a name without an image suffix has to be given an image
suffix by the importer. Fix the permissions or free space of the storage directory when the copy failed.

`setFocalPoint()` stores a copy of the original through the same method, so an original whose type was never allowed,
or was removed from the list later, can no longer get a focal point. The original itself stays.

## File names without dots

A stored image is named after its object. An object name such as `report.php` produced a file with a script suffix
in its base name, which a web server configured to hand every file with `.php.` in its name to PHP would run.
`imageName()` and `imageNameByNode()` now replace each run of dots, with the hyphens next to it, by one hyphen and
remove leading and trailing hyphens, so the only dot in a stored name is the one before the extension: `report.php`
becomes `report-php`, and the file `report-php1.png`. A name with nothing left takes the default image name, and
`image` when that is empty as well. Names without dots are unchanged, and so are the directory names of parent nodes.

**How to check.** Files stored earlier keep their names; they change only when the image is next moved. To list
those that exist, look for a second dot in the file names of the image storage, leaving out the format variants (WebP, AVIF), which
carry a second suffix by design (`name_small.png.webp`):
`find var/*/storage/images -type f ! -name '*.webp' ! -name '*.avif' -name '*.*.*'`.

**What to do.** Nothing for new files. For a web server, the rule that only the last suffix counts is still the safer
setting; the change does not replace it.

## Moves skip files that are not there

Publishing an image for the first time moves its files from the versioned storage to the node's path, and renaming an
object links the files under the new name. Both listed every file of the image and failed for each one that was
missing, typically a generated alias that was never requested or was cleaned away.

- A **generated alias** without a file is dropped from the image's list and its own database row removed. It is made
  again under the new name the next time it is requested. Nothing is logged: this is a normal state.
- An **original** without a file is logged (`Image file … does not exist, it is not moved`, or `… it is not linked` when a rename links the files) and keeps its recorded
  path, so the name an administrator would restore it under is not lost. Each later publish tries again and logs
  again until the file is back or the image is replaced.
- When a rename links the files of another version, the rows of that version are left alone.

**How to check.** The log line above names the file. An image that does not show after a move has a missing original.

**What to do.** Restore the file at the logged path, or upload the image again. Dropped aliases need nothing.

## `eZFileHandler::copy()` reports an incomplete copy

`copy()` is what the storage uses to put a file in place. It returned `true` after a write that stopped half way (disk
full), called `chmod()` on a destination it had not been able to open (with a PHP warning), and emptied a file when
asked to copy it onto itself, for example onto a hard link of the source. Now:

- A copy onto the same file (the same device and inode, also under a different spelling of the path) does nothing and
  returns `true`.
- A destination that cannot be opened is reported once ("Unable to open destination file … in write mode") and
  returns `false`, with no `chmod()` and no PHP warning.
- A read or write error, or a failed close of the destination, makes the copy incomplete: the destination is removed,
  an error is logged ("Could not write the copy of … completely; the incomplete file was removed") and the method
  returns `false`.

**How to check.** `grep -n "completely; the incomplete file was removed\|in write mode" var/log/error.log`.

**What to do.** Test the return value of `copy()`; `false` now also means that no destination file is left. Free space
or fix the permissions of the destination directory.
