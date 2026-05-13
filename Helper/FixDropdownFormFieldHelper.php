<?php

declare(strict_types=1);

namespace MauticPlugin\FixDropdownBundle\Helper;

use Mautic\FormBundle\Helper\FormFieldHelper;

/**
 * Decorates FormFieldHelper to fix select/country autofill against real-world cached HTML.
 *
 * @see https://github.com/mautic/mautic (upstream issue / PR TBD)
 */
final class FixDropdownFormFieldHelper
{
    public function __construct(
        private FormFieldHelper $inner,
    ) {
    }

    public function populateField($field, $value, $formName, &$formHtml): void
    {
        $type = method_exists($field, 'getType') ? $field->getType() : null;

        if ('select' !== $type && 'country' !== $type) {
            $this->inner->populateField($field, $value, $formName, $formHtml);

            return;
        }

        $alias = $field->getAlias();

        $escapedIdAttr = preg_quote('id="mauticform_input_'.$formName.'_'.$alias.'"', '/');
        $regex           = '/<select\b(?=[^>]*'.$escapedIdAttr.')[^>]*>(.*?)<\/select>/is';

        if (!preg_match($regex, $formHtml, $match)) {
            $this->inner->populateField($field, $value, $formName, $formHtml);

            return;
        }

        $origText = $match[0];
        $sv       = $this->inner->sanitizeValue($value);
        $svRe     = preg_quote($sv, '/');

        /*
         * Core uses str_replace on exact "<option value=\"{$sv}\">" but Grapes/page builder output can be:
         *   <option value="owner" >…   (note the space before >)
         * Accept optional whitespace before the closing bracket.
         */
        $replace = preg_replace(
            '/<option\\s+value="'.$svRe.'"\\s*>/i',
            '<option value="'.$sv.'" selected="selected">',
            $origText
        );

        $formHtml = str_replace($origText, $replace, $formHtml);
    }

    public function sanitizeValue($value)
    {
        return $this->inner->sanitizeValue($value);
    }

    /**
     * @return array<mixed[]>
     */
    public function getTypes(): array
    {
        return $this->inner->getTypes();
    }

    public function setTranslationKeyPrefix(): void
    {
        $this->inner->setTranslationKeyPrefix();
    }

    public function getFieldFilter(string $type): string
    {
        return $this->inner->getFieldFilter($type);
    }

    public function validateFieldValue($type, $value, $f = null): array
    {
        return $this->inner->validateFieldValue($type, $value, $f);
    }
}
