<?php declare(strict_types=1);

return [

    /*
     |--------------------------------------------------------------------------
     | Theme Builds
     |--------------------------------------------------------------------------
     |
     | Allow backend superusers to build theme assets in local and development
     | environments. Setting this to false disables builds in both environments.
     | All other environments remain blocked regardless of this setting.
     |
     */
    'enabled' => env('LAIKA_BUILD_ENABLED', true),

    /*
     |--------------------------------------------------------------------------
     | Node.js Executable
     |--------------------------------------------------------------------------
     |
     | Set the absolute path to node or node.exe if the web server cannot find
     | it. The build process adds its directory to PATH for npm child scripts.
     |
     */
    'node' => env('LAIKA_BUILD_NODE'),

    /*
     |--------------------------------------------------------------------------
     | npm Executable
     |--------------------------------------------------------------------------
     |
     | Set the absolute path to npm or npm.cmd. By default Laika searches next
     | to the configured Node.js executable and then on the web server's PATH.
     |
     */
    'npm' => env('LAIKA_BUILD_NPM'),

    /*
     |--------------------------------------------------------------------------
     | Working Directory
     |--------------------------------------------------------------------------
     |
     | By default npm runs in the selected theme. An absolute path selects a
     | shared build project for all themes. Its package.json and build tooling
     | must resolve the theme sources and write assets to the intended theme.
     |
     */
    'directory' => env('LAIKA_BUILD_DIRECTORY'),

    /*
     |--------------------------------------------------------------------------
     | npm Script
     |--------------------------------------------------------------------------
     |
     | Name a script in the build project's package.json, such as build or
     | build-only. Laika runs npm run <script> without additional arguments.
     |
     */
    'script' => env('LAIKA_BUILD_SCRIPT', 'build'),

    /*
     |--------------------------------------------------------------------------
     | Build Timeout
     |--------------------------------------------------------------------------
     |
     | Limit the running time of the npm process in seconds. Use a positive
     | integer. The web server may enforce a shorter request timeout.
     |
     */
    'timeout' => env('LAIKA_BUILD_TIMEOUT', 600),

];
