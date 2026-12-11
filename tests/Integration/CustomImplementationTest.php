<?php

namespace YasserElgammal\PureText\Tests\Integration;

use YasserElgammal\PureText\Contracts\TextFilterInterface;
use YasserElgammal\PureText\Facades\PureText;
use YasserElgammal\PureText\Tests\TestCase;

class CustomImplementationTest extends TestCase
{
    public function test_the_contract_can_be_replaced_by_an_application_implementation(): void
    {
        $implementation = new class implements TextFilterInterface
        {
            /** @var array<int, string> */
            private array $allowed = [];

            public function filter(string $text): string
            {
                return 'custom:'.$text;
            }

            public function containsBadWords(string $text): bool
            {
                return $text === 'blocked';
            }

            public function getBadWords(string $text): array
            {
                return $this->containsBadWords($text) ? [$text] : [];
            }

            public function withWhitelist(array $words): self
            {
                $clone = clone $this;
                $clone->allowed = $words;

                return $clone;
            }

            public function whitelist(array $words): self
            {
                return $this->withWhitelist($words);
            }
        };

        app()->instance(TextFilterInterface::class, $implementation);
        PureText::clearResolvedInstance(TextFilterInterface::class);

        $this->assertSame($implementation, app(TextFilterInterface::class));
        $this->assertSame('custom:value', PureText::filter('value'));
        $this->assertSame('custom:value', pure_text('value'));
        $this->assertTrue(PureText::containsBadWords('blocked'));
    }
}
