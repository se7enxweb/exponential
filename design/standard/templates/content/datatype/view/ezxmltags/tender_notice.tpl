{* Library tag tender_notice (content.ini [tender_notice], data family): A public procurement notice with the contracting authority, reference, procedure, estimated value, deadline and the place to get the documents.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/tender_notice.md). Override per design. *}
<article class="exp-tag exp-tag-tender-notice exp-tag-data exp-tag-data--record" data-exp-tag="tender_notice"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.authority|ne( '' ), $customtag.attr.reference|ne( '' ), $customtag.attr.procedure|ne( '' ), $customtag.attr.cpv|ne( '' ), $customtag.attr.value|ne( '' ), $customtag.attr.deadline|ne( '' ), $customtag.attr.documents|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.authority|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--authority"><dt>{'Contracting authority'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.authority}</dd></div>{/if}
{if $customtag.attr.reference|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--reference"><dt>{'Reference'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.reference}</dd></div>{/if}
{if $customtag.attr.procedure|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--procedure"><dt>{'Procedure'|i18n( 'content/customtags' )}</dt><dd>{if $customtag.value.procedure|eq( 'open' )}{'Open procedure'|i18n( 'content/customtags' )}{/if}{if $customtag.value.procedure|eq( 'restricted' )}{'Restricted procedure'|i18n( 'content/customtags' )}{/if}{if $customtag.value.procedure|eq( 'negotiated' )}{'Negotiated procedure'|i18n( 'content/customtags' )}{/if}</dd></div>{/if}
{if $customtag.attr.cpv|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--cpv"><dt>{'CPV code'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.cpv}</dd></div>{/if}
{if $customtag.attr.value|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--value"><dt>{'Estimated value'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.value}</dd></div>{/if}
{if $customtag.attr.deadline|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--deadline"><dt>{'Deadline'|i18n( 'content/customtags' )}</dt><dd><time datetime="{$customtag.attr.deadline}">{$customtag.value.deadline.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}
{if $customtag.attr.documents|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--documents"><dt>{'Tender documents'|i18n( 'content/customtags' )}</dt><dd><a href="{$customtag.attr.documents}" rel="noopener">{$customtag.attr.documents}</a></dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.assets}
