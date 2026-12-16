<?php

declare(strict_types=1);

namespace App\Console\Commands;

use DateTimeImmutable;
use Illuminate\Console\Command;
use Throwable;
use Illuminate\Support\Facades\Log;
use App\Models\Product;
use App\Jobs\ProcessStockLineJob;

class ImportStockCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'stock:import {file} {--dry-run}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
            
        $path = $this->argument('file');

        if (! is_file($path) || ! is_readable($path)) {
            $this->error("Файл не знайдено або недоступний: $path");
            return Command::FAILURE;
        }

        $file = fopen($path, 'r');          // відкрити потік для читання ('r' = read)

        try {
            $header = fgetcsv($file, 0, ',', '"', '');

            if($header === false) {
                $this->error("Файл не знайдено або недоступний: $path");
                return Command::FAILURE;
            }

            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);

            $expected = ['sku', 'qty', 'updated_at'];

            if($header !== $expected) {
                $this->error('Очікую заголовок: ' . implode(',', $expected)
                . ', отримав: ' . implode(',', $header));
                return Command::FAILURE;
            }

            $lineNo = 1;

            $errors = [];
            $valid = [];


            while (($row = fgetcsv($file, 0, ',', '"', '')) !== false) {
                $lineNo++;

                if ($row === [null]) {          // порожній рядок у файлі
                    continue;
                }

                if (count($row) !== count($expected)) {   // зайва або відсутня кома
                    $errors[] = ['line' => $lineNo, 'sku' => $row[0] ?? '', 'error' => 'очікую 3 колонки, отримав ' . count($row)];
                    continue;
                }

                // check SKU
                if ($row[0] === '') {
                    $errors[] = ['line' => $lineNo, 'sku' => $row[0], 'error' => 'назва sku пуста'];
                    continue;
                }

                if ( strlen($row[0]) > 100) {
                    $errors[] = ['line' => $lineNo, 'sku' => $row[0], 'error' => 'назва sku перевищує 100 символів'];
                    continue;
                }

                if (!preg_match('/^[A-Z0-9_-]+$/', $row[0])) {
                    $errors[] = ['line' => $lineNo, 'sku' => $row[0], 'error' => 'Рядок містить недозволені символи'];
                    continue; 
                }

                if (!Product::where('sku', $row[0])->exists()) {
                    $errors[] = ['line' => $lineNo, 'sku' => $row[0], 'error' => 'невідомий СКУ'];
                    continue; 
                }

                 // check QTY 
                if (!ctype_digit($row[1])) {
                    $errors[] = ['line' => $lineNo, 'sku' => $row[0], 'error' => 'qty не число'];
                    continue;
                }

                // check 'updated_at' 
                $date = $this->validateDate($row[2]);
                if(!$date) {
                    $errors[] = ['line' => $lineNo, 'sku' => $row[0], 'error' => 'не правильна дата'];
                    continue;
                }

                $valid[] = [
                    'line'       => $lineNo,
                    'sku'        => $row[0],
                    'qty'        => (int) $row[1],
                    'updated_at' => $date,
                ];
            }

            if(count($errors)) {
                $this->table(['line', 'sku', 'error'], $errors);
                return Command::FAILURE;
            }

           if ($this->option('dry-run')) {
                $this->info('Dry-run: файл валідний, рядків: ' . count($valid) . '. Нічого не відправлено.');
                return Command::SUCCESS;
            }

            foreach ($valid as $line) {
                ProcessStockLineJob::dispatch($line)->onQueue('stock');
            }

            $this->info('Поставлено в чергу джоб: ' . count($valid));

            return Command::SUCCESS;

        } catch(Throwable $e) {
            Log::error($e->getMessage(), ['exception' => $e]);
            $this->error($e->getMessage());

            return  Command::FAILURE;
        } finally {
            fclose($file);                  // закрити потік, навіть якщо сталася помилка
        }
    }

    public const PATTERN = '/^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2}):(\d{2})(?:\.(\d{1,6}))?(Z|[+-](?:[01]\d|2[0-3]):[0-5]\d)$/i';

    public function validateDate(mixed $value): ?DateTimeImmutable
    {
    if (!is_string($value) || !preg_match(self::PATTERN, $value, $matches)) {
            return null;
        }

        // Перевірка існування календарної дати (відсікає 2026-02-30 тощо)
        if (!checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1])) {
            return null;
        }

        // Перевірка валідності часу (відсікає 25:00:00 тощо)
        $hasMicroseconds = isset($matches[7]) && $matches[7] !== '';
        $format = $hasMicroseconds ? 'Y-m-d\TH:i:s.uP' : 'Y-m-d\TH:i:sP';
        $normalized = str_ireplace(['t', 'z'], ['T', 'Z'], $value);

        $date = DateTimeImmutable::createFromFormat($format, $normalized);
        $errors = DateTimeImmutable::getLastErrors();

        if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return null;
        }

        return $date;
    }
}
