<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BioPage;
use App\Services\BioPages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BioAvatarController extends Controller
{
    public function store(Request $r, BioPages $pages)
    {
        $pages->enabled();
        $page = BioPage::where('user_id', $r->user()->id)->firstOrFail();
        $this->authorize('update', $page);
        $r->validate(['draft_version' => ['required', 'integer'], 'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=32,min_height=32,max_width=4096,max_height=4096']]);
        abort_unless(function_exists('imagewebp'), 503, 'Avatar processing requires PHP GD with WebP.');
        $bytes = file_get_contents($r->file('avatar')->getRealPath());
        $source = @imagecreatefromstring($bytes);
        abort_unless($source, 422, 'Unable to decode this image.');
        $size = min(512, imagesx($source), imagesy($source));
        $output = imagecreatetruecolor($size, $size);
        imagefill($output, 0, 0, imagecolorallocate($output, 255, 255, 255));
        $crop = min(imagesx($source), imagesy($source));
        imagecopyresampled($output, $source, 0, 0, (imagesx($source) - $crop) / 2, (imagesy($source) - $crop) / 2, $size, $size, $crop, $crop);
        ob_start();
        imagewebp($output, null, 85);
        $clean = ob_get_clean();
        imagedestroy($source);
        imagedestroy($output);
        $path = 'bio-avatars/'.Str::uuid().'.webp';
        abort_unless(Storage::disk('local')->put($path, $clean), 503, 'Image storage is unavailable.');
        try {
            $page = $this->change($page, (int) $r->input('draft_version'), $path);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        return response()->json(['data' => ['avatar' => $path, 'draft_version' => $page->draft_version], 'message' => 'Avatar saved to draft.']);
    }

    public function destroy(Request $r, BioPages $pages)
    {
        $pages->enabled();
        $page = BioPage::where('user_id', $r->user()->id)->firstOrFail();
        $this->authorize('update', $page);
        $r->validate(['draft_version' => ['required', 'integer']]);
        $page = $this->change($page, (int) $r->input('draft_version'), null);

        return response()->json(['data' => ['avatar' => null, 'draft_version' => $page->draft_version]]);
    }

    private function change(BioPage $page, int $version, ?string $path): BioPage
    {
        return DB::transaction(function () use ($page, $version, $path) {
            $page = BioPage::lockForUpdate()->findOrFail($page->id);
            abort_unless($page->draft_version === $version, 409, 'A newer draft exists. Reload before uploading.');
            $doc = $page->draft_document;
            $doc['profile']['avatar'] = $path;
            $page->update(['draft_document' => $doc, 'draft_version' => $version + 1]);

            return $page;
        });
    }

    public function image(Request $request, string $file)
    {
        abort_unless(preg_match('/^[a-f0-9-]{36}\.webp$/', $file), 404);
        $path = 'bio-avatars/'.$file;
        abort_unless(Storage::disk('local')->exists($path), 404);

        $bytes = Storage::disk('local')->get($path);
        if ($request->query('format') === 'png') {
            $source = imagecreatefromstring($bytes);
            ob_start();
            imagepng($source);
            $bytes = ob_get_clean();
            imagedestroy($source);
        }

        return response($bytes, 200, ['Content-Type' => $request->query('format') === 'png' ? 'image/png' : 'image/webp', 'Cache-Control' => 'public, max-age=86400', 'X-Robots-Tag' => 'noindex']);
    }
}
