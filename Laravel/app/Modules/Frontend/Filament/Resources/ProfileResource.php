<?php

namespace App\Modules\Frontend\Filament\Resources;

use App\Jobs\DiscoverNewProfilesJob;
use App\Jobs\TestDiscoverNewProfilesJob;
use App\Jobs\ScrapeProfilesJob;
use App\Models\Profile;
use App\Modules\Frontend\Filament\Resources\ProfileResource\Pages;

use function count;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Bus;

class ProfileResource extends Resource
{
    protected static ?string $model = Profile::class;

    protected static ?string $navigationIcon = 'heroicon-o-user';

    protected static ?string $navigationLabel = 'Profiles';

    protected static ?string $modelLabel = 'Profile';

    protected static ?string $pluralModelLabel = 'Profiles';

    public static function form(Form $form) : Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('username')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                Forms\Components\TextInput::make('name')
                    ->maxLength(255),
                Forms\Components\Textarea::make('bio')
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('likes')
                    ->numeric()
                    ->default(0),
                Forms\Components\TextInput::make('followers')
                    ->numeric()
                    ->default(0),
                Forms\Components\TextInput::make('posts')
                    ->numeric()
                    ->default(0),
                Forms\Components\Toggle::make('verified')
                    ->default(false),
                Forms\Components\Toggle::make('is_public')
                    ->default(true),
                Forms\Components\Toggle::make('is_private')
                    ->default(false),
                Forms\Components\TextInput::make('page_title')
                    ->maxLength(255),
                Forms\Components\TextInput::make('meta_description')
                    ->maxLength(255),
                Forms\Components\TextInput::make('method')
                    ->maxLength(255),
            ]);
    }

    public static function table(Table $table) : Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('username')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('likes')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('followers')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('posts')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\IconColumn::make('verified')
                    ->boolean(),
                Tables\Columns\IconColumn::make('is_public')
                    ->boolean(),
                Tables\Columns\IconColumn::make('is_private')
                    ->boolean(),
                Tables\Columns\TextColumn::make('scraped_at')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('method')
                    ->searchable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('verified'),
                Tables\Filters\TernaryFilter::make('is_public'),
                Tables\Filters\TernaryFilter::make('is_private'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->headerActions([
                Tables\Actions\Action::make('discover_new_profiles')
                    ->label('Discover more profiles')
                    ->icon('heroicon-o-magnifying-glass')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Discover More Profiles')
                    ->modalDescription('This will search for and discover as many new profiles as possible by scrolling through content. The job will run in the background.')
                    ->modalSubmitActionLabel('Start Discovery')
                    ->action(function () {
                        $notificationId = 'discover-profiles-' . now()->timestamp;

                        // Send start notification
                        \Filament\Notifications\Notification::make()
                            ->id($notificationId)
                            ->title('Discovering New Profiles')
                            ->body('Started searching for new profiles. You will be notified when the discovery completes.')
                            ->info()
                            ->send();

                        // Dispatch the real discovery job
                        DiscoverNewProfilesJob::dispatch(10, $notificationId);

                        // Send immediate UI notification
                        \Filament\Notifications\Notification::make()
                            ->title('Discovery Job Queued')
                            ->body('Profile discovery job has been queued and will run in the background.')
                            ->success()
                            ->send();
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\BulkAction::make('scrape_selected')
                        ->label('Scrape Selected Profiles')
                        ->icon('heroicon-o-arrow-path')
                        ->color('info')
                        ->requiresConfirmation()
                        ->modalHeading('Scrape Selected Profiles')
                        ->modalDescription('This will scrape all selected profiles in batches of 10. Each batch will run in the background and you will be notified when all batches complete.')
                        ->modalSubmitActionLabel('Start Scraping')
                        ->action(function ($records) {
                            $usernames     = $records->pluck('username')->toArray();
                            $totalProfiles = count($usernames);

                            if ($totalProfiles === 0) {
                                \Filament\Notifications\Notification::make()
                                    ->title('No Profiles Selected')
                                    ->body('No profiles were selected for scraping.')
                                    ->warning()
                                    ->send();
                                return;
                            }

                            $batchName = 'Selected Profiles Scraping - ' . now()->format('Y-m-d H:i:s');

                            // Create job batches in chunks of 10
                            $jobs = [];
                            $chunkedUsernames = array_chunk($usernames, 10);

                            foreach ($chunkedUsernames as $index => $chunk) {
                                $notificationId = 'scrape-batch-' . now()->timestamp . '-' . $index;
                                $jobs[] = new ScrapeProfilesJob($chunk, $notificationId, $batchName . ' (Batch ' . ($index + 1) . '/' . count($chunkedUsernames) . ')');
                            }

                            // Dispatch the batch
                            Bus::batch($jobs)
                                ->name($batchName)
                                ->onQueue('default')
                                ->then(function () use ($totalProfiles) {
                                    \Filament\Notifications\Notification::make()
                                        ->title('All Batches Completed')
                                        ->body("Successfully completed scraping all {$totalProfiles} profiles across all batches.")
                                        ->success()
                                        ->send();
                                })
                                ->catch(function () use ($totalProfiles) {
                                    \Filament\Notifications\Notification::make()
                                        ->title('Batch Processing Failed')
                                        ->body("One or more batches failed while scraping {$totalProfiles} profiles.")
                                        ->danger()
                                        ->send();
                                })
                                ->finally(function () use ($totalProfiles) {
                                    \Filament\Notifications\Notification::make()
                                        ->title('Batch Processing Finished')
                                        ->body("Finished processing batches for {$totalProfiles} profiles.")
                                        ->info()
                                        ->send();
                                })
                                ->dispatch();

                            // Send immediate UI notification
                            $totalBatches = count($chunkedUsernames);
                            \Filament\Notifications\Notification::make()
                                ->title('Batched Jobs Queued')
                                ->body("{$totalProfiles} profiles split into {$totalBatches} batches of 10 have been queued and will run in the background.")
                                ->success()
                                ->send();
                        }),
                ]),
            ])
            ->defaultSort('scraped_at', 'desc');
    }

    public static function getRelations() : array
    {
        return [
            //
        ];
    }

    public static function getPages() : array
    {
        return [
            'index'  => Pages\ListProfiles::route('/'),
            'create' => Pages\CreateProfile::route('/create'),
            'view'   => Pages\ViewProfile::route('/{record}'),
            'edit'   => Pages\EditProfile::route('/{record}/edit'),
        ];
    }
}
