{{-- Use once per page. Replace the existing search form. --}}
<form method="GET"
      action="{{ url()->current() }}"
      class="w-full min-w-0"
      data-asset-search>

    {{-- Pertahankan filter aktif --}}
    @foreach (['category_id', 'source_outlet_id', 'outlet_id', 'per_page'] as $key)

        @if (request()->filled($key) && is_scalar(request($key)))
            <input type="hidden"
                   name="{{ $key }}"
                   value="{{ request($key) }}">
        @endif

    @endforeach

    <div class="flex w-full items-center gap-2">

        {{-- Search Input --}}
        <input
            type="text"
            id="assetSearch"
            name="search"
            value="{{ $search ?? request('search', '') }}"
            placeholder="Serial Number / Asset Number..."
            class="h-11 w-full min-w-0 flex-1
                   rounded-lg border-gray-300
                   bg-white px-3 text-base text-gray-900
                   placeholder:text-gray-400
                   focus:border-blue-500 focus:ring-blue-500
                   md:text-sm
                   dark:border-gray-600 dark:bg-gray-700
                   dark:text-white dark:placeholder:text-gray-400"
        >

        {{-- Search Button --}}
        <button
            type="submit"
            title="Search Asset"
            aria-label="Search Asset"
            class="inline-flex h-11 w-11 shrink-0
                   items-center justify-center
                   rounded-lg bg-blue-600 text-white
                   transition-colors duration-200
                   hover:bg-blue-700
                   focus:ring-4 focus:ring-blue-300"
        >
            <svg class="h-5 w-5"
                 xmlns="http://www.w3.org/2000/svg"
                 fill="none"
                 viewBox="0 0 24 24"
                 stroke="currentColor"
                 stroke-width="2">

                <circle cx="10" cy="10" r="7"/>

                <path stroke-linecap="round"
                      d="m15 15 6 6"/>
            </svg>
        </button>

        {{-- Scan Barcode - Mobile Only --}}
        <button
            type="button"
            data-scan
            title="Scan Barcode"
            aria-label="Scan Barcode"
            class="inline-flex h-11 w-11 shrink-0
                   items-center justify-center
                   rounded-lg bg-emerald-600 text-white
                   transition-colors duration-200
                   hover:bg-emerald-700
                   focus:ring-4 focus:ring-emerald-300
                   md:hidden"
        >
            <svg class="h-6 w-6"
                 xmlns="http://www.w3.org/2000/svg"
                 fill="none"
                 viewBox="0 0 24 24"
                 stroke="currentColor"
                 stroke-width="1.8"
                 stroke-linecap="round">

                <path d="M3 7V3h4m10 0h4v4
                         M3 17v4h4m10 0h4v-4
                         M6 8v8m4-8v8m3-8v8m5-8v8"/>
            </svg>
        </button>

    </div>

</form>
<dialog id="asset-camera" aria-labelledby="asset-camera-title"
    class="m-auto w-11/12 max-w-md rounded-2xl bg-white p-4 text-gray-900 backdrop:bg-black/70 dark:bg-gray-800 dark:text-white">
    <h2 id="asset-camera-title" class="text-lg font-semibold">Scan asset</h2>
    <p role="status" class="my-3 text-sm"></p>
    <div id="asset-reader" class="w-full overflow-hidden rounded-lg"></div>
    <button type="button" class="mt-4 w-full rounded-lg bg-slate-700 py-3 text-white">Close camera</button>
</dialog>
