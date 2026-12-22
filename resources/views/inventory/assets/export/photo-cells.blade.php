@foreach (['physical', 'serial_number'] as $photoType)
    <td style="width: 85px; text-align: center; vertical-align: middle;">
        @if (!empty($pdfPhotos[$asset->id][$photoType]))
            <img src="{{ $pdfPhotos[$asset->id][$photoType] }}"
                 style="max-width: 82px; max-height: 70px;" alt="Asset photo">
        @else
            <span style="color: #666; font-size: 8px;">No Image</span>
        @endif
    </td>
@endforeach
