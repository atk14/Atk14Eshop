{*
Used as the first image of product gallery when product has multiple variants. IMG source & attributes are changed by JS. Click on preview triggers photoswipe on small thumbnail below preview (Products without variants use _item.tpl).
*}
{capture assign=_alt_default}{card_image_alt card=$card product=$product suffix="Hlavní obrázek" creators=$main_creators}{/capture}
{content for="gallery_preview"}
<figure class="gallery__preview js_gallery_trigger">
	<a href="{$image|img_url:$geometry_detail}" title="{if $image->getDescription()}{$image->getDescription()}{/if}" data-size="{$image|img_width:$geometry_detail}x{$image|img_height:$geometry_detail}" data-preview_for="{$image->getId()}">
		<img {!$image|img_attrs:$geometry_preview} alt="{$image->getName()|default:$_alt_default}" class="img-fluid">
	</a>
</figure>
{/content}
