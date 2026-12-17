# WhatsApp in MSZ ERP

- **Manual fee drafts**: Communication → WhatsApp fee drafts. Staff review the recipient and tap Send themselves; the ERP does not report delivery.
- **Offline test**: Communication → WhatsApp sandbox in a local environment. Test accepted, rejected, and timeout states with a dummy fee reminder. This makes no network calls and requires no phone or QR code.
- **Official test**: use the test sender and your own verified, opted-in test recipient in the Meta WhatsApp API Setup. Add credentials to your local environment only (see .env.example). Set the Graph API version shown by Meta, the test Phone Number ID (not the WABA ID), access token, and test recipient including the country code without +. The configured template must be approved and take no parameters; the default is hello_world in en_US.

Run `php artisan whatsapp:test` to validate local configuration without contacting Meta. Run `php artisan whatsapp:test --send` and confirm only if you intend to send one real test message to your own opted-in test number. Never paste tokens into tickets or chat. An accepted result is not delivery confirmation; don't resend on an unknown result until you have verified its status.

This is an official single-recipient smoke test, not production automation. Production delivery still needs verified tenant-specific senders, recipient consent and opt-outs, approved utility templates, a durable outbox, and verified delivery webhooks. The test command is disabled in production. Keep Meta test credentials separate from production credentials.

[Meta Cloud API documentation](https://developers.facebook.com/documentation/business-messaging/whatsapp/overview/)
