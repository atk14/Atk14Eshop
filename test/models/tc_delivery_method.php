<?php
/**
 *
 * @fixture stores
 * @fixture delivery_methods
 * @fixture delivery_method_country_specifications
 * @fixture regions
 * @fixture foreign_vat_rates
 */
class TcDeliveryMethod extends TcBase {

	function test_getEmailDescription(){
		$store = Cache::Get("Store",$this->stores["test"]);

		$dm = DeliveryMethod::CreateNewRecord([
			"personal_pickup" => true,
			"personal_pickup_on_store_id" => $store,
			"description_en" => "Description",
			"email_description_en" => "",
		]);
		$this->assertEquals("Testing store, Street, 111 00 City, opening hours: Monday: closed. Tuesday-Sunday: 10 AM - 6 PM.",$dm->getEmailDescription());

		$store->s("opening_hours_en","");
		$this->assertEquals("Testing store, Street, 111 00 City",$dm->getEmailDescription());

		$dm->s("personal_pickup",false);
		$this->assertEquals(null,$dm->getEmailDescription());

		$dm->s(["personal_pickup" => true, "personal_pickup_on_store_id" => null]);
		$this->assertEquals(null,$dm->getEmailDescription());

		$dm->s("personal_pickup_on_store_id",$store);
		$this->assertEquals("Testing store, Street, 111 00 City",$dm->getEmailDescription());

		$dm->s("email_description_en","Email description");
		$this->assertEquals("Email description",$dm->getEmailDescription());
	}

	function test_country_specifications(){
		$dpd = $this->delivery_methods["dpd"];

		$this->assertEquals("dpd_test",$dpd->getCode());
		$this->assertEquals(121.0,$dpd->getPriceInclVat());
		$this->assertEquals(100.0,$dpd->getPrice());
		$this->assertEquals(21.0,$dpd->getVatPercent());

		$this->assertEquals("dpd_test_slovakia",$dpd->getCode("SK"));
		$this->assertEquals(200.0,$dpd->getPriceInclVat("SK"));
		$this->assertEquals(190.47619,$dpd->getPrice("SK"));
		$this->assertEquals(5.0,$dpd->getVatPercent("SK"));

		$this->assertEquals("dpd_test",$dpd->getCode("CZ"));
		$this->assertEquals(121.0,$dpd->getPriceInclVat("CZ"));
		$this->assertEquals(100.0,$dpd->getPrice("CZ"));
		$this->assertEquals(21.0,$dpd->getVatPercent("CZ"));

		// [Zahranicni sazby DPH] misto kodu zeme lze predat rovnou basket (nebo objednavku) --
		// zeme se zjisti volanim getVatCountry()
		$sk_basket = Basket::GetDummyBasket($this->regions["SK"]);
		$this->assertEquals("SK",$sk_basket->getVatCountry());
		$this->assertEquals($dpd->getVatPercent("SK"),$dpd->getVatPercent($sk_basket));

		$by_agreement = $this->delivery_methods["by_agreement"];

		$this->assertTrue(is_null($by_agreement->getPriceInclVat()));
		$this->assertTrue(is_null($by_agreement->getPrice()));
		$this->assertEquals(21,$by_agreement->getVatPercent());

		//

		$this->assertEquals(121.0,$dpd->getLowestPriceInclVat());
		$this->assertEquals(100.0,$dpd->getLowestPrice());
		$this->assertEquals(200.0,$dpd->getHighestPriceInclVat());
		$this->assertEquals(190.47619,$dpd->getHighestPrice());

		$this->assertEquals(121.0,$dpd->getLowestPriceInclVat(["CZ","SK"]));
		$this->assertEquals(100.0,$dpd->getLowestPrice(["CZ","SK"]));
		$this->assertEquals(200.0,$dpd->getHighestPriceInclVat(["CZ","SK"]));
		$this->assertEquals(190.47619,$dpd->getHighestPrice(["CZ","SK"]));

		$this->assertEquals(121.0,$dpd->getLowestPriceInclVat(["CZ"]));
		$this->assertEquals(100.0,$dpd->getLowestPrice(["CZ"]));
		$this->assertEquals(121.0,$dpd->getHighestPriceInclVat(["CZ"]));
		$this->assertEquals(100.0,$dpd->getHighestPrice(["CZ"]));

		$this->assertEquals(200.0,$dpd->getLowestPriceInclVat(["SK"]));
		$this->assertEquals(190.47619,$dpd->getLowestPrice(["SK"]));
		$this->assertEquals(200.0,$dpd->getHighestPriceInclVat(["SK"]));
		$this->assertEquals(190.47619,$dpd->getHighestPrice(["SK"]));
	}

	/**
	 * [Zahranicni sazby DPH] Bez rucne nastavene vyjimky (DeliveryMethodCountrySpecification) se
	 * pro zahranicni zemi uplatni obecne mapovani sazby -- cena bez DPH zustava fixni (velkoobchodni
	 * basis, default, viz regions.vat_basis/Region::fixedPriceIsInclVat()), cena s DPH se pro danou
	 * zemi dopocita.
	 */
	function test_getPrice_forCountryWithoutSpecification(){
		$dpd = $this->delivery_methods["dpd"];

		$de_vat_percent = VatRate::GetCorrespondingVatPercentForCountry(21.0,"DE");
		$this->assertNotEquals(21.0,$de_vat_percent); // sanity check

		$this->assertEquals(100.0,$dpd->getPrice("DE")); // bez DPH beze zmeny
		$this->assertEquals(ApplicationHelpers::AddVat(100.0,$de_vat_percent),$dpd->getPriceInclVat("DE"));
		$this->assertNotEquals(121.0,$dpd->getPriceInclVat("DE")); // skutecne jina nez nativni castka
	}
}
