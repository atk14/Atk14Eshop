{*
 * Renders a single table row, so it has to be placed inside <mj-table>.
 *
 * Styles are written inline intentionally: some Gmail variants drop the <style> element.
 * On small screens the cells are stacked, see .order-item__* in layout/_styles.mjml.tpl
 *}
{assign product $item->getProduct()}
{assign cell_style "padding: 10px 0; border-bottom: 1px solid #999; vertical-align: top;"}
{if $product->getCode()=="price_rounding"}
<tr>
	<td width="75" class="order-item__image order-item__image--empty" style="{$cell_style}">&nbsp;</td>
	<td align="left" class="order-item__text" style="{$cell_style}"><strong>{!$product->getName()}</strong></td>
	<td width="130" align="right" class="order-item__price" style="{$cell_style} text-align: right; font-weight: bold;">{!$item->getPriceInclVat()|display_price:"$currency"}</td>
</tr>
{else}
{assign var="product_link" value=$product|link_to_product:"with_hostname=$default_domain"}
{assign var="product_image" value=$product->getImage()|img_url:"60x60xffffff"}
<tr>
	<td width="75" class="order-item__image{if !$product_image} order-item__image--empty{/if}" style="{$cell_style}">{if $product_image}<a href="{!$product_link}"><img src="{!$product_image}" alt="" width="60" style="display: block; width: 60px; height: auto; border: 0;"></a>{else}&nbsp;{/if}</td>
	<td align="left" class="order-item__text" style="{$cell_style}">
		<a href="{!$product_link}" class="bodycolor" style="color: {$text_color}; text-decoration: none;"><strong>{!$product->getName()}</strong></a><br>
		<span style="font-size: 14px;">
			{t}Kód{/t}: {$product->getCatalogId()}<br>
			{t}Jedn. cena{/t}: {!$item->getUnitPriceInclVat()|display_price:"$currency"}<br>
			{t}Množství{/t}: {$item->getAmount()} {$product->getUnit()}
		</span>
	</td>
	<td width="130" align="right" class="order-item__price" style="{$cell_style} text-align: right; font-weight: bold;">{!$item->getPriceInclVat()|display_price:"$currency"}</td>
</tr>
{/if}
