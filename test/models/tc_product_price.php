<?php
/**
 * 
 * @fixture products
 * @fixture pricelist_items
 * @fixture discounts
 * @fixture users
 * @fixture foreign_vat_rates
 */
class TcProductPrice extends TcBase {

	function test_getPriceBeforeDiscount(){
		$price_finder = PriceFinder::GetInstance($this->users["rambo"]);

		//

		$product_price = $price_finder->getPrice($this->products["popelin_s_oveckami"],100);

		$this->assertEquals(0.7388,$product_price->getUnitPrice());
		$this->assertEquals(73.88,$product_price->getPrice());
		$this->assertEquals(1.2314,$product_price->getUnitPriceBeforeDiscount());
		$this->assertEquals(123.14,$product_price->getPriceBeforeDiscount());
		$this->assertEquals(true,$product_price->discounted());

		$product_price_before_discount = $product_price->getProductPriceBeforeDiscount();
		$this->assertTrue(is_a($product_price_before_discount,"ProductPriceBeforeDiscount"));
		
		$this->assertEquals(1.2314,$product_price_before_discount->getUnitPrice());
		$this->assertEquals(1.49,$product_price_before_discount->getUnitPriceInclVat());
		$this->assertEquals(123.14,$product_price_before_discount->getPrice());
		$this->assertEquals(149.0,$product_price_before_discount->getPriceInclVat());
		$this->assertEquals(1.2314,$product_price_before_discount->getUnitPriceBeforeDiscount());
		$this->assertEquals(123.14,$product_price_before_discount->getPriceBeforeDiscount());
		$this->assertEquals(false,$product_price_before_discount->discounted());

		//

		$product_price = $price_finder->getPrice($this->products["wooden_button"],2);

		$this->assertEquals(false,$product_price->discounted());
		$this->assertEquals(null,$product_price->getProductPriceBeforeDiscount());
	}

	// [Zahranicni sazby DPH] PriceFinder vytvoreny pro konkretni zemi (viz Basket::getPriceFinder())
	// vraci ceny s DPH podle sazby teto zeme -- cena bez DPH zustava fixni/nativni.
	function test_getPrice_forCountry(){
		$sk_vat_percent = VatRate::GetCorrespondingVatPercentForCountry(21.0,"SK");
		$this->assertNotEquals(21.0,$sk_vat_percent);

		$price_finder = PriceFinder::GetInstance($this->users["rambo"],null,null,"SK");
		$this->assertEquals("SK",$price_finder->getCountry());

		// produkt bez slevy
		$product_price = $price_finder->getPrice($this->products["mint_tea"],1);
		$this->assertEquals(21.0,$product_price->getNativeVatPercent());
		$this->assertEquals($sk_vat_percent,$product_price->getVatPercent());
		$this->assertEquals(20.0,$product_price->getUnitPrice()); // cena bez DPH -- beze zmeny
		$this->assertEquals(24.6,$product_price->getUnitPriceInclVat()); // 20 * 1.23

		// produkt se slevou (40 %) -- cena bez DPH zustava fixni, sazba se aplikuje az nad ni.
		// getUnitPriceInclVat() se pocita stejnym zpusobem jako BasketOrOrderItem::getUnitPriceInclVat()
		// -- ze zaokrouhlene (na zobrazovaci presnost) ceny bez DPH, ne z nezaokrouhlene (0.7388 * 1.23
		// zaokrouhleno na 4 des. mista = 0.9087, ne 0.908777 jako pred zaokrouhlenim).
		$product_price = $price_finder->getPrice($this->products["popelin_s_oveckami"],100);
		$this->assertEquals(0.7388,$product_price->getUnitPrice());
		$this->assertEquals(0.9087,$product_price->getUnitPriceInclVat());
		$this->assertEquals(1.2314,$product_price->getUnitPriceBeforeDiscount());
		$this->assertEquals(1.5146,$product_price->getUnitPriceBeforeDiscountInclVat());

		$product_price_before_discount = $product_price->getProductPriceBeforeDiscount();
		$this->assertEquals(1.5146,$product_price_before_discount->getUnitPriceInclVat());

		// bez zadane zeme (PriceFinder::GetInstance() beze zmeny) zustava sazba nativni
		$price_finder_native = PriceFinder::GetInstance($this->users["rambo"]);
		$this->assertNull($price_finder_native->getCountry());
		$product_price_native = $price_finder_native->getPrice($this->products["mint_tea"],1);
		$this->assertEquals(21.0,$product_price_native->getVatPercent());
		$this->assertEquals(24.2,$product_price_native->getUnitPriceInclVat());
	}

