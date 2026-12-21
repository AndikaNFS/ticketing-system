<x-app-layout>

    {{-- <x-slot name="header">

        
    </x-slot> --}}
    
    
    <div class="py-6">
        <div class="flex items-center justify-between mb-3">
    
            <div>
    
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200">
                    Asset - {{ $outlet->name }}
                </h2>
    
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    Assets located at this site
                </p>
    
            </div>
    
            <a
                href="{{ route('assets.create', $outlet) }}"
                class="inline-flex items-center px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700"
            >
                + Add Asset
            </a>

        </div>

        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">



            <div class="bg-white dark:bg-gray-800 shadow-sm rounded-lg">

                <div class="p-6">

                    {{-- Outlet Information --}}
                    <div class="mb-6 p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

                            <div>
                                <p class="text-xs text-gray-500">
                                    Site
                                </p>

                                <p class="font-semibold text-gray-900 dark:text-white">
                                    {{ $outlet->name }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-500">
                                    Area
                                </p>

                                <p class="font-semibold text-gray-900 dark:text-white">
                                    {{ $outlet->area ?? '-' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-500">
                                    Total Asset
                                </p>

                                <p class="font-semibold text-blue-600">
                                    {{ $outlet->assets()->count() }}
                                </p>
                            </div>

                        </div>

                    </div>

                    



                    {{-- Back --}}
                    
                    <div class="w-full mb-5 space-y-4">

                        {{-- Top Toolbar --}}
                        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">

                            {{-- Back --}}
                            <div>
                                <a href="{{ route('assets.index') }}"
                                class="inline-flex items-center gap-2 text-sm font-medium
                                        text-blue-600 hover:text-blue-800 dark:text-blue-400">
                                    <i class="fa-solid fa-arrow-left"></i>
                                    Back to Site List
                                </a>
                            </div>

                            {{-- Selected Action --}}
                            <div class="relative w-full lg:w-auto">

                                <button id="multiLevelDropdownButton"
                                        data-dropdown-toggle="multi-dropdown"
                                        type="button"
                                        class="inline-flex w-full lg:w-auto items-center justify-center
                                            gap-2 rounded-lg border border-gray-300 font-bold font-sans
                                            bg-white px-3 py-2.5 text-sm
                                            dark:border-gray-600 dark:bg-gray-700 dark:text-white">

                                    Action
                                    <svg class="w-4 h-4 ms-1.5 -me-0.5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19 9-7 7-7-7"/></svg>
                                </button>

                                {{-- Dropdown --}}
                                <div id="multi-dropdown"
                                    class="z-30 hidden w-full lg:w-52 rounded-lg
                                            border border-gray-200 bg-white shadow-lg
                                            dark:border-gray-600 dark:bg-gray-700">

                                    <ul class=" text-sm text-gray-700
                                            dark:text-gray-200">

                                        {{-- Export --}}
                                        <li>
                                            <button id="doubleDropdownButton"
                                                    data-dropdown-toggle="doubleDropdown"
                                                    data-dropdown-placement="right-start"
                                                    type="button"
                                                    class="flex w-full items-center justify-between
                                                        rounded-lg px-3 py-2.5
                                                        hover:bg-gray-100 dark:hover:bg-gray-600">

                                                <span>
                                                    <i class="fa-solid fa-file-export mr-2"></i>
                                                    Export
                                                </span>
                                                <svg class="h-4 w-4 ms-auto rtl:rotate-180" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 5 7 7-7 7"/></svg>
                                            </button>

                                            <div id="doubleDropdown"
                                                class="z-40 hidden w-36 rounded-lg
                                                        border border-gray-200 bg-white shadow-lg
                                                        dark:border-gray-600 dark:bg-gray-700">

                                                <ul class="p-2 space-y-1 text-sm">

                                                    <li>
                                                        <a href="{{ route('assets.outlet.export', array_merge(
                                                            ['outlet' => $outlet->id],
                                                            request()->only(['category_id', 'search'])
                                                        )) }}"
                                                        class="block rounded-lg px-3 py-2
                                                                hover:bg-gray-100 hover:text-green-600
                                                                dark:hover:bg-gray-600">
                                                            <i class="fa-solid fa-file-excel mr-2"></i>
                                                            Excel
                                                        </a>
                                                    </li>

                                                    <li>
                                                        <a href="{{ route('assets.outlet.export-pdf', array_merge(
                                                            ['outlet' => $outlet->id],
                                                            request()->only(['category_id', 'source_outlet_id', 'search'])
                                                        )) }}"
                                                        class="block rounded-lg px-3 py-2
                                                                hover:bg-gray-100 hover:text-green-600
                                                                dark:hover:bg-gray-600">
                                                            <i class="fa-solid fa-file-pdf mr-2"></i>
                                                            PDF
                                                        </a>
                                                    </li>

                                                </ul>
                                            </div>
                                        </li>

                                        <li>
                                            <button type="button"
                                                    onclick="document.getElementById('importPhotoModal').classList.remove('hidden')"
                                                    class="flex w-full items-center rounded-lg px-3 py-2.5
                                                        hover:bg-gray-100 dark:hover:bg-gray-600">

                                                <i class="fa-solid fa-images mr-2"></i>
                                                Import Foto
                                            </button>
                                        </li>
                                        <div class="w-full p-2 bg-gray-400  text-center">
                                            <span class=" text-sm text-gray-900 ">Selected Action</span>

                                        </div>

                                        <li>
                                            <button type="button"
                                                    id="printSelectedAssets"
                                                    class="flex w-full items-center rounded-lg px-3 py-2.5
                                                        hover:bg-gray-100 dark:hover:bg-gray-600">

                                                <i class="fa-solid fa-barcode mr-2"></i>
                                                Print Barcode
                                            </button>
                                        </li>

                                        <li>
                                            <button type="button"
                                                    id="transferSelectedAssets"
                                                    class="flex w-full items-center rounded-lg px-3 py-2.5
                                                        hover:bg-gray-100 dark:hover:bg-gray-600">

                                                <i class="fa-solid fa-right-left mr-2"></i>
                                                Transfer Asset
                                            </button>
                                        </li>

                                    </ul>
                                </div>
                            </div>
                        </div>

                        {{-- Filter & Search --}}
                        <div class="">

                            {{-- Category Filter --}}
                            @php
                                $isWarehouse = request()->routeIs('assets.warehouse');
                            @endphp
                            <form action="{{ $isWarehouse
                                    ? route('assets.warehouse', $outlet->id)
                                    : route('assets.outlet', $outlet->id) }}" 
                                    method="GET" class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3">
                                <div class="">
                                    <select name="category_id"
                                        onchange="this.form.submit()"
                                        class="w-full rounded-lg px-4 py-2.5 border-gray-300
                                            bg-white text-sm
                                            dark:border-gray-600 dark:bg-gray-700 dark:text-white">

                                    <option value="">All Category</option>

                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}"
                                            {{ request('category_id') == $category->id ? 'selected' : '' }}>
                                            {{ $category->name }}
                                        </option>
                                    @endforeach

                                </select>

                                </div>
                                <select
                                    name="source_outlet_id"
                                    onchange="this.form.submit()"
                                    class="w-full rounded-lg px-4 py-2.5 border-gray-300
                                        bg-white text-sm
                                        dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                >
                                    <option value="">All Source Site</option>

                                    @foreach ($sourceOutlets as $sourceOutlet)
                                        <option
                                            value="{{ $sourceOutlet->id }}"
                                            {{ request('source_outlet_id') == $sourceOutlet->id ? 'selected' : '' }}
                                        >
                                            {{ $sourceOutlet->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="flex w-full gap-2">
    
                                    <input type="text"
                                        name="search"
                                        value="{{ $search ?? '' }}"
                                        placeholder="Search Asset Number, Serial Number, Device..."
                                        class="min-w-0 flex-1 rounded-lg border border-gray-300
                                                bg-white  text-sm
                                                dark:border-gray-600 dark:bg-gray-700
                                                dark:text-white">
    
                                    <button type="submit"
                                            class="inline-flex shrink-0 items-center justify-center
                                                rounded-lg bg-blue-600 px-4 py-2.5
                                                text-white hover:bg-blue-700">
    
                                        <svg class="w-6 h-6 text-gray-800 dark:text-white" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
                                        <path stroke="currentColor" stroke-linecap="round" stroke-width="2" d="m21 21-3.5-3.5M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z"/>
                                        </svg>
    
                                    </button>
    
                                    @if ($search)
                                        <a href="{{ $isWarehouse
                                    ? route('assets.warehouse', $outlet->id)
                                    : route('assets.outlet', $outlet->id) }}"
                                        class="inline-flex shrink-0 items-center justify-center
                                                rounded-lg bg-gray-500 px-4 py-2.5
                                                text-sm text-white hover:bg-gray-600">
                                            Reset
                                        </a>
                                    @endif
    
                                </div>
                            </form>

                        </div>

                    </div>


                    @if (session('success'))
                        <div class="p-4 mb-4 text-sm text-green-800 bg-green-100 rounded-lg">
                            {{ session('success') }}
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="p-4 mb-4 text-sm text-red-800 bg-red-100 rounded-lg">
                            {{ session('error') }}
                        </div>
                    @endif

                    @if (session('import_failed'))
                        <div class="p-4 mb-4 border border-yellow-300 rounded-lg dark:border-yellow-600">
                            <h3 class="mb-3 font-semibold text-yellow-700 dark:text-yellow-400">
                                Detail Foto yang Gagal Diimport
                            </h3>

                            <div class="overflow-x-auto">
                                <table class="w-full text-sm">
                                    <thead>
                                        <tr class="border-b dark:border-gray-600">
                                            <th class="px-3 py-2 text-left">Nama File</th>
                                            <th class="px-3 py-2 text-left">Alasan</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        @foreach (session('import_failed') as $item)
                                            <tr class="border-b dark:border-gray-600">
                                                <td class="px-3 py-2">{{ $item['file'] }}</td>
                                                <td class="px-3 py-2">{{ $item['reason'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                    {{-- Table --}}
                    <div class="overflow-x-auto">

                        <table class="w-full text-sm text-left text-gray-500">

                            <thead class="text-xs text-gray-700 uppercase bg-gray-50">

                                <tr>
                                    <th class="px-4 py-3 text-center">
                                        <input type="checkbox" id="selectAllAssets" class="rounded border-gray-300">
                                    </th>
                                    <th class="px-6 py-3">
                                        No
                                    </th>

                                    <th class="px-6 py-3">
                                        Item Name
                                    </th>

                                    <th class="px-6 py-3">
                                        Merk
                                    </th>

                                    <th class="px-6 py-3">
                                        Type
                                    </th>

                                    <th class="px-6 py-3">
                                        Category
                                    </th>

                                    <th class="px-6 py-3">
                                        Serial Number
                                    </th>

                                    <th class="px-6 py-3">
                                        Asset Number
                                    </th>

                                    <th class="px-6 py-3 min-w-px">
                                        Status
                                    </th>

                                    <th class="px-6 py-3">
                                        Placement/User
                                    </th>

                                    <th class="px-6 py-3">
                                        Source Site
                                    </th>

                                    <th class="px-6 py-3">
                                        Qty Image
                                    </th>

                                    <th class="px-6 py-3">
                                        Description
                                    </th>

                                    <th class="px-6 py-3 text-center">
                                        Actions
                                    </th>

                                </tr>

                            </thead>


                            <tbody>

                                @forelse ($assets as $asset)

                                    <tr class="bg-white border-b hover:bg-gray-50">
                                        <td class="px-4 py-4 text-center">
                                            <input type="checkbox" class="asset-checkbox rounded border-gray-300" value="{{ $asset->id }}">
                                        </td>
                                        <td class="px-6 py-4">
                                            {{ $assets->firstItem() + $loop->index }}
                                        </td>


                                        <td class="px-6 py-4 font-medium text-gray-900">
                                            {{ $asset->inventory?->device ?? '-' }}
                                        </td>


                                        <td class="px-6 py-4">
                                            {{ $asset->inventory?->brand ?? '-' }}
                                        </td>

                                        <td class="px-6 py-4">
                                            {{ $asset->inventory?->type ?? '-' }}
                                        </td>

                                        <td class="px-6 py-4">
                                            {{ $asset->inventory?->category?->name ?? '-' }}
                                        </td>


                                        <td class="px-6 py-4">
                                            {{ $asset->serial_number ?? '-' }}
                                        </td>


                                        <td class="px-6 py-4">
                                            {{ $asset->asset_number ?? '-' }}
                                        </td>


                                        <td class="px-6 py-4">

                                            @php
                                                $statusClass = match ($asset->status) {
                                                    'Available' => 'bg-green-100 text-green-800',
                                                    'In Use' => 'bg-blue-100 text-blue-800',
                                                    'Repair' => 'bg-yellow-100 text-yellow-800',
                                                    'Broken' => 'bg-red-100 text-red-800',
                                                    'Lost' => 'bg-gray-200 text-gray-800',
                                                    'Disposed' => 'bg-gray-300 text-gray-900',
                                                    default => 'bg-gray-100 text-gray-800',
                                                };
                                            @endphp
                                            <span class="px-2.5 py-1 inline-block whitespace-nowrap text-xs font-medium rounded-full {{ $statusClass }}">
                                                {{ $asset->status }}
                                            </span>

                                        </td>


                                        <td class="px-6 py-4">
                                            {{ $asset->placement ?? '-' }}
                                        </td>

                                        <td class="px-6 py-4">
                                            {{ $asset->latestTransfer?->fromOutlet?->name ?? '-' }}
                                        </td>

                                        
                                        <td class="px-6 py-4">
                                            <span class="inline-flex items-center  px-2.5 py-1 text-xs font-medium text-blue-800  dark:text-blue-400">
                                                {{ $asset->images_count }} Images
                                            </span>
                                            
                                        </td>
                                        
                                        <td class="px-6 py-4">
                                            {{ $asset->description ?? '-' }}
                                        </td>

                                        <td class="px-6 py-4">

                                            <div class="flex items-center justify-center gap-2">

                                                <a
                                                    href="{{ route('assets.show', $asset) }}"
                                                    class=" text-xs font-medium rounded-lg hover:text-blue-700"
                                                >
                                                    <svg class="w-6 h-6 text-blue-800 dark:text-blue-900" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
                                                    <path stroke="currentColor" stroke-width="2" d="M21 12c0 1.2-4.03 6-9 6s-9-4.8-9-6c0-1.2 4.03-6 9-6s9 4.8 9 6Z"/>
                                                    <path stroke="currentColor" stroke-width="2" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                                                    </svg>
                                                </a>

                                                <a
                                                    href="{{ route('assets.edit', $asset) }}"
                                                    class=" text-xs font-medium text-white  rounded-lg hover:text-yellow-300"
                                                >
                                                    <svg class="w-6 h-6 text-yellow-800 dark:text-yellow-600" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
                                                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.779 17.779 4.36 19.918 6.5 13.5m4.279 4.279 8.364-8.643a3.027 3.027 0 0 0-2.14-5.165 3.03 3.03 0 0 0-2.14.886L6.5 13.5m4.279 4.279L6.499 13.5m2.14 2.14 6.213-6.504M12.75 7.04 17 11.28"/>
                                                    </svg>
                                                </a>

                                                <form
                                                    action="{{ route('assets.destroy', $asset) }}"
                                                    method="POST"
                                                    onsubmit="return confirm('Are you sure you want to delete this asset?')"
                                                >

                                                    @csrf
                                                    @method('DELETE')

                                                    <button
                                                        type="submit"
                                                        class=" text-xs font-medium  rounded-lg hover:text-red-700"
                                                    >
                                                        <svg class="w-6 h-6 text-red-800 dark:text-red-600" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
                                                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 7h14m-9 3v8m4-8v8M10 3h4a1 1 0 0 1 1 1v3H9V4a1 1 0 0 1 1-1ZM6 7h12v13a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V7Z"/>
                                                        </svg>
                                                    </button>

                                                </form>

                                            </div>

                                        </td>

                                    </tr>

                                @empty

                                    <tr>

                                        <td
                                            colspan="8"
                                            class="px-6 py-12 text-center"
                                        >

                                            <p class="text-lg font-medium text-gray-900">
                                                No assets found
                                            </p>

                                            <p class="text-sm text-gray-500 mt-1">
                                                Add an asset to this site.
                                            </p>

                                        </td>

                                    </tr>

                                @endforelse

                            </tbody>

                            {{-- Modal Image --}}
                                
                        </table>
                        

                    </div>




                   <div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

                        {{-- Rows per page --}}
                        <form
                            method="GET"
                            action="{{ route('assets.outlet', $outlet->id) }}"
                            class="flex items-center gap-2"
                        >
                            {{-- Preserve existing filters --}}
                            <input type="hidden" name="search" value="{{ request('search') }}">
                            <input type="hidden" name="category_id" value="{{ request('category_id') }}">
                            <input type="hidden" name="outlet_id" value="{{ request('outlet_id') }}">
                            <input type="hidden" name="entry_date" value="{{ request('entry_date') }}">

                            <label for="per_page" class="whitespace-nowrap text-sm text-gray-300 dark:text-gray-700">
                                Rows per page:
                            </label>

                            <select
                                id="per_page"
                                name="per_page"
                                onchange="this.form.submit()"
                                class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm
                                    text-gray-900 focus:border-blue-500 focus:ring-blue-500
                                    dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                            >
                                @foreach ([10, 20, 50, 100] as $size)
                                    <option
                                        value="{{ $size }}"
                                        {{ (int) request('per_page', 10) === $size ? 'selected' : '' }}
                                    >
                                        {{ $size }}
                                    </option>
                                @endforeach
                            </select>

                            <span class="whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                of {{ $assets->total() }} entries
                            </span>
                        </form>

                        {{-- Pagination --}}
                        <div>
                            {{ $assets->links() }}
                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>
        {{-- Modal Import Foto --}}
        <div
            id="importPhotoModal"
            class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
        >
            <div class="w-full max-w-lg p-6 bg-white rounded-lg shadow-lg dark:bg-gray-800">

                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                        Import Foto Asset
                    </h3>

                    <button
                        type="button"
                        onclick="document.getElementById('importPhotoModal').classList.add('hidden')"
                        class=" text-gray-500 hover:text-gray-700"
                    >
                        &times;
                    </button>
                </div>

                <p class="mb-4 text-sm text-gray-600 dark:text-gray-300">
                    Import foto fisik dan foto Serial Number untuk Asset
                    yang saat ini berada di {{ $outlet->name }}.
                </p>

                <form
                    action="{{ route('assets.images.import-zip', $outlet) }}"
                    method="POST"
                    enctype="multipart/form-data"
                >
                    @csrf

                    <div class="mb-4">
                        <label
                            for="zip_file"
                            class="block mb-2 text-sm font-medium text-gray-900 dark:text-white"
                        >
                            Pilih File ZIP
                        </label>

                        <input
                            type="file"
                            name="zip_file"
                            id="zip_file"
                            accept=".zip"
                            required
                            class="block w-full text-sm border border-gray-300 rounded-lg cursor-pointer dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                        >

                        {{-- <select name="image_type" class="rounded-lg border-gray-300 dark:bg-gray-700 dark:text-white">
                            <option value="physical">Foto Fisik Asset</option>
                            <option value="serial_number">Foto Serial Number</option>
                        </select> --}}

                        @error('zip_file')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="p-3 mb-4 text-xs text-gray-600 bg-gray-100 rounded-lg dark:bg-gray-700 dark:text-gray-300">
                        <p class="font-semibold mb-2">Contoh nama file:</p>

                        <p>2611080305001.jpg</p>
                        <p>2611080305001_SN.jpg</p>
                        <p>2611080305002.jpg</p>
                        <p>2611080305002_SN.jpg</p>

                        <p class="mt-2">
                            Tanpa _SN = Foto fisik. Dengan _SN = Foto Serial Number.
                        </p>
                    </div>

                    <div class="flex justify-end gap-2">
                        <button
                            type="button"
                            onclick="document.getElementById('importPhotoModal').classList.add('hidden')"
                            class="px-4 py-2 text-sm text-gray-700 bg-gray-200 rounded-lg hover:bg-gray-300"
                        >
                            Batal
                        </button>

                        <button
                            type="submit"
                            class="px-4 py-2 text-sm text-white bg-blue-600 rounded-lg hover:bg-blue-700"
                        >
                            Import Foto
                        </button>
                    </div>
                </form>
            </div>
        </div>
    <script>

        document.addEventListener('DOMContentLoaded', function () {

            const selectAll = document.getElementById('selectAllAssets');
            const printButton = document.getElementById('printSelectedAssets');
            const transferButton = document.getElementById('transferSelectedAssets');

            const getCheckboxes = () => {
                return document.querySelectorAll('.asset-checkbox');
            };

            // Get selected asset IDs (shared by Print & Transfer)
            const getSelectedIds = () => {
                return Array.from(getCheckboxes())
                    .filter(checkbox => checkbox.checked)
                    .map(checkbox => checkbox.value);
            };

            // Update Select All checkbox state
            const updateSelectAll = () => {
                const checkboxes = getCheckboxes();
                const checkedCount = Array.from(checkboxes)
                    .filter(checkbox => checkbox.checked).length;

                if (selectAll) {
                    selectAll.checked =
                        checkboxes.length > 0 &&
                        checkedCount === checkboxes.length;

                    selectAll.indeterminate =
                        checkedCount > 0 &&
                        checkedCount < checkboxes.length;
                }
            };

            // Select All
            selectAll?.addEventListener('change', function () {
                getCheckboxes().forEach(checkbox => {
                    checkbox.checked = this.checked;
                });

                updateSelectAll();
            });

            // Individual checkbox change
            getCheckboxes().forEach(checkbox => {
                checkbox.addEventListener('change', updateSelectAll);
            });

            // Print selected assets (existing functionality)
            printButton?.addEventListener('click', function () {

                const selectedIds = getSelectedIds();

                if (selectedIds.length === 0) {
                    alert('Please select at least one asset.');
                    return;
                }

                const params = new URLSearchParams();

                selectedIds.forEach(id => {
                    params.append('ids[]', id);
                });

                // Default label settings
                params.append('width', 50);
                params.append('height', 30);
                params.append('gap', 2);
                params.append('columns', 1);

                const url = "{{ route('assets.barcode.print') }}" +
                            '?' + params.toString();

                window.open(url, '_blank');
            });

            // Transfer selected assets
            transferButton?.addEventListener('click', function () {

                const selectedIds = getSelectedIds();

                if (selectedIds.length === 0) {
                    alert('Please select at least one asset to transfer.');
                    return;
                }

                const form = document.createElement('form');
                form.method = 'POST';
                form.action = "{{ route('asset-transfers.form-selected') }}";

                // CSRF Token
                const csrf = document.createElement('input');
                csrf.type = 'hidden';
                csrf.name = '_token';
                csrf.value = "{{ csrf_token() }}";
                form.appendChild(csrf);

                // Selected Asset
                selectedIds.forEach(id => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'asset_ids[]';
                    input.value = id;
                    form.appendChild(input);
                });

                document.body.appendChild(form);
                form.submit();
            });

        });

    </script>

</x-app-layout>

