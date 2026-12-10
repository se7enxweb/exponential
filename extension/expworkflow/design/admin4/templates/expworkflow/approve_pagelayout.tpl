<!DOCTYPE html>
{* The own small page layout of the mail approval page (expWorkflowMailLinkPage): no admin menu, no header, no script,
   no style attribute. Variables: $module_result.content, $language, $title, $stylesheets (URLs). *}
<html lang="{$language|wash}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>{$title|wash}</title>
{foreach $stylesheets as $href}
    <link rel="stylesheet" href="{$href|wash}">
{/foreach}
</head>
<body class="expwf-approve-page">
{$module_result.content}
</body>
</html>
