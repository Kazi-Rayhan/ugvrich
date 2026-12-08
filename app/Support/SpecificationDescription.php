<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class SpecificationDescription
{
    public static function toHtml(?string $description): ?string
    {
        if (blank($description)) {
            return null;
        }

        if ($description === strip_tags($description)) {
            return '<p>'.nl2br(e($description), false).'</p>';
        }

        return self::sanitize($description);
    }

    public static function sanitize(?string $html): ?string
    {
        if (blank($html)) {
            return null;
        }

        $config = new HtmlSanitizerConfig;
        foreach (['p', 'div', 'br', 'b', 'strong', 'i', 'em', 'u', 'ul', 'ol', 'li'] as $element) {
            $config = $config->allowElement($element);
        }

        $html = (new HtmlSanitizer($config))->sanitize($html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        if (blank(str_replace("\u{00A0}", ' ', $text))) {
            return null;
        }

        return $html === strip_tags($html) ? '<p>'.$html.'</p>' : $html;
    }
}
