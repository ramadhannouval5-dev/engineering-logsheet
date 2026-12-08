<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\QueriesCatalog;
use App\Http\Controllers\Concerns\QueriesWorkOrders;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    use QueriesCatalog;
    use QueriesWorkOrders;

    public function index(Request $request): View
    {
        $query = $this->filteredWorkOrders($request);

        $ranking = (clone $query)
            ->select('u.name as operator', DB::raw('count(*) as total'))
            ->selectRaw("sum(case when j.status in ('Disetujui', 'Selesai') then 1 else 0 end) as done")
            ->groupBy('u.id', 'u.name')
            ->orderByDesc('done')
            ->orderBy('u.name')
            ->limit(8)
            ->get();

        return view('jobs', [
            'rows' => $query->latest('j.created_at')->latest('j.id')->paginate(12)->withQueryString(),
            'report' => true,
            'ranking' => $ranking,
            'operators' => $this->operatorChoices(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->filteredWorkOrders($request)->orderBy('j.id');

        return response()->streamDownload(function () use ($query) {
            $stream = fopen('php://output', 'w');

            fwrite($stream, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel detects the encoding.
            fputcsv($stream, ['Nomor WO', 'Pekerjaan', 'Area', 'Operator', 'Tenggat', 'Prioritas', 'Status'], ',', '"', '');

            foreach ($query->cursor() as $row) {
                $cells = [$row->code, $row->title, $row->area, $row->operator, $row->due_date, $row->priority, $row->status];
                fputcsv($stream, array_map(fn ($value) => $this->escapeCsvFormula($value), $cells), ',', '"', '');
            }

            fclose($stream);
        }, 'laporan-work-order.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Prevent CSV/formula injection when the file is opened in a spreadsheet. */
    private function escapeCsvFormula(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return preg_match('/^[\s]*[=+@-]|^[\t\r\n]/u', $value) ? "'".$value : $value;
    }
}
