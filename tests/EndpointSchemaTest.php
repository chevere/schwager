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

use Chevere\Http\Methods\DeleteMethod;
use Chevere\Http\Methods\GetMethod;
use Chevere\Http\Methods\PostMethod;
use Chevere\Router\Endpoint;
use Chevere\Schwager\EndpointSchema;
use Chevere\Tests\src\DeleteController;
use Chevere\Tests\src\GetController;
use Chevere\Tests\src\MiddlewareOne;
use Chevere\Tests\src\VoidController;
use PHPUnit\Framework\TestCase;
use function Chevere\Http\responseAttribute;
use function Chevere\Router\headless;

final class EndpointSchemaTest extends TestCase
{
    public function testSchema(): void
    {
        $method = new GetMethod();
        $controllerString = GetController::class;
        $controllerResponse = responseAttribute($controllerString);
        $controllerStatus = $controllerResponse->status();
        $middlewareResponse = responseAttribute(MiddlewareOne::class);
        $middlewareStatus = $middlewareResponse->status();
        $bind = headless($controllerString, middleware: MiddlewareOne::class);
        $endpoint = new Endpoint($method, $bind);
        $schema = new EndpointSchema($endpoint);
        $date = $controllerString::acceptQuery()->parameters()->get('date')->schema();
        $time = $controllerString::acceptQuery()->parameters()->get('time')->schema();
        $responses = [];
        $responses[$middlewareStatus->code(0)][] = [
            'context' => 'MiddlewareOne',
            'headers' => [],
        ];
        $responses[$controllerStatus->code(0)][] = [
            'context' => 'GetController',
            'headers' => [
                'foo: bar',
                'esta: wea',
            ],
            'body' => $controllerString::reflection()->return()->schema(),
        ];
        $responses[403][] = [
            'context' => 'GetController',
        ];
        ksort($responses);
        $this->assertSame([
            'description' => $endpoint->description(),
            'request' => [
                'headers' => [],
                'query' => [
                    'date' => [
                        'required' => true,
                    ] + $date,
                    'time' => [
                        'required' => false,
                    ] + $time,
                ],
                'body' => $controllerString::acceptBody()->schema(),
                'files' => $controllerString::acceptFiles()->schema(),
            ],
            'responses' => $responses,
        ], $schema->toArray());
    }

    public function testNoContentOmitsHeadersAndBody(): void
    {
        $bind = headless(DeleteController::class);
        $endpoint = new Endpoint(new DeleteMethod(), $bind);
        $schema = new EndpointSchema($endpoint);
        $this->assertSame([
            204 => [
                [
                    'context' => 'DeleteController',
                ],
            ],
            404 => [
                [
                    'context' => 'DeleteController',
                ],
            ],
        ], $schema->toArray()['responses']);
    }

    public function testVoidReturnOmitsBody(): void
    {
        $bind = headless(VoidController::class);
        $endpoint = new Endpoint(new PostMethod(), $bind);
        $schema = new EndpointSchema($endpoint);
        $this->assertSame([
            202 => [
                [
                    'context' => 'VoidController',
                    'headers' => [
                        'foo: bar',
                    ],
                ],
            ],
        ], $schema->toArray()['responses']);
    }
}
