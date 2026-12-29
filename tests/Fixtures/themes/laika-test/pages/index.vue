<october>
url = "/"
title = "Fixture"
</october>

<php>
/** Publish a new prop only after the AJAX handler runs. */
function onTest(): void
{
    $this['result'] = (int) input('value') * 2;
}

/** Issue a flash message with a requested partial. */
function onFeedback(): void
{
    Flash::success('Saved');
}
</php>

<template>
    <main>Laika</main>
</template>
