<?php declare(strict_types=1);

use RatMD\Laika\Services\Context;

it('selects only the requested branch', function (array $paths, ?array $expected): void {
    expect(Context::selection('user', $paths))->toBe($expected);
})->with([
    'nested keys' => [['user.name', 'user.email'], ['name', 'email']],
    'whole branch' => [['user.name', 'user'], null],
    'similar prefix' => [['username'], []],
    'empty selection' => [[], []],
]);

it('groups complete branches and ignores invalid paths', function (): void {
    expect(Context::groupPaths(['post.title', 'post', 'post.id', 'foo..bar', 'a b']))
        ->toBe(['post' => null]);
});
