<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Config;
use App\Request;
use App\Response;

final class BearerAuth
{
    public function __invoke(Request $request): ?Response
    {
        $expected = Config::getInstance()->get('REST_API_KEY');
        $token = $request->bearerToken();

        if ($expected === null || $expected === '' || !hash_equals($expected, (string) $token)) {
            return Response::json(['error' => 'Unauthorized'], 401);
        }

        return null;
    }
}
