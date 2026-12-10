<?php
class ProductPrice {

	use TraitPriceManipulation;

	protected $data;
	protected $amount;
	protected $currency;
	protected $current_date;
	protected $price_finder;

	/**
	 * $pp = new ProductPrice([
	 *	[
	 *		"product_id" => 123,
	 *		"vat_percent"
	 *		"prices" => [...],
	 *		"discount_percent" => 20.0,
	 *		"discounted_from" => date
	 *	]
	 * ],10,Currency::GetDefaultCurrency());
	 */
	function __construct($data,$amount,$currency,$current_date,$price_finder){
		$this->data = $data;
		$this->amount = $amount;
		$this->currency = $currency;
		$this->current_date = $current_date;
		$this->price_finder = $price_finder;
	}

	function discountedFrom() {
		if(!key_exists('discounted_from', $this->data)) {
			return null;
		}
		return $this->data['discounted_from'];
	}

	function discountedTo() {
		if(!key_exists('discounted_to', $this->data)) {
			return null;
		}
		return $this->data['discounted_to'];
	}

	function priceExists(){
		return !!$this->_getPriceItem();
	}

	function getAmount(){
		return $this->amount;
	}

	/**
	 * Nativni (ceska) sazba DPH produktu, pred pripadnym prevodem na zemi PriceFinderu
	 * (viz PriceFinder::getCountry()). Pouziva se k rekonstrukci nezaokrouhlene ceny bez DPH --
	 * ta je vzdy nativni/fixni, nezavisi na zemi.
	 */
	function getNativeVatPercent(){
		return $this->data["vat_percent"];
	}

	/**
	 * Sazba DPH skutecne uplatnena -- podle zeme PriceFinderu, pokud je zadana, jinak nativni.
	 * Pokud je PriceFinder v rezimu bez DPH (viz PriceFinder::withoutVat()), je sazba vzdy 0.0.
	 */
	function getVatPercent(){
		if($this->price_finder->withoutVat()){
			return 0.0;
		}
		return VatRate::GetCorrespondingVatPercentForCountry($this->getNativeVatPercent(),$this->price_finder->getCountry());
	}

	/**
	 * Je skutecne uplatnena sazba shodna s nativni (ceskou)?
	 *
	 * Pokud ano, pouziji se nize beze zmeny puvodni (pred-zahranicni) vypocty cen -- dulezite
	 * kvuli zaokrouhlovani, ktere by se jinak mohlo nepatrne lisit.
	 */
	function _isNativeVatPercent(){
		return $this->getVatPercent()==$this->getNativeVatPercent();
	}

	function getCurrency(){
		return $this->currency;
	}

	function getProduct(){
		return Cache::Get("Product",$this->data["product_id"]);
	}

	function getUnit(){
		return $this->getProduct()->getUnit();
	}

  //

	// Jednotkova cena bez zaokrouhleni
	function getRawUnitPrice($incl_vat = false){
    $price = $this->getRawUnitPriceBeforeDiscount($incl_vat,$is_base_price);

    if(!is_null($price)){
      if($this->data["discount_percent"] && !$is_base_price){ // discount does not apply to the base price
        $price = $price - $this->data["discount_percent"] * ($price / 100.0);
      }
			$price = $this->_roundInternal($price);
      return $price;
    }
	}

	function getRawUnitPriceInclVat(){
		return $this->getRawUnitPrice(true);
	}

	/**
	 * Nativni (ceska) jednotkova cena s DPH, bez zaokrouhleni -- pouziva BasketItem
	 * k rekonstrukci nezaokrouhlene ceny bez DPH (ta je vzdy nativni/fixni, nezavisi na zemi).
	 */
	function getNativeRawUnitPriceInclVat(){
		$price = $this->_getNativeRawUnitPriceBeforeDiscount(true,$is_base_price);

		if(!is_null($price)){
			if($this->data["discount_percent"] && !$is_base_price){ // discount does not apply to the base price
				$price = $price - $this->data["discount_percent"] * ($price / 100.0);
			}
			$price = $this->_roundInternal($price);
			return $price;
		}
	}

