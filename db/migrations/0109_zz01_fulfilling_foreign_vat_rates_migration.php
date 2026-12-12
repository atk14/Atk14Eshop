<?php
class Zz01FulfillingForeignVatRatesMigration extends ApplicationMigration {

	// Country => [rate_level => vat_percent]
	const RATES = [
		"BE" => ["standard" => 21, "reduced" => 6], // Belgium
		"BG" => ["standard" => 20, "reduced" => 9], // Bulgaria
		"DK" => ["standard" => 25], // Denmark
		"EE" => ["standard" => 22, "reduced" => 9], // Estonia
		"FI" => ["standard" => 25.5, "reduced" => 10], // Finland
		"FR" => ["standard" => 20, "reduced" => 10], // France
		"GR" => ["standard" => 24, "reduced" => 6], // Greece
		"NL" => ["standard" => 21, "reduced" => 9], // Netherlands
		"IE" => ["standard" => 23, "reduced" => 9], // Ireland
		"IT" => ["standard" => 22, "reduced" => 4], // Italy
		"LT" => ["standard" => 21, "reduced" => 9], // Lithuania
		"LV" => ["standard" => 21, "reduced" => 12], // Latvia
		"HU" => ["standard" => 27, "reduced" => 5], // Hungary
		"DE" => ["standard" => 19, "reduced" => 7], // Germany
		"PL" => ["standard" => 23, "reduced" => 8], // Poland
		"PT" => ["standard" => 23, "reduced" => 6], // Portugal
		"AT" => ["standard" => 20, "reduced" => 10], // Austria
		"RO" => ["standard" => 19, "reduced" => 9], // Romania
		"SK" => ["standard" => 23, "reduced" => 19, "second_reduced" => 5], // Slovakia
		"SI" => ["standard" => 22, "reduced" => 5], // Slovenia
		"ES" => ["standard" => 21, "reduced" => 4], // Spain
		"SE" => ["standard" => 25, "reduced" => 6], // Sweden
	];

	function up(){
		// Tests use a fixture instead (test/fixtures/foreign_vat_rates.yml)
		if(TEST){ return; }

		// To fill foreign_vat_rates in your eshop, comment out this return.
		//
		// If this migration was already processed (most installations, since it's a no-op by
		// default), editing this file alone isn't enough -- migrate won't re-run an already
		// processed migration. Re-run it explicitly with --force:
		//   ./scripts/migrate --force 0109_zz01_fulfilling_foreign_vat_rates_migration.php
		return;

		$this->dbmole->doQuery("DELETE FROM foreign_vat_rates");

		foreach(self::RATES as $country => $rates){
			foreach($rates as $rate_level => $vat_percent){
				ForeignVatRate::CreateNewRecord([
					"country" => $country,
					"rate_level" => $rate_level,
					"vat_percent" => $vat_percent,
				]);
			}
		}
	}
}
