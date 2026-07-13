@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full ps-3 pe-4 py-2 border-l-4 border-emerald-400 dark:border-emerald-600 text-start text-base font-medium text-emerald-700 dark:text-emerald-300 bg-gradient-to-r from-emerald-50 to-yellow-50 dark:bg-emerald-900/50 focus:outline-none focus:text-emerald-800 dark:focus:text-emerald-200 focus:bg-emerald-100 dark:focus:bg-emerald-900 focus:border-emerald-700 dark:focus:border-emerald-300 transition duration-150 ease-in-out'
            : 'block w-full ps-3 pe-4 py-2 border-l-4 border-transparent text-start text-base font-medium text-gray-600 dark:text-gray-400 hover:text-emerald-700 dark:hover:text-emerald-200 hover:bg-yellow-50/70 dark:hover:bg-gray-700 hover:border-amber-300 dark:hover:border-gray-600 focus:outline-none focus:text-emerald-700 dark:focus:text-gray-200 focus:bg-yellow-50/70 dark:focus:bg-gray-700 focus:border-amber-300 dark:focus:border-gray-600 transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
