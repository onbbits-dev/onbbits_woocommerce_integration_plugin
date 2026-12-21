=== ONBBITS Integration ===
Contributors: onbbits
Tags: automation, hpos, phone-formatting
Requires at least: 5.0
Tested up to: 6.9
Requires PHP: 7.2
Stable tag: 1.1
License: GPLv2

Social Automation with Smart Phone Number Formatting

== Description ==

ONBBITS Integration connects your online store directly to the Business API — enabling automated order confirmations, real-time shipping updates, and two-way customer conversations without writing a single complex line of code. Whether you run a small boutique or a high-volume e-commerce brand, this plugin delivers the right message to the right customer at the right moment — directly on social chat, where they are most active.

Features:
* Smart phone number formatting with country code detection
* 28+ countries supported with automatic dial code addition
* Full HPOS (High-Performance Order Storage) compatibility
* Order status automation for 5 statuses
* Template-based messaging
* Dynamic parameter mapping
* Secure API key storage
* Message preview

Phone Formatting:
* Automatically detects country from order billing/shipping address
* Handles multiple formats: 9xxxxxxxx, +919xxxxxxxx, 098-9xxxxxxxx
* Outputs: 919xxxxxxxx (country code + number, no +)
* Configurable default country code

== Installation ==

1. Upload plugin zip file
2. Activate the plugin
3. Go to ONBBITS WP settings
4. Enter your API key
5. Select default country code
6. Configure order statuses

== External Services ==

This plugin connects to ONBBITS API services to enable WhatsApp messaging functionality.

**What is ONBBITS:**
ONBBITS is a SaaS platform that provides WhatsApp Business messaging solutions. It allows businesses to manage communication, send template messages, and automate customer interactions using WhatsApp APIs.

**What the service is used for:**
The ONBBITS API is used to:
- Fetch WhatsApp message templates
- Send WhatsApp messages to recipients

**What data is sent and when:**
The plugin sends data to the ONBBITS API only when the user performs specific actions such as:
- Fetching message templates from the ONBBITS platform
- Sending messages manually
- Sending automated messages triggered by order-related events (e.g., order confirmation, order delivery)

Automated messages are sent only after the user has explicitly configured which templates should be sent for each event within the plugin settings.


The data sent may include:
- Recipient phone numbers
- Message content
- Template data
- API authentication credentials (API keys)

**Where the data is sent:**
Data is sent securely to ONBBITS servers via:
https://api.onbbits.io/

**Service provider:**
ONBBITS

**Terms of Service:**
https://onbbits.io/terms-and-conditions

**Privacy Policy:**
https://onbbits.io/privacy-policy

== Changelog ==

= 1.1 =
* Added: Smart phone number formatting
* Added: Country code detection from order
* Added: 28+ country dial codes support
* Added: Default country code setting
* Fixed: Phone number format issues with API

= 1.0 =
* Initial release
* Automate your entire order communication lifecycle
* Template body text extraction
* Parameter detection
