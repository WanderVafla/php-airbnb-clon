{{--
    404 page, for every page that does not exist: an unknown address, or an apartment that was deleted
    or never existed. Follows the 404 mockup (docs/wireframes/08-not-found.png), with a general text
    because it shows for any page. Template: components/errors/page.
--}}
<x-errors.page
    :code="404"
    :title="__('errors.not_found.title')"
    :heading="__('errors.not_found.heading')"
    :text="__('errors.not_found.text')"
    :links="[
        ['url' => route('apartments.index'), 'label' => __('errors.browse_apartments')],
        ['url' => route('home'), 'label' => __('errors.go_home')],
    ]"
/>
