<?php

namespace App;

use Illuminate\Support\Facades\Log;

class Helper
{
    public static function GenerateLicenseKey($length = 4, $parts = 4)
    {
        $key = [];
        for ($i = 0; $i < $parts; $i++) {
            $key[] = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, $length));
        }
        return implode('-', $key);
    }
}
