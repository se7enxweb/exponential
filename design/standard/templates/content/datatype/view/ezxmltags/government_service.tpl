{* Library tag government_service (content.ini [government_service], data family): A public service with the office responsible, who may apply, fees, processing time and the documents needed, marked up as a schema.org GovernmentService.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/government_service.md). Override per design. *}
<article class="exp-tag exp-tag-government-service exp-tag-data exp-tag-data--record" data-exp-tag="government_service"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.office|ne( '' ), $customtag.attr.audience|ne( '' ), $customtag.attr.fee|ne( '' ), $customtag.attr.processing|ne( '' ), $customtag.attr.documents|ne( '' ), $customtag.attr.url|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.office|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--office"><dt>{'Responsible office'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.office}</dd></div>{/if}
{if $customtag.attr.audience|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--audience"><dt>{'Who may apply'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.audience}</dd></div>{/if}
{if $customtag.attr.fee|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--fee"><dt>{'Fee'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.fee}</dd></div>{/if}
{if $customtag.attr.processing|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--processing"><dt>{'Processing time'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.processing}</dd></div>{/if}
{if $customtag.attr.documents|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--documents"><dt>{'Documents needed'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.documents}</dd></div>{/if}
{if $customtag.attr.url|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--url"><dt>{'Apply online'|i18n( 'content/customtags' )}</dt><dd><a href="{$customtag.attr.url}" rel="noopener">{$customtag.attr.url}</a></dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.jsonld}{$customtag.assets}
