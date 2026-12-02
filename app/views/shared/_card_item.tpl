{assign starting_price $price_finder->getStartingPrice($card)}
{assign creators CardCreator::GetMainCreatorsForCard($card)}
{capture assign=_alt_default}{card_image_alt card=$card creators=$creators}{/capture}
{assign var="view_order_button" value=PRODUCT_CAN_BE_ORDERED_FROM_CARD_LIST}
{if $view_order_button}{assign "price_css" "card-price--sm"}{/if}

{* card image with overlay icons and tags *}
{capture assign="card_image"}
{if $card->getImage()}
			<img {!$card->getImage()|img_attrs:"400x300x#ffffff"} class="card-img-top" alt="{$card->getImage()->getName()|default:$_alt_default}">
		{else}
			<img src="{$public}dist/images/default_image_400x300.svg" width="400" height="300" title="{t}no image{/t}" alt="{t}no image{/t}" class="card-img-top default-image">
		{/if}

		<div class="card__flags">
			{if $starting_price && $starting_price->discounted()}
				<div class="product__flag product__flag--sale product__flag--lg">
					<span class="product__flag__title">{t}Discount{/t}</span> <span class="product__flag__number">{$starting_price->getDiscountPercent()|round}&nbsp;%</span>
				</div>
			{/if}
		</div>
		{if $card->getTags()}
			<div class="card__tags">
				{render partial="shared/tags" tags=$card->getTags()}
			</div>
		{/if}
		{render partial="shared/card_icons"}
{/capture}

{if $view_order_button}
<div class="card card--hoverable card--id-{$card->getId()}{if $basket->contains($card)} card--in-basket{/if}">
	<a class="card__image" href="{$card|link_to_card}">{!$card_image}</a>
{else}
<a href="{$card|link_to_card}" class="card card--id-{$card->getId()}{if $basket->contains($card)} card--in-basket{/if}">
	<div class="card__image">{!$card_image}</div>
{/if}
	<div class="card-body">

		{* product rating *}
		{if CUSTOMER_REVIEWS_ENABLED}
			{assign review_count 0}
			{assign rating CustomerReview::GetRatingFor($card,$review_count)}
			<div class="card__rating">
			{if $rating}
				{render partial="shared/customer_review/stars" rating=$rating} <span class="text-muted"><strong>{$rating|format_number:1}</strong> ({$review_count}&times;)</span>
			{/if}
			</div>
		{/if}

		{if $view_order_button}
		<a class="card-title h4" href="{$card|link_to_card}">{$card->getName()}</a>
		{else}
		<h4 class="card-title">{$card->getName()}</h4>
		{/if}
		{if $creators}
			{foreach $creators as $creator}
				<div class="card-author">{$creator}{if !$creator@last}, {/if}</div>
			{/foreach}
		{/if}
		<div class="card-text">{$card->getTeaser()|markdown|strip_html|truncate:300}</div>
	</div>

	<div class="card-footer">
		{if $starting_price}
			{render partial="shared/card_price" card=$card class=$price_css}
			{if $view_order_button}
				{if $card->canBeOrdered()}
					<form action="{link_to action="baskets/add_card" card_id=$card}" method="post" data-remote="true">
					<button type="submit" class="btn btn-outline-primary btn-xsm js--card-add-to-cart-btn">{!"shopping-cart"|icon} {t}Add to basket{/t}</button>
					</form>
				{/if}
			{else}
				<span class="card-footer__icon">{!"shopping-cart"|icon} {!"chevron-right"|icon}</span>
			{/if}
		{/if}
	</div>
{if $view_order_button}
</div>
{else}
</a>
{/if}
