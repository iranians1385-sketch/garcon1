<?php

namespace Tests\Unit;

use App\Services\AlertSoundCatalog;
use PHPUnit\Framework\TestCase;

class AlertSoundCatalogTest extends TestCase
{
    public function test_missing_or_unknown_sound_keeps_the_current_default(): void
    {
        $this->assertSame(AlertSoundCatalog::DEFAULT, AlertSoundCatalog::normalize(null));
        $this->assertSame(AlertSoundCatalog::DEFAULT, AlertSoundCatalog::normalize(''));
        $this->assertSame(AlertSoundCatalog::DEFAULT, AlertSoundCatalog::normalize('not-a-sound'));
        $this->assertSame('alert_bell', AlertSoundCatalog::normalize('alert_bell'));
        $this->assertSame(AlertSoundCatalog::CUSTOM, AlertSoundCatalog::normalize('custom'));
    }

    public function test_stored_upload_names_cannot_escape_the_alerts_directory(): void
    {
        $this->assertTrue(AlertSoundCatalog::isStoredFilename('alert-0123456789abcdef.mp3'));
        $this->assertFalse(AlertSoundCatalog::isStoredFilename('../message.mp3'));
        $this->assertFalse(AlertSoundCatalog::isStoredFilename('alert-short.mp3'));
    }

    public function test_catalog_ships_default_plus_presets_with_files(): void
    {
        $sounds = AlertSoundCatalog::sounds();
        $keys = array_column($sounds, 'key');

        $this->assertContains(AlertSoundCatalog::DEFAULT, $keys);
        $this->assertContains('alert_bell', $keys);
        $this->assertGreaterThanOrEqual(6, count($keys));

        $repoRoot = dirname(__DIR__, 3);
        foreach ($sounds as $sound) {
            if (($sound['key'] ?? '') === AlertSoundCatalog::DEFAULT) {
                continue;
            }

            $file = $sound['file'] ?? '';
            $this->assertNotSame('', $file);
            $this->assertFileExists($repoRoot . '/assets/' . $file);
            $this->assertFileExists($repoRoot . '/mobile/android/app/src/main/res/raw/' . $sound['key'] . '.wav');
        }
    }

    public function test_options_resolve_per_kind_and_fall_back_independently(): void
    {
        $options = (object) [
            AlertSoundCatalog::ORDER_OPTION => 'alert_kitchen',
            AlertSoundCatalog::COUNTER_OPTION => 'nope',
        ];

        $this->assertSame('alert_kitchen', AlertSoundCatalog::resolve($options, AlertSoundCatalog::KIND_ORDER));
        $this->assertSame(AlertSoundCatalog::DEFAULT, AlertSoundCatalog::resolve($options, AlertSoundCatalog::KIND_COUNTER));
        $this->assertSame(AlertSoundCatalog::DEFAULT, AlertSoundCatalog::resolve(null, AlertSoundCatalog::KIND_ORDER));
    }
}
