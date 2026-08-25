<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Queue Ticket {{ $ticket->number }}</title>
    {{--
        Deliberately NOT the app layout: this is rendered by dompdf, not a browser, and
        dompdf understands only a small, old subset of CSS (no flexbox, no grid).

        Deliberately NO Arabic text either. dompdf's bundled core fonts (DejaVu) carry no
        Arabic glyphs, so any Arabic here would come out as empty boxes unless an Arabic
        font is shipped and registered first. REQUIREMENTS §4 asks for the queue number on
        the coupon, so digits-only is both the requirement and the safe choice.
    --}}
    <style>
        @page { margin: 0; }
        body {
            margin: 0;
            padding: 24px 0;
            font-family: DejaVu Sans, sans-serif;
            text-align: center;
            color: #000;
        }
        .label {
            font-size: 13px;
            letter-spacing: 3px;
            text-transform: uppercase;
            color: #444;
        }
        .rule {
            border-top: 2px solid #000;
            width: 60%;
            margin: 14px auto;
        }
        .number {
            font-size: 150px;
            font-weight: bold;
            line-height: 1.05;
        }
        .meta {
            font-size: 12px;
            color: #444;
        }
    </style>
</head>
<body>
    <div class="label">QUEUE</div>

    <div class="rule"></div>

    <div class="number">{{ $ticket->number }}</div>

    <div class="rule"></div>

    {{-- ASCII only, and it stays useful: a bare number gives no way to tell today's
         coupon from yesterday's once numbering restarts at 1 each morning. --}}
    <div class="meta">{{ $ticket->queue_date?->format('Y-m-d') }} &nbsp; {{ $ticket->created_at?->format('H:i') }}</div>
</body>
</html>
