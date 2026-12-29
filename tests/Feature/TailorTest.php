<?php declare(strict_types=1);

namespace RatMD\Laika\Tests\Feature;

use Backend\Models\User;
use PHPUnit\Framework\Attributes\Group;
use RatMD\Laika\Tests\TestCase;
use Tailor\Models\EntryRecord;

#[Group('tailor')]
final class TailorTest extends TestCase
{
    /**
     * Create a record on the transactional fixture connection.
     * @param string $slug 
     * @param array $attributes 
     * @param string $section 
     * @return EntryRecord 
     */
    private function entry(string $slug, array $attributes = [], string $section = 'Post'): EntryRecord
    {
        $entry = EntryRecord::inSection('LaikaTest\\'.$section);
        $entry->title = ucfirst($slug);
        $entry->slug = $slug;
        $entry->is_enabled = true;
        $entry->published_at = now()->subDay();
        $entry->internal_note = 'Confidential';
        foreach ($attributes as $key => $value) {
            $entry->{$key} = $value;
        }
        $entry->save();

        return $entry;
    }

    /** 
     * Head expressions work on direct visits and head-only navigation. 
     * @return void 
     */
    public function testServerHead(): void
    {
        $this->withoutExceptionHandling();
        $this->entry('venus', ['title' => 'Venus & "Earth"']);
        $response = $this->laika('/blog/venus', ['page.title', 'page.head']);
        $response->assertOk()->assertJsonMissingPath('components')
            ->assertJsonPath('page.title', 'Venus & "Earth" | Journal');
        $head = $response->json('page.head');
        foreach (['title', 'description', 'author', 'og:title', 'test'] as $key) {
            self::assertStringContainsString('Venus &amp; &quot;Earth&quot;', $head[$key]);
        }
        self::assertStringContainsString('article', $head['og:type']);
        self::assertStringContainsString('/cover.jpg', $head['cover']);
        self::assertStringContainsString('/preview.jpg', $head['preview']);
        self::assertStringContainsString('application/ld+json', implode('', $head));
        self::assertStringContainsString('href="/blog/venus"', implode('', $head));
        $this->get('/blog/venus')->assertOk()->assertSee('<title>Venus &amp; &quot;Earth&quot; | Journal</title>', false)
            ->assertSee('data-laika-id="og:type"', false);
    }

    /** 
     * A head-only request resolves its record without adding it to the response. 
     * @return void 
     */
    public function testHeadOnly(): void
    {
        $this->entry('venus');
        $this->laika('/blog/venus', ['page.head'])->assertOk()
            ->assertJsonMissingPath('page.title')->assertJsonMissingPath('components')
            ->assertJsonPath('page.head.description', fn (string $tag): bool => str_contains($tag, 'Story about Venus'));
    }

    /** 
     * Page one remains valid even when there are no results. 
     * @return void 
     */
    public function testStrictPagination(): void
    {
        $this->laika('/blog', ['components.blog'])->assertOk();
        $this->laika('/blog?page=2', ['page.title'])->assertNotFound();
        $this->get('/blog?page=99')->assertNotFound();
    }

    /**
     * Bind pagination from a tab and restrict both sides of the relation.
     * @return void 
     * @return void 
     */
    public function testProjectsPaginatedRecordsAndRelations(): void
    {
        $this->withoutExceptionHandling();
        $category = $this->entry('space', section: 'Category');
        foreach (['earth', 'mars', 'moon'] as $slug) {
            $this->entry($slug, ['category' => $category]);
        }

        $response = $this->laika('/blog', ['components.blog.props.posts']);
        $response->assertOk()->assertJsonCount(2, 'components.blog.props.posts.data')
            ->assertJsonPath('components.blog.props.posts.total', 3)
            ->assertDontSee('Confidential');
        foreach ($response->json('components.blog.props.posts.data') as $post) {
            self::assertSame(['title' => 'Space'], $post['category']);
        }
    }

    /**
     * A required record must exist even when the requested payload excludes the component.
     * @return void 
     */
    public function testMissingRequiredRecordReturns404(): void
    {
        $this->laika('/blog/missing', ['page.title'])->assertNotFound();
    }

    /**
     * A page-only patch must not hydrate the blog collection.
     * @return void 
     */
    public function testSkipsUnrequestedCollection(): void
    {
        $entry = $this->entry('earth');
        $connection = $entry->getConnection();
        $connection->enableQueryLog();
        $this->laika('/blog', ['page.title'])->assertOk()->assertJsonMissingPath('components.blog');
        self::assertStringNotContainsString($entry->getTable(), implode(' ', array_column($connection->getQueryLog(), 'query')));
    }

    /**
     * Guests cannot preview unpublished entries even if both switches are enabled.
     * @return void 
     */
    public function testGuestsOnlySeePublishedEntries(): void
    {
        $this->entry('earth');
        $this->entry('hidden', ['is_enabled' => false]);
        $this->entry('future', ['published_at' => now()->addDay()]);

        $this->laika('/blog')->assertOk()->assertJsonPath('components.blog.props.posts.total', 1)
            ->assertJsonPath('components.blog.props.posts.data.0.slug', 'earth');
    }

    /**
     * Publisher previews include scheduled and hidden posts and must stay private.
     * @return void 
     */
    public function testPublisherPreviewIsPrivate(): void
    {
        $this->entry('hidden', ['is_enabled' => false]);
        $this->entry('future', ['published_at' => now()->addDay()]);
        $user = new User;
        $user->is_superuser = true;
        $this->actingAs($user);

        $response = $this->laika('/blog')->assertOk()->assertJsonPath('components.blog.props.posts.total', 2);
        self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
        self::assertTrue($response->headers->hasCacheControlDirective('private'));
    }
}
