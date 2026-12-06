<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $title ?? 'Hinaguan Nature Park - Admin Report' }}</title>
    <style>
        @page {
            margin: 24px 26px;
        }
        body {
            font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif;
            font-size: 10.5px;
            line-height: 1.42;
            color: #111827;
            background: #ffffff;
            margin: 0;
            padding: 0;
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #000000;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .brand-name {
            font-size: 16px;
            font-weight: bold;
            color: #000000;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0;
        }
        .brand-location {
            font-size: 9.5px;
            color: #333333;
            margin: 2px 0 0 0;
        }
        .report-meta {
            text-align: right;
            font-size: 9px;
            color: #333333;
        }
        .report-title {
            font-size: 15px;
            font-weight: bold;
            color: #000000;
            margin: 0 0 3px 0;
        }
        .report-subtitle {
            font-size: 10.5px;
            color: #333333;
            margin: 0 0 12px 0;
        }
        .summary-box {
            background: #f5f5f5;
            border: 1px solid #000000;
            border-radius: 3px;
            padding: 8px 10px;
            margin-bottom: 14px;
        }
        .summary-item {
            display: inline-block;
            margin-right: 14px;
            font-size: 9.5px;
            color: #000000;
            font-weight: bold;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        table.data-table th {
            background: #000000;
            color: #ffffff;
            text-align: left;
            font-size: 9.5px;
            font-weight: bold;
            padding: 7px 8px;
            border: 1px solid #000000;
        }
        table.data-table td {
            padding: 6px 8px;
            font-size: 9.5px;
            color: #000000;
            border: 1px solid #999999;
            vertical-align: top;
            word-wrap: break-word;
        }
        table.data-table tr:nth-child(even) td {
            background: #f2f2f2;
        }
        .notes-box {
            border-top: 1px solid #999999;
            padding-top: 8px;
            font-size: 9.5px;
            color: #333333;
        }
        .footer {
            margin-top: 14px;
            font-size: 8.5px;
            color: #555555;
            text-align: right;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td style="vertical-align: top;">
                <p class="brand-name">Hinaguan Nature Park</p>
                <p class="brand-location">Jasaan, Misamis Oriental &bull; {{ $reportScope ?? 'Executive Admin Report' }}</p>
            </td>
            <td class="report-meta" style="vertical-align: top;">
                <div><strong>Generated:</strong> {{ $generatedAt ?? now()->format('M d, Y h:i A') }}</div>
                @if(!empty($generatedBy))
                    <div><strong>Prepared For:</strong> {{ $generatedBy }}</div>
                @endif
            </td>
        </tr>
    </table>

    <h1 class="report-title">{{ $title ?? 'Admin Report' }}</h1>
    @if(!empty($subtitle))
        <p class="report-subtitle">{{ $subtitle }}</p>
    @endif

    @if(!empty($summary) && is_array($summary))
        <div class="summary-box">
            @foreach($summary as $item)
                <span class="summary-item">&bull; {{ $item }}</span>
            @endforeach
        </div>
    @endif

    @if(!empty($columns) && is_array($columns))
        <table class="data-table">
            <thead>
                <tr>
                    @foreach($columns as $col)
                        <th>{{ $col }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($rows ?? [] as $row)
                    <tr>
                        @foreach($columns as $idx => $col)
                            <td>{{ $row[$idx] ?? '—' }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($columns) }}" style="text-align: center; color: #6b7280; padding: 14px;">
                            No matching records found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @endif

    @if(!empty($notes))
        <div class="notes-box">
            <strong>Notes:</strong> {{ $notes }}
        </div>
    @endif

    <div class="footer">
        Hinaguan Nature Park Management System &bull; Confidential Administrative Document
    </div>
</body>
</html>
