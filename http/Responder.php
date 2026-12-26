<?php declare(strict_types=1);

namespace RatMD\Laika\Http;

use Cms\Classes\Controller;
use Cms\Classes\Page;
use Illuminate\Http\Request;
use RatMD\Laika\Services\Context;
use RatMD\Laika\Services\ContextResolver;
use RatMD\Laika\Services\Payload;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class Responder
{
    /**
     * Bind the navigation request to its payload.
     * @param Request $request
     * @param Payload $payload
     */
    public function __construct(
        protected Request $request,
        protected Payload $payload
    ) { }

    /**
     * Select the LAIKA navigation response or defer to October.
     * @param Controller $controller
     * @param Page $page
     * @param string $url
     * @param mixed $result
     * @return SymfonyResponse|null
     */
    public function respond(Controller $controller, Page $page, string $url, mixed $result): ?SymfonyResponse
    {
        if (!$this->request->header('X-Laika')) {
            return null;
        }

        if ($result instanceof SymfonyResponse) {
            return $this->transformSymfonyResponse($result);
        }

        // Set Context
        $resolver = app(ContextResolver::class);
        if (!$resolver->has()) {
            $resolver->set(Context::createFromController($controller, $page));
        }

        // Preserve October's handler response. LaikaTokenMiddleware appends __laika.
        $request = $controller->getAjaxRequest();
        if ($request->hasAjaxHandler()) {
            return null;
        }

        // Laika Response
        $payload = $this->payload->toArray();
        $only = $resolver->get()->responsePaths($payload);
        return response()->json($payload, 200, [
            'Vary'          => 'X-Laika, X-Laika-Only, X-Laika-Require, X-Laika-Force',
            'X-Laika'       => '1',
            'X-Laika-Only'  => implode(',', $only),
        ]);
    }

    /**
     * Convert HTTP redirects into LAIKA location responses.
     * @param SymfonyResponse $response
     * @return SymfonyResponse
     */
    protected function transformSymfonyResponse(SymfonyResponse $response): SymfonyResponse
    {
        if ($response->isRedirection()) {
            $location = $response->headers->get('Location');

            return response('', 409, [
                'X-Laika' => '1',
                'X-Laika-Location' => $location,
            ]);
        } else {
            return $response;
        }
    }
}
