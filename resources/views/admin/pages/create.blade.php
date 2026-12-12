<x-layouts.admin :title="__('New page')" :heading="__('Create page')">
    <x-card padding="p-6">
        <form method="POST" action="{{ route('admin.pages.store') }}">
            @csrf

            @include('admin.pages._form')
        </form>
    </x-card>
</x-layouts.admin>
