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

use Chevere\Http\Interfaces\MiddlewareNameInterface;
use Chevere\Http\Interfaces\RequestInterface;
use Chevere\Http\Interfaces\ResponseInterface;
use Chevere\Schwager\Interfaces\SchemaInterface;
use ReflectionAttribute;
use ReflectionClass;
use SensitiveParameter;
use UnitEnum;
use function Chevere\Http\requestAttribute;
use function Chevere\Http\responseAttribute;
use function Chevere\Parameter\getType as getParameterType;

final class MiddlewareSchema implements SchemaInterface
{
    public const REDACTED = '<redacted>';

    /**
     * @var array<string, mixed>
     */
    private array $array = [];

    /**
     * @var array<string, array<string>>
     */
    private array $request = [];

    /**
     * @var array<int|string, array<int|string, mixed>>
     */
    private array $responses = [];

    public function __construct(MiddlewareNameInterface $middleware)
    {
        $name = $middleware->__toString();
        $context = shortName($name);
        $reflection = new ReflectionClass($name);
        $sensitive = $this->sensitiveParameters($reflection);
        $arguments = [];
        foreach ($middleware->arguments() as $key => $value) {
            $value = match (true) {
                isset($sensitive[$key]) => self::REDACTED,
                $value instanceof UnitEnum => shortName($value::class) . '::' . $value->name,
                is_scalar($value) => (string) $value,
                default => getParameterType($value),
            };
            $arguments[] = <<<PLAIN
            {$key}:{$value}
            PLAIN;
        }
        if ($arguments !== []) {
            $context = "{$context} " . implode(', ', $arguments);
        }
        $requestHeaders = [];
        if ($this->hasAttribute($reflection, RequestInterface::class)) {
            $request = requestAttribute($name);
            $requestHeaders = $request
                ? $request->headers()
                    ->toArray()
                : [];
        }
        $this->responses = [];
        if ($this->hasAttribute($reflection, ResponseInterface::class)) {
            $response = responseAttribute($name);
            $statuses = $response
                ? [...$response->status()]
                : [];
            $statuses = array_fill_keys($statuses, [
                'context' => $context,
            ]);
            foreach ($statuses as $code => $array) {
                if ($response && $code === $response->status()->code(0)) {
                    $array['headers'] = $response->headers()->toLines();
                }
                $this->responses[$code][] = $array;
            }
            ksort($this->responses);
        }

        $this->request = [
            'headers' => $requestHeaders,
        ];
        $this->array = [
            'request' => $this->request,
            'responses' => $this->responses,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->array;
    }

    /**
     * @return array<string, array<string>>
     */
    public function request(): array
    {
        return $this->request;
    }

    /**
     * @return array<int|string, array<int|string, mixed>>
     */
    public function responses(): array
    {
        return $this->responses;
    }

    /**
     * @phpstan-ignore-next-line
     */
    private function hasAttribute(ReflectionClass $reflection, string $attribute): bool
    {
        $attributes = $reflection->getAttributes($attribute, ReflectionAttribute::IS_INSTANCEOF);

        return $attributes !== [];
    }

    /**
     * Names of `setUp` parameters flagged with `#[\SensitiveParameter]`.
     * Matched by name (no `IS_INSTANCEOF`) so it works on PHP < 8.2,
     * where the attribute class doesn't exist.
     *
     * @param ReflectionClass<object> $reflection
     * @return array<string, true>
     */
    private function sensitiveParameters(ReflectionClass $reflection): array
    {
        if (! $reflection->hasMethod('setUp')) {
            return [];
        }
        $sensitive = [];
        foreach ($reflection->getMethod('setUp')->getParameters() as $parameter) {
            if ($parameter->getAttributes(SensitiveParameter::class) !== []) {
                $sensitive[$parameter->getName()] = true;
            }
        }

        return $sensitive;
    }
}
