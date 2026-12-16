<?php

declare(strict_types=1);

$paymentSdkMarker = dirname(__DIR__).'/vendor/myfatoorah/library/.mf-env';
if (! is_readable($paymentSdkMarker) || trim((string) file_get_contents($paymentSdkMarker)) !== 'development') {
    throw new RuntimeException('Configure the locked MyFatoorah SDK before loading dependencies.');
}
unset($paymentSdkMarker);
