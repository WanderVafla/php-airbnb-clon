{{--
    419 page, for a form sent after the session expired (the CSRF token is no longer valid),
    for example a booking page left open too long. The main button goes back to the page of the form.
    Template: components/errors/page.
--}}
<x-errors.page
    :code="419"
    :title="__('errors.page_expired.title')"
    :heading="__('errors.page_expired.heading')"
    :text="__('errors.page_expired.text')"
    :links="[
        ['url' => url()->previous(route('home')), 'label' => __('errors.go_back')],
        ['url' => route('home'), 'label' => __('errors.go_home')],
    ]"
/>
