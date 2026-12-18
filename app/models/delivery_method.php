<?php
class DeliveryMethod extends ApplicationModel implements Rankable, Translatable {

	use TraitCodebook;
	use TraitRegions;

	/**
	 * - label - zobrazi se v nazvu option ve formulari
	 * - title - zahlavi v napovede
	 * - description - dalsi informace o obchode (oteviraci doba, moznosti platby apod.)
	 */
	static function GetTranslatableFields() {
		return array("label","title","description","email_description");
	}

	static function CreateNewRecord($values,$options = []){
		$values += array(
			"vat_rate_id" => VatRate::GetInstanceByCode("default"),
			"regions" => Region::GetDefaultValueForRegionsColumn(), 
		);

		return parent::CreateNewRecord($values,$options);
	}

	function isActive() {
		return $this->getActive();
	}

	/**
	 * Popis dorucovaci metody pro emailovou notifikaci
	 */
	function getEmailDescription(){
		$out = (string)parent::getEmailDescription();
		if(strlen($out)){ return $out; }
		//
		//$out = $this->getDescription();
		//if(strlen($out)){ return $out; }
		//
		if($this->personalPickup() && ($store = $this->getPersonalPickupOnStore())){
      $out = $store->getAddress(["with_name" => true, "connector" => ", "]);
      if(strlen($out) && $store->getOpeningHours()){
        $out .= ", ".sprintf(_("opening hours: %s"),$store->getOpeningHours());
      }
      $out = strip_tags($out);
      $out = h($out);
			return $out;
		}
	}

	function toString() {
		return (string)$this->getLabel();
	}

	function setRank($rank){
		return $this->_setRank($rank);
	}

	function getRequiredCustomerGroup(){
		return Cache::Get("CustomerGroup",$this->getRequiredCustomerGroupId());
	}

	function setPaymentMethods($payment_methods) {
		return ShippingCombination::SetPaymentMethodsForDeliveryMethod($this,$payment_methods);
	}

	function getPaymentMethodIds() {
		return ShippingCombination::GetPaymentMethodIdsForDeliveryMethod($this);
	}

	function getPaymentMethods() {
		$payment_ids = $this->getPaymentMethodIds();
		return PaymentMethod::GetInstanceById($payment_ids);
	}

	function personalPickup() {
		return $this->getPersonalPickup();
	}

	function getPersonalPickupOnStore() {
		return Cache::Get("Store",$this->getPersonalPickupOnStoreId());
	}

	/**
	 * Je tento zpusob doruceni "virtualni", tj. nejde o fyzicke doruceni zbozi
	 * (napr. zaslani odkazu ke stazeni digitalniho obsahu)?
	 *
	 * Takova doprava je rozpoznatelna podle toho, ze je vyhrazena jen pro kosiky
	 * s digitalnim obsahem (ma nastaveno pozadovane klicove slovo "digital_product").
	 */
	function isVirtual(){
		$required_tag = $this->getRequiredTag();
		return $required_tag && in_array($required_tag->getCode(),[
			"digital_product",
			"delivery_by_email",
		]);
	}

	function multiplyPrice(){
		return $this->g("multiply_price");
	}

	function getDeliveryService() {
		return Cache::Get("DeliveryService",$this->getDeliveryServiceId());
	}

	/**
	 * Vrati vsechny zeme, kam je mozne dorucit zasilku s touto dopravou
	 *
	 * @return string[]
	 */
	function getDeliveryCountriesAllowed($curent_region = null){
		$countries = [];
		foreach($this->getRegions() as $region){
			foreach($region->getDeliveryCountries() as $dc){
				$countries[] = $dc;
			}
		}
		$countries = array_unique($countries);
		$countries = array_values($countries);
		
		if($curent_region){
			$countries = array_intersect($countries,$curent_region->getDeliveryCountries());
			$countries = array_values($countries);
		}

		return $countries;
	}

