<?php
class ApplicationBaseController extends Atk14Controller{

	/**
	 * @var Region
	 */
	var $current_region;

	/**
	 * @var User
	 */
	var $logged_user;

	/**
	 * @var User
	 * Rights, prices of this user will be applied.
	 */
	var $effective_user;

	/**
	 * @var Menu14
	 */
	var $breadcrumbs;

	/**
	 * Collector for meta and link tags belonging to head.
	 *
	 * @var HeadTags
	 */
	var $head_tags;

	/**
	 * @var LazyLoader
	 */
	var $lazy_loader;

	/**
	 * @var PriceFinder
	 */
	var $price_finder;

	/**
	 * @var Basket
	 */
	var $basket;

	/**
	 * @var FavouriteProductsAccessor
	 */
	var $favourite_products_accessor;

	/**
	 * @var Atk14Session
	 */
	var $permanentSession;

	/**
	 * @var StructuredData\Collector
	 */
	var $structured_data;

	function error404(){
		if($this->_redirected_on_error404()){
			return;
		}

		$this->response->setStatusCode(404);

		if($this->request->xhr()){
			// there's no need to render anything for XHR requests
			$this->render_template = false;
			return;
		}

		$this->template_name = "application/error404"; // see app/views/application/error404.tpl
		$this->page_title = $this->breadcrumbs[] = _("Page not found");
	}

	function _redirected_on_error404(){
		if($this->request->get() && !$this->request->xhr() && ($redirection = ErrorRedirection::GetInstanceByHttpRequest($this->request))){
			$redirection->touch();
			$this->_redirect_to($redirection->getDestinationUrl(),array(
        "moved_permanently" => $redirection->movedPermanently(),
      ));
			return true;
		}
	}

	function error403(){
		$this->page_title = $this->breadcrumbs[] = _("Forbidden");
		$this->response->setStatusCode(403);
		$this->template_name = "application/error403";
		if($this->request->xhr()){
			// there's no need to render anything for XHR requests
			$this->render_template = false;
		}
	}

	function _initialize(){
		$this->lazy_loader || ($this->lazy_loader = new LazyLoader());

		$this->_prepend_before_filter("application_before_filter");

		if(!$this->rendering_component){
			// keep these lines at the end of the _initialize() method
			$this->_prepend_before_filter("begin_database_transaction"); // _begin_database_transaction() is the very first filter
			$this->_append_after_filter("application_after_filter");
			$this->_append_after_filter("end_database_transaction"); // _end_database_transaction() is the very last filter
		}
	}

	function _before_filter(){
		// there's nothing here...
		// you can safely cover this method in a descendand without calling the parent
	}

	function _before_render(){
		global $ATK14_GLOBAL;

		$this->_setup_head_tags_in_before_render();

		if(!isset($this->tpl_data["breadcrumbs"]) && isset($this->breadcrumbs)){
			$this->tpl_data["breadcrumbs"] = $this->breadcrumbs;
		}
		if(!isset($this->tpl_data["head_tags"]) && isset($this->head_tags)){
			$this->tpl_data["head_tags"] = $this->head_tags;
		}

		$this->tpl_data["basket"] = $basket = $this->_get_basket();
		$this->tpl_data["current_region"] = $current_region = $basket->getRegion();
		$this->tpl_data["allowed_regions"] = $this->_get_allowed_regions();
		$this->tpl_data["current_currency"] = $basket->getCurrency();

		// data for language swith, see app/views/shared/_langswitch.tpl
		$all_languages = array(); // all language
		$supported_languages = array(); // all language but the current language, TODO: should be renamed to other_languages
		$current_language = null;
		$params_homepage = array("namespace" => "", "controller" => "main", "action" => "index");
		$params = ($this->request->get() && !preg_match('/^error/',$this->action)) ? $this->params->toArray() : $params_homepage;
		foreach($current_region->getLanguages() as $lang){
			$l = $lang->getId(); // "en", "cs", ...
			$locale = $lang->toArray();
			$params["lang"] = $lang->getId();
			$item = array(
				"lang" => $l,
				"name" => isset($locale["name"]) ? $locale["name"] : $l,
				"switch_url" => $this->_link_to($params,["with_hostname" => true]),
			);
			$all_languages[] = $item;
			if($this->lang==$l){
				$current_language = $item;
				continue;
			}
			$supported_languages[] = $item;
		}
		$this->tpl_data["current_language"] = $current_language;
		$this->tpl_data["all_languages"] = $all_languages;
		$this->tpl_data["supported_languages"] = $supported_languages;

		// It's better to write
		//	{$val|default:$mdash}
		// than
		//	{!$val|h|default:"&mdash;"}
		$this->tpl_data["mdash"] = "—";
		$this->tpl_data["nbsp"] = " ";

		$this->tpl_data["lazy_loader"] = $this->lazy_loader;

		$this->tpl_data += (array)$ATK14_GLOBAL->getConfig("theme/frontend");
	}

