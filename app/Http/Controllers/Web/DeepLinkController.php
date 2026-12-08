<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\PlayList;
use App\Models\Song;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class DeepLinkController extends Controller
{
    /**
     * Serve Apple App Site Association (AASA) for iOS Universal Links.
     *
     * Accessible via:
     * - https://yourdomain.com/.well-known/apple-app-site-association
     * - https://yourdomain.com/apple-app-site-association
     *
     * @return JsonResponse
     */
    public function appleAppSiteAssociation(): JsonResponse
    {
        $teamId = config('services.apple.team_id', env('APPLE_TEAM_ID', 'BA966UTYZB'));
        $bundleId = config('services.apple.bundle_id', env('APPLE_BUNDLE_ID', 'com.wemu.app'));
        $appId = "{$teamId}.{$bundleId}";

        $payload = [
            'applinks' => [
                'apps' => [],
                'details' => [
                    [
                        'appID' => $appId,
                        'paths' => [
                            '/song/*',
                            '/songs/*',
                            '/album/*',
                            '/albums/*',
                            '/playlist/*',
                            '/playlists/*',
                            '/artist/*',
                            '/profile/*',
                            '/share/*',
                            '/home',
                            '/',
                        ],
                    ],
                ],
            ],
            'webcredentials' => [
                'apps' => [
                    $appId,
                ],
            ],
        ];

        return response()->json($payload, 200, [
            'Content-Type' => 'application/json',
            'Cache-Control' => 'max-age=3600, public',
        ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    /**
     * Serve Android Digital Asset Links for Android App Links.
     *
     * Accessible via:
     * - https://yourdomain.com/assetlinks.json
     * - https://yourdomain.com/.well-known/assetlinks.json
     *
     * @return JsonResponse
     */
    public function assetLinks(): JsonResponse
    {
        $package = config('services.android.package_name') ?: env('ANDROID_PACKAGE_NAME', 'com.onlinemusic.wemu');
        $fingerprints = config('services.android.sha256_cert_fingerprints') ?: env('ANDROID_SHA256_FINGERPRINT', '');

        $shaList = array_values(array_filter(array_map('trim', explode(',', (string) $fingerprints))));

        $payload = [
            [
                'relation' => [
                    'delegate_permission/common.handle_all_urls',
                ],
                'target' => [
                    'namespace' => 'android_app',
                    'package_name' => $package,
                    'sha256_cert_fingerprints' => !empty($shaList) ? $shaList : [
                        '91:49:54:50:AA:0A:77:59:DA:F6:0F:9A:13:E3:8A:7F:C3:EE:C0:1F:8A:DC:6F:A9:84:F1:B0:E3:A3:65:0B:35',
                        'FA:C6:17:45:DC:09:03:78:6F:B9:ED:E6:2A:96:2B:39:9F:73:48:F0:BB:6F:89:9B:83:32:66:75:91:03:3B:9C',
                    ],
                ],
            ],
        ];

        return response()->json($payload, 200, [
            'Content-Type' => 'application/json',
            'Cache-Control' => 'max-age=3600, public',
        ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    /**
     * Web fallback page for shared song deep links.
     */
    public function song(string $id): View
    {
        $songId = decryptShareId($id);
        if (!$songId) {
            abort(404);
        }

        $song = Song::with('artist')->where('status', 1)->find($songId);
        if (!$song) {
            abort(404);
        }

        return view('frontend.pages.deeplink', [
            'type' => 'song',
            'title' => $song->title,
            'subtitle' => $song->artist?->name ?? $song->artist_name ?? 'WEMU Artist',
            'description' => $song->description ?: "Listen to {$song->title} on WEMU",
            'image' => $song->cover_image_path,
            'shareUrl' => $song->share_link,
            'appDeepLink' => "wemu://song/{$id}",
        ]);
    }

    /**
     * Web fallback page for shared album deep links.
     */
    public function album(string $id): View
    {
        $albumId = decryptShareId($id);
        if (!$albumId) {
            abort(404);
        }

        $album = Album::with('user')->find($albumId);
        if (!$album) {
            abort(404);
        }

        return view('frontend.pages.deeplink', [
            'type' => 'album',
            'title' => $album->title,
            'subtitle' => $album->user?->name ?? 'WEMU Artist',
            'description' => $album->description ?: "Listen to {$album->title} on WEMU",
            'image' => $album->image_path,
            'shareUrl' => $album->share_link,
            'appDeepLink' => "wemu://album/{$id}",
        ]);
    }

    /**
     * Web fallback page for shared playlist deep links.
     */
    public function playlist(string $id): View
    {
        $playlistId = decryptShareId($id);
        if (!$playlistId) {
            abort(404);
        }

        $playlist = PlayList::with('user')->find($playlistId);
        if (!$playlist) {
            abort(404);
        }

        return view('frontend.pages.deeplink', [
            'type' => 'playlist',
            'title' => $playlist->title,
            'subtitle' => $playlist->user?->name ?? 'WEMU Playlist',
            'description' => $playlist->description ?: "Listen to {$playlist->title} on WEMU",
            'image' => $playlist->cover_image_path,
            'shareUrl' => $playlist->share_link,
            'appDeepLink' => "wemu://playlist/{$id}",
        ]);
    }
}
