<?php

namespace Core;

/**
 * Base Middleware Class
 * All middleware should extend this class
 */
abstract class Middleware
{
    /**
     * Handle the request
     * Return true to continue, or a response/redirect to stop
     */
    abstract public function handle(Request $request): mixed;
}
