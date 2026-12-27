<?php

declare(strict_types=1);

namespace Myxa\Middleware;

use Myxa\Http\Request;

interface CsrfTokenProviderInterface
{
    /** Return the expected token for the current valid session, if one exists. */
    public function expectedToken(Request $request): ?string;
}
