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

use Chevere\Schwager\SecuritySchemeSchema;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class SecuritySchemeSchemaTest extends TestCase
{
    public function testApiKey(): void
    {
        $schema = new SecuritySchemeSchema(
            type: 'apiKey',
            description: 'API key',
            name: 'X-API-Key',
            in: 'header',
        );
        $this->assertSame(
            [
                'type' => 'apiKey',
                'description' => 'API key',
                'name' => 'X-API-Key',
                'in' => 'header',
            ],
            $schema->toArray()
        );
    }

    public function testHttp(): void
    {
        $schema = new SecuritySchemeSchema(
            type: 'http',
            scheme: 'Bearer',
            bearerFormat: 'JWT',
        );
        $this->assertSame([
            'type' => 'http',
            'scheme' => 'Bearer',
            'bearerFormat' => 'JWT',
        ], $schema->toArray());
    }

    public function testMutualTLS(): void
    {
        $schema = new SecuritySchemeSchema('mutualTLS');
        $this->assertSame([
            'type' => 'mutualTLS',
        ], $schema->toArray());
    }

    public function testOAuth2(): void
    {
        $flows = [
            'clientCredentials' => [
                'tokenUrl' => 'https://example.com/token',
                'scopes' => [],
            ],
        ];
        $schema = new SecuritySchemeSchema(type: 'oauth2', flows: $flows);
        $this->assertSame([
            'type' => 'oauth2',
            'flows' => $flows,
        ], $schema->toArray());
    }

    public function testOpenIdConnect(): void
    {
        $url = 'https://example.com/.well-known/openid-configuration';
        $schema = new SecuritySchemeSchema(type: 'openIdConnect', openIdConnectUrl: $url);
        $this->assertSame([
            'type' => 'openIdConnect',
            'openIdConnectUrl' => $url,
        ], $schema->toArray());
    }

    public function testInvalidType(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new SecuritySchemeSchema('basic');
    }

    public function testApiKeyRequiresName(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('`name`');
        new SecuritySchemeSchema(type: 'apiKey', in: 'header');
    }

    public function testApiKeyInvalidIn(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new SecuritySchemeSchema(type: 'apiKey', name: 'X-API-Key', in: 'body');
    }

    public function testHttpRequiresScheme(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('`scheme`');
        new SecuritySchemeSchema('http');
    }

    public function testOAuth2RequiresFlows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('`flows`');
        new SecuritySchemeSchema('oauth2');
    }

    public function testOpenIdConnectRequiresUrl(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('`openIdConnectUrl`');
        new SecuritySchemeSchema('openIdConnect');
    }
}
