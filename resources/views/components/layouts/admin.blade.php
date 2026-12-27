@props(['title' => 'Admin', 'tabs' => false])

<x-layouts.app :title="$title" :wide="true">
    <div class="flex-1 flex flex-col {{ $tabs ? 'pb-28 lg:pb-8' : '' }}">
        {{ $slot }}
    </div>
    @if($tabs)
        <x-tab-bar label="Navigasi admin" :items="[
            ['href' => route('admin.home'), 'label' => 'Ringkasan', 'icon' => 'house', 'active' => request()->routeIs('admin.home')],
            ['href' => route('admin.owners.index'), 'label' => 'Pemilik', 'icon' => 'users', 'active' => request()->routeIs('admin.owners.*')],
            ['href' => route('admin.plans.index'), 'label' => 'Paket', 'icon' => 'credit-card', 'active' => request()->routeIs('admin.plans.*')],
            ['href' => route('admin.account'), 'label' => 'Akun', 'icon' => 'user', 'active' => request()->routeIs('admin.account')],
        ]" />
    @endif
</x-layouts.app>
