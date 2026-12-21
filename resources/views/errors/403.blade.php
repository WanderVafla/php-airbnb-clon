{{--
    403 page, for every 403 of the app: a user who is not an admin on the admin pages, a user who
    is not the owner on an apartment's edit page, and so on. Template: components/errors/page.
--}}
<x-errors.page
    :code="403"
    :title="__('errors.forbidden.title')"
    :heading="__('errors.forbidden.heading')"
    :text="__('errors.forbidden.text')"
    :links="[
        ['url' => route('home'), 'label' => __('errors.go_home')],
    ]"
/>
