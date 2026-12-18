<?php
use StructuredData\Element\Book as BookStructuredData;
use StructuredData\Element\BreadcrumbList;
use StructuredData\Element\Product;

class CardsController extends ApplicationController{

	function detail(){
		$card = $this->card;

		if(!$card->isViewableInEshop()){
			return $this->_execute_action("error404");
		}

		$products = $card->getProducts();

		$current_product = null;
		if($this->params->defined("product_id") && !($current_product = Cache::Get("Product",$this->params->getInt("product_id")))){
			return $this->_execute_action("error404");
		}

		if($current_product && $current_product->getCardId()!==$card->getId()){
			// The $current_product is not a product variant of the $card
			return $this->_execute_action("error404");
		}
		
		if($current_product && !array_filter($products,function($p) use($current_product){ return $p->getId()===$current_product->getId(); })){
			// The $current_product is not within currently visible $products
			$params = $this->params->toArray();
			unset($params["product_id"]);
			$this->_redirect_to($params,["moved_permanently" => true]);
			return;
		}

		if(!$current_product){
			$current_product = $products ? $products[0] : null;
		}

		if($card->isDeleted() || !$card->isVisible()){
			// In case of a deleted or invisible product, the HTTP 404 Not Found status is set but the product is displayed on the page.
			$this->response->setStatusCode("404");
		}else{
			$this->_save_card_displayed($card,$current_product);
		}

		$this->page_title = $card->getPageTitle();
		$this->page_description = $card->getPageDescription();

		$this->tpl_data["products"] = $products;
		$this->tpl_data["current_product"] = $current_product;
		$this->tpl_data["categories"] = $card->getCategories(array("consider_invisible_categories" => false, "consider_filters" => false, "deduplicate" => true));
		$this->tpl_data["starting_price"] = $this->price_finder->getStartingPrice($card);
		$this->tpl_data["main_creators"] = CardCreator::GetMainCreatorsForCard($card);
		$this->tpl_data["related_cards"] = $related_cards = $card->getViewableRelatedCards();
		$this->tpl_data["consumables"] = $consumables = $card->getConsumables();
		$this->tpl_data["accessories"] = $accessories = $card->getViewableAccessories();
		if(PRODUCT_RECOMMENDATIONS_ENABLED){
			$this->tpl_data["also_bought_cards"] = $this->selling_advisor->getRecommendedCardsForCard($card, array(
				"price_finder" => $this->price_finder,
				"exclude_cards" => $related_cards + $consumables + $accessories,
				"best_sellers_enabled" => false,
				"limit" => 6,
			));
		}

		$this->_add_card_to_breadcrumbs($card);
		$bclist = new BreadcrumbList($card->getPrimaryCategory(), ["add_parent_elements" => true, "add_index" => false]);
		$bclist->addListItem($card);
		$this->structured_data->addItem($bclist);
		if(!($card->isDeleted() || !$card->isVisible())){
			$this->structured_data->addItem(new Product($card, ["price_finder" => $this->price_finder, "basket" => $this->basket]));
			$_pt = $card->getProductType();
			if ($_pt && $_pt->getCode() === 'book') {
				$this->structured_data->addItem(new BookStructuredData($card, ["price_finder" => $this->price_finder, "basket" => $this->basket]));
			}
		}

		// Urceni typu obrazkove galerie: normal nebo with_variants
		// - with_variants: produkt ma varianty, ktere maji alespon 2 sve obrazky
		// - normal: vsechny jine pripady
		$products = $card->getProducts();
		$gallery_variant = "normal";
		if(sizeof($products)>1){
			$images = array_map(function($product){ return $product->getImage(false); },$products);
			$images = array_filter($images);
			if(sizeof($images)>0){
				$gallery_variant = "with_variants";
			}
		}
		$this->tpl_data["gallery_variant"] = $gallery_variant;

		if(CUSTOMER_REVIEWS_ENABLED){
			$this->tpl_data["rating"] = CustomerReview::GetRatingFor($card,$review_count);
			$this->tpl_data["review_count"] = $review_count;
		}

		$canonical_params = ["controller" => $this->controller, "action" => $this->action, "id" => $this->card];
		if($card->hasVariants() && $this->params->defined("product_id") && $current_product){
			$canonical_params["product_id"] = $current_product;
		}
		$this->head_tags->setCanonical(Atk14Url::BuildLink($canonical_params, ["with_hostname" => true]));

		$this->datalayer->push(new DatalayerGenerator\MessageGenerators\GA4\ViewItem($card, ["items" => $products], ["price_finder" => $this->price_finder]));
	}

	function _before_filter(){
		$this->_find("card");
	}
}
