# Contao Leads Opt-In Bundle

[![Latest Version on Packagist](http://img.shields.io/packagist/v/cgoit/contao-leads-optin-bundle.svg?style=flat)](https://packagist.org/packages/cgoit/contao-leads-optin-bundle)
![Dynamic JSON Badge](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FcgoIT%2Fcontao-leads-optin-bundle%2Fmain%2Fcomposer.json&query=%24.require%5B%22contao%2Fcore-bundle%22%5D&label=Contao%20Version)
[![Installations via composer per month](http://img.shields.io/packagist/dm/cgoit/contao-leads-optin-bundle.svg?style=flat)](https://packagist.org/packages/cgoit/contao-leads-optin-bundle)
[![Installations via composer total](http://img.shields.io/packagist/dt/cgoit/contao-leads-optin-bundle.svg?style=flat)](https://packagist.org/packages/cgoit/contao-leads-optin-bundle)

Double opt-in for requests stored with [contao-leads](https://github.com/terminal42/contao-leads), using the
[Notification Center](https://github.com/terminal42/contao-notification_center).

This is a fork of [cboelter/contao-leads-optin](https://github.com/cboelter/contao-leads-optin). Most of the work for
version 2.x was done by [Sebastian Zoglowek](https://github.com/zoglo), thanks for this!

## Upgrading to 4.2

> [!IMPORTANT]
> Please read this before you update.

**New minimum requirements**

| | before | from 4.2 |
|---|---|---|
| PHP | 8.2 | **8.3** (tested up to 8.5) |
| Contao | 5.3 | **5.7** |
| contao-leads | 3.1 | **3.4** |
| Notification Center | 2.0 | **2.1** |

Installations that do not meet these requirements stay on 4.1.x. Contao 5.8 and 6 are not supported yet, because
some dependencies do not support them.

**Changed behaviour**

* **Attachments in the opt-in confirmation:** uploaded files can only be attached to the confirmation notification
  if the upload field has *Store uploaded files* ("Datei speichern") enabled. Otherwise the temporary file no longer
  exists when the user clicks the opt-in link, and the notification is sent **without the attachment**. Until now the
  confirmation failed with an error in this case.
* **Purging uploads:** if *Delete uploads of leads* is enabled, expired requests now really delete the files from the
  server. Until now, depending on how the cron job was run, only the database entry of the file was removed and the
  file stayed on the server. Only fields with *Store uploaded files* are taken into account. Files left behind by
  earlier versions are not removed retroactively, so check your upload folders once. This includes the files of
  upload fields that allow multiple files. When purging unconfirmed requests, files that another
  request still refers to are kept. Other usages (e.g. in content elements, or multiple uploads of forms without opt-in) cannot
  be detected, so enable *Preserve existing files* ("Bestehende Dateien erhalten") on your upload fields.
* **Retention period:** files of multiple upload fields are now stored with the request. With *Delete uploads of
  leads*, the retention period of contao-leads therefore deletes them too, even if another request uses the same file,
  so enable *Preserve existing files*. Requests submitted before the update are not changed retroactively.
* **MultiColumnWizard:** `menatwork/contao-multicolumnwizard-bundle` is no longer required. If your project uses it
  and has only installed it through this bundle, add it yourself:

  ```bash
  composer require menatwork/contao-multicolumnwizard-bundle
  ```

**Fixed**

* The opt-in columns can be selected in the export configuration again (contao-leads 3.4).
* Forms that also store their data in a database table ("Eingaben speichern") work together with opt-in.
* With multiple file uploads all files are attached (not only the last one) and `##filenames##` lists them.
* Submitting a form no longer fails if the opt-in destination page has been deleted. The link then points to the page
  of the form, where the request cannot be confirmed, so choose a new destination page.
* The opt-in export columns keep their configured position and name, and the CSV and Excel settings are available for
  the opt-in export types. Requests without opt-in have an empty opt-in date.
* Submitted data no longer contains the internal field `leads-opt-in-id` (e-mail of the form, `##raw_data##`, stored
  data).
* Files of upload fields that allow multiple files now show up in the backend and in exports (paths with the output
  *Label*).
* The result of the opt-in module is never cached.
* The unused template `mod_leads_optin.html5` has been removed.
* Opt-in tokens are generated with a cryptographically secure random generator. Links that have already been sent
  stay valid.

## Installation

Search for `cgoit/contao-leads-optin-bundle` in the Contao Manager or install it with Composer and update the database
afterwards:

```bash
composer require cgoit/contao-leads-optin-bundle
```

```bash
php vendor/bin/contao-console contao:migrate
```

## How it works

1. A visitor submits a form. The request is stored by contao-leads and the opt-in notification with a link is sent.
2. The visitor opens the link within **3 days**. The page with the opt-in module confirms the request and can send a
   second notification.
3. Requests that are not confirmed in time are deleted by a daily cron job. Make sure that the
   [Contao cron job](https://docs.contao.org/manual/en/performance/cronjobs/) is set up.

> [!WARNING]
> contao-leads deletes the uploads of requests whose retention period has expired using relative paths. The files are
> only removed if the cron job runs **from the project directory**, e.g.
> `cd /path/to/project && php vendor/bin/contao-console contao:cron`. Otherwise (e.g. if the cron job is triggered by
> page visits) only the database entries are removed and the files stay on the server.

## Configuration

### 1. Notifications

There are two notification types:

![Notification list](docs/screenshot-notification-list.png)

**Opt-in** ("Anfragen speichern: Opt-in") is sent to the visitor after submitting the form. It should contain the
opt-in link `##optin_url##`.

| Token | Content |
|---|---|
| `##optin_url##`, `##optin_token##` | opt-in link and token |
| `##form_*##` | value of any form field, e.g. `##form_email##` |
| `##formlabel_*##` | label of a form field |
| `##lead_*##` | value of a form field that is stored by contao-leads |
| `##formconfig_*##` | setting of the form, e.g. `##formconfig_title##` |
| `##raw_data##`, `##raw_data_filled##` | all fields, or all filled fields |
| `##filenames##` | names of the uploaded files |
| `##admin_email##` | e-mail address of the administrator |

![Notification](docs/screenshot-notification.png)

**Opt-in confirmation** ("Anfragen speichern: Opt-in Bestätigung") is optional and is sent after the link has been
opened, e.g. to inform the administrator. It knows the tokens above (except for the link and token) plus
`##optin_tstamp##` and `##optin_ip##`.

![Notification success](docs/screenshot-notification-success.png)

**Attachments:** to attach uploaded files, enter the tokens of the upload fields in the attachment tokens of the
message, e.g. `##form_file##` for a field named `file`. This works for both notification types, if the upload field
has *Store uploaded files* enabled.

### 2. Form

Enable *Store leads* ("Anfragen speichern") for your form and configure it as usual for contao-leads. Then enable
*Save requests Opt-in* and choose:

* the opt-in notification,
* whether the IP address is saved on confirmation,
* the destination page of the opt-in link.

![Form configuration](docs/screenshot-form-configuration.png)

Opt-in can only be enabled for main forms, not for forms that use the configuration of another form. The fields you
need in the `##lead_*##` tokens, usually the e-mail address, have to be stored by contao-leads.

### 3. Front end module

Create a front end module of the type *Opt-in processing* ("Opt-in Verarbeitung") and put it on the destination page.
You can configure

* a success message or a redirect page,
* an error message for invalid or expired links,
* the confirmation notification,
* *User action required*: the request is only confirmed after the visitor has clicked a button. Recommended, because
  mail scanners often open links automatically.

![Module configuration](docs/screenshot-optin-verification.png)

## Export

The export configuration offers additional export types prefixed with "Opt-in". With them you can add the columns
opt-in token, opt-in date and opt-in IP to the list of exported fields.

![Export types](docs/screenshot-optin-export-types.png)

To export only confirmed requests, use the filter condition `_optin_tstamp > 0`.

![Export filter](docs/screenshot-optin-export-filter.png)

## List of requests

The icon in the list of requests shows whether a request has been confirmed (green) or not (grey).

![List of requests](docs/screenshot-optin-export.png)

## For developers

After a successful opt-in the hook `onLeadOptinSuccess` is executed:

```php
$GLOBALS['TL_HOOKS']['onLeadOptinSuccess'][] = [MyListener::class, 'onLeadOptinSuccess'];

// public function onLeadOptinSuccess(array $lead, array $tokens, \Contao\ModuleModel $module): void
```

Run the tests with `composer run tests`.

## Support

If you think you have found a bug, please open an
[issue](https://github.com/cgoIT/contao-leads-optin-bundle/issues) or a pull request. The documentation was sponsored
by Stefan Senn, thanks for that!
