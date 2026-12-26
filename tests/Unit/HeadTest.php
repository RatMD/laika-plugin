<?php declare(strict_types=1);

use RatMD\Laika\Services\Head;

it('replaces duplicate tags and escapes attribute values', function (): void {
    $head = new Head;
    $head->meta(['name' => 'description', 'content' => 'old']);
    $head->meta(['name' => 'description', 'content' => '"Orbit" & Moon']);

    expect($head->toArray())->toHaveCount(1)
        ->and($head->toArray()['description'])->toContain('&quot;Orbit&quot; &amp; Moon');
});
