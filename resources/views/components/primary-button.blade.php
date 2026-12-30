<button {{ $attributes->merge(['type' => 'submit', 'class' => 'btn btn-primary font-semibold tracking-wide focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-300']) }}>
    {{ $slot }}
</button>
