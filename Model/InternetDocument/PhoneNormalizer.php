<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Model\InternetDocument;

/**
 * Nova Poshta wants 380XXXXXXXXX; customers type 0XXXXXXXXX, +38 0XX… and the like.
 */
class PhoneNormalizer
{
    /**
     * Bring a phone to the 380XXXXXXXXX form Nova Poshta expects.
     *
     * @param string $phone
     * @return string
     */
    public function normalize(string $phone): string
    {
        $digits = (string)preg_replace('/\D+/', '', $phone);
        if (strlen($digits) === 10 && str_starts_with($digits, '0')) {
            return '38' . $digits;
        }
        if (strlen($digits) === 9) {
            return '380' . $digits;
        }

        return $digits;
    }
}
