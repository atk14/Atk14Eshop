{capture assign=_alt_suffix}{if $image_index <= 1}Hlavní obrázek{else}Obrázek {$image_index}{/if}{/capture}
{capture assign=_alt_base}{$card->getName()}{if $product && $product->getLabel()} {$product->getLabel()}{/if}{/capture}
{capture assign=_alt_middle}{if $card->getProductType() && $card->getProductType()->getCode()=="book"}{$main_creators|@to_sentence}{/if}{/capture}
{capture assign=_alt_default}{$_alt_base}{if $_alt_middle} - {$_alt_middle}{/if} - {$_alt_suffix}{/capture}
<figure class="gallery__item{if $itemClass} {$itemClass}{/if}" data-id="{$image->getId()}"{if $product} data-product_id="{$product->getId()}"{/if}{if $preview_image_url} data-preview_image_url="{$preview_image_url}" data-preview_image_width="{$preview_image_width}" data-preview_image_height="{$preview_image_height}"{/if}>
	<a href="{$image|img_url:$geometry_detail}" title="{if $image->getDescription()}{$image->getDescription()}{/if}" data-size="{$image|img_width:$geometry_detail}x{$image|img_height:$geometry_detail}" data-pswp-width="{$image|img_width:$geometry_detail}" data-pswp-height="{$image|img_height:$geometry_detail}" aria-label="{t}Enlarge image{/t}">
		<img {!$image|img_attrs:$geometry} alt="{$image->getName()|default:$_alt_default}" class="img-fluid">
	</a>
	{remove_if_contains_no_text}
	<figcaption>
		<div class="gallery-item__title"><strong>{$image->getName()}</strong></div>
		<div class="gallery-item__description">{$image->getDescription()}</div>
	</figcaption>
	{/remove_if_contains_no_text}
</figure>
