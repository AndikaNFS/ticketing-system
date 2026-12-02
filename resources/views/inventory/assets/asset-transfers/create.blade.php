<x-app-layout>

    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200">
                    Transfer Asset
                </h2>

                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    Move this asset to another outlet
                </p>
            </div>

            <a href="{{ route('assets.show', $asset) }}"
               class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-100 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-600">
                ← Back
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">

            @if ($errors->any())
                <div class="p-4 mb-6 text-sm text-red-800 rounded-lg bg-red-50 dark:bg-gray-800 dark:text-red-400">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Asset Information --}}
            <div class="mb-6 bg-white dark:bg-gray-800 shadow-sm rounded-lg">

                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                        Asset Information
                    </h3>
                </div>

                <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">

                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            Device
                        </p>

                        <p class="mt-1 font-medium text-gray-900 dark:text-white">
                            {{ $asset->inventory->device }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            Merk
                        </p>

                        <p class="mt-1 font-medium text-gray-900 dark:text-white">
                            {{ $asset->inventory->brand ?? '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            Category
                        </p>

                        <p class="mt-1 font-medium text-gray-900 dark:text-white">
                            {{ $asset->inventory->category->name ?? '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            Serial Number
                        </p>

                        <p class="mt-1 font-medium text-gray-900 dark:text-white">
                            {{ $asset->serial_number ?? '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            Asset Number
                        </p>

                        <p class="mt-1 font-medium text-gray-900 dark:text-white">
                            {{ $asset->asset_number ?? '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            Status
                        </p>

                        <p class="mt-1 font-medium text-gray-900 dark:text-white">
                            {{ $asset->status }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            Source Outlet
                        </p>

                        <p class="mt-1 font-medium text-gray-900 dark:text-white">
                            {{ $asset->outlet->name }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            Area
                        </p>

                        <p class="mt-1 font-medium text-gray-900 dark:text-white">
                            {{ $asset->outlet->area ?? '-' }}
                        </p>
                    </div>

                </div>
            </div>

            {{-- Form Transfer --}}
            <div class="bg-white dark:bg-gray-800 shadow-sm rounded-lg">

                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                        Form Transfer
                    </h3>
                </div>

                <form action="{{ route('assets.asset-transfers.store', $asset) }}"
                      method="POST">

                    @csrf

                    <div class="p-6 space-y-6">

                        {{-- Source Outlet --}}
                        <div>
                            <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">
                                Source Outlet
                            </label>

                            <input
                                type="text"
                                value="{{ $asset->outlet->name }}"
                                readonly
                                class="bg-gray-100 border border-gray-300 text-gray-900 text-sm rounded-lg block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300"
                            >
                        </div>

                        {{-- Destination Outlet --}}
                        <div>
                            <label for="to_outlet_id"
                                   class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">
                                Destination Outlet
                            </label>

                            <select
                                {{-- id="to_outlet_id" --}}
                                name="to_outlet_id"
                                id="outletFilter"
                                required
                                class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">

                                <option value="">
                                     Select Destination Outlet 
                                </option>

                                @foreach ($outlets as $outlet)
                                    <option
                                        value="{{ $outlet->id }}"
                                        {{ old('to_outlet_id') == $outlet->id ? 'selected' : '' }}>

                                        {{ $outlet->name }} - {{ $outlet->area }}

                                    </option>
                                @endforeach

                            </select>

                            @error('to_outlet_id')
                                <p class="mt-1 text-sm text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        {{-- Transfer Date --}}
                        <div>
                            <label for="transfer_date"
                                   class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">
                                Transfer Date and Time
                            </label>

                            <input
                                type="datetime-local"
                                id="transfer_date"
                                name="transfer_date"
                                value="{{ old('transfer_date', now()->format('Y-m-d\TH:i')) }}"
                                required
                                class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                            >

                            @error('transfer_date')
                                <p class="mt-1 text-sm text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        {{-- Description --}}
                        <div>
                            <label for="description"
                                   class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">
                                Description
                            </label>

                            <textarea
                                id="description"
                                name="description"
                                rows="4"
                                placeholder="Example: Moving a PC due to outlet operational needs."
                                class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                            >{{ old('description') }}</textarea>

                            @error('description')
                                <p class="mt-1 text-sm text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                    </div>

                    <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-gray-200 dark:border-gray-700">

                        <a href="{{ route('assets.show', $asset) }}"
                           class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-100 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600">
                            Cancel
                        </a>

                        <button
                            type="submit"
                            onclick="return confirm('Are you sure you want to transfer this asset?')"
                            class="px-5 py-2.5 text-sm font-medium text-white bg-green-600 rounded-lg hover:bg-green-700">

                            Transfer Asset

                        </button>

                    </div>

                </form>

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