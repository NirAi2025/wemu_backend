<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\CmsController;
use App\Models\Cms;
use Illuminate\Http\Request;
use Tests\TestCase;

class CmsPageTest extends TestCase
{
    public function test_cms_description_json_string_is_parsed_to_array_of_objects(): void
    {
        $controller = new CmsController();

        $reflection = new \ReflectionClass($controller);
        $method = $reflection->getMethod('parseDescription');
        $method->setAccessible(true);

        // 1. JSON encoded array of blocks
        $jsonString = json_encode([
            [
                'title' => 'General Support Get in Touch',
                'content' => '<h2>We’re Here to Help</h2><p>Contact us</p>'
            ],
            [
                'title' => 'Billing Support',
                'content' => '<p>Billing questions</p>'
            ]
        ]);

        $result = $method->invoke($controller, $jsonString);

        $this->assertIsArray($result);
        $this->assertCount(2, $result);
        $this->assertEquals('General Support Get in Touch', $result[0]['title']);
        $this->assertEquals('<h2>We’re Here to Help</h2><p>Contact us</p>', $result[0]['content']);
        $this->assertEquals('Billing Support', $result[1]['title']);

        // 2. Legacy raw string/HTML fallback
        $rawHtml = '<h2>Welcome</h2><p>This is raw content</p>';
        $resultHtml = $method->invoke($controller, $rawHtml);

        $this->assertIsArray($resultHtml);
        $this->assertCount(1, $resultHtml);
        $this->assertEquals('', $resultHtml[0]['title']);
        $this->assertEquals($rawHtml, $resultHtml[0]['content']);

        // 3. Empty/null fallback
        $resultEmpty = $method->invoke($controller, null);
        $this->assertIsArray($resultEmpty);
        $this->assertEmpty($resultEmpty);
    }
}
