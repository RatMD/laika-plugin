<?php declare(strict_types=1);

use RatMD\Laika\Support\SFC;

it('separates server code without changing nested templates', function (): void {
    $template = '<template><template v-if="ok">Ready</template></template>';
    expect(SFC::extractTag('<php>return 1;</php>'.$template, 'php'))->toBe(['return 1;', $template])
        ->and(SFC::extractTag($template, 'php'))->toBe([null, $template]);
});
