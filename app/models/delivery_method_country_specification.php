<?php
class DeliveryMethodCountrySpecification extends ApplicationModel {

	function getDeliveryMethod(){
		return Cache::Get("DeliveryMethod",$this->getDeliveryMethodId());
	}

	function getCode(){
		return $this->_getSelfOrProxy("code");
	}

	function getVatRateId(){
		return $this->_getSelfOrProxy("vat_rate_id");
	}

	function getVatRate(){
		return Cache::Get("VatRate",$this->getVatRateId());
	}

	/**
	 * Na rozdil od code/price_incl_vat (viz _getSelfOrProxy()) tu nejde o proste "pouzij
	 * vychozi hodnotu dopravni metody, pokud neni vlastni" -- vysledna sazba je vzdy
	 * dopocitana kaskadou pro zemi teto specifikace (VatRate::GetCorrespondingVatPercentForCountry()),
	 * jen vstupni (ceska/nativni) uroven se lisi: bud z vlastniho (rucne nastaveneho) vat_rate_id
	 * (napr. admin chce pro tuhle zemi vyjimecne pouzit snizenou sazbu), nebo -- bez vlastniho
	 * vat_rate_id -- z nativni sazby dopravni metody. Pokud pro danou zemi foreign_vat_rates
	 * zaznam nema, VatRate::GetCorrespondingVatPercentForCountry() vrati vstupni (vat_rates.vat_percent)
	 * hodnotu beze zmeny.
	 */
	function getVatPercent(){
		$vat_rate_id = $this->g("vat_rate_id");
		$native_vat_percent = is_null($vat_rate_id)
			? $this->getDeliveryMethod()->getVatRate()->getVatPercent()
			: Cache::Get("VatRate",$vat_rate_id)->getVatPercent();
		return VatRate::GetCorrespondingVatPercentForCountry($native_vat_percent,$this->g("country"));
	}

	function getPrice(){
		return ApplicationHelpers::DelVat($this->getPriceInclVat(),$this->getVatPercent());
	}

	function getPriceInclVat(){
		return $this->_getSelfOrProxy("price_incl_vat");
	}

	function _getSelfOrProxy($key){
		$value = $this->g("$key");
		return is_null($value) ? $this->getDeliveryMethod()->g("$key") : $value;
	}

}
