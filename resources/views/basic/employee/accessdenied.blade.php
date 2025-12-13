<x-app-layout>

    <x-slot name="header">


        @include('basic.nav.navigation')

        @if ($message = Session::get('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative" role="alert">
                <p>{{ $message }}</p>
            </div>
        @endif

    </x-slot>

    <div class="py-6">
        <div class="max-w-full mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">

                    Access Denied !!

                </div>
                <div class="p-6 text-gray-900">

                    your ip address {{ $ip }}


                </div>
                <div class="p-6 text-gray-900">

                    your mac address {{ exec('getmac') }}


                </div>

            </div>
        </div>

</x-app-layout>
