@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->filter(fn ($value) => ! is_array($value))->merge(['class' => 'border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm']) }}>
