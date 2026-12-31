<?php

namespace Tests\Unit\Services\Infrastructure\Image;

use HiEvents\Services\Infrastructure\Image\Exception\CouldNotUploadImageException;
use HiEvents\Services\Infrastructure\Image\VideoTranscodingService;
use Illuminate\Http\UploadedFile;
use Illuminate\Process\Factory;
use Illuminate\Process\PendingProcess;
use Psr\Log\NullLogger;
use Tests\TestCase;

class VideoTranscodingServiceTest extends TestCase
{
    private array $commands = [];

    public function test_it_makes_a_silent_web_mp4_and_its_first_frame(): void
    {
        $factory = new Factory;
        $factory->fake(function (PendingProcess $process) use ($factory) {
            $this->commands[] = $process->command;
            file_put_contents(end($process->command), 'data');

            return $factory->result();
        });

        $result = (new VideoTranscodingService($factory, new NullLogger))->transcode($this->upload());

        $this->assertCount(2, $this->commands);
        [$video, $poster] = $this->commands;
        $this->assertContains('-an', $video);
        $this->assertContains('libx264', $video);
        $this->assertContains('+faststart', $video);
        $this->assertSame((string) VideoTranscodingService::MAX_SECONDS, $video[array_search('-t', $video, true) + 1]);
        $this->assertSame(end($video), $poster[array_search('-i', $poster, true) + 1]);

        $this->assertSame('video/mp4', $result->video->getClientMimeType());
        $this->assertSame('course.mp4', $result->video->getClientOriginalName());
        $this->assertSame('course.jpg', $result->poster->getClientOriginalName());
        $this->assertFileExists($result->poster->getRealPath());

        @unlink($result->video->getRealPath());
        @unlink($result->poster->getRealPath());
    }

    public function test_an_unreadable_video_is_refused(): void
    {
        $factory = new Factory;
        $factory->fake(fn () => $factory->result(exitCode: 1, errorOutput: 'Invalid data'));

        $this->expectException(CouldNotUploadImageException::class);

        (new VideoTranscodingService($factory, new NullLogger))->transcode($this->upload());
    }

    private function upload(): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'test-video-');
        file_put_contents($path, 'not really a video');

        return new UploadedFile($path, 'course.mov', 'video/quicktime', null, true);
    }
}
