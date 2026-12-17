		// Custom fonts
		<mj-font href="{$font_stack}" name="{$font_name}"></mj-font>
		// CSS styles for HTML (mostly used inside mjml-text tags)
		<mj-style inline="inline">
			a {
				color: {$link_color};
			}
			.bodycolor {
				color: {$text_color};
				text-decoration:none;
			}
			a.muted {
				color: #666;
				text-decoration:none;
			}
			p {
				margin: 0 0 16px 0;
			}
			p.compact {
				margin-bottom: 4px;
			}
			p.small {
				font-size: 14px;
			}
			p.nomargin {
				margin-bottom: 0
			}
			p.item-price {
				text-align: right;
			}
			.currency-main {
				font-size: 16px;
				font-weight: bold;
			}
			.product-card .currency-main {
				color: {$primary_color};
			}
			.title {
				font-size: 18px;
				font-weight: bold;
			}
			.footertext {
				color: {$footer_color};
			}
			.footertext a {
				color: {$footer_link_color};
				text-decoration: underline;
			}
		</mj-style>
		// Rules that cannot be inlined (e.g. :hover, @media); !important is needed to override inlined styles
		<mj-style>
			a.bodycolor:hover, a.muted:hover {
				text-decoration:underline !important;
				color: {$link_color} !important;
			}
			/* Thunderbird needs its own copy of these rules, see notify_order_creation.mjml.tpl */
			@media only screen and (min-width:480px) {
				.order-item__image {
					width: 14% !important;
				}
				.order-item__text {
					width: 61% !important;
				}
				.order-item__price {
					width: 25% !important;
				}
				.column-half {
					width: 50% !important;
				}
			}
		</mj-style>
		<mj-attributes>
			// General styles for MJML tags
			
			<mj-body background-color="{$bg_color}" />
			<mj-all font-family="{$font_stack}" font-size="16px" line-height="1.25"  color="{$text_color}" />
			<mj-spacer height="40px" />
			<mj-divider border-color="#999" border-width="1px" padding-left="25px" padding-right="25px" />
			<mj-section padding-top="0" padding-bottom="0" />
			<mj-button background-color="{$primary_color}" color="{$button_color}"  font-weight="bold" />
			
			// for development
			
			<!--
			<mj-wrapper border="1px dotted fuchsia" />
			<mj-spacer container-background-color="beige" />
			<mj-section border="1px dotted aqua" />
			/-->
			
			// MJML classes for MJML tags with mj-class attributes
			
			// header
			<mj-class name="header" background-color="{$brand_color}" text-align="center" full-width="full-width" padding="0" />
			// main content
			<mj-class name="bodytext" line-height="1.5" />
			<mj-class name="smalltext" color="{$text_color}" font-size="14px" line-height="1.5" />
			<mj-class name="header__logo" width="103px" height="40px" />
			// footer
			<mj-class name="footer" full-width="full-width" background-color="{$footer_bgcolor}" font-size="16px" line-height="1.25" padding-top="16px" />
			<mj-class name="footer-bottom" full-width="full-width" background-color="{$footer_bgcolor}" font-size="16px" line-height="1.25" />
			<mj-class name="footertext" color="{$footer_color}" font-size="14px" line-height="1.5" />
			<mj-class name="footer-navbar-link" color="{$footer_link_color}" font-size="14px" line-height="1.25" text-transform="none" text-decoration="underline" />
			<mj-class name="footer-navbar" padding="0 15px 0 15px" align="left" />
			<mj-social-element color="{$footer_link_color}" />
			<mj-class name="footer-divider" border-color="{$footer_bgcolor|contrast_text_color:$footer_color:"#ffffff":160}" />
			// divider
			<mj-class name="thin" border-color="#999" border-width="1px" padding="0 25px" />
			// buttons
			<mj-class name="button-cta--big" font-size="20px"/>
			<mj-class name="button-cta--small" padding="0 0 0 0"/>
			// order detail
			<mj-class name="order-overview" full-width="full-width" background-color="white" />
			<mj-class name="order-item" />
			<mj-class name="product-card" padding-bottom="20px" />
			// voucher
			<mj-class name="voucher" full-width="full-width" background-color="{$brand_color}" />
			// columns
			<mj-class name="column-half" width="50%" />
			// zero vertical padding
			<mj-class name="compact" padding-top="0" padding-bottom="0" />

			// test
			{*<mj-class name="test" color="red" font-size="30px" />
      <mj-column background-color="yellow" />*}

		</mj-attributes>
