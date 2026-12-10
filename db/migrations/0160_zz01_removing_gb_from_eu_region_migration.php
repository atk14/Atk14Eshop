<?php
class Zz01RemovingGbFromEuRegionMigration extends ApplicationMigration {

	function up(){
		$EU = Region::GetInstanceByCode("EU");

		if(!$EU){ return; }

		foreach(["delivery_countries","invoice_countries"] as $k){
			$countries = $EU->g($k);
			if(!$countries){ continue; }

			$countries = json_decode($countries,true);
			$countries = array_combine($countries,$countries);
			if(!isset($countries["GB"])){ continue; }
			unset($countries["GB"]);
			$countries = array_values($countries);
			$countries = json_encode($countries);

			$EU->s($k,$countries);
		}
	}
}
