<?php

namespace App\Http\Controllers;

use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Chunked upload, because shared hosts often cap one request at a few megabytes. */
class UploadController extends Controller
{
    private const MAX_BYTES = 4 * 1024 ** 3;

    public function start(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'regex:/\.mp4$/i'],
            'size' => 'required|integer|min:1024|max:'.self::MAX_BYTES,
            'title' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:5000',
            'tags' => 'nullable|string|max:500',
            'duration' => 'nullable|integer|min:0|max:86400',
            'width' => 'nullable|integer|min:0|max:10000',
            'height' => 'nullable|integer|min:0|max:10000',
            'is_ai' => 'boolean',
        ], ['name.regex' => 'শুধু MP4 ফাইল দেওয়া যাবে।']);

        $free = @disk_free_space(storage_path());
        if ($free && $free < $data['size'] * 1.05) {
            return response()->json(['message' => 'হোস্টিংয়ে যথেষ্ট জায়গা নেই।'], 422);
        }

        $video = Video::create([
            ...collect($data)->except('name')->all(),
            'title' => ($data['title'] ?? null) ?: Str::limit(pathinfo($data['name'], PATHINFO_FILENAME), 97),
            'original_name' => $data['name'],
            'path' => 'videos/'.Str::uuid().'.mp4',
        ]);
        Storage::disk('local')->put($video->path, '');

        return response()->json(['id' => $video->id, 'chunk' => $this->chunkSize()]);
    }

    public function chunk(Request $request, Video $video)
    {
        abort_unless($video->status === 'uploading', 409, 'এই ভিডিওর আপলোড আগেই শেষ।');
        $file = fopen($video->absolutePath(), 'r+b');
        flock($file, LOCK_EX);
        try {
            fseek($file, 0, SEEK_END);
            $have = ftell($file);
            $body = $request->getContent();
            // A repeated chunk after a lost answer is skipped; the client continues from "offset".
            if ((int) $request->query('offset') === $have && $body !== '' && $have + strlen($body) <= $video->size) {
                if (fwrite($file, $body) !== strlen($body)) {
                    ftruncate($file, $have);
                    abort(507, 'হোস্টিংয়ে জায়গা শেষ।');
                }
                $have += strlen($body);
            }
        } finally {
            fclose($file);
        }

        return response()->json(['offset' => $have]);
    }

    public function finish(Video $video)
    {
        if ($video->status === 'ready') {
            return response()->json(['id' => $video->id, 'url' => route('videos.show', $video)]);
        }
        $path = $video->absolutePath();
        clearstatcache(true, $path);
        if (filesize($path) !== $video->size) {
            return response()->json(['message' => 'আপলোড সম্পূর্ণ হয়নি।'], 422);
        }
        // Every MP4 carries "ftyp" right after the first box length.
        if (file_get_contents($path, false, null, 4, 4) !== 'ftyp') {
            $video->deleteFile();
            $video->delete();

            return response()->json(['message' => 'এটি সঠিক MP4 ফাইল নয়।'], 422);
        }
        $video->update(['status' => 'ready']);

        return response()->json(['id' => $video->id, 'url' => route('videos.show', $video)]);
    }

    private function chunkSize(): int
    {
        $limit = ini_parse_quantity(ini_get('post_max_size') ?: '8M');

        return (int) min(8 * 1048576, $limit > 0 ? $limit * 0.9 : 8 * 1048576);
    }
}