	function isDeletable(){
		return 0===$this->dbmole->selectInt("
			SELECT COUNT(*) FROM (
				(SELECT id FROM baskets WHERE delivery_method_id=:delivery_method LIMIT 1)
				UNION
				(SELECT id FROM orders WHERE delivery_method_id=:delivery_method LIMIT 1)
			)q
		",[":delivery_method" => $this]) &&
		!Campaign::FindFirst("required_delivery_method_id",$this);
	}

	function getCode($country = null){
		if($specification = $this->getCountrySpecification($country)){
			return $specification->getCode();
		}
		return $this->g("code");
	}

	function getVatRate($country = null){
		if($specification = $this->getCountrySpecification($country)){
			return $specification->getVatRate();
		}
		return Cache::Get("VatRate",$this->getVatRateId());
	}

	/**
	 *	$delivery_method->getVatPercent(); // ceska sazba
	 *	$delivery_method->getVatPercent("DE"); // odpovidajici sazba pro Nemecko
	 *	$delivery_method->getVatPercent($basket); // odpovidajici sazba pro zemi daneho basketu/objednavky
	 */
	function getVatPercent($country = null){
		$country = VatRate::ResolveCountry($country);
		if($specification = $this->getCountrySpecification($country)){
			// Rucne nastavena vyjimka pro danou zemi ma prednost pred obecnym mapovanim.
			return $specification->getVatPercent();
		}
		$vat_percent = $this->getVatRate()->getVatPercent();
		if(is_null($country)){ return $vat_percent; }
		return VatRate::GetCorrespondingVatPercentForCountry($vat_percent,$country);
	}

	/**
	 *	$price = $dm->getPrice(); // vychozi cena
	 *	$price = $dm->getPrice("SK"); // cena muze byt odlisna od ceny vychozi
	 *	$price = $dm->getPrice($basket); // cena pro zemi daneho basketu/objednavky
	 *
	 * Fixni je bud cena bez DPH (velkoobchodne, default) nebo cena s DPH (maloobchodne) -- viz
	 * regions.vat_basis, Region::fixedPriceIsInclVat(). Rucne nastavena vyjimka pro danou zemi
	 * (DeliveryMethodCountrySpecification) ma vzdy prednost pred obecnym mapovanim, basis se jí
	 * netyka.
	 *
	 * $options["vat_basis"] prebiji basis regionu -- pouziva _getLowestOrHighestPrice(), kdyz
	 * potrebuje spocitat cenu pro holy kod zeme (ne Basket/Order), ale basis konkretniho regionu
	 * (jinak by VatRate::ResolveRegion() pro holy kod zeme pouzil Region::GetDefaultRegion()).
	 */
	function getPrice($country = null,$options = []){
		$options += ["vat_basis" => null];
		$region = VatRate::ResolveRegion($country);
		$country = VatRate::ResolveCountry($country);

		if($specification = $this->getCountrySpecification($country)){
			return ApplicationHelpers::DelVat($specification->getPriceInclVat(),$specification->getVatPercent());
		}

		$native_price = ApplicationHelpers::DelVat($this->g("price_incl_vat"),$this->getVatRate()->getVatPercent());

		$fixed_price_is_incl_vat = $options["vat_basis"] ? $options["vat_basis"]==="incl_vat" : ($region && $region->fixedPriceIsInclVat());

		if(is_null($country) || !$fixed_price_is_incl_vat){
			return $native_price;
		}

		// maloobchodni basis: cena s DPH je fixni, cena bez DPH se pro zahranicni zemi dopocita
		// podle skutecne sazby.
		return ApplicationHelpers::DelVat($this->g("price_incl_vat"),$this->getVatPercent($country));
	}

	/**
	 *	$price = $dm->getPriceInclVat(); // vychozi cena s DPH
	 *	$price = $dm->getPriceInclVat("SK"); // cena s DPH muze byt odlisna od vychozi ceny s DPH
	 *
	 * Viz getPrice() -- symetricky dopocet opacne strany podle Region::fixedPriceIsInclVat().
	 * $options["vat_basis"] -- viz getPrice().
	 */
	function getPriceInclVat($country = null,$options = []){
		$options += ["vat_basis" => null];
		$region = VatRate::ResolveRegion($country);
		$country = VatRate::ResolveCountry($country);

		if($specification = $this->getCountrySpecification($country)){
			return $specification->getPriceInclVat();
		}

		$fixed_price_is_incl_vat = $options["vat_basis"] ? $options["vat_basis"]==="incl_vat" : ($region && $region->fixedPriceIsInclVat());

		if(is_null($country) || $fixed_price_is_incl_vat){
			return $this->g("price_incl_vat");
		}

		// velkoobchodni basis: cena bez DPH je fixni, cena s DPH se pro zahranicni zemi dopocita
		// podle skutecne sazby.
		$native_price = ApplicationHelpers::DelVat($this->g("price_incl_vat"),$this->getVatRate()->getVatPercent());
		return ApplicationHelpers::AddVat($native_price,$this->getVatPercent($country));
	}

	/**
	 *
	 *	$lowest_price = $dm->getLowestPrice();
	 *	$lowest_price = $dm->getLowestPrice(["CZ","SK"]);
	 *	$lowest_price = $dm->getLowestPrice($countries,$basket->getRegion()->getVatBasis()); // viz nize
	 */
	function getLowestPrice($countries = null,$vat_basis = null){
		return $this->_getLowestOrHighestPrice(false,"MIN",$countries,$vat_basis);
	}

	/**
	 *
	 *	$lowest_price = $dm->getLowestPriceInclVat();
	 *	$lowest_price = $dm->getLowestPriceInclVat(["CZ","SK"]);
	 */
	function getLowestPriceInclVat($countries = null,$vat_basis = null){
		return $this->_getLowestOrHighestPrice(true,"MIN",$countries,$vat_basis);
	}

	/**
	 *
	 *	$highest_price = $dm->getHighestPrice();
	 *	$highest_price = $dm->getHighestPrice(["CZ","SK"]);
	 */
	function getHighestPrice($countries = null,$vat_basis = null){
		return $this->_getLowestOrHighestPrice(false,"MAX",$countries,$vat_basis);
	}

	/**
	 *
	 *	$highest_price = $dm->getHighestPriceInclVat();
	 *	$highest_price = $dm->getHighestPriceInclVat(["CZ","SK"]);
	 */
	function getHighestPriceInclVat($countries = null,$vat_basis = null){
		return $this->_getLowestOrHighestPrice(true,"MAX",$countries,$vat_basis);
	}

	/**
	 * Pocita se po jednotlivych zemich pres basis-aware getPrice()/getPriceInclVat() (ne raw SQL
	 * nad delivery_method_country_specifications jako drive) -- diky tomu respektuje jak rucni
	 * vyjimky (DeliveryMethodCountrySpecification), tak obecnou VatRate kaskadu pro zeme bez
	 * vyjimky. $vat_basis je nepovinny -- bez nej by se basis pro kazdou (holou, ne Basket/Order)
	 * zemi v $countries odvodil z Region::GetDefaultRegion() (viz VatRate::ResolveRegion()), coz
	 * nemusi odpovidat basisu regionu, pro ktery se rozsah pocita (napr. region EU) -- volajici,
	 * kterym jde o konkretni basket/region (DeliveryMethodChoice::getPrice()), by mu ho tedy meli
	 * predat explicitne.
	 */
	protected function _getLowestOrHighestPrice($incl_vat,$MAX,$countries,$vat_basis = null){
		if(!$countries){
			// Bez explicitniho seznamu zemi (viz napr. Basket::getDeliveryFee(), ktera takhle
			// zjistuje, jestli se cena teto dopravy vubec muze lisit podle zeme) bereme v uvahu
			// kazdou zemi, pro kterou existuje rucne nastavena DeliveryMethodCountrySpecification
			// -- stejne jako puvodni, SQL-agregacni implementace, ktera v tomhle pripade neomezovala
			// agregaci na zadnou konkretni zemi.
			$countries = $this->dbmole->selectIntoArray("SELECT country FROM delivery_method_country_specifications WHERE delivery_method_id=:delivery_method",[":delivery_method" => $this]);
			$countries[] = null; // nativni cena je v tomhle pripade vzdy soucasti porovnavaneho rozsahu
		}
		$options = is_null($vat_basis) ? [] : ["vat_basis" => $vat_basis];

		$prices = [];
		foreach($countries as $country){
			$price = $incl_vat ? $this->getPriceInclVat($country,$options) : $this->getPrice($country,$options);
			if(!is_null($price)){
				$prices[] = $price;
			}
		}

		if(!$prices){ return null; }
		return $MAX=="MAX" ? max($prices) : min($prices);
	}

	/**
	 *	$specification = $delivery_method->getCountrySpecification("SK");
	 *	if($specification){
	 *		$new_price = $specification->getPrice();
	 *		$new_price_incl_vat = $specification->getPriceInclVat();
	 *	}
	 */
	function getCountrySpecification($country){
		if(!$country){ return null; }
		return DeliveryMethodCountrySpecification::FindFirst("delivery_method_id",$this,"country",$country);
	}

	/**
	 * Povinne vyzadovane klicove slovo
	 *
	 * Pokud ma dorucovaci metoda povinne klicove slovo,
	 * lze tuto metody pouzit jen v pripade, ze vsechny produkty
	 * v kosiku maji toto klicove slovo.
	 */
	function getRequiredTag(){
		return Cache::Get("Tag",$this->getRequiredTagId());
	}

	function getDesignatedForTagsLister(){
		return $this->getLister("Tags",[
			"table_name" => "delivery_method_designated_for_tags",
		]);
	}

	function getDesignatedForTags(){
		return $this->getDesignatedForTagsLister()->getRecords();
	}

	function getExcludedForTagsLister(){
		return $this->getLister("Tags",[
			"table_name" => "delivery_method_excluded_for_tags",
		]);
	}
		
	function getExcludedForTags(){
		return $this->getExcludedForTagsLister()->getRecords();
	}
}