	function _application_before_filter(){
		global $ATK14_GLOBAL;

		$this->permanentSession = new Atk14Session( new SessionStorer([
			'cookie_expiration' => 84600*356,
			'session_name' => 'permanent'
		]));

		$this->current_region = $this->_get_current_region($redirect_to_http_host);
		if($redirect_to_http_host){
			$scheme = (defined("REDIRECT_TO_SSL_AUTOMATICALLY") && constant("REDIRECT_TO_SSL_AUTOMATICALLY")) ? "https" : $this->request->getScheme();
			return $this->_redirect_to("$scheme://".$redirect_to_http_host.$this->request->getUri(),array("moved_permanently" => true));
		}

		// Nastavime do maileru akt. region
		$this->mailer->current_region = $this->current_region;

		$this->response->setContentType("text/html");
		$this->response->setContentCharset(DEFAULT_CHARSET);
		$this->response->setHeader("Cache-Control","private, max-age=0, must-revalidate");
		$this->response->setHeader("Pragma","no-cache");

		// security headers
		$this->response->setHeader("X-Frame-Options","SAMEORIGIN"); // avoiding clickjacking attacks; "SAMEORIGIN", "DENY"
		$this->response->setHeader("X-XSS-Protection","1; mode=block");
		$this->response->setHeader("Referrer-Policy","strict-origin-when-cross-origin"); // "same-origin", "strict-origin", "strict-origin-when-cross-origin"...
		$this->response->setHeader("X-Content-Type-Options","nosniff");
		//$this->response->setHeader("Content-Security-Policy","default-src 'self'; script-src 'unsafe-inline' 'unsafe-eval';");

		//$this->response->setHeader("X-Powered-By","ATK14 Framework");

		if(
			(PRODUCTION && $this->request->get() && !$this->request->xhr() && ("www.".$this->request->getHttpHost()==ATK14_HTTP_HOST || $this->request->getHttpHost()=="www.".ATK14_HTTP_HOST)) ||
			(defined("REDIRECT_TO_CORRECT_HOSTNAME_AUTOMATICALLY") && constant("REDIRECT_TO_CORRECT_HOSTNAME_AUTOMATICALLY") && $this->request->getHttpHost()!=ATK14_HTTP_HOST)
		){
			// redirecting from http://example.com/xyz to http://www.example.com/xyz
			$scheme = (defined("REDIRECT_TO_SSL_AUTOMATICALLY") && constant("REDIRECT_TO_SSL_AUTOMATICALLY")) ? "https" : $this->request->getScheme();
			return $this->_redirect_to("$scheme://".ATK14_HTTP_HOST.$this->request->getUri(),array("moved_permanently" => true));
		}

		if(!$this->request->ssl() && defined("REDIRECT_TO_SSL_AUTOMATICALLY") && constant("REDIRECT_TO_SSL_AUTOMATICALLY") && !in_array("$this->namespace/$this->controller",["/remote_tests"])){
			return $this->_redirect_to_ssl();
		}

		// logged in user
		$this->logged_user = $this->tpl_data["logged_user"] = $this->_get_logged_user();
		$ATK14_GLOBAL->setValue("logged_user",$this->logged_user); // we need this in app/helpers/function.admin_menu.php
		$this->effective_user = $this->logged_user?:User::GetAnonymousUser();

		$this->favourite_products_accessor = $this->tpl_data["favourite_products_accessor"] = new FavouriteProductsAccessor($this->logged_user,$this->permanentSession);

		$this->breadcrumbs = new Menu14();
		$this->breadcrumbs[] = array(_("Home"),$this->_link_to(array("namespace" => "", "action" => "main/index")));
		$this->head_tags = new HeadTags();
		$this->_setup_head_tags();
		$this->structured_data = StructuredData\Collector::GetInstance($this);

		$basket = $this->_get_basket();
		$this->price_finder = $this->tpl_data["price_finder"] = PriceFinder::GetInstance($this->logged_user,$basket->getCurrency(),null,$basket->getVatCountry());
		PriceFinder::SetCurrentInstance($this->price_finder);

		if($this->_logged_user_required() && !$this->logged_user){
			return $this->_execute_action("error403");
		}

		// CookieConsent's cookie acts like a check cookie
		if(!SESSION_STORER_COOKIE_NAME_CHECK && !$this->request->getCookieVars()){
			$settings = CookieConsent::GetSettings($this->request);
			$settings->saveSettings($this->response,array("delete_rejected_cookies" => false));
		}
	}

