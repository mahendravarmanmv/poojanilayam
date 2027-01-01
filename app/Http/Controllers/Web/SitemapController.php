<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Seo\SitemapPages;
use Illuminate\Http\Response;

/** /sitemap.xml for search engines. The page for visitors is /sitemap. */
class SitemapController extends Controller
{
    public function __invoke(SitemapPages $pages): Response
    {
        $site = preg_replace('~^http://~i', 'https://', rtrim((string) config('app.url'), '/'));
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        foreach ($pages->all() as [$path, $changed]) {
            $xml .= '<url><loc>' . htmlspecialchars($site . $path, ENT_XML1 | ENT_QUOTES) . '</loc>'
                . ($changed ? '<lastmod>' . $changed . '</lastmod>' : '') . "</url>\n";
        }

        return response($xml . '</urlset>' . "\n", 200, ['Content-Type' => 'application/xml; charset=UTF-8', 'Cache-Control' => 'public, max-age=3600']);
    }
}
