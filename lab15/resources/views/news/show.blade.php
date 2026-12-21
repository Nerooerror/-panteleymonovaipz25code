<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $news->title }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <p class="text-sm text-gray-500">{{ $news->user->name }} · {{ $news->created_at->format('d.m.Y H:i') }}</p>
                <p class="mt-4 text-gray-800 whitespace-pre-line">{{ $news->body }}</p>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold mb-4">Коментарі ({{ $news->comments->count() }})</h3>

                @forelse ($news->comments as $comment)
                    <div class="border-b py-3">
                        <p class="text-sm text-gray-500">{{ $comment->user->name }} · {{ $comment->created_at->format('d.m.Y H:i') }}</p>
                        <p>{{ $comment->body }}</p>
                    </div>
                @empty
                    <p class="text-gray-500">Коментарів ще немає.</p>
                @endforelse

                <form method="POST" action="{{ route('news.comments.store', $news) }}" class="mt-6 space-y-3">
                    @csrf
                    <textarea name="body" rows="3" class="block w-full border-gray-300 rounded-md shadow-sm" required>{{ old('body') }}</textarea>
                    <x-input-error :messages="$errors->get('body')" />
                    <x-primary-button>Додати коментар</x-primary-button>
                </form>
            </div>

            <a href="{{ route('news.index') }}" class="text-sm text-gray-600">← До списку новин</a>
        </div>
    </div>
</x-app-layout>