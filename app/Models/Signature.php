<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Signature extends Model
{
    public const DEPUTY_DIRECTOR_CONSULTANCY = 'deputy_direactor_consultancy';

    protected $fillable = ['key', 'name', 'name_bn', 'title', 'title_bn', 'image'];

    public function imageDataUri(): ?string
    {
        $image = Storage::disk('local')->get($this->image);
        $mime = $image ? (new \finfo(FILEINFO_MIME_TYPE))->buffer($image) : null;

        return in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true)
            ? 'data:'.$mime.';base64,'.base64_encode($image)
            : null;
    }

    protected static function booted(): void
    {
        static::updated(function (self $signature): void {
            if ($signature->wasChanged('image')) {
                $signature->removeImageAfterCommit($signature->getOriginal('image'));
            }
        });

        static::deleted(fn (self $signature) => $signature->removeImageAfterCommit($signature->image));
    }

    private function removeImageAfterCommit(string $path): void
    {
        $this->getConnection()->afterCommit(fn () => Storage::disk('local')->delete($path));
    }
}
