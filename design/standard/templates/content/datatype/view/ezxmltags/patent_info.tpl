{* Library tag patent_info (content.ini [patent_info], data family): A patent with its number, title, inventors, holder, filing and grant dates and status.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/patent_info.md). Override per design. *}
<article class="exp-tag exp-tag-patent-info exp-tag-data exp-tag-data--card" data-exp-tag="patent_info"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.number|ne( '' ), $customtag.attr.inventors|ne( '' ), $customtag.attr.holder|ne( '' ), $customtag.attr.filed|ne( '' ), $customtag.attr.granted|ne( '' ), $customtag.attr.status|ne( '' ), $customtag.attr.url|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.number|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--number"><dt>{'Patent number'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.number}</dd></div>{/if}
{if $customtag.attr.inventors|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--inventors"><dt>{'Inventors'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.inventors}</dd></div>{/if}
{if $customtag.attr.holder|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--holder"><dt>{'Holder'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.holder}</dd></div>{/if}
{if $customtag.attr.filed|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--filed"><dt>{'Filed'|i18n( 'content/customtags' )}</dt><dd><time datetime="{$customtag.attr.filed}">{$customtag.value.filed.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}
{if $customtag.attr.granted|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--granted"><dt>{'Granted'|i18n( 'content/customtags' )}</dt><dd><time datetime="{$customtag.attr.granted}">{$customtag.value.granted.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}
{if $customtag.attr.status|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--status"><dt>{'Status'|i18n( 'content/customtags' )}</dt><dd>{if $customtag.value.status|eq( 'pending' )}{'Pending'|i18n( 'content/customtags' )}{/if}{if $customtag.value.status|eq( 'granted' )}{'Granted'|i18n( 'content/customtags' )}{/if}{if $customtag.value.status|eq( 'expired' )}{'Expired'|i18n( 'content/customtags' )}{/if}</dd></div>{/if}
{if $customtag.attr.url|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--url"><dt>{'Register entry'|i18n( 'content/customtags' )}</dt><dd><a href="{$customtag.attr.url}" rel="noopener">{$customtag.attr.url}</a></dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.assets}
