<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Test\Unit\Model\InternetDocument;

use PHPUnit\Framework\TestCase;
use Yu\NovaPoshta\Model\InternetDocument\PhoneNormalizer;

class PhoneNormalizerTest extends TestCase
{
    /**
     * @dataProvider phoneProvider
     */
    public function testPhoneBecomesInternational(string $typed, string $expected): void
    {
        $this->assertSame($expected, (new PhoneNormalizer())->normalize($typed));
    }

    public static function phoneProvider(): array
    {
        return [
            'local' => ['0501234567', '380501234567'],
            'formatted' => ['+38 (050) 123-45-67', '380501234567'],
            'spaced' => ['38 050 123 45 67', '380501234567'],
            'without zero' => ['501234567', '380501234567'],
            'international' => ['380501234567', '380501234567'],
            'other digits' => ['tel: 12-34', '1234'],
        ];
    }
}
