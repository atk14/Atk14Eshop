{*
 * Has to be placed inside <mj-column>.
 *
 * Styles are written inline intentionally: some Gmail variants drop the <style> element.
 *}
{assign bank_account $order->getBankAccount()}
{assign cell_style "padding: 10px 10px 10px 0; border-bottom: 1px solid #999; vertical-align: top;"}
<mj-table>
	<tr>
		<td width="50%" align="left" style="{$cell_style} border-top: 1px solid #999;">{t}Částka k úhradě:{/t}</td>
		<td width="50%" align="left" style="{$cell_style} border-top: 1px solid #999;">{!$order->getPriceToPay()|display_price:"$currency,summary=auto"}</td>
	</tr>
	<tr>
		<td align="left" style="{$cell_style}">{t}Variabilní symbol:{/t}</td>
		<td align="left" style="{$cell_style}">{$order->getOrderNo()}</td>
	</tr>
	<tr>
		<td align="left" style="{$cell_style}">{t}Číslo účtu:{/t}</td>
		<td align="left" style="{$cell_style}">{$bank_account->getAccountNumber()}</td>
	</tr>
	{if $bank_account->getIban()}
	<tr>
		<td align="left" style="{$cell_style}">IBAN:</td>
		<td align="left" style="{$cell_style}">{$bank_account->getIban()}</td>
	</tr>
	{/if}
	{if $bank_account->getSwiftBic()}
	<tr>
		<td align="left" style="{$cell_style}">SWIFT:</td>
		<td align="left" style="{$cell_style}">{$bank_account->getSwiftBic()}</td>
	</tr>
	{/if}
	{if $bank_account->getHolderName()}
	<tr>
		<td align="left" style="{$cell_style}">{t}Majitel účtu:{/t}</td>
		<td align="left" style="{$cell_style}">{$bank_account->getHolderName()}</td>
	</tr>
	{/if}
	{if $display_qr_code}
	<tr>
		<td align="left" style="{$cell_style}">{t}QR kód pro načtení platby do bankovní aplikace:{/t}</td>
		<td align="left" style="{$cell_style}"><img src="cid:qrcode" width="200" height="200" alt="{t}QR kód{/t}" style="display: block; border: 0;"></td>
	</tr>
	{/if}
</mj-table>
<mj-spacer height="40px" />
