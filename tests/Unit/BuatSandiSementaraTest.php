<?php

namespace Tests\Unit;

use App\Services\BuatSandiSementara;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class BuatSandiSementaraTest extends TestCase
{
    public function test_acakan_matches_requested_length_and_uses_unambiguous_alphanumeric_characters(): void
    {
        $sandi = (new BuatSandiSementara)->acak(32);

        self::assertSame(32, strlen($sandi));
        self::assertMatchesRegularExpression('/^[A-Za-z0-9]+$/D', $sandi);
        self::assertDoesNotMatchRegularExpression('/[0Oo1lI]/', $sandi);
    }

    public function test_acakan_defaults_to_twelve_characters(): void
    {
        self::assertSame(12, strlen((new BuatSandiSementara)->acak()));
    }

    public function test_acakan_returns_different_values_on_consecutive_calls(): void
    {
        $buatSandiSementara = new BuatSandiSementara;
        $sandiPertama = $buatSandiSementara->acak();
        $sandiKedua = $buatSandiSementara->acak();

        self::assertTrue($sandiPertama !== $sandiKedua, 'Consecutive generated passwords must differ.');
    }

    public function test_acakan_rejects_a_non_positive_length(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Panjang sandi sementara minimal 1 karakter.');

        (new BuatSandiSementara)->acak(0);
    }
}
