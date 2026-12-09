<?php
/**
 *
 * @fixture vouchers
 * @fixture users
 * @fixture regions
 * @fixture products
 * @fixture pricelist_items
 * @fixture delivery_methods
 * @fixture payment_methods
 * @fixture vat_rates
 */
class TcVoucher extends TcBase {

	function test_CreateNewRecord(){
		$voucher1 = Voucher::CreateNewRecord(["discount_amount" => 100, "voucher_code" => "12345678"]);
		$voucher2 = Voucher::CreateNewRecord(["discount_amount" => 100]);
		$voucher3 = Voucher::CreateNewRecord(["discount_amount" => 100]);

		$this->assertEquals("12345678",$voucher1->getVoucherCode());
	}

	function test_PrepareVoucherCode(){
		$code1 = Voucher::PrepareVoucherCode(["length" => 10]);
		$code2 = Voucher::PrepareVoucherCode(["length" => 10]);

		$this->assertEquals(10,strlen($code1));
		$this->assertEquals(10,strlen($code2));

		$this->assertNotEquals($code1,$code2);

		$code3 = Voucher::PrepareVoucherCode(["length" => 12]);
		$code4 = Voucher::PrepareVoucherCode(["length" => 12]);

		$this->assertEquals(12,strlen($code3));
		$this->assertEquals(12,strlen($code4));

		$this->assertNotEquals($code3,$code4);
	}

	function test_isApplicable(){
		$voucher = $this->vouchers["free_shipping"];
		$inactive_voucher = $this->vouchers["inactive_voucher"];

		$basket = $this->_prepareEmptyBasket();

		$this->assertFalse($voucher->isApplicable($basket,$err_msg));
		$this->assertEquals("The voucher cannot be applied in empty basket",$err_msg);

		$basket->setProductAmount($this->products["green_tea"],1);

		$this->assertTrue($voucher->isApplicable($basket,$err_msg));

		$this->assertFalse($inactive_voucher->isApplicable($basket,$err_msg));
		$this->assertStringContains("cannot be applied",$err_msg);
	}

	/**
	 * A gift voucher created from an order should have its URL built on that order's region,
	 * not on the first region from the voucher's own (potentially multi-region) configuration.
	 */
	function test_getUrl(){
		$basket = $this->_prepareEmptyBasket(); // region "CR", see TcBase::_prepareEmptyBasket()
		$basket->addProduct($this->products["wooden_button"],1);
		$order = $basket->createOrder();
		$order_item = $order->getItems()[0];

		$this->assertEquals("CR",$order->getRegion()->getCode());

		$voucher = Voucher::CreateNewRecord([
			"discount_amount" => 200,
			"gift_voucher" => true,
			"vat_rate_id" => $this->vat_rates["twenty_one"],
			"regions" => json_encode([$this->regions["SK"]->getCode() => true]),
		]);

		$region_sk = $this->regions["SK"];
		$region_cr = $this->regions["CR"];

		// Without a link to an order, the region from the voucher's own configuration is used
		$this->assertEquals($voucher->getUrl($region_sk),$voucher->getUrl());

		// Once the voucher is linked to a specific order item (it's a gift voucher
		// purchased in that order), the order's own region is used instead
		$voucher->s(["originator_order_item_id" => $order_item->getId()]);
		$this->assertEquals($voucher->getUrl($region_cr),$voucher->getUrl());
	}
}
