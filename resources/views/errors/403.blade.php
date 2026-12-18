{{--
    403 page, for every 403 of the app: a user who is not an admin on the admin pages, a user who
    is not the owner on an apartment's edit page, and so on. Same look as the 404 mockup, with a link back home.
    Texts: lang/en/errors.php.
--}}
<x-layouts.app :title="__('errors.forbidden.title')">
    <div class="mx-auto flex w-full max-w-160 grow flex-col items-center justify-center gap-4 px-4 py-20 text-center sm:px-6">
        <span class="text-8xl leading-none font-bold text-stone-400">403</span>
        <h1 class="text-[28px] font-bold">{{ __('errors.forbidden.heading') }}</h1>
        <p class="leading-relaxed text-stone-600">{{ __('errors.forbidden.text') }}</p>
        <a
            href="{{ route('home') }}"
            class="mt-2 inline-flex min-h-11 items-center rounded-md bg-blue-600 px-4.5 font-semibold text-white hover:bg-blue-700"
        >{{ __('errors.go_home') }}</a>
    </div>
</x-layouts.app>
