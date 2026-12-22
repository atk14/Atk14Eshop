<?php
/**
 *
 * @fixture regions
 */
class TcRegion extends TcBase {

	function test(){
		foreach(["app.contact.email","app.name","app.name.short"] as $code){
			if($sp = SystemParameter::GetInstanceByCode($code)){
				$sp->destroy();
			}
		}

		$region = Region::CreateNewRecord([
			"code" => "TEST",
			"languages" => '["cs","en"]',
		]);
		//
		$this->assertEquals(ATK14_APPLICATION_NAME,$region->getApplicationName());
		$this->assertEquals(ATK14_APPLICATION_NAME,$region->getApplicationLongName());
		$this->assertEquals(DEFAULT_EMAIL,$region->getEmail());

		// testing Region::getLanguages()
		$langs = $region->getLanguages();
		$this->assertEquals(2,sizeof($langs));
		$this->assertEquals("cs",$langs[0]->getId());
		$this->assertEquals("en",$langs[1]->getId());
		//
		$langs = $region->getLanguages(array("as_objects" => true));
		$this->assertEquals(array("cs","en"),$langs);

		foreach([
			"app.contact.email" => "john@test.com",
			"app.name" => "TEST NAME",
			"app.name.official" => "TEST OFFICIAL NAME",
			"app.name.short" => "TEST SHORT NAME",
			"app.name.yours" => "TEST YOURS NAME"
		] as $code => $content){
			if($sp = SystemParameter::GetInstanceByCode($code)){
				$sp->s([
					"system_parameter_type_id" => SystemParameterType::FindByCode("string"),
					"content" => $content,
				]);
				continue;
			}
			SystemParameter::CreateNewRecord([
				"code" => $code,
				"system_parameter_type_id" => SystemParameterType::FindByCode("string"),
				"content" => $content,
			]);
		}
		//
		$this->assertEquals("TEST NAME",$region->getApplicationName());
		$this->assertEquals("TEST OFFICIAL NAME",$region->getApplicationLongName());
		$this->assertEquals("TEST OFFICIAL NAME",$region->getApplicationOfficialName());
		$this->assertEquals("TEST YOURS NAME",$region->getApplicationYoursName());
		$this->assertEquals("john@test.com",$region->getEmail());

		$region->s([
			"application_name_en" => "Test_name_en",
			"application_name_cs" => "Test_name_cs",

			"application_long_name_en" => "Test_long_name_en",
			"application_long_name_cs" => "Test_long_name_cs",

			"application_yours_name_en" => "Test_yours_name_en",
			"application_yours_name_cs" => "Test_yours_name_cs",

			"email" => "test@email.com",
		]);
		//
		$this->assertEquals("Test_name_en",$region->getApplicationName());
		$this->assertEquals("Test_long_name_en",$region->getApplicationLongName());
		$this->assertEquals("Test_long_name_en",$region->getApplicationOfficialName());
		$this->assertEquals("Test_yours_name_en",$region->getApplicationYoursName());
		$this->assertEquals("test@email.com",$region->getEmail());

		$lang = "cs";
		Atk14Locale::Initialize($lang);

		$this->assertEquals("Test_name_cs",$region->getApplicationName());
		$this->assertEquals("Test_long_name_cs",$region->getApplicationLongName());
		$this->assertEquals("Test_long_name_cs",$region->getApplicationOfficialName());
		$this->assertEquals("Test_yours_name_cs",$region->getApplicationYoursName());

		$this->assertEquals("Test_name_en",$region->getApplicationName("en"));
		$this->assertEquals("Test_long_name_en",$region->getApplicationLongName("en"));
		$this->assertEquals("Test_long_name_en",$region->getApplicationOfficialName("en"));
		$this->assertEquals("Test_yours_name_en",$region->getApplicationYoursName("en"));

		$lang = "en";
		Atk14Locale::Initialize($lang);
	}

	function test_GetCountries(){
		$default = Region::GetInstanceByCode("DEFAULT");
		$default->s("invoice_countries",'["CZ"]');
		Cache::Clear();

		// delivery
		$countries = Region::GetDeliveryCountriesFromAllRegions();
		$this->assertEquals(["CZ","SK","DE","AT","HU","PL","BE","FR","NL","EE","IT","LV","LT","IE","SI","BG","FI","RO","SE","PT","ES","DK","GR"],$countries);
		$countries = Region::GetDeliveryCountriesFromActiveRegions();
		$this->assertEquals(["CZ","SK","DE","AT","HU","PL","BE","FR","NL","EE","IT","LV","LT","IE","SI","BG","FI","RO","SE","PT","ES","DK","GR"],$countries);

		// invoice
		$countries = Region::GetInvoiceCountriesFromAllRegions();
		$this->assertEquals(["CZ","SK","DE","AT","HU","PL","BE","FR","NL","EE","IT","LV","LT","IE","SI","BG","FI","RO","SE","PT","ES","DK","GR"],$countries);
		$countries = Region::GetInvoiceCountriesFromActiveRegions();
		$this->assertEquals(["CZ","SK","DE","AT","HU","PL","BE","FR","NL","EE","IT","LV","LT","IE","SI","BG","FI","RO","SE","PT","ES","DK","GR"],$countries);


		$this->regions["EU"]->s("active",false);
		Cache::Clear();

		// delivery
		$countries = Region::GetDeliveryCountriesFromAllRegions();
		$this->assertEquals(["CZ","SK","DE","AT","HU","PL","BE","FR","NL","EE","IT","LV","LT","IE","SI","BG","FI","RO","SE","PT","ES","DK","GR"],$countries);
		$countries = Region::GetDeliveryCountriesFromActiveRegions();
		$this->assertEquals(["CZ","SK"],$countries);

		// invoice
		$countries = Region::GetInvoiceCountriesFromAllRegions();
		$this->assertEquals(["CZ","SK","DE","AT","HU","PL","BE","FR","NL","EE","IT","LV","LT","IE","SI","BG","FI","RO","SE","PT","ES","DK","GR"],$countries);
		$countries = Region::GetInvoiceCountriesFromActiveRegions();
		$this->assertEquals(["CZ","SK"],$countries);

		$this->regions["EU"]->s("invoice_countries",null); // no limit
		Cache::Clear();

		$countries = Region::GetInvoiceCountriesFromAllRegions();
		$this->assertEquals(null,$countries);

		$countries = Region::GetInvoiceCountriesFromActiveRegions();
		$this->assertEquals(["CZ","SK"],$countries);

		$this->regions["CR"]->s("invoice_countries",null); // no limit
		Cache::Clear();

		$countries = Region::GetInvoiceCountriesFromActiveRegions();
		$this->assertEquals(null,$countries);
	}

