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

namespace Chevere\Schwager;

use Chevere\Schwager\Interfaces\SchemaInterface;
use InvalidArgumentException;

/**
 * Describes an OpenAPI Security Scheme object.
 * @see https://learn.openapis.org/specification/security.html
 */
final class SecuritySchemeSchema implements SchemaInterface
{
    public const TYPES = ['apiKey', 'http', 'mutualTLS', 'oauth2', 'openIdConnect'];

    public const IN = ['header', 'query', 'cookie'];

    /**
     * @param array<string, mixed> $flows
     */
    public function __construct(
        public readonly string $type,
        public readonly string $description = '',
        public readonly string $name = '',
        public readonly string $in = '',
        public readonly string $scheme = '',
        public readonly string $bearerFormat = '',
        public readonly array $flows = [],
        public readonly string $openIdConnectUrl = '',
    ) {
        if (! in_array($type, self::TYPES, true)) {
            throw new InvalidArgumentException(
                sprintf('Invalid security scheme type `%s`, expecting one of: %s', $type, implode(', ', self::TYPES))
            );
        }
        match ($type) {
            'apiKey' => $this->assertApiKey(),
            'http' => $this->assertRequired('scheme', $scheme),
            'oauth2' => $this->assertRequired('flows', $flows),
            'openIdConnect' => $this->assertRequired('openIdConnectUrl', $openIdConnectUrl),
            default => null,
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter(
            [
                'type' => $this->type,
                'description' => $this->description,
                'name' => $this->name,
                'in' => $this->in,
                'scheme' => $this->scheme,
                'bearerFormat' => $this->bearerFormat,
                'flows' => $this->flows,
                'openIdConnectUrl' => $this->openIdConnectUrl,
            ],
            fn ($value): bool => $value !== '' && $value !== []
        );
    }

    private function assertApiKey(): void
    {
        $this->assertRequired('name', $this->name);
        if (! in_array($this->in, self::IN, true)) {
            throw new InvalidArgumentException(
                sprintf('Invalid security scheme in `%s`, expecting one of: %s', $this->in, implode(', ', self::IN))
            );
        }
    }

    /**
     * @param string|array<string, mixed> $value
     */
    private function assertRequired(string $field, string|array $value): void
    {
        if ($value === '' || $value === []) {
            throw new InvalidArgumentException(
                sprintf('Security scheme type `%s` requires `%s`', $this->type, $field)
            );
        }
    }
}
