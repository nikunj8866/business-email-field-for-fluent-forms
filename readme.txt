=== Business Email Field for Fluent Forms ===
Contributors: nikunj8866
Tags: fluent forms, email validation, business email, lead generation, disposable email
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Require a business or work email in Fluent Forms. Blocks Gmail, Yahoo, Outlook and 37,000+ free and disposable email domains.

== Description ==

Business Email Field for Fluent Forms adds a **Business Email Only** option to the Fluent Forms Email field, so visitors must enter a work or company email address. Turn it on, and the field blocks Gmail, Yahoo, Outlook, Mailinator and other free, personal and temporary (disposable) email addresses.

Use it on B2B lead forms, demo requests, quote requests and trial sign-ups, where a free email address tells you nothing about the company behind the lead.

It is still the standard Fluent Forms Email field, so notifications, smart codes, entries and integrations keep working as before.

= Features =

* A **Business Email Only** option on every Email field, next to Fluent Forms' own email validation.
* Over 37,000 free, personal and temporary email domains blocked out of the box. No list to type in.
* An **Always Allow** list per field, for the personal domains you do want to accept.
* An error message you can set per field.
* Works with AJAX submissions, and alongside Fluent Forms' own required, email and unique checks.
* Developer hooks to allow or block domains for the whole site, one form or one field.
* No settings page of its own, no database tables or options, no front-end CSS or JavaScript and no external requests.

= What it does not do =

The plugin checks the domain of an email address against a list. It does not check that the address exists, that the mailbox can receive mail, or that the person works for the company. A domain that is not on the list is not guaranteed to be a business domain.

Domain matching is exact: a rule for `example.com` does not cover `mail.example.com`.

The check runs on the server when the form is submitted, not while the visitor types.

= Privacy =

The plugin does not store, log or send submitted email addresses anywhere. It makes no external HTTP requests.

= Credits =

The predefined blocked-domain list combines:

* [free-email-domains](https://github.com/Kikobeats/free-email-domains) by Microlink, MIT License.
* [disposable-email-domains](https://github.com/disposable-email-domains/disposable-email-domains), CC0 1.0.
* Additional email alias and regional provider domains maintained by this plugin.

The full MIT License notice is included in the plugin's `blocked-domains.php` data file.

Fluent Forms is a trademark of its owners. This plugin is not affiliated with or endorsed by Fluent Forms or WPManageNinja.

== Installation ==

1. Install and activate [Fluent Forms](https://wordpress.org/plugins/fluentform/) 5.0 or later.
2. Install and activate this plugin from **Plugins > Add New**, or upload the `business-email-field-for-fluent-forms` folder to `/wp-content/plugins/`.
3. Edit a form, click an **Email** field and tick **Business Email Only**, below **Validate Email**.
4. Save the form.

== Frequently Asked Questions ==

= How do I allow Gmail (or another blocked domain) on one field? =

Click the Email field, open **Advanced Options** and add the domain to **Business Email: Always Allow**, one domain per line. The option appears once Business Email Only is ticked.

= How do I change the error message? =

Click the Email field, open **Advanced Options** and edit **Business Email: Error Message**. To change it for every form at once, use the `befff_blocked_domain_message` filter described under **Developer hooks**.

= Can I use different rules on different forms? =

Yes. Use the form and field filters described under **Developer hooks**. A field rule beats a form rule, and a form rule beats a global rule.

= Does it work with Fluent Forms Pro? =

Yes. Fluent Forms Pro adds features on top of the free Fluent Forms plugin, which this plugin needs.

= What happens to my forms if I deactivate the plugin? =

The Email fields go back to accepting any valid address. Your settings stay in the forms and work again if you reactivate the plugin.

== Screenshots ==

1. A Gmail address is rejected with a clear message when the form is submitted.
2. The Business Email Only option in the Email field's settings, below Validate Email.
3. The Always Allow list and error message in the Email field's Advanced Options.

== Developer hooks ==

Field names are the Email field's **Name Attribute**, for example `email`.

= Domain lists =

Each list filter receives an array of domains and must return an array. Returned domains are lowercased and checked; invalid entries are ignored. If a filter returns something that is not an array, the unfiltered list is used. Lists are built once per request, during validation only, and only for Email fields with Business Email Only turned on.

* `befff_blocked_domains( array $domains )` - global blocked domains. Starts with the predefined list.
* `befff_allowed_domains( array $domains )` - global allowed domains. Starts empty.
* `befff_form_blocked_domains( array $domains, int $form_id )` - blocked domains for one form. Starts empty.
* `befff_form_allowed_domains( array $domains, int $form_id )` - allowed domains for one form. Starts empty.
* `befff_field_blocked_domains( array $domains, int $form_id, string $field_name )` - blocked domains for one field. Starts empty.
* `befff_field_allowed_domains( array $domains, int $form_id, string $field_name )` - allowed domains for one field. Starts with the field's **Always Allow** list.

Rules are checked field first, then form, then global. In each scope, an allowed domain wins over a blocked domain. The first match decides.

Allow Gmail on every form:

`
add_filter( 'befff_allowed_domains', function ( $domains ) {
	$domains[] = 'gmail.com';
	return $domains;
} );
`

Allow Gmail on form 3 only:

`
add_filter( 'befff_form_allowed_domains', function ( $domains, $form_id ) {
	if ( 3 === (int) $form_id ) {
		$domains[] = 'gmail.com';
	}
	return $domains;
}, 10, 2 );
`

= Final validation =

`befff_validate_business_email( bool $is_valid, string $email, string $domain, int $form_id, string $field_name )`

Runs after the domain rules, only for non-empty, well-formed addresses. Return `true` to accept or `false` to reject. The result is cast to a boolean.

= Messages =

Each message filter receives `( string $message, string $email, string $domain, int $form_id, string $field_name )` and runs once, only when that error is shown. HTML tags are stripped. An empty or non-string return value falls back to the unfiltered message.

* `befff_blocked_domain_message` - a domain rule blocked the domain. `$message` is the field's message. Default: "Please use your business email address. Personal email providers are not accepted."
* `befff_validation_message` - `befff_validate_business_email` rejected a domain that no rule blocked. Same starting message.
* `befff_invalid_email_message` - the address can't be checked, for example because the field's Validate Email option is off and the value is not an email address. `$domain` is empty. Starts with the field's email validation message.

= Action =

`befff_after_validate_business_email( string $domain, string $result, int $form_id, string $field_name )`

Fires once after each checked field, for logging or integrations. It does not fire for empty values or for fields Fluent Forms already rejected, and never receives the email address. `$result` is one of `valid`, `invalid`, `blocked` or `rejected`. `$domain` is empty for `invalid`.

== Changelog ==

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.0.0 =
First release.
