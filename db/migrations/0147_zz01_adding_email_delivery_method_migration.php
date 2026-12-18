<?php
class Zz01AddingEmailDeliveryMethodMigration extends ApplicationMigration {

	function up(){
		if(DeliveryMethod::GetInstanceByCode("email")){
			// in this project, the email delivery method has already created
			return;
		}

		($tag = Tag::GetInstanceByCode("delivery_by_email")) ||
		($tag = Tag::CreateNewRecord([
			"code" => "delivery_by_email",
			"tag" => "delivery by email",
			"tag_localized_cs" => "doručení e-mailem ", 
			"tag_localized_en" => "delivery by email",
		]));

		($dm = DeliveryMethod::GetInstanceByCode("email")) ||
		($dm = DeliveryMethod::CreateNewRecord([
			"code" => "email",
			"label_cs" => "Doručení e-mailem",
			"label_en" => "Delivery by email",
			"logo" => (string)Pupiq::CreateImage(__DIR__ . "/logos/email.png"),
			"price_incl_vat" => 0,
			"required_tag_id" => $tag,
		]));

		$payment_methods = PaymentMethod::FindAll("code IN ('pay_u','go_pay','gp_webpay','bank_transfer','testing_payment')");

		ShippingCombination::SetPaymentMethodsForDeliveryMethod($dm, $payment_methods);

		// pridani tagu k darkovym poukazum
		$products = Product::FindAll("catalog_id LIKE 'DKP%'");
		foreach($products as $product){
			$card = $product->getCard();
			$lister = $card->getTagsLister();
			if($lister->contains($tag)){ continue; }
			$lister->add($tag);
		}
	}
}
