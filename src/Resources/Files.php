<?php

declare(strict_types=1);

namespace Toutye\Resources;

use Psr\Http\Message\StreamInterface;
use Toutye\Types;

/**
 * @phpstan-import-type File from Types
 */
final class Files extends Resource
{
    private const TYPES = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
        'mp4' => 'video/mp4',
        '3gp' => 'video/3gpp',
        'mp3' => 'audio/mpeg',
        'ogg' => 'audio/ogg',
        'opus' => 'audio/ogg',
        'aac' => 'audio/aac',
        'amr' => 'audio/amr',
        'm4a' => 'audio/mp4',
        'pdf' => 'application/pdf',
    ];

    /**
     * Upload a file: its bytes are the body, with its type as Content-Type. Use the id as fileId.
     *
     * @param string|StreamInterface $file The file's bytes, or a stream.
     * @param string $name The file name, like menu.pdf.
     * @param string|null $contentType Its type, like image/jpeg; guessed from the name when not given.
     * @return File
     */
    public function upload(string|StreamInterface $file, string $name, ?string $contentType = null): array
    {
        /** @var File $answer */
        $answer = $this->http->request('POST', '/v1/files', ['name' => $name], null, [], [
            'data' => $file,
            'contentType' => $contentType ?? self::guessType($name),
        ]);

        return $answer;
    }

    /** A file's type from its name, else application/octet-stream. */
    public static function guessType(string $name): string
    {
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        return self::TYPES[$ext] ?? 'application/octet-stream';
    }
}