	/**
	 * Jednotkova cena, zaokrouhlena na zobrazovaci presnost.
	 *
	 * Jedna ze dvou cen (bez/s DPH) je vzdy fixni (nezavisi na zemi zakaznika) -- druha se pro
	 * zahranicni zemi dopocita ze zaokrouhlene fixni ceny. Ktera je ktera urcuje
	 * PriceFinder::fixedPriceIsInclVat() (velkoobchodne, default, je fixni cena bez DPH).
	 * Tohle (vcetne poradi zaokrouhleni) musi zrcadlit BasketOrOrderItem::getUnitPrice(), aby
	 * BasketItem (ktery na ProductPrice striktne deleguje) pocital shodne a vznikaly tak stejne
	 * objednavky jako drive.
	 */
	function getUnitPrice($incl_vat = false){
		if($incl_vat){ return $this->getUnitPriceInclVat(); }

		if(!$this->price_finder->fixedPriceIsInclVat() || $this->_isNativeVatPercent()){
			$price = $this->getNativeRawUnitPriceInclVat();
			$price = $this->_roundUnitPrice($price);
			if(!is_null($price)){
				$price = ($price / (100.0 + $this->getNativeVatPercent())) * 100.0;
			}
			$price = $this->_roundUnitPrice($price);
			return $price;
		}

		// maloobchodni basis s divergenci: bez DPH se dopocita ze zaokrouhlene (fixni) ceny s DPH,
		// podle skutecne (cizi) sazby.
		$unit_price_incl_vat = $this->getUnitPriceInclVat();
		if(is_null($unit_price_incl_vat)){ return null; }
		$price = ($unit_price_incl_vat / (100.0 + $this->getVatPercent())) * 100.0;
		$price = $this->_roundUnitPrice($price);
		return $price;
	}

	/**
	 * Viz getUnitPrice() -- shodne s BasketOrOrderItem::getUnitPriceInclVat().
	 */
	function getUnitPriceInclVat(){
		if($this->price_finder->fixedPriceIsInclVat()){
			// maloobchodni basis: cena s DPH je vzdy fixni, nezavisle na zemi zakaznika.
			$price = $this->getNativeRawUnitPriceInclVat();
			return $this->_roundUnitPrice($price);
		}

		if($this->_isNativeVatPercent()){
			$price = $this->getRawUnitPrice(false);
			if(!is_null($price)){
				$price = $price * (1.0 + $this->getNativeVatPercent() / 100.0);
			}
			$price = $this->_roundUnitPrice($price);
			return $price;
		}

		$unit_price = $this->getUnitPrice(false);
		if(is_null($unit_price)){ return null; }
		$price = $unit_price * (1.0 + $this->getVatPercent() / 100.0);
		$price = $this->_roundUnitPrice($price);
		return $price;
	}

	/**
	 * Celkova cena, zaokrouhlena. Viz getUnitPrice() -- shodne s BasketOrOrderItem::getPrice().
	 */
	function getPrice($incl_vat = false){
		if($incl_vat){ return $this->getPriceInclVat(); }

		if($this->_isNativeVatPercent()){
			$price = $this->getPriceInclVat();
			if(!is_null($price)){
				$price = ($price / (100.0 + $this->getNativeVatPercent())) * 100.0;
			}
			return $this->_roundItemPrice($price);
		}

		$unit_price = $this->getUnitPrice(false);
		if(is_null($unit_price)){ return null; }
		return $this->_roundItemPrice($unit_price * $this->getAmount());
	}

	function getPriceInclVat(){
		$unit_price = $this->getUnitPriceInclVat();
		if(is_null($unit_price)){ return null; }
		return $this->_roundItemPrice($unit_price * $this->getAmount());
	}

	// Cena pred slevou bez zaokrouhleni, vzdy nativni (ceska) -- nezavisi na zemi PriceFinderu.
	function _getNativeRawUnitPriceBeforeDiscount($incl_vat = false, &$is_base_price = null){
		$is_base_price = null;
		if($price_item = $this->_getPriceItem()){
      $price = $incl_vat ? $price_item["price_incl_vat"] : $price_item["price"];
			$price = $price / $this->_getCurrencyRate();
			$price = $this->_roundInternal($price);
			$is_base_price = $price_item["is_base_price"];

			return $price;
		}
	}

