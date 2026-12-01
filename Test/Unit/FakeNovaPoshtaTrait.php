<?php

declare(strict_types=1);

namespace Yu\NovaPoshta\Test\Unit;

use PHPUnit\Framework\MockObject\MockObject;
use Yu\NovaPoshta\Model\Api\NovaPoshtaProvider;
use Yu\NovaPoshtaApi\NovaPoshta;
use Yu\NovaPoshtaApi\Transport\FakeTransport;

/**
 * A real library client over recorded answers: requests and response parsing are both tested.
 */
trait FakeNovaPoshtaTrait
{
    private function givenNovaPoshta(FakeTransport $transport): NovaPoshtaProvider&MockObject
    {
        $novaPoshta = NovaPoshta::create('test-key', $transport, null, []);
        $provider = $this->createMock(NovaPoshtaProvider::class);
        $provider->method('forStore')->willReturn($novaPoshta);
        $provider->method('forApiKey')->willReturn($novaPoshta);

        return $provider;
    }
}
