<?php

namespace App\Services;

use App\Http\Requests\PropertyRequest;
use App\Models\Property;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PropertyService
{
    public function save(PropertyRequest $request, ?Property $property = null): Property
    {
        $payloadHash = $request->filled('submission_id')
            ? $this->submissionFingerprint($request)
            : null;
        $stored = [];
        $delete = [];
        try {
            $result = DB::transaction(function () use (
                $request,
                $property,
                &$stored,
                &$delete,
                $payloadHash,
            ) {
                $new = !$property;
                if ($request->filled('submission_id')) {
                    $receipt = DB::table('listing_submissions')
                        ->where('token', $request->input('submission_id'))
                        ->lockForUpdate()
                        ->first();
                    if ($receipt) {
                        if (
                            $receipt->user_id !== $request->user()->id ||
                            ($property && $receipt->property_id !== $property->id)
                        ) {
                            throw ValidationException::withMessages([
                                'submission_id' =>
                                    'Kode pengiriman tidak valid. Buka formulir baru.',
                            ]);
                        }

                        if ($receipt->payload_hash !== $payloadHash) {
                            throw ValidationException::withMessages([
                                'submission_id' =>
                                    'Pengiriman sebelumnya sudah tersimpan, tetapi isian sekarang berbeda. Draft perangkat tetap disimpan. Buka listing di My Listing untuk memperbaruinya.',
                            ]);
                        }

                        return Property::findOrFail($receipt->property_id);
                    }
                }
                if ($property) {
                    $property = Property::whereKey($property->id)->lockForUpdate()->firstOrFail();
                } else {
                    $property = new Property();
                }
                $retained = $new
                    ? 0
                    : $property
                        ->images()
                        ->whereNotIn('id', $request->input('remove_images', []))
                        ->count();
                if ($retained + count($request->file('images', [])) < 1) {
                    throw ValidationException::withMessages([
                        'images' => 'Minimal 1 foto properti wajib diunggah.',
                    ]);
                }
                if (
                    $retained + count($request->file('images', [])) >
                    config('property_images.max_photos')
                ) {
                    throw ValidationException::withMessages([
                        'images' =>
                            'Maksimal 6 foto total per listing. Hapus foto lama sebelum menambah foto baru.',
                    ]);
                }
                $data = $request
                    ->safe()
                    ->except([
                        'submission_id',
                        'photo_order',
                        'images',
                        'facilities',
                        'cover_index',
                        'cover_image_id',
                        'remove_images',
                        'agent_id',
                    ]);
                $data['is_featured'] =
                    $request->user()->role === 'admin'
                        ? $request->boolean('is_featured')
                        : $property->is_featured ?? false;
                $data['published_at'] =
                    $data['status'] === 'active'
                        ? $property->published_at ?? now()
                        : $property->published_at;
                $property->fill($data);
                $property->approval_status = 'approved';
                $property->approval_note = null;
                $property->reviewed_at = null;
                if ($new) {
                    $property->agent_id =
                        $request->user()->role === 'admin'
                            ? $request->integer('agent_id')
                            : $request->user()->id;
                    $property->slug = Str::slug($data['title']) . '-' . Str::lower(Str::random(8));
                    $property->listing_code = 'PENDING-' . Str::uuid();
                }
                if ($request->user()->role === 'admin' && $request->filled('agent_id')) {
                    $property->agent_id = $request->integer('agent_id');
                }
                $property->save();
                if ($new) {
                    $property->listing_code =
                        'GPSBY-' . str_pad($property->id, 6, '0', STR_PAD_LEFT);
                    $property->save();
                }
                if ($request->has('facilities')) {
                    $property->facilities()->sync($request->input('facilities', []));
                }
                foreach (
                    $property->images()->whereIn('id', $request->input('remove_images', []))->get()
                    as $image
                ) {
                    $delete[] = $image->path;
                    $image->delete();
                }
                if ($request->filled('cover_image_id')) {
                    $property->images()->update(['is_cover' => false]);
                    $property
                        ->images()
                        ->whereKey($request->integer('cover_image_id'))
                        ->update(['is_cover' => true]);
                }
                $files = $request->file('images', []);
                $coverIndex = $request->integer('cover_index', 0);
                if (count($files) && $coverIndex >= count($files)) {
                    throw ValidationException::withMessages([
                        'cover_index' => 'Pilihan cover tidak valid.',
                    ]);
                }
                if (count($files)) {
                    $property->images()->update(['is_cover' => false]);
                }
                $newImageIds = [];
                foreach ($files as $i => $file) {
                    $imagePath = app(WebpImageService::class)->store($file, 'properties');
                    $stored[] = $imagePath;
                    $createdImage = $property->images()->create([
                        'path' => $imagePath,
                        'is_cover' => $i === $coverIndex,
                        'sort_order' => $i,
                    ]);
                    $newImageIds[$i] = $createdImage->id;
                }
                if ($request->has('photo_order')) {
                    $order = [];
                    foreach ($request->input('photo_order', []) as $token) {
                        [$kind, $value] = explode(':', $token);
                        $id = $kind === 'new' ? $newImageIds[(int) $value] ?? null : (int) $value;
                        if (
                            !$id ||
                            !$property->images()->whereKey($id)->exists() ||
                            in_array($id, $order, true)
                        ) {
                            throw ValidationException::withMessages([
                                'photo_order' => 'Urutan foto tidak valid.',
                            ]);
                        }
                        $order[] = $id;
                    }
                    if (count($order) !== $property->images()->count()) {
                        throw ValidationException::withMessages([
                            'photo_order' => 'Urutan foto harus mencakup seluruh foto listing.',
                        ]);
                    }
                    foreach ($order as $position => $id) {
                        $property
                            ->images()
                            ->whereKey($id)
                            ->update(['sort_order' => $position, 'is_cover' => $position === 0]);
                    }
                }
                if (!$property->images()->where('is_cover', true)->exists()) {
                    $property
                        ->images()
                        ->first()
                        ?->update(['is_cover' => true]);
                }

                if ($request->filled('submission_id')) {
                    DB::table('listing_submissions')->insert([
                        'token' => $request->input('submission_id'),
                        'payload_hash' => $payloadHash,
                        'user_id' => $request->user()->id,
                        'property_id' => $property->id,
                        'created_at' => now(),
                    ]);
                }

                return $property;
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($stored);
            if (
                $e instanceof QueryException &&
                in_array((string) $e->getCode(), ['23000', '23505'], true) &&
                $request->filled('submission_id')
            ) {
                $receipt = DB::table('listing_submissions')
                    ->where('token', $request->input('submission_id'))
                    ->where('user_id', $request->user()->id)
                    ->first();
                if ($receipt && (!$property || $receipt->property_id === $property->id)) {
                    return Property::findOrFail($receipt->property_id);
                }
            }
            throw $e;
        }
        foreach ($delete as $p) {
            if (!str_starts_with($p, 'seed/')) {
                Storage::disk('public')->delete($p);
            }
        }

        return $result;
    }

    private function submissionFingerprint(PropertyRequest $request): string
    {
        $fields = $request->except(['_token', '_method', 'images']);
        ksort($fields);
        $photos = array_map(
            fn($file) => hash_file('sha256', $file->getRealPath()),
            $request->file('images', []),
        );

        return hash('sha256', serialize([$fields, $photos]));
    }

    public function delete(Property $property): void
    {
        $paths = $property
            ->images()
            ->pluck('path')
            ->filter(fn($p) => !str_starts_with($p, 'seed/'))
            ->all();
        DB::transaction(fn() => $property->delete());
        Storage::disk('public')->delete($paths);
    }
}
