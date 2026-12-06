<?php
/**
 * Smarty function to build a product image alt text.
 *
 * Usage:
 *   {card_image_alt card=$card assign=_alt_default}
 *   {card_image_alt card=$card product=$product suffix=$_alt_suffix creators=$main_creators assign=_alt_default}
 *
 * Parameters:
 *   card     - Card object (required)
 *   product  - Product object; its label is appended to the card name when present (optional)
 *   suffix   - String appended at the end, e.g. "Hlavní obrázek" (optional)
 *   creators - Array/Lister of Creator objects; included for book product type (optional)
 */
function smarty_function_card_image_alt($params, &$smarty) {
    $params += ['product' => null, 'suffix' => null, 'creators' => array()];
    $card     = $params['card'];
    $product  = $params['product'];
    $suffix   = $params['suffix'];
    $creators = $params['creators'];

    $base = $card->getName();
    if ($product && $product->getLabel()) {
        $base .= ' ' . $product->getLabel();
    }

    $middle = '';
    if ($creators && $card->getProductType() && $card->getProductType()->getCode() == 'book') {
        $names = array();
        foreach ($creators as $creator) {
            $names[] = (string)$creator;
        }
        $middle = implode(', ', $names);
    }

    $parts = array_filter(array($base, $middle, $suffix));
    return implode(' - ', $parts);
}
