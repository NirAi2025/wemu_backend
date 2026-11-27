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
}
