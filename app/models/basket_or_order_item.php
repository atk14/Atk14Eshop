<?php
class BasketOrOrderItem extends ApplicationModel implements Rankable {

	/**** Nasledujici 5 metod musi predefinovat potomek ****/

	// Pro implementaci Rankable
	function setRank($rank){
		$class = get_class($this);
		throw new Exception("$class::setRank() has to be redefined");
	}

	// Nezaokrouhlena jedn. cena s DPH
	protected function _getRawUnitPriceInclVat(){
		$class = get_class($this);
		throw new Exception("$class::_getRawUnitPriceInclVat() has to be redefined");
	}

	// Nezaokrouhlena jedn. cena pred slevou s DPH
	protected function _getRawUnitPriceBeforeDiscountInclVat(){
		$class = get_class($this);
		throw new Exception("$class::_getRawUnitPriceBeforeDiscountInclVat() has to be redefined");
	}

	/**
	 * Nativni (ceska) sazba DPH produktu, pred pripadnym prevodem na zemi zakaznika.
	 *
	 * Pouziva se interne pro rekonstrukci nezaokrouhlene ceny bez DPH (viz _addVat()/_delVat())
	 * -- cena bez DPH je vzdy fixni/nativni, nezavisi na zemi zakaznika.
	 */
	function getNativeVatPercent(){
		$class = get_class($this);
		throw new Exception("$class::getNativeVatPercent() has to be redefined");
	}

	/**
	 * Procenta DPH skutecne uplatnena na tuto polozku -- tedy podle zeme zakaznika, pokud je
	 * znama (BasketItem si ji sam zjisti z $this->getBasket()->getVatCountry()), jinak nativni.
	 */
	function getVatPercent(){
		$class = get_class($this);
		throw new Exception("$class::getVatPercent() has to be redefined");
	}

	/********************************************************/

	/**
	 * Je skutecne uplatnena sazba shodna s nativni (ceskou)?
	 *
	 * Pokud ano, pouziji se nize beze zmeny puvodni (pred-zahranicni) vypocty cen --
	 * je to dulezite kvuli zaokrouhlovani, ktere by se jinak mohlo nepatrne lisit.
	 */
	protected function _isNativeVatPercent(){
		return $this->getVatPercent()==$this->getNativeVatPercent();
	}

	function getProduct(){
		return Cache::Get("Product",$this->getProductId());
	}

	function getRawUnitPrice($incl_vat = false){
		$price = $this->_getRawUnitPriceInclVat();
		$price = $this->_delVat($price,!$incl_vat);
		return $price;
	}

	function getRawUnitPriceInclVat(){
		return $this->_getRawUnitPriceInclVat();
		//return $this->getRawUnitPrice(true);
	}

	function getUnitPrice($incl_vat = false){
		if($incl_vat){
			return $this->getUnitPriceInclVat();
		}
		// Cena bez DPH je vzdy nativni (nezavisi na zemi zakaznika).
		$price = $this->getRawUnitPriceInclVat();
		$price = $this->_roundUnitPrice($price);
		$price = $this->_delVat($price);
		$price = $this->_roundUnitPrice($price);
		return $price;
	}

	function getRawUnitPriceBeforeDiscount($incl_vat = false){
		$price = $this->_getRawUnitPriceBeforeDiscountInclVat();
		if(is_null($price)){
			$price = $this->_getRawUnitPriceInclVat();
		}
		$price = $this->_delVat($price,!$incl_vat);
		return $price;
	}

	function getRawUnitPriceBeforeDiscountInclVat(){
		return $this->getRawUnitPriceBeforeDiscount(true);
	}

	function getUnitPriceBeforeDiscount($incl_vat = false){
		if($incl_vat){
			return $this->getUnitPriceBeforeDiscountInclVat();
		}
		// Cena bez DPH je vzdy nativni (nezavisi na zemi zakaznika).
		$price = $this->getRawUnitPriceBeforeDiscount(false);
		$price = $this->_addVat($price);
		$price = $this->_roundUnitPrice($price);
		$price = $this->_delVat($price);
		$price = $this->_roundUnitPrice($price);
		return $price;
	}

	function getUnitPriceBeforeDiscountInclVat(){
		if($this->_isNativeVatPercent()){
			// Nativni (ceske) chovani, beze zmeny.
			$price = $this->getRawUnitPriceBeforeDiscount(false);
			$price = $this->_addVat($price);
			$price = $this->_roundUnitPrice($price);
			return $price;
		}
		// Sazba zeme zakaznika se aplikuje az na jiz hezky zaokrouhlenou nativni cenu bez DPH
		// (tu, kterou zakaznik videl v katalogu) -- ta zustava fixni, meni se jen DPH nad ni.
		$unit_price = $this->getUnitPriceBeforeDiscount(false);
		$price = $unit_price * (1.0 + $this->getVatPercent() / 100.0);
		$price = $this->_roundUnitPrice($price);
		return $price;
	}

