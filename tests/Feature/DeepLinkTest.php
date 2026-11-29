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

        $this->assertEquals('https://wemu.online/song/123', $song->share_link);

        $songResource = (new \App\Http\Resources\Api\SongResource($song))->toArray(request());
        $this->assertArrayHasKey('share_link', $songResource);
        $this->assertArrayHasKey('sharable_link', $songResource);
        $this->assertEquals('https://wemu.online/song/123', $songResource['share_link']);
        $this->assertEquals('https://wemu.online/song/123', $songResource['sharable_link']);

        $album = new \App\Models\Album();
        $album->id = 456;
        $album->title = 'Test Album';

        $this->assertEquals('https://wemu.online/album/456', $album->share_link);

        $albumResource = (new \App\Http\Resources\Api\AlbumResource($album))->toArray(request());
        $this->assertArrayHasKey('share_link', $albumResource);
        $this->assertArrayHasKey('sharable_link', $albumResource);
        $this->assertEquals('https://wemu.online/album/456', $albumResource['share_link']);

        $playlist = new \App\Models\PlayList();
        $playlist->id = 789;
        $playlist->name = 'Test Playlist';

        $this->assertEquals('https://wemu.online/playlist/789', $playlist->share_link);

        $playlistResource = (new \App\Http\Resources\Api\PlayListResource($playlist))->toArray(request());
        $this->assertArrayHasKey('share_link', $playlistResource);
        $this->assertArrayHasKey('sharable_link', $playlistResource);
        $this->assertEquals('https://wemu.online/playlist/789', $playlistResource['share_link']);
    }
}
