<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\TopPerformersChart;
use App\Models\StockPerformance;
use App\Services\Exceptions\InvalidStockCsvException;
use App\Services\StockImportService;
use App\Services\StockPerformanceService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class StockDashboard extends Page implements HasTable
{
    use InteractsWithTable;

    /**
     * Livewire event dispatched after a successful import so the chart
     * widget refreshes with the newly imported data.
     */
    public const IMPORTED_EVENT = 'stock-prices-imported';

    protected string $view = 'filament.pages.stock-dashboard';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-trending-up';

    protected static ?string $navigationLabel = 'Stock Performance';

    protected static ?string $title = 'Stock Performance';

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('import')
                ->label('Upload prices CSV')
                ->icon('heroicon-o-arrow-up-tray')
                ->modalHeading('Import stock prices')
                ->modalSubmitActionLabel('Import')
                ->schema([
                    FileUpload::make('file')
                        ->label('Stock prices CSV')
                        ->helperText('A CSV with "stock", "price" and "date" columns. Invalid rows are skipped.')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel'])
                        ->storeFiles(false)
                        ->required(),
                ])
                ->action(fn (array $data): mixed => $this->import($data['file'])),
        ];
    }

    /**
     * The chart is only shown once prices have been imported.
     *
     * @return array<class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return StockPerformance::query()->exists() ? [TopPerformersChart::class] : [];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 1;
    }

    /**
     * The performance breakdown table beneath the chart. Reads the
     * precomputed {@see StockPerformance} projection, so sorting, filtering
     * and pagination all run against real, indexed columns.
     */
    public function table(Table $table): Table
    {
        return $table
            ->query(StockPerformance::query())
            ->defaultSort('percentage_gain', 'desc')
            ->columns([
                TextColumn::make('stock')
                    ->label('Stock')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('first_price')
                    ->label('First')
                    ->numeric(decimalPlaces: 2)
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('last_price')
                    ->label('Last')
                    ->numeric(decimalPlaces: 2)
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('absolute_change')
                    ->label('Change')
                    ->alignEnd()
                    ->sortable()
                    ->formatStateUsing(fn (float $state): string => $this->withSign($state, number_format($state, 2)))
                    ->color(fn (float $state): string => $this->movementColor($state)),
                TextColumn::make('percentage_gain')
                    ->label('% Gain')
                    ->badge()
                    ->alignEnd()
                    ->sortable()
                    ->formatStateUsing(fn (float $state): string => $this->withSign($state, number_format($state, 2).'%'))
                    ->color(fn (float $state): string => $this->movementColor($state)),
            ])
            ->filters([
                TernaryFilter::make('movement')
                    ->label('Movement')
                    ->placeholder('All stocks')
                    ->trueLabel('Gainers only')
                    ->falseLabel('Losers only')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->where('percentage_gain', '>', 0),
                        false: fn (Builder $query): Builder => $query->where('percentage_gain', '<', 0),
                        blank: fn (Builder $query): Builder => $query,
                    ),
            ])
            ->paginated([10, 25, 50, 'all'])
            ->defaultPaginationPageOption(10)
            ->emptyStateHeading('No stock prices yet')
            ->emptyStateDescription('Use "Upload prices CSV" above to import a file with stock, price and date columns.')
            ->emptyStateIcon('heroicon-o-arrow-trending-up');
    }

    private function import(TemporaryUploadedFile $file): void
    {
        try {
            $result = app(StockImportService::class)->import($file->getRealPath());
        } catch (InvalidStockCsvException $exception) {
            Notification::make()
                ->danger()
                ->title('Import failed')
                ->body($exception->getMessage())
                ->send();

            return;
        }

        // Refresh the precomputed performance projection from the new prices.
        app(StockPerformanceService::class)->rebuild();

        $body = "Imported {$result->importedCount} price(s).";

        if ($result->hasSkippedRows()) {
            $body .= " Skipped {$result->skippedCount()} invalid row(s).";
        }

        Notification::make()
            ->status($result->hasSkippedRows() ? 'warning' : 'success')
            ->title('Import complete')
            ->body($body)
            ->send();

        $this->dispatch(self::IMPORTED_EVENT);
    }

    /**
     * Filament semantic colour for an up/down/flat movement value.
     */
    private function movementColor(float $value): string
    {
        return match (true) {
            $value > 0 => 'success',
            $value < 0 => 'danger',
            default => 'gray',
        };
    }

    /**
     * Prefix positive values with a "+" for readability.
     */
    private function withSign(float $value, string $formatted): string
    {
        return $value > 0 ? "+{$formatted}" : $formatted;
    }
}
