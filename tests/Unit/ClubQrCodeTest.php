<?php

namespace Tests\Unit;

use App\Support\ClubQrCode;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class ClubQrCodeTest extends TestCase
{
    #[TestWith(['000012345678'])]
    #[TestWith(['EVENT-AB12_34'])]
    #[TestWith(['RES:0001'])]
    #[TestWith([0])]
    #[TestWith([12345])]
    public function test_codes_produce_an_svg_image(mixed $value): void
    {
        $this->assertTrue(ClubQrCode::isCode($value));
        $this->assertStringStartsWith('data:image/svg+xml;base64,', ClubQrCode::imageSource($value));
    }

    #[TestWith(['https://club.test/qr image.png', 'https://club.test/qr%20image.png'])]
    #[TestWith(['data:image/png;base64,aGVsbG8=', 'data:image/png;base64,aGVsbG8='])]
    public function test_image_sources_are_kept_instead_of_generating_a_qr_of_the_url(string $value, string $expected): void
    {
        $this->assertFalse(ClubQrCode::isCode($value));
        $this->assertSame($expected, ClubQrCode::imageSource($value));
    }

    #[TestWith([null])]
    #[TestWith([''])]
    #[TestWith([false])]
    #[TestWith([1.5])]
    #[TestWith([[]])]
    #[TestWith(['http://club.test/qr.png'])]
    #[TestWith(['https://'])]
    #[TestWith(['javascript:alert(1)'])]
    #[TestWith(['<html>Error</html>'])]
    #[TestWith(["CODE\nNEXT"])]
    public function test_invalid_values_are_not_rendered_as_codes_or_images(mixed $value): void
    {
        $this->assertFalse(ClubQrCode::isCode($value));
        $this->assertNull(ClubQrCode::imageSource($value));
    }

    public function test_codes_that_exceed_the_supported_length_are_rejected(): void
    {
        $this->assertNull(ClubQrCode::imageSource(str_repeat('A', 1025)));
    }
}
