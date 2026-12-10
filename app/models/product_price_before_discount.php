<?php
class ProductPriceBeforeDiscount extends ProductPrice {

	function __construct($product_price){
		$this->data = $product_price->data;
		$this->amount = $product_price->amount;
		$this->currency = $product_price->currency;
		$this->current_date = $product_price->current_date;
		$this->price_finder = $product_price->price_finder;
	}

	function getRawUnitPrice($incl_vat = false){
		return $this->getRawUnitPriceBeforeDiscount($incl_vat);
	}

	/**
	 * ProductPrice::getUnitPrice() (viz tam) uz nejde pres getRawUnitPrice() -- potrebuje vlastni
	 * zrcadlovy prepis, aby i tady zustala cena bez DPH pred slevou, ne po ni.
	 */
	function getNativeRawUnitPriceInclVat(){
		return $this->getNativeRawUnitPriceBeforeDiscountInclVat();
	}
}
