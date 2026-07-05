<?php

declare(strict_types=1);

namespace App\Service;

final class OtpService
{
  public function __construct(
    private readonly string $secretKey
  ) {}

  /**
   * Generate a time-based OTP
   */
  public function generate(
    string $data,
    int $length = 6,
    int $timeStep = 60
  ): string {
    $counter = (int) floor(time() / $timeStep);

    // Combine time-based counter with data for uniqueness
    $dataToHash = bin2hex(pack("NN", 0, $counter)) . $data;

    $hash = hash_hmac('sha1', $dataToHash, $this->secretKey);

    $offset = ord(substr($hash, -1)) & 0x0F;
    $value = unpack("N", substr($hash, $offset, 4));

    $otp = ($value[1] & 0x7FFFFFFF) % (10 ** $length);

    return str_pad((string)$otp, $length, '0', STR_PAD_LEFT);
  }
}
