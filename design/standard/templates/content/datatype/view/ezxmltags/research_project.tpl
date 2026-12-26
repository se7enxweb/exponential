{* Library tag research_project (content.ini [research_project], data family): A research project with its lead, partners, period, status and funding, marked up as a schema.org ResearchProject.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/research_project.md). Override per design. *}
<article class="exp-tag exp-tag-research-project exp-tag-data exp-tag-data--record" data-exp-tag="research_project"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.acronym|ne( '' ), $customtag.attr.lead|ne( '' ), $customtag.attr.partners|ne( '' ), $customtag.attr.start|ne( '' ), $customtag.attr.end|ne( '' ), $customtag.attr.status|ne( '' ), $customtag.attr.url|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.acronym|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--acronym"><dt>{'Acronym'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.acronym}</dd></div>{/if}
{if $customtag.attr.lead|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--lead"><dt>{'Led by'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.lead}</dd></div>{/if}
{if $customtag.attr.partners|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--partners"><dt>{'Partners'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.partners}</dd></div>{/if}
{if $customtag.attr.start|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--start"><dt>{'Start'|i18n( 'content/customtags' )}</dt><dd><time datetime="{$customtag.attr.start}">{$customtag.value.start.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}
{if $customtag.attr.end|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--end"><dt>{'End'|i18n( 'content/customtags' )}</dt><dd><time datetime="{$customtag.attr.end}">{$customtag.value.end.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}
{if $customtag.attr.status|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--status"><dt>{'Status'|i18n( 'content/customtags' )}</dt><dd>{if $customtag.value.status|eq( 'planned' )}{'Planned'|i18n( 'content/customtags' )}{/if}{if $customtag.value.status|eq( 'running' )}{'Running'|i18n( 'content/customtags' )}{/if}{if $customtag.value.status|eq( 'completed' )}{'Completed'|i18n( 'content/customtags' )}{/if}</dd></div>{/if}
{if $customtag.attr.url|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--url"><dt>{'Project website'|i18n( 'content/customtags' )}</dt><dd><a href="{$customtag.attr.url}" rel="noopener">{$customtag.attr.url}</a></dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.jsonld}{$customtag.assets}
