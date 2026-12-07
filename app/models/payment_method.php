<?php
class PaymentMethod extends ApplicationModel implements Rankable, Translatable {

	use TraitCodebook;
	use TraitRegions;

	/**
	 * - label - zobrazi se v nazvu option ve formulari
	 * - title - zahlavi v napovede
	 * - description - dalsi informace o obchode (oteviraci doba, moznosti platby apod.)
	 */
	static function GetTranslatableFields(){ return array("label","title","description"); }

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

	function toString() {
		return (string)$this->getLabel();
	}

	function setRank($rank){
		return $this->_setRank($rank);
	}

	function getRequiredCustomerGroup(){
		return Cache::Get("CustomerGroup",$this->getRequiredCustomerGroupId());
	}

	function setDeliveryMethods($delivery_methods) {
		return ShippingCombination::SetDeliveryMethodsForPaymentMethod($this,$delivery_methods);
	}

	function getDeliveryMethodIds() {
		return ShippingCombination::GetDeliveryMethodIdsForPaymentMethod($this);
	}

	function getDeliveryMethods() {
		$delivery_ids = $this->getDeliveryMethodIds();
		return DeliveryMethod::GetInstanceById($delivery_ids);
	}

	function getPaymentGateway(){
		return Cache::Get("PaymentGateway",$this->getPaymentGatewayId());
	}

	function getPaymentGatewayConfig(){
		$out = $this->g("payment_gateway_config");
		if(!$out){
			return [];
		}
		$out = json_decode($out,true);
		return $out;
	}

	function isBankTransfer(){
		return $this->g("bank_transfer");
	}

	function isCashOnDelivery(){
		return $this->g("cash_on_delivery");
	}

	/**
	 * Je toto online metoda?
	 */
	function isOnlineMethod(){
		// Even the bank transfer can be processed through a payment gateway
		return !is_null($this->getPaymentGateway()) && !$this->isBankTransfer();
	}

	function isDeletable(){
		return 0===$this->dbmole->selectInt("
			SELECT COUNT(*) FROM (
				(SELECT id FROM baskets WHERE payment_method_id=:payment_method LIMIT 1)
				UNION
				(SELECT id FROM orders WHERE payment_method_id=:payment_method LIMIT 1)
			)q
		",[":payment_method" => $this]) &&
		!Campaign::FindFirst("required_payment_method_id",$this);
	}

	function getVatRate(){
		return Cache::Get("VatRate",$this->getVatRateId());
	}

	/**
	 *	$payment_method->getVatPercent(); // ceska sazba
	 *	$payment_method->getVatPercent("DE"); // odpovidajici sazba pro Nemecko
	 *	$payment_method->getVatPercent($basket); // odpovidajici sazba pro zemi daneho basketu/objednavky
	 */
	function getVatPercent($country = null){
		$country = VatRate::ResolveCountry($country);
		$vat_percent = $this->getVatRate()->getVatPercent();
		if(is_null($country)){ return $vat_percent; }
		return VatRate::GetCorrespondingVatPercentForCountry($vat_percent,$country);
	}

	/**
	 *	$price = $payment_method->getPrice(); // vychozi cena
	 *	$price = $payment_method->getPrice("DE"); // cena s rozdilnym DPH, ale stejnou castkou vc. DPH
	 */
	function getPrice($country = null){
		return ApplicationHelpers::DelVat($this->getPriceInclVat(),$this->getVatPercent($country));
	}

	function getDesignatedForTagsLister(){
		return $this->getLister("Tags",[
			"table_name" => "payment_method_designated_for_tags",
		]);
	}

	function getDesignatedForTags(){
		return $this->getDesignatedForTagsLister()->getRecords();
	}

	function getExcludedForTagsLister(){
		return $this->getLister("Tags",[
			"table_name" => "payment_method_excluded_for_tags",
		]);
	}
		
	function getExcludedForTags(){
		return $this->getExcludedForTagsLister()->getRecords();
	}
}
