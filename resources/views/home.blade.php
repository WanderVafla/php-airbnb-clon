<x-layouts.app>
    <div class="mx-auto w-full max-w-6xl px-4 py-10">
        <section class="rounded-xl border border-dashed border-stone-400 bg-stone-200 px-6 py-14 text-center">
            <h1 class="text-4xl font-bold">Find a place to stay</h1>
            <p class="mt-4 text-lg text-stone-600">Book apartments from local hosts.</p>

            <form method="GET" action="{{ url('/apartments') }}" class="mx-auto mt-6 flex max-w-xl flex-col gap-3 sm:flex-row">
                <label for="search" class="sr-only">Destination</label>
                <input
                    id="search"
                    name="search"
                    type="search"
                    placeholder="Where are you going?"
                    class="min-w-0 grow rounded-md border border-stone-400 bg-white px-4 py-3 focus:border-blue-600 focus:outline-2 focus:outline-blue-600/30"
                >
                <button type="submit" class="rounded-md bg-blue-600 px-6 py-3 font-semibold text-white hover:bg-blue-700">
                    Search
                </button>
            </form>
        </section>
    </div>
</x-layouts.app>
