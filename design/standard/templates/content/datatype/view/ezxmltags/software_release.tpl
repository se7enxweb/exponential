{* Library tag software_release (content.ini [software_release], data family): A release of a software with version, date, stability and download, and its notes inside.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/software_release.md). Override per design. *}
<article class="exp-tag exp-tag-software-release exp-tag-data exp-tag-data--record{if $customtag.attr.channel|ne( '' )} exp-tag-software-release--{$customtag.attr.channel}{/if}" data-exp-tag="software_release">
{if or( $customtag.attr.product|ne( '' ), $customtag.attr.version|ne( '' ), $customtag.attr.date|ne( '' ), $customtag.attr.support_until|ne( '' ), $customtag.attr.url|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.product|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--product"><dt>{'Product'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.product}</dd></div>{/if}
{if $customtag.attr.version|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--version"><dt>{'Version'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.version}</dd></div>{/if}
{if $customtag.attr.date|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--date"><dt>{'Released'|i18n( 'content/customtags' )}</dt><dd><time datetime="{$customtag.attr.date}">{$customtag.value.date.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}
{if $customtag.attr.support_until|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--support-until"><dt>{'Supported until'|i18n( 'content/customtags' )}</dt><dd><time datetime="{$customtag.attr.support_until}">{$customtag.value.support_until.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}
{if $customtag.attr.url|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--url"><dt>{'Download'|i18n( 'content/customtags' )}</dt><dd><a href="{$customtag.attr.url}" rel="noopener">{$customtag.attr.url}</a></dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.assets}
