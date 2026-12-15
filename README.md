[![Latest Stable Version](https://poser.pugx.org/r3h6/form-translator/v/stable)](https://extensions.typo3.org/extension/form_translator/)
[![TYPO3 14](https://img.shields.io/badge/TYPO3-14-orange.svg?style=flat-square)](https://get.typo3.org/version/14)
[![TYPO3 13](https://img.shields.io/badge/TYPO3-13-orange.svg?style=flat-square)](https://get.typo3.org/version/13)
[![Total Downloads](https://poser.pugx.org/r3h6/form-translator/d/total)](https://packagist.org/packages/r3h6/form-translator)
[![Monthly Downloads](https://poser.pugx.org/r3h6/form-translator/d/monthly)](https://packagist.org/packages/r3h6/form-translator)

# form_translator

This extension adds a backend module for translating TYPO3 form framework forms.
It also provides a CLI command that creates a source XLIFF file for a form.

![](./Documentation/translate.png)


## Installation

Install from the TYPO3 Extension Repository (TER) or with Composer:

```bash
composer require r3h6/form-translator
```

Requires TYPO3 13.4 or 14.2+ and PHP 8.2–8.5.


## What's new in 4.0

- TYPO3 14 support. TYPO3 12 is no longer supported.
- All forms share one translation file per language below
  `fileadmin/form_translations/`. Form definition files (`*.form.yaml`) are no
  longer changed.
- Translation providers are tried in a fallback chain: Memory (100), DeepL
  (30), AiM (20), LibreTranslate (10). The first non-empty translation wins.
- New DeepL and AiM providers. The translate button is hidden when no provider
  is enabled.
- Forms stored in the database work on TYPO3 14.2+.
- Breaking changes: shared translation files, the new
  `<storageUid>:<path>` setting for the translation directory, and the
  provider tag/priority registration. See [Upgrade](#upgrade).


## Integration

Translation services are tried in this order. The first non-empty translation
wins:

- **Memory** (priority 100) — translations already saved in the shared files.
  Enabled by default; set `useMemory` to 0 to always call a machine provider.
- **DeepL** (priority 30) — set `deepL.apiKey`. Keys ending in `:fx` use the
  free endpoint (`api-free.deepl.com`), all other keys use `api.deepl.com`.
- **AiM** (priority 20) — install [`b13/aim`](https://github.com/b13/aim),
  configure a translation provider there, and enable `useAim`. The setting is
  ignored when `b13/aim` is not installed.
- **LibreTranslate** (priority 10) — set `libreTranslate.host`. See available
  [mirrors](https://github.com/LibreTranslate/LibreTranslate#mirrors).

A failing service is logged and the chain continues. If every enabled service
throws, the last error is shown.

### Debug logging

Each attempt is logged at debug level, failures at error level. Debug records
are dropped by default. Enable them in `config/system/additional.php`:

```php
$GLOBALS['TYPO3_CONF_VARS']['LOG']['R3H6']['FormTranslator']['writerConfiguration'] = [
    \Psr\Log\LogLevel::DEBUG => [
        \TYPO3\CMS\Core\Log\Writer\FileWriter::class => [],
    ],
];
```

The log contains form label texts. Enable it only when the content is not
confidential.


## How it works

All forms share one translation file per language. By default they are stored in
`form_translations/` on FAL storage `1` (the `fileadmin/` storage):

```text
fileadmin/form_translations/locallang.xlf      # default language
fileadmin/form_translations/de.locallang.xlf   # German
fileadmin/form_translations/de_CH.locallang.xlf
```

Keys are prefixed with the form identifier. The extension registers the shared
file at runtime, so `*.form.yaml` files stay untouched. Deleting a form removes
its entries.

Change the directory with `translationFilesDirectory`. It expects a FAL combined
identifier of a local storage, for example `1:form_translations/`.

Validation error messages are translated by overriding the form definition at
runtime: with `AfterFormIsBuiltEvent` on TYPO3 14 and the
`afterBuildingFinished` hook on TYPO3 13.

### Database-stored forms

On TYPO3 14.2+ forms from the `form_definition` database table are supported.
Use the record UID as the form identifier:

```bash
bin/typo3 form:create:xliff 42
```

Backend users need `tables_select` (and `tables_modify` for the form manager)
permission on `form_definition`. Database storage has no per-group isolation:
every user with table access sees all database-stored forms.


## Upgrade

### From v3

1. Update to TYPO3 13.4 or 14.2 and PHP 8.2+.
2. Update the extension with Composer.
3. Convert a customized `translationFilesDirectory` to `<storageUid>:<path>`,
   for example `1:form_translations/`. Only local storages are supported.
   `languageFilesDirectory` was removed.
4. Run the install tool wizard "Migrate form translations to shared files"
   (identifier `formTranslatorSharedTranslationFiles`). It copies the per-form
   XLIFF entries into the shared files and removes the old registration from
   the form definitions. The old per-form files stay on disk; delete them after
   checking the result.
5. Review the new settings `deepL.apiKey`, `useAim`, and `useMemory`. Memory is
   enabled by default.
6. Custom providers must implement `TranslationServiceInterface` and register
   with the `form_translator.translation_service` tag and a priority. The DI
   alias was removed.
7. Flush TYPO3 caches.

### From v2 or older

Upgrade TYPO3 to 13.4 or 14.2 first. Then install version 4 and follow the v3
steps.


## Development

```bash
ddev start
ddev composer install
ddev dev-setup
```

`ddev dev-setup` installs TYPO3 into an empty database, imports the demo site,
and generates the site configuration. It is safe to run again. The backend admin
is `admin` with password `Password$1` (development only).

### Events

| Name | Description |
|---|---|
| AfterParseFormEvent | Allows to change the translatable items of a form |
| FinalizeTypo3LanguagesEvent | Allows to change the available languages |

### Local setup

Run LibreTranslate:

```bash
docker run -ti --rm -p 5000:5000 -e LT_LOAD_ONLY='en,de' libretranslate/libretranslate
```

Set `libreTranslate.host` to `http://host.docker.internal:5000/`.


## Known issues

- [Issues on GitHub](https://github.com/r3h6/TYPO3.EXT.form_translator/issues)


## Resources

- [Tutorial by Sebastian Klein](https://www.sebkln.de/en/tutorials/translating-forms-in-the-typo3-form-framework/)
- [Translation with variants](https://docs.typo3.org/c/typo3/cms-form/main/en-us/I/Concepts/Variants/Index.html#concepts-variants-examples-translation)


## Contribution

Pull requests are welcome.

Additional providers implement `TranslationServiceInterface` and register with
the `form_translator.translation_service` tag. Services are tried by descending
priority; Memory uses 100, DeepL 30, AiM 20, and LibreTranslate 10.
