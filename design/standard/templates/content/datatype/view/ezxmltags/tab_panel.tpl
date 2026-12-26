{* Library tag tab_panel (content.ini [tab_panel], family layout): one panel of a tabs tag; its title becomes the tab.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<section class="exp-tag exp-tag-tab-panel" data-exp-tag="tab_panel" id="{$customtag.id}" aria-labelledby="{$customtag.id}-title"><h3 class="exp-tag-tab-panel__title" id="{$customtag.id}-title">{$customtag.attr.title}</h3><div class="exp-tag-tab-panel__body">{$content}</div></section>{$customtag.assets}
