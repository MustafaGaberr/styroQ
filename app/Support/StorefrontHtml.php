<?php

namespace App\Support;

use HTMLPurifier;
use HTMLPurifier_Config;

final class StorefrontHtml
{
    public static function clean(?string $html): string
    {
        static $purifier;
        if ($purifier === null) {
            $config = HTMLPurifier_Config::createDefault();
            $config->set('Cache.DefinitionImpl', null);
            $config->set('Attr.EnableID', true);
            $config->set('HTML.SafeIframe', true);
            $config->set('URI.SafeIframeRegexp',
                '~\\Ahttps://(?:www\\.youtube(?:-nocookie)?\\.com/embed/|player\\.vimeo\\.com/video/)~i');
            $purifier = new HTMLPurifier($config);
        }

        return $purifier->purify($html ?? '');
    }
}
