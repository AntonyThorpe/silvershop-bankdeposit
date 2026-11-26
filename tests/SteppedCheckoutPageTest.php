<?php

declare(strict_types=1);

namespace AntonyThorpe\SilverShopBankDeposit\Tests;

use SilverShop\Cart\ShoppingCart;
use SilverShop\Extension\SteppedCheckoutExtension;
use SilverShop\Page\AccountPage;
use SilverShop\Page\CheckoutPage;
use SilverShop\Page\Product;
use SilverShop\Tests\ShopTestBootstrap;
use SilverStripe\Dev\FunctionalTest;
use SilverStripe\Security\Member;
use SilverStripe\SiteConfig\SiteConfig;
use SilverStripe\View\SSViewer;

/**
 * Test that the Manual payment method can be used on a stepped checkout and
 * that an email is sent upon completing the form
 */
final class SteppedCheckoutPageTest extends FunctionalTest
{
    protected static $fixture_file = [
        'vendor/silvershop/core/tests/php/Fixtures/shop.yml',
        'vendor/silvershop/core/tests/php/Fixtures/Pages.yml',
        'vendor/silvershop/core/tests/php/Fixtures/Orders.yml',
        'orders.yml'
    ];

    protected $usesDatabase = true;

    protected function setUp(): void
    {
        parent::setUp();
        ShopTestBootstrap::setConfiguration();
        ShoppingCart::singleton()->clear();
        SteppedCheckoutExtension::setupSteps(); //use default steps

        $siteconfig = SiteConfig::current_site_config();
        $siteconfig->BankAccountPaymentMethodMessage = 'You will be notified of the bank account details';
        $siteconfig->BankAccountNumber = 'XX-3456-7891011-XX';
        $siteconfig->BankAccountDetails = 'TestBank, Business Branch';
        $siteconfig->BankAccountInvoiceMessage = 'Hey bo, just pop the dosh in the account';
        $siteconfig->write();

        SSViewer::config()->get('source_file_comments = true');

        // establish product
        $product = $this->objFromFixture(Product::class, 'laptop');
        $product->publishSingle();

        // publish pages
        $checkoutpage = $this->objFromFixture(CheckoutPage::class, 'checkout');
        $checkoutpage->publishSingle();

        $accountpage = $this->objFromFixture(AccountPage::class, 'accountpage');
        $accountpage->publishSingle();

        // Login member
        $member = $this->objFromFixture(Member::class, 'joebloggs');
        $this->logInAs($member);

        //add item to cart
        $shoppingCart = ShoppingCart::singleton();
        $shoppingCart->add($product);
    }

    public function testEmailIsSentUponStepCheckoutCompletion(): void
    {
        $page = $this->get('checkout');
        $this->assertEquals(200, $page->getStatusCode(), 'a page should load');

        $this->useTestTheme(
            __DIR__,
            'testtheme',
            function (): void {
                $page = $this->get('checkout');
                $this->assertEquals(
                    200,
                    $page->getStatusCode(),
                    'contact details page should load'
                );

                // contact form
                $page = $this->submitForm(
                    'CheckoutForm_ContactDetailsForm',
                    'action_checkoutSubmit',
                    [
                        'CustomerDetailsCheckoutComponent_FirstName' => 'Joe',
                        'CustomerDetailsCheckoutComponent_Surname' => 'Bloggs',
                        'CustomerDetailsCheckoutComponent_Email' => 'test@example.com'
                    ]
                );
                $this->assertEquals(
                    200,
                    $page->getStatusCode(),
                    'enter contact details page should load'
                );

                // Shipping Address form
                $page = $this->submitForm(
                    'CheckoutForm_ShippingAddressForm',
                    'action_setshippingaddress',
                    [
                        'ShippingAddressCheckoutComponent_Country' => 'AU',
                        'ShippingAddressCheckoutComponent_Address' => '201-203 BROADWAY AVE',
                        'ShippingAddressCheckoutComponent_AddressLine2' => 'U 235',
                        'ShippingAddressCheckoutComponent_City' => 'WEST BEACH',
                        'ShippingAddressCheckoutComponent_State' => 'South Australia',
                        'ShippingAddressCheckoutComponent_PostalCode' => '5024',
                        'ShippingAddressCheckoutComponent_Phone' => '',
                        'SeperateBilling' => false
                    ]
                );
                $this->assertEquals(
                    200,
                    $page->getStatusCode(),
                    'payment methods page should load'
                );

                $this->assertStringContainsString(
                    'CheckoutForm_PaymentMethodForm_PaymentMethod_Manual',
                    $page->getBody(),
                    'Manual payment method available'
                );

                $this->assertStringContainsString(
                    'You will be notified of the bank account details',
                    $page->getBody(),
                    'Bank Account Message presented during the payment method section'
                );

                // Payment Method can be manual
                $page = $this->submitForm(
                    'CheckoutForm_PaymentMethodForm',
                    'action_setpaymentmethod',
                    ['PaymentMethod' => 'Manual']
                );
                $this->assertEquals(
                    200,
                    $page->getStatusCode(),
                    'Payment Method set.  The summary page should load.'
                );

                // Summary
                $page = $this->submitForm(
                    'PaymentForm_ConfirmationForm',
                    'action_checkoutSubmit',
                    ['PaymentForm_ConfirmationForm_Notes' => 'Test']
                );
                $this->assertEquals(
                    200,
                    $page->getStatusCode(),
                    'enter summary page should load'
                );
                $this->assertStringContainsString(
                    'XX-3456-7891011-XX',
                    $page->getBody(),
                    'Account Page contains bank deposit instructions'
                );
                $this->assertEmailSent(
                    'test@example.com'
                );
            }
        );
    }
}
