# Business Email Field for Fluent Forms

[![CI](https://github.com/nikunj8866/business-email-field-for-fluent-forms/actions/workflows/ci.yml/badge.svg)](https://github.com/nikunj8866/business-email-field-for-fluent-forms/actions/workflows/ci.yml)

Adds a **Business Email Only** option to the [Fluent Forms](https://wordpress.org/plugins/fluentform/) Email field that rejects free, personal and disposable email addresses (Gmail, Yahoo, Outlook, Mailinator and about 37,000 more). Works with Fluent Forms free and Pro.

![Rejected Gmail address](.wordpress-org/screenshot-1.png)

User documentation, FAQ and the full list of developer hooks are in [readme.txt](readme.txt).

## Requirements

- WordPress 6.6+
- PHP 7.4+
- Fluent Forms 5.0+

## How it works

| Hook | What the plugin does |
|---|---|
| `fluentform/editor_element_customization_settings` | Defines the **Business Email Only** toggle, **Always Allow** domains and the per-field error message |
| `fluentform/editor_element_settings_placement` | Puts the toggle under **Validate Email** and the other two under **Advanced Options** |
| `fluentform/editor_init_element_input_email` | Adds the default values to Email fields in existing forms |
| `fluentform/editor_components` | Adds the default values to new Email fields |
| `fluentform/validate_input_item_input_email` (priority 20) | Checks the address after Fluent Forms' own required and email checks |

The settings are stored in each form's field settings (`befff_business_only`, `befff_allowed_domains`, `befff_message`), so they are removed with the form. The plugin stores no options of its own and needs no uninstall step.

## Development

```bash
composer install
composer lint        # WordPress Coding Standards (must report no errors or warnings)
composer lint:fix    # fix what can be fixed automatically
composer test        # PHPUnit
composer package     # build build/business-email-field-for-fluent-forms.zip (uses .distignore)
```

## Project layout

| Path | Purpose |
|---|---|
| `business-email-field-for-fluent-forms.php` | Plugin header and bootstrap |
| `includes/` | Fluent Forms integration: editor settings, validation, messages, hooks |
| `includes/core/` | Copy of [business-email-core](https://github.com/nikunj8866/business-email-core): email checks, domain rules and the blocked-domain list. Do not edit here. |
| `.wordpress-org/` | WordPress.org icon, banners and screenshots (SVN `assets/`) |
| `bin/wporg-assets/` | Sources for the icon and banners |
| `tests/` | PHPUnit tests |

Only the files not listed in `.distignore` ship in the plugin zip.

## Releasing

1. To ship a newer domain list or core fix, update [business-email-core](https://github.com/nikunj8866/business-email-core), then copy it in from the core folder with `php bin/sync.php ../business-email-field-for-fluent-forms BusinessEmailFieldForFluentForms`, and run `composer test`.
2. Bump the version in three places, all to the same value:
   - `Version:` in `business-email-field-for-fluent-forms.php`
   - `BEFFF_VERSION` in `business-email-field-for-fluent-forms.php`
   - `Stable tag:` in `readme.txt`
3. Add a changelog entry to `readme.txt` and update `Tested up to` if needed.
4. Commit and push to `main`, and wait for CI to pass.
5. On GitHub, publish a release with a tag equal to the version, for example `1.0.1`.

Publishing the release runs `.github/workflows/deploy.yml`, which checks the versions match, deploys to WordPress.org SVN and attaches the zip to the release.

The first version must be uploaded through the WordPress.org review process. After approval, add the `SVN_USERNAME` and `SVN_PASSWORD` secrets and set the `WPORG_DEPLOY_ENABLED` variable to `true`, as for the Contact Form 7 and WPForms plugins.

## License

GPL-2.0-or-later. The blocked-domain list includes data from [free-email-domains](https://github.com/Kikobeats/free-email-domains) (MIT) and [disposable-email-domains](https://github.com/disposable-email-domains/disposable-email-domains) (CC0 1.0).

Fluent Forms is a trademark of WPManageNinja. This plugin is not affiliated with or endorsed by WPManageNinja.
