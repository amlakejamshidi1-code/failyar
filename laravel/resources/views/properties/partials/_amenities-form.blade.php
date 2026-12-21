{{-- پوستهٔ سازگاری: پیاده‌سازی مشترک در کامپوننت x-amenities-form است. --}}
<x-amenities-form
    :groups="$amenityGroups"
    :selected="old('amenities', $property->amenities->pluck('id')->all())"
/>
