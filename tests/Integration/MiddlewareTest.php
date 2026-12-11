<?php

namespace YasserElgammal\PureText\Tests\Integration;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Symfony\Component\HttpFoundation\Response;
use YasserElgammal\PureText\Contracts\TextFilterInterface;
use YasserElgammal\PureText\Middleware\PureTextMiddleware;
use YasserElgammal\PureText\Tests\TestCase;

class MiddlewareTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('badwords.words', ['bad']);
        Config::set('badwords.replacement', '***');
        app(TextFilterInterface::class)->resetPattern();
    }

    public function test_it_filters_every_string_in_a_nested_payload_by_default(): void
    {
        $request = Request::create('/posts', 'POST', [
            'title' => 'A bad title',
            'meta' => [
                'description' => 'A bad description',
                'published' => true,
            ],
            'tags' => ['good', 'bad'],
        ]);

        $this->handle($request);

        $this->assertSame('A *** title', $request->input('title'));
        $this->assertSame('A *** description', $request->input('meta.description'));
        $this->assertSame(['good', '***'], $request->input('tags'));
        $this->assertTrue($request->boolean('meta.published'));
    }

    public function test_it_filters_only_the_requested_dot_notated_fields(): void
    {
        $request = Request::create('/posts', 'POST', [
            'title' => 'A bad title',
            'author' => ['bio' => 'A bad bio', 'name' => 'bad'],
        ]);

        $this->handle($request, 'author.bio');

        $this->assertSame('A bad title', $request->input('title'));
        $this->assertSame('A *** bio', $request->input('author.bio'));
        $this->assertSame('bad', $request->input('author.name'));
    }

    public function test_it_filters_wildcard_array_paths(): void
    {
        $request = Request::create('/posts', 'POST', [
            'comments' => [
                ['body' => 'bad comment', 'author' => 'bad'],
                ['body' => 'clean comment', 'author' => 'good'],
            ],
        ]);

        $this->handle($request, 'comments.*.body');

        $this->assertSame('*** comment', $request->input('comments.0.body'));
        $this->assertSame('clean comment', $request->input('comments.1.body'));
        $this->assertSame('bad', $request->input('comments.0.author'));
    }

    public function test_it_ignores_missing_empty_and_non_string_fields(): void
    {
        $request = Request::create('/posts', 'POST', [
            'empty' => '',
            'count' => 10,
            'enabled' => false,
        ]);

        $this->handle($request, 'missing', 'empty', 'count', 'enabled');

        $this->assertSame('', $request->input('empty'));
        $this->assertSame(10, $request->input('count'));
        $this->assertFalse($request->boolean('enabled'));
    }

    private function handle(Request $request, string ...$fields): Response
    {
        $middleware = app(PureTextMiddleware::class);

        return $middleware->handle(
            $request,
            static fn (): Response => new Response('ok'),
            ...$fields,
        );
    }
}
