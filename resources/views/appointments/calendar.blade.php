@extends('layouts.admin-pro')

@section('page-eyebrow', 'Rendez-vous')
@section('page-title', 'Calendrier')

@section('content')

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>

.calendar-page{
    --cal-bg:#ffffff;
    --cal-surface:#f8fafc;
    --cal-ink:#0f172a;
    --cal-muted:#64748b;
    --cal-border:#e2e8f0;
    --cal-primary:#2563eb;
    --cal-primary-soft:#eff6ff;
    --cal-primary-dark:#1d4ed8;
    
    font-family:'Inter',sans-serif;
    width:100%;
    max-width:100%;
    padding-left:0;
    padding-right:0;
    box-sizing:border-box;
}

.calendar-page *{
    box-sizing:border-box;
}

/* ===== Carte extérieure (blanche) ===== */
.calendar-outer-card{
    background:var(--cal-bg);
    border-radius:22px;
    padding:34px 34px 30px;
    box-shadow:0 10px 30px rgba(15,23,42,.06);
    width:100%;
    max-width:100%;
    overflow:hidden;
}

.calendar-toolbar{
    display:flex;
    justify-content:flex-end;
    margin-bottom:22px;
}

.btn-add{
    background:var(--cal-primary);
    color:#fff;
    border:none;
    border-radius:999px;
    padding:12px 26px;
    font-weight:600;
    font-size:.92rem;
    white-space:nowrap;
    box-shadow:0 4px 14px rgba(37,99,235,.25);
    transition:.15s ease;
    text-decoration:none;
    display:inline-flex;
    align-items:center;
    gap:8px;
}

.btn-add:hover{
    background:var(--cal-primary-dark);
    color:#fff;
    transform:translateY(-1px);
}

/* ===== Panneau calendrier ===== */
.calendar-card{
    background:var(--cal-bg);
    border:1px solid var(--cal-border);
    border-radius:20px;
    padding:22px 22px 10px;
    width:100%;
    max-width:100%;
    overflow-x:auto;
}

.fc{
    font-family:'Inter',sans-serif;
    --fc-border-color: var(--cal-border);
    --fc-page-bg-color: transparent;
    --fc-neutral-bg-color: var(--cal-surface);
    --fc-today-bg-color: var(--cal-primary-soft);
    width:100%;
}

/* Barre d'outils */
.fc-header-toolbar{
    margin-bottom:18px !important;
    display:flex !important;
    flex-wrap:wrap !important;
    gap:10px !important;
    align-items:center !important;
}

.fc-toolbar-chunk{
    display:flex !important;
    flex-wrap:wrap !important;
    gap:6px !important;
    align-items:center !important;
}

.fc-toolbar-title{
    color:var(--cal-ink);
    font-family:'Inter',sans-serif;
    font-weight:600;
    font-size:1.1rem;
    letter-spacing:.02em;
    text-transform:lowercase;
}

/* ===== BOUTONS ===== */
.fc .fc-button,
.fc .fc-button-primary{
    background-color:var(--cal-surface) !important;
    border:1px solid var(--cal-border) !important;
    color:var(--cal-ink) !important;
    box-shadow:none !important;
    border-radius:10px !important;
    font-weight:600 !important;
    font-size:.82rem !important;
    padding:8px 14px !important;
    text-transform:none !important;
    transition:.15s ease !important;
}

.fc .fc-button:hover,
.fc .fc-button-primary:hover{
    background-color:var(--cal-primary-soft) !important;
    color:var(--cal-primary) !important;
    border-color:var(--cal-primary) !important;
}

.fc .fc-button:focus,
.fc .fc-button-primary:focus,
.fc .fc-button:active,
.fc .fc-button-primary:not(:disabled):active{
    box-shadow:none !important;
    background-color:var(--cal-primary) !important;
    color:#fff !important;
    border-color:var(--cal-primary) !important;
}

.fc .fc-button-primary:disabled{
    background-color:var(--cal-surface) !important;
    opacity:.5;
}

.fc .fc-button-group .fc-button{
    border-radius:10px !important;
    margin:0 2px !important;
    padding:8px 16px !important;
    font-size:.82rem !important;
    text-transform:lowercase !important;
    background-color:var(--cal-surface) !important;
    color:var(--cal-ink) !important;
    border:1px solid var(--cal-border) !important;
}

