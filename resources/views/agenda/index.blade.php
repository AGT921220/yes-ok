@extends('layouts.app')

@section('title', 'Agenda')
@section('page-title', 'Agenda')

@section('content')
    @php
        $months = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
        $weekdays = [1 => 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado', 'domingo'];
        $day = \Carbon\Carbon::parse($selected);
        $dayLabel = $weekdays[$day->dayOfWeekIso].' '.$day->day.' de '.$months[$day->month];
        $query = ['view' => $view, 'duration' => $duration, 'forced' => $forced ? 1 : null];
        $prev = match ($view) {
            'week', 'day' => $weekStart->copy()->subWeek()->toDateString(),
            default => null,
        };
        $next = match ($view) {
            'week', 'day' => $weekStart->copy()->addWeek()->toDateString(),
            default => null,
        };
        $weekLabel = 'Semana del '.$weekStart->day.' al '.$weekEnd->day.' de '.$months[$weekEnd->month].' de '.$weekEnd->year;
        $title = match ($view) {
            'week' => $weekLabel,
            'day' => $dayLabel,
            default => $months[$month->month].' '.$month->year,
        };
        $statusLabels = [
            'PENDIENTE' => 'Pendiente de confirmar',
            'CONFIRMADA' => 'Confirmada',
            'CANCELADA' => 'Cancelada',
            'NO_SHOW' => 'No show',
            'COMPLETADA' => 'Completada',
            'REQUIERE_REAGENDAR' => 'Reagendar',
        ];
    @endphp
    <div class="agenda-board">
        <div class="card calendar-card">
            <div class="card-body">
                <div class="month-toolbar">
                    @if ($view === 'month')
                        <a data-keep class="btn btn-sm" href="{{ route('agenda.index', ['view' => 'month', 'month' => $month->copy()->subMonth()->format('Y-m'), 'duration' => $duration]) }}">Anterior</a>
                    @else
                        <a data-keep class="btn btn-sm btn-week-nav" href="{{ route('agenda.index', $query + ['date' => $prev, 'month' => substr($prev, 0, 7), 'view' => $view === 'month' ? 'day' : $view]) }}">‹</a>
                    @endif
                    <strong class="text-capitalize">{{ $title }}</strong>
                    @if ($view === 'month')
                        <a data-keep class="btn btn-sm" href="{{ route('agenda.index', ['view' => 'month', 'month' => $month->copy()->addMonth()->format('Y-m'), 'duration' => $duration]) }}">Siguiente</a>
                    @else
                        <a data-keep class="btn btn-sm btn-week-nav" href="{{ route('agenda.index', $query + ['date' => $next, 'month' => substr($next, 0, 7)]) }}">›</a>
                    @endif
                </div>

                @if ($view !== 'month')
                    <div class="week-nav-actions mb-2">
                        <a data-keep class="btn btn-sm" href="{{ route('agenda.index', $query + ['date' => now()->toDateString(), 'month' => now()->format('Y-m'), 'view' => 'day']) }}">Hoy</a>
                        <span class="week-range-label">{{ $weekLabel }}</span>
                    </div>
                    <div class="day-picks-wrap">
                        <div class="day-picks" role="navigation" aria-label="Días de la semana">
                            @foreach ($weekDays as $wd)
                                <a data-keep
                                   href="{{ route('agenda.index', $query + ['date' => $wd['date'], 'month' => substr($wd['date'], 0, 7), 'view' => 'day']) }}"
                                   class="daybtn {{ $wd['selected'] ? 'sel' : '' }} {{ $wd['today'] ? 'istoday' : '' }}">
                                    <span class="dow">{{ $wd['dow'] }}</span>
                                    <span class="dnum">{{ $wd['day'] }}</span>
                                    <span class="cnt">
                                        @if ($wd['count'])
                                            <span class="cnt-num">{{ $wd['count'] }}</span><span class="cnt-label"> {{ $wd['count'] === 1 ? 'cita' : 'citas' }}</span>
                                        @else
                                            —
                                        @endif
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="view-switch">
                    @foreach (['day' => 'Día', 'week' => 'Semana', 'month' => 'Mes'] as $key => $label)
                        <a data-keep class="{{ $view === $key ? 'on' : '' }}" href="{{ route('agenda.index', ['view' => $key, 'month' => $month->format('Y-m'), 'date' => $selected, 'duration' => $duration]) }}">{{ $label }}</a>
                    @endforeach
                </div>

                @if ($view === 'month')
                    @include('partials.month-calendar', ['route' => 'agenda.index'])
                @elseif ($view === 'week')
                    <div class="week-scroll">
                    <div class="week-grid week-grid-wide">
                        @foreach ($weekDays as $i => $wd)
                            @php
                                $marks = $blocked[$wd['date']] ?? [];
                                $items = $weekAppointments->filter(fn ($appointment) => $appointment->date->toDateString() === $wd['date']);
                            @endphp
                            <a data-keep href="{{ route('agenda.index', ['view' => 'day', 'date' => $wd['date'], 'month' => substr($wd['date'], 0, 7), 'duration' => $duration]) }}" class="week-col {{ $wd['selected'] ? 'selected' : '' }} {{ $marks !== [] ? 'blocked' : '' }}">
                                <strong>{{ strtoupper($wd['dow']) }} {{ $wd['day'] }}</strong>
                                @foreach ($marks as $mark)
                                    <span class="cal-block">{{ $mark['label'] }}</span>
                                @endforeach
                                @forelse ($items as $appointment)
                                    <span class="cal-pill">
                                        {{ substr((string) $appointment->start_time, 0, 5) }}
                                        {{ $appointment->displayName() }}
                                        <em class="est-mini est-{{ strtolower($appointment->status->value) }}">{{ $statusLabels[$appointment->status->value] ?? $appointment->status->value }}</em>
                                    </span>
                                @empty
                                    <span class="text-secondary" style="font-size:.85rem">Sin citas</span>
                                @endforelse
                            </a>
                        @endforeach
                    </div>
                    </div>
                @else
                    <div class="day-board {{ ($blocked[$selected] ?? []) !== [] ? 'blocked' : '' }}">
                        <h3 class="day-board-title"><span class="day-board-prefix">Citas del </span>{{ $dayLabel }}</h3>
                        @foreach ($blocked[$selected] ?? [] as $mark)
                            <div class="cal-block mb-2">{{ $mark['label'] }} {{ $mark['reason'] }}</div>
                        @endforeach
                        @forelse ($dayAppointments as $appointment)
                            <a class="day-apt" href="{{ route('agenda.show', $appointment) }}">
                                <div class="day-apt-hour">
                                    <strong>{{ substr((string) $appointment->start_time, 0, 5) }}</strong>
                                    <small>{{ substr((string) $appointment->end_time, 0, 5) }}</small>
                                </div>
                                <div class="day-apt-body">
                                    <b>{{ $appointment->is_personal ? ($appointment->title ?: 'Cita personal') : ($appointment->reason ?: 'Cita') }}</b>
                                    <span>{{ $appointment->displayName() }}</span>
                                    @if ($appointment->location)
                                        <span class="day-apt-place">{{ $appointment->location }}</span>
                                    @endif
                                    <span class="estado est-{{ strtolower($appointment->status->value) }}">{{ $statusLabels[$appointment->status->value] ?? $appointment->status->value }}</span>
                                </div>
                            </a>
                        @empty
                            <p class="empty-day">Sin citas este día. Usa «+ Nueva cita» para agendar.</p>
                        @endforelse
                    </div>
                @endif
            </div>
        </div>

        <div class="card book-panel" id="nueva-cita">
            <div class="card-body">
                <h2>+ Nueva cita</h2>
                <p class="text-capitalize">{{ $dayLabel }}</p>
                <form id="book-form" method="POST" action="{{ route('agenda.store') }}">
                    @csrf
                    <input type="hidden" name="date" value="{{ $selected }}">
                    <input type="hidden" name="view" value="{{ $view }}">
                    @if ($forced)
                        <input type="hidden" name="forced" value="1">
                    @endif

                    <label class="form-check mb-2">
                        <input id="personal-check" class="form-check-input" type="checkbox" name="is_personal" value="1" @checked(old('is_personal', $draft['is_personal'] ?? false))>
                        <span class="form-check-label">Cita personal (sin cliente)</span>
                    </label>

                    <div id="personal-fields" class="mb-2" style="display:none">
                        <label class="form-label">Título</label>
                        <input name="title" value="{{ old('title', $draft['title'] ?? '') }}" class="form-control mb-2" placeholder="Ej. Bloqueo personal">
                    </div>

                    <div id="client-fields">
                        <label class="form-label">Cliente</label>
                        <select name="client_id" class="form-select mb-2">
                            <option value="">Nuevo</option>
                            @foreach ($clients as $client)
                                <option value="{{ $client->id }}"
                                    data-birth="{{ optional($client->birth_date)->format('Y-m-d') }}"
                                    @selected(old('client_id', $draft['client_id'] ?? null) == $client->id)>
                                    {{ $client->full_name }}
                                </option>
                            @endforeach
                        </select>
                        <input name="first_name" value="{{ old('first_name', $draft['first_name'] ?? '') }}" class="form-control mb-1" placeholder="Nombre">
                        <input name="paternal_surname" value="{{ old('paternal_surname', $draft['paternal_surname'] ?? '') }}" class="form-control mb-1" placeholder="Apellido">
                        <input name="whatsapp" value="{{ old('whatsapp', $draft['whatsapp'] ?? '') }}" class="form-control mb-1" placeholder="WhatsApp (10 dígitos)" inputmode="numeric">
                        <input type="date" name="birth_date" value="{{ old('birth_date', $draft['birth_date'] ?? '') }}" class="form-control mb-1" max="{{ now()->subDay()->toDateString() }}" placeholder="Fecha de nacimiento">
                        <input type="email" name="email" value="{{ old('email', $draft['email'] ?? '') }}" class="form-control mb-2" placeholder="Correo, opcional">
                    </div>

                    <label class="form-label">Duración</label>
                    <div class="duration-picks">
                        @foreach ($durations as $minutes)
                            <button type="button" data-duration="{{ $minutes }}" class="{{ (int) $duration === $minutes ? 'on' : '' }}">{{ $minutes }}</button>
                        @endforeach
                    </div>
                    <input id="duration-input" type="number" name="duration" min="15" max="720" step="5" value="{{ old('duration', $draft['duration'] ?? $duration) }}" class="form-control mb-2" required>

                    <label class="form-label">Hora</label>
                    <select id="hora-select" name="start_time" class="form-select mb-1" required>
                        @forelse ($starts as $time)
                            <option value="{{ $time }}" @selected(old('start_time', $draft['start_time'] ?? null) === $time)>{{ $time }}</option>
                        @empty
                            <option value="">Sin horario libre</option>
                        @endforelse
                    </select>
                    <div id="hora-warn" class="hora-warn" style="display:none">{{ $scheduleWarning }}</div>

                    <label class="form-label mt-2">Lugar / ubicación</label>
                    <input name="location" value="{{ old('location', $draft['location'] ?? '') }}" class="form-control mb-2" placeholder="Dirección o link de Maps">

                    <input name="reason" value="{{ old('reason', $draft['reason'] ?? '') }}" class="form-control mb-2" placeholder="Motivo / notas">

                    @if (auth()->user()->role->value === 'ADMIN')
                        <label class="form-check mb-2">
                            <input id="forced-check" class="form-check-input" type="checkbox" @checked($forced)>
                            <span class="form-check-label">Horario completo (incluye domingo y 24 h)</span>
                        </label>
                    @endif

                    <button class="btn btn-yo w-100 btn-nueva-cita" @disabled($closed || $starts === [])>Agendar y confirmar por WhatsApp</button>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const form = document.getElementById('book-form');
    const names = ['client_id', 'first_name', 'paternal_surname', 'whatsapp', 'email', 'birth_date', 'reason', 'location', 'start_time', 'duration', 'title'];
    const scheduleStart = @json(substr($scheduleStart, 0, 5));
    const scheduleEnd = @json(substr($scheduleEnd, 0, 5));

    function draftQuery(url) {
        const next = new URL(url, window.location.origin);
        names.forEach((name) => {
            const field = form.elements[name];
            if (field && field.value !== '') next.searchParams.set(name, field.value);
        });
        const personal = document.getElementById('personal-check');
        if (personal && personal.checked) next.searchParams.set('is_personal', '1');
        const forced = document.getElementById('forced-check');
        if (forced && forced.checked) next.searchParams.set('forced', '1');
        if (forced && !forced.checked) next.searchParams.delete('forced');
        return next;
    }

    function togglePersonal() {
        const on = document.getElementById('personal-check').checked;
        document.getElementById('client-fields').style.display = on ? 'none' : 'block';
        document.getElementById('personal-fields').style.display = on ? 'block' : 'none';
    }

    function checkHour() {
        const v = document.getElementById('hora-select').value;
        const warn = document.getElementById('hora-warn');
        if (v && (v < scheduleStart || v > scheduleEnd)) {
            warn.style.display = 'block';
        } else {
            warn.style.display = 'none';
        }
    }

    document.getElementById('personal-check').addEventListener('change', togglePersonal);
    document.getElementById('hora-select').addEventListener('change', checkHour);
    togglePersonal();
    checkHour();

    const clientSelect = form.elements.client_id;
    if (clientSelect) {
        clientSelect.addEventListener('change', () => {
            const opt = clientSelect.selectedOptions[0];
            const birth = opt && opt.dataset.birth ? opt.dataset.birth : '';
            if (birth && form.elements.birth_date && !form.elements.birth_date.value) {
                form.elements.birth_date.value = birth;
            }
        });
    }

    document.querySelectorAll('[data-keep]').forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            window.location = draftQuery(link.href);
        });
    });

    document.querySelectorAll('[data-duration]').forEach((button) => {
        button.addEventListener('click', () => {
            form.elements.duration.value = button.dataset.duration;
            const next = draftQuery(window.location.href);
            next.searchParams.set('duration', button.dataset.duration);
            window.location = next;
        });
    });

    document.getElementById('duration-input').addEventListener('change', (event) => {
        const minutes = Math.max(15, Number(event.target.value || 15));
        event.target.value = minutes;
        const next = draftQuery(window.location.href);
        next.searchParams.set('duration', String(minutes));
        window.location = next;
    });

    const forced = document.getElementById('forced-check');
    if (forced) {
        forced.addEventListener('change', () => {
            window.location = draftQuery(window.location.href);
        });
    }
</script>
@endpush
