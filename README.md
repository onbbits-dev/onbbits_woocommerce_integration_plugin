# WooCommerce WhatsApp Integration by ONBBITS – Free WhatsApp Business API Plugin for WordPress

![License: GPL v2+](https://img.shields.io/badge/License-GPL%20v2%2B-green.svg)
![WordPress 5.0+](https://img.shields.io/badge/WordPress-5.0%2B-blue.svg)
![WooCommerce 3.0+](https://img.shields.io/badge/WooCommerce-3.0%2B-purple.svg)
![PHP 7.2+](https://img.shields.io/badge/PHP-7.2%2B-yellow.svg)

## Introduction

**ONBBITS WP** is a free, open-source WordPress plugin that connects your WooCommerce store to the official **WhatsApp Business API** through the ONBBITS platform. It sends abandoned cart reminders on WhatsApp and lets customers log in with a WhatsApp OTP.

Connect the same store to your ONBBITS account, and you can also send order updates, sync your product catalog and take orders inside WhatsApp.

![Plugin Settings](screenshots/ConnectShopify.png)

## 🔗 Quick Links

- 🚀 [ONBBITS Website – Book a Free Demo](https://www.onbbits.io)
- 📦 [Download from GitHub (Free)](https://github.com/onbbits-dev/onbbits_woocommerce_integration_plugin)
- 📖 [WooCommerce WhatsApp Integration Overview](https://help.onbbits.io/woocommerce-whatsapp-integration-overview/)
- 🛠️ [Step-by-Step Setup Guide](https://help.onbbits.io/how-to-connect-woocommerce-whatsapp/)
- 🔑 [ONBBITS Login](https://app.onbbits.io/login)

## 🧩 Feature Comparison: Plugin Only vs Plugin + ONBBITS Store Connection

Both options need an ONBBITS account. The second also connects your store with WooCommerce REST API keys and a webhook.

| Feature | Plugin Only | Plugin + Store Connection |
|---|:---:|:---:|
| WhatsApp OTP login | ✅ | ✅ |
| Abandoned cart tracking | ✅ | ✅ |
| Abandoned cart reminder on WhatsApp | ❌ | ✅ |
| Order confirmed, delivered and cancelled messages | ❌ | ✅ |
| Product catalog sync to WhatsApp | ❌ | ✅ |
| Browse, order and pay inside WhatsApp | ❌ | ✅ |

## 🧠 Who Is It For?

- WooCommerce store owners and D2C brands
- Fashion, food, beauty, electronics and home product stores
- Stores that lose sales to abandoned carts
- WordPress agencies and freelancers building online stores
- Indian businesses that talk to customers on WhatsApp

## 📌 Where to Use It

| Store Event | WhatsApp Message | Managed From |
|---|---|---|
| Customer leaves without paying | Cart reminder with items and a "Complete Purchase Now" button | Plugin + ONBBITS |
| Customer wants to log in | One-time password (OTP) | Plugin |
| Order moves to Processing | Order confirmed | ONBBITS |
| Order is fulfilled | Order delivered | ONBBITS |
| Order is cancelled | Order cancelled | ONBBITS |

## 💡 Key Features

- **Abandoned cart recovery:** set the waiting time in minutes. The plugin tells ONBBITS when a cart is left behind.
- **WhatsApp OTP login:** add a login form to any page with one shortcode.
- **Automatic account creation:** a new customer account is created on the first OTP login.
- **Default country code:** choose from 10 countries, including India, UAE, UK and USA.
- **Encrypted API key:** your ONBBITS key is encrypted before it is saved in WordPress.
- **HPOS compatible:** declares support for WooCommerce High-Performance Order Storage.

![WooCommerce Settings](screenshots/image-1.png)

<!-- Add screenshots here after uploading them to assets/images/
## 📸 Screenshots
![ONBBITS WP settings page in WordPress](assets/images/settings.png)
![WooCommerce abandoned cart WhatsApp settings](assets/images/abandoned-cart.png)
![WhatsApp OTP login form on a WooCommerce store](assets/images/otp-login.png)
-->

## ✨ Why Choose ONBBITS?

- Uses the official WhatsApp Business API with Meta-approved templates
- Simple settings screen, no coding needed
- Customer replies come to one shared team inbox
- Catalog, orders, payments, chatbot flows and broadcasts on one platform
- Built in India for growing businesses

![Abandoned Cart](screenshots/image-2.png)

## 🛠️ Tech Stack

- 🐘 PHP 7.2+
- 📝 WordPress 5.0+
- 🛒 WooCommerce 3.0+
- 🌐 JavaScript (jQuery) and CSS
- 🔌 ONBBITS REST API

## 🚀 Getting Started

### Requirements

- A WordPress website with WooCommerce
- An ONBBITS account with WhatsApp connected
- Your ONBBITS API key
- Approved WhatsApp templates

### 1. Install the plugin

1. On this GitHub page, click **Code → Download ZIP**.
2. In WordPress, go to **Plugins → Add New → Upload Plugin**.
3. Select the ZIP file, click **Install Now** and then **Activate**.

Or install it with Git:

```bash
cd wp-content/plugins
git clone https://github.com/onbbits-dev/onbbits_woocommerce_integration_plugin.git
```

### 2. Add your API key

1. Open **ONBBITS WP** in the WordPress menu.
2. In the **WooCommerce WhatsApp Automation** tab, paste your **Private API Key**.
3. Select your **Default Country Code**.
4. Click **Save Configuration**.

### 3. Connect your store to ONBBITS

1. In WordPress, go to **WooCommerce → Settings → Advanced → REST API** and create a key with **Read/Write** permission.
2. In ONBBITS, open **Integrations → WooCommerce → Connect**.
3. Enter your Store URL, Consumer Key and Consumer Secret.
4. Click **Test Connection**, then **Save Credentials**.

### 4. Turn on abandoned cart reminders

1. In **ONBBITS WP → Abandoned Cart**, enter the waiting time in minutes, for example 30. The value 0 keeps it off.
2. In ONBBITS, open **Abandoned Cart** and switch on **Abandoned Cart Notification**.

A reminder needs the customer's phone number. It works best for logged-in customers with a saved billing phone.

### 5. Turn on order messages

1. In ONBBITS, open **Order Notifications**, choose your templates and save.
2. Copy the webhook URL from the same page.
3. In WordPress, go to **WooCommerce → Settings → Advanced → Webhooks** and add it as the **Delivery URL**.

See the [setup guide](https://help.onbbits.io/how-to-connect-woocommerce-whatsapp/) for the full steps.

![Plugin Settings](screenshots/TemplateOnce.png)

### 6. Add WhatsApp OTP login (optional)

1. Create an authentication template with a copy code button, in English (US).
2. In **ONBBITS WP → Login through WhatsApp OTP**, enable the module, select the template and save.
3. Add this shortcode to any page:

```text
[onbbits_whatsapp_login]
```

> 💡 Test each message with your own number before going live.

## 📁 Folder Structure

```text
onbbits_woocommerce_integration_plugin/
├── assets/
│   ├── css/
│   ├── images/
│   └── js/
├── includes/
│   ├── class-onbbits-admin.php   # Settings screen
│   ├── class-onbbits-core.php    # Abandoned cart tracking
│   ├── class-onbbits-otp.php     # WhatsApp OTP login
│   ├── functions.php             # Encryption and phone helpers
│   └── views/                    # Settings tabs
├── onbbits-wp.php                # Main plugin file
├── license.txt
├── readme.txt
└── README.md
```

## 🔐 Data & Privacy

The plugin sends data to `https://api.onbbits.io` to load templates, send OTP messages and report abandoned carts. This can include the customer's name, phone number and cart items. Get customer consent before you send WhatsApp messages.

- [Terms and Conditions](https://onbbits.io/terms-and-conditions)
- [Privacy Policy](https://onbbits.io/privacy-policy)

![Plugin Settings](screenshots/thumbnail-4k.png)

## ❓ FAQ

**Is this WooCommerce WhatsApp plugin free?**
Yes, the plugin is free and open source. Sending messages needs an ONBBITS plan. Meta's WhatsApp charges apply separately.

**How do I recover abandoned carts on WhatsApp?**
Install the plugin, set the waiting time and switch on Abandoned Cart Notification in ONBBITS. The customer gets a reminder with a button to complete the purchase.

**Can I send WooCommerce order updates on WhatsApp?**
Yes. Connect your store and webhook, then manage confirmed, delivered and cancelled messages from your ONBBITS account.

**Can customers order and pay inside WhatsApp?**
Yes, with the WhatsApp Commerce feature and a payment option connected in ONBBITS.

**Does it use the official WhatsApp Business API?**
Yes. All messages go through ONBBITS using templates approved by Meta.

**Why is my abandoned cart reminder not sent?**
Check that the waiting time is more than 0, the API key is saved and the customer has a phone number. WordPress scheduled tasks (WP-Cron) must also be running.

## 📝 License

This plugin is licensed under the [GNU General Public License v2 or later](license.txt). You can use it for personal and commercial websites.

## 📢 Support & Contributions

- ⭐ Star this repo if you find it useful
- 🐞 Found a bug? [Open an issue](https://github.com/onbbits-dev/onbbits_woocommerce_integration_plugin/issues)
- 🤝 Pull requests are welcome
- 📣 Share it with WooCommerce store owners and WordPress developers

## 🔗 Other ONBBITS Integrations

- 📊 [ERPNext WhatsApp Integration](https://github.com/onbbits-dev/onbbits_integration)

## 🧾 Contact Us

Need help with setup or a custom WhatsApp integration?

- 🌐 [www.onbbits.io](https://www.onbbits.io)
- 📖 [help.onbbits.io](https://help.onbbits.io)

---

© 2026 ONBBITS Innovation Pvt. Ltd. | Released under GPL v2 or later | WhatsApp automation for growing businesses.
