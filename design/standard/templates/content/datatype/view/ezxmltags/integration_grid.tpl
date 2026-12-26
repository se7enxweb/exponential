{* Library tag integration_grid (content.ini [integration_grid]). The tools and services a product works with.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-integration-grid exp-cm exp-cm--block" data-exp-tag="integration_grid"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-integration-grid__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.integration_count|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.integration_count|ne( '' )}<div class="exp-cm__fact"><dt>{'Number of integrations'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.integration_count}</dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'See all integrations'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</section>{$customtag.assets}
