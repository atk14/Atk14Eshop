<?php
class VatRate extends ApplicationModel implements Translatable, Rankable {

	use TraitGetInstanceByCode;
	
	static function GetTranslatableFields(){ return array("name"); }

	static function GetDefaultVatRate(){
		defined("DEFAULT_VAT_RATE") || define("DEFAULT_VAT_RATE","default"); // can be NULL
		return self::GetInstanceByCode(DEFAULT_VAT_RATE);
	}

	/**
	 * Normalizuje parametr $country pouzivany v Product/PaymentMethod/DeliveryMethod/Voucher::getVatPercent():
	 * misto kodu zeme ("DE") lze predat rovnou Basket/Order (cokoli, co je BasketOrOrder) -- zeme se pak
	 * zjisti volanim getVatCountry(). Umoznuje volajicimu predat basket, aniz by si zemi musel zjistovat sam.
	 */
	static function ResolveCountry($country){
		return is_a($country,"BasketOrOrder") ? $country->getVatCountry() : $country;
	}

	/**
	 * Analogie ResolveCountry() -- kdyz je $country rovnou Basket/Order, vrati jeho region (pro
	 * Region::fixedPriceIsInclVat()). Kdyz je to jen kod zeme (nebo nic), region neni znamy --
	 * vraci se vychozi region (Region::GetDefaultRegion()), ktery hraje roli obecneho defaultu.
	 */
	static function ResolveRegion($country){
		return is_a($country,"BasketOrOrder") ? $country->getRegion() : Region::GetDefaultRegion();
	}

	/**
	 * Zaznamy z foreign_vat_rates pro danou zemi (memoizovano per request, sdileno mezi
	 * GetVatPercentForCountry() a GetCorrespondingVatPercentForCountry(), aby se pro jednu
	 * zemi nedotazovalo vicekrat za request).
	 *
	 * Prazdne pole = zeme nema v foreign_vat_rates zadny zaznam -- jde bud o tuzemsko
	 * (DEFAULT_VAT_COUNTRY tam z principu neni), nebo o zemi, pro kterou zahranicni sazby chybi.
	 */
	static function _GetForeignVatRatesForCountry($country){
		static $CACHE = [];

		$country = (string)$country;

		if(!isset($CACHE[$country])){
			$CACHE[$country] = ForeignVatRate::FindAll("country",$country,["use_cache" => true]);
		}

		return $CACHE[$country];
	}

	/**
	 * Vrati sazby DPH pro danou zemi, rozdelene podle urovne.
	 *
	 *	$rates = VatRate::GetVatPercentForCountry("DE");
	 *	// ["standard" => 19.0, "reduced" => 7.0, "second_reduced" => null]
	 *
	 * Pokud pro danou zemi neexistuje v foreign_vat_rates zadny zaznam (tuzemsko, nebo zeme,
	 * pro kterou zahranicni sazby chybi), pouziji se tuzemske sazby z vat_rates.
	 */
	static function GetVatPercentForCountry($country){
		static $CACHE = [];

		$country = (string)$country;

		if(!isset($CACHE[$country])){
			$out = [
				"standard" => null,
				"reduced" => null,
				"second_reduced" => null,
			];

			$rates = self::_GetForeignVatRatesForCountry($country) ?: self::FindAll(["use_cache" => true]);

			foreach($rates as $vr){
				if($rate_level = $vr->getRateLevel()){
					$out[$rate_level] = $vr->getVatPercent();
				}
			}

			$CACHE[$country] = $out;
		}

		return $CACHE[$country];
	}

	/**
	 * Snapshot sazeb DPH pro danou zemi, ukladany napr. do Order::getVatRatesData().
	 */
	static function GetVatRatesDataForCountry($country){
		return [
			"country" => (string)$country,
			"rates" => self::GetVatPercentForCountry($country),
		];
	}

	/**
	 * Vrati sazbu DPH odpovidajici dane ceske sazbe (urovni), ale pro jinou zemi.
	 *
	 *	echo VatRate::GetCorrespondingVatPercentForCountry(21.0,"DE"); // 19.0
	 *	echo VatRate::GetCorrespondingVatPercentForCountry(12.0,"DE"); // 7.0
	 *
	 * Pro tuzemsko (zadna zahranicni sazba pro danou zemi neexistuje) se sazba nemeni --
	 * michat napr. ceskou sniženou sazbu do zahranicni odpovedi by bylo vecne spatne.
	 *
	 * Parametr $rates (viz Order::getVatRatesData()["rates"]) umoznuje predat uz drive
	 * zjistene sazby dane zeme, aby se predeslo opakovanym dotazum pro kazdou polozku objednavky.
	 */
	static function GetCorrespondingVatPercentForCountry($cz_vat_percent,$country,$rates = null){
		$country = (string)$country;

		if(is_null($rates)){
			if(!self::_GetForeignVatRatesForCountry($country)){
				return $cz_vat_percent;
			}
			$rates = self::GetVatPercentForCountry($country);
		}

		$rates_cz = self::GetVatPercentForCountry(null);

		$previous_level_rate = null;
		foreach(["standard","reduced","second_reduced"] as $level){
			if(!isset($rates[$level])){ $rates[$level] = $previous_level_rate; }
			if($cz_vat_percent==$rates_cz[$level]){
				return $rates[$level];
			}
			$previous_level_rate = $rates[$level];
		}

		// Nenasli jsme presnou shodu urovne (nemelo by nastat u sazeb z vat_rates, ktere maji
		// vsechny nastaveny rate_level) -- vratime aspon standardni sazbu dane zeme.
		return $rates["standard"];
	}

	function setRank($rank){
		$this->_setRank($rank);
	}

	function isDeletable(){
		if($this->getCode()=="default"){
			return false;
		}
		return !$this->dbmole->selectInt("SELECT COUNT(*) FROM (SELECT id FROM products WHERE vat_rate_id=:vat_rate LIMIT 1)q",[":vat_rate" => $this]);
	}
}
