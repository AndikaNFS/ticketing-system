@php
    $asset->loadMissing('images.outlet');
@endphp
{{-- Asset Photo --}}
<div class="bg-white dark:bg-gray-800 shadow-sm rounded-lg">

    <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
        <div class="flex items-center justify-between">
            <div class="">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                    Asset Photo
                </h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    Total photos: {{ $asset->images->count()}}
                </p>
            </div>
        </div>
    </div>

    <div class="p-6 space-y-6">
        @if ($managePhotos)
        {{-- Upload Form --}}
        <form action="{{ route('assets.images.store', $asset) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div>
                <label for="images"
                    class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">
                    Upload Photos
                </label>

                <input
                    type="file"
                    id="images"
                    name="images[]"
                    accept=".jpg,.jpeg,.png,.webp"
                    multiple
                    required
                    class="block w-full text-sm text-gray-900 border border-gray-300 rounded-lg cursor-pointer bg-gray-50 dark:text-gray-400 dark:bg-gray-700 dark:border-gray-600"
                >

                <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                    JPG, JPEG, PNG, or WEBP. Maximum 5 MB per photo.
                    You can select multiple photos at once.
                    Include a photo of the asset serial number, if available.
                </p>
            </div>
            @error('images')
                <p class="text-sm text-red-600 dark:text-red-400">
                    {{ $message }}
                </p>
            @enderror
            <button
                type="submit"
                class="px-5 py-2.5 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 focus:ring-4 focus:outline-none focus:ring-blue-300 dark:focus:ring-blue-800">

                Upload Photos
            </button>
        </form>
        <hr class="border-gray-200 dark:border-gray-700">
        @endif
        {{-- Gallery --}}
        @if ($asset->images->count())

            <div
                x-data="{
                    showModal: false,
                    selectedImage: ''
                }"
                @keydown.escape.window="showModal = false"
            >

                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">

                    @foreach ($asset->images as $image)

                        <div class="relative group border border-gray-200 dark:border-gray-700 rounded-lg overflow-hidden">

                            {{-- Image --}}
                            <button
                                type="button"
                                @click="
                                    selectedImage = $el.querySelector('img').src;
                                    showModal = true;
                                "
                                class="block w-full cursor-pointer"
                            >
                                <img
                                    src="{{ asset('storage/' . $image->image_path) }}"
                                    loading="lazy" alt="Asset photo {{ $loop->iteration }}"
                                    class="w-full h-40 object-cover hover:opacity-80 transition"
                                >
                            </button>

                            {{-- Image Information --}}
                            <div class="p-3 bg-gray-50 dark:bg-gray-700">

                                {{-- <p class="text-xs text-gray-500 dark:text-gray-300 truncate">
                                    {{ basename($image->image_path) }}
                                </p> --}}

                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                    Outlet: {{ $image->outlet->name ?? '-' }}
                                </p>

                                @if ($managePhotos)
                                {{-- Delete Button --}}
                                <form
                                    action="{{ route('assets.images.destroy', [$asset, $image]) }}"
                                    method="POST"
                                    class="mt-3"
                                    onsubmit="return confirm('Are you sure you want to delete this photo?')"
                                >
                                    @csrf
                                    @method('DELETE')

                                    <button
                                        type="submit"
                                        class="w-full px-3 py-2 text-xs font-medium text-white bg-red-600 rounded-lg hover:bg-red-700"
                                    >
                                        Delete Photo
                                    </button>
                                </form>
                                @endif

                            </div>

                        </div>

                    @endforeach

                </div>


                {{-- Image Modal --}}
                <div
                    x-show="showModal"
                    x-transition.opacity
                    style="display:none" role="dialog" aria-modal="true" aria-label="Photo preview"
                    @click.self="showModal = false"
                    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80"
                >

                    <div class="relative max-w-5xl w-full flex items-center justify-center">

                        {{-- Close Button --}}
                        <button
                            type="button"
                            @click="showModal = false"
                            aria-label="Close preview" class="absolute -top-10 right-0 text-white hover:text-gray-300"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg"
                                class="w-8 h-8"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="2">

                                <path stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M6 18L18 6M6 6l12 12" />

                            </svg>
                        </button>

                        {{-- Full Image --}}
                        <img
                            :src="selectedImage"
                            alt="Preview Asset Photo"
                            @click.stop
                            class="max-h-[85vh] max-w-full object-contain rounded-lg shadow-xl"
                        >

                    </div>

                </div>

            </div>

        @else


            <div class="text-center py-8">

                <p class="text-sm text-gray-500 dark:text-gray-400">
                    No photos available for this asset.
                </p>

            </div>

        @endif

    </div>
</div>
