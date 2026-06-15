<footer class="p-2 bg-white dark:bg-gray-800 text-center border-t border-gray-200 dark:border-gray-700">
    {{-- <p class="text-sm">{{ date('Y') }} This site is designed by National Informatics Centre (NIC). <br
        class="md:hidden">
    Content, DATA, Process and Operation owned and maintained by Government of West Bengal.
    </p> --}}

    <p class="w-full text-gray-600/30 dark:text-white/30 text-center">
        {{ env('APP_SERVER') }} . {{ trim(exec('git rev-parse --short HEAD')) }}
    </p>
</footer>