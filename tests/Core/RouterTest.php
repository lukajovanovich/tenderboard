<?php

declare(strict_types=1);

namespace Tests\Core;

use App\Core\HttpException;
use App\Core\Router;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    private Router $router;

    protected function setUp(): void
    {
        $this->router = new Router();
    }

    public function testMatchesStaticRoute(): void
    {
        $this->router->get('/', fn () => 'home');

        self::assertSame('home', $this->router->dispatch('GET', '/'));
    }

    public function testPassesPathParameterAsNamedArgument(): void
    {
        $this->router->get('/tenders/{id}', fn (int $id) => "tender {$id}");

        self::assertSame('tender 42', $this->router->dispatch('GET', '/tenders/42'));
    }

    public function testConvertsNumericParametersToInt(): void
    {
        $this->router->get('/tenders/{id}', fn () => null);

        [, $params] = $this->router->match('GET', '/tenders/7');

        self::assertSame(['id' => 7], $params);
    }

    public function testKeepsNonNumericParametersAsStrings(): void
    {
        $this->router->get('/categories/{slug}', fn () => null);

        [, $params] = $this->router->match('GET', '/categories/it-softver');

        self::assertSame(['slug' => 'it-softver'], $params);
    }

    public function testSupportsMultipleParameters(): void
    {
        $this->router->get('/companies/{company}/tenders/{tender}', fn (int $company, int $tender) => "{$company}-{$tender}");

        self::assertSame('3-15', $this->router->dispatch('GET', '/companies/3/tenders/15'));
    }

    public function testParameterConstraintRejectsNonMatchingValue(): void
    {
        $this->router->get('/tenders/{id:\d+}', fn () => 'show');

        $this->expectNotFound();
        $this->router->match('GET', '/tenders/abc');
    }

    public function testStaticRouteIsNotShadowedByConstrainedParameterRoute(): void
    {
        // /tenders/create must not be treated as /tenders/{id}
        $this->router->get('/tenders/{id:\d+}', fn (int $id) => 'show');
        $this->router->get('/tenders/create', fn () => 'create');

        self::assertSame('create', $this->router->dispatch('GET', '/tenders/create'));
        self::assertSame('show', $this->router->dispatch('GET', '/tenders/5'));
    }

    public function testFirstRegisteredMatchingRouteWins(): void
    {
        $this->router->get('/tenders/{id}', fn (string $id) => 'first');
        $this->router->get('/tenders/{slug}', fn (string $slug) => 'second');

        self::assertSame('first', $this->router->dispatch('GET', '/tenders/x'));
    }

    #[DataProvider('equivalentPaths')]
    public function testIgnoresTrailingSlash(string $path): void
    {
        $this->router->get('/dashboard', fn () => 'ok');

        self::assertSame('ok', $this->router->dispatch('GET', $path));
    }

    public static function equivalentPaths(): array
    {
        return [
            'without slash' => ['/dashboard'],
            'with slash'    => ['/dashboard/'],
        ];
    }

    public function testDecodesUrlEncodedParameters(): void
    {
        $this->router->get('/cities/{name}', fn (string $name) => $name);

        self::assertSame('Novi Sad', $this->router->dispatch('GET', '/cities/Novi%20Sad'));
    }

    public function testLiteralDotIsNotTreatedAsRegexWildcard(): void
    {
        $this->router->get('/robots.txt', fn () => 'robots');

        $this->expectNotFound();
        $this->router->match('GET', '/robotsXtxt');
    }

    public function testParameterDoesNotMatchAcrossSlashes(): void
    {
        $this->router->get('/tenders/{id}', fn () => null);

        $this->expectNotFound();
        $this->router->match('GET', '/tenders/5/extra');
    }

    public function testUnknownPathThrows404(): void
    {
        $this->router->get('/', fn () => null);

        $this->expectNotFound();
        $this->router->match('GET', '/does-not-exist');
    }

    public function testWrongMethodThrows405WithAllowedMethods(): void
    {
        $this->router->post('/tenders/{id}/delete', fn () => null);

        try {
            $this->router->match('GET', '/tenders/1/delete');
            self::fail('Expected HttpException');
        } catch (HttpException $e) {
            self::assertSame(405, $e->status);
            self::assertSame(['POST'], $e->allowedMethods);
        }
    }

    public function testSamePathCanHaveDifferentHandlersPerMethod(): void
    {
        $this->router->get('/login', fn () => 'form');
        $this->router->post('/login', fn () => 'submit');

        self::assertSame('form', $this->router->dispatch('GET', '/login'));
        self::assertSame('submit', $this->router->dispatch('POST', '/login'));
    }

    public function testMethodIsCaseInsensitive(): void
    {
        $this->router->get('/', fn () => 'ok');

        self::assertSame('ok', $this->router->dispatch('get', '/'));
    }

    public function testInstantiatesControllerForClassMethodHandler(): void
    {
        $this->router->get('/fake/{id}', [FakeController::class, 'show']);

        self::assertSame('fake 9', $this->router->dispatch('GET', '/fake/9'));
    }

    private function expectNotFound(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(404);
    }
}

/** Minimal controller used only by the test above. */
final class FakeController
{
    public function show(int $id): string
    {
        return "fake {$id}";
    }
}
