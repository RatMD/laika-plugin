<?php declare(strict_types=1);

namespace RatMD\Laika\Http\Middleware;

use Cms\Classes\Controller;
use Illuminate\Http\Request;
use RatMD\Laika\Laika;
use RatMD\Laika\Services\ContextResolver;
use RatMD\Laika\Services\Payload;
use Symfony\Component\HttpFoundation\Response;

class LaikaTokenMiddleware
{
    /**
     * Handle an incoming request.
     * @param Request $request
     * @param \Closure $next
     * @return mixed
     */
    public function handle(Request $request, \Closure $next): mixed
    {
        $isLaikaRequest = $request->header('X-Laika', '0') === '1';
        $debug = app()->hasDebugModeEnabled();

        if ($isLaikaRequest) {
            $token = (string) $request->header('X-Laika-Token', '');
            abort_if(empty($token), 401, $debug ? 'X-Laika-Token is missing' : '');

            $encoded = base64_decode($token);
            abort_if($encoded === false, 401, $debug ? 'X-Laika-Token corrupt' : '');

            $decoded = json_decode($encoded, true);
            abort_if(!is_array($decoded), 401, $debug ? 'X-Laika-Token invalid' : '');
            abort_if(empty($decoded['exp']), 401, $debug ? 'X-Laika-Token expiration missing' : '');
            abort_if(empty($decoded['nonce']), 401, $debug ? 'X-Laika-Token nonce missing' : '');
            abort_if(empty($decoded['sig']), 401, $debug ? 'X-Laika-Token signature missing' : '');
            abort_if((int) $decoded['exp'] < time(), 401, $debug ? 'X-Laika-Token expired' : '');

            $secret = config('app.key');
            $expected = hash_hmac('sha256', $decoded['exp'] . ':' . $decoded['nonce'], $secret);
            abort_if(
                !hash_equals($expected, (string) $decoded['sig']),
                401,
                $debug ? 'X-Laika-Token invalid signature' : ''
            );
        }

        $legacy = $isLaikaRequest && !method_exists(Controller::class, 'getAjaxRequest')
            && $request->isMethod('POST') && $request->ajax() && $request->hasHeader('X-AJAX-HANDLER');
        if ($legacy) {
            $this->mapLegacyHeaders($request);
        }

        /** @var Response $response */
        $response = $next($request);

        $isAjaxResponse = $response instanceof Response && $response->headers->has('X-AJAX-RESPONSE');
        if ($isLaikaRequest && ($legacy || $isAjaxResponse) && app(ContextResolver::class)->has()) {
            $this->appendLaikaPayload($response, $legacy ? $request : null);
        }

        if (Laika::isNoCache()) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }

        return $response;
    }

    /** 
     * October 4.0 reads the original framework.js headers. 
     * @param Request $request 
     * @return void 
     */
    private function mapLegacyHeaders(Request $request): void
    {
        foreach (['HANDLER', 'PARTIALS', 'FLASH'] as $name) {
            $value = $request->header('X-AJAX-'.$name);
            if ($value !== null) {
                $request->headers->set('X-OCTOBER-REQUEST-'.$name, $value);
            }
        }
    }

    /** 
     * Convert October 4.0 response keys to the operations consumed by @rat.md/laika. 
     * @param \stdClass $content 
     * @param Request $request 
     * @return void 
     */
    private function normalizeLegacyResponse(\stdClass $content, Request $request): void
    {
        $ops = [];
        foreach (explode('&', (string) $request->header('X-AJAX-PARTIALS')) as $name) {
            if ($name !== '' && isset($content->{$name})) {
                $ops[] = ['op' => 'partial', 'name' => $name, 'html' => $content->{$name}];
                unset($content->{$name});
            }
        }
        foreach ($content->X_OCTOBER_FLASH_MESSAGES ?? [] as $level => $text) {
            $ops[] = ['op' => 'flash', 'level' => $level, 'text' => $text];
        }
        foreach ($content->X_OCTOBER_DISPATCHES ?? [] as $event) {
            $ops[] = ['op' => 'dispatch', 'event' => $event->event, 'detail' => $event->data ?? null];
        }
        if (isset($content->X_OCTOBER_REDIRECT)) {
            $ops[] = ['op' => 'redirect', 'url' => $content->X_OCTOBER_REDIRECT];
        }
        $content->__ajax = ['ops' => $ops];
        if (isset($content->X_OCTOBER_ERROR_MESSAGE)) {
            $content->__ajax['ok'] = false;
            $content->__ajax['message'] = $content->X_OCTOBER_ERROR_MESSAGE;
            $content->__ajax['invalid'] = $content->X_OCTOBER_ERROR_FIELDS ?? new \stdClass();
        }
        unset($content->X_OCTOBER_FLASH_MESSAGES, $content->X_OCTOBER_DISPATCHES,
            $content->X_OCTOBER_REDIRECT, $content->X_OCTOBER_ERROR_MESSAGE, $content->X_OCTOBER_ERROR_FIELDS);
    }

    /** 
     * Append the post-handler LAIKA state to an October AJAX response. 
     * @param Response $response 
     * @param null|Request $legacyRequest 
     * @return void 
     */
    protected function appendLaikaPayload(Response $response, ?Request $legacyRequest = null): void
    {
        try {
            $content = json_decode((string) $response->getContent(), false, 512, \JSON_THROW_ON_ERROR);
            if ($legacyRequest && $content === []) {
                $content = new \stdClass();
            }
            if (!$content instanceof \stdClass) {
                return;
            }

            if ($legacyRequest) {
                $this->normalizeLegacyResponse($content, $legacyRequest);
            }
            $content->__laika = app(Payload::class)->toArray();
            $response->setContent(json_encode(
                $content,
                \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE
            ));
            $response->headers->remove('Content-Length');
        } catch (\Throwable $exception) {
            report($exception);
        }
    }
}
