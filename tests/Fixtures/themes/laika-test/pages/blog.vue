<october>
url = "/blog"
title = "Blog"

[collection blog]
handle = "LaikaTest\Post"
as = posts
strictPagination = 1
paginate = "{{ theme.limit }}"
fields = "title,slug"
relations[] = category
relationFields[category] = title
previewScheduled = 1
previewHidden = 1
</october>

<template>
    <main>Blog</main>
</template>
