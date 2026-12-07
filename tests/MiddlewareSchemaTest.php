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

use Chevere\Http\MiddlewareName;
use Chevere\Schwager\MiddlewareSchema;
use Chevere\Tests\src\MiddlewareEnum;
use Chevere\Tests\src\MiddlewareOne;
use Chevere\Tests\src\MiddlewareSensitive;
use Chevere\Tests\src\Role;
use PHPUnit\Framework\TestCase;

final class MiddlewareSchemaTest extends TestCase
{
    public function testConstruct(): void
    {
        $name = new MiddlewareName(MiddlewareOne::class);
        $schema = new MiddlewareSchema($name);
        $this->assertSame([
            'request' => [
                'headers' => [],
            ],
            'responses' => [
                401 => [
                    [
                        'context' => 'MiddlewareOne',
                        'headers' => [],
                    ],
                ],
            ],
        ], $schema->toArray());
    }

    public function testEnumArgument(): void
    {
        $name = new MiddlewareName(
            MiddlewareEnum::class,
            Role::Admin,
            Role::Manager,
        );
        $schema = new MiddlewareSchema($name);
        $this->assertSame(
            'MiddlewareEnum 0:Role::Admin, 1:Role::Manager',
            $schema->responses()[403][0]['context']
        );
    }

    public function testSensitiveParameterRedacted(): void
    {
        $name = new MiddlewareName(
            MiddlewareSensitive::class,
            secret: 'top-secret',
            realm: 'tenants',
        );
        $schema = new MiddlewareSchema($name);
        $this->assertSame([
            403 => [
                [
                    'context' => 'MiddlewareSensitive secret:'
                        . MiddlewareSchema::REDACTED
                        . ', realm:tenants',
                    'headers' => [],
                ],
            ],
        ], $schema->responses());
        $this->assertStringNotContainsString(
            'top-secret',
            json_encode($schema->toArray(), JSON_THROW_ON_ERROR)
        );
    }
}
