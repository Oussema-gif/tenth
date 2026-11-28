<?php

namespace App\Services;

class Authenticator
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function secret(): string
    {
        $key = '';
        for ($i = 0; $i < 32; $i++) {
            $key .= self::ALPHABET[random_int(0, 31)];
        }

        return $key;
    }

    /** RFC 6238, HMAC-SHA1 with a 30-second step. */
    public function code(string $secret, int $counter): string
    {
        $bits = '';
        foreach (str_split($secret) as $char) {
            $value = strpos(self::ALPHABET, $char);
            if ($value === false) {
                throw new \InvalidArgumentException('Invalid base32 secret');
            }
            $bits .= str_pad(decbin($value), 5, '0', STR_PAD_LEFT);
        }
        $key = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $key .= chr(bindec($byte));
            }
        }
        $digest = hash_hmac('sha1', pack('N2', intdiv($counter, 4294967296), $counter % 4294967296), $key, true);
        $offset = ord($digest[19]) & 15;
        $number = unpack('N', substr($digest, $offset, 4))[1] & 0x7FFFFFFF;

        return str_pad((string) ($number % 1000000), 6, '0', STR_PAD_LEFT);
    }

    public function match(string $secret, string $code, int $last): ?int
    {
        $now = intdiv(time(), 30);
        foreach ([$now, $now - 1, $now + 1] as $counter) {
            if ($counter > $last && hash_equals($this->code($secret, $counter), $code)) {
                return $counter;
            }
        }

        return null;
    }
}
