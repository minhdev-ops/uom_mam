<?php

namespace App\Services;

use Illuminate\Support\Str;

class ContentNormalizer
{
    /**
     * @return array{content_hash: string, search_text: string, slug: string}
     */
    public function normalize(array $data): array
    {
        $title = $this->plain($data['title'] ?? '');
        $problem = $this->plain($data['problem'] ?? '');
        $solution = $this->plain($data['solution'] ?? '');
        $audience = $this->plain($data['audience'] ?? '');

        return [
            'content_hash' => hash('sha256', mb_strtolower($title).'|'.mb_strtolower($problem).'|'.mb_strtolower($solution)),
            'search_text' => $this->searchText($title.' '.$problem.' '.$solution.' '.$audience),
            'slug' => Str::slug($title),
        ];
    }

    public function plain(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    public function searchText(string $text): string
    {
        return $this->plain(mb_strtolower(Str::ascii($text)));
    }

    public function hash(string $title, string $problem, string $solution): string
    {
        return hash('sha256', mb_strtolower(trim($title)).'|'.mb_strtolower(trim($problem)).'|'.mb_strtolower(trim($solution)));
    }
}
