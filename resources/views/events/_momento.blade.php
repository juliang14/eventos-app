{{--
    Un momento del programa (ceremonia, recepción, fiesta...) dentro del formulario del evento.
    Recibe: $i (número de la fila; "__I__" en la plantilla que usa el botón de agregar) y $momento.
--}}
@php
    $otroDia = ! empty($momento['date']);
    $sinHora = $errors->has("moments.$i.time");
    $sinLugar = $errors->has("moments.$i.place");
@endphp
<div class="momento">
    <input type="hidden" name="moments[{{ $i }}][id]" value="{{ $momento['id'] ?? '' }}">

    <div class="momento__campo momento__campo--nombre">
        <label class="form-label" for="momento{{ $i }}nombre">Momento</label>
        <input type="text" id="momento{{ $i }}nombre" name="moments[{{ $i }}][name]" data-campo="name" maxlength="80"
               class="form-control" value="{{ $momento['name'] ?? '' }}" placeholder="Ceremonia, recepción, fiesta…">
    </div>

    <div class="momento__campo momento__campo--hora">
        <label class="form-label" for="momento{{ $i }}hora">Hora</label>
        <input type="time" id="momento{{ $i }}hora" name="moments[{{ $i }}][time]" data-campo="time"
               class="form-control {{ $sinHora ? 'is-invalid' : '' }}" value="{{ $momento['time'] ?? '' }}">
    </div>

    <button type="button" class="btn btn-danger btn-sm quitarMomento" aria-label="Quitar este momento">
        <i class="bi bi-x-lg"></i>
    </button>

    <div class="momento__campo momento__campo--lugar">
        <label class="form-label" for="momento{{ $i }}lugar">Lugar</label>
        <input type="text" id="momento{{ $i }}lugar" name="moments[{{ $i }}][place]" data-campo="place" maxlength="255"
               class="form-control {{ $sinLugar ? 'is-invalid' : '' }}" value="{{ $momento['place'] ?? '' }}"
               placeholder="Salón comunal, iglesia, casa…">
    </div>

    <div class="momento__campo momento__campo--direccion">
        <label class="form-label" for="momento{{ $i }}direccion">Dirección <span class="momento__opcional">(opcional)</span></label>
        <input type="text" id="momento{{ $i }}direccion" name="moments[{{ $i }}][address]" data-campo="address" maxlength="255"
               class="form-control" value="{{ $momento['address'] ?? '' }}" placeholder="Cra 10 # 20-30, Bogotá">
    </div>

    <div class="momento__dia">
        <button type="button" class="momento__enlace otroDia" @if ($otroDia) hidden @endif>Es otro día</button>
        <div class="momento__otro-dia" @unless ($otroDia) hidden @endunless>
            <label class="form-label" for="momento{{ $i }}dia">Día</label>
            <input type="date" id="momento{{ $i }}dia" name="moments[{{ $i }}][date]" data-campo="date"
                   class="form-control" value="{{ $momento['date'] ?? '' }}">
            <button type="button" class="momento__enlace mismoDia">Es el mismo día del evento</button>
        </div>
    </div>
</div>
