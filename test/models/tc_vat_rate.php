<?php
/**
 * @fixture regions
 * @fixture foreign_vat_rates
 */
class TcVatRate extends TcBase {

	function test_GetVatPercentForCountry(){
		$cz = VatRate::GetVatPercentForCountry("CZ");
		$this->assertEquals(21.0,$cz["standard"]);
		$this->assertEquals(12.0,$cz["reduced"]);
		$this->assertEquals(0.0,$cz["second_reduced"]);

		$de = VatRate::GetVatPercentForCountry("DE");
		$this->assertEquals(19.0,$de["standard"]);
		$this->assertEquals(7.0,$de["reduced"]);
		$this->assertNull($de["second_reduced"]);

		$dk = VatRate::GetVatPercentForCountry("DK");
		$this->assertEquals(25.0,$dk["standard"]);
		$this->assertNull($dk["reduced"]);
		$this->assertNull($dk["second_reduced"]);
	}

	function test_GetCorrespondingVatPercentForCountry(){
		// ceska zeme -- beze zmeny
		$this->assertEquals(21.0,VatRate::GetCorrespondingVatPercentForCountry(21.0,"CZ"));
		$this->assertEquals(21.0,VatRate::GetCorrespondingVatPercentForCountry(21.0,null));

		// standardni/snizena sazba se mapuje na odpovidajici uroven dane zeme
		$this->assertEquals(19.0,VatRate::GetCorrespondingVatPercentForCountry(21.0,"DE"));
		$this->assertEquals(7.0,VatRate::GetCorrespondingVatPercentForCountry(12.0,"DE"));

		// DE nema vlastni "second_reduced" sazbu, pouzije se nejblizsi vyssi uroven (reduced)
		$this->assertEquals(7.0,VatRate::GetCorrespondingVatPercentForCountry(0.0,"DE"));

		// GB ma vsechny 3 urovne vcetne nulove
		$this->assertEquals(20.0,VatRate::GetCorrespondingVatPercentForCountry(21.0,"GB"));
		$this->assertEquals(5.0,VatRate::GetCorrespondingVatPercentForCountry(12.0,"GB"));
		$this->assertEquals(0.0,VatRate::GetCorrespondingVatPercentForCountry(0.0,"GB"));

		// DK ma jen standardni sazbu -- vsechno se mapuje na ni
		$this->assertEquals(25.0,VatRate::GetCorrespondingVatPercentForCountry(21.0,"DK"));
		$this->assertEquals(25.0,VatRate::GetCorrespondingVatPercentForCountry(12.0,"DK"));
		$this->assertEquals(25.0,VatRate::GetCorrespondingVatPercentForCountry(0.0,"DK"));

		// neznama zeme (zadny zaznam ve foreign_vat_rates) -- povazuje se za tuzemskou, sazba se nemeni
		$this->assertEquals(21.0,VatRate::GetCorrespondingVatPercentForCountry(21.0,"XX"));
	}

	function test_GetVatRatesDataForCountry(){
		$data = VatRate::GetVatRatesDataForCountry("DE");
		$this->assertEquals("DE",$data["country"]);
		$this->assertEquals(19.0,$data["rates"]["standard"]);
		$this->assertEquals(7.0,$data["rates"]["reduced"]);
	}

	function test_ResolveCountry(){
		// kod zeme (nebo NULL) projde beze zmeny
		$this->assertEquals("DE",VatRate::ResolveCountry("DE"));
		$this->assertNull(VatRate::ResolveCountry(null));

		// basket/objednavka -- zeme se zjisti volanim getVatCountry()
		$sk_basket = Basket::GetDummyBasket($this->regions["SK"]);
		$this->assertEquals("SK",VatRate::ResolveCountry($sk_basket));
	}

	function test_foreignVatRatesAreManagedOnlyThroughMigrations(){
		// zahranicni sazby jsou v samostatne tabulce, nejsou Rankable/Translatable
		// a vubec se neobjevuji v adminu (viz VatRatesController::index())
		$de = ForeignVatRate::FindFirst("country","DE","rate_level","standard");
		$this->assertEquals(19.0,$de->getVatPercent());

		$default = VatRate::GetInstanceByCode("default");
		$this->assertTrue($default->isDeletable()==false); // "default" nejde smazat nikdy
	}
}
