<?php
/**
 * Model class for user records
 *
 * Uses lib/myblowfish.php for passwords hashing.
 * See test/models/tc_user.php for basic usage.
 */
class User extends ApplicationModel{

	const ID_SUPERADMIN = 1;
	const ID_ANONYMOUS = 2; // see db/migrations/0117_altering_users.sql
	const ID_ROBOT = 3;

	/**
   * Returns user when login and password are correct and user is active and not deleted
	 * 
	 *	$user = User::Login("rambo","secret");
	 */
	static function Login($login,$password,&$bad_password = false){
		$bad_password = false;
	  $user = User::FindByLogin($login);
		if(!$user){ return; }
		if($user->isDeleted()){ return; }
		if(!$user->isActive()){ return; }
	  if($user->isPasswordCorrect($password)){
			return $user;
		}
		$bad_password = true;
	}

	/**
	 *
	 *	$user = User::CreateNewRecord(array(
	 *		"login" => "rambo",
	 *		"password" => "secret"
	 *	)); // returns user with hashed password
	 */
	static function CreateNewRecord($values,$options = array()){
		global $ATK14_GLOBAL;

		if(isset($values["password"])){
			$values["password"] = MyBlowfish::Filter($values["password"]);
		}

		$anonymous = self::GetAnonymousUser();
		if($anonymous){
			$values += [
				"pricelist_id" => $anonymous->g("pricelist_id"),
				"base_pricelist_id" => $anonymous->g("base_pricelist_id"),
				"language" => $ATK14_GLOBAL->getLang(), // when the anonymous user exists, the field users.language also exists
			];
		}

	  return parent::CreateNewRecord($values,$options);
	}

	static function GetAnonymousUser(){
		return Cache::Get("User",User::ID_ANONYMOUS);
	}

	static function GetRobot(){
		return Cache::Get("User",User::ID_ROBOT);
	}

	function getLogin(){
		$login = $this->g("login");
		if($this->isDeleted()){
			// john.doe~deleted-123 -> john.doe
			$login = preg_replace('/~deleted-\d+$/','',$login);
		}
		return $login;
	}

	/**
	 * On a record update it provides transparent password hashing
	 *
	 * A new password won't be stored in database in plain form:
	 *
	 *	$rambo->setValues(array("password" => "secret123"));
	 *	// or $rambo->setValue("password","secret123");
	 *	// or $rambo->s("password","secret123");
	 */
	function setValues($values,$options = array()){
		$options += [
			"sync_baskets" => false,
		];
		$sync_baskets = $options["sync_baskets"];
		unset($options["sync_baskets"]);

		if(isset($values["password"])){
			$values["password"] = MyBlowfish::Filter($values["password"]);
		}

		// Kazdy region muze mit az jeden otevreny kosik tohoto uzivatele (unq_baskets_userid_regionid).
		// Synchronizace je ve vychozim stavu VYPNUTA (option "sync_baskets") -- zapina se jen explicitne
		// tam, kde to dava smysl (napr. UsersController::edit() ve verejnem namespace), aby se nerozjela
		// nekontrolovane pri kazde uprave uzivatele odkudkoliv (admin, API, importy, migrace, ...).
		// Pred ulozenim zmen si pro kazdy kosik zapamatujeme, jake udaje by do nej zkopiroval (dosud
		// nezmeneny) profil -- podle toho se po ulozeni pozna, jestli kosik v checkoutu rucne neupravil
		// uzivatel sam (pak se nechava na pokoji, viz Basket::SyncAddressDataForUser()).
		// Anonymni uzivatel (viz isAnonymous()) nema skutecny profil a kosiky by se mu neomylem
		// nemely propojovat (stejna opatrnost jako napr. Basket::_getAddressOrDelivery()).
		$baskets = ($sync_baskets && $this->getId() && !$this->isAnonymous()) ? Basket::FindAll("user_id",$this) : [];
		$old_values_by_basket_id = [];
		foreach($baskets as $basket){
			$old_values_by_basket_id[$basket->getId()] = Basket::_GetValuesFromUserProfile($this,$basket->getDeliveryCountriesAllowed());
		}

		$out = parent::setValues($values,$options);

		if($baskets){
			Basket::SyncAddressDataForUser($this,$baskets,$old_values_by_basket_id);
		}

		return $out;
	}

	function isPasswordCorrect($password){
		return MyBlowfish::CheckPassword($password,$this->getPassword());
	}

	function getName(){
		$name = trim($this->getFirstname()." ".$this->getLastname());
		if(strlen($name)){ return $name; }
		return $this->getLogin();
	}

