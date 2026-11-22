
<x-app-layout>

    <div class="py-2">
        <div class="flex items-center justify-between mb-2">
            <div>
                <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200">
                    Asset Transfer History
                </h2>
    
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    Asset transfers between sites
                </p>
            </div>
    
            <a href="{{ route('assets.index') }}"
               class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-100 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-600">
                ← Back to Assets
            </a>
        </div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- Flash Message --}}
            @if (session('success'))
                <div class="p-4 text-sm text-green-800 rounded-lg bg-green-50 dark:bg-gray-800 dark:text-green-400">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="p-4 text-sm text-red-800 rounded-lg bg-red-50 dark:bg-gray-800 dark:text-red-400">
                    {{ session('error') }}
                </div>
            @endif

            {{-- Filter --}}
            <div class="bg-white dark:bg-gray-800 shadow-sm rounded-lg">

                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                        Filter History
                    </h3>
                </div>

                <form action="{{ route('assets.transfers.index') }}" method="GET">

                    <div class="p-6 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">

                        {{-- Source Outlet --}}
                        <div>
                            <label for="from_outlet_id"
                                   class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">
                                Source Site
                            </label>

                            <select
                                name="from_outlet_id"
                                id="outletFilter"
                                {{-- onchange="this.form.submit()" --}}

                                class="w-full md:w-64 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                            >
                                <option value="">All Site</option>
        
                                @foreach ($outlets as $outlet)
                                    <option
                                        value="{{ $outlet->id }}"
                                        {{-- {{ (string) $outletId === (string) $outlet->id ? 'selected' : '' }} --}}
                                        {{ request('from_outlet_id') == $outlet->id ? 'selected' : '' }}

                                    >
                                        {{ $outlet->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Destination Outlet --}}
                        <div>
                            <label for="to_outlet_id"
                                   class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">
                                Destination Site
                            </label>
                            <select
                                name="to_outlet_id"
                                id="outletToFilter"
                                {{-- onchange="this.form.submit()" --}}

                                class="w-full md:w-64 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                            >
                                <option value="">All Site</option>
        
                                @foreach ($outlets as $outlet)
                                    <option
                                        value="{{ $outlet->id }}"
                                        {{-- {{ (string) $outletId === (string) $outlet->id ? 'selected' : '' }} --}}
                                        {{ request('to_outlet_id') == $outlet->id ? 'selected' : '' }}

                                    >
                                        {{ $outlet->name }}
                                    </option>
                                @endforeach
                            </select>
                            {{-- <select
                                name="to_outlet_id"
                                id="to_outlet_id"
                                class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">

                                <option value="">All Sites</option>

                                @foreach ($outlets as $outlet)
                                    <option value="{{ $outlet->id }}"
                                        {{ request('to_outlet_id') == $outlet->id ? 'selected' : '' }}>
                                        {{ $outlet->name }}
                                    </option>
                                @endforeach

                            </select> --}}
                        </div>

                        {{-- Tanggal Awal --}}
                        <div>
                            <label for="start_date"
                                   class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">
                                From Date
                            </label>

                            <input
                                type="date"
                                name="start_date"
                                id="start_date"
                                value="{{ request('start_date') }}"
                                class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                        </div>

                        {{-- Tanggal Akhir --}}
                        <div>
                            <label for="end_date"
                                   class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">
                                To Date
                            </label>

                            <input
                                type="date"
                                name="end_date"
                                id="end_date"
                                value="{{ request('end_date') }}"
                                class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                        </div>

                    </div>

                    <div class="flex justify-end gap-2 px-6 pb-6">

                        <a href="{{ route('assets.transfers.index') }}"
                           class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-100 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600">
                            Reset
                        </a>

                        <button type="submit"
                                class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700">
                            Filter
                        </button>

                    </div>

                </form>
            </div>

            {{-- Transfer Table --}}
            <div class="bg-white dark:bg-gray-800 shadow-sm rounded-lg">

                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                        Transfer History
                    </h3>

                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                        Total records on this page: {{ $transfers->count() }}
                    </p>
                </div>

                <div class="overflow-x-auto">

                    <table class="w-full text-sm text-left text-gray-500 dark:text-gray-400">

                        <thead class="text-xs text-center text-gray-700 uppercase bg-gray-50 dark:bg-gray-700 dark:text-gray-300">

                            <tr>
                                <th class="px-6 py-3">No</th>
                                <th class="px-6 py-3">Asset</th>
                                <th class="px-6 py-3">Serial Number</th>
                                <th class="px-6 py-3">Asset Number</th>
                                <th class="px-6 py-3">Source Site</th>
                                <th class="px-6 py-3">Destination Site</th>
                                <th class="px-6 py-3">Transfer Date</th>
                                <th class="px-6 py-3">Description</th>
                                <th class="px-6 py-3">Created at</th>
                                <th class="px-6 py-3">Actions</th>
                            </tr>

                        </thead>

                        <tbody>

                            @forelse ($transfers as $transfer)

                                <tr class="bg-white border-b dark:bg-gray-800 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700">

                                    {{-- No --}}
                                    <td class="px-6 py-4">
                                        {{ $transfers->firstItem() + $loop->index }}
                                    </td>

                                    {{-- Asset --}}
                                    <td class="px-6 py-4">

                                        <p class="font-medium text-gray-900 dark:text-white">
                                            {{ $transfer->asset?->inventory?->device ?? '-' }}
                                        </p>

                                        <p class="text-xs text-gray-500 dark:text-gray-400">
                                            {{ $transfer->asset?->inventory?->brand ?? '-' }}
                                        </p>

                                        {{-- @if ($transfer->asset)
                                            <span class="text-xs text-gray-500">
                                                Asset ID: {{ $transfer->asset->id }}
                                            </span>
                                        @endif --}}

                                    </td>

                                    {{-- Serial Number --}}
                                    <td class="px-6 py-4">
                                        {{ $transfer->asset?->serial_number ?? '-' }}
                                    </td>

                                    {{-- Asset Number --}}
                                    <td class="px-6 py-4">
                                        {{ $transfer->asset?->asset_number ?? '-' }}
                                    </td>

                                    {{-- Source Outlet --}}
                                    <td class="px-6 py-4">
                                        {{ $transfer->fromOutlet?->name ?? '-' }}
                                    </td>

                                    {{-- Destination Outlet --}}
                                    <td class="px-6 py-4">
                                        {{ $transfer->toOutlet?->name ?? '-' }}
                                    </td>

                                    {{-- Transfer Date --}}
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        {{ $transfer->transfer_date?->format('d M Y H:i') ?? '-' }}
                                    </td>

                                    {{-- Description --}}
                                    <td class="px-6 py-4">
                                        <span title="{{ $transfer->description }}">
                                            {{ \Illuminate\Support\Str::limit($transfer->description ?? '-', 40) }}
                                        </span>
                                    </td>

                                    {{-- Creator --}}
                                    <td class="px-6 py-4">
                                        {{ $transfer->creator?->name ?? '-' }}
                                    </td>

                                    {{-- Actions --}}
                                    <td class="px-6 py-4">
                                        <div class="flex text-center gap-2">

                                            @if ($transfer->asset)
                                                <a href="{{ route('assets.show', $transfer->asset) }}"
                                                   class="font-medium text-blue-600 whitespace-nowrap hover:underline dark:text-blue-400">
                                                    Asset Details
                                                </a>
                                                <a href="{{ route('assets.transfers.show', $transfer->id) }}"
                                                   class="font-medium text-blue-600 hover:underline dark:text-blue-400">
                                                    Details
                                                </a>

                                            @else
                                            <span class="text-gray-400">-</span>
                                            @endif
                                            <form action="{{ route('asset-transfers.destroy', $transfer) }}"
                                                method="POST"
                                                onsubmit="return confirm('Are you sure you want to delete this transfer history? The asset will be returned to its previous outlet.')">

                                                @csrf
                                                @method('DELETE')

                                                <button type="submit"
                                                    class="text-red-600 hover:text-red-800 dark:text-red-400 font-medium">
                                                    Delete
                                                </button>
                                            </form>
                                        </div>

                                    </td>

                                </tr>

                            @empty

                                <tr>
                                    <td colspan="9" class="px-6 py-12 text-center">

                                        <div class="flex flex-col items-center gap-2">

                                            <p class="font-medium text-gray-900 dark:text-white">
                                                No Transfer History Yet
                                            </p>

                                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                                Asset transfer records will appear here.
                                            </p>

                                        </div>

                                    </td>
                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

                {{-- Pagination --}}
                @if ($transfers->hasPages())
                    <div class="p-4 border-t border-gray-200 dark:border-gray-700">
                        {{ $transfers->links() }}
                    </div>
                @endif

            </div>

        </div>
    </div>

    
    @push('styles')
        <link href="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/css/tom-select.css" rel="stylesheet">

        <style>
            /* Dropdown utama */
            .ts-wrapper .ts-control {
                background-color: #374151 !important;
                color: #ffffff !important;
                border: 1px solid #4b5563 !important;
                border-radius: 0.5rem;
                padding: 10px 12px;
            }

            /* Input pencarian */
            .ts-wrapper .ts-control input {
                color: #ffffff !important;
            }

            .ts-wrapper .ts-control input::placeholder {
                color: #9ca3af !important;
            }

            /* Daftar pilihan */
            .ts-dropdown {
                background-color: #1f2937 !important;
                color: #ffffff !important;
                border: 1px solid #4b5563 !important;
            }

            /* Setiap pilihan outlet */
            .ts-dropdown .option {
                color: #e5e7eb !important;
                padding: 10px 12px;
            }

            /* Hover pilihan */
            .ts-dropdown .option:hover,
            .ts-dropdown .option.active {
                background-color: #2563eb !important;
                color: #ffffff !important;
            }

            /* Outlet yang sedang dipilih */
            .ts-dropdown .option.selected {
                background-color: #1d4ed8 !important;
                color: #ffffff !important;
            }

            /* Panah dropdown */
            .ts-wrapper.single .ts-control:after {
                border-color: #ffffff transparent transparent transparent !important;
            }
        </style>
    @endpush

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/js/tom-select.complete.min.js"></script>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                new TomSelect('#outletFilter', {
                    create: false,
                    allowEmptyOption: true,
                    placeholder: 'Search outlet name...',
                    searchField: ['text'],
                    maxOptions: 1000,
                    onChange: function (value) {
                        const form = this.input.closest('form');

                        // if (form) {
                        //     form.submit();
                        // }
                    }
                });
            });

            document.addEventListener('DOMContentLoaded', function () {
                new TomSelect('#outletToFilter', {
                    create: false,
                    allowEmptyOption: true,
                    placeholder: 'Search outlet name...',
                    searchField: ['text'],
                    maxOptions: 1000,
                    onChange: function (value) {
                        const form = this.input.closest('form');

                        // if (form) {
                        //     form.submit();
                        // }
                    }
                });
            });
        </script>
    @endpush

</x-app-layout>