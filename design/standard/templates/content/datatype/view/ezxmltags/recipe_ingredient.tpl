{* Library tag recipe_ingredient (content.ini [recipe_ingredient], data family): One ingredient of a recipe with its amount, such as 200 g flour.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/recipe_ingredient.md). Override per design. *}
<p class="exp-tag exp-tag-recipe-ingredient exp-tag-data exp-tag-data--entry" data-exp-tag="recipe_ingredient" itemprop="recipeIngredient">
{if $customtag.attr.amount|ne( '' )}<strong>{$customtag.attr.amount}</strong> {/if}{$customtag.attr.name}{if $customtag.attr.note|ne( '' )}, {$customtag.attr.note}{/if}
</p>{$customtag.assets}
