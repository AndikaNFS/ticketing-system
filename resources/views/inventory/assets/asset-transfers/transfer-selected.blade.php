<x-app-layout>
<div class="container mx-auto px-4 py-6">

    <div class="mb-6">
        <a href="{{ url()->previous() }}"
           class="text-sm text-blue-600 hover:underline">
            ← Back
        </a>

        <h2 class="text-xl font-semibold mt-3 text-gray-800 dark:text-white">
            Transfer Selected Assets
        </h2>
        <p class="text-sm text-gray-500 mt-1">
            Review selected assets before transferring to another outlet.
        </p>
    </div>

    {{-- Transfer Form --}}
    <div class="bg-white text-gray-800 dark:text-gray-300 dark:bg-gray-800 rounded-lg shadow p-6">

        {{-- Source Outlet --}}
        <div class="mb-5">
            <label class="block text-sm font-medium mb-2">
                Source Site
            </label>

            <input type="text"
                   value="{{ $sourceOutlet->name }}"
                   readonly
                   class="w-full rounded-lg border-gray-300 bg-gray-100 dark:bg-gray-700">
        </div>

        {{-- Destination Outlet --}}
        <div class="mb-5">
            <label class="block text-sm font-medium mb-2">
                Destination Site
            </label>

            <select id="destination_outlet_id"
                    name="to_outlet_id"
                    class="w-full rounded-lg text-gray-800 border-gray-300"
                    required>
                <option value=""> Select Destination Site </option>

                @foreach ($outlets as $outlet)
                    <option value="{{ $outlet->id }}">
                        {{ $outlet->name }}
                    </option>
                @endforeach
            </select>
        </div>

        {{-- Transfer Date --}}
        <div class="mb-5">
            <label class="block text-sm font-medium mb-2">
                Transfer Date
            </label>

            <input type="datetime-local"
                    id="transfer_date"
                    name ="transfer_date"
                   value="{{ now()->format('Y-m-d\TH:i') }}"
                   class="w-full rounded-lg text-gray-800 border-gray-300">
        </div>

        {{-- Description --}}
        <div class="mb-5">
            <label class="block text-sm font-medium mb-2">
                Description
            </label>

            <textarea id="description"
                        name="description"
                      rows="3"
                      class="w-full rounded-lg text-black border-gray-300"
                      placeholder="Optional transfer description"></textarea>
        </div>

        {{-- Selected Assets --}}
        <div class="mt-8">
            <h3 class="text-lg font-semibold mb-3">
                Selected Assets ({{ $assets->count() }})
            </h3>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-100 dark:bg-gray-700">
                        <tr>
                            <th class="px-4 py-3">No</th>
                            <th class="px-4 py-3">Asset Number</th>
                            <th class="px-4 py-3">Serial Number</th>
                            <th class="px-4 py-3">Device</th>
                            <th class="px-4 py-3">Merk</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($assets as $asset)
                            <tr class="border-b dark:border-gray-700">
                                <td class="px-4 py-3">
                                    {{ $loop->iteration }}
                                </td>

                                <td class="px-4 py-3">
                                    {{ $asset->asset_number ?? '-' }}
                                </td>

                                <td class="px-4 py-3">
                                    {{ $asset->serial_number ?? '-' }}
                                </td>

                                <td class="px-4 py-3">
                                    {{ $asset->inventory->device ?? '-' }}
                                </td>

                                <td class="px-4 py-3">
                                    {{ $asset->inventory->brand ?? '-' }}
                                </td>

                                <td class="px-4 py-3">
                                    {{ $asset->status }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Action --}}
        <div class="flex justify-end gap-3 mt-6">
            <a href="{{ url()->previous() }}"
               class="px-4 py-2 rounded-lg border text-sm">
                Cancel
            </a>

            <button type="button"
                    id="confirmTransferButton"
                    class="px-4 py-2 rounded-lg bg-green-700 hover:bg-green-800 text-white text-sm">
                Confirm Transfer
            </button>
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

<script src="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/js/tom-select.complete.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    // =========================================
    // Initialize Tom Select - Destination Outlet
    // =========================================
    const destinationSelect = document.getElementById('destination_outlet_id');

    if (destinationSelect) {
        new TomSelect(destinationSelect, {
            create: false,
            allowEmptyOption: true,
            placeholder: 'Search outlet name...',
            searchField: ['text'],
            maxOptions: 1000,
        });
    }


    // =========================================
    // Confirm Transfer
    // =========================================
    const confirmButton = document.getElementById('confirmTransferButton');

    confirmButton?.addEventListener('click', function () {

        const destination = destinationSelect?.value;
        const transferDate = document.getElementById('transfer_date')?.value;
        const description = document.getElementById('description')?.value;

        // Validate destination outlet
        if (!destination) {
            alert('Please select a destination outlet.');
            destinationSelect?.focus();
            return;
        }

        // Validate transfer date
        if (!transferDate) {
            alert('Please select a transfer date.');
            document.getElementById('transfer_date')?.focus();
            return;
        }

        // Confirmation
        if (!confirm('Are you sure you want to transfer these assets?')) {
            return;
        }

        // Create POST form
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = "{{ route('asset-transfers.store-selected') }}";

        // CSRF Token
        const csrf = document.createElement('input');
        csrf.type = 'hidden';
        csrf.name = '_token';
        csrf.value = "{{ csrf_token() }}";
        form.appendChild(csrf);


        // Selected Asset IDs from Blade
        const selectedAssetIds = @json($assets->pluck('id')->values());

        selectedAssetIds.forEach(id => {
            const assetInput = document.createElement('input');
            assetInput.type = 'hidden';
            assetInput.name = 'asset_ids[]';
            assetInput.value = id;
            form.appendChild(assetInput);
        });


        // Destination Outlet
        const destinationInput = document.createElement('input');
        destinationInput.type = 'hidden';
        destinationInput.name = 'to_outlet_id';
        destinationInput.value = destination;
        form.appendChild(destinationInput);


        // Transfer Date
        const dateInput = document.createElement('input');
        dateInput.type = 'hidden';
        dateInput.name = 'transfer_date';
        dateInput.value = transferDate;
        form.appendChild(dateInput);


        // Description
        const descriptionInput = document.createElement('input');
        descriptionInput.type = 'hidden';
        descriptionInput.name = 'description';
        descriptionInput.value = description;
        form.appendChild(descriptionInput);


        // Submit
        document.body.appendChild(form);
        form.submit();

    });

});
</script>
</x-app-layout>