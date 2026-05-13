<?php

declare(strict_types=1);

namespace MauticPlugin\FixDropdownBundle\Helper;

use Mautic\CoreBundle\Translation\Translator;
use Mautic\FormBundle\Helper\FormFieldHelper;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Decoration-friendly subclass so type-hints accepting FormFieldHelper still pass PHP's checks.
 *
 * Delegates everything except fixed select/country handling to the inner helper (core instance).
 *
 * @see https://github.com/mautic/mautic (upstream fix TBD)
 */
final class FixDropdownFormFieldHelper extends FormFieldHelper
{
    public function __construct(
        private FormFieldHelper $inner,
        Translator $translator,
        ?ValidatorInterface $validator = null,
    ) {
        parent::__construct($translator, $validator);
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
         */
        $replace = preg_replace(
            '/<option\\s+value="'.$svRe.'"\\s*>/i',
            '<option value="'.$sv.'" selected="selected">',
            $origText
        );

        $formHtml = str_replace($origText, $replace, $formHtml);
    }
}
