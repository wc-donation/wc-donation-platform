<?php
/**
 * Tests for the PDF Invoices and Polylang integrations.
 *
 * @package WC_Donation_Platform\Tests
 */

class WCDP_Test_Document
{
	public $order;
	private $type;

	public function __construct(string $type, $order)
	{
		$this->type  = $type;
		$this->order = $order;
	}

	public function get_type(): string
	{
		return $this->type;
	}
}

class IntegrationsTest extends WCDP_TestCase
{
	private function donation_order(int $product_id = 10): WC_Order
	{
		wcdp_test_set_post_meta($product_id, '_donable', 'yes');

		$order        = new WC_Order();
		$order->id    = 99;
		$order->items = array(new WC_Order_Item_Product($product_id));

		return $order;
	}

	public function test_pdf_template_path_is_added_without_losing_paths(): void
	{
		$paths = WCDP_Pdf_Invoices::add_template(array('theme' => '/theme/pdf/'));

		$this->assertSame('/theme/pdf/', $paths['theme']);
		$this->assertSame(
			WCDP_DIR . 'includes/integrations/woocommerce-pdf-invoices-packing-slips/templates/',
			$paths['wcdp']
		);
	}

	public function test_pdf_filename_is_unchanged_for_non_invoice_documents(): void
	{
		$this->assertSame('packing-slip.pdf', WCDP_Pdf_Invoices::filename('packing-slip.pdf', 'packing-slip', array(12)));
	}

	public function test_pdf_invoice_filename_uses_site_name_and_order_ids(): void
	{
		$this->assertSame(
			'wcdp-test-site_receipt_12-13.pdf',
			WCDP_Pdf_Invoices::filename('invoice.pdf', 'invoice', array(12, 13))
		);
	}

	public function test_pdf_document_title_is_unchanged_for_non_invoice_document(): void
	{
		$document = new WCDP_Test_Document('packing-slip', $this->donation_order());

		$this->assertSame('Invoice', WCDP_Pdf_Invoices::document_title('Invoice', $document));
	}

	public function test_pdf_invoice_title_is_unchanged_without_donation(): void
	{
		$order        = new WC_Order();
		$order->items = array(new WC_Order_Item_Product(11));
		$document = new WCDP_Test_Document('invoice', $order);

		$this->assertSame('Invoice', WCDP_Pdf_Invoices::document_title('Invoice', $document));
	}

	public function test_pdf_invoice_title_is_renamed_for_donation_order(): void
	{
		$document = new WCDP_Test_Document('invoice', $this->donation_order());

		$this->assertSame('Donation Receipt', WCDP_Pdf_Invoices::document_title('Invoice', $document));
	}

	public function test_pdf_invoice_title_survives_broken_document_objects(): void
	{
		$document = new WCDP_Test_Document('invoice', 'not-an-order');

		$this->assertSame('Invoice', WCDP_Pdf_Invoices::document_title('Invoice', $document));
	}

	public function test_pdf_document_types_are_unchanged_without_pdf_plugin(): void
	{
		$documents = array('invoice' => 'Invoice');

		$this->assertSame($documents, WCDP_Pdf_Invoices::add_document_type($documents));
	}

	public function test_polylang_revenue_is_unchanged_without_polylang(): void
	{
		$this->assertSame(12.5, WCDP_Polylang::product_revenue(12.5, 10));
	}

	public function test_polylang_revenue_accepts_zero(): void
	{
		$this->assertSame(0, WCDP_Polylang::product_revenue(0, 10));
	}
}
