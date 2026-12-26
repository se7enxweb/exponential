{* sensitive_media in e-mail: only the warning; the content stays on the web page. *}
{def $mt=fetch( 'customtag', 'media_texts' )}<p class="exp-tag-email" data-exp-tag="sensitive_media"><strong>{$customtag.attr.warning}</strong> {$mt['The content is shown on the web page.']}</p>{undef $mt}
