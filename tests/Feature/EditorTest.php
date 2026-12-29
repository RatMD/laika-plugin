<?php declare(strict_types=1);

namespace RatMD\Laika\Tests\Feature;

use RatMD\Laika\Tests\TestCase;
use RatMD\Laika\Support\SFC;

class EditorTest extends TestCase
{
    /**
     * Round-trip the INI configuration through October's parser and Vue compiler.
     * @return void 
     */
    public function testRoundTripsEditorSections(): void
    {
        $sections = SFC::hydrate(<<<'VUE'
            <october>
            url = "/demo"
            </october>
            <php>
            function onStart(): void {}
            </php>
            <head lang="twig"><meta name="author" content="{{ post.title }}"></head>
            <template><Head><title>Client</title></Head><main>Demo</main></template>
            <script lang="ts" setup>const count = 0</script>
            <style scoped>main { color: red; }</style>
            VUE);

        $result = SFC::hydrate(SFC::compile($sections));
        expect($result['_october']['url'])->toBe('/demo')
            ->and($result['code'])->toContain('onStart')
            ->and($result['_twigHead'])->toContain('{{ post.title }}')
            ->and($result['markup'])->toContain('<Head><title>Client</title></Head>')
            ->and($result['markup'])->toContain('<main>Demo</main>')
            ->and($result['setup'])->toContain('const count')
            ->and($result['style'])->toContain('color: red');
    }

    /** 
     * Reproduce the CMS editor clearing attributes and passing only recognised form fields. 
     * @return void
     */
    public function testEditorRetainsAndUpdatesTwigHead(): void
    {
        foreach ([null, '<meta name="author" content="{{ post.title }}">', ''] as $head) {
            $page = \Cms\Classes\Page::load('laika-test', 'post.vue');
            $document = $page->toArray();
            $existing = $document['_twigHead'];
            self::assertStringContainsString('og:type', $existing);
            if ($head === null) {
                unset($document['_twigHead']);
            } else {
                $document['_twigHead'] = $head;
            }

            request()->merge(['documentData' => $document]);
            $page->attributes = [];
            $page->fill(['fileName' => 'post.vue', 'markup' => '<main>Changed</main>']);
            $page->fireEvent('model.beforeSave');
            $saved = SFC::hydrate($page->getAttribute('content'));
            self::assertSame($head ?? $existing, $saved['_twigHead'] ?? '');
            self::assertSame('<main>Changed</main>', $saved['markup']);
        }
    }

    /** 
     * Keep Laika properties unknown to October while respecting removals in the inspector. 
     * @return void
     */
    public function testEditorMergesComponentSettings(): void
    {
        $page = \Cms\Classes\Page::load('laika-test', 'post.vue');
        $document = $page->toArray();
        $document['components'] = [];
        $document['_october']['collection removed'] = ['fields' => 'slug'];
        request()->merge(['documentData' => $document]);
        $page->attributes = [];
        $page->fill([
            'fileName' => 'post.vue',
            'settings' => ['laika' => ['noCache' => true], 'section post' => ['identifier' => 'id']],
        ]);
        $page->fireEvent('model.beforeSave');
        $ini = SFC::hydrate($page->getAttribute('content'))['_october'];
        self::assertArrayNotHasKey('collection removed', $ini);
        self::assertSame('id', $ini['section post']['identifier']);
        self::assertSame('title,slug', $ini['section post']['fields']);
        self::assertSame('{{ post.title }}', $ini['laika']['property']['og:title']);
    }

    /** 
     * Keep TypeScript definitions, client head markup and style attributes when editing server tags. 
     * @return void
     */
    public function testHeadEditRetainsOtherBlocks(): void
    {
        $source = <<<'VUE'
            <template><Head><title>Client</title></Head></template>
            <script lang="ts">interface Props { name: string }</script>
            <script lang="ts" setup>const count = 0</script>
            <style scoped>main { color: red; }</style>
            VUE;
        $original = SFC::hydrate($source);
        $saved = SFC::compile(['_twigHead' => '<title>Server</title>'] + $original, $source, $original);
        self::assertStringContainsString('<Head><title>Client</title></Head>', $saved);
        self::assertStringContainsString('<title>Server</title>', $saved);
        self::assertStringContainsString('interface Props', $saved);
        self::assertStringContainsString('<style scoped>', $saved);
        self::assertSame(2, substr_count($saved, '<script'));
    }