	function _application_after_filter(){
		// in here everything is done
		// rendered template is in $this->response->buffer

		if(DEVELOPMENT && class_exists("Tracy\Debugger")){
			$bar = Tracy\Debugger::getBar();
			$bar->addPanel(new DbMolePanel($this->dbmole));
			$bar->addPanel(new TemplatesPanel());
			$bar->addPanel(new MailPanel($this->mailer));
			$bar->addPanel(new LazyLoaderPanel($this->lazy_loader));
		}
	}

	function _get_allowed_regions(){
		$regions = Region::GetActiveInstances();
		return $regions;
	}

	function _get_current_region(&$redirect_to_http_host = null){
		$redirect_to_http_host = null;

		$region = Region::GetRegionByDomain($this->request->getHttpHost());
		if($region && $region->getDefaultDomain()!==$this->request->getHttpHost()){
			$redirect_to_http_host = $region->getDefaultDomain();
		}
		if(!$region){
			$region = Cache::Get("Region",$this->permanentSession->g("region_id"));
		}
		if(!$region || !$region->isActive()){
			$region = Region::GetDefaultRegion();
		}

		// current region has to be found in allowed regions
		$allowed_regions = $this->_get_allowed_regions();
		if(!array_filter($allowed_regions,function($r) use($region){ return $r->getId()===$region->getId(); })){
			$region = $allowed_regions[0];
		}

		return $region;
	}

	/**
	 *
	 *	$basket = $this->_get_basket();
	 *	//
	 *	$basket = $this->_get_basket(true);
	 *	$basket = $this->_get_basket(["create_if_not_exists" => true]);
	 */
	function _get_basket($options = []){
		if(is_bool($options)){
			$options = [
				"create_if_not_exists" => $options
			];
		}

		$options += [
			"create_if_not_exists" => false,
			"user" => $this->logged_user,
			"region" => $this->_get_current_region(),
			"same_basket_in_all_regions" => definedef("SAME_BASKET_IN_ALL_REGIONS",true),
		];

		$session = $this->permanentSession;
		$user = $options["user"];
		$region = $options["region"];
		$session_key = $options["same_basket_in_all_regions"] ? "basket_id" : "basket_id/region=".$region->getId(); // "basket_id" or "basket_id/region=1"

		if($options["create_if_not_exists"] && $this->basket && $this->basket->isDummy() && $session && $session->cookiesEnabled()){
			$this->basket = null;
		}

		if($this->basket && $this->basket->getUserId()===($user ? $user->getId() : null)){
			$this->basket->setRegion($region);
			return $this->basket;
		}

		$basket = null;
		if($user){
			$basket = Basket::FindFirst("user_id",$user,"region_id",$region,["use_cache" => true]);
			if(!$basket && $options["same_basket_in_all_regions"]){
				$basket = Basket::FindFirst("user_id",$user,["use_cache" => true]);
			}
		}elseif($session && ($id = $session->g($session_key))){
			$basket = Basket::FindFirst("id",$id,"user_id",null,["use_cache" => true]);
		}

		if(!$basket && $options["create_if_not_exists"] && $session && $session->cookiesEnabled()){
			$basket = Basket::CreateNewRecord4UserAndRegion($user,$region,["use_cache" => true]);
			if(!$user){
				$session->s($session_key,$basket->getId());
			}
		}

		if(!$basket){
			$basket = Basket::GetDummyBasket($region,$this->logged_user);
		}
	
		$basket->setRegion($region);
		$this->basket = $basket;
		return $basket;
	}

