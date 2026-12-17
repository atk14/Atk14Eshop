<?php
require_once(__DIR__."/trait_otp_verification.php");

class OrderWithdrawalRequestsController extends ApplicationController {

	use TraitOtpVerification;

	function create_new(){
		$this->_prepare_create_new_title();

		$this->_walk([
			"get_order",
			"send_otp",
			"authorize",
			"get_data",
		]);
	}

	function _prepare_create_new_title(){
		if($this->logged_user){
			$this->breadcrumbs[] = [_("Můj účet"),$this->_link_to("users/detail")];
			$this->breadcrumbs[] = [_("Objednávky"),$this->_link_to("orders/index")];
		}
		$this->page_title = $this->breadcrumbs[] = _("Odstoupení od kupní smlouvy");
	}

	function create_new__get_order(){
		//$this->_save_return_uri();
		if($this->params->defined("order_no") && ($d = $this->form->validate($this->params))){
			$order = Order::FindFirst("order_no",$d["order_no"]);
			if(!$order){
				$this->form->set_error("order_no",_("Taková objednávka neexistuje"));
				return;
			}
			if(!OrderWithdrawalRequest::CanOrderBeWithdrawn($order,$reason)){
				$this->form->set_error("order_no",$reason);
				return;
			}

			return [
				"order_id" => $order->getId(),
				// "return_uri" => $this->_get_return_uri(),
			];
		}
	}

	function create_new__send_otp(){
		$order = $this->_get_order();
		$this->tpl_data["order"] = $order;

		return $this->_send_otp([
			"skip" => $this->logged_user && $order->getUserId()===$this->logged_user->getId(),
			"object_key" => $order->getId(),
			"recipient" => $order->getEmail(),
			"subject" => $order,
		]);
	}

	function create_new__authorize(){
		$order = $this->_get_order();
		$this->tpl_data["order"] = $order;

		return $this->_authorize([
			"skip" => $this->logged_user && $order->getUserId()===$this->logged_user->getId(),
			"object_key" => $order->getId(),
		]);
	}

	function create_new__get_data(){
		$order = $this->_get_order();
		$this->form->tune_for_order($order);

		$this->tpl_data["order"] = $order;

		if($this->request->post() && ($d = $this->form->validate($this->params))){
			$products = $d["products"];
			unset($d["products"]);
			$d["order_id"] = $order;
			$d["reasons"] = json_encode($d["reasons"]);

			// Objednavka musi byt porad vratitelna
			myAssert(OrderWithdrawalRequest::CanOrderBeWithdrawn($order));

			$ow = OrderWithdrawalRequest::CreateNewRecord($d);
			foreach($products as $product){
				$product = Cache::Get("Product",$product);
				$order_item = OrderItem::FindFirst("order_id",$order,"product_id",$product);
				$unit = $product->getUnit();
				OrderWithdrawalRequestItem::CreateNewRecord([
					"order_withdrawal_request_id" => $ow,
					"product_id" => $product,
					"amount" => $order_item->getAmount(),
				]);
			}

			$this->mailer->notify_order_withdrawal_request($ow);

			$this->_clear_walking_state();
			$this->_redirect_to("created");
		}
	}

	function created(){
		$this->_prepare_create_new_title();
	}

	function _before_filter(){
		if(!ORDER_WITHDRAWAL_REQUESTS_ENABLED){
			return $this->_execute_action("error404");
		}
		$this->head_tags->setMetaTag("robots","noindex,noarchive");
	}

	function _get_order(){
		return Cache::Get("Order",$this->returned_by["get_order"]["order_id"]);
	}
}
