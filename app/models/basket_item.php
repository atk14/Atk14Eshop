<?php
definedef("INTERNAL_PRICE_DECIMALS",4);

class BasketItem extends BasketOrOrderItem {

	protected $force_basket;

	function setRank($new_rank){
		return $this->_setRank($new_rank,array(
			"basket_id" => $this->g("basket_id"),
		));
	}

	/**
	 * Cenove metody nize striktne delegujou na ProductPrice (viz getProductPrice()) misto generickeho
	 * vypoctu z BasketOrOrderItem -- ProductPrice uz sama rekonstruuje cenu bez DPH z nativni (ceske)
	 * ceny s DPH stejnym zpusobem jako BasketOrOrderItem, takze se tu nemusi duplikovat.
	 */

	function getRawUnitPrice($incl_vat = false){
		return $this->getProductPrice()->getRawUnitPrice($incl_vat);
	}

	function getRawUnitPriceInclVat(){
		return $this->getProductPrice()->getRawUnitPriceInclVat();
	}

	function getUnitPrice($incl_vat = false){
		return $this->getProductPrice()->getUnitPrice($incl_vat);
	}

	function getUnitPriceInclVat(){
		return $this->getProductPrice()->getUnitPriceInclVat();
	}

	function getRawUnitPriceBeforeDiscount($incl_vat = false){
		return $this->getProductPrice()->getRawUnitPriceBeforeDiscount($incl_vat);
	}

	function getRawUnitPriceBeforeDiscountInclVat(){
		return $this->getProductPrice()->getRawUnitPriceBeforeDiscountInclVat();
	}

	function getUnitPriceBeforeDiscount($incl_vat = false){
		return $this->getProductPrice()->getUnitPriceBeforeDiscount($incl_vat);
	}

	function getUnitPriceBeforeDiscountInclVat(){
		return $this->getProductPrice()->getUnitPriceBeforeDiscountInclVat();
	}

	function getPrice($incl_vat = false){
		return $this->getProductPrice()->getPrice($incl_vat);
	}

	function getPriceInclVat(){
		return $this->getProductPrice()->getPriceInclVat();
	}

	function getPriceBeforeDiscount($incl_vat = false){
		return $this->getProductPrice()->getPriceBeforeDiscount($incl_vat);
	}

	function getPriceBeforeDiscountInclVat(){
		return $this->getProductPrice()->getPriceBeforeDiscountInclVat();
	}

	function getNativeVatPercent(){
		return $this->getProductPrice()->getNativeVatPercent();
	}

	function getVatPercent(){
		// ProductPrice uz pocita se zemi basketu, viz Basket::getPriceFinder().
		return $this->getProductPrice()->getVatPercent();
	}

	function getBasket(){
		if($this->force_basket){
			return $this->force_basket;
		}
		return Cache::Get("Basket",$this->g("basket_id"));
	}

	function getProductPrice(){
		$price_finder = $this->getBasket()->getPriceFinder();
		$price = $price_finder->getPrice($this->getProduct(),$this->getAmount(),["return_null_when_price_does_not_exist" => false]);
		return $price;
	}

	function setAmount($amount){
		$amount = (int)$amount;
		if($amount===$this->getAmount()){ return; }
		$basket = $this->getBasket();
		$basket->setProductAmount($this->getProduct(),$amount);
	}

	function canAmountBeIncreased(){
		$product = $this->getProduct();
		$amount = $this->getAmount();
		$step = $product->getOrderQuantityStep();
		$basket = $this->getBasket();
		$price_finder = $basket->getPriceFinder();

		return $product->canBeOrdered(["amount" => $amount + $step, "price_finder" => $price_finder]);
	}

	function canAmountBeDecreased(){
		$product = $this->getProduct();
		$amount = $this->getAmount();
		$step = $product->getOrderQuantityStep();

		return ($amount - $step) >= $product->getCalculatedMinimumQuantityToOrder();
	}

	function setForceBasket($basket){
		myAssert($basket->isDummy(),"BasketItem::setForceBasket() can only be called with a dummy basket");
		$this->force_basket = $basket;
	}
}
