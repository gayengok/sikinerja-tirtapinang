<?php

namespace App\Services;

use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use RuntimeException;

final class ProfilePhotoService
{
    public const RULES = ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:width=512,height=512'];

    public static function normalize(?string $path): ?string
    {
        $path = preg_replace('#^storage/#', '', ltrim(trim((string) $path), '/'));
        return preg_match('#^foto-profil/[a-zA-Z0-9_-]+\.(?:jpe?g|png|webp)$#iD', $path) ? $path : null;
    }

    public static function url(?Pegawai $pegawai = null, ?User $user = null): ?string
    {
        if ($pegawai && ($path = self::normalize($pegawai->foto_profil))) {
            return URL::signedRoute('profile.image', ['kind' => 'pegawai', 'id' => $pegawai->id, 'v' => substr(hash('sha256', $path), 0, 16)], absolute: false);
        }

        if ($user && ($path = self::normalize($user->getRawOriginal('foto')))) {
            return URL::signedRoute('profile.image', ['kind' => 'akun', 'id' => $user->id, 'v' => substr(hash('sha256', $path), 0, 16)], absolute: false);
        }

        return null;
    }

    /** Only files inside our designated photo directory, including the old hosting location. */
    public static function files(?string $stored): array
    {
        if (! ($path = self::normalize($stored))) {
            return [];
        }
        $files = [];
        foreach ([Storage::disk('public')->path('foto-profil'), storage_path('foto-profil')] as $directory) {
            $root = realpath($directory);
            $file = realpath($directory.DIRECTORY_SEPARATOR.basename($path));
            if ($root !== false && $file !== false && dirname($file) === $root && is_file($file) && ! is_link($directory.DIRECTORY_SEPARATOR.basename($path))) {
                $files[] = $file;
            }
        }
        return array_values(array_unique($files));
    }

    public function replace(Model $model, UploadedFile $upload): string
    {
        $column = $model instanceof Pegawai ? 'foto_profil' : 'foto';
        $disk = Storage::disk('public');
        $path = $upload->store('foto-profil', 'public');

        if (! $path || ! $disk->exists($path)) {
            throw new RuntimeException('Foto gagal disimpan.');
        }

        try {
            $old = DB::transaction(function () use ($model, $column, $path) {
                $locked = $model->newQuery()->lockForUpdate()->findOrFail($model->getKey());
                $old = [$locked->getAttribute($column)];
                $locked->setAttribute($column, $path);
                if (! $locked->save()) {
                    throw new RuntimeException('Foto gagal diperbarui.');
                }
                if ($locked instanceof Pegawai && Schema::hasColumn('users', 'foto')) {
                    $account = User::query()->lockForUpdate()->find($locked->user_id);
                    if ($account && $account->getRawOriginal('foto')) {
                        $old[] = $account->getRawOriginal('foto');
                        $account->foto = null;
                        if (! $account->save()) {
                            throw new RuntimeException('Referensi foto lama gagal diperbarui.');
                        }
                    }
                }
                return $old;
            });
        } catch (\Throwable $exception) {
            $disk->delete($path);
            throw $exception;
        }

        $model->refresh();
        // Delete only after the database update succeeds; never remove a shared file.
        foreach (array_unique(array_filter(array_map([self::class, 'normalize'], $old))) as $oldPath) {
            try {
                $variants = [$oldPath, '/'.$oldPath, 'storage/'.$oldPath, '/storage/'.$oldPath];
                $referenced = Pegawai::whereIn('foto_profil', $variants)->exists()
                    || (Schema::hasColumn('users', 'foto') && User::whereIn('foto', $variants)->exists());
                if (! $referenced && $oldPath !== $path) {
                    foreach (self::files($oldPath) as $file) {
                        if (! unlink($file)) {
                            report(new RuntimeException('Foto profil lama gagal dihapus.'));
                        }
                    }
                }
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return $path;
    }
}
