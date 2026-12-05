<?php

namespace App\Support;

class BankTransfer
{
    public const DEFAULT_BANK_NAME = 'PVcomBank';

    public const DEFAULT_BANK_ID = '970412';

    public const DEFAULT_ACCOUNT_NUMBER = '';

    public const DEFAULT_ACCOUNT_HOLDER = '';

    /**
     * @param  array<string, mixed>  $bankTransferConfig
     */
    public static function isConfigured(array $bankTransferConfig): bool
    {
        $bankName = trim((string) ($bankTransferConfig['bank_name'] ?? ''));
        $accountNumber = trim((string) ($bankTransferConfig['account_number'] ?? ''));
        $accountHolder = trim((string) ($bankTransferConfig['account_holder'] ?? ''));

        return $bankName !== ''
            && preg_match('/^(?!0+$)[0-9]{6,20}$/D', $accountNumber) === 1
            && $accountHolder !== '';
    }

    /**
     * Replace legacy demo values when a deployment still exposes old environment variables.
     *
     * @param  array<string, mixed>  $bankTransferConfig
     * @return array<string, mixed>
     */
    public static function normalize(array $bankTransferConfig): array
    {
        $bankName = trim((string) ($bankTransferConfig['bank_name'] ?? ''));
        $bankId = trim((string) ($bankTransferConfig['bank_id'] ?? ''));
        $accountNumber = trim((string) ($bankTransferConfig['account_number'] ?? ''));
        $accountHolder = trim((string) ($bankTransferConfig['account_holder'] ?? ''));

        $legacyBankNames = [
            '',
            'Ngân hàng Demo',
            'Ngân hàng TMCP Demo',
            'Ngân hàng TMCP Demo (DemoBank)',
            'DemoBank',
        ];
        $legacyAccountNumbers = ['', '0000000000', '0123456789'];
        $legacyAccountHolders = ['', 'CHU TAI KHOAN DEMO', 'NGUYEN VAN DEMO'];

        if (
            in_array($bankName, $legacyBankNames, true)
            || in_array($accountNumber, $legacyAccountNumbers, true)
            || in_array($accountHolder, $legacyAccountHolders, true)
        ) {
            $bankTransferConfig['bank_name'] = self::DEFAULT_BANK_NAME;
            $bankTransferConfig['bank_id'] = self::DEFAULT_BANK_ID;
            $bankTransferConfig['account_number'] = self::DEFAULT_ACCOUNT_NUMBER;
            $bankTransferConfig['account_holder'] = self::DEFAULT_ACCOUNT_HOLDER;
        } else {
            $bankTransferConfig['bank_name'] = $bankName;
            $bankTransferConfig['bank_id'] = $bankId;
            $bankTransferConfig['account_number'] = $accountNumber;
            $bankTransferConfig['account_holder'] = $accountHolder;
        }

        return $bankTransferConfig;
    }
}