	function _login_user($user,$options = array()){
		$options += array(
			"fake_login" => false,
		);

		if(!$options["fake_login"]){
			$current_basket = $this->_get_basket();
			if($current_basket && !$current_basket->isEmpty()){
				$new_basket = $this->_get_basket(["user" => $user, "create_if_not_exists" => true]);
				$new_basket->mergeBasket($current_basket);
			}
			$current_basket && !$current_basket->isDummy() && $current_basket->destroy();

			$new_favourite_products_accessor = new FavouriteProductsAccessor($user);
			$new_favourite_products_accessor->mergeFavouriteProductsAccessor($this->favourite_products_accessor);
			$this->favourite_products_accessor->destroy();
		}

		$key = $options["fake_login"] ? "fake_logged_user_id" : "logged_user_id";
		$this->session->s($key,$user->getId());
		$this->session->changeSecretToken(); // prevent from session fixation

		if($options["fake_login"]){
			$this->logger->info(sprintf("User#%s (%s, %s) just logged in administratively as User#%s (%s, %s) from %s",$this->logged_user->getId(),$this->logged_user->getLogin(),"$this->logged_user",$user->getId(),$user->getLogin(),"$user",$this->request->getRemoteAddr()));
		}else{
			$this->logger->info(sprintf("User#%s (%s, %s) just logged in from %s",$user->getId(),$user->getLogin(),"$user",$this->request->getRemoteAddr()));
			$user->s(array(
				"last_signed_in_at" => now(),
				"last_signed_in_from_addr" => $this->request->getRemoteAddr(),
				"last_signed_in_from_hostname" => $this->request->getRemoteHostname(),
				//
				"updated_at" => $user->g("updated_at"),
				"updated_by_user_id" => $user->g("updated_by_user_id"),
			));
		}
	}

	function _logout_user(&$stayed_logged_as_user = null){
		$stayed_logged_as_user = null;
		$logged_user = $this->_get_logged_user($really_logged_user);

		if(!$logged_user){
			// just for sure
			$this->session->clear("logged_user_id");
			$this->session->clear("fake_logged_user_id");
		}elseif($logged_user->getId()!=$really_logged_user->getId()){
			$stayed_logged_as_user = $really_logged_user;
			$this->session->clear("fake_logged_user_id");
			$this->logger->info(sprintf("User#%s (%s, %s) logged out administratively as User#%s (%s, %s) from %s",$really_logged_user->getId(),$really_logged_user->getLogin(),"$really_logged_user",$logged_user->getId(),$logged_user->getLogin(),"$logged_user",$this->request->getRemoteAddr()));
		}else{
			$this->session->clear("logged_user_id");
			$this->session->clear("fake_logged_user_id"); // just for sure
			$this->logger->info(sprintf("User#%s (%s, %s) logged out from %s",$logged_user->getId(),$logged_user->getLogin(),"$logged_user",$this->request->getRemoteAddr()));
		}
	}

	function _begin_database_transaction(){
		$this->dbmole->begin(array(
			"execute_after_connecting" => true
		));
	}

	function _end_database_transaction(){
		if(TEST){ return; } // perhaps you don't want to commit a transaction when you are testing
		$this->dbmole->isConnected() && $this->dbmole->commit();
	}

	function _rollback_database_transaction(){
		$this->dbmole->rollback();
		$this->_begin_database_transaction();
	}

	function _get_logged_user(&$really_logged_user = null){
		$really_logged_user = User::GetInstanceById($this->session->g("logged_user_id"));
		if($really_logged_user && !$really_logged_user->isActive()){ $really_logged_user = null; }

		if($really_logged_user && $really_logged_user->isAdmin()){
			$fakely_logged_user = User::GetInstanceById($this->session->g("fake_logged_user_id"));
		}

		return isset($fakely_logged_user) ? $fakely_logged_user : $really_logged_user;
	}

	function _logged_user_required(){
		return false;
	}

