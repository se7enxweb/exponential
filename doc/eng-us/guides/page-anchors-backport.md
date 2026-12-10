# Page anchors on an older kernel

This guide is for operators of a site that runs a kernel without page anchors (before 6.0.15) and wants them now,
before the upgrade. The site's design extension carries a copy of the kernel class and the two asset files; the copy
does the work while the kernel cannot, and steps aside by itself once the kernel brings `expPageAnchors`.

[Guides](README.md) · Part of: [Page anchors](page-anchors.md) · Related:
[Testing and troubleshooting page anchors](page-anchors-testing-and-troubleshooting.md),
[Upgrading to 6.0.15: page anchors](../bc/6.0/page-anchors.md)

## In short

- Copy `kernel/classes/exppageanchors.php` into the design extension's `classes/` under a name of its own
  (`<ext>PageAnchors`), and add a method `backportFilter( $html )`.
- `backportFilter()` returns the page unchanged when the kernel has `expPageAnchors` or when `PageAnchors` is not
  enabled; otherwise it calls `filter()`.
- Register it in the `site.ini.append.php` of **each siteaccess that switches it on**, never in the extension's own
  `site.ini`.
- Copy the stylesheet and the script into the design extension and point `Stylesheet` and `Script` at them.
- Regenerate the extension autoloads, clear the INI caches, restart Velocity.

## Contents

1. [The class](#the-class)
2. [Registering the filter](#registering-the-filter)
3. [The stylesheet and the script](#the-stylesheet-and-the-script)
4. [Making it live](#making-it-live)
5. [After the kernel upgrade](#after-the-kernel-upgrade)

## The class

Copy `kernel/classes/exppageanchors.php` of a 6.0.15 kernel to `extension/<ext>/classes/<ext>pageanchors.php` and
rename the class, for a design extension called `mysite` to `mysitePageAnchors`. Rename the class only: every
`self::` inside stays. Then add the method the listener calls:

```php
/**
 * The page filter for a kernel without expPageAnchors. Steps aside when the kernel has it.
 *
 * @param string|object $html
 * @return string|object
 */
public static function backportFilter( $html )
{
    if ( class_exists( 'expPageAnchors' ) )
        return $html;   // the kernel does the work
    $ini = eZINI::instance();
    if ( !$ini->hasVariable( 'PageAnchorSettings', 'PageAnchors' )
         || $ini->variable( 'PageAnchorSettings', 'PageAnchors' ) !== 'enabled' )
        return $html;
    return self::filter( $html );
}
```

`filter()` already turns a page object that an earlier output filter handed on into text, leaves everything that is
not an HTML page alone, and honors `ExcludeLayouts` and the `<!--exp-anchors:off-->` marker.

The old kernel's `settings/site.ini` has no `[PageAnchorSettings]` block. That is fine: `optionsFromIni()` has a
default for every setting, so a siteaccess sets only what it changes.

## Registering the filter

In `settings/siteaccess/<siteaccess>/site.ini.append.php` of each siteaccess that switches page anchors on:

```ini
[Event]
Listeners[]=response/preoutput@mysitePageAnchors::backportFilter

[PageAnchorSettings]
PageAnchors=enabled
OffsetSelectors[]
OffsetSelectors[]=.site-header
Stylesheet=/extension/mysite/design/mysite/stylesheets/exp_anchors.css
Script=/extension/mysite/design/mysite/javascript/exp_anchors.js
```

**Do not put the `Listeners[]` line in the extension's `settings/site.ini.append.php`.** A design extension is often
shared by several installations or by several trees of one installation. Each of them reads that line; one that does
not have the class (an older tree that was not given the file, or whose autoload array does not list it) fails on
every page. That happened once: an older tree that shared the extension answered every request with an error 500.
In the siteaccess's settings the line reaches only the siteaccesses that are ready for it.

## The stylesheet and the script

Copy `design/standard/stylesheets/exp_anchors.css` and `design/standard/javascript/exp_anchors.js` of the 6.0.15
kernel into the design extension (`design/<design>/stylesheets/` and `design/<design>/javascript/`) and set `Stylesheet`
and `Script` to their paths from the web root, as above. Add the design's offsets and colors in its own stylesheet
([Styling page anchors](../help/designers/theme-design/page-anchors-styling.md)).

## Making it live

1. Regenerate the autoloads of the extensions: `php bin/php/ezpgenerateautoloads.php -e`. Where the autoload file is
   shared with other trees, add only the new line for `<ext>PageAnchors` and leave the rest as it is.
2. Clear the INI caches on every node: `php bin/php/ezcache.php --clear-tag=ini`; a shared INI cache once all nodes
   have the files.
3. Restart Velocity on every node (`./console exp:velocity restart`): it keeps the autoload array and the settings of
   its warm-up.
4. Clear the page caches (`--clear-id=content,template-block,exphttpcache`, Velocity's response cache, a front cache).
5. Test as in [Testing and troubleshooting page anchors](page-anchors-testing-and-troubleshooting.md).

## After the kernel upgrade

Once the kernel brings `expPageAnchors`, it attaches its own filter when `PageAnchors=enabled`, and the backport's
`backportFilter()` returns every page unchanged: the page is filtered once, by the kernel. The settings stay valid as
they are. Later, at a quiet moment:

- remove the `Listeners[]` line from the siteaccesses;
- remove the class and the autoload entry, and regenerate the autoloads;
- point `Stylesheet` and `Script` back at the kernel's files (or remove the lines to take the defaults), unless the
  design keeps its own copies on purpose;
- clear the INI caches and restart Velocity.

## Related pages

- [Page anchors](page-anchors.md)
- [Upgrading to 6.0.15: page anchors](../bc/6.0/page-anchors.md)
- [site.ini [Event]](../examples/ini-settings/site/Event.md)