	function isAdmin(){ return $this->getIsAdmin(); }

	function isSuperAdmin(){ return $this->getId()==self::ID_SUPERADMIN; }

	function isAnonymous(){ return $this->getId()==self::ID_ANONYMOUS; }

	function isRobot(){ return $this->getId()===self::ID_ROBOT; }

	function isPasswordRecoveryAllowed(){
		return
			$this->isActive() &&
			strlen((string)$this->getEmail())>0 &&
			!$this->isSuperAdmin() &&
			!in_array($this->getId(),[
				self::ID_SUPERADMIN,
				self::ID_ANONYMOUS,
				self::ID_ROBOT,
			]);
	}

	function toString(){ return (string)$this->getName(); }

	function isActive(){ return !$this->isDeleted() && $this->g("active"); }

	function hasPassword(){
		return MyBlowfish::IsHash($this->getPassword());
	}

	function isDeletable(){ return !in_array($this->getId(),array(self::ID_SUPERADMIN,self::ID_ANONYMOUS)); }

	function getPricelist(){
		return Cache::Get("Pricelist",$this->getPricelistId());
	}

	function getBasePricelist(){
		return Cache::Get("Pricelist",$this->getBasePricelistId());
	}

	function getSpecialPricelistsLister(){
		return $this->getLister("SpecialPricelists");
	}

	function getSpecialPricelists(){
		return $this->getSpecialPricelistsLister()->getRecords();
	}

	function getCustomerGroups(){
		static $ALL_CUSTOMER_GROUPS;
		if(!$ALL_CUSTOMER_GROUPS){
			$ALL_CUSTOMER_GROUPS = CustomerGroup::FindAll(["use_cache" => true]);
		}

		$lister = $this->getLister("CustomerGroups");
		$ids = $lister->getRecordIds(); // groups saved in db

		$ids[] = CustomerGroup::GetInstanceByCode($this->isAnonymous() ? "unregistered" : "registered"); // unregistered or registered group is not saved in db

		// Here is the place for other application-specific customer groups...
	
		$ids = TableRecord::ObjToId($ids);
		$out = [];
		foreach($ALL_CUSTOMER_GROUPS as $cg){
			if(in_array($cg->getId(),$ids)){
				$out[] = $cg;
			}
		}
		
		return $out;
	}

	/**
	 *
	 *	$user->isInCustomerGroup("vip_customers"); // code
	 *	// or
	 *	$user->isInCustomerGroup($id); // integer
	 *	// or
	 *	$user->isInCustomerGroup($customer_group); // object of CustomerGroup
	 */
	function isInCustomerGroup($group){
		if(is_numeric($group) && ($g = Cache::Get("CustomerGroup",$group))){
			$group = $g;
		}elseif(!is_object($group)){
			$group = CustomerGroup::GetInstanceByCode($group);
		}
		if(!$group){
			return false;
		}
		foreach($this->getCustomerGroups() as $g){
			if($g->getId()==$group->getId()){
				return true;
			}
		}
		return false;
	}

	/**
	 * Safely sets only customer groups which can be set manually
	 */
	function setManuallyAssignableCustomerGroups($groups){
		$lister = $this->getLister("CustomerGroups");

		$ids = TableRecord::ObjToId($groups);
		foreach(CustomerGroup::FindAll() as $cg){
			if(!$cg->isManuallyAssignable()){ continue; }
			if($lister->contains($cg) && !in_array($cg->getId(),$ids)){
				$lister->remove($cg);
			}elseif(!$lister->contains($cg) && in_array($cg->getId(),$ids)){
				$lister->append($cg);
			}
		}
	}

	function isDeleted(){
		return $this->getDeleted();
	}

	function destroy($delete_for_real = false){
		if($delete_for_real){
			return parent::destroy($delete_for_real);
		}

		if($this->isDeleted()){
			return null;
		}

		$this->s(array(
			"deleted" => true,
			"deleted_at" => now(),
			"login" => sprintf("%s~deleted-%s",$this->getLogin(),$this->getId()),
			"password" => null,
		));
	}

	function toHumanReadableString(){
		$out = [];
		$out[] = $this->getName();
		$out[] = $this->getCompany();
		if($this->isDeleted()){
			$out[] = _("deleted user");
		}elseif(!$this->isActive()){
			$out[] = _("inactive user");
		}
		if($this->isAdmin()){
			$out[] = _("administrator");
		}
		$out = array_filter($out);
		
		return sprintf("%s (%s)",$this->getLogin(),join(", ",$out));
	}
}
