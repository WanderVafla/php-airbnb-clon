<?php

namespace App\Http\Controllers;

use App\FlashType;
use App\Models\Address;
use App\Models\Apartment;
use App\PhotoStorageError;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class ApartmentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('apartments.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'rooms' => ['required', 'integer', 'min:1', 'max:32767'],
            'price_per_night' => ['required', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'street' => ['required', 'string', 'max:255'],
            'postal_code' => ['required', 'string', 'max:10'],
            'city' => ['required', 'string', 'max:100'],
            'photos' => ['required', 'array', 'max:'.config('apartments.photos.max_files')],
            'photos.*' => [
                'bail',
                'required',
                'image',
                'mimes:'.implode(',', config('apartments.photos.mimes')),
                'max:'.config('apartments.photos.max_size_kb'),
                Rule::dimensions()
                    ->minWidth(config('apartments.photos.min_width'))
                    ->minHeight(config('apartments.photos.min_height')),
            ],
        ], attributes: [
            'photos.*' => __('apartments.validation.photo_attribute'),
        ]);

        $photosDisk = Apartment::photosDisk();
        $freeBytes = disk_free_space(Storage::disk($photosDisk)->path(''));
        $minFreeBytes = config('apartments.photos.min_free_space_mb') * 1024 * 1024;

        if ($freeBytes !== false && $freeBytes < $minFreeBytes) {
            Log::error(PhotoStorageError::NotEnoughDiskSpace->message(), [
                'disk' => $photosDisk,
                'free_bytes' => $freeBytes,
            ]);

            return back()->withInput()->with(FlashType::Error->value, __('apartments.errors.server'));
        }

        /** @var list<string> $storedPhotoPaths */
        $storedPhotoPaths = [];

        try {
            $apartment = DB::transaction(function () use ($request, $data, $photosDisk, &$storedPhotoPaths): Apartment {
                $address = Address::create([
                    'street' => $data['street'],
                    'postal_code' => $data['postal_code'],
                    'city' => $data['city'],
                ]);

                $apartment = $request->user()->apartments()->create([
                    'address_id' => $address->id,
                    'title' => $data['title'],
                    'description' => $data['description'] ?? null,
                    'rooms' => $data['rooms'],
                    'price_per_night' => $data['price_per_night'],
                ]);

                foreach ($request->file('photos', []) as $photo) {
                    $path = $photo->store($apartment->photosDirectory(), $photosDisk);

                    if ($path === false) {
                        throw new RuntimeException(PhotoStorageError::PhotoNotStored->message($apartment->id));
                    }

                    $storedPhotoPaths[] = $path;

                    $apartment->images()->create(['path' => $path]);
                }

                return $apartment;
            });
        } catch (Throwable $exception) {
            // The rollback removes the rows but not the files, so delete them here.
            Storage::disk($photosDisk)->delete($storedPhotoPaths);

            throw $exception;
        }

        return redirect()->route('apartments.show', $apartment)
            ->with(FlashType::Success->value, __('apartments.created'));
    }

    /**
     * Display the specified resource.
     *
     * Placeholder for issue #7: the view only shows "Demo" for now.
     */
    public function show(Apartment $apartment): View
    {
        return view('apartments.show', ['apartment' => $apartment]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Apartment $apartment)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Apartment $apartment)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Apartment $apartment)
    {
        //
    }
}
