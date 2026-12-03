<?php

declare(strict_types=1);

namespace Input;

/**
 * Reads a posted password, whichever shape the browser sent it in.
 *
 * The host's firewall refuses some passwords as typed (a dollar sign, letters
 * and a parenthesis look like PHP calling a function). So the browser sends
 * each password field as the hex of its UTF-8 bytes under "<name>_hex" and
 * does not send "<name>" (wwwroot/js/send-as-hex.js). This is not encryption:
 * it only gives the bytes a shape no firewall rule matches.
 *
 * The field's NAME says which shape arrived, never a marker inside the value,
 * so no real password can decode into another one.
 */
final class PasswordField
{
    /**
     * @param mixed $from the posted fields, normally $_POST
     * @param string $name the field's plain name, e.g. "pass"
     * @return string the password; '' when absent, malformed or not a string
     */
    public static function read(#[\SensitiveParameter] mixed $from, string $name): string
    {
        if (!is_array($from)) {
            return '';
        }
        if (array_key_exists($name . '_hex', $from)) {
            // The hex field is the only one read: bad hex is '', never the plain field.
            $hex = $from[$name . '_hex'];
            if (
                !is_string($hex)
                || $hex === ''
                || strlen($hex) % 2 !== 0
                || !ctype_xdigit($hex)
            ) {
                return '';
            }
            $bytes = hex2bin($hex);
            return $bytes === false ? '' : $bytes;
        }
        $plain = $from[$name] ?? '';
        return is_string($plain) ? $plain : '';
    }
}
