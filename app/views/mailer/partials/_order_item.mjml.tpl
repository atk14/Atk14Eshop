{*
 * Renders a single table row, so it has to be placed inside <mj-table>.
 *
 * The layout must not depend on the <style> element, because @media rules get lost in some clients or when the email is forwarded.
 * The calc() switches the layout according to the width of the content:
 * - narrower than 480px: the result is a huge number limited by max-width, so the blocks are stacked
 * - 480px and wider: the result is zero or negative, so min-width is used and the blocks are side by side
 * Clients not supporting calc() use .order-item__* in layout/_styles.mjml.tpl (and in notify_order_creation.mjml.tpl for Thunderbird)
 * Outlook ignores both, it uses the table in the conditional comments. Its widths must not exceed 550px in total.
 *}
{assign product $item->getProduct()}
{assign is_rounding $product->getCode()=="price_rounding"}
{assign block_style "display: inline-block; width: 100%; width: calc((480px - 100%) * 480); max-width: 100%; vertical-align: top; font-size: 16px;"}
{assign product_link ""}
{assign product_image ""}
{if !$is_rounding}
	{assign var="product_link" value=$product|link_to_product:"with_hostname=$default_domain"}
	{assign var="product_image" value=$product->getImage()|img_url:"60x60xffffff"}
{/if}
<tr>
	<td align="left" style="padding: 10px 0; border-bottom: 1px solid #999; font-size: 0;">
		<!--[if mso | IE]><table role="presentation" border="0" cellpadding="0" cellspacing="0" width="550"><tr><td width="75" valign="top"><![endif]-->
		<div class="order-item__image" style="{$block_style} min-width: 14%;">{if $product_image}<a href="{!$product_link}"><img src="{!$product_image}" alt="" width="60" style="display: block; width: 60px; height: auto; border: 0; padding-bottom: 10px;"></a>{/if}</div>
		<!--[if mso | IE]></td><td width="345" valign="top"><![endif]-->
		<div class="order-item__text" style="{$block_style} min-width: 61%;">
			{if $is_rounding}
			<strong>{!$product->getName()}</strong>
			{else}
			<a href="{!$product_link}" class="bodycolor" style="color: {$text_color}; text-decoration: none;"><strong>{!$product->getName()}</strong></a><br>
			<span style="font-size: 14px;">
				{t}Kód{/t}: {$product->getCatalogId()}<br>
				{t}Jedn. cena{/t}: {!$item->getUnitPriceInclVat()|display_price:"$currency"}<br>
				{t}Množství{/t}: {$item->getAmount()} {$product->getUnit()}
			</span>
			{/if}
		</div>
		<!--[if mso | IE]></td><td width="130" valign="top" align="right"><![endif]-->
		<div class="order-item__price" style="{$block_style} min-width: 25%; text-align: right; font-weight: bold;">{!$item->getPriceInclVat()|display_price:"$currency"}</div>
		<!--[if mso | IE]></td></tr></table><![endif]-->
	</td>
</tr>
