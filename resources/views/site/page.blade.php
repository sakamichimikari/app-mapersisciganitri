<x-site.layout :title="$page->title" :description="$page->summary">
    <x-site.page-heading :title="$page->title" :intro="$page->summary" :back="$page->show_in_menu ? ['url' => route('profil'), 'label' => 'Profil madrasah'] : null" />

    <div class="isi-artikel mx-auto max-w-3xl px-4 py-12 sm:px-6">
        {!! $page->body !!}
    </div>
</x-site.layout>
