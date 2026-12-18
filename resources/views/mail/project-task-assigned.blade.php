<x-mail::message>
# Neue Aufgabe für dich

Hallo {{ $task->assignee->name }}

@if ($assignedBy)
{{ $assignedBy->name }} hat dir im Projektbereich eine Aufgabe zugewiesen:
@else
Im Projektbereich ist dir eine Aufgabe zugewiesen worden:
@endif

**{{ $task->title }}**

@if ($task->unit)
Arbeitspaket: {{ $task->unit->label() }}<br>
@endif
@if ($task->due_on)
Termin: {{ $task->due_on->format('d.m.Y') }}<br>
@endif
Status: {{ $task->statusLabel() }}

@if (filled($task->description))
{{ $task->description }}

@endif
<x-mail::button :url="url('/projektteam/aufgaben-board')">
Zum Aufgaben-Board
</x-mail::button>

Herzliche Grüsse<br>
Verein Treffpunkt Bettingen
</x-mail::message>
