<?php

namespace App\Http\Controllers;

use App\ApartmentScope;
use App\FlashType;
use App\Http\Requests\IndexApartmentRequest;
use App\Http\Requests\StoreApartmentRequest;
use App\Models\Address;
use App\Models\Apartment;
use App\PhotoStorageError;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class ApartmentController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * The query parameters (location, scope, sort) are validated by IndexApartmentRequest;
     * the pagination links keep them. A page after the last one (a stale bookmark, or
     * fewer results since) redirects to the last page, keeping the filters.
     */
    public function index(IndexApartmentRequest $request): View|RedirectResponse
    {
        $location = $request->location();
        $scope = $request->scope();
        $sort = $request->sort();

        $apartments = Apartment::query()
            ->with(['address', 'coverImage'])
            ->withBookedToday()
            ->when($location !== null, fn (Builder $query) => $query->inCity($location))
            ->when($scope === ApartmentScope::Mine, fn (Builder $query) => $query->ownedBy($request->user()))
            ->when($scope === ApartmentScope::Booked, fn (Builder $query) => $query->bookedBy($request->user()))
            ->sortedBy($sort)
            ->paginate(config('apartments.list.per_page'))
            ->withQueryString();

        if ($apartments->currentPage() > $apartments->lastPage()) {
            return redirect($apartments->url($apartments->lastPage()));
        }

        return view('apartments.index', [
            'apartments' => $apartments,
            'location' => $location,
            'scope' => $scope,
            'sort' => $sort,
        ]);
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
    public function store(StoreApartmentRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if (! $this->hasEnoughPhotoSpace()) {
            return back()->withInput()->with(FlashType::Error->value, __('apartments.errors.server'));
        }

        $photosDisk = Apartment::photosDisk();

        /** @var list<string> $storedPhotoPaths */
        $storedPhotoPaths = [];

        try {
            $apartment = DB::transaction(function () use ($request, $data, &$storedPhotoPaths): Apartment {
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

                $this->storePhotos($apartment, $request->file('photos', []), $storedPhotoPaths);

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
     * The photos are in upload order, so the first one is the cover of the list card.
     * An unknown id returns 404 (route model binding).
     * ?show=delete opens the delete confirmation dialog: only the owner or an admin
     * (ApartmentPolicy::delete) may open it, anyone else (a guest too) gets 403.
     */
    public function show(Request $request, Apartment $apartment): View
    {
        $isConfirmingDelete = $request->query('show') === 'delete';

        if ($isConfirmingDelete) {
            Gate::authorize('delete', $apartment);
        }

        $apartment->load([
            'address',
            'owner',
            'images' => fn (HasMany $imageQuery) => $imageQuery->orderBy('id'),
            'currentBooking',
            'upcomingBookings',
        ]);

        return view('apartments.show', [
            'apartment' => $apartment,
            'isConfirmingDelete' => $isConfirmingDelete,
        ]);
    }

    /**
     * Show the form for editing the specified resource: the create form, filled with the apartment's data.
     *
     * Only the owner or an admin may open it (ApartmentPolicy::update), anyone else gets 403;
     * a guest is sent to the login page (auth middleware of the route).
     * The address fills its fields; the images are shown as the current photos, in upload order
     * (like on the details page). The other fields of the form are columns of the apartment.
     */
    public function edit(Apartment $apartment): View
    {
        Gate::authorize('update', $apartment);

        $apartment->load([
            'address',
            'images' => fn (HasMany $imageQuery) => $imageQuery->orderBy('id'),
        ]);

        return view('apartments.edit', ['apartment' => $apartment]);
    }

    /**
     * Update the specified resource in storage.
     *
     * Only the owner or an admin may save (ApartmentPolicy::update, in StoreApartmentRequest::authorize),
     * anyone else gets 403. The owner stays the same when an admin edits.
     * The fields and the address are updated in place. The new photos are added to the current ones,
     * and the photos in deleted_photos (images of this apartment only) are deleted; the apartment keeps
     * between one photo and the maximum (StoreApartmentRequest::after).
     * The files of the deleted photos are deleted after the commit, so a failed save never loses a photo;
     * the new files of a failed save are deleted.
     */
    public function update(StoreApartmentRequest $request, Apartment $apartment): RedirectResponse
    {
        $data = $request->validated();
        $newPhotos = $request->file('photos', []);

        if ($newPhotos !== [] && ! $this->hasEnoughPhotoSpace()) {
            return back()->withInput()->with(FlashType::Error->value, __('apartments.errors.server'));
        }

        $photosDisk = Apartment::photosDisk();

        /** @var list<string> $storedPhotoPaths */
        $storedPhotoPaths = [];

        try {
            $deletedPhotoPaths = DB::transaction(function () use ($request, $data, $apartment, $newPhotos, &$storedPhotoPaths): array {
                $apartment->address->update([
                    'street' => $data['street'],
                    'postal_code' => $data['postal_code'],
                    'city' => $data['city'],
                ]);

                $apartment->update([
                    'title' => $data['title'],
                    'description' => $data['description'] ?? null,
                    'rooms' => $data['rooms'],
                    'price_per_night' => $data['price_per_night'],
                ]);

                $deletedImages = $apartment->images()->whereKey($request->deletedPhotoIds())->get();
                $apartment->images()->whereKey($deletedImages->modelKeys())->delete();

                $this->storePhotos($apartment, $newPhotos, $storedPhotoPaths);

                return $deletedImages->pluck('path')->all();
            });
        } catch (Throwable $exception) {
            // The rollback removes the rows but not the files, so delete them here.
            Storage::disk($photosDisk)->delete($storedPhotoPaths);

            throw $exception;
        }

        Storage::disk($photosDisk)->delete($deletedPhotoPaths);

        return redirect()->route('apartments.show', $apartment)
            ->with(FlashType::Success->value, __('apartments.updated'));
    }

    /**
     * Remove the specified resource from storage.
     *
     * Only the owner or an admin may delete the apartment (ApartmentPolicy::delete), anyone else gets 403.
     * The checkbox of the confirmation dialog must be ticked; without it, the user goes back to the dialog
     * with an error.
     * An apartment with an upcoming booking (pending or confirmed, not over yet) is not deleted: the guests
     * still count on it. Otherwise the apartment is deleted with its past and cancelled bookings, its images
     * (cascade), its address and its photo folder. If the folder cannot be deleted, apartments:prune-photos
     * removes it later.
     */
    public function destroy(Request $request, Apartment $apartment): RedirectResponse
    {
        Gate::authorize('delete', $apartment);

        $request->validate(['confirm' => ['accepted']]);

        if ($apartment->upcomingBookings()->exists()) {
            return redirect()->route('apartments.show', $apartment)
                ->with(FlashType::Error->value, __('apartments.errors.has_upcoming_bookings'));
        }

        DB::transaction(function () use ($apartment): void {
            $apartment->bookings()->delete();
            $apartment->delete();
            Address::whereKey($apartment->address_id)->delete();
        });

        Storage::disk(Apartment::photosDisk())->deleteDirectory($apartment->photosDirectory());

        return redirect()->route('apartments.index')
            ->with(FlashType::Success->value, __('apartments.deleted'));
    }

    /**
     * Whether the photos disk has enough free space for new photos (apartments.photos.min_free_space_mb).
     * When it has not, the error is logged for the team; the user only sees a generic message.
     */
    private function hasEnoughPhotoSpace(): bool
    {
        $photosDisk = Apartment::photosDisk();
        $freeBytes = disk_free_space(Storage::disk($photosDisk)->path(''));
        $minFreeBytes = config('apartments.photos.min_free_space_mb') * 1024 * 1024;

        if ($freeBytes !== false && $freeBytes < $minFreeBytes) {
            Log::error(PhotoStorageError::NotEnoughDiskSpace->message(), [
                'disk' => $photosDisk,
                'free_bytes' => $freeBytes,
            ]);

            return false;
        }

        return true;
    }

    /**
     * Store the photos in the apartment's folder and create their images.
     * Each stored path is added to $storedPhotoPaths, so the caller can delete the files if the save fails.
     *
     * @param  array<int, UploadedFile>  $photos
     * @param  list<string>  $storedPhotoPaths
     *
     * @throws RuntimeException when a file cannot be stored
     */
    private function storePhotos(Apartment $apartment, array $photos, array &$storedPhotoPaths): void
    {
        foreach ($photos as $photo) {
            $path = $photo->store($apartment->photosDirectory(), Apartment::photosDisk());

            if ($path === false) {
                throw new RuntimeException(PhotoStorageError::PhotoNotStored->message($apartment->id));
            }

            $storedPhotoPaths[] = $path;

            $apartment->images()->create(['path' => $path]);
        }
    }
}
