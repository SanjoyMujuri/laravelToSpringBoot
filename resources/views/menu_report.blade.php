<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu Permissions & Routes Report</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; }
        .group-row { background-color: #f1f5f9; }
    </style>
</head>
<body class="p-6 md:p-10">
    <div class="max-w-7xl mx-auto bg-white rounded-2xl shadow-xl overflow-hidden border border-gray-100">
        <div class="bg-gradient-to-r from-orange-600 to-amber-500 p-6 md:p-8">
            <h1 class="text-3xl font-bold text-white text-center drop-shadow-md">Menu Routes & Permissions</h1>
            <p class="text-orange-100 text-center mt-2 text-sm font-medium">Generated Dynamically from Laravel Config</p>
        </div>
        
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Menu Name</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Route Name</th>
                        <th class="px-6 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Permission</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    @foreach(config('menu.items') as $item)
                        @if(isset($item['children']))
                            <tr class="group-row border-t-2 border-gray-200">
                                <td class="px-6 py-3 text-sm font-bold text-gray-800" colspan="2">📁 {{ $item['label'] }}</td>
                                <td class="px-6 py-3 text-sm font-mono text-purple-700 bg-purple-50/50">{{ $item['permission'] ?? '-' }}</td>
                            </tr>
                            @foreach($item['children'] as $child)
                                <tr class="hover:bg-orange-50 transition-colors">
                                    <td class="px-6 py-4 pl-12 text-sm text-gray-700 flex items-center">
                                        <span class="w-1.5 h-1.5 bg-orange-400 rounded-full mr-3"></span>{{ $child['label'] }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-blue-600 font-mono bg-blue-50/50">{{ $child['route'] ?? '-' }}</td>
                                    <td class="px-6 py-4 text-sm font-mono text-purple-600 bg-purple-50/50">{{ $child['permission'] ?? '-' }}</td>
                                </tr>
                            @endforeach
                        @else
                            <tr class="hover:bg-orange-50 transition-colors border-t border-gray-100">
                                <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $item['label'] }}</td>
                                <td class="px-6 py-4 text-sm text-blue-600 font-mono bg-blue-50/50">{{ $item['route'] ?? '-' }}</td>
                                <td class="px-6 py-4 text-sm font-mono text-purple-600 bg-purple-50/50">{{ $item['permission'] ?? '-' }}</td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
