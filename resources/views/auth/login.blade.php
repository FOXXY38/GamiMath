<x-base title="Log masuk" class="sea">
    <main class="mx-auto grid min-h-dvh max-w-6xl items-center gap-10 px-5 py-10 lg:grid-cols-2">
        <div class="order-last grid grid-cols-2 gap-x-2 gap-y-6 lg:order-first" aria-hidden="true">
            @foreach (App\Enums\OperationType::cases() as $i => $operation)
                <div data-op="{{ $operation->value }}" @class(['lg:translate-y-8' => $i % 2])><x-pulau :operation="$operation" class="w-full" /></div>
            @endforeach
        </div>

        <div class="panel p-7 text-center sm:p-10">
            <x-penyu mood="gembira" class="swim mx-auto -mt-20 w-44 sm:-mt-24 sm:w-52" />
            <h1 class="mt-3 text-5xl sm:text-6xl">GamiMath</h1>
            <p class="mx-auto mt-3 mb-7 max-w-sm text-lg">Jom kembara ke pulau tambah, tolak, darab dan bahagi bersama Gami!</p>

            <x-flash />

            <a href="{{ route('auth.google') }}" class="game-btn w-full">
                <svg viewBox="0 0 48 48" class="size-8 shrink-0 rounded-full bg-white p-1.5" aria-hidden="true"><path fill="#4285F4" d="M45 24.500c0-1.600-.1-2.800-.4-4H24v7.500h12c-.2 2-1.500 5-4.500 7l6.900 5.300C42.500 36.600 45 31 45 24.500z"/><path fill="#34A853" d="M24 46c5.900 0 10.900-2 14.500-5.300L31.600 35.300C29.700 36.600 27.200 37.500 24 37.500c-5.800 0-10.700-3.800-12.500-9.100l-7.100 5.500C8 41 15.400 46 24 46z"/><path fill="#FBBC05" d="M11.500 28.400a13.600 13.600 0 0 1 0-8.700l-7.100-5.500a22 22 0 0 0 0 19.700z"/><path fill="#EA4335" d="M24 10.700c4.100 0 6.900 1.800 8.500 3.300l6.200-6C34.900 4.400 29.900 2 24 2 15.400 2 8 7 4.400 14.200l7.100 5.500C13.300 14.400 18.200 10.700 24 10.700z"/></svg>
                Log masuk dengan Google / ID DELIMa
            </a>
            <p class="mt-5 text-sm">Tidak perlu kata laluan baharu. Gunakan akaun sekolah kamu.</p>

            @if ($demo)
                <div class="mt-7 rounded-2xl border-2 border-dashed border-base-300 p-4">
                    <div class="flex justify-center gap-3">
                        @foreach (App\Enums\Role::cases() as $role)
                            <form method="POST" action="{{ route('auth.demo', $role) }}">
                                @csrf
                                <button class="btn">{{ ucfirst($role->value) }} demo</button>
                            </form>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </main>
</x-base>
