{{--
    500 page, for an unexpected server error. The details of the error are never shown.
    Without the menu: it needs the signed-in user and the session, and they may be the reason
    of the error (for example the database is down). Template: components/errors/page.
--}}
<x-errors.page
    :code="500"
    :title="__('errors.server_error.title')"
    :heading="__('errors.server_error.heading')"
    :text="__('errors.server_error.text')"
    :links="[
        ['url' => route('home'), 'label' => __('errors.go_home')],
    ]"
    :menu="false"
/>
