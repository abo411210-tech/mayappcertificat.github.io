@props(['status' => null])

@if ($status)
    <div
        role="status"
        {{ $attributes->merge(['class' => 'font-medium text-sm text-green-600 dark:text-green-400']) }}
    >
        {{ $status }}
    </div>
@endif
