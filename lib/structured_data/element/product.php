<?php

namespace StructuredData\Element;
use StructuredData\Element\ImageObject;
use StructuredData\Element\Offer;

class Product extends \StructuredData\BaseElement {
	function __construct(\Card $item, $options=[]) {
		$this->options = $options;
		$this->item = $item;
	}

	protected function _getType() {
		return "Product";
	}

	// Returns fields that identify the item: sku, gtin13, etc.
	protected function _getIdentifierFields() {
		$out = ["sku" => $this->item->getFirstProduct()->getCatalogId()]; /* @todo vybrat spravny produkt */
		if ($_ean = (string)$this->item->getTechnicalSpecification("ean")) {
			$out["gtin13"] = $_ean;
		}
		return $out;
	}

	// Returns the brand/publisher field, or empty array when not applicable.
	protected function _getBrandField() {
		if ($_brand = $this->item->getBrand()) {
			return ["brand" => ["@type" => "Brand", "name" => "{$_brand}"]];
		}
		return [];
	}

	// Returns creator-related fields (author, illustrator, …), or empty array.
	protected function _getCreatorFields() {
		return [];
	}

	// Returns the offers array, or null when not applicable.
	// Book overrides this to return null since offers is handled by the Product element.
	protected function _getOffersArray() {
		$offers = count($this->item->getProducts()) > 1
			? new AggregateOffer($this->item, $this->options)
			: new Offer($this->item, $this->options);
		return $offers->toArray();
	}

	// Returns additionalProperty entries from visible technical specifications.
	// Book overrides this to return [] since additionalProperty is not a Book property.
	protected function _getAdditionalProperties() {
		$out = [];
		foreach ($this->item->getTechnicalSpecifications(["visible" => true]) as $ts) {
			$name = (string)$ts->getTechnicalSpecificationKey()->getKey();
			$value = (string)$ts->getContent();
			if (strlen($name) && strlen($value)) {
				$out[] = ["@type" => "PropertyValue", "name" => $name, "value" => $value];
			}
		}
		return $out;
	}

	function toArray() {
		if (!$this->item->getFirstProduct()) {
			return null;
		}
		# Search console has a limit 5000 characters for the length of description field. The length is calculated in JSON format.
		# So we convert it to json, truncate and convert back to string.
		$_description = new \String4(json_encode(strip_tags((string)$this->item->getTeaser())));
		$_description = $_description->truncate(5000, ["separator" => " "]);
		$_description = json_decode($_description->toString()) ?? '';
		$out = [
			"@context" => "https://schema.org",
			"@type" => $this->_getType(),
			"name" => $this->item->getName(),
			"description" => $_description,
		];
		$out += $this->_getIdentifierFields();
		$out += $this->_getCreatorFields();
		if ($_images = $this->item->getImages()) {
			$out["image"] = array_map(function ($i) { return (new ImageObject($i))->toArray(); }, $_images);
		}
		$out += $this->_getBrandField();
		if ($offersAry = $this->_getOffersArray()) {
			$out["offers"] = $offersAry;
		}
		if ($arAry = (new AggregateRating($this->item))->toArray()) {
			$out["aggregateRating"] = $arAry;
		}
		if ($additional_properties = $this->_getAdditionalProperties()) {
			$out["additionalProperty"] = $additional_properties;
		}
		return $out;
	}
}
