@php($ticketStatusColor = preg_match('/^#[0-9a-fA-F]{6}$/D', (string) $status?->color) ? $status->color : '#64748b')
<span class="pm-dashboard-tag" style="--pm-tag-color: {{ $ticketStatusColor }}">{{ $status?->name ?: ($emptyLabel ?? 'Belum diatur') }}</span>