	function getAmount(){
		if($this->hasKey("amount")){
			return $this->g("amount");
		}
		$class = get_class($this);
		throw new Exception("$class::getAmount() has to be redefined");
	}

	function getCatalogId() {
		return $this->getProduct()->getCatalogId();
	}

	// --

	/**
	 * Celkova cena polozky
	 *
	 * !! Dochazi zde k zaokrouhleni typicky na 2 des mista.
	 */
	function getPrice($incl_vat = false){
		if($incl_vat){
			return $this->getPriceInclVat();
		}
		if($this->_isNativeVatPercent()){
			// Nativni (ceske) chovani, beze zmeny.
			$price = $this->getPriceInclVat();
			$price = $this->_delVat($price);
			$price = $this->_roundItemPrice($price);
			return $price;
		}
		// Cena bez DPH je vzdy nativni (nezavisi na zemi zakaznika).
		$price = $this->getUnitPrice(false) * $this->getAmount();
		$price = $this->_roundItemPrice($price);
		return $price;
	}

	/**
	 * Celkova cena polozky pred slevou
	 *
	 * !! Dochazi zde k zaokrouhleni typicky na 2 des mista.
	 */
	function getPriceBeforeDiscount($incl_vat = false){
		$unit_price = $this->getUnitPriceBeforeDiscount($incl_vat);
		if(!is_null($unit_price)){
			$price = $unit_price * $this->getAmount();
			$price = $this->_roundItemPrice($price);
			return $price;
		}
	}

	/**
	 *	$item->getUnitPriceInclVat(); // cena s DPH dle skutecne uplatnene sazby (viz getVatPercent())
	 *
	 * Pro zahranicniho zakaznika zustava zakladem (cenou bez DPH) stale stejna castka jako
	 * v katalogu, meni se jen DPH nad ni.
	 */
	function getUnitPriceInclVat(){
		if($this->_isNativeVatPercent()){
			// Nativni (ceske) chovani, beze zmeny.
			$price = $this->getRawUnitPrice(false);
			$price = $this->_addVat($price);
			$price = $this->_roundUnitPrice($price);
			return $price;
		}
		$unit_price = $this->getUnitPrice(false);
		$price = $unit_price * (1.0 + $this->getVatPercent() / 100.0);
		$price = $this->_roundUnitPrice($price);
		return $price;
	}

	function getPriceInclVat(){
		$unit_price = $this->getUnitPriceInclVat();
		$price = $unit_price * $this->getAmount();
		$price = $this->_roundItemPrice($price);
		return $price;
	}

	function getPriceBeforeDiscountInclVat(){
		return $this->getPriceBeforeDiscount(true);
	}

  /**
   *  if($item->discounted()){
   *    // a! toto je sleva
   *  }
   */
  function discounted(){
    return $this->getUnitPrice()<$this->getUnitPriceBeforeDiscount();
  }

	/**
	 * Je tato polozka editovatelna?
	 *
	 * Napr. v adminu.
	 */
	function isEditable(){
		return true;
	}

	/**
	 * Je tato polozka smazatelna?
	 */
	function isDeletable(){
		return $this->isEditable();
	}

	function getCurrency(){
		if(is_a($this,"BasketItem")){
			return $this->getBasket()->getCurrency();
		}
		return $this->getOrder()->getCurrency();
	}

	protected function _addVat($price,$add_vat = true){
		if(is_null($price) || !$add_vat){ return $price; }
		return $price * (1.0 + $this->getNativeVatPercent() / 100.0);
	}

	protected function _delVat($price,$del_vat = true){
		if(is_null($price) || !$del_vat){ return $price; }
		return ($price / (100.0 + $this->getNativeVatPercent())) * 100.0;
	}

	protected function _roundItemPrice($price,$round_for_real = true){
		if(is_null($price) || !$round_for_real){ return $price; }

		$currency = $this->getCurrency();
		return $currency->roundPrice($price);
	}

	protected function _roundUnitPrice($price){
		if(is_null($price)){
			return null;
		}
		$currency = $this->getCurrency();
		$precision = $this->getProduct()->getUnit()->getUnitPriceRoundingPrecision($currency);
		return round($price,$precision);
	}

	protected function _getUnitPriceRoundingPrecision(){
		return $this->getProduct()->getUnit()->getPriceRoundingPrecision();
	}
}
