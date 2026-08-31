<?php

namespace App\Console\Commands;

use App\Models\Book;
use App\Models\Borrowing;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;

class LibraryStats extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'library:stats {--period=month}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle():int
    {
        $period = $this->option('period');

        $startDate = match ($period){
            'day' => Carbon::now()->startOfDay(),
            'week' => Carbon::now()->startOfWeek(),
            'month' => Carbon::now()->startOfMonth(),
            'year' => Carbon::now()->startOfYear(),
            default => Carbon::now()->startOfMonth(),
        };

        $totalBooks = Book::count();

        $borrowingsQuery = Borrowing::where(
            'borrowed_at', '>=', $startDate
        );

        $totalBorrowings = $borrowingsQuery->count();

        $mostBorrowedBook = Borrowing::query()
            ->where('borrowed_at', '>=', $startDate)
            ->select('book_id')
            ->selectRaw('COUNT(*) as borrowings_count')
            ->groupBy('book_id')
            ->orderByDesc('borrowings_count')
            ->with('book')
            ->first();

        $topBorrower = Borrowing::query()
            ->where('borrowed_at', '>=', $startDate)
            ->select('user_id')
            ->selectRaw('COUNT(*) as borrowings_count')
            ->groupBy('user_id')
            ->orderByDesc('borrowings_count')
            ->with('user')
            ->first();

        $this->info('Library Statistics');
        $this->info('Period: ' .$period);
        $this->newLine();

        $this->table(
            ['Statistic', 'Value'],
            [
                [
                    'Total books', $totalBooks,
                ],
                [
                    'Total borrowings', $totalBorrowings,
                ],
                [
                    'Most borrowed book',
                    $mostBorrowedBook?->book?->title ?? 'N/A',
                ],
                [
                    'Most borrowed count',
                    $mostBorrowedBook?->borrowings_count ?? 0,
                ],
                [
                    'Top borrower',
                    $topBorrower?->user?->name ?? 'N/A',
                ],
                [
                    'Top borrower count',
                    $topBorrower?->borrowings_count ?? 0,
                ],
            ]
        );

        return self::SUCCESS;
    }
}
