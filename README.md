# Emporiqa: AI Chatbot and Help Desk for Shopware 6

*[Deutsche Fassung](README_de-DE.md)*

[Emporiqa](https://emporiqa.com) is the AI shop assistant and help desk for your Shopware shop. It answers your customers from your own catalog, in your shop, by email and on WhatsApp, Messenger, Instagram and Telegram, and your team steps in when needed.

Before the purchase, shoppers describe what they need or upload a photo, and it finds matching products from your catalog with current price and stock, compares them and adds them to the cart. After it, it answers questions from your CMS pages and tells customers where their order is. A signed-in customer sees their own prices, as your shop calculates them, and is greeted by name. It answers in 65 languages. It drafts replies to your shop's customer emails, which your team checks and sends. Every chat, customer email and messaging-app message is in one dashboard, where everyone sees who has which customer, and anyone on the team can take over a chat and hand it back to the AI. This plugin syncs your product catalog and CMS pages to Emporiqa, embeds the chat widget on your storefront, and exposes endpoints for in-chat cart operations and order tracking.

**Does it work with Shopware AI (AI Copilot)?** Yes, alongside it. Shopware AI mostly helps you in the Administration, writing and translating texts; Emporiqa is the AI chatbot your shoppers talk to, before and after they buy. Emporiqa hosts the AI, so there is no OpenAI or other AI provider key to set up, and the AI costs are included.

[![Emporiqa chat on the demo store, answering which headphones are better for long flights, the Sony WH-1000XM5 or the Sennheiser Momentum 4: it picks the Sennheiser for its 60-hour ANC battery, offers to add it to the cart, and shows a comparison table of both with photo, price, brand and battery, above a message box with a photo button and a voice button](docs/images/lead-answer.webp)](https://demo.emporiqa.com)

- **Integration overview**: [emporiqa.com/integrations/shopware/](https://emporiqa.com/integrations/shopware/)
- **Full documentation**: [emporiqa.com/docs/shopware/](https://emporiqa.com/docs/shopware/) (webhook format reference, CLI and admin API reference, event examples, troubleshooting)
- **Features**: [emporiqa.com/features/](https://emporiqa.com/features/) · **FAQ**: [emporiqa.com/faq/](https://emporiqa.com/faq/) · **Pricing**: [emporiqa.com/pricing/](https://emporiqa.com/pricing/?utm_source=shopware&utm_medium=readme)
- **Live demo**: [demo.emporiqa.com](https://demo.emporiqa.com) and the [product tour, with chapters](https://emporiqa.com/tour/?utm_source=shopware&utm_medium=readme). That demo sells electronics; on your shop it answers from your own catalog, so on a cosmetics shop a shopper can ask for "a fragrance-free moisturiser for sensitive skin under $30".
- **Put the chat on your pages**: copy a question link, a chat link or a chat page from the Settings tab into your Shopping Experiences (see [Configuration](#configuration)).
- **Set it up and run it from Claude or ChatGPT**: connect Claude, ChatGPT (as a custom connector) or any app that supports MCP connectors, and it creates your store, sets up the chat and walks you through the install. Later it tells you how each store is doing, who is waiting for your team and what customers emailed, and changes your settings; nothing on a live store changes before your yes ([Claude and ChatGPT connector](https://emporiqa.com/claude-chatgpt-connector/), [how to connect it](https://emporiqa.com/docs/ai-assistants/)). You install the plugin and press Go live yourself.

## Requirements

- Shopware 6.6 or 6.7. Self-hosted Shopware 6 (incl. PaaS). Not Shopware Cloud. Not in the Shopware Store: install from GitHub or Composer.
- PHP 8.2+
- An [Emporiqa account](https://emporiqa.com/platform/create-store/), a paid service (see [Pricing](#pricing)). Every store starts with $25 of signup credit, and no card is needed to sign up

## Installation

### Via the Extension Manager

1. Download the latest `EmporiqaIntegration-x.y.z.zip` from the [Releases](https://github.com/emporiqa/shopware/releases) page.
2. In your Shopware Administration, go to **Extensions > My Extensions > Upload extension** and upload the zip.
3. Install and activate the extension.

### Via Composer (self-hosted)

```bash
composer require emporiqa/shopware-plugin
bin/console plugin:refresh
bin/console plugin:install --activate EmporiqaIntegration
bin/console cache:clear
```

### Connect and sync

After installing by either method above:

1. Open the Emporiqa extension and click **Connect to Emporiqa**. A new tab opens on emporiqa.com. Create an account (no card required, $25 signup credit) or sign in if you already have one, then pick the store you want to connect (or create a new one). The plugin is connected when you return.
2. On the **Sync** tab, click **Sync All**. The plugin sends your products and pages.
3. When the sync is done, test the chat in your [Emporiqa dashboard](https://emporiqa.com/platform/) and press **Go live**. New stores start with the chat off: shoppers see nothing on your storefront until you do.

**On HTTP, or prefer to paste credentials yourself?** In the Connection settings, paste a **Store ID** and **Webhook Secret** (called **Connection Secret** there) from your Emporiqa dashboard under **Settings → Integration**. Both ways connect the plugin.

**Order status.** Once Emporiqa offers ready-made rules to your store (after connecting or a Test connection), the Settings tab shows a **Ready-made rules** card with the plugin's **Order status address**. Click **Open in Emporiqa** next to Order status, then in Emporiqa click **Try it** to test the rule and **Go live** to switch it on. You do not need to copy anything: Emporiqa fills in your shop's address by itself when you connect in one click. If it ever asks for the address, use the one on the card (it has a Copy button). The rule answers "Where is my order?" from your Shopware orders: a signed-in shopper gives just the order number, a guest also gives the order email. Once the order is proven theirs, the chat can tell them its status, date, tracking, delivery time, items and total, and when they ask, the payment, shipping and billing details. The other ready-made rules in Emporiqa (**Settings > Rules**) pass returns, cancellations, order changes, quotes and invoice requests to your team by email.

**Customer info.** For a signed-in shopper the plugin also answers Emporiqa's signed customer info call: the name and email of their customer account and their 10 newest orders (number, date, status and total), so the chat answers "where is my order?" with their newest order when they give no number, and fills in their email in your rules. The account's own orders in the sales channels synced to your Emporiqa store are included, and a guest order placed with the same email is not. There is nothing to set up.

**Orders by email, for your team.** The plugin also answers Emporiqa's signed orders-by-email call, made for your team in the Emporiqa dashboard and never for shoppers: the 10 newest orders placed with one email address in the last two years (number, date, status and total), so your team sees a customer's orders next to their email without asking for a number. It lists exactly the orders Order status opens with that email: the order's email must match exactly (upper and lower case aside), guest and account orders alike, within the sales channels synced to your Emporiqa store. No names, addresses or the email itself are sent. There is nothing to set up.

The older order tracking keeps working as before for stores that use it; a new install has it switched off, since the Order status rule replaces it. Where ready-made rules are offered it sits under **Advanced** as *Old order tracking (deprecated)*: once Order status is on, remove its address in your Emporiqa dashboard (**Settings > Integration > For your developer > Order tracking API URL**), then switch it off.

**Customer emails.** In your Emporiqa dashboard, connect your shop's mailbox (Gmail, Google Workspace, Microsoft 365, Outlook.com, IONOS, Strato, OVHcloud or any IMAP mailbox) and Emporiqa drafts each reply from your catalog and pages, in the customer's language. Order details in drafts, and automatic replies, work on Gmail, Google Workspace and Microsoft (Outlook.com and Microsoft 365). Automatic replies are off until you switch them on. They cover topics your team has already answered many times without changing the draft, and no others, and each waits 10 minutes so anyone can stop it. Every other reply is a draft your team checks and sends from your own address. Emporiqa never refunds, cancels or changes an order. There is nothing to set up in Shopware. See [emporiqa.com/customer-emails/](https://emporiqa.com/customer-emails/).

**WhatsApp, Telegram, Messenger and Instagram.** In your Emporiqa dashboard, connect your shop's own WhatsApp Business number (through Meta's sign-in, with no separate WhatsApp provider), your Telegram bot, and your Facebook Page with its linked Instagram professional account. The same AI shop assistant answers customers there from your catalog and pages, with product cards and reply buttons, and your team takes over any of those conversations in the same dashboard. Nothing to set up in this plugin for it ([WhatsApp](https://emporiqa.com/whatsapp-chatbot/), [all messaging apps](https://emporiqa.com/messaging-apps/)).

**The help desk for your team.** Every chat, customer email and WhatsApp, Messenger, Instagram and Telegram message is in your Emporiqa dashboard, with unlimited team members and no seat fees. Anyone on the team can take over a chat, transfer it to a colleague, reply with saved replies and hand it back to the AI with a note the team alone sees. Each chat that needs someone carries a label with the reason, such as a refund, a complaint or a question the chat could not answer. Mine lists the chats you hold, and New reply marks the ones where the shopper wrote back. Tickets lists what needs a person, chats and customer emails together. For customer emails you can set a reply target of 1 to 72 business hours, and emails that wait longer are marked late; customers never see it. If nobody picks up a live request within a few minutes (you choose how many, or switch it off), the chat tells the shopper and answers again, and the request waits for your team's follow-up. The dashboard is in English, German and French, and each person chooses their own language. Alerts reach you by email, Slack, Microsoft Teams, Discord or Google Chat. There is nothing to set up in Shopware.

## Configuration

All settings are managed from the plugin configuration page (**Extensions > My Extensions > Emporiqa > ⋯ > Settings**):

**Connection Settings**

The recommended path is **Connect to Emporiqa** (one-click handshake, no credentials to paste). For HTTP sites or manual setup, enter the values by hand:

| Setting | Description | Default |
|---------|-------------|---------|
| Store ID | Your Emporiqa store identifier (filled automatically by one-click connect) | (none) |
| Webhook Secret | HMAC-SHA256 signing secret (filled automatically by one-click connect) | (none) |
| Order Tracking URL | Read-only endpoint of the old order tracking (shown here until ready-made rules are offered) | auto-generated |

**Advanced**

| Setting | Description | Default |
|---------|-------------|---------|
| Sync Products | Enable real-time product sync | On |
| Sync Pages | Enable real-time CMS page sync | On |
| Webhook URL | Emporiqa webhook endpoint (must start with `https://`; any other address is ignored and the default is used) | `https://emporiqa.com/webhooks/sync/` |
| Batch Size | Products/pages per webhook request during bulk sync | 50 |
| Old order tracking (deprecated) | Shown where ready-made rules are offered; replaced by the Order status rule | Off on a new install; an update keeps your setting |

The **Sync** tab shows how many products and pages a sync sends: products visible in a synced sales channel, and pages reachable there (a category page when it has text of its own, the home page when it has any text).

**Headless sales channels** (type Headless/API) are not synced: Shopware creates no product page addresses (SEO URLs) for them, so the chat would have no product links to give. Storefront sales channels are synced as usual. Test connection and the Sync tab name any active headless channel that shows products. The chat widget comes with the Storefront theme; on a frontend Shopware does not render, add it with the [embed code](https://emporiqa.com/docs/widget-embedding/).

In-chat cart operations are always enabled. The signed-in shopper's identity reaches the chat from an uncached endpoint when the chat opens, never through the page or the widget URL.

**Put the chat on your pages** (Settings tab, once connected) gives three snippets to copy: a question link, a link that opens the chat and a chat page. Paste them into a Shopping Experiences HTML element (Shopware 6.6.1 and newer); text elements and product descriptions keep the links. The plugin adds nothing to your storefront by itself; see [Open the chat from your page](https://emporiqa.com/docs/widget-embedding/#open-from-page).

## AI disclosure

The chat's default greeting tells the shopper it is the store's AI assistant, in every language the chat speaks. A custom greeting must keep that disclosure; one that drops it is refused when you save it. Section 8.6 of the [Emporiqa Terms](https://emporiqa.com/terms-of-service/) treats removing the disclosure, including through custom CSS or custom code, as a breach.

## Keeping your catalog in sync

The plugin pushes product, page, and order changes to Emporiqa automatically as they happen, through Shopware's data layer (DAL) events. Pure stock or out-of-stock changes emit a compact availability-only update instead of rebuilding the whole product, and product media or price changes re-emit the affected product on their own.

Some changes affect the whole catalog (category, brand, or currency edits, a new language, promotion changes). Running a synchronous per-product re-sync from those events would block the admin request, so the plugin logs an actionable warning to Shopware's log (`var/log/`) instead and leaves the catalog refresh to a manual run.

If Emporiqa cannot be reached or answers with a server error, a change is sent again after 1, 5 and 15 minutes and then hourly, six times in all (about 2 hours 20 minutes), so a short outage loses nothing. When a newer save of the same product or page reaches Emporiqa first, the older version is not sent over it. A change Emporiqa refuses (for example after the webhook secret changed) is not retried; it is logged and kept in Shopware's `failed` queue, from where `bin/console messenger:failed:retry` sends it again once the cause is fixed.

Dated sales (advanced prices on a rule with a date range) reach the chat when they start and leave it when they end: a scheduled task re-syncs the affected products every 15 minutes, so your shop must run Shopware's scheduled tasks (`bin/console scheduled-task:run`, or the admin worker). Prices on rules by time of day or weekday are never sent; the chat quotes the price that applies outside them.

Re-run a full sync from the **Sync** tab when:

- You see one of the "catalog-wide change" warnings in the Shopware log
- You add or reassign a sales channel (existing products won't carry the new channel's data until something else touches them)
- You import products in bulk or write catalog data directly to the database (bulk paths can bypass standard events)
- Emporiqa was unreachable for more than about two hours, or refused changes (network outage, planned maintenance, expired credentials)

As a safety net, run a full sync once a week to catch any drift that may have built up from background failures.

## Product payload fields

Beyond the fields shown in the [webhook payload reference](https://emporiqa.com/docs/shopware/), the full product and variant payload carries these merchandising and pricing fields:

- `tier_prices`: per-currency list of quantity-based breaks (`[{min_quantity, price}]`) from Shopware's advanced rule prices, present on a price entry only when the product or variant has them configured.
- `is_virtual`: boolean; true for downloadable products with no shipping (from Shopware's downloadable-product state).
- `condition`: included for cross-platform payload parity. Shopware has no native product-condition field, so it ships as a fixed `null`.
- `available_for_order`: included for cross-platform payload parity. Shopware has no native display-only / catalog-mode flag, so it ships as a fixed `true`.

These fields are part of the full product and variant payload, not the lightweight `product.availability` event, which carries only the identification number, SKU, per-channel availability statuses, and stock quantities.

## Plugin structure

```
EmporiqaIntegration/
├── src/
│   ├── EmporiqaIntegration.php          # Plugin lifecycle (uninstall cleanup: config + order markers)
│   ├── Command/                         # CLI: sync:products, sync:pages, sync:all, test-connection
│   ├── Controller/
│   │   ├── Admin/SyncController.php     # Admin sync + data-preview endpoints
│   │   ├── Admin/ConnectController.php  # One-click connect (PKCE) endpoints
│   │   ├── ActionController.php         # Ready-made rules: order status, customer prices, customer info, orders by email + verify (signed both ways)
│   │   ├── CartController.php           # In-chat cart API
│   │   ├── UserTokenController.php      # Uncached signed-in customer token for the chat
│   │   └── OrderTrackingController.php  # Old HMAC-signed order tracking endpoint (deprecated)
│   ├── Service/
│   │   ├── SyncService.php              # Bulk sync orchestration + channel contexts
│   │   ├── ProductFormatter.php         # Product/variant payload formatting
│   │   ├── CmsPageFormatter.php         # Landing page / category page payload formatting
│   │   ├── ChannelResolver.php          # Sales channel to Emporiqa channel mapping
│   │   ├── ConnectService.php           # One-click connect (PKCE) handshake
│   │   ├── ConfigService.php            # Settings access
│   │   └── WebhookClient.php            # HMAC-SHA256 signed webhook HTTP client
│   ├── Subscriber/                      # Real-time DAL event listeners
│   ├── ScheduledTask/                   # Re-syncs products when a dated sale starts or ends
│   ├── MessageQueue/                    # Async webhook and full-sync handlers
│   ├── Event/                           # Extension events (payload / widget hooks)
│   └── Resources/
│       ├── app/administration/          # Admin UI (sync dashboard, settings, one-click connect)
│       ├── app/storefront/              # Widget embed and cart storefront plugins
│       └── config/                      # config.xml, services, snippets
├── composer.json
└── CHANGELOG.md
```

## Registered subscribers

| Subscriber | Purpose |
|------------|---------|
| `StorefrontSubscriber` | Embeds the chat widget on the storefront (`StorefrontRenderEvent`) |
| `ProductSubscriber` | Syncs products on write/delete, variant-precise deletes, and re-syncs on media or price changes |
| `ProductSubscriber` (availability) | Emits a lightweight `product.availability` event on stock changes (`ProductStockAlteredEvent`), no full rebuild |
| `LandingPageSubscriber` | Syncs landing pages on create/update/delete |
| `CategorySubscriber` | Syncs category shop pages on create/update/delete |
| `OrderSubscriber` | Captures the chat session and sends `order.completed` on order placement and completing state transitions |
| `CatalogChangeSubscriber` | Logs an actionable warning for catalog-wide changes (category, manufacturer, currency, language, promotion, tax, pricing rule) so the merchant can run a full sync |

## Extensibility

Developers can subscribe to Symfony events to customize payloads or widget behavior:

| Event | Purpose |
|-------|---------|
| `PostProductFormatEvent` | Modify the product/variant payload before sending |
| `PostPageFormatEvent` | Modify the page payload before sending |
| `PostOrderFormatEvent` | Modify the order payload before sending |
| `OrderStatusResponseEvent` | Modify the Order status rule's answer (`data`) |
| `CustomerInfoResponseEvent` | Modify the customer info answer (`data`): remove fields or add `extra` |
| `OrderTrackingResponseEvent` | Modify the old order tracking response |
| `WidgetParamsEvent` | Modify the chat widget embed parameters |
| `PreSyncEvent` / `PostSyncEvent` | Run logic before and after a bulk sync session |

**Custom fields in the Order status answer.** `OrderStatusResponseEvent` runs after the plugin has filled `data` (status, dates, tracking, order number, customer name, currency, items, totals, payment and shipping method, payment status, delivery time, shipping and billing address), so a subscriber can change any of it. Put your own fields under `extra`: Emporiqa drops any other key it does not know. `extra` takes string keys with text, number or yes/no values, or nested lists and objects, at most 3 levels deep, 30 keys in all, texts up to 500 characters. The chat uses them when the shopper asks. Add only what the shopper may see: the answer is given after they proved the order is theirs.

```php
public static function getSubscribedEvents(): array
{
    return [OrderStatusResponseEvent::class => 'onOrderStatus'];
}

public function onOrderStatus(OrderStatusResponseEvent $event): void
{
    $data = $event->getData();
    $data['extra'] = [
        'gift_wrap' => true,
        'pickup_point' => 'Store Berlin-Mitte',
    ];
    $event->setData($data);
}
```

**Changing the customer info answer.** `CustomerInfoResponseEvent` runs after the plugin has filled `data`: `customer` (`name`, `first_name`, `last_name`, `email`) and `orders` (up to 10, newest first, each `order_number`, `placed_at`, `status_code`, `status_label`, `total`, `currency`). `getCustomer()` and `getOrders()` give the loaded entities. Remove what you do not want to share, or add your own fields under `extra` (the same limits as for Order status). The answer is about the signed-in shopper only, so add nothing about anyone else.

```php
public static function getSubscribedEvents(): array
{
    return [CustomerInfoResponseEvent::class => 'onCustomerInfo'];
}

public function onCustomerInfo(CustomerInfoResponseEvent $event): void
{
    $data = $event->getData();
    unset($data['customer']['email']);
    $data['extra'] = ['loyalty_tier' => 'Gold'];
    $event->setData($data);
}
```

Every service is defined against an interface (`ProductFormatterInterface`, `CmsPageFormatterInterface`, `SyncServiceInterface`, `WebhookClientInterface`, `ChannelResolverInterface`, `ConfigServiceInterface`, `ConnectServiceInterface`), so you can decorate any of them with a standard Symfony service decorator. A decorator of `WebhookClientInterface` that should keep the retry behaviour also implements `TransientFailureAwareInterface` (forwarding `isLastFailureTransient()`); without it, every failed send is retried as if Emporiqa were unreachable.

## Pricing

The plugin costs nothing. Emporiqa is a paid service: you pay per conversation, with no monthly fee, and every store starts with $25 of signup credit, no card needed. The help desk and every team member are included, with no seat fees. Pricing: [emporiqa.com/pricing/](https://emporiqa.com/pricing/?utm_source=shopware&utm_medium=readme)

## Data protection

The application, databases and search index run on Hetzner servers in Germany. Answers are generated by OpenAI in the US under the EU Standard Contractual Clauses; your data is not used for training, and OpenAI keeps requests up to 30 days to check for abuse. Chat history is deleted after 90 days, or after the period you choose (60 days to 1 year). The [Data Processing Addendum](https://emporiqa.com/dpa/) applies automatically, with no signature needed. A copy signed by Rosel Group can be downloaded from [emporiqa.com/dpa](https://emporiqa.com/dpa/). Sub-processors are listed at [emporiqa.com/subprocessors/](https://emporiqa.com/subprocessors/).

## Support

Email support@emporiqa.com. Emporiqa is built and run by Rosel Group LTD, an EU software company in Sofia, Bulgaria, founded by Rosen Hristov, a former agency CTO. We work with every store ourselves, before and after the sale.

## License

[MIT](https://opensource.org/licenses/MIT)
