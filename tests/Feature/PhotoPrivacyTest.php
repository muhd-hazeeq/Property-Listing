<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Support\PhotoCleaner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhotoPrivacyTest extends TestCase
{
    use RefreshDatabase;

    private Listing $listing;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->listing = Listing::factory()->create();
        $this->actingAs($this->listing->owner);
    }

    /**
     * A photo as a phone saves it: 200x100 as stored, red on the left and
     * blue on the right, with EXIF data saying "turn me 90° clockwise" and
     * a GPS position.
     */
    private function phonePhoto(): string
    {
        $image = imagecreatetruecolor(200, 100);
        imagefilledrectangle($image, 0, 0, 99, 99, 0xFF0000);
        imagefilledrectangle($image, 100, 0, 199, 99, 0x0000FF);
        ob_start();
        imagejpeg($image, null, 95);
        $jpeg = ob_get_clean();

        // EXIF is a small table of entries: tag, type, count, value.
        $entry = fn (int $tag, int $type, int $count, string $value) => pack('vvV', $tag, $type, $count).str_pad($value, 4, "\0");
        $gpsAt = 8 + 2 + 2 * 12 + 4;
        $tiff = "II*\0".pack('V', 8)
            .pack('v', 2)
            .$entry(0x0112, 3, 1, pack('v', 6))          // Orientation: 90° clockwise
            .$entry(0x8825, 4, 1, pack('V', $gpsAt))     // Where the GPS table starts
            .pack('V', 0)
            .pack('v', 2)
            .$entry(0x0001, 2, 2, "N\0")                 // GPSLatitudeRef
            .$entry(0x0002, 5, 3, pack('V', $gpsAt + 2 + 2 * 12 + 4))
            .pack('V', 0)
            .pack('V6', 3, 1, 8, 1, 21, 1);              // 3° 8' 21"
        $exif = "Exif\0\0".$tiff;

        return substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);
    }

    private function upload(UploadedFile ...$files)
    {
        return $this->post(route('listing.image.store', $this->listing), ['images' => $files]);
    }

    public function test_the_location_is_removed_and_the_photo_is_upright(): void
    {
        $photo = $this->phonePhoto();
        $temp = tempnam(sys_get_temp_dir(), 'photo');
        file_put_contents($temp, $photo);
        // The test photo itself must have what the upload should remove.
        $this->assertArrayHasKey('GPS', exif_read_data($temp, null, true));
        unlink($temp);

        $this->upload(UploadedFile::fake()->createWithContent('house.jpg', $photo))->assertSessionHasNoErrors();

        $files = Storage::disk('public')->allFiles();
        $this->assertCount(4, $files); // the photo and its card, large and preview copies
        foreach ($files as $file) {
            $this->assertStringNotContainsStringIgnoringCase('Exif', Storage::disk('public')->get($file));
        }

        $stored = imagecreatefromstring(Storage::disk('public')->get($this->listing->images()->sole()->path));
        $this->assertSame([100, 200], [imagesx($stored), imagesy($stored)]);
        // Turned clockwise, the left side (red) is now at the top.
        $this->assertGreaterThan(200, imagecolorat($stored, 50, 20) >> 16 & 0xFF);
        $this->assertGreaterThan(200, imagecolorat($stored, 50, 180) & 0xFF);
    }

    public function test_big_photos_are_stored_at_a_sensible_size_in_the_same_format(): void
    {
        $this->upload(
            UploadedFile::fake()->image('wide.png', 3200, 1600),
            UploadedFile::fake()->image('small.webp', 300, 200),
        )->assertSessionHasNoErrors();

        [$wide, $small] = $this->listing->images()->orderBy('position')->pluck('path')
            ->map(fn (string $path) => getimagesizefromstring(Storage::disk('public')->get($path)))->all();

        $this->assertSame([2560, 1280, 'image/png'], [$wide[0], $wide[1], $wide['mime']]);
        $this->assertSame([300, 200, 'image/webp'], [$small[0], $small[1], $small['mime']]);
    }

    public function test_photos_with_too_many_pixels_are_rejected(): void
    {
        // Only the header is read, so a tiny PNG that claims to be 48 MP is
        // enough (and is what an attacker would send).
        $header = pack('NNCCCCC', 8000, 6000, 8, 2, 0, 0, 0);
        $png = "\x89PNG\r\n\x1a\n".pack('N', 13).'IHDR'.$header.pack('N', crc32('IHDR'.$header));
        $this->assertGreaterThan(PhotoCleaner::MAX_PIXELS, 8000 * 6000);

        $this->upload(UploadedFile::fake()->image('ok.jpg'), UploadedFile::fake()->createWithContent('huge.png', $png))
            ->assertSessionHasErrors(['images.1' => 'File #2 has too many pixels (over 25 megapixels). Make it smaller and try again.']);

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_a_damaged_photo_gives_a_message_and_stores_nothing(): void
    {
        $damaged = substr($this->phonePhoto(), 0, 300);

        $this->upload(UploadedFile::fake()->image('ok.jpg'), UploadedFile::fake()->createWithContent('cut.jpg', $damaged))
            ->assertSessionHasErrors('images.1');

        $this->assertSame([], Storage::disk('public')->allFiles());
    }
}