	function _add_something_to_breadcrumbs($title,$link){
		$title = strip_tags($title);
		if(is_array($link)){ $link = $this->_link_to($link); }
		$this->breadcrumbs[] = array($title,$link);
	}

	function _prepare_basket_edit_form($basket,$form){
		$form->set_action($this->_link_to(["namespace" => "", "action" => "baskets/edit"]));
		$form->set_up_for_basket($basket);
		return $form;
	}

	/**
	 * adding various meta tags into head
	 *
	 */
	protected function _setup_head_tags() {
		if (defined("PUPIQ_API_KEY")) {
			# force loading class which defines constants
			new Pupiq;
			if (defined("PUPIQ_PROXY_HOSTNAME")) {
				$ppq_proxy = PUPIQ_PROXY_HOSTNAME;
			}
			if (defined("PUPIQ_IMG_HOSTNAME")) {
				$ppq_img_hostname = PUPIQ_IMG_HOSTNAME;
			}

			if (isset($ppq_proxy) && $ppq_proxy) {
				$ppq_hostname = $ppq_proxy;
			} elseif(isset($ppq_img_hostname) && $ppq_img_hostname) {
				$ppq_hostname = $ppq_img_hostname;
			}

			if (isset($ppq_hostname) && $ppq_hostname!==$this->request->getHttpHost()) {
				$this->head_tags->addLinkTag("preconnect", ["href" => "//$ppq_hostname"]);
			}
		}
		if (class_exists("SystemParameter")) {
			$analytics_tracking_id = SystemParameter::ContentOn("app.trackers.google.analytics.tracking_id");
		} else {
			if (defined("GOOGLE_ANALYTICS_TRACKING_ID")) {
				$analytics_tracking_id = GOOGLE_ANALYTICS_TRACKING_ID;
			}
			if (defined("GOOGLE_SITE_VERIFICATION_META_TAG_CONTENT")) {
				$_contents = preg_split("/,/", constant("GOOGLE_SITE_VERIFICATION_META_TAG_CONTENT"));
				$_contents = array_filter($_contents);
				$_contents = array_unique($_contents);
				foreach($_contents as $_c) {
					$this->head_tags->addMetaTag("google-site-verification", $_c);
				}
			}
		}
		$gtm_container_id = $this->_get_gtm_container_id();
		$this->tpl_data["gtm_container_id"] = $gtm_container_id;
		if (isset($analytics_tracking_id)) {
			$this->head_tags->addPreconnect("https://www.google-analytics.com");
		}
		if (isset($analytics_tracking_id) || $gtm_container_id) {
			$this->head_tags->addPreconnect("https://www.googletagmanager.com");
		}
		$this->head_tags->addPreconnect("https://fonts.googleapis.com");

		# enable when font from that domain used
		#$this->head_tags->addLinkTag("preconnect", ["href" => "https://fonts.gstatic.com", "crossorigin"]);

		return;
		# @note next tags are set in templates for now
		# meta tags
		$this->head_tags->addHttpEquiv("content-language", $this->lang);
		$this->head_tags->setCharsetMeta(DEFAULT_CHARSET);

		$this->head_tags->addLinkTag("preload", ["href" => "/public/dist/webfonts/fa-solid-900.woff2", "as" => "font", "type" => "font/woff2"]);
		# adding preload using shortcut method
		$this->head_tags->addPreload("/public/dist/webfonts/fa-regular-400.woff2", ["as" => "font", "type" => "font/woff2", "crossorigin"]);
	}

	protected function _setup_head_tags_in_before_render() {
		$this->_head_tags_for_open_graph();
		$this->_setup_hreflang_for_head_tags();
	}

	protected function _head_tags_for_open_graph() {
		$this->head_tags->addProperty("og:url", $this->request->getUrl());
		$this->head_tags->setProperty("og:title", $this->_getOGTitle());
		$this->head_tags->setProperty("og:description", $this->_getOGDescription());
		$this->head_tags->setProperty("og:type", $this->_getOGType());
		$this->head_tags->addProperty("og:image", $this->_getOGImage());
		$this->head_tags->addProperty("og:site_name", $this->current_region->getApplicationName());
	}

	protected function _getOGImage() {
		return \HeadTags\Support\OpenGraph::GetImage($this);
	}

