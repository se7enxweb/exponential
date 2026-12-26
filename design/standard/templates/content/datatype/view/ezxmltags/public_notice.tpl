{* Library tag public_notice (content.ini [public_notice], data family): An official notice with its issuing authority, reference, date of publication and the period it is displayed.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/public_notice.md). Override per design. *}
<article class="exp-tag exp-tag-public-notice exp-tag-data exp-tag-data--record" data-exp-tag="public_notice"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.authority|ne( '' ), $customtag.attr.reference|ne( '' ), $customtag.attr.published|ne( '' ), $customtag.attr.until|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.authority|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--authority"><dt>{'Issued by'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.authority}</dd></div>{/if}
{if $customtag.attr.reference|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--reference"><dt>{'Reference'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.reference}</dd></div>{/if}
{if $customtag.attr.published|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--published"><dt>{'Published on'|i18n( 'content/customtags' )}</dt><dd><time datetime="{$customtag.attr.published}">{$customtag.value.published.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}
{if $customtag.attr.until|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--until"><dt>{'Displayed until'|i18n( 'content/customtags' )}</dt><dd><time datetime="{$customtag.attr.until}">{$customtag.value.until.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.assets}
