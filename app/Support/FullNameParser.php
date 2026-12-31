<?php

namespace App\Support;

class FullNameParser
{
    public static function parse(?string $fullName): array
    {
        $trimmed = trim((string) $fullName);
        if ($trimmed === '') {
            return [
                'first_name' => '',
                'middle_name' => '',
                'last_name' => '',
                'suffix' => '',
            ];
        }

        $parts = preg_split('/\s+/', $trimmed, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($parts === []) {
            return [
                'first_name' => '',
                'middle_name' => '',
                'last_name' => '',
                'suffix' => '',
            ];
        }

        $suffix = '';
        $suffixTokens = [
            'jr' => 'Jr',
            'sr' => 'Sr',
            'ii' => 'II',
            'iii' => 'III',
            'iv' => 'IV',
            'v' => 'V',
        ];

        if (count($parts) > 1) {
            $lastToken = (string) $parts[count($parts) - 1];
            $suffixKey = strtolower(rtrim($lastToken, '.'));

            if (isset($suffixTokens[$suffixKey])) {
                $suffix = $suffixTokens[$suffixKey];
                if (in_array($suffixKey, ['jr', 'sr'], true) && str_ends_with($lastToken, '.')) {
                    $suffix .= '.';
                }
                array_pop($parts);
            }
        }

        if (count($parts) === 1) {
            return [
                'first_name' => $parts[0],
                'middle_name' => '',
                'last_name' => '',
                'suffix' => $suffix,
            ];
        }

        if (count($parts) === 2) {
            return [
                'first_name' => $parts[0],
                'middle_name' => '',
                'last_name' => $parts[1],
                'suffix' => $suffix,
            ];
        }

        if (count($parts) === 3) {
            return [
                'first_name' => $parts[0],
                'middle_name' => $parts[1],
                'last_name' => $parts[2],
                'suffix' => $suffix,
            ];
        }

        $lastName = implode(' ', array_slice($parts, -2));
        $middleName = implode(' ', array_slice($parts, 1, -2));

        return [
            'first_name' => $parts[0],
            'middle_name' => $middleName,
            'last_name' => $lastName,
            'suffix' => $suffix,
        ];
    }
}
