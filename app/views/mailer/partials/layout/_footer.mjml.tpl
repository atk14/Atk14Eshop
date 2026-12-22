		
		{assign eshop Store::FindByCode("eshop")}
		{assign stores Store::FindAll("visible AND (code IS NULL OR code!='eshop')",[])}
		{assign email $region->getEmail()}
		{assign phone_number "app.contact.phone"|system_parameter|replace:' ':''|replace:".":""}
		
		{* icon color variants: "dark" | "light" | "color" *}
		{if !$social_icons_theme}
			{assign social_icons_theme "dark"}
		{/if}
		
		<mj-section>
			<mj-column>
				<mj-spacer></mj-spacer>
			</mj-column>
		</mj-section>

		{*
		 * Contact and social links are side by side when there is enough space, otherwise they are stacked.
		 * It works without the <style> element, see the explanation in partials/_order_item.mjml.tpl
		 * The class column-half is a fallback for clients not supporting calc().
		 *}
		{assign footer_column_style "display: inline-block; width: 100%; width: calc((480px - 100%) * 480); min-width: 50%; max-width: 100%; vertical-align: top;"}
		{assign footer_text_style "margin: 0 0 16px 0; font-size: 14px; line-height: 1.5; color: $footer_color;"}
		{assign footer_link_style "color: $footer_link_color; text-decoration: underline;"}
		<mj-section mj-class="footer" css-class="footer">
			<mj-column width="100%">
				<mj-table>
					<tr>
						<td align="left" style="font-size: 0;">
							<!--[if mso | IE]><table role="presentation" border="0" cellpadding="0" cellspacing="0" width="550"><tr><td width="275" valign="top"><![endif]-->
							<div class="column-half" style="{$footer_column_style}">
								<p style="{$footer_text_style}">
									<a href="{!$region->getDefaultUrl()}" style="{$footer_link_style}">{$region->getApplicationOfficialName()}</a><br>
									{if $eshop}
									{$eshop->getAddressStreet()}<br>
									{if $eshop->getAddressStreet2()}
									{$eshop->getAddressStreet2()}<br>
									{/if}
									{$eshop->getAddressZip()} {$eshop->getAddressCity()}<br>
									{/if}
								</p>
								<p style="{$footer_text_style}">
									{t}E-mail:{/t} <a href="mailto:{$email}" style="{$footer_link_style}">{$email}</a>
									{if $phone_number}
										<br>
										{t}Tel:{/t} <a href="tel:{$phone_number}" style="{$footer_link_style}">{"app.contact.phone"|system_parameter|display_phone}</a>
									{/if}
								</p>
							</div>
							<!--[if mso | IE]></td><td width="275" valign="top"><![endif]-->
							<div class="column-half" style="{$footer_column_style}">
								{foreach [
									"facebook" => ["Facebook","facebook"],
									"instagram" => ["Instagram","instagram"],
									"linkedin" => ["LinkedIn","linkedin"],
									"pinterest" => ["Pinterest","pinterest"],
									"snapchat" => ["Snapchat","snapchat"],
									"twitter" => ["X","x"],
									"vimeo" => ["Vimeo","vimeo"],
									"youtube" => ["YouTube","youtube"],
									"soundcloud" => ["SoundCloud","soundcloud"]
								] as $social_code => $social}
								{assign social_url "app.contact.social.$social_code"|system_parameter}
								{if $social_url}
								<table role="presentation" border="0" cellpadding="0" cellspacing="0">
									<tr>
										<td width="20" style="padding: 9px;"><a href="{$social_url}" target="_blank"><img src="{$site_url}public/dist/images/socialicons--mailing/{$social_icons_theme}/png/{$social[1]}.png" alt="" width="20" height="20" style="display: block; border: 0;"></a></td>
										<td style="font-size: 16px; line-height: 1.25;"><a href="{$social_url}" target="_blank" style="color: {$footer_link_color}; text-decoration: none;">{$social[0]}</a></td>
									</tr>
								</table>
								{/if}
								{/foreach}
							</div>
							<!--[if mso | IE]></td></tr></table><![endif]-->
						</td>
					</tr>
				</mj-table>
			</mj-column>
		</mj-section>

		<mj-section mj-class="footer-bottom">
			<mj-column>
				<mj-divider mj-class="footer-divider" padding-bottom="0"></mj-divider>
				<mj-navbar mj-class="footer-navbar">
				{foreach [
					"terms_and_conditions",
					"privacy_policy"
				] as $code}
					{assign page Page::GetInstanceByCode($code)}
					{if $page && $page->isVisible()}
						<mj-navbar-link href="{$page|link_to_page:"with_hostname"}" mj-class="footer-navbar-link">{$page->getTitle()}</mj-navbar-link>
					{/if}
				{/foreach}
				</mj-navbar>
			</mj-column>
		</mj-section>
