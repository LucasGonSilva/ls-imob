<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $urls = [
            ['loc' => route('public.home'), 'lastmod' => null],
            ['loc' => route('public.catalog'), 'lastmod' => null],
            ['loc' => route('public.about'), 'lastmod' => null],
            ['loc' => route('public.contact'), 'lastmod' => null],
        ];

        Property::query()
            ->published()
            ->select(['slug', 'updated_at'])
            ->orderBy('id')
            ->each(function (Property $property) use (&$urls): void {
                $urls[] = [
                    'loc' => route('public.properties.show', ['property' => $property->slug]),
                    'lastmod' => $property->updated_at?->toDateString(),
                ];
            });

        $body = collect($urls)
            ->map(function (array $url): string {
                $lastmod = $url['lastmod'] ? '<lastmod>'.e($url['lastmod']).'</lastmod>' : '';

                return '<url><loc>'.e($url['loc']).'</loc>'.$lastmod.'</url>';
            })
            ->implode('');

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
            .$body
            .'</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
