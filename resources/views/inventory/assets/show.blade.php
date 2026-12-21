<x-app-layout>

    <div class="py-2">
        <div class="flex items-center justify-between mb-3">
            <div>
                <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200">
                    Asset Details
                </h2>

                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    Complete asset information
                </p>
            </div>

            @php
                $isWarehouse = in_array($asset->outlet_id, [22, 23, 24]);
            @endphp

            <a href="{{ $isWarehouse
                    ? route('assets.warehouse', $asset->outlet_id)
                    : route('assets.outlet', $asset->outlet_id) }}"
                class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-100 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-600 dark:hover:bg-gray-700">

                ← Back
            </a>
        </div>
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if (session('success'))
                <div role="status" class="rounded-lg bg-green-100 text-green-800 p-4">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div role="alert" class="rounded-lg bg-red-100 text-red-800 p-4">{{ session('error') }}</div>
            @endif
            {{-- Asset Information --}}
            <div class="bg-white dark:bg-gray-800 shadow-sm rounded-lg">

                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                    <div class="flex items-center justify-between">

                        <div>
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                                {{ $asset->inventory->device }}
                            </h3>

                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                {{ $asset->inventory->brand ?? '-' }}
                            </p>
                        </div>

                        <a href="{{ route('assets.edit', $asset) }}"
                           class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700">
                            Edit Asset
                        </a>

                    </div>
                </div>

                <div class="p-6">

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                        {{-- Device --}}
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                Device
                            </p>

                            <p class="mt-1 font-medium text-gray-900 dark:text-white">
                                {{ $asset->inventory->device }}
                            </p>
                        </div>

                        {{-- Brand --}}
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                Merk
                            </p>

                            <p class="mt-1 font-medium text-gray-900 dark:text-white">
                                {{ $asset->inventory->brand ?? '-' }}
                            </p>
                        </div>

                        {{-- Type --}}
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                Type
                            </p>

                            <p class="mt-1 font-medium text-gray-900 dark:text-white">
                                {{ $asset->inventory->type ?? '-' }}
                            </p>
                        </div>

                        {{-- Category --}}
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                Category
                            </p>

                            <p class="mt-1 font-medium text-gray-900 dark:text-white">
                                {{ $asset->inventory->category->name ?? '-' }}
                            </p>
                        </div>

                        {{-- Serial Number --}}
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                Serial Number
                            </p>

                            <p class="mt-1 font-medium text-gray-900 dark:text-white">
                                {{ $asset->serial_number ?? '-' }}
                            </p>
                        </div>

                        {{-- Asset Number --}}
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                Asset Number
                            </p>

                            <p class="mt-1 font-medium text-gray-900 dark:text-white">
                                {{ $asset->asset_number ?? '-' }}
                            </p>
                        </div>

                        {{-- Status --}}
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                Status
                            </p>

                            @php
                                $statusClass = match ($asset->status) {
                                    'Available' => 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300',
                                    'In Use' => 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-300',
                                    'Repair' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-300',
                                    'Broken' => 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-300',
                                    'Lost' => 'bg-orange-100 text-orange-800 dark:bg-orange-900 dark:text-orange-300',
                                    'Disposed' => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
                                    default => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
                                };
                            @endphp

                            <span class="inline-flex mt-1 px-2.5 py-1 text-xs font-medium rounded-full {{ $statusClass }}">
                                {{ $asset->status }}
                            </span>
                        </div>

                        {{-- Site --}}
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                Site
                            </p>

                            <p class="mt-1 font-medium text-gray-900 dark:text-white">
                                {{ $asset->outlet->name ?? '-' }}
                            </p>
                        </div>

                        {{-- Area --}}
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                Area
                            </p>

                            <p class="mt-1 font-medium text-gray-900 dark:text-white">
                                {{ $asset->outlet->area ?? '-' }}
                            </p>
                        </div>

                        {{-- Placement --}}
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                Placement
                            </p>

                            <p class="mt-1 font-medium text-gray-900 dark:text-white">
                                {{ $asset->placement ?? '-' }}
                            </p>
                        </div>

                        {{-- Assigned User --}}
                        {{-- <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                Assigned User
                            </p>

                            <p class="mt-1 font-medium text-gray-900 dark:text-white">
                                {{ $asset->assigned_user_name ?? '-' }}
                            </p>
                        </div> --}}

                        {{-- Entry Date --}}
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                Entry Date
                            </p>

                            <p class="mt-1 font-medium text-gray-900 dark:text-white">
                                {{ $asset->entry_date?->format('Y-m-d') ?? '-' }}
                            </p>
                        </div>


                    </div>
                    <div class="mt-6">

                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            Description
                        </p>

                        <div class="mt-2 p-4 rounded-lg bg-gray-50 dark:bg-gray-700">

                            <p class="text-gray-900 dark:text-gray-200 whitespace-pre-line">
                                {{ $asset->description ?? '-' }}
                            </p>

                        </div>

                    </div>

                </div>
            </div>


            {{-- Inventory Information --}}
            <div class="bg-white dark:bg-gray-800 shadow-sm rounded-lg">

                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                        Inventory Induk
                    </h3>
                </div>

                <div class="p-6">

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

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
                                Quantity Inventory
                            </p>

                            <p class="mt-1 font-medium text-gray-900 dark:text-white">
                                {{ $asset->inventory->quantity }}
                            </p>
                        </div>

                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                Source Site
                            </p>

                            <p class="mt-1 font-medium text-gray-900 dark:text-white">
                                {{ $asset->inventory->sourceOutlet->name ?? '-' }}
                            </p>
                        </div>

                    </div>

                </div>
            </div>


            <x-inventory-asset-history :asset="$asset" />

            @include('inventory.assets.asset-photos', ['managePhotos' => false])

        </div>
    </div>

</x-app-layout>
