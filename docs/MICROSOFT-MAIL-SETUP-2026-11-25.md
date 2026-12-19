# Microsoft 365 mail setup — 25 November 2026

Stripe remains on hold at the user's request.

247.bd was added to the existing Freelancers Limited tenant. The Microsoft 365 verification wizard initially returned code 715-456280. Entra Domain names listed the domain as Unverified in this same tenant. Entra verification completed successfully (notification: Successfully verified domain name 247.bd for use within Freelancers Limited), and retrying the Microsoft 365 wizard advanced to Exchange DNS setup.

The ownership TXT MS=ms47235494 was added to Hostinger with append-only DNS update and to the pending Cloudflare zone through the browser. Both provider interfaces confirmed it was saved. Public resolvers were still returning cached older DNS during this session. The Hostinger DNS before-image is output/microsoft-mail-20261125/dns-before.json.

Microsoft requested these Exchange records: MX @ priority 0 to 247-bd.mail.protection.outlook.com; autodiscover CNAME to autodiscover.outlook.com; SPF include:spf.protection.outlook.com. These mail-routing changes have NOT been applied. Existing Hostinger MX, SPF, DKIM and website records remain preserved. Cloudflare reports that the registrar nameserver transition is pending; both zones must remain consistent during a later mail cutover.

Hostinger currently has one active support@247.bd mailbox, with 21 KB used of 1 GB and an email plan expiring 22 September 2027. No inbox content was read, moved or deleted.

Microsoft user creation was prepared with display name 247 BD Support, username support, and verified domain 247.bd. No user was created. Product-license review showed zero spare Microsoft 365 Business Basic seats and warned that selecting it would attempt to buy another license. No license purchase was attempted. The user was asked to choose a shared mailbox with an authorized sender or a dedicated mailbox after reviewing additional cost.

## Subsequent user-provisioned account and SMTP configuration

The user supplied credentials for support@247.bd and explicitly requested saving them in the site admin panel. The existing user is now visible in Microsoft 365. Its Mail pane reports a provisioned mailbox (14.61 KB used of 100 GB) and Authenticated SMTP checked. No Microsoft permission or security setting was changed during this verification.

The site's Email section was saved through browser control with SMTP enabled, smtp.office365.com, port 587, STARTTLS, username/from support@247.bd, and sender name 247 BD Support. The supplied password was entered directly into the password field and is not recorded here. Reloading the admin page confirmed persistence, and server-side runtime readback confirmed the same configuration with password present.

A no-message authentication check from the application server reached Microsoft but failed with SMTP 535 / 5.7.139 / 5.7.3. Microsoft's explicit response states that the user is locked by the organization's security defaults policy. Therefore saving configuration does not establish working email delivery. Security defaults were not disabled. No test email was sent. Public MX lookups still returned Hostinger mail exchangers during this step; Microsoft inbound mail cutover has not been verified.

Next: resolve Microsoft's authentication policy/rejection, confirm the mailbox licensing and supported sending method, preserve/migrate the existing Hostinger inbox as needed, and complete/verify mail DNS in both zones before claiming end-to-end delivery.

Microsoft recommends OAuth for client SMTP submission; host smtp.office365.com and port 587 with STARTTLS are documented at https://learn.microsoft.com/en-us/exchange/mail-flow-best-practices/how-to-set-up-a-multifunction-device-or-application-to-send-email-using-microsoft-365-or-office-365 . Current app SMTP settings support username/password; an OAuth sending connection would require integration work and scoped authorization. Do not disable tenant security defaults or MFA to force password-based SMTP.
