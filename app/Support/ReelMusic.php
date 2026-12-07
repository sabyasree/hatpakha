<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * D395: the music under the reels (owner, 2026-12-07: "this music is not so good", then chose to upload tracks).
 * The owner uploads tracks they may use in videos (for example from Pixabay Music or the YouTube Audio Library) in
 * /desk → মার্কেটিং. Files are kept in storage/app/private/reel-music, never in the public folder or in git: such
 * licences allow the music inside a video but not handing out the file itself. The studio job (studio.yml) copies the
 * folder over the deploy SSH connection, and each reel gets one track that is switched on, the same track for the same reel.
 */
final class ReelMusic
{
    public const DIR = 'app/private/reel-music';

    public const LIST = 'studio.music';

    public const MAX_MB = 12;

    /** Audio types, checked from the file's own bytes, and the extension each is saved with. */
    public const TYPES = ['audio/mpeg' => 'mp3', 'audio/mp3' => 'mp3', 'audio/mp4' => 'm4a', 'audio/x-m4a' => 'm4a', 'video/mp4' => 'm4a',
        'audio/aac' => 'aac', 'audio/ogg' => 'ogg', 'audio/wav' => 'wav', 'audio/x-wav' => 'wav'];

    /** A stored file's name: 24 random letters and an extension; nothing else is ever read or deleted. */
    public const NAME = '/^[a-z0-9]{24}\.(mp3|m4a|aac|ogg|wav)$/';

    /** @return list<array{file: string, name: string, on: bool, at: string}> oldest first */
    public static function tracks(): array
    {
        $all = json_decode((string) Setting::get(self::LIST), true);

        return array_values(array_filter(is_array($all) ? $all : [], fn ($t) => is_array($t) && preg_match(self::NAME, (string) ($t['file'] ?? ''))));
    }

    private static function save(array $tracks): void
    {
        Setting::put(self::LIST, (string) json_encode(array_values($tracks), JSON_UNESCAPED_UNICODE));
    }

    public static function path(string $file): string
    {
        return storage_path(self::DIR.'/'.$file);
    }

    /** @return array{0: bool, 1: string} [kept, the message for the desk] */
    public static function add(UploadedFile $upload, ?int $by = null): array
    {
        $mime = strtolower((string) (new \finfo(FILEINFO_MIME_TYPE))->file($upload->getRealPath()));
        $ext = self::TYPES[$mime] ?? null;
        if ($ext === null) {
            return [false, __('এটা গানের ফাইল নয়। mp3, m4a, ogg বা wav দিন।')];
        }
        if ($upload->getSize() > self::MAX_MB * 1024 * 1024) {
            return [false, __('ফাইলটি :mb MB-এর বেশি বড়', ['mb' => self::MAX_MB])];
        }
        @mkdir(storage_path(self::DIR), 0750, true);
        $file = Str::lower(Str::random(24)).'.'.$ext;
        if (! @copy($upload->getRealPath(), self::path($file))) {
            return [false, __('ফাইলটি রাখা গেল না')];
        }
        $name = trim(preg_replace('/[^\pL\pN ._()&\'-]+/u', ' ', pathinfo((string) $upload->getClientOriginalName(), PATHINFO_FILENAME)) ?? '');
        $name = mb_substr($name !== '' ? $name : $file, 0, 80);
        self::save([...self::tracks(), ['file' => $file, 'name' => $name, 'on' => true, 'at' => now()->toDateTimeString()]]);
        AuditLog::record('marketing.reel_music_added', null, ['file' => $file, 'name' => $name, 'by' => $by]);

        return [true, __('গানটি রাখা হয়েছে').': '.$name];
    }

    public static function toggle(string $file): ?bool
    {
        $tracks = self::tracks();
        foreach ($tracks as &$t) {
            if ($t['file'] === $file) {
                $t['on'] = ! ($t['on'] ?? true);
                self::save($tracks);

                return $t['on'];
            }
        }

        return null;
    }

    public static function remove(string $file): bool
    {
        $tracks = self::tracks();
        $left = array_filter($tracks, fn ($t) => $t['file'] !== $file);
        if (count($left) === count($tracks)) {
            return false;
        }
        @unlink(self::path($file));   // $file matched NAME (tracks() keeps only such names)
        self::save($left);
        AuditLog::record('marketing.reel_music_removed', null, ['file' => $file]);

        return true;
    }

    /** The track for a reel: one that is switched on and still on disk, always the same for the same reel. */
    public static function pick(int|string $reel): ?string
    {
        $on = array_values(array_filter(self::tracks(), fn ($t) => ($t['on'] ?? true) && is_file(self::path($t['file']))));

        return $on ? $on[crc32((string) $reel) % count($on)]['file'] : null;
    }
}