	/**
	 * Nativni (ceska) jednotkova cena pred slevou s DPH, bez zaokrouhleni -- pouziva BasketItem
	 * k rekonstrukci nezaokrouhlene ceny bez DPH (ta je vzdy nativni/fixni, nezavisi na zemi).
	 */
	function getNativeRawUnitPriceBeforeDiscountInclVat(){
		return $this->_getNativeRawUnitPriceBeforeDiscount(true);
	}

	// Cena pred slevou bez zaokrouhleni
	function getRawUnitPriceBeforeDiscount($incl_vat = false, &$is_base_price = null){
		if($incl_vat && !$this->_isNativeVatPercent()){
			// Cena bez DPH je vzdy nativni (fixni) -- DPH pro zahranicni zemi se dopocitava
			// az nad ni, aby se nemichaly sazby ruznych zemi.
			$price_excl_vat = $this->_getNativeRawUnitPriceBeforeDiscount(false,$is_base_price);
			return is_null($price_excl_vat) ? null : $this->_addVat($price_excl_vat,$this->getVatPercent());
		}
		return $this->_getNativeRawUnitPriceBeforeDiscount($incl_vat,$is_base_price);
	}

	function getRawUnitPriceBeforeDiscountInclVat(){
		return $this->getRawUnitPriceBeforeDiscount(true);
	}

	/**
	 * Cena pred slevou, zaokrouhlena. Viz getUnitPrice() -- shodne s
	 * BasketOrOrderItem::getUnitPriceBeforeDiscount()/getUnitPriceBeforeDiscountInclVat().
	 */
  function getUnitPriceBeforeDiscount($incl_vat = false){
		if($incl_vat){ return $this->getUnitPriceBeforeDiscountInclVat(); }

		if(!$this->price_finder->fixedPriceIsInclVat() || $this->_isNativeVatPercent()){
			$price = $this->getRawUnitPriceBeforeDiscount(false);
			if(!is_null($price)){
				$price = $price * (1.0 + $this->getNativeVatPercent() / 100.0);
			}
			$price = $this->_roundUnitPrice($price);
			if(!is_null($price)){
				$price = ($price / (100.0 + $this->getNativeVatPercent())) * 100.0;
			}
			$price = $this->_roundUnitPrice($price);
			return $price;
		}

		// maloobchodni basis s divergenci: bez DPH pred slevou se dopocita ze zaokrouhlene (fixni)
		// ceny s DPH pred slevou, podle skutecne (cizi) sazby.
		$unit_price_incl_vat = $this->getUnitPriceBeforeDiscountInclVat();
		if(is_null($unit_price_incl_vat)){ return null; }
		$price = ($unit_price_incl_vat / (100.0 + $this->getVatPercent())) * 100.0;
		$price = $this->_roundUnitPrice($price);
		return $price;
  }

  function getUnitPriceBeforeDiscountInclVat(){
		if($this->price_finder->fixedPriceIsInclVat()){
			// maloobchodni basis: cena s DPH pred slevou je vzdy fixni, nezavisle na zemi.
			$price = $this->getNativeRawUnitPriceBeforeDiscountInclVat();
			return $this->_roundUnitPrice($price);
		}

		if($this->_isNativeVatPercent()){
			$price = $this->getRawUnitPriceBeforeDiscount(false);
			if(!is_null($price)){
				$price = $price * (1.0 + $this->getNativeVatPercent() / 100.0);
			}
			$price = $this->_roundUnitPrice($price);
			return $price;
		}

		$unit_price = $this->getUnitPriceBeforeDiscount(false);
		if(is_null($unit_price)){ return null; }
		$price = $unit_price * (1.0 + $this->getVatPercent() / 100.0);
		$price = $this->_roundUnitPrice($price);
		return $price;
  }

