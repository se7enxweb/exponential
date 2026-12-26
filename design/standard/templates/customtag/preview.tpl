{* The live preview of a library tag (customtag/preview): a page of its own, shown in a frame of customtag/tag, in
   the design of the siteaccess. data-theme="dark" switches the shared tag style sheet and the site's tokens to
   their dark values.

   Variables: tag_label, lang (the HTTP locale code), html (the rendered sample text), theme (light or dark), errors (attribute => message: a value
   its attribute refused, replaced by a sample), stylesheets (the design's style sheets, below stylesheets/).

   Guide: doc/eng-us/features/6.0/custom-tag-admin.md ("Live preview") *}
<!DOCTYPE html>
<html lang="{$lang|wash}" data-theme="{$theme|wash}" data-a4-theme="{$theme|wash}" class="exp-customtag-preview is-{$theme|wash}">
<head>
<meta charset="utf-8" />
<meta name="robots" content="noindex, nofollow" />
<meta name="color-scheme" content="{$theme|wash}" />
<title>{$tag_label|wash}</title>
{foreach $stylesheets as $file}
<link rel="stylesheet" href={concat( 'stylesheets/', $file )|ezdesign} />
{/foreach}
</head>
<body class="exp-customtag-preview-body">
<main class="exp-customtag-preview-main">
{if $errors|count}
<ul class="exp-customtag-preview-errors" role="alert">
{foreach $errors as $name => $message}<li><code>{$name|wash}</code>: {$message|wash}</li>{/foreach}
</ul>
{/if}
{$html}
</main>
</body>
</html>