	function test_GetDefaultValueForRegionsColumn(){
		$this->assertEquals('{"DEFAULT":true,"CZECHOSLOVAKIA":true,"CR":true,"SK":true,"EU":true}',Region::GetDefaultValueForRegionsColumn());
	}

	function test_getShortName(){
		$this->assertEquals("CSK",$this->regions["czechoslovakia"]->getShortName());
		$this->assertEquals("ČSR",$this->regions["czechoslovakia"]->getShortName("cs"));
		$this->assertEquals("CSK",$this->regions["czechoslovakia"]->getShortName("en"));

		$this->regions["czechoslovakia"]->s([
			"short_name_cs" => null,
			"short_name_en" => null,
		]);

		$this->assertEquals("Czechoslovakia",$this->regions["czechoslovakia"]->getShortName());
		$this->assertEquals("Československo",$this->regions["czechoslovakia"]->getShortName("cs"));
		$this->assertEquals("Czechoslovakia",$this->regions["czechoslovakia"]->getShortName("en"));
	}

	function test_getShortcut(){
		$region = Region::CreateNewRecord([
			"code" => "NEVER",
			"name_en" => "Neverland",
			"name_cs" => "Nikdosvět",
		]);
		$this->assertEquals("NEV",$region->getShortcut());
		$this->assertEquals("NIK",$region->getShortcut("cs"));

		$region->s([
			"short_name_en" => "Neve",
			"short_name_cs" => "Nikd",
		]);
		$this->assertEquals("Neve",$region->getShortcut());
		$this->assertEquals("Nikd",$region->getShortcut("cs"));
	}

	function test_getDefaultDomain(){
		$eu = $this->regions["EU"];
		$this->assertEquals("www.example.eu",$eu->getDefaultDomain());
		$this->assertEquals("http://www.example.eu/",$eu->getDefaultUrl());

		$sk = $this->regions["SK"];
		$this->assertEquals("www.example.sk",$sk->getDefaultDomain());
		$this->assertEquals("http://www.example.sk/",$sk->getDefaultUrl());

		$cr = $this->regions["CR"];
		$this->assertEquals(ATK14_HTTP_HOST,$cr->getDefaultDomain());
		$this->assertEquals("http://".ATK14_HTTP_HOST."/",$cr->getDefaultUrl());
	}

	/**
	 * regions.vat_basis ("excl_vat"/"incl_vat") rika, jestli je pro zakazniky daneho regionu fixni
	 * cena bez DPH (velkoobchodni chovani, default) nebo s DPH (maloobchodni) --
	 * viz PriceFinder::fixedPriceIsInclVat(), ktere tuhle hodnotu pro konkretni basket/objednavku
	 * jen prebira (Basket::getPriceFinder()).
	 */
	function test_fixedPriceIsInclVat(){
		// default (migrace) -- velkoobchodni chovani beze zmeny
		$this->assertEquals("excl_vat",$this->regions["EU"]->getVatBasis());
		$this->assertFalse($this->regions["EU"]->fixedPriceIsInclVat());

		$retail_region = Region::CreateNewRecord([
			"code" => "RETAIL",
			"vat_basis" => "incl_vat",
		]);
		$this->assertTrue($retail_region->fixedPriceIsInclVat());

		$retail_region->s("vat_basis","excl_vat");
		$this->assertFalse($retail_region->fixedPriceIsInclVat());
	}

	function test_GetRegionByDomain(){
		$region = Region::GetRegionByDomain("www.example.sk");
		$this->assertEquals("SK",$region->getCode());

		$region = Region::GetRegionByDomain("example.eu");
		$this->assertEquals("EU",$region->getCode());

		$this->assertEquals(null,Region::GetRegionByDomain("www.unknown-domain.com"));

		// If there is more than one region with the same domain,
		// no region will be returned.
		Region::CreateNewRecord([
			"code" => "SK2",
			"domains" => '["www.example.sk","example.sk"]'
		]);

		$this->assertEquals(null,Region::GetRegionByDomain("www.example.sk"));
		$this->assertEquals(null,Region::GetRegionByDomain("example.sk"));
	}
}
