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
     * Bind pagination from a tab and restrict both sides of the relation.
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
