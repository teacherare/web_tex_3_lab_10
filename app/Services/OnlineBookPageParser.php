<?php

namespace App\Services;

use DOMDocument;
use DOMXPath;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use InvalidArgumentException;
use RuntimeException;

class OnlineBookPageParser
{
    /**
     * @return array{title: ?string, authors: ?string, store_name: ?string, description: ?string, cover_url: ?string}
     */
    public function parse(ScientificMetricProfilePage $page): array
    {
        $html = $page->html;
        if ($page->charset && in_array($page->charset, mb_list_encodings(), true)) {
            $html = mb_convert_encoding($html, 'UTF-8', $page->charset);
        }

        $document = new DOMDocument;
        if (! @$document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            throw new RuntimeException('Invalid product page.');
        }

        $xpath = new DOMXPath($document);
        foreach ($xpath->query('//aside | //nav | //footer | //style | //form | //*[@class or @id]') as $node) {
            $class = $node->getAttribute('id').' '.$node->getAttribute('class');
            if (in_array($node->nodeName, ['aside', 'nav', 'footer', 'style', 'form'], true)
                || preg_match('/(?:^|[\s_-])(?:reviews?|related|comments?|recommendations?|similar|prices?|discount|rating)(?:$|[\s_-])/i', $class)) {
                $node->parentNode?->removeChild($node);
            }
        }

        $meta = [];
        foreach ($xpath->query('//meta[@content]') as $node) {
            $key = strtolower($node->getAttribute('property') ?: $node->getAttribute('name'));
            $meta[$key] ??= $this->text($node->getAttribute('content'));
        }

        $heading = $this->first($xpath, '//h1') ?? $meta['og:title'] ?? $this->first($xpath, '//*[@itemprop="name" and ancestor::*[contains(@itemtype,"/Book") or contains(@itemtype,"/Product")]]');
        $products = [];
        $store = $meta['og:site_name'] ?? null;
        foreach ($xpath->query('//script[contains(@type,"application/ld+json")]') as $script) {
            foreach ($this->records(json_decode($script->textContent, true)) as $record) {
                $types = (array) ($record['@type'] ?? []);
                foreach ($types as $type) {
                    if (! is_string($type)) {
                        continue;
                    }
                    $type = strtolower(basename($type));
                    if ($type === 'website') {
                        $store ??= $this->text($record['name'] ?? null);
                    }
                    if (in_array($type, ['book', 'product'], true)) {
                        $products[] = $record;
                        break;
                    }
                }
            }
        }

        $product = $this->mainProduct($products, $heading, $page->finalUrl);

        foreach ($xpath->query('//script | //noscript') as $script) {
            $script->parentNode?->removeChild($script);
        }

        $title = $this->text($product['name'] ?? null) ?? $heading ?? $this->first($xpath, '//title');
        $authors = $this->text($product['author'] ?? null) ?? $meta['book:author']
            ?? $this->first($xpath, '//*[normalize-space()="Muallif" or normalize-space()="Muallif:" or normalize-space()="Автор" or normalize-space()="Author"]/following-sibling::*[1]')
            ?? $this->first($xpath, '//*[@itemprop="author"]/@content | //*[@itemprop="author"] | //a[contains(@href,"avtor") or contains(@href,"/author/")]')
            ?? $meta['author'] ?? null;

        $host = strtolower((string) parse_url($page->finalUrl, PHP_URL_HOST));
        if (in_array($host, ['asaxiy.uz', 'www.asaxiy.uz'], true)) {
            $store ??= 'Asaxiy.uz';
            $title = $title ? trim(explode('▷', $title)[0]) : null;
            if ($authors && str_starts_with($title ?? '', $authors.':')) {
                $title = trim(mb_substr($title, mb_strlen($authors) + 1));
            }
        }

        $description = $this->first($xpath, '//*[@itemprop="description" or @id="description" or @id="product-description" or contains(@class,"product-description") or contains(@class,"product__description") or contains(@class,"product__desc")]')
            ?? $this->first($xpath, '//*[self::h2 or self::h3][starts-with(normalize-space(),"Mahsulot ta") or normalize-space()="Описание товара" or normalize-space()="Product description"]/following-sibling::*[1]')
            ?? $this->text($product['description'] ?? null) ?? $meta['og:description'] ?? $meta['description']
            ?? $this->first($xpath, '//main/article | //article | //main/p');

        if ($description) {
            $description = preg_split('/Kitob haqida OAV|Customer reviews|Xaridorlar sharhlari|Отзывы покупателей/iu', $description, 2)[0];
        }

        $image = $this->imageUrl($product['image'] ?? null) ?? $meta['og:image:secure_url'] ?? $meta['og:image']
            ?? $meta['twitter:image'] ?? $this->first($xpath, '//link[@rel="image_src"]/@href | //meta[@itemprop="image"]/@content')
            ?? $this->first($xpath, '(//img[@itemprop="image" or contains(@class,"product") or contains(@class,"cover")] | //*[contains(@class,"gallery") or contains(@class,"product-image")]//img)[1]/@data-src')
            ?? $this->first($xpath, '//img[@itemprop="image" or contains(@class,"product") or contains(@class,"cover")]/@src | //*[contains(@class,"gallery") or contains(@class,"product-image")]//img/@src | //main//img/@src');

        return [
            'title' => $this->bounded($title, 500),
            'authors' => $this->bounded($authors, 2000),
            'store_name' => $this->bounded($store ?? $this->text(data_get($product, 'offers.seller.name')) ?? $this->first($xpath, '//*[@itemprop="seller"]'), 255),
            'description' => $description ? mb_substr($description, 0, 12000) : null,
            'cover_url' => $this->resolveImage($page->finalUrl, $image),
        ];
    }

