<?php

namespace App\Studio;

use App\Models\Video;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Sends a finished video from this PC to the live site. */
class ServerUploader
{
    public function send(Video $video): string
    {
        $path = $video->absolutePath();
        $start = $this->post('upload', $video->only('title', 'description', 'tags', 'duration', 'width', 'height', 'is_ai') + [
            'name' => $video->original_name ?: 'video.mp4',
            'size' => filesize($path),
        ]);

        $file = fopen($path, 'rb');
        $offset = 0;
        $tries = 0;
        while ($offset < $video->size) {
            fseek($file, $offset);
            $chunk = fread($file, $start['chunk']);
            try {
                $next = $this->post("upload/{$start['id']}/chunk?offset=$offset", $chunk)['offset'];
            } catch (ConnectionException) {
                $next = $offset;
            }
            $tries = $next > $offset ? 0 : $tries + 1;
            if ($tries > 4) {
                throw new RuntimeException('সার্ভারের সাথে সংযোগ বারবার কেটে যাচ্ছে।');
            }
            $offset = $next;
        }
        fclose($file);

        return $this->post("upload/{$start['id']}/finish", [])['url'];
    }

    private function post(string $path, array|string $body): array
    {
        $response = $this->http()
            ->when(is_string($body), fn ($http) => $http->withBody($body, 'application/octet-stream'))
            ->post(config('autocaster.studio.server_url')."/api/studio/$path", is_array($body) ? $body : []);
        if (! $response->successful()) {
            throw new RuntimeException('সার্ভার: '.($response->json('message') ?? 'HTTP '.$response->status()));
        }

        return $response->json();
    }

    private function http(): PendingRequest
    {
        return Http::withToken((string) config('autocaster.studio.server_token'))->acceptJson()->timeout(300);
    }
}
