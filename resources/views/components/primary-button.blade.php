<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center px-4 py-2 bg-emerald-600 dark:bg-emerald-500 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest shadow-sm shadow-emerald-200/70 hover:bg-emerald-700 dark:hover:bg-emerald-400 focus:bg-emerald-700 dark:focus:bg-emerald-400 active:bg-emerald-800 dark:active:bg-emerald-300 focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
