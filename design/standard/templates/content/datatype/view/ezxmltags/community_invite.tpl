{* Library tag community_invite (content.ini [community_invite]). An invitation to join a community, forum or group, with members and a link.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-community-invite exp-cm exp-cm--block" data-exp-tag="community_invite"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-community-invite__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.platform|ne( '' ), $customtag.attr.members|ne( '' ) )}<dl class="exp-cm__facts">{if $customtag.attr.platform|ne( '' )}<div class="exp-cm__fact"><dt>{'Platform'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.platform}</dd></div>{/if}{if $customtag.attr.members|ne( '' )}<div class="exp-cm__fact"><dt>{'Members'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.members}</dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Join the community'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</section>{$customtag.assets}
