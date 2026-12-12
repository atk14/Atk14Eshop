<?php
/**
 *
 * @fixture payment_methods
 * @fixture regions
 * @fixture foreign_vat_rates
 */
class TcPaymentMethod extends TcBase {

	function test(){
		$cod = $this->payment_methods["cash_on_delivery"];

		$this->assertEquals(79.0,$cod->getPriceInclVat());
		$this->assertEquals(75.238095,$cod->getPrice());
		$this->assertEquals(5.0,$cod->getVatPercent());
	}

	/**
	 * [Zahranicni sazby DPH] cena bez DPH zustava pro zahranicni zemi fixni (velkoobchodni basis,
	 * default, viz regions.vat_basis/Region::fixedPriceIsInclVat()), cena s DPH se pro danou zemi
	 * dopocita podle jeji skutecne sazby.
	 */
	function test_getPrice_forCountry(){
		$cod = $this->payment_methods["cash_on_delivery"];

		$de_vat_percent = VatRate::GetCorrespondingVatPercentForCountry(5.0,"DE");

		$this->assertEquals(75.238095,$cod->getPrice("DE")); // bez DPH beze zmeny
		$this->assertEquals(ApplicationHelpers::AddVat(75.238095,$de_vat_percent),$cod->getPriceInclVat("DE"));

		// misto kodu zeme lze predat rovnou basket (nebo objednavku) -- zeme se zjisti volanim getVatCountry()
		$sk_basket = Basket::GetDummyBasket($this->regions["SK"]);
		$this->assertEquals($cod->getPriceInclVat("SK"),$cod->getPriceInclVat($sk_basket));
	}

	function test_isOnlineMethod(){
		$pm = PaymentMethod::CreateNewRecord([
		]);
		$this->assertEquals(false,$pm->isOnlineMethod());

		$pg = PaymentGateway::CreateNewRecord([
			"id" => 100,
			"code" => "testing"
		]);
		$pm->s("payment_gateway_id",$pg);
		$this->assertEquals(true,$pm->isOnlineMethod());
	}

	function test_getPaymentGatewayConfig(){
		$this->assertEquals(["payment_method" => "card"],$this->payment_methods["credit_card"]->getPaymentGatewayConfig());
		$this->assertEquals([],$this->payment_methods["bank_transfer"]->getPaymentGatewayConfig());
	}
}