	/**
	 * Zrcadlo test_getPrice_forCountry() pro PriceFinder::VAT_BASIS_INCL_VAT (maloobchodni basis,
	 * napr. dumlatek.cz) -- fixni je naopak cena s DPH, cena bez DPH se pro zahranicni zemi
	 * dopocitava.
	 */
	function test_getPrice_forCountry_inclVatBasis(){
		$sk_vat_percent = VatRate::GetCorrespondingVatPercentForCountry(21.0,"SK");
		$this->assertNotEquals(21.0,$sk_vat_percent);

		$price_finder = PriceFinder::GetInstance($this->users["rambo"],null,null,"SK",false,PriceFinder::VAT_BASIS_INCL_VAT);
		$this->assertEquals("SK",$price_finder->getCountry());
		$this->assertTrue($price_finder->fixedPriceIsInclVat());

		// produkt bez slevy -- cena s DPH zustava fixni (24.2 = nativni cena s DPH), cena bez DPH
		// se dopocita ze zaokrouhlene fixni ceny podle skutecne (slovenske) sazby.
		$product_price = $price_finder->getPrice($this->products["mint_tea"],1);
		$this->assertEquals(21.0,$product_price->getNativeVatPercent());
		$this->assertEquals($sk_vat_percent,$product_price->getVatPercent());
		$this->assertEquals(24.2,$product_price->getUnitPriceInclVat()); // cena s DPH -- beze zmeny
		$precision = $product_price->getUnit()->getUnitPriceRoundingPrecision($product_price->getCurrency());
		$this->assertEquals(round((24.2 / (100.0 + $sk_vat_percent)) * 100.0,$precision),$product_price->getUnitPrice());

		// pro domaci (nativni) sazbu je vysledek stejny jako u velkoobchodniho basis
		$price_finder_native = PriceFinder::GetInstance($this->users["rambo"],null,null,null,false,PriceFinder::VAT_BASIS_INCL_VAT);
		$product_price_native = $price_finder_native->getPrice($this->products["mint_tea"],1);
		$this->assertEquals(20.0,$product_price_native->getUnitPrice());
		$this->assertEquals(24.2,$product_price_native->getUnitPriceInclVat());
	}

	/**
	 * [Zahranicni sazby DPH] Cenik s contains_prices_without_vat=FALSE (tedy "price" v DB uz je
	 * s DPH, viz pricelist_1 ve fixture pricelists.yml) -- cena bez DPH se z ni dopocita pomoci
	 * nativni (ceske) sazby a zustava fixni bez ohledu na zemi zakaznika; cena s DPH se pro jinou
	 * zemi dopocita znovu podle jeji sazby.
	 */
	function test_getPrice_withVatIncludedPricelist(){
		// "green_tea" (21% DPH) nema ve fixture vlastni pricelist_item, pridame si vlastni
		// testovaci radek s kulatym cislem pro prehlednost: 121,00 s DPH -> 100,00 bez DPH.
		PricelistItem::CreateNewRecord([
			"pricelist_id" => 1, // "pricelist_1", contains_prices_without_vat=FALSE
			"product_id" => $this->products["green_tea"],
			"price" => 121.00,
		]);
		Cache::Clear();

		$sk_vat_percent = VatRate::GetCorrespondingVatPercentForCountry(21.0,"SK");
		$this->assertNotEquals(21.0,$sk_vat_percent); // sanity check

		$price_finder_cz = PriceFinder::GetInstance($this->users["rambo"]);
		$price_finder_sk = PriceFinder::GetInstance($this->users["rambo"],null,null,"SK");

		$price_cz = $price_finder_cz->getPrice($this->products["green_tea"],1);
		$price_sk = $price_finder_sk->getPrice($this->products["green_tea"],1);

		// cena bez DPH je vzdy 100.0, nezavisi na zemi
		$this->assertEquals(100.0,$price_cz->getUnitPrice());
		$this->assertEquals(100.0,$price_sk->getUnitPrice());

		// cena s DPH se ale lisi podle sazby zeme
		$this->assertEquals(121.0,$price_cz->getUnitPriceInclVat());
		$this->assertEquals(round(100.0 * (1.0 + $sk_vat_percent / 100.0),4),$price_sk->getUnitPriceInclVat());
		$this->assertNotEquals($price_cz->getUnitPriceInclVat(),$price_sk->getUnitPriceInclVat());
	}
}