.fc .fc-button-group .fc-button.fc-button-active,
.fc .fc-button-group .fc-button.fc-button-active:hover,
.fc .fc-button-group .fc-button.fc-button-active:focus{
    background-color:var(--cal-primary) !important;
    color:#fff !important;
    font-weight:700 !important;
    border-color:var(--cal-primary) !important;
}

.fc .fc-button-group .fc-button.fc-button-active:focus{
    box-shadow:none !important;
}

.fc .fc-today-button{
    background-color:var(--cal-surface) !important;
    color:var(--cal-ink) !important;
    border:1px solid var(--cal-border) !important;
    border-radius:10px !important;
    padding:8px 14px !important;
    font-size:.82rem !important;
    font-weight:600 !important;
}

.fc .fc-today-button:hover{
    background-color:var(--cal-primary-soft) !important;
    color:var(--cal-primary) !important;
    border-color:var(--cal-primary) !important;
}

/* ===== GRILLE CALENDRIER ===== */
.fc-scrollgrid{
    border:none !important;
}

.fc-daygrid-day{
    background:var(--cal-bg);
    border:1px solid var(--cal-border) !important;
}

.fc-daygrid-day-frame{
    padding:8px;
    min-height:78px;
}

.fc-daygrid-day-number{
    color:var(--cal-muted);
    text-decoration:none;
    font-weight:600;
    font-size:.9rem;
    padding:2px 4px;
}

.fc-day-today{
    background:var(--cal-primary-soft) !important;
}

.fc-day-today .fc-daygrid-day-number{
    color:var(--cal-primary);
    font-weight:800;
}

.fc-daygrid-day.fc-day-other .fc-daygrid-day-number{
    color:#cbd5e1;
}

/* ===== STYLES DES ÉVÉNEMENTS ===== */
.fc-daygrid-event,
.fc-timegrid-event,
.fc-event {
    border: none !important;
    border-radius: 7px !important;
    padding: 3px 8px !important;
    font-size: .75rem !important;
    font-weight: 600 !important;
    cursor: pointer;
    margin-top: 4px !important;
    transition: all 0.2s ease;
    color: #fff !important;
}

.fc-daygrid-event:hover,
.fc-timegrid-event:hover,
.fc-event:hover {
    opacity: 0.85;
    transform: scale(1.02);
}

/* Supprimer le point par défaut */
.fc-daygrid-event-dot,
.fc-event-dot {
    display: none !important;
}

/* Pastille blanche devant chaque événement */
.fc-daygrid-event .fc-event-title::before,
.fc-timegrid-event .fc-event-title::before,
.fc-event .fc-event-title::before {
    content: '';
    display: inline-block;
    width: 8px;
    height: 8px;
    border-radius: 50%;
    margin-right: 6px;
    flex-shrink: 0;
    background-color: rgba(255,255,255,0.9);
}

.fc-scrollgrid-section-liquid > td{
    border:none !important;
}

/* ===== LÉGENDE SIMPLE ===== */
.calendar-legend {
    display: flex;
    flex-wrap: wrap;
    gap: 16px 24px;
    margin-top: 16px;
    padding: 14px 20px;
    background: var(--cal-surface);
    border-radius: 12px;
    border: 1px solid var(--cal-border);
}

.calendar-legend-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: .78rem;
    font-weight: 600;
    color: var(--cal-ink);
}

.calendar-legend-dot {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    flex-shrink: 0;
    border: 1px solid rgba(0,0,0,0.1);
}

