{* Library tag company_boilerplate (content.ini [company_boilerplate]). The standard paragraph about the company at the end of a press release.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-company-boilerplate exp-cm exp-cm--block" data-exp-tag="company_boilerplate">
{if $customtag.attr.company|ne( '' )}<p class="exp-cm__attribution">{if $customtag.attr.company|ne( '' )}<span class="exp-cm__author">{$customtag.attr.company}</span>{/if}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</section>{$customtag.assets}
