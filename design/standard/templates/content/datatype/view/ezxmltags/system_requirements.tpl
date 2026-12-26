{* Library tag system_requirements (content.ini [system_requirements]). The hardware and software a product needs.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-system-requirements exp-cm exp-cm--block" data-exp-tag="system_requirements"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-system-requirements__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.version|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.version|ne( '' )}<div class="exp-cm__fact"><dt>{'Version'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.version}</dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</section>{$customtag.assets}
