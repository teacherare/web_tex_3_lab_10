<?php

namespace App\Http\Middleware;

use App\Models\PageView;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrackPublicPageViews
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $isPublicHtmlRequest = $request->isMethod('GET')
            && ! $request->is('admin/*')
            && ! $request->is('api/*')
            && $response->isSuccessful()
            && str_contains((string) $response->headers->get('Content-Type'), 'text/html');

        if ($isPublicHtmlRequest) {
            $pageView = PageView::firstOrCreate(
                ['id' => 1],
                ['views' => 0]
            );
            $pageView->increment('views');
        }

        return $response;
    }
}