.calendar-legend-dot.planifie { background: #D97706; }
.calendar-legend-dot.confirme { background: #4F46E5; }
.calendar-legend-dot.effectue { background: #16A34A; }
.calendar-legend-dot.reporte { background: #F97316; }
.calendar-legend-dot.annule { background: #DC2626; }

/* Pastille foncée pour les événements avec fond clair */
.fc-daygrid-event .fc-event-title.status-planifie::before,
.fc-timegrid-event .fc-event-title.status-planifie::before,
.fc-event .fc-event-title.status-planifie::before,
.fc-daygrid-event .fc-event-title.status-reporte::before,
.fc-timegrid-event .fc-event-title.status-reporte::before,
.fc-event .fc-event-title.status-reporte::before {
    background-color: #1C2420 !important;
}

/* ===== RESPONSIVE ===== */
@media (max-width: 768px){

    .calendar-outer-card{
        padding:20px 16px 18px;
        border-radius:16px;
    }

    .calendar-toolbar{
        margin-bottom:16px;
        justify-content:center;
    }

    .btn-add{
        padding:10px 18px;
        font-size:.85rem;
    }

    .calendar-card{
        padding:14px 12px 8px;
        border-radius:14px;
    }

    .fc-toolbar-title{
        font-size:.95rem;
        width:100%;
        text-align:center;
    }

    .fc-header-toolbar{
        justify-content:center !important;
        flex-direction:column !important;
        align-items:center !important;
    }

    .fc-toolbar-chunk{
        justify-content:center !important;
    }

    .fc .fc-button,
    .fc .fc-button-primary{
        padding:6px 10px !important;
        font-size:.72rem !important;
    }

    .fc .fc-button-group .fc-button{
        padding:6px 12px !important;
        font-size:.72rem !important;
    }

    .fc-daygrid-day-frame{
        min-height:56px;
        padding:5px;
    }

    .fc-daygrid-day-number{
        font-size:.78rem;
    }

    .fc-daygrid-event,
    .fc-timegrid-event,
    .fc-event{
        font-size:.6rem !important;
        padding:2px 4px !important;
    }
    
    .calendar-legend {
        gap:10px;
        padding:10px 14px;
        justify-content:center;
    }
    
    .calendar-legend-item {
        font-size:.7rem;
    }
}

@media (max-width: 480px){

    .fc-toolbar-chunk:last-child .fc-button{
        padding:5px 8px !important;
        font-size:.68rem !important;
    }

    .fc-daygrid-day-frame{
        min-height:44px;
        padding:3px;
    }
    
    .fc-daygrid-event,
    .fc-timegrid-event,
    .fc-event {
        font-size:.55rem !important;
        padding:1px 3px !important;
        margin-top:1px !important;
    }
}

</style>

<div class="container-fluid calendar-page">

    <div class="calendar-outer-card">

        <div class="calendar-toolbar">
            @can('appointments.create')
            <a href="{{ route('appointments.create') }}" class="btn btn-add">
                <i class="ri-add-circle-line"></i>
                Nouveau rendez-vous
            </a>
            @endcan
        </div>

        <div class="calendar-card">
            <div id="calendar"></div>
        </div>

        <!-- Légende des statuts -->
        <div class="calendar-legend">
            <span class="calendar-legend-item">
                <span class="calendar-legend-dot planifie"></span>
                Planifié
            </span>
            <span class="calendar-legend-item">
                <span class="calendar-legend-dot confirme"></span>
                Confirmé
            </span>
            <span class="calendar-legend-item">
                <span class="calendar-legend-dot effectue"></span>
                Effectué
            </span>
            <span class="calendar-legend-item">
                <span class="calendar-legend-dot reporte"></span>
                Reporté
            </span>
            <span class="calendar-legend-item">
                <span class="calendar-legend-dot annule"></span>
                Annulé
            </span>
        </div>

    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    let calendarEl = document.getElementById('calendar');

    let calendar = new FullCalendar.Calendar(calendarEl, {

        plugins: [
            FullCalendar.dayGridPlugin,
            FullCalendar.timeGridPlugin,
            FullCalendar.interactionPlugin
        ],

        locale: 'fr',
        initialView: 'dayGridMonth',
        editable: true,
        selectable: true,
        height: 'auto',
        dayMaxEventRows: 3,
        dayHeaders: false,

        buttonText: {
            today: 'Aujourd\'hui',
            month: 'Mois',
            week: 'Semaine',
            day: 'Jour'
        },

        headerToolbar: {
            left: 'prev,today,next',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },

        events: "{{ route('appointments.events') }}",

        eventDidMount: function(info) {
            if (info.event.backgroundColor) {
                info.el.style.backgroundColor = info.event.backgroundColor;
                info.el.style.borderColor = info.event.borderColor || info.event.backgroundColor;
            }
        },

        eventClick: function (info) {
            window.location.href = info.event.url;
        },

        eventDrop: function (info) {

            fetch("{{ route('appointments.updateDate') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    id: info.event.id,
                    start: info.event.start,
                    end: info.event.end
                })
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Erreur serveur');
                }
                return response.json();
            })
            .catch(error => {
                alert("Erreur lors du déplacement du rendez-vous.");
                info.revert();
            });

        }

    });

    calendar.render();

});
</script>

@endsection