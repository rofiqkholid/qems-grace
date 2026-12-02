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
            'session_context' => 'nullable|array',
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
        $sessionContext = $request->input('session_context', []);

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

        $resolvedContext = $this->resolveSessionContext($userMessage, $history, $sessionContext);
        $systemPrompt = $this->loadSkillsPrompt();

        $contextSummaryParts = [];
        if (!empty($resolvedContext['topic'])) {
            $contextSummaryParts[] = "Topik Pembahasan: {$resolvedContext['topic']}";
        }
        if (!empty($resolvedContext['period'])) {
            $contextSummaryParts[] = "Periode Aktif: {$resolvedContext['period']}";
        }
        $sessionHeader = !empty($contextSummaryParts)
            ? '[Konteks Sesi Percakapan: ' . implode(' | ', $contextSummaryParts) . "]\n"
            : '';

        $hasPeriodOrAll = !empty($resolvedContext['has_period_or_latest']);

        $promptText = $sessionHeader . $userMessage;
        if ($hasPeriodOrAll) {
            $dbContext = $this->getLiveDatabaseContext($userMessage, $history, $resolvedContext);
            $promptText = "{$sessionHeader}Berikut adalah data real-time dari database sistem saat ini (hanya baca/read-only). DILARANG mengarang ID/nomor dokumen di luar data ini:\n{$dbContext}\n\nPertanyaan pengguna: {$userMessage}";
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
                        'context' => [
                            'topic' => $resolvedContext['topic'],
                            'category_ids' => $resolvedContext['category_ids'],
                            'category_label' => $resolvedContext['category_label'],
                            'period' => $resolvedContext['period'],
                            'period_source' => $resolvedContext['period_source'],
                            'session_title' => $resolvedContext['session_title'],
                        ],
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
        $today = Carbon::now()->locale('id')->translatedFormat('l, d F Y');
        $basePrompt = "Kamu adalah Asisten GRACE, asisten AI di dalam aplikasi QEMS-GRACE. Jawab dengan jelas, ringkas, dan akurat sesuai bahasa yang digunakan oleh pengguna.\n"
            . "Tanggal hari ini adalah: {$today}.\n";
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

    private function asksForLatestDate(string $message): bool
    {
        return (bool) preg_match(
            '/\b(terakhir|terbaru|paling baru|paling akhir|latest|most recent|last finding|last findings|last genba|last data|last date|kapan terakhir|update terakhir|data terakhir)\b/i',
            $message
        );
    }

    private function formatGenbaRowLine(object $row, bool $includeStatus = false): string
    {
        $encryptedId = str_replace('=', '-', Crypt::encryptString($row->SysID));
        $link = route('genba.preview', ['id' => $encryptedId]);
        $finding = mb_strimwidth(trim((string) ($row->findings ?? '')) ?: '-', 0, 70, '...');
        $dept = $row->asign_to_dept ?? '-';
        if (!$includeStatus) {
            return "- DocNum: [{$row->DocNum}]({$link}) | Dept: {$dept} | Temuan: {$finding}";
        }
        if ((int) ($row->corrective_action ?? 0) !== 1 || (int) ($row->evidence ?? 0) !== 1) {
            $statusLabel = 'Open';
        } elseif ((int) ($row->verification_result ?? 0) === 1) {
            $statusLabel = 'Sudah Approve';
        } elseif ((int) ($row->verification_result ?? 0) === 2) {
            $statusLabel = 'Rejected';
        } else {
            $statusLabel = 'Belum Approve';
        }
        return "- DocNum: [{$row->DocNum}]({$link}) | Status: {$statusLabel} | Dept: {$dept} | Temuan: {$finding}";
    }

    private function hasExplicitPeriod(string $message): bool
    {
        return (bool) preg_match(
            '/\b(semua|keseluruhan|all|saat ini|sekarang|right now|currently|as of now|januari|january|februari|february|maret|march|april|mei|may|juni|june|juli|july|agustus|august|september|oktober|october|november|desember|december|jan|feb|mar|apr|jun|jul|agu|agt|aug|sep|okt|oct|nov|des|dec|bulan ini|bulan lalu|minggu ini|minggu lalu|hari ini|today|tahun ini|tahun lalu|last month|last week|last year|kemarin|yesterday|\d{4}|\d{1,2}[\/\-]\d{1,2}|(?:tanggal|tgl)\s+\d{1,2})\b/i',
            $message
        );
    }

    private function parseDateRange(string $message): array
    {
        $lower = strtolower($message);
        if (preg_match('/\b(semua|keseluruhan|all)\b/i', $lower)) {
            return [null, null, 'Semua Periode'];
        }

        // Check explicit YYYY-MM-DD, DD/MM/YYYY, or DD-MM-YYYY date ranges (2+ dates)
        if (preg_match_all('/\b(\d{4}-\d{2}-\d{2}|\d{1,2}[\/\-]\d{1,2}[\/\-]\d{4})\b/', $lower, $dateMatches) && count($dateMatches[1]) >= 2) {
            try {
                $d1 = Carbon::parse(str_replace('/', '-', $dateMatches[1][0]));
                $d2 = Carbon::parse(str_replace('/', '-', $dateMatches[1][1]));
                if ($d1->gt($d2)) {
                    [$d1, $d2] = [$d2, $d1];
                }
                return [
                    $d1->toDateString(),
                    $d2->toDateString(),
                    $d1->copy()->locale('id')->translatedFormat('d M Y') . ' - ' . $d2->copy()->locale('id')->translatedFormat('d M Y'),
                ];
            } catch (\Exception $e) {
                // fallback
            }
        }

        // Check single explicit YYYY-MM-DD, DD/MM/YYYY, or DD-MM-YYYY date
        if (preg_match('/\b(\d{4}-\d{2}-\d{2}|\d{1,2}[\/\-]\d{1,2}[\/\-]\d{4})\b/', $lower, $singleDateMatch)) {
            try {
                $d = Carbon::parse(str_replace('/', '-', $singleDateMatch[1]));
                return [$d->toDateString(), $d->toDateString(), $d->copy()->locale('id')->translatedFormat('d F Y')];
            } catch (\Exception $e) {
                // fallback
            }
        }

        if (preg_match('/\b(hari ini|today)\b/i', $lower)) {
            $now = Carbon::now();
            return [$now->toDateString(), $now->toDateString(), $now->copy()->locale('id')->translatedFormat('d F Y') . ' (Hari Ini)'];
        }

        if (preg_match('/\b(kemarin|yesterday)\b/i', $lower)) {
            $yesterday = Carbon::yesterday();
            return [$yesterday->toDateString(), $yesterday->toDateString(), $yesterday->copy()->locale('id')->translatedFormat('d F Y') . ' (Kemarin)'];
        }

        if (preg_match('/\b(minggu ini|this week)\b/i', $lower)) {
            $start = Carbon::now()->startOfWeek();
            $end = Carbon::now()->endOfWeek();
            return [
                $start->toDateString(),
                $end->toDateString(),
                $start->copy()->locale('id')->translatedFormat('d M Y') . ' - ' . $end->copy()->locale('id')->translatedFormat('d M Y') . ' (Minggu Ini)',
            ];
        }

        if (preg_match('/\b(minggu lalu|last week)\b/i', $lower)) {
            $start = Carbon::now()->subWeek()->startOfWeek();
            $end = Carbon::now()->subWeek()->endOfWeek();
            return [
                $start->toDateString(),
                $end->toDateString(),
                $start->copy()->locale('id')->translatedFormat('d M Y') . ' - ' . $end->copy()->locale('id')->translatedFormat('d M Y') . ' (Minggu Lalu)',
            ];
        }

        if (preg_match('/\b(bulan ini|this month)\b/i', $lower)) {
            $start = Carbon::now()->startOfMonth();
            return [$start->toDateString(), $start->copy()->endOfMonth()->toDateString(), $start->copy()->locale('id')->translatedFormat('F Y')];
        }

        if (preg_match('/\b(bulan lalu|last month)\b/i', $lower)) {
            $start = Carbon::now()->subMonthNoOverflow()->startOfMonth();
            return [$start->toDateString(), $start->copy()->endOfMonth()->toDateString(), $start->copy()->locale('id')->translatedFormat('F Y')];
        }

        if (preg_match('/\b(tahun ini|this year)\b/i', $lower)) {
            $start = Carbon::now()->startOfYear();
            return [$start->toDateString(), $start->copy()->endOfYear()->toDateString(), 'Tahun ' . $start->year];
        }

        if (preg_match('/\b(tahun lalu|last year)\b/i', $lower)) {
            $start = Carbon::now()->subYear()->startOfYear();
            return [$start->toDateString(), $start->copy()->endOfYear()->toDateString(), 'Tahun ' . $start->year];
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

        $monthKeys = implode('|', array_keys($months));

        // Check specific day + month (+ optional year), e.g., "tanggal 20 november 2026" or "20 nov"
        if (preg_match('/\b(?:tanggal|tgl)?\s*(\d{1,2})\s+(?:bulan\s+)?(' . $monthKeys . ')(?:\s+(20\d{2}))?\b/i', $lower, $dmMatch)) {
            $day = (int) $dmMatch[1];
            $month = $months[strtolower($dmMatch[2])];
            $targetYear = !empty($dmMatch[3]) ? (int) $dmMatch[3] : $year;
            if (checkdate($month, $day, $targetYear)) {
                $d = Carbon::createFromDate($targetYear, $month, $day);
                return [$d->toDateString(), $d->toDateString(), $d->copy()->locale('id')->translatedFormat('d F Y')];
            }
        }

        // Check "tanggal 20" / "tgl 20" without month (defaults to current month & year)
        if (preg_match('/\b(?:tanggal|tgl)\s+(\d{1,2})\b/i', $lower, $dayMatch)) {
            $day = (int) $dayMatch[1];
            $month = Carbon::now()->month;
            if (checkdate($month, $day, $year)) {
                $d = Carbon::createFromDate($year, $month, $day);
                return [$d->toDateString(), $d->toDateString(), $d->copy()->locale('id')->translatedFormat('d F Y')];
            }
        }

        // Find all month mentions in order of appearance
        $monthPattern = '/\b(' . $monthKeys . ')\b/i';
        if (preg_match_all($monthPattern, $lower, $matches)) {
            $foundMonths = array_map(fn ($m) => $months[strtolower($m)], $matches[1]);
            $firstMonth = $foundMonths[0];
            $lastMonth = end($foundMonths);

            $start = Carbon::createFromDate($year, $firstMonth, 1)->startOfMonth();
            $endYear = ($lastMonth < $firstMonth) ? $year + 1 : $year;
            $end = Carbon::createFromDate($endYear, $lastMonth, 1)->endOfMonth();

            $label = count($foundMonths) > 1
                ? $start->copy()->locale('id')->translatedFormat('F Y') . ' - ' . $end->copy()->locale('id')->translatedFormat('F Y')
                : $start->copy()->locale('id')->translatedFormat('F Y');

            return [$start->toDateString(), $end->toDateString(), $label];
        }

        // Check year-only mention (e.g., "tahun 2025")
        if (preg_match('/\b(20\d{2})\b/', $lower, $ym)) {
            $y = (int) $ym[1];
            return ["{$y}-01-01", "{$y}-12-31", "Tahun {$y}"];
        }

        if (preg_match('/\b(saat ini|sekarang|right now|currently|as of now)\b/i', $lower)) {
            return [null, null, 'Semua Periode (Total Saat Ini)'];
        }

        return [null, null, 'Semua Periode'];
    }

    private function resolveSessionContext(string $userMessage, array $history = [], array $sessionContext = []): array
    {
        $userMessages = [];
        foreach ($history as $item) {
            if (($item['sender'] ?? '') === 'right' && !empty($item['text'])) {
                $userMessages[] = trim((string) $item['text']);
            }
        }

        $msgLower = strtolower($userMessage);
        $msgSafety = (bool) preg_match('/\b(safety|safty)\b/i', $msgLower);
        $msgBiq = (bool) preg_match('/\b(biq)\b/i', $msgLower);
        $msgExplicitGenericGenba = str_contains($msgLower, 'genba') && !$msgSafety && !$msgBiq;
        $msgResetCategory = $msgExplicitGenericGenba || (bool) preg_match('/\b(semua kategori|all categories|semua genba)\b/i', $msgLower);
        $msgGenba = $msgSafety || $msgBiq || str_contains($msgLower, 'genba') || str_contains($msgLower, 'temuan') || str_contains($msgLower, 'finding');

        $categoryIds = null;
        $categoryLabel = null;
        if ($msgSafety) {
            $categoryIds = [10];
            $categoryLabel = 'Genba Safety';
        } elseif ($msgBiq) {
            $categoryIds = [7, 8, 9];
            $categoryLabel = 'Genba BIQ';
        } elseif (!$msgResetCategory && !empty($sessionContext['category_ids']) && is_array($sessionContext['category_ids'])) {
            $categoryIds = array_map('intval', $sessionContext['category_ids']);
            $categoryLabel = $sessionContext['category_label'] ?? null;
        } elseif (!$msgResetCategory && !empty($sessionContext['category_id'])) {
            $categoryIds = [(int) $sessionContext['category_id']];
            $categoryLabel = $sessionContext['category_label'] ?? ((int) $sessionContext['category_id'] === 10 ? 'Genba Safety' : null);
        } elseif (!$msgResetCategory) {
            foreach (array_reverse($userMessages) as $prevMsg) {
                if (preg_match('/\b(safety|safty)\b/i', $prevMsg)) {
                    $categoryIds = [10];
                    $categoryLabel = 'Genba Safety';
                    break;
                }
                if (preg_match('/\b(biq)\b/i', $prevMsg)) {
                    $categoryIds = [7, 8, 9];
                    $categoryLabel = 'Genba BIQ';
                    break;
                }
            }
        }

        $topic = null;
        if ($categoryLabel) {
            $topic = $categoryLabel;
        } elseif ($msgGenba) {
            $topic = 'Genba';
        } elseif (!empty($sessionContext['topic']) && str_contains((string) $sessionContext['topic'], 'Genba')) {
            $topic = 'Genba';
        } else {
            foreach (array_reverse($userMessages) as $prevMsg) {
                $prevLower = strtolower($prevMsg);
                if (str_contains($prevLower, 'genba') || str_contains($prevLower, 'temuan') || str_contains($prevLower, 'finding')) {
                    $topic = 'Genba';
                    break;
                }
            }
        }

        $asksLatest = $this->asksForLatestDate($userMessage);
        $hasExplicitInCurrent = $this->hasExplicitPeriod($userMessage);
        $periodSource = null;
        $dateFrom = null;
        $dateTo = null;
        $periodLabel = null;
        $hasPeriodOrLatest = false;

        if ($asksLatest && !$hasExplicitInCurrent) {
            $periodLabel = 'Data Terbaru';
            $hasPeriodOrLatest = true;
        } elseif ($hasExplicitInCurrent) {
            $periodSource = $userMessage;
            [$dateFrom, $dateTo, $periodLabel] = $this->parseDateRange($periodSource);
            $hasPeriodOrLatest = true;
        } elseif (!empty($sessionContext['period_source']) && $this->hasExplicitPeriod((string) $sessionContext['period_source'])) {
            $periodSource = (string) $sessionContext['period_source'];
            [$dateFrom, $dateTo, $periodLabel] = $this->parseDateRange($periodSource);
            $hasPeriodOrLatest = true;
        } else {
            foreach (array_reverse($userMessages) as $prevMsg) {
                if ($this->hasExplicitPeriod($prevMsg)) {
                    $periodSource = $prevMsg;
                    [$dateFrom, $dateTo, $periodLabel] = $this->parseDateRange($periodSource);
                    $hasPeriodOrLatest = true;
                    break;
                }
            }
        }

        $firstPrompt = $userMessages[0] ?? $userMessage;
        $shortPrompt = mb_strimwidth(trim(preg_replace('/\s+/', ' ', $firstPrompt)), 0, 36, '...');
        if ($topic && $periodLabel) {
            $sessionTitle = "{$topic} • {$periodLabel}";
        } elseif ($topic) {
            $sessionTitle = "{$topic}: {$shortPrompt}";
        } elseif ($periodLabel) {
            $sessionTitle = "{$shortPrompt} ({$periodLabel})";
        } else {
            $sessionTitle = $shortPrompt ?: 'Percakapan Baru';
        }

        return [
            'topic' => $topic,
            'category_ids' => $categoryIds,
            'category_label' => $categoryLabel,
            'period' => $periodLabel,
            'period_source' => $periodSource,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'asks_latest' => $asksLatest,
            'has_period_or_latest' => $hasPeriodOrLatest,
            'session_title' => $sessionTitle,
        ];
    }

    private function getLiveDatabaseContext(string $userMessage = '', array $history = [], array $resolvedContext = []): string
    {
        $recentUserMessages = [];
        foreach (array_slice($history, -4) as $item) {
            if (($item['sender'] ?? '') === 'right' && !empty($item['text'])) {
                $recentUserMessages[] = $item['text'];
            }
        }
        $recentText = trim($userMessage . ' ' . implode(' ', $recentUserMessages));

        if (empty($resolvedContext)) {
            $resolvedContext = $this->resolveSessionContext($userMessage, $history);
        }

        $asksLatest = !empty($resolvedContext['asks_latest']);
        $categoryIds = $resolvedContext['category_ids'] ?? (!empty($resolvedContext['category_id']) ? [(int) $resolvedContext['category_id']] : []);
        $categoryLabel = $resolvedContext['category_label'] ?? 'Semua Kategori Genba';
        $dateFrom = $resolvedContext['date_from'] ?? null;
        $dateTo = $resolvedContext['date_to'] ?? null;
        $periodLabel = $resolvedContext['period'] ?? 'Semua Periode';
        $lines = [];

        $user = auth()->user();
        if ($user) {
            $userName = $user->full_name ?? $user->name ?? $user->username ?? 'User';
            $lines[] = "User Login: {$userName} (Email: {$user->email})";
        }

        $lowerMsg = strtolower($recentText);

        try {
                $baseSummary = function () use ($dateFrom, $dateTo, $categoryIds) {
                    $q = GenbaManagement::get_genba_approval_list(null, $dateFrom, $dateTo, null, null, null)
                        ->whereNotNull('a.findings')
                        ->where('a.findings', '!=', '');
                    if (!empty($categoryIds)) {
                        $q->whereIn('b.Category_id', $categoryIds);
                    }
                    return $q;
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

                $latestFindingQuery = GenbaManagement::get_genba_approval_list(null, $dateFrom, $dateTo, null, null, null)
                    ->whereNotNull('a.findings')
                    ->where('a.findings', '!=', '')
                    ->whereNotNull('b.Date');
                if (!empty($categoryIds)) {
                    $latestFindingQuery->whereIn('b.Category_id', $categoryIds);
                }
                $latestFindingRow = $latestFindingQuery
                    ->reorder('b.Date', 'desc')
                    ->orderBy('a.SysID', 'desc')
                    ->first();

                $latestAuditQuery = DB::connection('sqlsrv')->table('GenbaProcAudit')
                    ->where(function ($q) {
                        $q->where('IsDelete', 0)->orWhereNull('IsDelete');
                    })
                    ->whereNotNull('Date');
                if (!empty($categoryIds)) {
                    $latestAuditQuery->whereIn('Category_id', $categoryIds);
                }
                $latestAuditDateRaw = $latestAuditQuery
                    ->orderBy('Date', 'desc')
                    ->value('Date');

                $lines[] = "DATA AKURAT DATABASE TERBARU (abaikan angka lama di riwayat chat jika berbeda):";
                $lines[] = "Kategori: {$categoryLabel}" . (!empty($categoryIds) ? ' (Category_id = ' . implode(', ', $categoryIds) . ')' : '');
                $lines[] = "Periode: {$periodLabel}";
                if ($latestFindingRow && !empty($latestFindingRow->Date)) {
                    $latestFindingCarbon = Carbon::parse($latestFindingRow->Date);
                    $latestFindingFormatted = $latestFindingCarbon->copy()->locale('id')->translatedFormat('l, d F Y');
                    $lines[] = "Tanggal Temuan/Finding Genba Terakhir (Terbaru di Database): {$latestFindingFormatted} ({$latestFindingCarbon->toDateString()})";
                } else {
                    $lines[] = "Tanggal Temuan/Finding Genba Terakhir (Terbaru di Database): Tidak ada data temuan pada periode {$periodLabel}.";
                }
                if ($latestAuditDateRaw) {
                    $latestAuditCarbon = Carbon::parse($latestAuditDateRaw);
                    $latestAuditFormatted = $latestAuditCarbon->copy()->locale('id')->translatedFormat('l, d F Y');
                    $lines[] = "Tanggal Pelaksanaan/Input Genba Terakhir di Database: {$latestAuditFormatted} ({$latestAuditCarbon->toDateString()})";
                }
                $lines[] = "- Total Seluruh Temuan Genba: {$summaryTotal}";
                $lines[] = "- Open (Auditee belum isi corrective_action / evidence): {$openCount}";
                $lines[] = "- Belum Approve (Pending/Process Verification): {$genbaPending}";
                $lines[] = "- Sudah Approve (Close): {$genbaApproved}";
                $lines[] = "- Rejected: {$genbaRejected}";

                if ($summaryTotal > 0) {
                    $deptBreakdown = $baseSummary()
                        ->reorder()
                        ->select(
                            'a.asign_to_dept',
                            DB::raw('COUNT(*) as total'),
                            DB::raw("SUM(CASE WHEN (a.corrective_action IS NULL OR a.corrective_action != 1 OR a.evidence IS NULL OR a.evidence != 1) THEN 1 ELSE 0 END) as open_count"),
                            DB::raw("SUM(CASE WHEN a.corrective_action = 1 AND a.evidence = 1 AND a.verification_result = 1 THEN 1 ELSE 0 END) as approved_count"),
                            DB::raw("SUM(CASE WHEN a.corrective_action = 1 AND a.evidence = 1 AND a.verification_result = 2 THEN 1 ELSE 0 END) as rejected_count")
                        )
                        ->groupBy('a.asign_to_dept')
                        ->orderByDesc(DB::raw('COUNT(*)'))
                        ->get();

                    if ($deptBreakdown->isNotEmpty()) {
                        $topDept = $deptBreakdown->first();
                        $topDeptName = trim((string) ($topDept->asign_to_dept ?? '')) ?: 'Tidak Diketahui';
                        $lines[] = "Departemen dengan Temuan Genba Terbanyak ({$periodLabel}): {$topDeptName} ({$topDept->total} temuan)";
                        $lines[] = "Rincian Temuan Genba per Departemen ({$periodLabel}, urut terbanyak):";
                        foreach ($deptBreakdown->take(20) as $dRow) {
                            $dName = trim((string) ($dRow->asign_to_dept ?? '')) ?: 'Tidak Diketahui';
                            $dTotal = (int) $dRow->total;
                            $dOpen = (int) $dRow->open_count;
                            $dApproved = (int) $dRow->approved_count;
                            $dRejected = (int) $dRow->rejected_count;
                            $dPending = max(0, $dTotal - ($dOpen + $dApproved + $dRejected));
                            $lines[] = "- {$dName}: Total {$dTotal} (Open: {$dOpen}, Belum Approve: {$dPending}, Sudah Approve: {$dApproved}, Rejected: {$dRejected})";
                        }
                    }
                }

                $wantsList = str_contains($lowerMsg, 'mana') || str_contains($lowerMsg, 'show') || str_contains($lowerMsg, 'detail') || str_contains($lowerMsg, 'list') || str_contains($lowerMsg, 'docnum') || str_contains($lowerMsg, 'tabel') || str_contains($lowerMsg, 'cek') || str_contains($lowerMsg, 'lihat') || str_contains($lowerMsg, 'tampil') || str_contains($lowerMsg, 'temuan') || str_contains($lowerMsg, 'finding');
                $addedSpecificList = false;

                if ($wantsList && $openCount > 0 && (str_contains($lowerMsg, 'open') || str_contains($lowerMsg, 'summary'))) {
                    $openList = $baseSummary()->where(function ($q) {
                        $q->whereNull('a.corrective_action')->orWhere('a.corrective_action', '!=', 1)
                          ->orWhereNull('a.evidence')->orWhere('a.evidence', '!=', 1);
                    })->limit(20)->get();

                    $lines[] = "Daftar Data Genba OPEN ({$periodLabel}) - WAJIB tampilkan dalam tabel Markdown dengan hanya ID/DocNum dan Link asli berikut (JANGAN mengarang):";
                    foreach ($openList as $row) {
                        $lines[] = $this->formatGenbaRowLine($row);
                    }
                    $addedSpecificList = true;
                }

                if ($wantsList && $genbaPending > 0 && (str_contains($lowerMsg, 'belum approve') || str_contains($lowerMsg, 'blm di approve') || str_contains($lowerMsg, 'pending') || str_contains($lowerMsg, 'verification'))) {
                    $pendingList = $baseGenba()->where(function ($q) {
                        $q->whereNull('a.verification_result')->orWhere('a.verification_result', '');
                    })->limit(20)->get();

                    $lines[] = "Daftar Data Genba BELUM APPROVE ({$periodLabel}) - WAJIB tampilkan dalam tabel Markdown dengan hanya ID/DocNum dan Link asli berikut (JANGAN mengarang):";
                    foreach ($pendingList as $row) {
                        $lines[] = $this->formatGenbaRowLine($row);
                    }
                    $addedSpecificList = true;
                }

                if ($wantsList && $genbaRejected > 0 && (str_contains($lowerMsg, 'reject') || str_contains($lowerMsg, 'ditolak'))) {
                    $rejectedList = $baseGenba()->where('a.verification_result', 2)->limit(20)->get();
                    $lines[] = "Daftar Data Genba REJECTED ({$periodLabel}) - WAJIB tampilkan dalam tabel Markdown dengan hanya ID/DocNum dan Link asli berikut (JANGAN mengarang):";
                    foreach ($rejectedList as $row) {
                        $lines[] = $this->formatGenbaRowLine($row);
                    }
                    $addedSpecificList = true;
                }

                if (!$addedSpecificList && $wantsList && $summaryTotal > 0 && $dateFrom !== null && $dateFrom === $dateTo) {
                    $dayList = $baseSummary()->limit(20)->get();
                    $lines[] = "Daftar Temuan Genba Tanggal {$periodLabel} - WAJIB tampilkan dalam tabel Markdown dengan hanya ID/DocNum dan Link asli berikut (JANGAN mengarang):";
                    foreach ($dayList as $row) {
                        $lines[] = $this->formatGenbaRowLine($row, true);
                    }
                    $addedSpecificList = true;
                }

                if (!$addedSpecificList && $asksLatest && $latestFindingRow && !empty($latestFindingRow->Date)) {
                    $latestDateStr = Carbon::parse($latestFindingRow->Date)->toDateString();
                    $latestDayFormatted = Carbon::parse($latestFindingRow->Date)->locale('id')->translatedFormat('d F Y');
                    $latestDayQuery = GenbaManagement::get_genba_approval_list(null, $latestDateStr, $latestDateStr, null, null, null)
                        ->whereNotNull('a.findings')
                        ->where('a.findings', '!=', '');
                    if (!empty($categoryIds)) {
                        $latestDayQuery->whereIn('b.Category_id', $categoryIds);
                    }
                    $latestDayList = $latestDayQuery->limit(20)->get();
                    if ($latestDayList->isNotEmpty()) {
                        $lines[] = "Daftar Temuan Genba pada Tanggal Terakhir ({$latestDayFormatted}, total {$latestDayList->count()} item):";
                        foreach ($latestDayList as $row) {
                            $lines[] = $this->formatGenbaRowLine($row, true);
                        }
                    }
                }
            } catch (\Exception $e) {
                $lines[] = "Data Execution Genba ({$periodLabel}): gagal mengambil ringkasan ({$e->getMessage()}).";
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
        $escaped = preg_replace('/^\s*#{1,2}\s+(.+)$/m', '<h3 class="text-base font-bold text-slate-800 mt-3 mb-1">$1</h3>', $escaped);
        $escaped = preg_replace('/^\s*#{3,6}\s+(.+)$/m', '<h4 class="text-sm font-bold text-slate-800 mt-2.5 mb-1">$1</h4>', $escaped);
        $escaped = preg_replace('/^\s*[-_]{3,}\s*$/m', '<hr class="my-3 border-slate-200">', $escaped);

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

            $line = $lines[$i];
            if (preg_match('/^<(h[1-6]|hr)\b/', $line)) {
                $output[] = $line;
            } else {
                $output[] = $line . '<br>';
            }
            $i++;
        }

        return implode('', $output);
    }
}
