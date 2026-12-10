<?php
/**
 * Either some parts of ATK14 system (i.e. mailing subsystem) or some third party libs
 * could be configured by constants or variables.
 * 
 * This file is the right place to do such configuration.
 *
 * You can inspect all ATK14 application`s constants in atk14/default_settings.php
 * 
 * All the application constants should be inspected by calling:
 *	$ ./scripts/dump_settings
 * 
 * A certain constant should be inspected this way:
 *	$ ./scripts/dump_settings DEFAULT_EMAIL
 */

definedef("DEFAULT_EMAIL","your@email.com");
definedef("ATK14_ADMIN_EMAIL",DEFAULT_EMAIL); // the address for sending error reports and so on...

definedef("ATK14_APPLICATION_NAME","ATK14 Eshop");
definedef("ATK14_APPLICATION_DESCRIPTION","Yet another application running on ATK14 Framework");

definedef("ATK14_HTTP_HOST",PRODUCTION ? "eshop.atk14.net" : "atk14eshop.localhost");

date_default_timezone_set('Europe/Prague');

definedef("USING_BOOTSTRAP4",true);
definedef("USING_FONTAWESOME",true);

definedef("REDIRECT_TO_SSL_AUTOMATICALLY",PRODUCTION);

// Automatic redirection to the ATK14_HTTP_HOST
definedef("REDIRECT_TO_CORRECT_HOSTNAME_AUTOMATICALLY",false);

// If you don't want to let users to register freely (e.g. your app is an closed alpha),
// set the constant INVITATION_CODE_FOR_USER_REGISTRATION.
// See app/forms/users/create_new_form.php for more info
// definedef("INVITATION_CODE_FOR_USER_REGISTRATION","some great secret");

// Or if you don't want to let users to register at all, set USER_REGISTRATION_ENABLED to false.
definedef("USER_REGISTRATION_ENABLED",true);

definedef("PUPIQ_API_KEY","101.DemoApiKeyForAccountWithLimitedFunctions");
definedef("PUPIQ_HTTPS",REDIRECT_TO_SSL_AUTOMATICALLY);
//
definedef("WEBP_FORMAT_SUPPORTED",true);

definedef("ARTICLE_BODY_MAX_WIDTH",825);

definedef("SIGN_UP_FOR_NEWSLETTER_ENABLED",true);

definedef("CONSIDER_GENDER_ID_FIELD",true);

definedef("ALLOW_STATE_IN_ADDRESS",false);

// == hCaptcha ==
// If these two constant are properly defined (see https://github.com/atk14/HcaptchaField#installation),
// the hcaptcha field is being automatically added into the contact form...
// define("HCAPTCHA_SITE_KEY","");
// define("HCAPTCHA_SECRET_KEY","");

// == reCAPTCHA ==
// Or if these two constant are properly defined (see https://github.com/atk14/RecaptchaField#installation),
// the re-captcha field is being automatically added into the contact form.
// define("RECAPTCHA_SITE_KEY","");
// define("RECAPTCHA_SECRET_KEY","");

// Hreflang tags in <head>
// Set to false to disable hreflang tags completely (e.g. during translation rollout)
definedef("HREFLANG_ENABLED",true);
// Language codes to exclude from hreflang, e.g. ["sk"] while Slovak version is being prepared
definedef("HREFLANG_DISABLED_LANGS",[]);

// Google Analytics tracking code,
// see app/views/shared/trackers/google/_analytics.tpl and app/layouts/default.tpl.
// definedef("GOOGLE_ANALYTICS_TRACKING_ID","UA-123456789-1");
// definedef("GOOGLE_TAG_MANAGER_CONTAINER_ID","GTM-ZY123X5");
// verification code for Search Console. Can contain single vewrification code or list of comma separated codes.
// definedef("GOOGLE_SITE_VERIFICATION_META_TAG_CONTENT","54adbd14ea7dbfb62bf160daa26df126,d41d8cd98f00b204e9800998ecf8427e,...");

definedef("TEXTMIT_API_KEY","123.aaa.bbb.ccc...");

// Temporary files uploads (these settings effects use of AsyncFileField)
// definedef("TEMPORARY_FILE_UPLOADS_ENABLED",true);
// definedef("TEMPORARY_FILE_UPLOADS_DIRECTORY",__DIR__ . "/../tmp/temporary_file_uploads/");
// definedef("TEMPORARY_FILE_UPLOADS_MAX_FILESIZE",512 * 1024 * 1024); // 512MB
// definedef("TEMPORARY_FILE_UPLOADS_MAX_AGE", 2 * 60 * 60); // 2 hours

