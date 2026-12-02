{{-- Figma component "Option" (radio card): selected = Forest border, others = Border color. --}}
@props(['name', 'value', 'title', 'description' => null, 'checked' => false])

<label {{ $attributes->merge(['class' => 'flex cursor-pointer items-center gap-4 rounded-xl border-[1.5px] border-line bg-white px-5 py-4 transition hover:border-sage has-[:checked]:border-forest has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-forest has-[:focus-visible]:ring-offset-2']) }}>
    <input type="radio" name="{{ $name }}" value="{{ $value }}" @checked($checked)
           class="h-[18px] w-[18px] shrink-0 border-line text-forest focus:ring-0 focus:ring-offset-0">
    <span>
        <span class="block text-[15px] font-semibold text-ink">{{ $title }}</span>
        @if ($description)
            <span class="mt-0.5 block text-[13px] text-muted">{{ $description }}</span>
        @endif
    </span>
</label>
