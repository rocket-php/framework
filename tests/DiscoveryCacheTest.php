<?php

declare(strict_types=1);

namespace Rocket\Tests;

use PHPUnit\Framework\TestCase;
use Rocket\Console\Console;
use Rocket\Foundation\Application;
use Rocket\Foundation\Discovery;
use Rocket\Http\Request;

final class DiscoveryCacheTest extends TestCase
{
    private const string APP = __DIR__ . '/Fixtures/App';

    private string $cache;

    protected function setUp(): void
    {
        $this->cache = sys_get_temp_dir() . '/rocket-' . bin2hex(random_bytes(6)) . '.php';
    }

    protected function tearDown(): void
    {
        putenv('ROCKET_NO_CACHE');

        if (is_file($this->cache)) {
            unlink($this->cache);
        }
    }

    public function testCompiledCacheDescribesTheSameApplication(): void
    {
        $scanned = new Application()->discover(self::APP, $this->cache);
        self::assertFileDoesNotExist($this->cache);
        self::assertSame([$this->cache], $scanned->compile());

        $cached = new Application()->discover('/does/not/exist', $this->cache);

        self::assertEquals($scanned->router->routes(), $cached->router->routes());
        self::assertSame(200, $cached->handle(Request::create('GET', '/probe/color/red'))->status);
    }

    public function testServicesAndLifetimesSurviveTheCache(): void
    {
        $manifest = Discovery::scan(__DIR__ . '/../examples/todo/src');
        Discovery::write($this->cache, $manifest);

        self::assertEquals($manifest, Discovery::read($this->cache));
    }

    public function testCacheCanBeIgnored(): void
    {
        file_put_contents($this->cache, "<?php return ['version' => 1, 'services' => [], 'routes' => []];");
        putenv('ROCKET_NO_CACHE=1');

        self::assertNotEmpty(new Application()->discover(self::APP, $this->cache)->router->routes());
    }

    public function testUnknownCacheVersionIsIgnored(): void
    {
        file_put_contents($this->cache, "<?php return ['version' => 0];");

        self::assertNull(Discovery::read($this->cache));
    }

    public function testConsoleCommands(): void
    {
        $bootstrap = $this->cache;
        $app = var_export(self::APP, true);
        file_put_contents($bootstrap, "<?php return new Rocket\\Foundation\\Application()->discover({$app});");

        ob_start();
        $codes = [
            new Console()->run(['routes', $bootstrap]),
            new Console()->run(['cache', $bootstrap]),
            new Console()->run(['routes', '/missing.php']),
            new Console()->run([]),
        ];
        $output = (string) ob_get_clean();

        self::assertSame([0, 0, 1, 1], $codes);
        self::assertStringContainsString('/probe/me', $output);
        self::assertStringContainsString('[auth profile.read]', $output);
        self::assertStringNotContainsString('[auth ]', $output);
        self::assertStringContainsString('Nothing to cache', $output);
        self::assertStringContainsString('Usage:', $output);
    }
}
