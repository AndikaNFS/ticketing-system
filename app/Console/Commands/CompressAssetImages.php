<?php

namespace App\Console\Commands;

use App\Services\AssetPdfPhoto;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CompressAssetImages extends Command
{
    protected $signature = 'assets:compress-images {--asset= : Single asset ID} {--force : Regenerate thumbnails} {--probe : Test DomPDF with one asset}';
    protected $description = 'Prepare local JPEG thumbnails and diagnose asset photo export';

    public function handle(AssetPdfPhoto $photos): int
    {
        $id = $this->option('asset');
        if (($id !== null && (!ctype_digit((string) $id) || (int) $id < 1))
            || ($this->option('probe') && !$id)) {
            $this->error('Specify --asset=123 with a positive asset ID.');
            return self::FAILURE;
        }

        $rows = DB::table('asset_images')->select('id', 'asset_id', 'image_path', 'image_type')
            ->when($id, fn ($query) => $query->where('asset_id', $id));
        $ok = $failed = $unknown = 0;
        $sample = null;
        foreach ($rows->lazyById(100) as $row) {
            $label = "asset={$row->asset_id} image={$row->id} type={$row->image_type}";
            $type = str_replace([' ', '-'], '_', strtolower(trim((string) $row->image_type)));
            if (!in_array($type, ['physical', 'serial_number'], true)) {
                $this->warn("UNKNOWN TYPE (excluded from PDF) $label");
                ++$unknown;
                continue;
            }
            try {
                $jpeg = $photos->thumbnail((string) $row->image_path, (bool) $this->option('force'));
                if ($id) {
                    $this->line('OK '.$label.' bytes='.strlen($jpeg));
                    $sample ??= $jpeg;
                }
                ++$ok;
            } catch (\Throwable $e) {
                ++$failed;
                $this->error("FAILED $label ".$e->getMessage());
            }
        }

        $this->info("OK=$ok FAILED=$failed UNKNOWN=$unknown");
        if (!$ok && !$failed && !$unknown) {
            $this->warn('No asset_images rows matched.');
        }
        if ($this->option('probe') && $sample) {
            $html = '<img width="160" src="data:image/jpeg;base64,'.base64_encode($sample).'">';
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)->output();
            if (!str_contains($pdf, '/DCTDecode')) {
                $this->error('JPEG stream not detected. Check DomPDF data protocol and tempDir.');
                return self::FAILURE;
            }
            $this->info('DomPDF detected a JPEG stream in the sample PDF.');
        }
        return $failed || $unknown || !$ok ? self::FAILURE : self::SUCCESS;
    }
}
