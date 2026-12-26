# General

Shared parts for all RKP extensions: WhatsApp, HTTP, schedules, file reading and admin screens.

Every other `Rkp_*` extension needs this one.

## WhatsApp

1. Create an app at Meta for Developers and add WhatsApp. Copy the phone number ID and a permanent access token to Stores > Configuration > RKP Extensions > General.
2. Create message templates in WhatsApp Manager. Meta must approve them before they can be sent.
3. In Meta, set the webhook to `https://your-store/rkp/whatsapp/webhook`, subscribe to `messages`, and enter the same verify token on both sides.

Someone who replies STOP gets no more messages until they reply START. You must have the customer's permission before you message them.

Problems are logged in `var/log/rkp.log`.

## Install

For Magento Open Source and Adobe Commerce 2.4.6 to 2.4.9.

    composer require rkp/module-base
    bin/magento module:enable Rkp_Base
    bin/magento setup:upgrade
    bin/magento setup:di:compile
    bin/magento setup:static-content:deploy
    bin/magento cache:flush

Background jobs need Magento's cron to run every minute (`bin/magento cron:install`).

To remove it, run `bin/magento module:disable Rkp_Base` and `bin/magento setup:upgrade`, which deletes its tables, and then `composer remove rkp/module-base`.