	protected function _getOGDescription() {
		return \HeadTags\Support\OpenGraph::GetDescription($this);
	}

	protected function _getOGTitle() {
		return \HeadTags\Support\OpenGraph::GetTitle($this);
	}

	protected function _getOGType() {
		return \HeadTags\Support\OpenGraph::GetType($this);
	}

	/**
	 *
	 *	$this->_create_newsletter_subscription_request("john.doe@example.com");
	 *	$this->_create_newsletter_subscription_request("john.doe@example.com",["name" => "John Doe", "vocative" => "Dear John"]);
	 */
	function _create_newsletter_subscription_request($email,$values = [],$options = []){
		$values["email"] = $email;

		$options += [
			"send_notification" => true,
			"create_request_if_subscription_exists" => false,
		];

		if(!$options["create_request_if_subscription_exists"] && NewsletterSubscriber::GetInstancesByEmail($email)){
			return null;
		}

		$nsr = NewsletterSubscriptionRequest::CreateNewRecord($values);

		if($options["send_notification"]){
			$this->mailer->notify_newsletter_subscription_request_creation($nsr);
		}

		return $nsr;
	}

	function _sign_up_for_newsletter($email,$values = [],$options = []){
		$values += [
			// "language" => $this->lang,
			// "subscribed_at_url" => $this->request->getUrl(),
		];

		$options += [
			"send_notification" => true,
		];

		$subscription_just_created = false;
		$ns = NewsletterSubscriber::SignUp($email,$values,$subscription_just_created);
		if($options["send_notification"] && $subscription_just_created){
			$this->mailer->notify_newsletter_subscription($ns);
		}
		return $ns;
	}

	/**
	 *
	 *	$this->tpl_data["canonical_url"] = $this->_build_canonical_url();
	 *	$this->tpl_data["canonical_url"] = $this->_build_canonical_url("index");
	 *	$this->tpl_data["canonical_url"] = $this->_build_canonical_url(["action" => "pages/detail", "id" => $this->page]);
	 */
	function _build_canonical_url($action_or_params = "",$params = []){
		if(!$action_or_params){
			$action_or_params = $this->action;
		}
		if(is_array($action_or_params)){
			$params = $action_or_params;
		}else{
			$params["action"] = $action_or_params;
		}
		return $this->_link_to($params,["with_hostname" => true]);
	}

	/**
	 * Returns the Google Tag Manager container ID for the current domain.
	 *
	 * When SystemParameter is available, looks up a domain-specific parameter first
	 * (app.trackers.google.tag_manager.container_id.<http-host-with-dots-replaced-by-underscores>),
	 * then falls back to the generic one (app.trackers.google.tag_manager.container_id).
	 * Dots in the hostname are replaced with underscores to avoid conflicting with
	 * the dot-based hierarchy used by the SystemParameter admin UI.
	 * Without SystemParameter, falls back to the GOOGLE_TAG_MANAGER_CONTAINER_ID constant.
	 *
	 * Override this method in a descendant controller to implement custom per-domain
	 * or per-region logic.
	 *
	 *	// config/local_config/settings.php example for a multi-domain setup:
	 *	define("GOOGLE_TAG_MANAGER_CONTAINER_ID", "GTM-DEFAULT");
	 *
	 *	// in app/controllers/application_controller.php:
	 *	protected function _get_gtm_container_id() {
	 *		$map = [
	 *			"www.example.cz" => "GTM-CZXXXX",
	 *			"www.example.sk" => "GTM-SKXXXX",
	 *		];
	 *		return $map[$this->request->getHttpHost()] ?? parent::_get_gtm_container_id();
	 *	}
	 */
	protected function _get_gtm_container_id() {
		if (class_exists("SystemParameter")) {
			$host = str_replace(".", "_", $this->request->getHttpHost());
			$id = SystemParameter::ContentOn("app.trackers.google.tag_manager.container_id.$host");
			if ($id) { return $id; }
			return SystemParameter::ContentOn("app.trackers.google.tag_manager.container_id");
		}
		if (defined("GOOGLE_TAG_MANAGER_CONTAINER_ID")) {
			return GOOGLE_TAG_MANAGER_CONTAINER_ID;
		}
		return null;
	}

