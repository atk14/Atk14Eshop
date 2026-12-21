<?php

namespace StructuredData\Element;

class Book extends Product {

	protected function _getType() {
		return "Book";
	}

	protected function _getIdentifierFields() {
		$out = [];
		if ($_isbn = (string)$this->item->getTechnicalSpecification("isbn")) {
			$out["isbn"] = $_isbn;
		}
		return $out;
	}

	protected function _getBrandField() {
		if ($_brand = $this->item->getBrand()) {
			return ["publisher" => ["@type" => "Organization", "name" => "{$_brand}"]];
		}
		return [];
	}

	// Offers are handled by the Product element emitted alongside Book on the same page.
	protected function _getOffersArray() {
		return null;
	}

	protected function _getAdditionalProperties() {
		return [];
	}

	protected function _getCreatorFields() {
		$authors = [];
		$author_role = \CreatorRole::GetInstanceByCode("author");
		if ($author_role) {
			foreach (\CardCreator::GetCreatorsForCard($this->item, $author_role) as $cc) {
				$authors[] = ["@type" => "Person", "name" => $cc->getCreator()->getName()];
			}
		}
		if (!$authors) {
			foreach (\CardCreator::GetMainCreatorsForCard($this->item) as $cc) {
				$authors[] = ["@type" => "Person", "name" => $cc->getCreator()->getName()];
			}
		}
		if ($authors) {
			return ["author" => count($authors) === 1 ? $authors[0] : $authors];
		}
		return [];
	}
}
