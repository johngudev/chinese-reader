<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">AI 文章 · AI Article</h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-2xl bg-white p-8 shadow-sm ring-1 ring-gray-100">

                @if ($errors->any())
                    <div class="mb-6 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-100">
                        <ul class="list-disc pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('ai-article.generate') }}" class="space-y-6"
                      onsubmit="document.getElementById('loading-modal').classList.remove('hidden')">
                    @csrf

                    {{-- Title --}}
                    <div>
                        <x-input-label for="title" value="Title (in English)" />
                        <x-text-input id="title" name="title" type="text" class="mt-1 block w-full"
                                      :value="old('title')" required autofocus />
                    </div>

                    {{-- HSK level --}}
                    <div>
                        <x-input-label for="hsk_level" value="HSK level" />
                        <select id="hsk_level" name="hsk_level" required
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach (range(1, 9) as $level)
                                <option value="{{ $level }}" @selected((string) old('hsk_level', 4) === (string) $level)>HSK {{ $level }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- English text --}}
                    <div>
                        <x-input-label for="english" value="English text" />
                        <textarea id="english" name="english" rows="14" required
                                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('english') }}</textarea>
                        <p class="mt-1 text-xs text-gray-400">Generating can take a few minutes. Keep this tab open until the article appears.</p>
                    </div>

                    <div class="flex items-center gap-4 pt-2">
                        <x-primary-button>Generate article</x-primary-button>
                        <a href="{{ route('articles.index') }}" class="text-sm text-gray-500 hover:text-gray-700">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
