<mj-section>
	<mj-column>
		<mj-text>
{t escape=no}Vážený zákazníku,{/t}<br/><br/>

{render partial="partials/thanks_for_order_lower.html"}

{if $special_note}
	
<span class="title">{!$special_note|h|nl2br}</span><br/>
{/if}

{t}V případě osobního odběru vyčkejte na výzvu k vyzvednutí. Pokud jste zvolili úhradu bankovním převodem, podklady k úhradě objednávky Vám budou zaslány obratem.{/t}

{if $shipping_days|strlen}
	{if $shipping_days=="3-5"}
		{t shipping_days=$shipping_days}Objednávka bude expedována do %1 pracovních dní od připsání platby na náš bankovní účet.{/t}
	{else}
		{t shipping_days=$shipping_days}Objednávka bude expedována do %1 pracovních dnů od připsání platby na náš bankovní účet.{/t}
	{/if}
{/if}

		</mj-text>
		<mj-spacer></mj-spacer>
	</mj-column>
</mj-section>
		
		
		{*
		 * Thunderbird ignores @media inside <style>, but it respects the media attribute.
		 * Keep the widths in sync with .order-item__* in partials/layout/_styles.mjml.tpl
		 *}
		<mj-raw>
			<style media="screen and (min-width:480px)">
				.moz-text-html .order-item__image { width: 14% !important; }
				.moz-text-html .order-item__text { width: 61% !important; }
				.moz-text-html .order-item__price { width: 25% !important; }
			</style>
		</mj-raw>
		<mj-wrapper mj-class="order-overview">
			<mj-section>
				<mj-column width="100%" padding="0">
					<mj-text>
						<p class="nomargin"><strong>{t}Detaily objednávky{/t}</strong></p>
					</mj-text>
					<mj-divider mj-class="thin"></mj-divider>
				</mj-column>
			</mj-section>
			
			<mj-section>
				<mj-column width="100%" padding-top="0" padding-bottom="0">
					<mj-text mj-class="smalltext">
						{t}Číslo objednávky:{/t} <strong>{!$order->getOrderNo()}</strong><br />
						{t}Vytvořena:{/t} {$order->getCreatedAt()|format_datetime}<br />
						{t}Platba:{/t} {$order->getPaymentMethod()}
					</mj-text>
					<mj-divider mj-class="thin"></mj-divider>
				</mj-column>
			</mj-section>

			<mj-section mj-class="order-item">
				<mj-column width="100%" padding="0">
					<mj-table padding-top="0">
						{foreach $order->getItems() as $item}
							{render partial="partials/order_item.mjml" item=$item}
						{/foreach}
					</mj-table>
				</mj-column>
			</mj-section>

			{* The label takes all the free space, the price never wraps. Styles are inline since some Gmail variants drop the <style> element. *}
			{assign label_style "padding: 10px 15px 10px 0; vertical-align: top;"}
			{assign price_style "padding: 10px 0; vertical-align: top; text-align: right; white-space: nowrap;"}
			{assign total_style "border-top: 1px solid #999;"}
			<mj-section>
				<mj-column width="100%" padding="0">
					<mj-table padding-top="0" padding-bottom="0">
						<tr>
							<td align="left" style="{$label_style}">{t}Cena celkem{/t}</td>
							<td align="right" style="{$price_style}">{!$order->getItemsPriceInclVat()|display_price:"$currency"}</td>
						</tr>
						{foreach $order->getVouchers() as $voucher}
						<tr>
							<td align="left" style="{$label_style}">{$voucher->getDescription()} {$voucher}</td>
							<td align="right" style="{$price_style}">{if $voucher->getDiscountAmount()}-{!$voucher->getDiscountAmount()|display_price:"$currency"}{/if}</td>
						</tr>
						{/foreach}
						{foreach $order->getCampaigns() as $campaign}
						{if $campaign->getDiscountAmount()}
						<tr>
							<td align="left" style="{$label_style}">{$campaign}</td>
							<td align="right" style="{$price_style}">-{!$campaign->getDiscountAmount()|display_price:"$currency"}</td>
						</tr>
						{/if}
						{/foreach}
						<tr>
							<td align="left" style="{$label_style}">{t}Doprava{/t}</td>
							<td align="right" style="{$price_style}">{!$order->getShippingFeeInclVat()|display_price:"$currency"|default:$mdash}</td>
						</tr>
						<tr>
							<td align="left" style="{$label_style} {$total_style}">{t}Celkem k úhradě{/t}</td>
							<td align="right" style="{$price_style} {$total_style}"><strong>{!$order->getPriceToPay()|display_price:"$currency,summary=auto"}{if is_null($order->getShippingFeeInclVat())}<sup>*</sup>{/if}</strong></td>
						</tr>
					</mj-table>
				</mj-column>
			</mj-section>

			{if is_null($order->getShippingFeeInclVat())}
				<mj-section>
					<mj-column padding="0">
						<mj-text>
							<small><sup>*</sup> {t}Uvedená konečná cena neobsahuje poplatek za dopravu.{/t}</small>
						</mj-text>
					</mj-column>
				</mj-section>
			{/if}
			
			<mj-section padding-top="20px">
				<mj-column width="100%" padding="0">
					<mj-text>
						<p class="nomargin"><strong>{t}Přeprava{/t}</strong></p>
					</mj-text>
					<mj-divider mj-class="thin"></mj-divider>
				</mj-column>
			</mj-section>
			
			<mj-section>
				<mj-column width="100%" padding-top="0" padding-bottom="0">
					<mj-text mj-class="smalltext">
						{t}Dopravce:{/t} <strong>{$order->getDeliveryMethod()}</strong><br>
						{*Tracking: <a href="#">356166</a><br>*}
					</mj-text>
					<mj-divider mj-class="thin"></mj-divider>
				</mj-column>
			</mj-section>

			{*
			 * Addresses are side by side when there is enough space, otherwise they are stacked.
			 * It works without the <style> element, see the explanation in partials/_order_item.mjml.tpl
			 * The class column-half is a fallback for clients not supporting calc().
			 *}
			{assign address_style "display: inline-block; width: 100%; width: calc((480px - 100%) * 480); min-width: 50%; max-width: 100%; vertical-align: top; font-size: 14px; line-height: 1.5;"}
			<mj-section>
				<mj-column width="100%" padding="0">
					<mj-table padding-top="0" padding-bottom="0">
						<tr>
							<td align="left" style="font-size: 0;">
								<!--[if mso | IE]><table role="presentation" border="0" cellpadding="0" cellspacing="0" width="550"><tr><td width="275" valign="top"><![endif]-->
								<div class="column-half" style="{$address_style}">
									<div style="padding: 10px 15px 10px 0;">
										<strong>{t}Fakturační adresa{/t}</strong><br>
										{render partial="shared/order/invoice_address"}
									</div>
								</div>
								<!--[if mso | IE]></td><td width="275" valign="top"><![endif]-->
								<div class="column-half" style="{$address_style}">
									<div style="padding: 10px 0;">
										<strong>{t}Dodací adresa{/t}</strong><br>
										{render partial="shared/order/delivery_address"}
									</div>
								</div>
								<!--[if mso | IE]></td></tr></table><![endif]-->
							</td>
						</tr>
					</mj-table>
				</mj-column>
			</mj-section>
			
			{if $order->getNote()}
				<mj-section>
					<mj-column padding="0">
						<mj-divider></mj-divider>
						<mj-text mj-class="smalltext">
							<strong>{t}Vaše poznámka k objednávce:{/t}</strong><br>
							{!$order->getNote()|h|nl2br}
						</mj-text>
					</mj-column>
				</mj-section>
			{/if}

			{if $order->getPaymentMethod()->isOnlineMethod()}
				{capture assign=order_finish_url}{link_to namespace="" action="orders/finish" token=$order->getToken() _with_hostname=true _ssl=REDIRECT_TO_SSL_AUTOMATICALLY}{/capture}
				<mj-section>
					<mj-column>
						<mj-divider></mj-divider>	
						<mj-text>
							{t}Pokud Vám spadl prohlížeč před dokončením platby, pokračujte na tomto URL:{/t}<br>
						</mj-text>
						<mj-button href="{$order_finish_url}" mj-class="primary">{t}Dokončit platbu{/t}</mj-button>
						<mj-text>
							<p style="text-align: center;"><small><a href="{$order_finish_url}" class="muted">{$order_finish_url}</a></small></p>
						</mj-text>
					</mj-column>
				</mj-section>
			{/if}

			<mj-section>
				<mj-column>
					{render partial="partials/order_status_check_notice.mjml"}
				</mj-column>
			</mj-section>
			

			<mj-section>
				<mj-column>
					<mj-spacer></mj-spacer>
				</mj-column>
			</mj-section>
			
			
		</mj-wrapper>
