<?php
declare(strict_types=1);

namespace Rkp\Base\Model;

use Magento\Framework\Exception\LocalizedException;

/**
 * Turns a phone number typed by a customer into the international format, digits only.
 */
class Phone
{
    private const CODES = [
        'IN' => '91',
        'US' => '1',
        'CA' => '1',
        'GB' => '44',
        'AU' => '61',
        'NZ' => '64',
        'AE' => '971',
        'SA' => '966',
        'QA' => '974',
        'KW' => '965',
        'BH' => '973',
        'OM' => '968',
        'EG' => '20',
        'TR' => '90',
        'IL' => '972',
        'JO' => '962',
        'LB' => '961',
        'MA' => '212',
        'DZ' => '213',
        'TN' => '216',
        'PK' => '92',
        'BD' => '880',
        'LK' => '94',
        'NP' => '977',
        'BT' => '975',
        'SG' => '65',
        'MY' => '60',
        'ID' => '62',
        'TH' => '66',
        'VN' => '84',
        'PH' => '63',
        'HK' => '852',
        'JP' => '81',
        'KR' => '82',
        'CN' => '86',
        'TW' => '886',
        'DE' => '49',
        'FR' => '33',
        'IT' => '39',
        'ES' => '34',
        'PT' => '351',
        'NL' => '31',
        'BE' => '32',
        'LU' => '352',
        'CH' => '41',
        'AT' => '43',
        'IE' => '353',
        'DK' => '45',
        'SE' => '46',
        'NO' => '47',
        'FI' => '358',
        'PL' => '48',
        'CZ' => '420',
        'SK' => '421',
        'HU' => '36',
        'RO' => '40',
        'BG' => '359',
        'GR' => '30',
        'HR' => '385',
        'RS' => '381',
        'UA' => '380',
        'LT' => '370',
        'LV' => '371',
        'EE' => '372',
        'ZA' => '27',
        'NG' => '234',
        'KE' => '254',
        'GH' => '233',
        'UG' => '256',
        'TZ' => '255',
        'ET' => '251',
        'BR' => '55',
        'MX' => '52',
        'AR' => '54',
        'CL' => '56',
        'CO' => '57',
        'PE' => '51',
        'EC' => '593',
        'UY' => '598'
    ];

    /** Countries where the leading 0 is part of the international number */
    private const KEEP_ZERO = ['IT'];

    /**
     * Normalize
     *
     * @param string|null $phone
     * @param string|null $countryId
     * @return string
     * @throws LocalizedException when the number can't be understood
     */
    public function normalize(?string $phone, ?string $countryId): string
    {
        $phone = trim((string) $phone);
        $digits = preg_replace('/\D/', '', $phone);
        $international = str_starts_with($phone, '+');
        if (!$international && str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
            $international = true;
        }
        if (!$international) {
            $code = self::CODES[strtoupper((string) $countryId)] ?? null;
            if ($code === null) {
                throw new LocalizedException(__('Add the country code to the phone number, starting with +.'));
            }
            // A long number that already starts with the country code is complete.
            if (!str_starts_with($digits, $code) || strlen($digits) < strlen($code) + 9) {
                $digits = $code . (in_array($countryId, self::KEEP_ZERO, true) ? $digits : ltrim($digits, '0'));
            }
        }
        if (strlen($digits) < 8 || strlen($digits) > 15) {
            throw new LocalizedException(__('The phone number is not valid.'));
        }
        return $digits;
    }
}
