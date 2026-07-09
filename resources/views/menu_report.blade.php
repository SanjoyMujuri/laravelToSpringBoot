<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu Permissions & Routes Report</title>
    <style>
        body {
            font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: #f8fafc;
            padding: 24px;
            margin: 0;
            color: #333;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            overflow: hidden;
            border: 1px solid #f1f5f9;
        }
        .header {
            background: linear-gradient(to right, #ea580c, #f59e0b);
            padding: 32px;
            text-align: center;
            color: white;
        }
        .header h1 {
            margin: 0;
            font-size: 28px;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.2);
        }
        .header p {
            margin: 8px 0 0;
            font-size: 14px;
            color: #ffedd5;
        }
        .table-responsive {
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }
        th {
            background-color: #f9fafb;
            color: #4b5563;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            padding: 16px;
            border-bottom: 1px solid #e5e7eb;
        }
        td {
            padding: 16px;
            font-size: 14px;
            border-bottom: 1px solid #f3f4f6;
            color: #374151;
        }
        .group-row td {
            background-color: #f1f5f9;
            font-weight: 600;
            border-top: 2px solid #e5e7eb;
            color: #1f2937;
        }
        .child-row, .flat-row {
            transition: background-color 0.2s;
        }
        .child-row:hover, .flat-row:hover {
            background-color: #fff7ed;
        }
        .child-label {
            display: flex;
            align-items: center;
            padding-left: 48px;
        }
        .dot {
            width: 6px;
            height: 6px;
            background-color: #fb923c;
            border-radius: 50%;
            display: inline-block;
            margin-right: 12px;
        }
        .code-box {
            font-family: monospace;
            color: #2563eb;
            background-color: #eff6ff;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 13px;
        }
        .perm-box {
            font-family: monospace;
            color: #7e22ce;
            background-color: #faf5ff;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 13px;
        }
    </style>
</head>
<body>
@php
$menuItems = \App\Helpers\MenuHelper::getMenuItems();
@endphp
    <div class="container">
        <div class="header">
            <h1>Menu Routes & Permissions</h1>
            <p>Generated Dynamically (No External Links Used)</p>
        </div>
        
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Menu Name</th>
                        <th>Route Name</th>
                        <th>Permission</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($menuItems as $item)
                        @if(isset($item['children']))
                            <tr class="group-row">
                                <td colspan="2">📁 {{ $item['label'] }}</td>
                                <td><span class="perm-box">{{ $item['permission'] ?? '-' }}</span></td>
                            </tr>
                            @foreach($item['children'] as $child)
                                <tr class="child-row">
                                    <td>
                                        <div class="child-label">
                                            <span class="dot"></span>{{ $child['label'] }}
                                        </div>
                                    </td>
                                    <td><span class="code-box">{{ $child['route'] ?? '-' }}</span></td>
                                    <td><span class="perm-box">{{ $child['permission'] ?? '-' }}</span></td>
                                </tr>
                            @endforeach
                        @else
                            <tr class="flat-row">
                                <td style="font-weight: 500;">{{ $item['label'] }}</td>
                                <td><span class="code-box">{{ $item['route'] ?? '-' }}</span></td>
                                <td><span class="perm-box">{{ $item['permission'] ?? '-' }}</span></td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
