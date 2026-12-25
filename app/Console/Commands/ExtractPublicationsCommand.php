<?php

namespace App\Console\Commands;

use App\Services\PublicationExtractionService;
use Illuminate\Console\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

class ExtractPublicationsCommand extends Command
{
    protected $signature = 'publications:extract {text? : Bir qatorli bibliografik matn} {--file= : Tahlil qilinadigan JPG, JPEG, PNG, WEBP yoki PDF fayl yo‘li}';

    protected $description = 'Nashr matnidan bibliografik ma’lumotlarni JSON shaklida ajratadi';

    public function handle(PublicationExtractionService $service): int
    {
        $text = $this->argument('text');
        $filePath = $this->option('file');

        if (filled($filePath) && filled($text)) {
            $this->error('Matn va faylni bir buyruqda birga yubormang.');

            return self::FAILURE;
        }

        if (! filled($filePath) && $text === null && $this->input->isInteractive()) {
            $text = $this->ask('Nashr matnini bir qatorda kiriting va Enter tugmasini bosing');
        }

        if (! filled($filePath)) {
            $text = trim((string) $text);
        }

        if (! filled($filePath) && $text === '') {
            $this->error('Nashr matni kiritilmadi.');

            return self::FAILURE;
        }

        $this->info(filled($filePath)
            ? 'Fayl qabul qilindi. Gemini sozlamalari tekshirilmoqda...'
            : 'Matn qabul qilindi. Gemini sozlamalari tekshirilmoqda...');
        $primaryModel = config('services.gemini.model');
        if (blank(config('ai.providers.gemini.key'))
            || blank($primaryModel)
            || blank(config('services.gemini.fallback_model'))) {
            $this->error('Gemini API kaliti yoki model sozlamalari kiritilmagan. Konfiguratsiyani tekshiring.');

            return self::FAILURE;
        }

        $this->info('Gemini orqali matn tahlili boshlandi...');
        try {
            $onModelStatus = function (string $status, string $model) use ($primaryModel): void {
                if ($status === 'attempting') {
                    $this->line("Asosiy Gemini modeli [$model] ga so‘rov yuborilmoqda...");
                } elseif ($status === 'fallback') {
                    $this->warn("[$primaryModel] javob bermadi; zaxira model [$model] ga o‘tilmoqda...");
                } elseif ($status === 'succeeded') {
                    $this->info("Javob [$model] modelidan muvaffaqiyatli olindi.");
                }
            };
            $data = filled($filePath)
                ? $service->extractFromFile($filePath, $onModelStatus)
                : $service->extractFromText($text, $onModelStatus);
            $json = json_encode($data, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (Throwable $error) {
            $this->error('Tahlil yakunlanmadi: '.$error->getMessage());

            return self::FAILURE;
        }

        $this->output->writeln($json, OutputInterface::OUTPUT_RAW);

        return self::SUCCESS;
    }
}
