<?php
/**
 * Sazby DPH pro zahranicni zakazniky (region EU), viz VatRate::GetVatPercentForCountry().
 *
 * Na rozdil od (ceskych) VatRate zaznamu jde o cisty ciselnik pro vypocet -- nejsou
 * Rankable ani Translatable, nejsou FK cilem products/orders/etc. a spravuji se vyhradne
 * migracemi, ne skrze admin.
 */
class ForeignVatRate extends ApplicationModel {
}
