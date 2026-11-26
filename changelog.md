# Change Log of Silvershop Bank Deposit

* 6.0.0 Upgrade to SilverStripe 6 & SilverShop 6
    * Change your `Order.ss` with finding the last Payment.  e.g.
    ``` 
        <% loop $Payments %>
            <% if $IsLast %>
                <% if $GatewayTitle == "Bank Deposit" %>
                    <% include SilverShop\Model\Order_BankDeposit %>
                <% end_if %>
            <% end_if %>
        <% end_loop %>
    ```
    * With the Order Class templates, use `$GrandTotal` instead of `$Total`
* 5.0.0 Upgrade to PHP 8.1
* 4.0.0 Updated for Omnipay/Manual v3
* 3.0.0 Update for SilverShop 3/SilverStripe 4
* 2.0.0 Update for SilverShop 2
* 1.1.0 Update for new brand Silvershop v1
* 1.0.0 Initial release for Silverstripe Shop
