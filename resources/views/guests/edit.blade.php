@extends('layouts.app')

@section('content')
<div class="p-6 max-w-3xl mx-auto bg-white rounded-xl shadow border border-gray-200">
    <h1 class="text-2xl font-bold text-gray-800 mb-6 text-center">✏️ Editar Invitado</h1>

    {{-- Mensajes de error --}}
    @if ($errors->any())
        <div class="mb-4 bg-red-100 text-red-800 px-4 py-2 rounded">
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $error)
                    <li>⚠️ {{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="guestForm" action="{{ route('guests.update', $guest->id) }}" method="POST" class="space-y-5">
        @csrf
        @method('PUT')

        {{-- Nombre --}}
        <div>
            <label for="name" class="block text-gray-700 font-medium">Nombre *</label>
            <input type="text" name="name" id="name" value="{{ old('name', $guest->name) }}"
                class="w-full border border-gray-300 rounded-lg px-3 py-2">
        </div>

        {{-- Email --}}
        <div>
            <label for="email" class="block text-gray-700 font-medium">Correo electrónico</label>
            <input type="email" name="email" id="email" value="{{ old('email', $guest->email) }}"
                class="w-full border border-gray-300 rounded-lg px-3 py-2">
        </div>

        {{-- Teléfono --}}
        <div>
            <label for="phone" class="block text-gray-700 font-medium">Teléfono</label>
            <input type="text" name="phone" id="phone" value="{{ old('phone', $guest->phone) }}"
                class="w-full border border-gray-300 rounded-lg px-3 py-2">
        </div>

        {{-- Evento --}}
        <div>
            <label for="event_id" class="block text-gray-700 font-medium">Evento *</label>
            <select name="event_id" id="event_id"
                class="w-full border border-gray-300 rounded-lg px-3 py-2" required>
                @foreach ($events as $event)
                    <option value="{{ $event->id }}" {{ $guest->event_id == $event->id ? 'selected' : '' }}>
                        {{ $event->title }}
                    </option>
                @endforeach
            </select>
        </div>

        {{-- Acompañantes --}}
        <div>
            <label class="block text-gray-700 font-medium">Acompañantes</label>

            <div id="companionsList" class="space-y-2">
                @php
                    $companions = $guest->companions_names
                        ? explode('|', $guest->companions_names)
                        : [];
                @endphp

                @foreach ($companions as $index => $comp)
                    <div class="flex items-center gap-2">
                        <input type="text" name="companion[]" value="{{ $comp }}"
                            class="flex-1 border border-gray-300 rounded-lg px-3 py-2">
                        <button type="button" class="removeCompanion bg-red-500 text-white px-2 py-1 rounded">✖</button>
                    </div>
                @endforeach
            </div>

            <button type="button" id="addCompanionBtn"
                class="bg-green-600 text-black px-3 py-1 rounded mt-2">
                ➕ Agregar acompañante
            </button>

            {{-- Campos ocultos --}}
            <input type="hidden" name="companions_names" id="companions_names">
            <input type="hidden" name="companions_count" id="companions_count">
        </div>

        {{-- Botones --}}
        <div class="flex justify-between">
            <button type="submit" class="btn btn-primary px-6 py-2 rounded-lg text-white">💾 Actualizar</button>
            <a href="{{ route('guests.index') }}" class="btn btn-secondary px-4 py-2 rounded-lg">Cancelar</a>
        </div>
    </form>
</div>

{{-- Script --}}
<script>
document.addEventListener('DOMContentLoaded', () => {
    const addBtn = document.getElementById('addCompanionBtn');
    const list = document.getElementById('companionsList');
    const form = document.getElementById('guestForm');

    addBtn.addEventListener('click', () => {
        const div = document.createElement('div');
        div.className = "flex items-center gap-2";
        div.innerHTML = `
            <input type="text" name="companion[]" placeholder="Nombre del acompañante"
                class="flex-1 border border-gray-300 rounded-lg px-3 py-2">
            <button type="button" class="removeCompanion bg-red-500 text-white px-2 py-1 rounded">✖</button>
        `;
        list.appendChild(div);

        div.querySelector('.removeCompanion').addEventListener('click', () => div.remove());
    });

    // Al enviar el formulario
    form.addEventListener('submit', () => {
        const companions = Array.from(document.querySelectorAll('input[name="companion[]"]'))
            .map(el => el.value.trim())
            .filter(v => v !== '');

        document.getElementById('companions_names').value = companions.join('|');
        document.getElementById('companions_count').value = companions.length;
    });
});
</script>
@endsection
