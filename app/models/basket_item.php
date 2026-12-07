<?php
definedef("INTERNAL_PRICE_DECIMALS",4);

class BasketItem extends BasketOrOrderItem {

	protected $force_basket;

	function setRank($new_rank){
		return $this->_setRank($new_rank,array(
			"basket_id" => $this->g("basket_id"),
		));
	}

	protected function _getRawUnitPriceInclVat(){
		$p_price = $this->getProductPrice();
		if(!$p_price->priceExists()){
			return null;
		}
		// Dulezite: vzdy nativni (ceska) cena -- BasketOrOrderItem si z ni sam dopocita cenu bez DPH
		// (ta je vzdy fixni/nativni) a sazbu pro zemi zakaznika aplikuje az nad ni samostatne
		// (viz BasketOrOrderItem::getUnitPriceInclVat()).
		return round($p_price->getNativeRawUnitPriceInclVat(),INTERNAL_PRICE_DECIMALS); // dulezite je to zaokrouhlit na interni pocet des. mist v db, aby se OrderItem::_getRawUnitPrice() chovala stejne
	}

	protected function _getRawUnitPriceBeforeDiscountInclVat(){
		$p_price = $this->getProductPrice();
		if(!$p_price->priceExists()){
			return null;
		}
		return round($p_price->getNativeRawUnitPriceBeforeDiscountInclVat(),INTERNAL_PRICE_DECIMALS); // dulezite je to zaokrouhlit na interni pocet des. mist v db, aby se OrderItem::_getRawUnitPrice() chovala stejne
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
