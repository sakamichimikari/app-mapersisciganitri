@php $payload = $getState() ?? []; @endphp

<div class="overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead>
            <tr class="border-b border-gray-200 text-gray-500 dark:border-white/10">
                <th class="py-2 pe-4 font-medium">Data</th>
                <th class="py-2 pe-4 font-medium">Sebelumnya</th>
                <th class="py-2 font-medium">Diajukan menjadi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($payload as $key => $change)
                <tr class="border-b border-gray-100 align-top dark:border-white/5">
                    <td class="py-2 pe-4 font-medium">{{ \App\Models\ChangeRequest::ALLOWED[$key] ?? $key }}</td>
                    <td class="py-2 pe-4 text-gray-500 line-through decoration-gray-300">{{ $change['lama'] ?? '-' }}</td>
                    <td class="py-2 font-medium text-success-700 dark:text-success-400">{{ $change['baru'] ?? '(dikosongkan)' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