	protected function _setup_hreflang_for_head_tags() {
		global $ATK14_GLOBAL;

		// global kill switch
		if(defined("HREFLANG_ENABLED") && !HREFLANG_ENABLED) { return; }
		// per-request kill switch (set via _disable_hreflang())
		if(isset($this->_hreflang_enabled) && !$this->_hreflang_enabled) { return; }
		// pages with noindex don't need hreflang
		if($this->head_tags->hasNoindex()) { return; }

		$locales = $ATK14_GLOBAL->getConfig("locale");
		if(!(sizeof($locales) > 1)) { return; }

		// merge global + per-request disabled langs
		$disabled_langs = defined("HREFLANG_DISABLED_LANGS") ? (array)HREFLANG_DISABLED_LANGS : [];
		if(!empty($this->_hreflang_disabled_langs)) {
			$disabled_langs = array_merge($disabled_langs, (array)$this->_hreflang_disabled_langs);
		}

		$active_locales = array_diff_key($locales, array_flip($disabled_langs));
		// at least 2 active languages needed for hreflang to make sense
		if(count($active_locales) < 2) { return; }

		$params_homepage = ["namespace" => "", "controller" => "main", "action" => "index"];
		$params = ($this->request->get() && !preg_match('/^error/', $this->action)) ? $this->params->toArray() : $params_homepage;

		$default_lang = $ATK14_GLOBAL->getDefaultLang();
		$default_url = null;
		$langs = [];

		foreach($active_locales as $lang => $locale) {
			$params["lang"] = $lang;
			// per-request URL override (set via _set_hreflang_url())
			$_url = isset($this->_hreflang_urls[$lang])
				? $this->_hreflang_urls[$lang]
				: $this->_link_to($params, ["with_hostname" => true]);

			$langs[] = ["lang" => $lang, "url" => $_url];

			list($locale_lang) = preg_split("/\./", $locale["LANG"] . ".");
			$langs[] = ["lang" => strtr($locale_lang, "_", "-"), "url" => $_url];

			if($lang === $default_lang) { $default_url = $_url; }
		}

		foreach($langs as $lang) {
			$this->head_tags->addLinkTag("alternate", ["hreflang" => $lang["lang"], "href" => $lang["url"]]);
		}
		if($default_url) {
			$this->head_tags->addLinkTag("alternate", ["hreflang" => "x-default", "href" => $default_url]);
		}
	}

	/**
	 * Disable hreflang for the current request.
	 *
	 * Usage in a controller action:
	 *   $this->_disable_hreflang();      // disable completely (e.g. noindex pages)
	 *   $this->_disable_hreflang("sk");  // disable one language (e.g. translation not ready)
	 *
	 * Note: on a 2-language site, disabling one language leaves fewer than 2 active locales,
	 * which suppresses hreflang entirely — useful when one language version has noindex.
	 */
	protected function _disable_hreflang($lang = null) {
		if($lang === null) {
			$this->_hreflang_enabled = false;
		} else {
			$this->_hreflang_disabled_langs[] = $lang;
		}
	}

	/**
	 * Mark a sibling language version as noindex, removing it from the hreflang set.
	 *
	 * Use this when the current page is indexable but another language version is not
	 * (e.g. translation not ready). Google requires that all pages in an hreflang set
	 * are indexable — a noindex URL must not appear in hreflang.
	 *
	 * The noindex language is excluded from hreflang. If fewer than 2 active languages
	 * remain afterwards, hreflang is suppressed entirely (including for the current language).
	 *
	 * Usage:
	 *   $this->_set_lang_noindex("sk");  // sk has noindex → exclude sk; cs+en keep hreflang
	 *   $this->_set_lang_noindex("cs");  // on a 2-lang site → fewer than 2 remain → no hreflang at all
	 */
	protected function _set_lang_noindex($lang) {
		$this->_hreflang_disabled_langs[] = $lang;
	}

	/**
	 * Override the hreflang URL for a specific language.
	 * Useful when the translated version lives under a different slug.
	 *
	 * Usage:
	 *   $this->_set_hreflang_url("en", "https://example.com/en/page/");
	 */
	protected function _set_hreflang_url($lang, $url) {
		$this->_hreflang_urls[$lang] = $url;
	}
}
