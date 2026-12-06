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

namespace Chevere\Tests\src;

use Chevere\Http\Attributes\Response;
use Chevere\Http\Controller;
use Chevere\Http\Header;
use Chevere\Http\Status;

#[Response(
    new Status(204, 404),
    new Header('Content-Type', 'application/json'),
)]
class DeleteController extends Controller
{
    public function __invoke(string $id): void
    {
    }
}
