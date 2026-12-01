<?php

namespace App\Http\Controllers;

use App\Models\GenbaManagement;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AgentChatController extends Controller
{
    public function send(Request $request)
    {
        $request->validate([
            'message' => 'required|string',
            'history' => 'nullable|array',
        ]);

        $apiKey = config('services.gemini.api_key');
        $models = config('services.gemini.models', [
            config('services.gemini.model', 'gemini-3-flash-preview'),
        ]);

        if (empty($apiKey)) {
            return response()->json([
                'response' => 'Konfigurasi API Key Google AI Studio belum diatur.',
            ], 500);
        }

        $userMessage = $request->input('message');
        $history = $request->input('history', []);

        $contents = [];
        foreach (array_slice($history, -20) as $item) {
            if (empty($item['text']) || empty($item['sender'])) {
                continue;
            }
            $role = $item['sender'] === 'right' ? 'user' : 'model';
            $contents[] = [
                'role' => $role,
                'parts' => [['text' => strip_tags($item['text'])]],
            ];
        }

        $systemPrompt = $this->loadSkillsPrompt();
        $recentText = $userMessage;
        foreach (array_slice($history, -4) as $item) {
            $recentText .= ' ' . ($item['text'] ?? '');
        }
        $hasPeriodOrAll = preg_match('/\b(semua|keseluruhan|all|januari|january|februari|february|maret|march|april|mei|may|juni|june|juli|july|agustus|august|september|oktober|october|november|desember|december|jan|feb|mar|apr|jun|jul|agu|agt|aug|sep|okt|oct|nov|des|dec|bulan ini|minggu ini|hari ini|tahun ini|kemarin|\d{4}|\d{1,2}[\/\-]\d{1,2})\b/i', $recentText);

        $promptText = $userMessage;
        if ($hasPeriodOrAll) {
            $dbContext = $this->getLiveDatabaseContext($userMessage, $history);
            $promptText = "Berikut adalah data real-time dari database sistem saat ini (hanya baca/read-only). DILARANG mengarang ID/nomor dokumen di luar data ini:\n{$dbContext}\n\nPertanyaan pengguna: {$userMessage}";
        }

        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $promptText]],
        ];

        $payload = [
            'systemInstruction' => [
                'parts' => [[
                    'text' => $systemPrompt
                ]]
            ],
            'contents' => $contents,
        ];

        $lastStatus = null;

        foreach ($models as $model) {
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

            try {
                $response = Http::timeout(30)->post($url, $payload);

                if ($response->failed()) {
                    $lastStatus = $response->status();
                    Log::warning("Gemini API fallback from {$model}", [
                        'status' => $lastStatus,
                        'body' => $response->body(),
                    ]);
                    continue;
                }

                $data = $response->json();
                $reply = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;

                if ($reply) {
                    return response()->json([
                        'response' => $this->formatMarkdownToHtml($reply),
                        'model' => $model,
                    ]);
                }

                Log::warning("Gemini API empty response from {$model}");
            } catch (\Exception $e) {
                Log::warning("Gemini API exception on {$model}: " . $e->getMessage());
                continue;
            }
        }

        return response()->json([
            'response' => 'Maaf, semua model AI sedang mengalami gangguan atau kuota habis' . ($lastStatus ? " (HTTP {$lastStatus})." : '.'),
        ], 502);
    }

    private function loadSkillsPrompt(): string
    {
        $basePrompt = "Kamu adalah Asisten GRACE, asisten AI di dalam aplikasi QEMS-GRACE. Jawab dengan jelas, ringkas, dan akurat menggunakan Bahasa Indonesia.\n";
        $skillFiles = glob(base_path('.agent/skills/gemini/*.md')) ?: [];
        sort($skillFiles);

        foreach ($skillFiles as $file) {
            $content = @file_get_contents($file);
            if ($content) {
                $basePrompt .= "\n---\n" . $content . "\n";
            }
        }

        return $basePrompt;
    }

    private function parseDateRange(string $message): array
    {
        $lower = strtolower($message);
        if (preg_match('/\b(semua|keseluruhan|all)\b/i', $lower)) {
            return [null, null, 'Semua Periode'];
        }

        // Check explicit YYYY-MM-DD or DD/MM/YYYY date ranges
        if (preg_match_all('/\b(\d{4}-\d{2}-\d{2}|\d{1,2}[\/\-]\d{1,2}[\/\-]\d{4})\b/', $lower, $dateMatches) && count($dateMatches[1]) >= 2) {
            try {
                $d1 = Carbon::parse(str_replace('/', '-', $dateMatches[1][0]));
                $d2 = Carbon::parse(str_replace('/', '-', $dateMatches[1][1]));
                if ($d1->gt($d2)) {
                    [$d1, $d2] = [$d2, $d1];
                }
                return [$d1->toDateString(), $d2->toDateString(), $d1->format('d M Y') . ' - ' . $d2->format('d M Y')];
            } catch (\Exception $e) {
                // fallback to month parsing
            }
        }

        $months = [
            'januari' => 1, 'january' => 1, 'jan' => 1,
            'februari' => 2, 'february' => 2, 'feb' => 2,
            'maret' => 3, 'march' => 3, 'mar' => 3,
            'april' => 4, 'apr' => 4,
            'mei' => 5, 'may' => 5,
            'juni' => 6, 'june' => 6, 'jun' => 6,
            'juli' => 7, 'july' => 7, 'jul' => 7,
            'agustus' => 8, 'august' => 8, 'agu' => 8, 'agt' => 8, 'aug' => 8,
            'september' => 9, 'sep' => 9,
            'oktober' => 10, 'october' => 10, 'okt' => 10, 'oct' => 10,
            'november' => 11, 'nov' => 11,
            'desember' => 12, 'december' => 12, 'des' => 12, 'dec' => 12,
        ];

        $year = Carbon::now()->year;
        if (preg_match('/\b(20\d{2})\b/', $lower, $ym)) {
            $year = (int) $ym[1];
        }

        if (str_contains($lower, 'bulan ini')) {
            $start = Carbon::now()->startOfMonth();
            return [$start->toDateString(), $start->copy()->endOfMonth()->toDateString(), $start->translatedFormat('F Y')];
        }

        // Find all month mentions in order of appearance
        $monthPattern = '/\b(' . implode('|', array_keys($months)) . ')\b/i';
        if (preg_match_all($monthPattern, $lower, $matches)) {
            $foundMonths = array_map(fn ($m) => $months[strtolower($m)], $matches[1]);
            $firstMonth = $foundMonths[0];
            $lastMonth = end($foundMonths);

            $start = Carbon::createFromDate($year, $firstMonth, 1)->startOfMonth();
            $endYear = ($lastMonth < $firstMonth) ? $year + 1 : $year;
            $end = Carbon::createFromDate($endYear, $lastMonth, 1)->endOfMonth();

            $label = count($foundMonths) > 1
                ? $start->translatedFormat('F Y') . ' - ' . $end->translatedFormat('F Y')
                : $start->translatedFormat('F Y');

            return [$start->toDateString(), $end->toDateString(), $label];
        }

        return [null, null, 'Semua Periode'];
    }

    private function getLiveDatabaseContext(string $userMessage = '', array $history = []): string
    {
        $today = Carbon::now()->toDateString();
        $recentText = $userMessage;
        foreach (array_slice($history, -4) as $item) {
            $recentText .= ' ' . ($item['text'] ?? '');
        }
        $periodSource = $this->parseDateRange($userMessage)[2] !== 'Semua Periode' ? $userMessage : $recentText;
        [$dateFrom, $dateTo, $periodLabel] = $this->parseDateRange($periodSource);
        $lines = [];

        $user = auth()->user();
        if ($user) {
            $userName = $user->full_name ?? $user->name ?? $user->username ?? 'User';
            $lines[] = "User Login: {$userName} (Email: {$user->email})";
        }

        $lowerMsg = strtolower($recentText);
        $askGenba = str_contains($lowerMsg, 'genba');
        $askCar = str_contains($lowerMsg, 'car') || str_contains($lowerMsg, 'audit');

        if ($askGenba || !$askCar) {
            try {
                $baseSummary = function () use ($dateFrom, $dateTo) {
                    return GenbaManagement::get_genba_approval_list(null, $dateFrom, $dateTo, null, null, null)
                        ->whereNotNull('a.findings')
                        ->where('a.findings', '!=', '');
                };

                $baseGenba = function () use ($baseSummary) {
                    return $baseSummary()
                        ->where('a.corrective_action', 1)
                        ->where('a.evidence', 1);
                };

                $summaryTotal = $baseSummary()->count();
                $genbaApproved = $baseGenba()->where('a.verification_result', 1)->count();
                $genbaRejected = $baseGenba()->where('a.verification_result', 2)->count();
                $genbaPending = $baseGenba()->where(function ($q) {
                    $q->whereNull('a.verification_result')
                      ->orWhere('a.verification_result', '');
                })->count();
                $openCount = max(0, $summaryTotal - ($genbaApproved + $genbaRejected + $genbaPending));

                $lines[] = "DATA AKURAT DATABASE TERBARU (abaikan angka lama di riwayat chat jika berbeda):";
                $lines[] = "Periode: {$periodLabel}";
                $lines[] = "- Total Seluruh Temuan Genba: {$summaryTotal}";
                $lines[] = "- Open (Auditee belum isi corrective_action / evidence): {$openCount}";
                $lines[] = "- Belum Approve (Pending/Process Verification): {$genbaPending}";
                $lines[] = "- Sudah Approve (Close): {$genbaApproved}";
                $lines[] = "- Rejected: {$genbaRejected}";

                $wantsList = str_contains($lowerMsg, 'mana') || str_contains($lowerMsg, 'show') || str_contains($lowerMsg, 'detail') || str_contains($lowerMsg, 'list') || str_contains($lowerMsg, 'docnum') || str_contains($lowerMsg, 'tabel') || str_contains($lowerMsg, 'cek') || str_contains($lowerMsg, 'lihat') || str_contains($lowerMsg, 'tampil');

                if ($wantsList && $openCount > 0 && (str_contains($lowerMsg, 'open') || str_contains($lowerMsg, 'summary'))) {
                    $openList = $baseSummary()->where(function ($q) {
                        $q->whereNull('a.corrective_action')->orWhere('a.corrective_action', '!=', 1)
                          ->orWhereNull('a.evidence')->orWhere('a.evidence', '!=', 1);
                    })->limit(20)->get();

                    $lines[] = "Daftar Data Genba OPEN ({$periodLabel}) - WAJIB tampilkan dalam tabel Markdown dengan hanya ID/DocNum dan Link asli berikut (JANGAN mengarang):";
                    foreach ($openList as $row) {
                        $encryptedId = str_replace('=', '-', Crypt::encryptString($row->SysID));
                        $link = route('genba.preview', ['id' => $encryptedId]);
                        $finding = mb_strimwidth(trim((string) ($row->findings ?? '')) ?: '-', 0, 70, '...');
                        $dept = $row->asign_to_dept ?? '-';
                        $lines[] = "- DocNum: [{$row->DocNum}]({$link}) | Dept: {$dept} | Temuan: {$finding}";
                    }
                }

                if ($wantsList && $genbaPending > 0 && (str_contains($lowerMsg, 'belum approve') || str_contains($lowerMsg, 'blm di approve') || str_contains($lowerMsg, 'pending') || str_contains($lowerMsg, 'verification'))) {
                    $pendingList = $baseGenba()->where(function ($q) {
                        $q->whereNull('a.verification_result')->orWhere('a.verification_result', '');
                    })->limit(20)->get();

                    $lines[] = "Daftar Data Genba BELUM APPROVE ({$periodLabel}) - WAJIB tampilkan dalam tabel Markdown dengan hanya ID/DocNum dan Link asli berikut (JANGAN mengarang):";
                    foreach ($pendingList as $row) {
                        $encryptedId = str_replace('=', '-', Crypt::encryptString($row->SysID));
                        $link = route('genba.preview', ['id' => $encryptedId]);
                        $finding = mb_strimwidth(trim((string) ($row->findings ?? '')) ?: '-', 0, 70, '...');
                        $dept = $row->asign_to_dept ?? '-';
                        $lines[] = "- DocNum: [{$row->DocNum}]({$link}) | Dept: {$dept} | Temuan: {$finding}";
                    }
                }

                if ($wantsList && $genbaRejected > 0 && (str_contains($lowerMsg, 'reject') || str_contains($lowerMsg, 'ditolak'))) {
                    $rejectedList = $baseGenba()->where('a.verification_result', 2)->limit(20)->get();
                    $lines[] = "Daftar Data Genba REJECTED ({$periodLabel}) - WAJIB tampilkan dalam tabel Markdown dengan hanya ID/DocNum dan Link asli berikut (JANGAN mengarang):";
                    foreach ($rejectedList as $row) {
                        $encryptedId = str_replace('=', '-', Crypt::encryptString($row->SysID));
                        $link = route('genba.preview', ['id' => $encryptedId]);
                        $finding = mb_strimwidth(trim((string) ($row->findings ?? '')) ?: '-', 0, 70, '...');
                        $dept = $row->asign_to_dept ?? '-';
                        $lines[] = "- DocNum: [{$row->DocNum}]({$link}) | Dept: {$dept} | Temuan: {$finding}";
                    }
                }
            } catch (\Exception $e) {
                $lines[] = "Data Execution Genba ({$periodLabel}): gagal mengambil ringkasan ({$e->getMessage()}).";
            }
        }

        if ($askCar || !$askGenba) {
            try {
                $carQuery = DB::table('CsAuditCar');
                $carClosedQuery = DB::table('CsAuditCar')->where('status', 'Closed');
                $carOverdueQuery = DB::table('CsAuditCar')
                    ->where('status', '<>', 'Closed')
                    ->whereDate('due_date', '<', $today);

                $carTotal = $carQuery->count();
                $carClosed = $carClosedQuery->count();
                $carOpen = $carTotal - $carClosed;
                $carOverdue = $carOverdueQuery->count();

                $lines[] = "Data Internal Audit (CAR): Total = {$carTotal}, Open/Belum Closed = {$carOpen}, Closed = {$carClosed}, Overdue = {$carOverdue}.";
            } catch (\Exception $e) {
                $lines[] = "Data Internal Audit (CAR): gagal mengambil ringkasan.";
            }
        }

        return implode("\n", $lines);
    }

    private function formatMarkdownToHtml(string $text): string
    {
        $escaped = e(str_replace("\r\n", "\n", $text));
        // Convert markdown links [label](url) to clickable links
        $escaped = preg_replace(
            '/\[([^\]]+)\]\((https?:\/\/[^\s\)]+|\/[^\s\)]+)\)/',
            '<a href="$2" target="_blank" class="text-blue-600 hover:text-blue-800 underline font-semibold">$1</a>',
            $escaped
        );
        $escaped = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $escaped);
        $escaped = preg_replace('/\*([^*\n]+?)\*/', '<em>$1</em>', $escaped);
        $escaped = preg_replace('/^\s*[\*\-]\s+/m', '• ', $escaped);
        $escaped = str_replace('*', '', $escaped);
        $escaped = preg_replace('/`([^`]+)`/', '<code class="bg-slate-100 px-1 py-0.5 rounded text-xs font-mono">$1</code>', $escaped);

        // Convert Markdown tables into clean HTML tables
        $lines = explode("\n", $escaped);
        $output = [];
        $i = 0;
        $count = count($lines);

        while ($i < $count) {
            if (
                isset($lines[$i + 1]) &&
                str_contains($lines[$i], '|') &&
                preg_match('/^\s*\|?[\s:\-\|]+\|[\s:\-\|]*$/', $lines[$i + 1])
            ) {
                $headers = array_values(array_filter(array_map('trim', explode('|', trim($lines[$i], " \t|"))), fn ($v) => $v !== ''));
                $tableHtml = '<div class="overflow-x-auto my-2 rounded-xl border border-slate-200"><table class="w-full text-xs text-left border-collapse">';
                $tableHtml .= '<thead class="bg-slate-100 text-slate-700 font-semibold"><tr>';
                foreach ($headers as $h) {
                    $tableHtml .= '<th class="px-3 py-2 border-b border-slate-200 whitespace-nowrap">' . $h . '</th>';
                }
                $tableHtml .= '</tr></thead><tbody class="divide-y divide-slate-100 bg-white">';

                $i += 2; // skip header and separator
                while ($i < $count && str_contains($lines[$i], '|') && trim($lines[$i]) !== '') {
                    $cells = array_map('trim', explode('|', trim($lines[$i], " \t|")));
                    $tableHtml .= '<tr class="hover:bg-slate-50">';
                    foreach ($cells as $idx => $c) {
                        $nowrap = ($idx <= 2 || str_contains($c, '<a ')) ? ' whitespace-nowrap' : '';
                        $tableHtml .= '<td class="px-3 py-2 text-slate-700 align-top' . $nowrap . '">' . $c . '</td>';
                    }
                    $tableHtml .= '</tr>';
                    $i++;
                }

                $tableHtml .= '</tbody></table></div>';
                $output[] = $tableHtml;
                continue;
            }

            $output[] = $lines[$i] . '<br>';
            $i++;
        }

        return implode('', $output);
    }
}
