<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Payment Receipt - Opol Primary Healthcare</title>
    @vite('resources/css/app.css')
    <style>
        @page {
            size: A4 portrait;
            margin: 14mm 12mm;
        }

        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
            .receipt-shell {
                border: 0 !important;
                box-shadow: none !important;
            }
        }

        * {
            print-color-adjust: exact;
            -webkit-print-color-adjust: exact;
            border-color: #0f172a !important;
        }

        .letterhead-logo {
            width: 42px;
            height: 42px;
            object-fit: contain;
        }

        .receipt-figures {
            font-variant-numeric: tabular-nums;
            font-feature-settings: "tnum" 1;
        }

        .receipt-torn {
            height: 14px;
            background-image:
                linear-gradient(-45deg, transparent 8px, #fff 8px),
                linear-gradient(45deg, transparent 8px, #fff 8px);
            background-size: 16px 32px;
            background-position: left bottom;
            background-repeat: repeat-x;
        }

        @media print {
            .receipt-torn { background-image:
                linear-gradient(-45deg, transparent 8px, #fff 8px),
                linear-gradient(45deg, transparent 8px, #fff 8px);
            }
        }

        /* State toggling: set data-state="finalized" or data-state="review" on #receiptRoot */
        #receiptRoot[data-state="finalized"] .state-review { display: none; }
        #receiptRoot[data-state="review"] .state-finalized { display: none; }
        #receiptRoot[data-state="review"] .receipt-accent { color: rgb(180 83 9); }
        #receiptRoot[data-state="finalized"] .receipt-accent { color: rgb(4 120 87); }
    </style>
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">

    @unless ($embedded ?? false)
    <div class="no-print sticky top-0 z-10 bg-white/90 backdrop-blur border-b border-slate-200 px-4 py-3">
        <div class="max-w-4xl mx-auto flex items-center justify-between gap-3">
            <div class="text-sm font-semibold text-slate-900">Payment Receipt</div>
            <button type="button" id="receiptPrintBtn" class="px-3 py-2 rounded-xl bg-slate-900 text-white text-[0.78rem] font-semibold hover:bg-slate-800">Print</button>
        </div>
    </div>
    @endunless

    <div class="max-w-4xl mx-auto p-4 md:p-6">
        <div id="receiptError" class="hidden mb-4 rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-[0.85rem] text-red-700"></div>

        <x-receipt-card :transaction="$transaction" />
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var printBtn = document.getElementById('receiptPrintBtn');
            if (printBtn) printBtn.addEventListener('click', function () { window.print(); });
        });
    </script>
</body>
</html>
