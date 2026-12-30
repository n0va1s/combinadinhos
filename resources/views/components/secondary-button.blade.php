<button {{ $attributes->merge(['type' => 'button', 'class' => 'btn btn-ghost border border-white/15 text-base-content hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-300']) }}>
    {{ $slot }}
</button>
