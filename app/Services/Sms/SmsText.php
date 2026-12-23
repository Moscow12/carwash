<?php

namespace App\Services\Sms;

class SmsText
{
    private const GSM_CHARACTERS = "@£\$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà";

    /** These take two characters each. */
    private const GSM_EXTENDED = '^{}\\[~]|€';

    /**
     * How many SMS a text is charged as: 160 characters fit in one (153 each when split),
     * or 70 (67 each) as soon as it contains a character outside the basic SMS alphabet, such as an emoji.
     */
    public static function parts(string $text): int
    {
        $length = 0;
        foreach (mb_str_split($text) as $character) {
            if (mb_strpos(self::GSM_CHARACTERS, $character) !== false) {
                $length++;
            } elseif (mb_strpos(self::GSM_EXTENDED, $character) !== false) {
                $length += 2;
            } else {
                $units = strlen(mb_convert_encoding($text, 'UTF-16BE', 'UTF-8')) / 2;

                return $units <= 70 ? 1 : (int) ceil($units / 67);
            }
        }

        return $length <= 160 ? 1 : (int) ceil($length / 153);
    }
}
