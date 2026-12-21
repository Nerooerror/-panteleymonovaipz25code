<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Новини</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <a href="{{ route('news.create') }}" class="inline-block px-4 py-2 bg-gray-800 text-white rounded-md text-sm">+ Додати новину</a>

            @forelse ($news as $item)
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-lg font-semibold">
                        <a href="{{ route('news.show', $item) }}">{{ $item->title }}</a>
                    </h3>
                    <p class="text-sm text-gray-500">
                        {{ $item->user->name }} · {{ $item->created_at->format('d.m.Y H:i') }} · Коментарів: {{ $item->comments_count }}
                    </p>
                    <p class="mt-2 text-gray-700">{{ \Illuminate\Support\Str::limit($item->body, 150) }}</p>
                </div>
            @empty
                <p class="text-gray-500">Новин ще немає.</p>
            @endforelse

            {{ $news->links() }}
        </div>
    </div>
</x-app-layout>