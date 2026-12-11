<?php

namespace YasserElgammal\PureText\Tests\Integration;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use YasserElgammal\PureText\Contracts\TextFilterInterface;
use YasserElgammal\PureText\Events\TextFiltered;
use YasserElgammal\PureText\Tests\TestCase;
use YasserElgammal\PureText\Traits\PureTextFilterable;

class FilterableTraitTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('filterable_posts', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('title');
            $table->text('content');
            $table->string('unfiltered');
        });

        Config::set('badwords.words', ['bad']);
        Config::set('badwords.replacement', '***');
        app(TextFilterInterface::class)->resetPattern();
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('filterable_posts');

        parent::tearDown();
    }

    public function test_it_filters_configured_model_attributes_and_dispatches_events(): void
    {
        Event::fake([TextFiltered::class]);

        $post = new FilterablePost([
            'title' => 'A bad title',
            'content' => 'bad content',
            'unfiltered' => 'bad value',
        ]);
        $post->save();

        $this->assertSame('A *** title', $post->title);
        $this->assertSame('*** content', $post->content);
        $this->assertSame('bad value', $post->unfiltered);
        $this->assertDatabaseHas('filterable_posts', [
            'title' => 'A *** title',
            'content' => '*** content',
            'unfiltered' => 'bad value',
        ]);

        Event::assertDispatchedTimes(TextFiltered::class, 2);
        Event::assertDispatched(
            TextFiltered::class,
            fn (TextFiltered $event): bool => $event->originalText === null
                && $event->filteredText === 'A *** title'
                && $event->model === $post
                && $event->attribute === 'title',
        );
    }

    public function test_original_text_can_be_included_in_events_explicitly(): void
    {
        Config::set('badwords.privacy.include_original_in_events', true);
        Event::fake([TextFiltered::class]);

        FilterablePost::create(['title' => 'bad', 'content' => 'clean', 'unfiltered' => 'clean']);

        Event::assertDispatched(TextFiltered::class, fn (TextFiltered $event): bool => $event->originalText === 'bad');
    }

    public function test_it_does_not_dispatch_an_event_when_text_is_unchanged(): void
    {
        Event::fake([TextFiltered::class]);

        FilterablePost::create([
            'title' => 'A clean title',
            'content' => 'clean content',
            'unfiltered' => 'clean value',
        ]);

        Event::assertNotDispatched(TextFiltered::class);
    }
}

class FilterablePost extends Model
{
    use PureTextFilterable;

    protected $table = 'filterable_posts';

    protected $guarded = [];

    protected $filterable = ['title', 'content'];

    public $timestamps = false;
}
