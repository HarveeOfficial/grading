@props(['status'])

@if ($status)
    <div data-sweet-success role="status" {{ $attributes->merge(['class' => 'font-medium text-sm text-green-600']) }}>
        {{ $status }}
    </div>
@endif
