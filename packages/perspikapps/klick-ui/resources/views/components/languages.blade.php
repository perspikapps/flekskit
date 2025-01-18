@props(['class' => null, 'lang' => config('app.locales')])

@isset($lang)
    <x-klick::dropdown @class([$class]) align="bottom">

        <x-slot name="trigger">

            <x-dynamic-component :component="'flag-language-' . App::currentLocale()" class="w-5" />
        </x-slot>

        @foreach ($lang as $code => $name)
            <a href="#" class="inline-flex items-center px-4 py-2">
                <x-dynamic-component :component="'flag-language-' . $code" class="w-5 mr-2" /> {{ __($name) }}
            </a>
        @endforeach

    </x-klick::dropdown>
@endisset