    private function bounded(?string $text, int $limit): ?string
    {
        return $text && mb_strlen($text) <= $limit ? $text : null;
    }

    /**
     * @param  list<array<string, mixed>>  $products
     * @return array<string, mixed>
     */
    private function mainProduct(array $products, ?string $heading, string $url): array
    {
        if (count($products) <= 1) {
            return $products[0] ?? [];
        }

        foreach ($products as $product) {
            if (($product['url'] ?? null) === $url) {
                return $product;
            }
        }

        foreach ($products as $product) {
            if ($heading && $this->text($product['name'] ?? null) === $heading) {
                return $product;
            }
        }

        return [];
    }

    /**
     * @return iterable<array<string, mixed>>
     */
    private function records(mixed $data): iterable
    {
        if (! is_array($data)) {
            return;
        }

        if (array_is_list($data)) {
            foreach ($data as $record) {
                yield from $this->records($record);
            }

            return;
        }

        yield $data;
        foreach (['@graph', 'mainEntity'] as $key) {
            yield from $this->records($data[$key] ?? null);
        }
    }

    private function first(DOMXPath $xpath, string $query): ?string
    {
        foreach ($xpath->query($query) as $node) {
            $text = $this->text($node->textContent);
            if ($text !== null) {
                return $text;
            }
        }

        return null;
    }

    private function text(mixed $value): ?string
    {
        if (is_array($value)) {
            if (! array_is_list($value)) {
                return $this->text($value['name'] ?? $value['@value'] ?? null);
            }

            $value = implode(', ', array_filter(array_map($this->text(...), $value)));
        }

        if (! is_string($value)) {
            return null;
        }

        $value = trim((string) preg_replace('/\s+/u', ' ', strip_tags($value)));

        return $value !== '' ? $value : null;
    }

    private function imageUrl(mixed $image): ?string
    {
        if (is_array($image)) {
            return $this->imageUrl($image[0] ?? $image['url'] ?? $image['contentUrl'] ?? null);
        }

        return is_string($image) && trim($image) !== '' ? trim($image) : null;
    }

    private function resolveImage(string $base, ?string $image): ?string
    {
        if (! $image || strlen($image) > 2048) {
            return null;
        }

        try {
            $uri = UriResolver::resolve(new Uri($base), new Uri($image))->withFragment('');

            return $uri->getScheme() === 'https' ? (string) $uri : null;
        } catch (InvalidArgumentException|\ValueError) {
            return null;
        }
    }
}
