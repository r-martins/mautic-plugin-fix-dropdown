## Bug: Select / country fields with “auto-fill” do not get `selected` when cached HTML places attributes before `id` or option tags have whitespace before `>`

### Summary

When a form field of type **select** (or **country**) has **Behaviour → Enable auto-fill** enabled and is mapped to a contact field, `FormModel::populateValuesWithLead()` calls `FormFieldHelper::populateField()`. For select fields, the core implementation:

1. Locates the `<select>` block with a regex that effectively expects `id="mauticform_input_{formName}_{alias}"` **immediately after** `<select` (only whitespace between them).
2. Marks the matching `<option>` by replacing the exact literal `'<option value="'.$sanitized.'">'` with the same string plus `selected="selected"`.

In real pages (e.g. preference centre with `{form=ID}` embed, or GrapesJS / builder output), the cached HTML often contains **other attributes before `id`**, e.g.:

```html
<select name="mauticform[field]" value="{contactfield=…}" id="mauticform_input_{form}_{alias}" class="…">
```

In that case (1) **does not match**, so the option is never marked as selected even though the contact value is present.

Separately, generated option tags may include **whitespace before the closing `>`**, e.g. `<option value="owner" >`, so (2) **also fails** because the `str_replace` looks for `<option value="owner">` without optional whitespace.

Other field types (text, url, email, …) use different patterns and can still pre-fill, which makes the bug look “select-only”.

### Mautic version

Observed on **7.x** (and reproducible wherever the same `FormFieldHelper` implementation is present).

### PHP version

8.2+ (environment-dependent).

### Steps to reproduce

1. Create a custom contact field (e.g. list) and set a known value on a test contact.
2. Create a Mautic form with a **select** field mapped to that contact field; enable **auto-fill** on the Behaviour tab.
3. Ensure the form **cached HTML** contains a `<select>` where `id="mauticform_input_…"` is **not** the first attribute (or inspect the same pattern as produced by the page builder).
4. Render the form in a context where the current contact is known (e.g. preference centre page with `{form=n}`, or landing page with tracking + known lead).
5. Inspect the served HTML: the correct `<option>` is missing `selected`.

### Expected behaviour

The option whose `value` matches the sanitised contact value should be marked selected, consistent with other auto-filled field types.

### Actual behaviour

The `<select>` block is skipped (regex mismatch) and/or the option substring is not found (whitespace before `>`), so nothing is selected.

### GitHub search (duplicates)

I searched for open issues mentioning `FormFieldHelper` / `populateField` and did **not** find an open issue that matches this specific markup problem. Similar **closed** reports exist for other autofill areas (e.g. company fields in progressive profiling — not the same root cause).

### Proposed fix (core)

In `app/bundles/FormBundle/Helper/FormFieldHelper.php`, inside `populateField()` for `select` / `country`:

1. **Select block detection:** match `<select` whose opening tag contains `id="mauticform_input_'.$formName.'_'.$alias.'"` in any attribute order, e.g. with a lookahead on the opening tag:

   ```php
   $escapedIdAttr = preg_quote('id="mauticform_input_'.$formName.'_'.$alias.'"', '/');
   $regex = '/<select\b(?=[^>]*'.$escapedIdAttr.')[^>]*>(.*?)<\/select>/is';
   ```

   (Alternatively use `\b` around `id=` if you prefer not to `preg_quote` the full attribute string — the important part is not anchoring `id` right after `<select`.)

2. **Option selected:** instead of a fixed `str_replace` on `'<option value="'.$sv.'">'`, use a regex that allows optional whitespace before `>` (and typically `\s+` after `option`), e.g.:

   ```php
   $sv    = $this->sanitizeValue($value);
   $svRe  = preg_quote($sv, '/');
   $replace = preg_replace(
       '/<option\s+value="'.$svRe.'"\s*>/i',
       '<option value="'.$sv.'" selected="selected">',
       $origText
   );
   ```

3. **Tests:** add a small unit test with representative HTML strings (attributes before `id`; space before `>` on `<option>`) asserting that the expected option receives `selected`.

### Workaround

Community plugin (decorates `FormFieldHelper`): [r-martins/mautic-plugin-fix-dropdown](https://github.com/r-martins/mautic-plugin-fix-dropdown) — intended as a temporary fix until core is patched.
