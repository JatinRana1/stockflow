@props(['record'])
<span @class(['inline-flex rounded-full px-2.5 py-1 text-xs font-semibold', $record->trashed() ? 'bg-slate-100 text-slate-600' : 'bg-emerald-50 text-emerald-800'])>
    {{ $record->trashed() ? 'Archived' : 'Active' }}
</span>
