<?php

namespace Tests\Feature;

use App\Models\Tour;
use App\Models\Post;
use App\Models\Setting;
use Tests\TestCase;

class HtmlSecurityTest extends TestCase
{
    public function test_html_is_sanitized_on_write_and_read(): void
    {
        $html = '<h2>Tour</h2><p><strong>Text</strong></p><ul><li>Item</li></ul><script>alert(1)</script><img src="https://example.com/photo.jpg" onerror="alert(1)"><a href="javascript:alert(1)">Link</a>';

        foreach ([[new Tour(), "full_description"], [new Post(), "content"], [new Setting(), "about_story"]] as [$model, $field]) {
            $model->setAttribute($field, $html);
            $stored = $model->getAttributes()[$field];
            $this->assertSafeHtml($stored);
            $model->setRawAttributes([$field => $html]);
            $this->assertSafeHtml($model->getAttribute($field));
            $model->setAttribute($field, $stored);
            $this->assertSame($stored, $model->getAttributes()[$field]);
            $model->setAttribute($field, null);
            $this->assertNull($model->getAttribute($field));
        }
    }

    private function assertSafeHtml(string $html): void
    {
        $this->assertStringNotContainsString("<script", strtolower($html));
        $this->assertStringNotContainsString("onerror=", strtolower($html));
        $this->assertStringNotContainsString("javascript:", strtolower($html));
        $this->assertStringContainsString("<h2>Tour</h2>", $html);
        $this->assertStringContainsString("<strong>Text</strong>", $html);
        $this->assertStringContainsString("<li>Item</li>", $html);
        $this->assertStringContainsString("https://example.com/photo.jpg", $html);
    }
}
