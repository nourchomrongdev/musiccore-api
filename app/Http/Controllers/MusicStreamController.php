<?php

namespace App\Http\Controllers;

use App\Models\Track;
use App\Support\SupabaseStorage;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MusicStreamController extends Controller
{
    public function __invoke(Request $request, Track $track): StreamedResponse
    {
        $userId = $request->user()?->id;
        $canPreview = $userId !== null && $track->user_id === $userId;
        $isPublic = $track->status === 'published'
            && $track->is_published
            && $track->approval_status === 'approved';

        abort_unless($isPublic || $canPreview, 404);

        $url = SupabaseStorage::streamingUrl($track->audio_file);
        abort_if(!$url, 404, 'Audio file is unavailable.');

        $headers = [];
        $range = $request->header('Range');
        if ($range) {
            $headers['Range'] = $range;
        }

        $client = new Client([
            'timeout' => 30,
            'connect_timeout' => 10,
        ]);

        $upstream = $client->request('GET', $url, [
            'headers' => $headers,
            'stream' => true,
            'http_errors' => false,
        ]);

        $status = $upstream->getStatusCode();
        abort_if(!in_array($status, [200, 206, 416], true), 502);

        $responseHeaders = [
            'Accept-Ranges' => 'bytes',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ];

        foreach (['Content-Type', 'Content-Length', 'Content-Range', 'ETag', 'Last-Modified'] as $header) {
            if ($upstream->hasHeader($header)) {
                $responseHeaders[$header] = $upstream->getHeaderLine($header);
            }
        }

        if (!$upstream->hasHeader('Content-Type')) {
            $responseHeaders['Content-Type'] = 'audio/mpeg';
        }

        $body = $upstream->getBody();

        return response()->stream(function () use ($body) {
            while (!$body->eof()) {
                echo $body->read(8192);
                flush();
            }
            $body->close();
        }, $status, $responseHeaders);
    }
}
