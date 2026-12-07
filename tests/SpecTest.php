<?php

/*
 * This file is part of Chevere.
 *
 * (c) Rodolfo Berrios <rodolfo@chevere.org>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Chevere\Tests;

use Chevere\Http\Methods\GetMethod;
use Chevere\Router\Endpoint;
use Chevere\Schwager\DocumentSchema;
use Chevere\Schwager\SecuritySchemeSchema;
use Chevere\Schwager\ServerSchema;
use Chevere\Schwager\Spec;
use Chevere\Tests\src\GetController;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use function Chevere\Router\headless;
use function Chevere\Router\route;
use function Chevere\Router\router;
use function Chevere\Router\routes;

final class SpecTest extends TestCase
{
    public function testBuild(): void
    {
        $get = new GetMethod();
        $route = route('/user/{id}/{name}')
            ->withEndpoint(
                new Endpoint(
                    $get,
                    headless(GetController::class)
                )
            );
        $routeAlt = route('/customer/{id}/{name}')
            ->withEndpoint(
                new Endpoint(
                    $get,
                    headless(GetController::class)
                )
            );
        $router = router(routes($route, $routeAlt));
        $document = new DocumentSchema();
        $testServer = new ServerSchema('testServerUrl', 'test');
        $productionServer = new ServerSchema('productionServerUrl', 'test');
        $spec = new Spec($router, $document, $testServer, $productionServer);
        $this->assertSame($document, $spec->document());
        $this->assertSame([$testServer, $productionServer], $spec->servers());
        $array = $spec->toArray();
        $this->assertSame([
            $testServer->toArray(),
            $productionServer->toArray(),
        ], $array['servers']);
        $this->assertSame(
            ['/customer/{id}/{name}', '/user/{id}/{name}'],
            array_keys($array['paths'])
        );
    }

    public function testWithSecurityScheme(): void
    {
        $route = route('/user/{id}/{name}')
            ->withEndpoint(
                new Endpoint(
                    new GetMethod(),
                    headless(GetController::class)
                )
            );
        $spec = new Spec(
            router(routes($route)),
            new DocumentSchema(),
            new ServerSchema('testServerUrl', 'test'),
        );
        $this->assertSame([], $spec->securitySchemes());
        $this->assertArrayNotHasKey('securitySchemes', $spec->toArray());
        $apiKey = new SecuritySchemeSchema(type: 'apiKey', name: 'X-API-Key', in: 'header');
        $with = $spec->withSecurityScheme('apiKey', $apiKey);
        $this->assertNotSame($spec, $with);
        $this->assertSame([], $spec->securitySchemes());
        $this->assertSame([
            'apiKey' => $apiKey,
        ], $with->securitySchemes());
        $array = $with->toArray();
        $this->assertSame([
            'apiKey' => $apiKey->toArray(),
        ], $array['securitySchemes']);
        $this->assertSame(
            ['api', 'name', 'version', 'servers', 'securitySchemes', 'paths'],
            array_keys($array)
        );
    }

    public function testWithSecuritySchemeEmptyId(): void
    {
        $route = route('/user/{id}/{name}')
            ->withEndpoint(
                new Endpoint(
                    new GetMethod(),
                    headless(GetController::class)
                )
            );
        $spec = new Spec(router(routes($route)), new DocumentSchema());
        $this->expectException(InvalidArgumentException::class);
        $spec->withSecurityScheme('', new SecuritySchemeSchema('mutualTLS'));
    }
}
