<?php

use App\Helper;
use Picqer\Barcode\BarcodeGeneratorPNG;

test('normalizes licence keys scanned with trailing whitespace', function () {
    expect(Helper::normalizeLicenseKey("abcde-fghij-klmno-pqrst\r\n"))
        ->toBe('ABCDE-FGHIJ-KLMNO-PQRST');
});

test('requires the licence key barcode format', function () {
    expect(Helper::isValidLicenseKey('ABCDE-FGHIJ-KLMNO-PQRST'))->toBeTrue()
        ->and(Helper::isValidLicenseKey('ABCDE-FGHIJ'))->toBeFalse()
        ->and(Helper::isValidLicenseKey('ABCDE-FGHIJ-KLMNO-PQRST-UVWXY'))->toBeFalse();
});

test('generates a valid Code 128 barcode for a canonical licence key', function () {
    $key = Helper::normalizeLicenseKey('abcde-fghij-klmno-pqrst');
    $generator = new BarcodeGeneratorPNG;
    $barcode = $generator->getBarcode($key, $generator::TYPE_CODE_128, 3, 80);
    $image = getimagesizefromstring($barcode);

    expect($image['mime'])->toBe('image/png')
        ->and($image[0])->toBeGreaterThan(0)
        ->and($image[1])->toBe(80);
});