definedef("CATALOG_ID_REGEXP",'/^[0-9A-Z_.\/-]{1,}$/i'); // see app/fields/catalog_id_field.php
definedef("CATALOG_ID_AUTO_UPPERIZE",true);

definedef("INTERNAL_PRICE_DECIMALS",6);

definedef("DEFAULT_PRICELIST","default");
definedef("DEFAULT_BASE_PRICELIST","base");

definedef("SAME_BASKET_IN_ALL_REGIONS",true);

definedef("DATA_DIRECTORY",__DIR__ . "/../data/");

definedef("DIGITAL_CONTENTS_DIRECTORY",DATA_DIRECTORY . "/digital_contents/");

definedef("PAYMENT_QR_CODES_ENABLED",true);

definedef("SIDEBAR_MENU_ENABLED",false);

// Hreflang tags in <head>
// Set to false to disable hreflang tags completely (e.g. during translation rollout)
definedef("HREFLANG_ENABLED",true);
// Language codes to exclude from hreflang, e.g. ["sk"] while Slovak version is being prepared
definedef("HREFLANG_DISABLED_LANGS",[]);

definedef("TECHNICAL_SPECIFICATION_KEY_CREATION_ENABLED",true);

definedef("OFFER_BANK_TRANSFER_IF_ONLINE_TRANSACTION_FAILS",true);

definedef("PRODUCT_CAN_BE_ORDERED_FROM_CARD_LIST",false);

// To enable the "Online payment via testing payment gateway" payment method, a proper API Key for the Testing Payment Gateway must be defined
// definedef("TEST_PAYMENT_GATEWAY_API_KEY","10.atk14eshop.kbjQB83v9ylSV4L7D0cmgKfEGrNuie5o");

// The SessionStorer's check cookie is disabled here.
// A cookie from CookieConsent is set automatically in ApplicationBaseController. This cookie acts like a check cookie.
definedef("SESSION_STORER_COOKIE_NAME_CHECK","");

// Map tiles provider ("mapycz" or "osm") and its API key if needed
definedef("MAP_TILES_PROVIDER", "osm");
definedef("MAP_TILES_API_KEY", "");

definedef("INVOICES_ENABLED",false);
definedef("INVOICES_DIRECTORY",__DIR__ . "/../data/invoices/");

definedef("CUSTOMER_REVIEWS_ENABLED",false);
definedef("CUSTOMER_REVIEWS_AUTOMATIC_PUBLICATION",true);

definedef("PRODUCT_RECOMMENDATIONS_ENABLED",true);

// Kod tuzemske zeme (jejiz sazby DPH jsou ve vat_rates). Pouziva se jen jako popisek pri
// ukladani snapshotu sazeb pro domaci/historicke objednavky, kde zeme zakaznika neni znama
// (Order::getVatRatesData(), Basket::createOrder()) -- samotne dohledani sazby pro danou zemi
// (VatRate::GetVatPercentForCountry()/GetCorrespondingVatPercentForCountry()) uz tuto konstantu
// nepotrebuje, staci mu, ze pro tuzemsko neexistuje zadny zaznam ve foreign_vat_rates.
definedef("DEFAULT_VAT_COUNTRY","CZ");

// Ktera z cen (bez/s DPH) je fixni/nativni a ktera se pro zahranicni zemi teprve dopocitava --
// "excl_vat" (viz PriceFinder::VAT_BASIS_EXCL_VAT) nebo "incl_vat" (PriceFinder::VAT_BASIS_INCL_VAT),
// viz PriceFinder::DefaultVatBasis(). Nelze tu pouzit primo tridni konstantu -- v tomto bode
// zavadeni appky jeste neni k dispozici autoloading trid (viz atk14/load.php).
definedef("VAT_BASIS","excl_vat");
// definedef("VAT_BASIS_EU","incl_vat"); // Je mozne definovat VAT_BASIS pro konkretni region

if(DEVELOPMENT || TEST){
	// a place for development and testing environment settings

	ini_set("display_errors","1");
}

if(PRODUCTION){
	// a place for production environment settings

	if(php_sapi_name()!="cli"){
		ini_set("display_errors","0");
	}
}
