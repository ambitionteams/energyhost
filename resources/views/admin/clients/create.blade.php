@extends('layouts.admin', ['title' => 'Add client'])

@section('admin')
<x-ui.page-header title="Add a client" :breadcrumb="[['Clients', route('admin.clients')], ['Add']]"
    description="For phone or WhatsApp orders and clients moving from another host. The address is asked at their first checkout, or add it on the client page." />

<form method="POST" action="{{ route('admin.clients.store') }}" novalidate>
    @csrf
    <x-ui.card :padding="false">
        <div class="grid grid-cols-1 gap-5 p-6 md:grid-cols-2">
            <x-ui.field name="account_type" id="f-type" label="Account type" type="select" :options="\App\Models\User::ACCOUNT_TYPES" :value="old('account_type', 'personal')" />
            <x-form.field name="name" label="Full name" required autocomplete="off" />
            <x-form.field name="email" label="Email" type="email" required autocomplete="off" />
            <x-form.field name="phone" label="Phone (optional)" type="tel" placeholder="+91 98765 43210" hint="With country code." />
            <x-form.field name="company" label="Company (business accounts)" />
            <x-ui.field name="gstin" label="GSTIN (optional)" placeholder="27ABCDE1234F1Z5" input-class="uppercase" />
            <x-form.field class="md:col-span-2" name="password" label="Password (optional)" type="password" autocomplete="new-password"
                hint="Leave empty and we create one (letters and numbers) and show it once on the next page. The client can change it under Account." />
        </div>
        <div class="flex flex-wrap justify-end gap-3 border-t border-line-sky p-6">
            <x-ui.button variant="outline" :href="route('admin.clients')">Cancel</x-ui.button>
            <x-ui.button variant="primary" icon="user-plus">Add client</x-ui.button>
        </div>
    </x-ui.card>
</form>
@endsection
