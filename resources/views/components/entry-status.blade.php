@props(['entry'])
@php($status = $entry->statusKey())
<span class="badge state-{{ $status }}">{{ \App\Support\EntryStatus::LABELS[$status] }}</span>
