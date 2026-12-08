<?php

namespace Tests\Feature;

use Tests\TestCase;

class DeepLinkTest extends TestCase
{
    /**
     * Test Apple App Site Association at root path.
     */
    public function test_apple_app_site_association_at_root(): void
    {
        config([
            'services.apple.team_id' => 'ABCDE12345',
            'services.apple.bundle_id' => 'com.wemu.music',
        ]);

        $response = $this->get('/apple-app-site-association');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/json');

        $response->assertJson([
            'applinks' => [
                'apps' => [],
                'details' => [
                    [
                        'appID' => 'ABCDE12345.com.wemu.music',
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
                    'ABCDE12345.com.wemu.music',
                ],
            ],
        ]);
    }

    /**
     * Test Apple App Site Association at .well-known path.
     */
    public function test_apple_app_site_association_at_well_known(): void
    {
        config([
            'services.apple.team_id' => 'ABCDE12345',
            'services.apple.bundle_id' => 'com.wemu.music',
        ]);

        $response = $this->get('/.well-known/apple-app-site-association');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/json');

        $data = $response->json();
        $this->assertArrayHasKey('applinks', $data);
        $this->assertEquals('ABCDE12345.com.wemu.music', $data['applinks']['details'][0]['appID']);
    }

    /**
     * Test Android Digital Asset Links.
     */
    public function test_android_assetlinks(): void
    {
        // Default payload at /assetlinks.json
        $defaultResponse = $this->get('/assetlinks.json');
        $defaultResponse->assertStatus(200);
        $defaultResponse->assertHeader('Content-Type', 'application/json');

        $defaultData = $defaultResponse->json();
        $this->assertEquals(['delegate_permission/common.handle_all_urls'], $defaultData[0]['relation']);
        $this->assertEquals('android_app', $defaultData[0]['target']['namespace']);
        $this->assertEquals('com.onlinemusic.wemu', $defaultData[0]['target']['package_name']);
        $this->assertEquals([
            '91:49:54:50:AA:0A:77:59:DA:F6:0F:9A:13:E3:8A:7F:C3:EE:C0:1F:8A:DC:6F:A9:84:F1:B0:E3:A3:65:0B:35',
            'FA:C6:17:45:DC:09:03:78:6F:B9:ED:E6:2A:96:2B:39:9F:73:48:F0:BB:6F:89:9B:83:32:66:75:91:03:3B:9C',
        ], $defaultData[0]['target']['sha256_cert_fingerprints']);

        // Configured override at /.well-known/assetlinks.json
        config([
            'services.android.package_name' => 'com.wemu.music',
            'services.android.sha256_cert_fingerprints' => '11:22:33:44:55:66',
        ]);

        $response = $this->get('/.well-known/assetlinks.json');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/json');

        $data = $response->json();
        $this->assertEquals('com.wemu.music', $data[0]['target']['package_name']);
        $this->assertEquals(['11:22:33:44:55:66'], $data[0]['target']['sha256_cert_fingerprints']);
    }

    /**
     * Test Song, Album, and Playlist sharable link generation and resource mapping.
     */
    public function test_sharable_links_on_resources(): void
    {
        config(['services.deeplink.base_url' => 'https://wemu.online']);

        $song = new \App\Models\Song();
        $song->id = 123;
        $song->title = 'Test Song';
        $song->setRelation('streamLogs', collect());

        $songShareLink = $song->share_link;
        $this->assertStringStartsWith('https://wemu.online/song/', $songShareLink);
        $songToken = str_replace('https://wemu.online/song/', '', $songShareLink);
        $this->assertNotEquals('123', $songToken);
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9\-_]+$/', $songToken);
        $this->assertSame(123, decryptShareId($songToken));

        $songResource = (new \App\Http\Resources\Api\SongResource($song))->toArray(request());
        $this->assertArrayHasKey('share_link', $songResource);
        $this->assertArrayHasKey('sharable_link', $songResource);
        $this->assertStringStartsWith('https://wemu.online/song/', $songResource['share_link']);
        $this->assertSame(123, decryptShareId(str_replace('https://wemu.online/song/', '', $songResource['share_link'])));
        $this->assertSame(123, decryptShareId(str_replace('https://wemu.online/song/', '', $songResource['sharable_link'])));

        $album = new \App\Models\Album();
        $album->id = 456;
        $album->title = 'Test Album';

        $albumShareLink = $album->share_link;
        $this->assertStringStartsWith('https://wemu.online/album/', $albumShareLink);
        $albumToken = str_replace('https://wemu.online/album/', '', $albumShareLink);
        $this->assertNotEquals('456', $albumToken);
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9\-_]+$/', $albumToken);
        $this->assertSame(456, decryptShareId($albumToken));

        $albumResource = (new \App\Http\Resources\Api\AlbumResource($album))->toArray(request());
        $this->assertArrayHasKey('share_link', $albumResource);
        $this->assertArrayHasKey('sharable_link', $albumResource);
        $this->assertStringStartsWith('https://wemu.online/album/', $albumResource['share_link']);
        $this->assertSame(456, decryptShareId(str_replace('https://wemu.online/album/', '', $albumResource['share_link'])));

        $playlist = new \App\Models\PlayList();
        $playlist->id = 789;
        $playlist->name = 'Test Playlist';

        $playlistShareLink = $playlist->share_link;
        $this->assertStringStartsWith('https://wemu.online/playlist/', $playlistShareLink);
        $playlistToken = str_replace('https://wemu.online/playlist/', '', $playlistShareLink);
        $this->assertNotEquals('789', $playlistToken);
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9\-_]+$/', $playlistToken);
        $this->assertSame(789, decryptShareId($playlistToken));

        $playlistResource = (new \App\Http\Resources\Api\PlayListResource($playlist))->toArray(request());
        $this->assertArrayHasKey('share_link', $playlistResource);
        $this->assertArrayHasKey('sharable_link', $playlistResource);
        $this->assertStringStartsWith('https://wemu.online/playlist/', $playlistResource['share_link']);
        $this->assertSame(789, decryptShareId(str_replace('https://wemu.online/playlist/', '', $playlistResource['share_link'])));

        // Backwards compatibility with numeric IDs & rejection of invalid tokens
        $this->assertSame(123, decryptShareId('123'));
        $this->assertNull(decryptShareId('invalid-tampered-token'));
        $this->assertNull(decryptShareId(''));
    }

    /**
     * Test web fallback routes return 404 for invalid tokens and view renders cleanly.
     */
    public function test_deeplink_web_routes_and_view(): void
    {
        $this->get('/song/invalid-token')->assertStatus(404);
        $this->get('/album/invalid-token')->assertStatus(404);
        $this->get('/playlist/invalid-token')->assertStatus(404);

        $html = view('frontend.pages.deeplink', [
            'type' => 'song',
            'title' => 'Test Song',
            'subtitle' => 'Test Artist',
            'description' => 'Listen to Test Song on WEMU',
            'image' => 'https://wemu.online/assets/media/books/11.png',
            'shareUrl' => 'https://wemu.online/song/abc',
            'appDeepLink' => 'wemu://song/abc',
        ])->render();

        $this->assertStringContainsString('Test Song', $html);
        $this->assertStringContainsString('Test Artist', $html);
        $this->assertStringContainsString('wemu://song/abc', $html);
        $this->assertStringContainsString('Open in WEMU App', $html);
    }
}
