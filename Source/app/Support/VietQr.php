<?php

namespace App\Support;

class VietQr
{
    /**
     * Build a VietQR image URL only when the receiving account is configured.
     *
     * @param  array<string, mixed>  $bankTransferConfig
     */
    public static function imageUrl(array $bankTransferConfig, int $amount, string $transferNote): ?string
    {
        $bankId = trim((string) ($bankTransferConfig['bank_id'] ?? ''));
        $accountNumber = trim((string) ($bankTransferConfig['account_number'] ?? ''));

        if (
            $amount <= 0 ||
            ! preg_match('/^[A-Za-z0-9]{2,20}$/D', $bankId) ||
            ! preg_match('/^[0-9]{6,20}$/D', $accountNumber)
        ) {
            return null;
        }

        $parameters = [
            'amount' => $amount,
            'addInfo' => $transferNote,
        ];
        $accountHolder = trim((string) ($bankTransferConfig['account_holder'] ?? ''));
        if ($accountHolder !== '') {
            $parameters['accountName'] = $accountHolder;
        }

        return sprintf(
            'https://img.vietqr.io/image/%s-%s-compact2.png?%s',
            rawurlencode($bankId),
            rawurlencode($accountNumber),
            http_build_query($parameters, '', '&', PHP_QUERY_RFC3986)
        );
    }
}
