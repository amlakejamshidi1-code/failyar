{{-- پوستهٔ سازگاری: پیاده‌سازی مشترک در کامپوننت x-tags-form است. --}}
<x-tags-form
    :tags="$tags"
    :selected="old('tags', $property->tags->pluck('id')->all())"
/>
