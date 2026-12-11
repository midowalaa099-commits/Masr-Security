<?php

namespace Tests\Unit;

use App\Services\SystemBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Model codes below are taken from the live catalogue, so these rules break loudly if the import changes shape.
 */
class SystemBuilderModelCodeTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: array{kind: string, channels: int, poe: int, bays: int}|null}>
     */
    public static function recorders(): array
    {
        return [
            'nvr with built-in poe' => ['DS-7608NXI-K1/8P (STD) B', ['kind' => 'nvr', 'channels' => 8, 'poe' => 8, 'bays' => 1]],
            'nvr 16 channel two bays' => ['DS-7616NXI-K2 (STD) D', ['kind' => 'nvr', 'channels' => 16, 'poe' => 0, 'bays' => 2]],
            'nvr 32 channel four bays' => ['DS-7732NXI-K4(E)', ['kind' => 'nvr', 'channels' => 32, 'poe' => 0, 'bays' => 4]],
            'nvr with poe and suffix' => ['DS-7104NI-Q1/4P/M (STD) D', ['kind' => 'nvr', 'channels' => 4, 'poe' => 4, 'bays' => 1]],
            'hilook nvr' => ['NVR-104MH-D', ['kind' => 'nvr', 'channels' => 4, 'poe' => 0, 'bays' => 1]],
            'dvr' => ['DS-7108HGHI-M1/T', ['kind' => 'dvr', 'channels' => 8, 'poe' => 0, 'bays' => 1]],
            'acusense dvr with i prefix' => ['IDS-7232HQHI-M2/XT', ['kind' => 'dvr', 'channels' => 32, 'poe' => 0, 'bays' => 2]],
            'model inside a listing name' => ['HIKVISION NETWORK VIDEO RECORDER — DS-7616NXI-K2/16P (E)', ['kind' => 'nvr', 'channels' => 16, 'poe' => 16, 'bays' => 2]],
            'camera is not a recorder' => ['DS-2CD1043G2-LIU(4MM)', null],
        ];
    }

    /**
     * @param  array{kind: string, channels: int, poe: int, bays: int}|null  $expected
     */
    #[DataProvider('recorders')]
    public function test_recorder_spec_is_read_from_the_model_code(string $model, ?array $expected): void
    {
        $this->assertSame($expected, SystemBuilder::recorderSpec($model));
    }

    public function test_switch_poe_ports_come_from_the_total_port_count(): void
    {
        $this->assertSame(4, SystemBuilder::switchPoePorts('DS-3E0105P-E/M (C)'));
        $this->assertSame(8, SystemBuilder::switchPoePorts('DS-3E0510P-E/M(O-STD)'));
        $this->assertSame(16, SystemBuilder::switchPoePorts('DS-3E0518P-E/M'));
        $this->assertSame(24, SystemBuilder::switchPoePorts('DS-3E1526P-EI/M'));
        $this->assertSame(48, SystemBuilder::switchPoePorts('DS-3E1552P-SI'));
        $this->assertSame(4, SystemBuilder::switchPoePorts('DS-3E0106MP-E/M'));
        $this->assertNull(SystemBuilder::switchPoePorts('DS-XS060-P'));
    }

    public function test_camera_kind_separates_network_from_analog_and_ignores_wifi_cameras(): void
    {
        $this->assertSame('ip', SystemBuilder::cameraKind('DS-2CD1063G2-LIU 4MM'));
        $this->assertSame('ip', SystemBuilder::cameraKind('DS-2DE4225IW-DE(O-STD)(T5)'));
        $this->assertSame('ip', SystemBuilder::cameraKind('IPC-B650H-Z 2.8-12MM'));
        $this->assertSame('analog', SystemBuilder::cameraKind('DS-2CE16D0T-LPFS(3.6MM)(O-STD)'));
        $this->assertSame('analog', SystemBuilder::cameraKind('THC-B150-P'));
        $this->assertNull(SystemBuilder::cameraKind('CS-H6C PRO 2K'));
    }

    public function test_drive_size_and_cable_kits_are_read_from_names(): void
    {
        $this->assertSame(2, SystemBuilder::driveTerabytes('2TB Surveillance HDD'));
        $this->assertNull(SystemBuilder::driveTerabytes('2TB cloud storage plan'));
        $this->assertTrue(SystemBuilder::isCoaxCableKit('30m CCTV Cable Kit'));
        $this->assertFalse(SystemBuilder::isCoaxCableKit('Cat6 network cable 305m'));
    }
}
