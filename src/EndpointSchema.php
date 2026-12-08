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

use Chevere\Parameter\Interfaces\NullParameterInterface;
use Chevere\Parameter\Interfaces\ParametersInterface;
use Chevere\Router\Interfaces\EndpointInterface;
use Chevere\Schwager\Interfaces\SchemaInterface;
use function Chevere\Http\requestAttribute;
use function Chevere\Http\responseAttribute;
use function Chevere\Parameter\string;

final class EndpointSchema implements SchemaInterface
{
    /**
     * @var array<string, mixed>
     */
    private array $array = [];

    /**
     * @var array<int|string, array<int|string, mixed>>
     */
    private array $responses = [];

    public function __construct(
        private EndpointInterface $endpoint,
    ) {
        $requestHeaders = [];
        foreach ($endpoint->bind()->middlewares() as $middleware) {
            $schema = new MiddlewareSchema($middleware);
            $requestHeaders[] = $schema->request()['headers'];
            foreach ($schema->responses() as $code => $responses) {
                $this->responses[$code] = $responses;
            }
        }
        $controller = $this->endpoint->bind()
            ->controllerName()
            ->__toString();
        $request = requestAttribute($controller);
        $response = responseAttribute($controller);
        $statuses = $response
            ? [...$response->status()]
            : [];
        $statuses = array_fill_keys($statuses, [
            'context' => shortName($controller),
        ]);
        foreach ($statuses as $code => $array) {
            if ($response && $code === $response->status()->code(0) && $code !== 204) {
                $array['headers'] = $response->headers()->toLines();
                $return = $controller::reflection()->return();
                if (! $return instanceof NullParameterInterface) {
                    $array['body'] = $return->schema();
                }
            }
            $this->responses[$code][] = $array;
        }
        ksort($this->responses);
        $requestHeaders = array_filter($requestHeaders);
        if ($request) {
            array_push($requestHeaders, ...$request->headers()->toLines());
        }
        $this->array = [
            'description' => $this->endpoint->description(),
            'request' => [
                'headers' => $requestHeaders,
                'query' => $this->getQuerySchema(
                    $controller::acceptQuery()->parameters()
                ),
                'body' => $controller::acceptBody()->schema(),
                'files' => $controller::acceptFiles()->schema(),
            ],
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
     * @return array<string, array<string, mixed>>
     */
    private function getQuerySchema(ParametersInterface $parameters): array
    {
        $array = [];
        foreach ($parameters as $id => $parameter) {
            $schema = new ParameterSchema(
                $parameter,
                $parameters->requiredKeys()
                    ->contains($id),
            );
            $array[$id] = $schema->toArray();
        }

        return $array;
    }
}
