<?php

namespace YasserElgammal\PureText\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use YasserElgammal\PureText\Contracts\TextFilterInterface;

class PureTextMiddleware
{
    public function __construct(
        protected TextFilterInterface $filterService,
    ) {}

    /**
     * Handle an incoming request.
     *
     * Filter specified fields (or all string fields) for bad words.
     *
     * Usage in routes:
     *   ->middleware('pure-text')           // filter all string fields
     *   ->middleware('pure-text:title,body') // filter specific fields
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$fields): Response
    {
        $input = $request->all();

        if (empty($fields)) {
            $this->filterAllStrings($input);
        } else {
            foreach ($fields as $field) {
                $segments = array_values(array_filter(explode('.', $field), static fn (string $segment): bool => $segment !== ''));

                if ($segments !== []) {
                    $this->filterPath($input, $segments);
                }
            }
        }

        $request->replace($input);

        return $next($request);
    }

    /**
     * Filter every string in a nested request payload.
     *
     * @param  array<array-key, mixed>  $data
     */
    protected function filterAllStrings(array &$data): void
    {
        foreach ($data as &$value) {
            if (is_array($value)) {
                $this->filterAllStrings($value);
            } elseif (is_string($value) && $value !== '') {
                $value = $this->filterService->filter($value);
            }
        }

        unset($value);
    }

    /**
     * Filter a dot-notated path, including wildcard array segments.
     *
     * @param  array<array-key, mixed>  $data
     * @param  array<int, string>  $segments
     */
    protected function filterPath(array &$data, array $segments): void
    {
        $segment = array_shift($segments);

        if ($segment === null) {
            return;
        }

        if ($segment === '*') {
            foreach ($data as &$value) {
                $this->filterPathValue($value, $segments);
            }

            unset($value);

            return;
        }

        if (! array_key_exists($segment, $data)) {
            return;
        }

        $this->filterPathValue($data[$segment], $segments);
    }

    /**
     * @param  array<int, string>  $segments
     */
    protected function filterPathValue(mixed &$value, array $segments): void
    {
        if ($segments === []) {
            if (is_string($value) && $value !== '') {
                $value = $this->filterService->filter($value);
            }

            return;
        }

        if (is_array($value)) {
            $this->filterPath($value, $segments);
        }
    }
}
