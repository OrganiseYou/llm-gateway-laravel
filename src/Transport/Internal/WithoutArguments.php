<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Transport\Internal;

use Error;
use Exception;
use ReflectionProperty;
use Throwable;

/**
 * @internal Takes the arguments of every call out of the trace of an exception that is built while a request with
 *           revealed sign-in headers is on the stack, as the library does for its own (its Contract\Internal\Traces).
 */
final readonly class WithoutArguments
{
    public static function strip(Throwable $thrown): void
    {
        $trace = [];
        foreach ($thrown->getTrace() as $frame) {
            unset($frame['args']);
            $trace[] = $frame;
        }

        try {
            (new ReflectionProperty($thrown instanceof Exception ? Exception::class : Error::class, 'trace'))->setValue($thrown, $trace);
        } catch (Throwable) {
            // A PHP that no longer lets the trace be written: the exception keeps its trace. The transport test that
            // prints every trace fails then.
        }
    }
}
