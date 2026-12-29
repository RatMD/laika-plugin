<october>
url = "/blog/:slug"
title = "{{ post.title }} | Journal"
meta_title = "{{ post.title }}"
meta_description = "Story about {{ post.title }}"

[laika]
meta[author] = "{{ post.title }}"
property[og:title] = "{{ post.title }}"

[section post]
handle = "LaikaTest\Post"
identifier = slug
required = 1
fields = "title,slug"
</october>

<head lang="twig">
    {% if theme.limit %}
        <meta property="og:type" content="article">
        <meta name="test" content="{{ post.title }}">
        <meta head-key="cover" property="og:image" content="/cover.jpg">
        <meta head-key="preview" property="og:image" content="/preview.jpg">
        <script type="application/ld+json">{{ {headline: post.title}|json_encode|raw }}</script>
        <link rel="canonical" href="/blog/{{ post.slug }}">
    {% endif %}
</head>

<template>
    <main>Post</main>
</template>
