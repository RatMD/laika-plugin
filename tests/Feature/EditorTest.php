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
            <template><main>Demo</main></template>
            <script lang="ts" setup>const count = 0</script>
            <style scoped>main { color: red; }</style>
            VUE);

        $result = SFC::hydrate(SFC::compile($sections));
        expect($result['_october']['url'])->toBe('/demo')
            ->and($result['code'])->toContain('onStart')
            ->and($result['markup'])->toContain('<main>Demo</main>')
            ->and($result['setup'])->toContain('const count')
            ->and($result['style'])->toContain('color: red');
    }
}
