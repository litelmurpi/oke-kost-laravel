<x-layouts.owner title="Profil & kata sandi">
    <x-top-bar :back="route('owner.more')" title="Profil & kata sandi" />
    <main class="px-5 py-4 flex flex-col gap-5">
        @include('shared.account-section', ['subtitle' => 'Pemilik · '.$ownerBusiness = auth()->user()->owner->business_name])
    </main>
</x-layouts.owner>
