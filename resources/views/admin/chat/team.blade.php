@extends('layouts.admin')
@section('title', 'Chat team')
@section('actions')<a href="{{ route('admin.chat.index') }}" class="btn btn-outline"><x-icon name="chat" />Open inbox</a>@endsection

@section('content')
    <dl class="mb-6 grid grid-cols-2 gap-4 xl:grid-cols-4">
        @foreach ([['Chats in 30 days', $totals['chats']], ['Waiting for someone', $totals['waiting']], ['On the site now', $totals['online']], ['Average rating', $totals['rating'] ?: '–']] as [$label, $value])
            <div class="card p-5"><dt class="text-gray-500 dark:text-gray-400">{{ $label }}</dt><dd class="mt-1 text-2xl font-bold text-gray-800 dark:text-white/90">{{ $value }}</dd></div>
        @endforeach
    </dl>
    <div class="card overflow-hidden">
        <div class="p-5 sm:px-6"><h2 class="card-title">Who answers chats</h2><p class="mt-1 text-gray-500 dark:text-gray-400">Figures cover the last 30 days. Give or remove the Live chat permission under Roles and permissions.</p></div>
        <div class="overflow-x-auto"><table class="table">
            <thead><tr><th>Person</th><th>Role</th><th>Status</th><th>Chats</th><th>Open now</th><th>Replies sent</th><th>First reply in</th><th>Rating</th></tr></thead>
            <tbody>@foreach ($rows as $row)<tr><td><span class="flex items-center gap-3"><span class="grid size-10 shrink-0 place-items-center rounded-full bg-brand-100 text-xs font-semibold text-brand-700">{{ $row['agent']->initials() }}</span><span class="font-medium text-gray-800 dark:text-white/90">{{ $row['agent']->name }}</span></span></td><td><x-badge :tone="$row['agent']->role->tone()">{{ $row['agent']->role->label() }}</x-badge></td><td><x-badge :tone="$row['online'] ? 'green' : 'gray'">{{ $row['online'] ? 'Available' : ($row['agent']->is_chat_away ? 'Away' : 'Offline') }}</x-badge></td><td>{{ $row['chats'] }}</td><td>{{ $row['open'] }}</td><td>{{ $row['replies'] }}</td><td class="whitespace-nowrap">{{ $row['response'] === null ? '–' : Carbon\CarbonInterval::seconds($row['response'])->cascade()->forHumans(['parts' => 2, 'short' => true]) }}</td><td>{{ $row['rating'] ?? '–' }}</td></tr>@endforeach</tbody>
        </table></div>
    </div>
@endsection