    /** 
     * Reject broken Twig before October writes the template. 
     * @return void
     */
    public function testInvalidTwigHeadCannotBeSaved(): void
    {
        $page = \Cms\Classes\Page::load('laika-test', 'post.vue');
        request()->merge(['documentData' => ['_twigHead' => '{% if broken %}']]);
        $this->expectException(\ApplicationException::class);
        $page->fireEvent('model.beforeSave');
    }

    /**
     * Switch views without writing a file and verify the exact source at the CMS save boundary.
     * @return void 
     */
    public function testFullVueSource(): void
    {
        $user = new \Backend\Models\User;
        $user->is_superuser = true;
        $this->actingAs($user);
        $this->beforeApplicationDestroyed(\Backend\Classes\AuthManager::forgetInstance(...));
        app()->instance('execution.context', 'backend');
        $extension = new \RatMD\Laika\Classes\EditorExtension;
        $source = <<<'VUE'
            <october>
            url = "/draft"
            title = "Draft"
            [laika]
            noCache = 1
            </october>
            <!-- keep this comment -->
            <php>function onStart(): void {}</php>
            <head lang="twig"><title>{{ this.page.title }}</title></head>
            <template><template v-if="ok">YES</template></template>
            <script lang="ts">export const name = "draft"</script>
            <script setup lang="ts">defineProps<{ ok: boolean }>()</script>
            <style scoped>.a { .b { color: red } }</style>
            <style lang="scss">.b { padding: 1px }</style>
            VUE;
        request()->merge([
            'type' => 'cms-page',
            'direction' => 'sections',
            'documentData' => ['_vueSource' => $source],
        ]);
        $document = $extension->runCommand('onConvertVue', null)['document'];
        self::assertSame('/draft', $document['url']);
        self::assertContains('laika', array_column($document['components'], 'name'));
        self::assertStringContainsString('defineProps', $document['setup']);
        self::assertStringContainsString('v-if', $document['markup']);
        $document['_vueSource'] = $source;
        $document['_vueExact'] = 1;
        request()->merge(['documentData' => $document]);
        $page = \Cms\Classes\Page::load('laika-test', 'post.vue');
        $page->attributes = [];
        $page->fill(['fileName' => 'post.vue', 'markup' => $document['markup'], 'code' => $document['code']]);
        $page->fireEvent('model.beforeSave');
        self::assertSame($source, $page->getAttribute('content'));

        $document['markup'] = '<main>Changed</main>';
        unset($document['_vueExact']);
        request()->merge(['direction' => 'source', 'documentData' => $document]);
        $edited = $extension->runCommand('onConvertVue', null)['source'];
        self::assertStringContainsString('<main>Changed</main>', $edited);
        self::assertStringContainsString('<!-- keep this comment -->', $edited);
        self::assertSame(2, substr_count($edited, '<style'));
        self::assertStringContainsString('export const name', $edited);
    }

    /** 
     * Source mode cannot smuggle a PHP fragment past the normal CMS code field. 
     * @return void
     */
    public function testMismatchedSourceIsRejected(): void
    {
        $this->expectException(\ApplicationException::class);
        SFC::checkedSource('<php>function onStart(): void {}</php><template></template>', '', '');
    }

    /** 
     * An incomplete template must remain editable in the source view. 
     * @return void
     */
    public function testIncompleteVueDraftIsRejected(): void
    {
        $this->expectException(\ApplicationException::class);
        SFC::validateSource('<template><template v-if="ok"></template>');
    }

    /** 
     * No npm commands may start from an anonymous request. 
     * @return void
     */
    public function testBuildRequiresSuperuser(): void
    {
        $this->expectException(\ApplicationException::class);
        (new \RatMD\Laika\Classes\EditorExtension)->runCommand('onBuildStatus', null);
    }
}
