<button {{ $attributes->merge(['type' => 'submit', 'class' => 'btn btn-error font-semibold tracking-wide focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-300']) }}>
    {{ $slot }}
</button>