  function getPriceBeforeDiscount($incl_vat = false){
		if(!is_null($p = $this->getUnitPriceBeforeDiscount($incl_vat))){
			return $this->_roundItemPrice($p * $this->getAmount());
		}
  }

  function getPriceBeforeDiscountInclVat(){
		return $this->getPriceBeforeDiscount(true);
  }

	/**
	 *
	 * @return ProductPriceBeforeDiscount
	 */
	function getProductPriceBeforeDiscount(){
		if($this->discounted()){
			return new ProductPriceBeforeDiscount($this);
		}
	}

	function getBaseProductPrice(){
		return $this->price_finder->getBasePrice($this->getProduct(),$this->getAmount(),["return_null_when_price_does_not_exist" => true]);
	}

	/**
	 * Returns either price before discount or base price
	 *
	 * Returns null when no price is in the play
	 *
	 * @return ProductPrice
	 */
	function getOriginalProductPrice(){
		($out = $this->getProductPriceBeforeDiscount()) ||
		($out = $this->getBaseProductPrice());

		return $out;
	}

  //

  /**
   *  if($price->discounted()){
   *    // a! toto je sleva
   *  }
   */
  function discounted(){
    return $this->getUnitPrice()<$this->getUnitPriceBeforeDiscount();
  }

	function getDiscountPercent(){
		$price = $this->getUnitPriceBeforeDiscount();
		$discounted_price = $this->getUnitPrice();
		return round(100 * ($price - $discounted_price) / $price);
	}

	/**
	 *
	 * @return ProductPrice[]
	 */
	function getQuantityDiscounts(){
		$product = $this->getProduct();
		$unit = $product->getUnit();
		$minimum_quantity_to_order = $unit->getMinimumQuantityToOrder();

		if(!$product->quantityDiscountsEnabled()){
			return [];
		}

		$out = [];
		$quantities_taken = [];
		foreach($this->data["prices"] as $item){
			if($item["minimum_quantity"]<=$minimum_quantity_to_order){
				// toto bude zakladni cena
				continue;
			}

			$minimum_quantity = $item["minimum_quantity"];

			if(isset($quantities_taken[$minimum_quantity])){
				// Vice zaznamu se stejnym minimum_quantity maji ruzne ceny.
				// Serazeno jest to tak, ze nejvyhodnejsi cenu zachytime prvnim pruchodem.
				continue;
			}
			$quantities_taken[$minimum_quantity] = $minimum_quantity;

			$out[] = new ProductPrice($this->data,$minimum_quantity,$this->currency,$this->current_date,$this->price_finder);
		}
		$out = array_reverse($out);

		return $out;
	}

	function _getPriceItem(){
		if(!$this->data["prices"]){
			return;
		}
		if(sizeof($this->data["prices"])==1 && $this->data["prices"][0]["minimum_quantity"]<=1){
			return $this->data["prices"][0];
		}

		$product = $this->getProduct();
		$amount = $this->amount;
		$minimum_quantity_to_order = $product->getMinimumQuantityToOrder(); // this can be time consuming

		if(!$product->quantityDiscountsEnabled()){
			$amount = $minimum_quantity_to_order;
		}

		if($amount<$minimum_quantity_to_order){
			$amount = $minimum_quantity_to_order;
		}

		foreach($this->data["prices"] as $item){
			if($item["minimum_quantity"]<=$amount){
				return $item;
			}
		}
	}

	function getPricesData() {
		return $this->data + [ 'currency_rate' => $this->_getCurrencyRate() ];
	}

	function toArray(){
		return $this->getPricesData();
	}

	function _roundItemPrice($price){
		if(is_null($price)){ return null; }
		
		$currency = $this->getCurrency();
		return $currency->roundPrice($price);
	}

	function _roundUnitPrice($price){
		if(is_null($price)){ return null; }

		$precision = $this->getProduct()->getUnit()->getUnitPriceRoundingPrecision($this->getCurrency());
		return round($price,$precision);
	}

	function _getCurrencyRate(){
		return $this->currency->getRate($this->current_date);
	}
}
