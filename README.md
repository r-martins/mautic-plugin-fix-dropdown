# Fix Dropdown (Composer plugin for Mautic)

Decorates [`Mautic\FormBundle\Helper\FormFieldHelper`](https://github.com/mautic/mautic/tree/7.x/app/bundles/FormBundle/Helper/FormFieldHelper.php) so **select** / **country** fields honour **Behaviour → Enable auto-fill** when:

1. Cached form HTML emits other attributes **before** `id="mauticform_input_{form}_{alias}"` on `<select>`, which breaks the core regex anchored at `<select\s*id=`.
2. Option markup is emitted as `<option value="xyz" >` (whitespace before `>`), which breaks core `str_replace` on the exact substring `<option value="xyz">`.

## Requirements

- Mautic **7.x** (matches `composer.json`: `mautic/core-lib:^7.0`, PHP **8.2+**).

For **older Mautic** versions, bump the constraint in `composer.json` locally only if you have verified compatibility.

## Install

```bash
composer require r-martins/mautic-plugin-fix-dropdown
```

Then enable **FixDropdown** under **Plugins** in Mautic and clear cache:

```bash
php bin/console cache:clear
```

## Uninstall

Disable the plugin in the UI, remove the Composer package, then clear cache.

## Upstream

Please open / track a core fix in [mautic/mautic](https://github.com/mautic/mautic). Draft issue text: see `UPSTREAM_ISSUE.md` in this repository.
