<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center px-4 py-2 bg-white/95 dark:bg-gray-800 border border-emerald-100 dark:border-gray-500 rounded-md font-semibold text-xs text-emerald-700 dark:text-gray-300 uppercase tracking-widest shadow-sm shadow-amber-100/60 hover:bg-emerald-50 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:ring-offset-2 dark:focus:ring-offset-gray-800 disabled:opacity-25 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
