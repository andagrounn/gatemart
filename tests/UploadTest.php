<?php

declare(strict_types=1);

use App\Core\Upload;
use PHPUnit\Framework\TestCase;

final class UploadTest extends TestCase
{
    private string $tmpDir;

    protected function setUp(): void
    {
        $this->tmpDir = sys_get_temp_dir() . '/gatemart-upload-test';
        if (!is_dir($this->tmpDir)) {
            mkdir($this->tmpDir, 0775, true);
        }
    }

    /** Build a $_FILES-style array around a real temp file. */
    private function fakeUpload(string $contents, string $clientName, int $error = UPLOAD_ERR_OK): array
    {
        $path = tempnam($this->tmpDir, 'up');
        file_put_contents($path, $contents);

        return [
            'name'     => $clientName,
            'type'     => 'ignored/by-server',  // client MIME is untrusted; Upload must sniff
            'tmp_name' => $path,
            'error'    => $error,
            'size'     => strlen($contents),
        ];
    }

    /** Smallest valid PNG file (1x1 transparent pixel). */
    private function tinyPng(): string
    {
        return base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk'
            . 'YPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='
        );
    }

    public function testRejectsNonImageMime(): void
    {
        $file = $this->fakeUpload('<?php echo "evil"; ?>', 'innocent.jpg');

        $this->expectException(InvalidArgumentException::class);
        Upload::image($file);
    }

    public function testRejectsOversize(): void
    {
        $file = $this->fakeUpload($this->tinyPng(), 'pixel.png');
        $file['size'] = 3 * 1024 * 1024; // pretend 3 MB (limit is 2 MB)

        $this->expectException(InvalidArgumentException::class);
        Upload::image($file);
    }

    public function testRejectsUploadError(): void
    {
        $file = $this->fakeUpload($this->tinyPng(), 'pixel.png', UPLOAD_ERR_PARTIAL);

        $this->expectException(InvalidArgumentException::class);
        Upload::image($file);
    }

    public function testReturnsRandomFilenameForValidImage(): void
    {
        $file = $this->fakeUpload($this->tinyPng(), 'my photo (1).png');

        $filename = Upload::image($file, $this->tmpDir);

        // Server-controlled name: hex + correct extension, nothing from the client
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}\.png$/', $filename);
        $this->assertFileExists($this->tmpDir . '/' . $filename);
        $this->assertStringNotContainsString('photo', $filename);
    }
}
