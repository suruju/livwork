<x-layouts.admin :title="__('Edit page')" :heading="__('Edit :title', ['title' => $page->title])">
    <x-card padding="p-6">
        <form method="POST" action="{{ route('admin.pages.update', $page) }}">
            @csrf
            @method('PUT')

            @include('admin.pages._form')
        </form>
    </x-card>
</x-layouts.admin>
