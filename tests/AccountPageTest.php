<?php

declare(strict_types=1);

namespace AntonyThorpe\SilverShopBankDeposit\Tests;

use SilverStripe\Dev\FunctionalTest;
use SilverStripe\SiteConfig\SiteConfig;
use SilverStripe\Control\Controller;
use SilverShop\Tests\ShopTestControllerExtension;
use SilverShop\Tests\ShopTestBootstrap;
use SilverShop\Page\AccountPage;
use SilverShop\Page\AccountPageController;
use SilverStripe\Security\Member;
use SilverShop\Model\Order;

/**
 * Ensure that the template includes work on the AccountPage
 */
final class AccountPageTest extends FunctionalTest
{
    protected static $fixture_file = [
        'vendor/silvershop/core/tests/php/Fixtures/Pages.yml',
        'vendor/silvershop/core/tests/php/Fixtures/shop.yml',
        'vendor/silvershop/core/tests/php/Fixtures/Orders.yml',
        'orders.yml'
    ];

    protected function setUp(): void
    {
        parent::setUp();
        ShopTestBootstrap::setConfiguration();
        $siteconfig = SiteConfig::current_site_config();
        $siteconfig->BankAccountPaymentMethodMessage = 'You will be notified of the bank account details';
        $siteconfig->BankAccountNumber = 'XX-3456-7891011-XX';
        $siteconfig->BankAccountDetails = 'TestBank, Business Branch';
        $siteconfig->BankAccountInvoiceMessage = 'Hey bo, just pop the dosh in the account';
        $siteconfig->write();

        Controller::add_extension(ShopTestControllerExtension::class);
        $accountpage = $this->objFromFixture(AccountPage::class, 'accountpage');
        $accountpage->publishSingle();

        AccountPageController::create();
    }

    public function testCanViewAccountPagePastOrdersAndIndividualOrders(): void
    {
        $this->useTestTheme(
            __DIR__,
            'testtheme',
            function (): void {
                $member = $this->objFromFixture(Member::class, 'joebloggs');
                $this->logInAs($member);

                // Open Address Book page
                $page = $this->get('account/'); // Past Orders page
                $this->assertEquals(
                    AccountPageController::class,
                    $page->getHeader('X-TestPageClass'),
                    'Account page should open'
                );

                $this->assertStringContainsString(
                    'Past Orders',
                    $page->getBody(),
                    'Account Page is open'
                );
                $this->assertStringContainsString(
                    'Joe Bloggs',
                    $page->getBody(),
                    'Joe Bloggs is logged in'
                );
                $this->assertStringContainsString(
                    '$408.00',
                    $page->getBody(),
                    'Past Order is listed'
                );

                // Open unpaid order
                $page = $this->get('account/order/10');
                $this->assertEquals(
                    200,
                    $page->getStatusCode(),
                    'a page should load'
                );
                $this->assertStringContainsString(
                    'Please deposit',
                    $page->getBody(),
                    'Opening statement is shown'
                );
                $this->assertStringContainsString(
                    'XX-3456-7891011-XX',
                    $page->getBody(),
                    'Bank Account number is shown'
                );
                $this->assertStringContainsString(
                    'Reference:',
                    $page->getBody(),
                    'Reference is shown'
                );
                $this->assertStringContainsString(
                    'Your name',
                    $page->getBody(),
                    'Code is shown'
                );
                $this->assertStringContainsString(
                    '$3950.00',
                    $page->getBody(),
                    'Total Outstanding is shown'
                );

                // Open paid order
                $page = $this->get('account/order/11');
                $this->assertEquals(
                    200,
                    $page->getStatusCode(),
                    'a page should load'
                );

                $this->assertStringNotContainsString(
                    'Please deposit',
                    $page->getBody(),
                    'Opening statement is not shown'
                );
                $this->assertStringContainsString(
                    '$7900.00',
                    $page->getBody(),
                    'Total Outstanding is shown'
                );

                $this->assertStringContainsString(
                    'Paid',
                    $page->getBody(),
                    'Paid is displayed in place of Total Outstanding'
                );

                // test other order statuses
                $order = Order::get()->byId(11);
                $statuses = ['Sent', 'Complete', 'AdminCancelled', 'MemberCancelled'];
                foreach ($statuses as $status) {
                    $order->setField('Status', $status);

                    $page = $this->get('account/order/11');
                    $this->assertEquals(
                        200,
                        $page->getStatusCode(),
                        'a page should load'
                    );
                    $this->assertStringNotContainsString(
                        'Please deposit',
                        $page->getBody(),
                        'Opening statement is not shown'
                    );
                    $this->assertStringContainsString(
                        '$7900.00',
                        $page->getBody(),
                        'Total Outstanding is shown'
                    );
                    $this->assertStringContainsString(
                        'Paid',
                        $page->getBody(),
                        'Paid is displayed in place of Total Outstanding'
                    );
                }
            }
        );
    }
}
