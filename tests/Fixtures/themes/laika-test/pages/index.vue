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
</php>

<template>
    <main>Laika</main>
</template>
