<?php

namespace App\Services\Pcare;

/**
 * Pure PHP port of Pieroxy's LZ-String (URI-safe alphabet) used by BPJS PCare / VClaim API responses.
 */
class LzString
{
    private const KEY_STR_URI_SAFE = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+-$';

    public static function compressToEncodedURIComponent(?string $input): string
    {
        if ($input === null || $input === '') {
            return '';
        }

        return self::compress($input, 6, fn (int $a): string => self::KEY_STR_URI_SAFE[$a]);
    }

    public static function decompressFromEncodedURIComponent(?string $input): ?string
    {
        if ($input === null || $input === '') {
            return '';
        }

        $input = str_replace(' ', '+', $input);
        $len = strlen($input);

        return self::decompress($len, 32, function (int $index) use ($input): int {
            $pos = strpos(self::KEY_STR_URI_SAFE, $input[$index]);

            return $pos === false ? 0 : $pos;
        });
    }

    private static function compress(string $uncompressed, int $bitsPerChar, callable $getCharFromInt): string
    {
        $i = 0;
        $value = 0;
        $contextDictionary = [];
        $contextDictionaryToCreate = [];
        $contextC = '';
        $contextWc = '';
        $contextW = '';
        $contextEnlargeIn = 2;
        $contextDictSize = 3;
        $contextNumBits = 2;
        $contextData = [];
        $contextDataVal = 0;
        $contextDataPosition = 0;

        $chars = self::utf8ToChars($uncompressed);

        $writeBit = function (int $bit) use (&$contextDataVal, &$contextDataPosition, &$contextData, $bitsPerChar, $getCharFromInt): void {
            $contextDataVal = ($contextDataVal << 1) | ($bit & 1);
            if ($contextDataPosition === $bitsPerChar - 1) {
                $contextDataPosition = 0;
                $contextData[] = $getCharFromInt($contextDataVal);
                $contextDataVal = 0;
            } else {
                $contextDataPosition++;
            }
        };

        $flushDict = function () use (&$contextW, &$contextDictionaryToCreate, &$contextDictionary, &$contextEnlargeIn, &$contextNumBits, &$contextDictSize, $writeBit): void {
            if (array_key_exists($contextW, $contextDictionaryToCreate)) {
                $code = self::ordUtf8($contextW);
                if ($code < 256) {
                    for ($i = 0; $i < $contextNumBits; $i++) {
                        $writeBit(0);
                    }
                    $value = $code;
                    for ($i = 0; $i < 8; $i++) {
                        $writeBit($value & 1);
                        $value >>= 1;
                    }
                } else {
                    $value = 1;
                    for ($i = 0; $i < $contextNumBits; $i++) {
                        $writeBit($value);
                        $value = 0;
                    }
                    $value = $code;
                    for ($i = 0; $i < 16; $i++) {
                        $writeBit($value & 1);
                        $value >>= 1;
                    }
                }
                $contextEnlargeIn--;
                if ($contextEnlargeIn === 0) {
                    $contextEnlargeIn = 1 << $contextNumBits;
                    $contextNumBits++;
                }
                unset($contextDictionaryToCreate[$contextW]);
            } else {
                $value = $contextDictionary[$contextW];
                for ($i = 0; $i < $contextNumBits; $i++) {
                    $writeBit($value & 1);
                    $value >>= 1;
                }
            }
            $contextEnlargeIn--;
            if ($contextEnlargeIn === 0) {
                $contextEnlargeIn = 1 << $contextNumBits;
                $contextNumBits++;
            }
        };

        foreach ($chars as $contextC) {
            if (! array_key_exists($contextC, $contextDictionary)) {
                $contextDictionary[$contextC] = $contextDictSize++;
                $contextDictionaryToCreate[$contextC] = true;
            }

            $contextWc = $contextW . $contextC;
            if (array_key_exists($contextWc, $contextDictionary)) {
                $contextW = $contextWc;
            } else {
                $flushDict();
                $contextDictionary[$contextWc] = $contextDictSize++;
                $contextW = $contextC;
            }
        }

        if ($contextW !== '') {
            $flushDict();
        }

        // End-of-stream marker (2)
        $value = 2;
        for ($i = 0; $i < $contextNumBits; $i++) {
            $writeBit($value & 1);
            $value >>= 1;
        }

        while (true) {
            $contextDataVal <<= 1;
            if ($contextDataPosition === $bitsPerChar - 1) {
                $contextData[] = $getCharFromInt($contextDataVal);
                break;
            }
            $contextDataPosition++;
        }

        return implode('', $contextData);
    }

    private static function decompress(int $length, int $resetValue, callable $getNextValue): ?string
    {
        $dictionary = [0 => 0, 1 => 1, 2 => 2];
        $enlargeIn = 4;
        $dictSize = 4;
        $numBits = 3;
        $result = [];

        $dataVal = $getNextValue(0);
        $dataPosition = $resetValue;
        $dataIndex = 1;

        $readBits = function (int $maxBits) use (&$dataVal, &$dataPosition, &$dataIndex, $length, $resetValue, $getNextValue): int {
            $bits = 0;
            $maxpower = 1 << $maxBits;
            $power = 1;
            while ($power !== $maxpower) {
                $resb = $dataVal & $dataPosition;
                $dataPosition >>= 1;
                if ($dataPosition === 0) {
                    $dataPosition = $resetValue;
                    $dataVal = $dataIndex < $length ? $getNextValue($dataIndex++) : 0;
                }
                $bits |= ($resb > 0 ? 1 : 0) * $power;
                $power <<= 1;
            }

            return $bits;
        };

        $next = $readBits(2);
        switch ($next) {
            case 0:
                $c = self::chrUtf8($readBits(8));
                break;
            case 1:
                $c = self::chrUtf8($readBits(16));
                break;
            case 2:
                return '';
            default:
                return null;
        }

        $dictionary[3] = $c;
        $w = $c;
        $result[] = $c;

        while (true) {
            if ($dataIndex > $length) {
                return '';
            }

            $c = $readBits($numBits);
            switch ($c) {
                case 0:
                    $dictionary[$dictSize++] = self::chrUtf8($readBits(8));
                    $c = $dictSize - 1;
                    $enlargeIn--;
                    break;
                case 1:
                    $dictionary[$dictSize++] = self::chrUtf8($readBits(16));
                    $c = $dictSize - 1;
                    $enlargeIn--;
                    break;
                case 2:
                    return implode('', $result);
            }

            if ($enlargeIn === 0) {
                $enlargeIn = 1 << $numBits;
                $numBits++;
            }

            if (isset($dictionary[$c]) && is_string($dictionary[$c])) {
                $entry = $dictionary[$c];
            } elseif ($c === $dictSize) {
                $entry = $w . self::firstChar($w);
            } else {
                return null;
            }

            $result[] = $entry;
            $dictionary[$dictSize++] = $w . self::firstChar($entry);
            $enlargeIn--;
            $w = $entry;

            if ($enlargeIn === 0) {
                $enlargeIn = 1 << $numBits;
                $numBits++;
            }
        }
    }

    /** @return array<int, string> */
    private static function utf8ToChars(string $str): array
    {
        return preg_split('//u', $str, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    private static function firstChar(string $str): string
    {
        return mb_substr($str, 0, 1, 'UTF-8');
    }

    private static function ordUtf8(string $char): int
    {
        return mb_ord($char, 'UTF-8');
    }

    private static function chrUtf8(int $codePoint): string
    {
        return mb_chr($codePoint, 'UTF-8');
    }
}
