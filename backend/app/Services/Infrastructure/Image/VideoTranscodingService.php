<?php

namespace HiEvents\Services\Infrastructure\Image;

use HiEvents\Services\Infrastructure\Image\DTO\TranscodedVideoDTO;
use HiEvents\Services\Infrastructure\Image\Exception\CouldNotUploadImageException;
use Illuminate\Http\UploadedFile;
use Illuminate\Process\Factory as ProcessFactory;
use Psr\Log\LoggerInterface;

/**
 * Turns a cover video into what a page loads fast: a silent H.264 MP4 of at
 * most 30 seconds and 1600 px, its index at the start so it plays while it
 * downloads, and its first frame as a JPEG for everything that shows a picture.
 */
class VideoTranscodingService
{
    public const MAX_SECONDS = 30;

    public const MAX_DIMENSION = 1280;

    private const TIMEOUT_SECONDS = 110;

    public function __construct(
        private readonly ProcessFactory $process,
        private readonly LoggerInterface $logger,
    ) {}

    /**
     * @throws CouldNotUploadImageException
     */
    public function transcode(UploadedFile $video): TranscodedVideoDTO
    {
        $base = tempnam(sys_get_temp_dir(), 'cover-video-');
        @unlink($base);
        $videoPath = $base.'.mp4';
        $posterPath = $base.'.jpg';
        $name = pathinfo($video->getClientOriginalName(), PATHINFO_FILENAME) ?: 'cover';

        $long = self::MAX_DIMENSION;
        $scale = "scale=w='if(gte(iw,ih),trunc(min($long,iw)/2)*2,-2)':h='if(gte(iw,ih),-2,trunc(min($long,ih)/2)*2)'";

        $this->run([
            'ffmpeg', '-y', '-v', 'error',
            '-i', $video->getRealPath(),
            '-t', (string) self::MAX_SECONDS,
            '-map', '0:v:0', '-an', '-sn', '-dn',
            '-vf', $scale,
            '-fpsmax', '30',
            '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '28',
            '-profile:v', 'high', '-pix_fmt', 'yuv420p',
            '-movflags', '+faststart',
            $videoPath,
        ], $videoPath);

        try {
            $this->run([
                'ffmpeg', '-y', '-v', 'error',
                '-i', $videoPath,
                '-frames:v', '1', '-q:v', '2',
                $posterPath,
            ], $posterPath);
        } catch (CouldNotUploadImageException $exception) {
            @unlink($videoPath);
            throw $exception;
        }

        return new TranscodedVideoDTO(
            video: new UploadedFile($videoPath, $name.'.mp4', 'video/mp4', null, true),
            poster: new UploadedFile($posterPath, $name.'.jpg', 'image/jpeg', null, true),
        );
    }

    /**
     * @throws CouldNotUploadImageException
     */
    private function run(array $command, string $output): void
    {
        $result = $this->process->timeout(self::TIMEOUT_SECONDS)->run($command);

        if ($result->failed() || ! is_file($output) || filesize($output) === 0) {
            @unlink($output);
            $this->logger->error('Could not transcode a cover video', [
                'exit_code' => $result->exitCode(),
                'error' => mb_substr($result->errorOutput(), 0, 2000),
            ]);

            throw new CouldNotUploadImageException(__('This video could not be read. Try an MP4 or MOV file.'));
        }
    }
}
