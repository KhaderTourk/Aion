<?php

declare(strict_types=1);

namespace App\Services\Web3;

use Elliptic\EC;
use Illuminate\Support\Str;
use kornrunner\Keccak;
use Throwable;

final class WalletVerificationService
{
    public function personalSignHash(string $message): string
    {
        $prefix = "\x19Ethereum Signed Message:\n".strlen($message);

        return Keccak::hash($prefix.$message, 256);
    }

    public function recoverAddress(string $message, string $signatureHex): ?string
    {
        $sig = Str::lower(str_replace('0x', '', $signatureHex));
        if (strlen($sig) !== 130) {
            return null;
        }

        $r = substr($sig, 0, 64);
        $s = substr($sig, 64, 64);
        $v = hexdec(substr($sig, 128, 2));
        $recoveryParam = $v >= 27 ? $v - 27 : $v;
        if ($recoveryParam > 3) {
            $recoveryParam %= 4;
        }

        $hashHex = $this->personalSignHash($message);

        $ec = new EC('secp256k1');
        try {
            $pub = $ec->recoverPubKey($hashHex, [
                'r' => $r,
                's' => $s,
            ], (int) $recoveryParam);
        } catch (Throwable) {
            return null;
        }

        $pubEnc = $pub->encode('hex', false);
        if (str_starts_with($pubEnc, '04')) {
            $pubEnc = substr($pubEnc, 2);
        }

        $bin = hex2bin($pubEnc);
        if ($bin === false) {
            return null;
        }

        $addressHex = substr(Keccak::hash($bin, 256), 24);

        return '0x'.$addressHex;
    }

    public function verify(string $expectedAddress, string $message, string $signatureHex): bool
    {
        $recovered = $this->recoverAddress($message, $signatureHex);
        if ($recovered === null) {
            return false;
        }

        return Str::lower($recovered) === Str::lower($expectedAddress);
    }
}
