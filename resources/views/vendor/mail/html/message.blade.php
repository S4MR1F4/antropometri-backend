<x-mail::layout>
    {{-- Header --}}
    <x-slot:header>
        <x-mail::header :url="config('app.mobile_app_link_base', config('app.url'))">
            Antropometri Indonesia
        </x-mail::header>
    </x-slot:header>

    {{-- Body --}}
    {!! $slot !!}

    {{-- Subcopy --}}
    @isset($subcopy)
        <x-slot:subcopy>
            <x-mail::subcopy>
                {!! $subcopy !!}
            </x-mail::subcopy>
        </x-slot:subcopy>
    @endisset

    {{-- Footer --}}
    <x-slot:footer>
        <x-mail::footer>
            &copy; {{ date('Y') }} Antropometri Indonesia &mdash; Samrifa Studio Teknologi. Seluruh hak cipta dilindungi.
        </x-mail::footer>
    </x-slot:footer>
</x-mail::layout>
