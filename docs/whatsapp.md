# WhatsApp in MSZ ERP

## Send from the academy’s linked WhatsApp number

The portal links your account as a WhatsApp Web device using the unofficial [whatsapp-web.js client](https://wwebjs.dev/). It sends one text at a time from the linked account. WhatsApp Web changes can interrupt this integration.

1. From the ERP folder, run `npm ci`, then `npx puppeteer browsers install chrome` to install the browser used by the bridge. Run `npm run build` to build the portal assets.
2. Generate a local secret with `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"`. Put it in `WHATSAPP_BRIDGE_TOKEN` in your ERP `.env`. Leave `WHATSAPP_BRIDGE_PORT` at `3091` unless that port is in use. Run `php artisan config:clear` after editing the settings.
3. Run `npm run whatsapp:bridge` from the same ERP folder and keep it running alongside Laravel. The bridge listens on `127.0.0.1`. Laravel and the bridge need to share the same host and loopback interface.
4. In the portal, open **Academy Setup → Settings → Academy WhatsApp → Link WhatsApp**. On the phone you want the academy to send from, open **WhatsApp → Linked devices → Link a device** and scan the QR.
5. Go to **Communication → WhatsApp**. Check the number beside **Linked as**, find an active student by name or student ID, and review the last four digits of their saved mobile number. Write your message and click **Send message**. The portal checks the current saved number, and the bridge checks whether it is registered on WhatsApp. Use the WhatsApp chat to verify delivery or check an uncertain send before submitting again.

One number is linked per academy. Users with access to Academy Settings can link and unlink the number. Staff with the existing `send sms` permission can send from it. Pair again from Academy Settings if you used the earlier per-user setup. Session files are stored under `storage/app/private/whatsapp-web` and should stay private. After restarting the bridge, click **Link WhatsApp** in Academy Settings to resume the saved session. To revoke access, use **Unlink WhatsApp** there or remove the device from **Linked devices** on your phone.

The WhatsApp pairing and sending screens accept direct loopback requests. Open the ERP on its configured local address, such as `http://127.0.0.1:8000`. On Windows, restrict the ERP `.env` and the Chrome profile directories to the account that runs the ERP and bridge, plus system administrators.

The bridge uses `WHATSAPP_BRIDGE_AUTH_PATH` for its Chrome profiles. If an unpaired profile repeatedly stalls before showing a QR, you can stop the bridge and point this setting at a new private directory. Profiles left in the original directory are preserved. Previously paired academies will need to link again if you keep the new directory.

## Existing WhatsApp tools

- **Manual fee drafts**: Communication → WhatsApp fee drafts. Staff review the recipient and tap Send themselves; the ERP does not report delivery.
- **Offline test**: Communication → WhatsApp sandbox in a local environment. Test accepted, rejected, and timeout states with a dummy fee reminder. This makes no network calls and requires no phone or QR code.
- **Official test**: use the test sender and your own verified, opted-in test recipient in the Meta WhatsApp API Setup. Add credentials to your local environment only (see .env.example). Set the Graph API version shown by Meta, the test Phone Number ID (not the WABA ID), access token, and test recipient including the country code without +. The configured template must be approved and take no parameters; the default is hello_world in en_US.

Run `php artisan whatsapp:test` to validate local configuration without contacting Meta. Run `php artisan whatsapp:test --send` and confirm only if you intend to send one real test message to your own opted-in test number. Never paste tokens into tickets or chat. An accepted result is not delivery confirmation; don't resend on an unknown result until you have verified its status.

This is an official single-recipient smoke test, not production automation. Production delivery still needs verified tenant-specific senders, recipient consent and opt-outs, approved utility templates, a durable outbox, and verified delivery webhooks. The test command is disabled in production. Keep Meta test credentials separate from production credentials.

[Meta Cloud API documentation](https://developers.facebook.com/documentation/business-messaging/whatsapp/overview/)
