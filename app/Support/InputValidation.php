<?php

namespace App\Support;

use Closure;

class InputValidation
{
    /**
     * Rules for WhatsApp / Indonesian phone numbers.
     * Letters are forbidden; allows leading 0 (e.g. 081234567890) or +62 / 62 (10-15 digits).
     *
     * @return array<int, mixed>
     */
    public static function whatsappRules(bool $required = true): array
    {
        $rules = [$required ? 'required' : 'nullable', 'string', 'max:20'];

        $rules[] = static function (string $attribute, mixed $value, Closure $fail): void {
            if ($value === null || trim((string) $value) === '') {
                return;
            }

            $raw = trim((string) $value);

            if (preg_match('/[A-Za-z]/', $raw) === 1) {
                $fail('Nomor WhatsApp tidak boleh berisi huruf. Gunakan angka yang diawali 0 atau +62.');

                return;
            }

            $cleaned = preg_replace('/[\s\-().]/', '', $raw) ?? '';

            if (preg_match('/^(?:0|\+?62)[0-9]+$/', $cleaned) !== 1) {
                $fail('Format nomor WhatsApp harus diawali angka 0 (contoh: 081234567890) atau +62 dan hanya berisi angka.');

                return;
            }

            $digits = ltrim($cleaned, '+');
            if (str_starts_with($digits, '62')) {
                $localDigits = '0'.substr($digits, 2);
            } else {
                $localDigits = $digits;
            }

            if (str_starts_with($localDigits, '00')) {
                $fail('Nomor WhatsApp tidak valid. Gunakan awalan 08 atau +628 yang benar.');

                return;
            }

            $len = strlen($localDigits);
            if ($len < 10 || $len > 14) {
                $fail('Jumlah digit nomor WhatsApp harus antara 10 sampai 14 angka (contoh: 081234567890).');
            }
        };

        return $rules;
    }

    /**
     * Rules for Email: must contain '@' and valid format.
     *
     * @return array<int, mixed>
     */
    public static function emailRules(bool $required = true): array
    {
        $rules = [$required ? 'required' : 'nullable', 'string', 'min:5', 'max:120'];

        $rules[] = static function (string $attribute, mixed $value, Closure $fail): void {
            if ($value === null || trim((string) $value) === '') {
                return;
            }

            $email = trim((string) $value);
            if (! str_contains($email, '@')) {
                $fail('Alamat email wajib menggunakan tanda @ (contoh: nama@domain.com).');

                return;
            }

            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $fail('Format alamat email tidak valid. Pastikan penulisan email sudah benar.');
            }
        };

        return $rules;
    }

    /**
     * Rules for Password: min 8 chars, at least 1 uppercase, 1 digit, 1 symbol.
     *
     * @return array<int, mixed>
     */
    public static function passwordRules(bool $required = true): array
    {
        $rules = [$required ? 'required' : 'nullable', 'string'];

        $rules[] = static function (string $attribute, mixed $value, Closure $fail): void {
            if ($value === null || (string) $value === '') {
                return;
            }

            $password = (string) $value;
            $missing = [];

            if (mb_strlen($password) < 8) {
                $missing[] = 'minimal 8 karakter';
            }
            if (preg_match('/[A-Z]/', $password) !== 1) {
                $missing[] = 'minimal 1 huruf besar';
            }
            if (preg_match('/[0-9]/', $password) !== 1) {
                $missing[] = 'minimal 1 angka';
            }
            if (preg_match('/[^A-Za-z0-9\s]/', $password) !== 1) {
                $missing[] = 'minimal 1 simbol (misal: ! @ # $ %)';
            }

            if (! empty($missing)) {
                $fail('Kata sandi belum memenuhi syarat: wajib memiliki '.implode(', ', $missing).'.');
            }
        };

        return $rules;
    }
}
