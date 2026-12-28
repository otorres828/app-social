<?php

namespace Tests\Unit;

use App\Support\ClubMedia;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class ClubMediaTest extends TestCase
{
    #[TestWith(['https://club.test/partners/qr image.png', 'https://club.test/partners/qr%20image.png'])]
    #[TestWith(['https://club.test/partners/qr%20image.png', 'https://club.test/partners/qr%20image.png'])]
    #[TestWith(['https://club.test/qr.png', 'https://club.test/qr.png'])]
    #[TestWith(['data:image/svg+xml;base64,PHN2Zy8+', 'data:image/svg+xml;base64,PHN2Zy8+'])]
    public function test_media_urls_encode_spaces_without_changing_existing_encoding(string $value, string $expected): void
    {
        $this->assertSame($expected, ClubMedia::url($value));
    }

    #[TestWith([null])]
    #[TestWith([123])]
    #[TestWith(['http://club.test/qr.png'])]
    #[TestWith(['javascript:alert(1)'])]
    #[TestWith(['data:text/html;base64,PHNjcmlwdD4='])]
    #[TestWith(["https://club.test/qr.png\r\nInjected: true"])]
    public function test_invalid_or_unsafe_media_urls_are_rejected(mixed $value): void
    {
        $this->assertNull(ClubMedia::url($value));
    }
}
