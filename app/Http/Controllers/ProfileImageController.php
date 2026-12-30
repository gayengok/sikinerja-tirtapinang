<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Models\User;
use App\Services\ProfilePhotoService;
use Illuminate\Http\Request;

final class ProfileImageController extends Controller
{
    public function __invoke(Request $request, string $kind, int $id)
    {
        // A signed URL is generated only when an authorized view displays an employee avatar.
        // A standalone account avatar is only needed by its owner or the administrator.
        if ($kind === 'pegawai') {
            $path = Pegawai::findOrFail($id)->foto_profil;
        } else {
            abort_unless($request->user()->id === $id || $request->user()->isMaster(), 403);
            $path = User::findOrFail($id)->getRawOriginal('foto');
        }

        $normalized = ProfilePhotoService::normalize($path);
        abort_unless($normalized && hash_equals(substr(hash('sha256', $normalized), 0, 16), (string) $request->query('v')), 404);

        foreach (ProfilePhotoService::files($path) as $file) {
            $info = @getimagesize($file);
            if ($info && in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
                return response()->file($file, [
                    'Content-Type' => $info['mime'],
                    'Cache-Control' => 'private, no-store',
                    'X-Content-Type-Options' => 'nosniff',
                ]);
            }
        }
        abort(404);
    }
}
