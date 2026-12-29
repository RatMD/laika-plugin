<?php declare(strict_types=1);

namespace RatMD\Laika\Support;

use ApplicationException;
use Symfony\Component\Filesystem\Path;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Resolve a theme build exclusively from server-side configuration.
 */
final readonly class ThemeBuild
{
    /**
     * npm Script
     * @var string
     */
    public string $script;

    /**
     * 
     * @var string
     */
    public string $command;

    /**
     * 
     * @var bool
     */
    public bool $hot;

    /**
     * Working Directory
     * @var string
     */
    private string $directory;

    /**
     * npm Executable
     * @var string
     */
    private string $npm;

    /**
     * 
     * @var string
     */
    private string $path;

    /**
     * Build Timeout
     * @var int
     */
    private int $timeout;

    /**
     * Return the reason shown in the editor when builds are unavailable.
     * @return string|null
     */
    public static function disabledReason(): ?string
    {
        if (!app()->environment('local', 'development')) {
            return app()->environment('production') ? 'Disabled on production' : 'Only available in local and development environments';
        }
        return config('ratmd.laika::build.enabled', false) === true ? null : 'Disabled in Laika build configuration';
    }

    /**
     * Validate the selected project, script and toolchain without starting npm.
     * @param string $themePath
     * @throws ApplicationException
     */
    public function __construct(string $themePath)
    {
        if ($reason = self::disabledReason()) {
            throw new ApplicationException($reason);
        }

        $config = config('ratmd.laika::build');
        $directory = $config['directory'] ?: $themePath;
        if (!Path::isAbsolute($directory) || !is_dir($directory)) {
            throw new ApplicationException('Laika needs an absolute path to an existing build directory.');
        }

        $this->directory = $directory;
        $this->hot = is_file($themePath . '/assets/.hot') || is_file($directory . '/assets/.hot');
        $this->script = (string) $config['script'];
        if (!preg_match('/^[a-zA-Z0-9_][a-zA-Z0-9_.:-]*$/D', $this->script)) {
            throw new ApplicationException('Configure a valid npm script name in Laika build settings.');
        }

        $package = $directory . '/package.json';
        $scripts = is_readable($package) ? json_decode((string) file_get_contents($package), true)['scripts'] ?? [] : [];
        $command = $scripts[$this->script] ?? null;
        if (!is_string($command) || trim($command) === '') {
            throw new ApplicationException("The build directory needs a package.json with a {$this->script} script.");
        }

        $this->command = $command;
        $timeout = filter_var($config['timeout'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($timeout === false || !function_exists('proc_open')) {
            throw new ApplicationException('Theme builds require a positive timeout and proc_open enabled.');
        }

        $this->timeout = $timeout;
        $windows = PHP_OS_FAMILY === 'Windows';
        $this->npm = $this->executable($windows ? 'npm.cmd' : 'npm', $config['npm'], $config['node']);
        $node = $this->executable($windows ? 'node.exe' : 'node', $config['node'], $this->npm);

        // Windows npm.cmd can find its sibling node.exe even when run-p.cmd cannot.
        $paths = [dirname($node), dirname($this->npm), getenv('PATH') ?: getenv('Path') ?: ''];
        $this->path = implode(PATH_SEPARATOR, array_unique(array_filter($paths)));
    }

    /**
     * Prefer an explicit executable, then a sibling binary and finally PATH.
     * @param string $name
     * @param string|null $configured
     * @param string|null $sibling
     * @return string
     * @throws ApplicationException
     */
    private function executable(string $name, ?string $configured, ?string $sibling): string
    {
        $path = $configured;
        if (!$path && $sibling && is_file(dirname($sibling) . '/' . $name)) {
            $path = dirname($sibling) . '/' . $name;
        }

        $path = $path ?: (new ExecutableFinder())->find($name);
        $wrapper = $name === 'npm.cmd' && strtolower(pathinfo((string) $path, PATHINFO_EXTENSION)) === 'cmd';
        if (!$path || !Path::isAbsolute($path) || !is_file($path) || !($wrapper || is_executable($path))) {
            throw new ApplicationException("Cannot find {$name}. Configure its absolute path in Laika build settings.");
        }

        return $path;
    }

    /**
     * Create the npm process with a private PATH inherited by its child scripts.
     * @return Process
     */
    public function process(): Process
    {
        return new Process(
            [$this->npm, 'run', $this->script],
            $this->directory,
            ['PATH' => $this->path],
            null,
            $this->timeout
        );
    }
}
