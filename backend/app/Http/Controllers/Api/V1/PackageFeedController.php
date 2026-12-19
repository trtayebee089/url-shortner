<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Services\PlatformSettings;
use DOMDocument;
use Illuminate\Http\Request;

class PackageFeedController extends Controller
{
    public function entries(PlatformSettings $settings): array
    {
        $options = $settings->values('feed');
        $site = $settings->publicSettings();
        $base = rtrim(config('shortener.frontend_url'), '/');
        $rows = [];
        foreach (Plan::where('is_active', true)->where('is_public', true)->orderBy('sort_order')->orderBy('id')->get() as $plan) {
            if ($plan->monthly_price === 0 && $plan->yearly_price === 0) {
                $offers = $options['include_free'] ? ['free' => 0] : [];
            } else {
                $offers = array_filter(['month' => $plan->monthly_price, 'year' => $plan->yearly_price], fn ($price) => $price !== null);
            }
            foreach ($offers as $interval => $price) {
                $rows[] = [
                    'id' => '247bd-plan-'.$plan->id.'-'.$interval,
                    'title' => mb_substr($plan->name.($interval === 'free' ? '' : ($interval === 'month' ? ' — Monthly' : ' — Yearly')), 0, 150),
                    'description' => strip_tags($plan->description ?: $plan->name.' subscription package on '.$site['name'].'.'),
                    'link' => $base.'/pricing?'.http_build_query(['plan' => $plan->slug, 'interval' => $interval]),
                    'image_link' => $plan->feed_image_url ?: ($site['logo_url'] ?: $base.'/images/247bd-logo-v2-20261124.png'),
                    'availability' => 'in_stock',
                    'price' => number_format($price / 100, 2, '.', '').' '.$plan->currency,
                    'condition' => 'new', 'brand' => $site['name'], 'identifier_exists' => 'no',
                    'product_type' => 'Software subscription', 'custom_label_0' => $interval,
                    'custom_label_1' => (string) $plan->tracking_limit.' tracking IDs',
                ];
            }
        }

        return $rows;
    }

    public function show(Request $request, string $format, PlatformSettings $settings)
    {
        abort_unless(in_array($format, ['xml', 'csv']), 404);
        abort_unless($settings->values('feed')['enabled'], 404);
        $rows = $this->entries($settings);
        if ($format === 'csv') {
            $stream = fopen('php://temp', 'r+');
            $headers = ['id', 'title', 'description', 'link', 'image_link', 'availability', 'price', 'condition', 'brand', 'identifier_exists', 'product_type', 'custom_label_0', 'custom_label_1'];
            fputcsv($stream, $headers, escape: '');
            foreach ($rows as $row) {
                // Spreadsheet-safe quoting for operator-supplied names/descriptions.
                fputcsv($stream, array_map(fn ($value) => preg_match('/^[=+@\-\t\r]/', $value) ? "'".$value : $value, $row), escape: '');
            }
            rewind($stream);
            $body = stream_get_contents($stream);
            fclose($stream);
            $type = 'text/csv; charset=UTF-8';
        } else {
            $xml = new DOMDocument('1.0', 'UTF-8');
            $rss = $xml->createElement('rss');
            $rss->setAttribute('version', '2.0');
            $rss->setAttribute('xmlns:g', 'http://base.google.com/ns/1.0');
            $xml->appendChild($rss);
            $channel = $xml->createElement('channel');
            $rss->appendChild($channel);
            foreach (['title' => $settings->values('site')['name'].' packages', 'link' => rtrim(config('shortener.frontend_url'), '/').'/pricing', 'description' => 'Current public subscription packages'] as $name => $value) {
                $node = $xml->createElement($name);
                $node->appendChild($xml->createTextNode($value));
                $channel->appendChild($node);
            }
            foreach ($rows as $row) {
                $item = $xml->createElement('item');
                $channel->appendChild($item);
                foreach ($row as $name => $value) {
                    $node = $xml->createElementNS('http://base.google.com/ns/1.0', 'g:'.$name);
                    $node->appendChild($xml->createTextNode($value));
                    $item->appendChild($node);
                }
            }
            $xml->formatOutput = true;
            $body = $xml->saveXML();
            $type = 'application/xml; charset=UTF-8';
        }

        $etag = '"'.hash('sha256', $body).'"';
        if ($request->header('If-None-Match') === $etag) {
            return response('', 304)->header('ETag', $etag)->header('Cache-Control', 'no-cache');
        }

        return response($body, 200, ['Content-Type' => $type, 'Cache-Control' => 'no-cache', 'ETag' => $etag, 'X-Robots-Tag' => 'noindex']);
    }
}
