<?php

namespace App\Http\Controllers;

use App\Enums\IdeaState;
use App\Models\Idea;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $ideas = Idea::query()
            ->where('state', IdeaState::Published)
            ->whereNull('duplicate_of_id')
            ->orderByDesc('published_at')
            ->limit(5000)
            ->get(['public_id', 'slug', 'updated_at']);

        $urls = ['<url><loc>'.url('/').'</loc><changefreq>hourly</changefreq></url>'];

        foreach ($ideas as $idea) {
            $loc = route('ideas.show', $idea->public_id.'-'.$idea->slug);
            $lastmod = $idea->updated_at?->toAtomString();
            $urls[] = '<url><loc>'.htmlspecialchars($loc, ENT_XML1).'</loc>'.($lastmod ? '<lastmod>'.$lastmod.'</lastmod>' : '').'</url>';
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
            .implode('', $urls)
            .'</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
