<?php

declare(strict_types=1);

$library = dirname(__DIR__).'/vendor/myfatoorah/library';
if (! is_file($library.'/autoload.php')) {
    throw new RuntimeException('The locked MyFatoorah PHP library is missing.');
}

// The SDK uses this marker to keep Composer in control of installed code.
$marker = "development\n";
if (file_put_contents($library.'/.mf-env', $marker, LOCK_EX) !== strlen($marker)) {
    throw new RuntimeException('Could not disable the MyFatoorah SDK self-updater.');
}
